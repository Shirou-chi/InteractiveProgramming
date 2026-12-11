<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Member;
use App\Models\OpenMatch;
use App\Models\Payment;
use App\Models\PaymentShare;
use App\Models\Refund;
use App\Models\User;
use App\Services\BookingRules;
use App\Services\RefundService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class M4LeftoverStateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());
        config(['services.stripe.key' => null, 'services.stripe.secret' => null]);
        Mail::fake();

        Http::fake([
            '*/api/booking-details*' => Http::response(['status' => 200, 'status_message' => 'Booking Found', 'data' => ['status' => 'confirmed', 'players' => 2]]),
            '*/api/member/eligibility*' => Http::response(['status' => 200, 'status_message' => 'Member Found', 'data' => ['accountStatus' => 'active', 'banned' => false, 'banUntil' => null]]),
        ]);
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);

        parent::tearDown();
    }

    private function pendingPayment(): Payment
    {
        $booking = $this->demoMember()->bookings()->first();
        $booking->update(['booking_as' => 'alumni']);

        return Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'pending',
            'subtotal' => 15.00,
            'discount' => 0,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
        ]);
    }

    private function paidPayment(): Payment
    {
        $payment = $this->pendingPayment();
        $payment->update(['status' => 'paid', 'method' => 'card', 'reference' => 'pi_test_123', 'receipt_no' => 'RCP-20261207-00001', 'paid_at' => now()]);

        return $payment;
    }

    private function member(string $name, string $email, string $no): Member
    {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => 'password', 'status' => 'active']);

        return Member::create(['user_id' => $user->id, 'member_no' => $no, 'joined_at' => now(), 'email' => $email]);
    }

    private function share(Payment $payment, Member $member, float $amount, string $status = 'pending'): PaymentShare
    {
        return $payment->shares()->create(['member_id' => $member->user_id, 'amount' => $amount, 'status' => $status]);
    }

    private function halfPaidSplit(): Payment
    {
        $payment = $this->pendingPayment();
        $payment->booking->update(['status' => 'pending', 'starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)->addHour()]);
        $this->share($payment, $this->demoMember(), 8.95, 'paid');
        $this->share($payment, $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002'), 8.95);

        return $payment;
    }

    private function fakeStripe(array $session)
    {
        config(['services.stripe.secret' => 'sk_test_fake']);

        $client = new class($session) implements ClientInterface {
            public array $calls = [];

            public function __construct(private array $session)
            {
            }

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->calls[] = [$method, $absUrl, $params];

                return [json_encode($this->session), 200, []];
            }
        };

        ApiRequestor::setHttpClient($client);

        return $client;
    }

    private function expireCalls($client, string $session): array
    {
        return array_values(array_filter($client->calls, fn ($call) => $call[0] === 'post' && str_ends_with($call[1], '/v1/checkout/sessions/' . $session . '/expire')));
    }

    public function test_pending_split_with_a_paid_share_reports_partially_paid(): void
    {
        $payment = $this->halfPaidSplit();
        $url = '/api/payment-status?requestID=R1&timeStamp=2026-12-07 10:00:00&bookingID=' . $payment->booking_id;

        $this->getJson($url)->assertOk()->assertJsonPath('data.paymentStatus', 'partially_paid');

        $payment->shares()->where('status', 'paid')->update(['status' => 'pending']);

        $this->getJson($url)->assertOk()->assertJsonPath('data.paymentStatus', 'pending');
    }

    public function test_opening_the_ticket_of_a_half_paid_split_keeps_the_booking_pending(): void
    {
        $payment = $this->halfPaidSplit();
        Http::fake([
            '*/api/payment-status*' => Http::response(['status' => 200, 'status_message' => 'Payment Found', 'data' => ['bookingID' => $payment->booking_id, 'paymentStatus' => 'partially_paid']]),
        ]);

        $this->get(route('booking.show-ticket', ['booking' => $payment->booking_id]))->assertOk();

        $this->assertSame('pending', $payment->booking->fresh()->status);
    }

    public function test_my_bookings_shows_split_progress_instead_of_pay_now(): void
    {
        $payment = $this->halfPaidSplit();

        $this->get(route('booking.my-bookings'))
            ->assertOk()
            ->assertSee('Split: 1 of 2 paid')
            ->assertSee(route('payment.split-status', ['payment' => $payment->id]))
            ->assertDontSee('Pay now');
    }

    public function test_checkout_for_a_booking_with_a_split_in_progress_goes_to_the_split_page(): void
    {
        $payment = $this->halfPaidSplit();

        $this->get(route('payment.checkout', ['booking' => $payment->booking_id]))
            ->assertRedirect(route('payment.split-status', ['payment' => $payment->id]));
    }

    public function test_cancelling_a_booking_refunds_a_payment_that_has_a_pending_member_request(): void
    {
        $client = $this->fakeStripe(['id' => 're_test_1', 'object' => 'refund', 'status' => 'succeeded']);
        $payment = $this->paidPayment();
        Refund::create(['payment_id' => $payment->id, 'amount' => 17.90, 'reason' => 'Court was flooded', 'status' => 'pending', 'requested_at' => now()]);

        $this->assertSame(1, RefundService::refundBooking($payment->booking, 'Facility closed: flood'));

        $this->assertCount(1, $client->calls);
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame(1, Refund::count());
        $this->assertSame('approved', Refund::sole()->status);
    }

    public function test_a_share_that_was_paid_on_stripe_while_refunding_is_counted_as_paid(): void
    {
        $payment = $this->pendingPayment();
        $share = $this->share($payment, $this->demoMember(), 17.90);
        $share->update(['reference' => 'cs_x']);
        $this->fakeStripe(['id' => 'cs_x', 'status' => 'complete', 'payment_status' => 'paid', 'payment_intent' => 'pi_x']);

        $result = RefundService::refundPayment($payment);

        $this->assertTrue($result['ok']);
        $this->assertSame('refunded', $share->fresh()->status);
        $this->assertNotNull($share->fresh()->paid_at);
    }

    private function hostSeat(): PaymentShare
    {
        $this->travelTo('2026-12-07 10:00:00');
        $booking = Booking::create([
            'member_id' => $this->demoMember()->user_id,
            'unit_id' => $this->demoMember()->bookings()->first()->unit_id,
            'booking_as' => 'alumni',
            'starts_at' => '2026-12-07 11:30:00',
            'ends_at' => '2026-12-07 12:30:00',
            'status' => 'pending',
            'qr_token' => Str::random(32),
        ]);
        OpenMatch::create(['booking_id' => $booking->id, 'status' => 'open', 'target_pax' => 4]);
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'pending',
            'subtotal' => 15.00,
            'discount' => 0,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
            'due_at' => now()->addMinutes(15),
        ]);

        return $payment->shares()->create(['member_id' => $booking->member_id, 'amount' => 4.49, 'status' => 'pending', 'reference' => 'cs_seat']);
    }

    public function test_my_bookings_still_offers_pay_now_for_an_open_match_host_who_is_not_held(): void
    {
        $this->hostSeat();

        $this->get(route('booking.my-bookings'))
            ->assertOk()
            ->assertSee('Pay now')
            ->assertDontSee('Split: 0 of 1 paid');
    }

    public function test_bare_checkout_skips_a_booking_whose_split_is_in_progress(): void
    {
        $split = $this->halfPaidSplit();
        $later = Booking::create([
            'member_id' => $this->demoMember()->user_id,
            'unit_id' => $split->booking->unit_id,
            'booking_as' => 'alumni',
            'starts_at' => now()->addDays(5),
            'ends_at' => now()->addDays(5)->addHour(),
            'status' => 'pending',
            'qr_token' => Str::random(32),
        ]);

        $this->get(route('payment.checkout'))
            ->assertOk()
            ->assertViewHas('booking', fn ($booking) => $booking->id === $later->id);
    }

    public function test_paying_the_full_amount_closes_the_old_host_seat_session(): void
    {
        $seat = $this->hostSeat();
        $client = $this->fakeStripe(['id' => 'cs_seat', 'object' => 'checkout.session', 'status' => 'open', 'url' => 'https://checkout.stripe.test/cs_seat']);

        $this->post('/checkout/gateway', ['payment_id' => $seat->payment_id, 'method' => 'card'])->assertRedirect();

        $this->assertCount(1, $this->expireCalls($client, 'cs_seat'));
        $this->assertSame(0, $seat->payment->shares()->count());
    }

    public function test_preparing_a_payment_closes_the_old_host_seat_session(): void
    {
        $seat = $this->hostSeat();
        $client = $this->fakeStripe(['id' => 'cs_seat', 'object' => 'checkout.session', 'status' => 'open', 'url' => 'https://checkout.stripe.test/cs_seat']);

        $this->post('/checkout/gateway', ['booking_id' => $seat->payment->booking_id, 'method' => 'card'])->assertRedirect();

        $this->assertCount(1, $this->expireCalls($client, 'cs_seat'));
        $this->assertSame(0, $seat->payment->shares()->count());
    }

    public function test_a_host_seat_already_paid_on_stripe_is_kept(): void
    {
        $seat = $this->hostSeat();
        $client = $this->fakeStripe(['id' => 'cs_seat', 'object' => 'checkout.session', 'status' => 'complete', 'payment_status' => 'paid', 'url' => 'https://checkout.stripe.test/cs_seat']);

        $this->post('/checkout/gateway', ['payment_id' => $seat->payment_id, 'method' => 'card'])
            ->assertRedirect(route('payment.success', ['session_id' => 'cs_seat']));

        $this->assertCount(0, $this->expireCalls($client, 'cs_seat'));
        $this->assertSame(1, $seat->payment->shares()->count());
    }

    public function test_a_stale_open_match_seat_does_not_offer_the_pay_button(): void
    {
        $this->travelTo('2026-12-07 10:00:00');
        $host = $this->member('Chong Mei Ling', 'chong@student.tarc.edu.my', 'M0002');
        $booking = Booking::create([
            'member_id' => $host->user_id,
            'unit_id' => $this->demoMember()->bookings()->first()->unit_id,
            'booking_as' => 'alumni',
            'starts_at' => '2026-12-09 20:00:00',
            'ends_at' => '2026-12-09 21:00:00',
            'status' => 'pending',
            'qr_token' => Str::random(32),
        ]);
        OpenMatch::create(['booking_id' => $booking->id, 'status' => 'open', 'target_pax' => 4]);
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'pending',
            'subtotal' => 15.00,
            'discount' => 0,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
            'due_at' => $booking->starts_at->copy()->subHours(2),
        ]);
        $this->share($payment, $host, 4.49, 'paid');
        $this->share($payment, $this->demoMember(), 4.47);
        $this->assertTrue($booking->isHeldOpenMatch());

        $this->travelTo('2026-12-07 10:20:00');

        $this->get('/split/status?payment=' . $payment->id)->assertOk()->assertDontSee('Pay my share');
    }

    private function splitBookingFromHalfAnHourAgo($dueAt, string $hostShare): Booking
    {
        $host = $this->member('Chong Mei Ling', 'chong@student.tarc.edu.my', 'M0002');
        $booking = Booking::create([
            'member_id' => $host->user_id,
            'unit_id' => $this->demoMember()->bookings()->first()->unit_id,
            'booking_as' => 'alumni',
            'starts_at' => '2026-12-08 11:00:00',
            'ends_at' => '2026-12-08 12:00:00',
            'status' => 'pending',
            'qr_token' => Str::random(32),
        ]);
        $booking->forceFill(['created_at' => now()->subMinutes(30)])->save();
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'pending',
            'subtotal' => 15.00,
            'discount' => 0,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
            'due_at' => $dueAt,
        ]);
        $this->share($payment, $host, 8.95, $hostShare)->update(['paid_at' => $hostShare === 'paid' ? now() : null]);
        $this->share($payment, $this->demoMember(), 8.95);

        return $booking;
    }

    private function bookSameSlot()
    {
        return $this->post('/book', ['unit_id' => $this->demoMember()->bookings()->first()->unit_id, 'starts_at' => '2026-12-08 11:00', 'hours' => 1]);
    }

    public function test_a_split_booking_with_a_paid_share_keeps_holding_its_slot_after_15_minutes(): void
    {
        $this->travelTo('2026-12-07 10:00:00');
        $booking = $this->splitBookingFromHalfAnHourAgo(now()->addHours(5), 'paid');

        $this->assertTrue(BookingRules::activeBookings()->whereKey($booking->id)->exists());
        $this->bookSameSlot()->assertRedirectContains('/book/full');
        $this->assertSame(1, Booking::where('unit_id', $booking->unit_id)->where('starts_at', '2026-12-08 11:00:00')->count());
    }

    public function test_a_split_booking_with_no_paid_share_and_a_past_deadline_releases_its_slot(): void
    {
        $this->travelTo('2026-12-07 10:00:00');
        $booking = $this->splitBookingFromHalfAnHourAgo(now()->subMinute(), 'pending');

        $this->assertFalse(BookingRules::activeBookings()->whereKey($booking->id)->exists());
        $this->bookSameSlot();
        $this->assertSame(2, Booking::where('unit_id', $booking->unit_id)->where('starts_at', '2026-12-08 11:00:00')->count());
    }
}
