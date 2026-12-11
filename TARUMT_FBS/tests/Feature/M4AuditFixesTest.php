<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\Unit;
use App\Models\User;
use App\Services\PaymentStatusClient;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class M4AuditFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        config(['services.stripe.key' => null, 'services.stripe.secret' => null]);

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

    private function asMember()
    {
        return $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());
    }

    private function asAdmin()
    {
        return $this->actingAs(User::where('email', 'admin@tarc.edu.my')->firstOrFail());
    }

    private function pendingBooking(int $skip = 0): Booking
    {
        $booking = $this->demoMember()->bookings()->orderBy('id')->skip($skip)->firstOrFail();
        $booking->update([
            'booking_as' => 'alumni',
            'status' => 'pending',
            'starts_at' => '2027-01-06 19:00:00',
            'ends_at' => '2027-01-06 20:00:00',
        ]);

        if ($skip > 0) {
            $booking->update(['starts_at' => '2027-01-07 19:00:00', 'ends_at' => '2027-01-07 20:00:00']);
        }

        return $booking;
    }

    private function pendingPayment(Booking $booking, ?string $reference): Payment
    {
        return Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'pending',
            'subtotal' => 15.00,
            'discount' => 0,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
            'reference' => $reference,
        ]);
    }

    private function stripeSession(string $id, string $status, array $metadata, int $amount = 1790): array
    {
        return [
            'id' => $id,
            'object' => 'checkout.session',
            'status' => $status,
            'payment_status' => $status === 'complete' ? 'paid' : 'unpaid',
            'amount_total' => $amount,
            'metadata' => $metadata,
            'payment_intent' => [
                'id' => 'pi_' . $id,
                'object' => 'payment_intent',
                'latest_charge' => [
                    'id' => 'ch_' . $id,
                    'object' => 'charge',
                    'payment_method_details' => ['type' => 'card', 'card' => ['last4' => '4242']],
                ],
            ],
        ];
    }

    private function fakeStripe(array $sessions)
    {
        config(['services.stripe.secret' => 'sk_test_fake']);

        $client = new class($sessions) implements ClientInterface {
            public int $refundCalls = 0;

            public function __construct(private array $sessions)
            {
            }

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                if (str_contains($absUrl, '/v1/refunds')) {
                    $this->refundCalls++;

                    return [json_encode(['id' => 're_1', 'object' => 'refund']), 200, []];
                }

                foreach ($this->sessions as $id => $session) {
                    if (str_contains($absUrl, '/v1/checkout/sessions/' . $id)) {
                        return [json_encode($session), 200, []];
                    }
                }

                return [json_encode(['error' => ['type' => 'invalid_request_error', 'message' => 'No such session']]), 404, []];
            }
        };

        ApiRequestor::setHttpClient($client);

        return $client;
    }

    public function test_sync_records_a_paid_session_and_confirms_the_booking_once(): void
    {
        $booking = $this->pendingBooking();
        $payment = $this->pendingPayment($booking, 'cs_test_paid');
        $client = $this->fakeStripe(['cs_test_paid' => $this->stripeSession('cs_test_paid', 'complete', ['payment_id' => (string) $payment->id])]);

        $this->artisan('payments:sync-stripe')->assertExitCode(0);

        $payment->refresh();
        $this->assertSame('paid', $payment->status);
        $this->assertSame('card', $payment->method);
        $this->assertSame('4242', $payment->card_last4);
        $this->assertSame('pi_cs_test_paid', $payment->reference);
        $this->assertNotNull($payment->receipt_no);
        $this->assertSame('confirmed', $booking->fresh()->status);

        $receipt = $payment->receipt_no;
        $paidAt = $payment->paid_at;

        $this->artisan('payments:sync-stripe')->assertExitCode(0);

        $payment->refresh();
        $this->assertSame($receipt, $payment->receipt_no);
        $this->assertEquals($paidAt, $payment->paid_at);
        $this->assertSame(1, Payment::where('booking_id', $booking->id)->count());
        $this->assertSame(1, DB::table('notifications')->where('user_id', $booking->member_id)->where('type', 'booking_reminder')->count());
        $this->assertSame(0, $client->refundCalls);
    }

    public function test_sync_leaves_an_open_session_alone(): void
    {
        $booking = $this->pendingBooking();
        $payment = $this->pendingPayment($booking, 'cs_test_open');
        $this->fakeStripe(['cs_test_open' => $this->stripeSession('cs_test_open', 'open', ['payment_id' => (string) $payment->id])]);

        $this->artisan('payments:sync-stripe')->assertExitCode(0);

        $payment->refresh();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('cs_test_open', $payment->reference);
        $this->assertNull($payment->receipt_no);
        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_sync_does_nothing_without_a_stripe_key(): void
    {
        $booking = $this->pendingBooking();
        $payment = $this->pendingPayment($booking, 'cs_test_paid');

        $this->artisan('payments:sync-stripe')->assertExitCode(0);

        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_sync_goes_on_after_a_stripe_error(): void
    {
        $first = $this->pendingBooking();
        $second = $this->pendingBooking(1);
        $bad = $this->pendingPayment($first, 'cs_test_missing');
        $good = $this->pendingPayment($second, 'cs_test_paid');
        $this->fakeStripe(['cs_test_paid' => $this->stripeSession('cs_test_paid', 'complete', ['payment_id' => (string) $good->id])]);

        $this->artisan('payments:sync-stripe')->assertExitCode(0);

        $this->assertSame('pending', $bad->fresh()->status);
        $this->assertSame('paid', $good->fresh()->status);
        $this->assertSame('confirmed', $second->fresh()->status);
    }

    public function test_sync_records_a_paid_split_share_and_finishes_the_payment(): void
    {
        $booking = $this->pendingBooking();
        $payment = $this->pendingPayment($booking, 'cs_test_old');
        $friend = User::create(['name' => 'Aisyah Rahman', 'email' => 'aisyah@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);
        Member::create(['user_id' => $friend->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $friend->email]);
        $payment->shares()->create(['member_id' => $booking->member_id, 'amount' => 8.95, 'status' => 'paid']);
        $share = $payment->shares()->create(['member_id' => $friend->id, 'amount' => 8.95, 'status' => 'pending', 'reference' => 'cs_test_share']);
        $this->fakeStripe([
            'cs_test_old' => $this->stripeSession('cs_test_old', 'expired', ['payment_id' => (string) $payment->id]),
            'cs_test_share' => $this->stripeSession('cs_test_share', 'complete', ['share_id' => (string) $share->id], 895),
        ]);

        $this->artisan('payments:sync-stripe')->assertExitCode(0);

        $this->assertSame('paid', $share->fresh()->status);
        $this->assertSame('pi_cs_test_share', $share->fresh()->reference);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('split', $payment->fresh()->method);
        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_promo_that_takes_the_total_to_zero_is_recorded_and_confirms_the_booking(): void
    {
        $this->asMember();
        $booking = $this->pendingBooking();
        $promo = PromoCode::create([
            'code' => 'FREE100',
            'discount_type' => 'percent',
            'discount_value' => 100,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'max_uses' => 1,
        ]);

        $this->get('/checkout?booking=' . $booking->id . '&promo=FREE100')
            ->assertOk()
            ->assertSee('Confirm booking with promo code')
            ->assertDontSee('Free booking for students and staff');

        $this->post('/checkout', ['booking_id' => $booking->id, 'promo_code' => 'FREE100'])
            ->assertSessionHas('status', 'Paid in full by promo code');

        $payment = Payment::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('paid', $payment->status);
        $this->assertSame('promo', $payment->method);
        $this->assertSame('0.00', $payment->amount);
        $this->assertSame('15.00', $payment->subtotal);
        $this->assertSame('15.00', $payment->discount);
        $this->assertSame($promo->id, $payment->promo_code_id);
        $this->assertNotNull($payment->receipt_no);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertSame(1, $promo->payments()->where('status', 'paid')->count());

        $this->get('/payments/' . $payment->id . '/receipt')
            ->assertOk()
            ->assertSee('Paid in full by promo code');
    }

    public function test_promo_leaving_a_small_balance_still_clears_the_card_minimum(): void
    {
        $this->asMember();
        $booking = $this->pendingBooking();
        PromoCode::create([
            'code' => 'ALMOST',
            'discount_type' => 'fixed',
            'discount_value' => 13.50,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);

        $this->post('/checkout', ['booking_id' => $booking->id, 'promo_code' => 'ALMOST'])->assertRedirect();

        $payment = Payment::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('3.59', $payment->amount);
    }

    public function test_student_booking_with_no_price_stays_free_and_records_nothing(): void
    {
        $this->asMember();
        $booking = $this->pendingBooking();
        $booking->update(['booking_as' => 'student']);

        $this->post('/checkout', ['booking_id' => $booking->id])
            ->assertSessionHas('status', 'Free booking for students and staff, no payment needed');

        $this->assertSame(0, Payment::count());
    }

    public function test_status_api_needs_the_module_key_when_nobody_is_logged_in(): void
    {
        config(['services.module_api.key' => 'shared-secret']);
        $url = '/api/payment-status?requestID=R1&timeStamp=2026-12-07 10:00:00&bookingID=' . Booking::first()->id;

        $this->getJson($url)
            ->assertStatus(401)
            ->assertJsonStructure(['status', 'status_message', 'requestID', 'timeStamp', 'data'])
            ->assertJsonPath('status', 401)
            ->assertJsonPath('requestID', 'R1')
            ->assertJsonPath('data', null);

        $this->getJson($url, ['X-Module-Key' => 'wrong'])->assertStatus(401);
        $this->getJson($url, ['X-Module-Key' => 'shared-secret'])->assertOk()->assertJsonPath('status', 200);
    }

    public function test_status_api_rejects_every_caller_when_no_key_is_configured(): void
    {
        config(['services.module_api.key' => '']);
        $url = '/api/payment-status?requestID=R1&timeStamp=2026-12-07 10:00:00&bookingID=1';

        $this->getJson($url)->assertStatus(401);
        $this->getJson($url, ['X-Module-Key' => ''])->assertStatus(401);
    }

    public function test_status_api_shows_a_member_only_their_own_booking(): void
    {
        $own = $this->demoMember()->bookings()->first();
        $other = Booking::where('member_id', '!=', $this->demoMember()->user_id)->firstOrFail();
        $this->asMember();

        foreach ([$own, $other] as $booking) {
            Payment::create(['booking_id' => $booking->id, 'type' => 'booking', 'status' => 'paid', 'subtotal' => 15, 'discount' => 0, 'sst' => 0.90, 'fee' => 2, 'amount' => 17.90, 'receipt_no' => 'RCP-' . $booking->id, 'paid_at' => now()]);
        }

        $this->getJson('/api/payment-status?requestID=R1&timeStamp=2026-12-07 10:00:00&bookingID=' . $own->id)
            ->assertOk()
            ->assertJsonPath('status_message', 'Payment Found');

        $this->getJson('/api/payment-status?requestID=R1&timeStamp=2026-12-07 10:00:00&bookingID=' . $other->id)
            ->assertOk()
            ->assertJsonPath('status_message', 'Payment Not Found')
            ->assertJsonPath('data', null);
    }

    public function test_status_api_shows_an_admin_any_booking(): void
    {
        $other = Booking::where('member_id', '!=', $this->demoMember()->user_id)->firstOrFail();
        Payment::create(['booking_id' => $other->id, 'type' => 'booking', 'status' => 'paid', 'subtotal' => 15, 'discount' => 0, 'sst' => 0.90, 'fee' => 2, 'amount' => 17.90, 'receipt_no' => 'RCP-ANY', 'paid_at' => now()]);
        $this->asAdmin();

        $this->getJson('/api/payment-status?requestID=R1&timeStamp=2026-12-07 10:00:00&bookingID=' . $other->id)
            ->assertOk()
            ->assertJsonPath('status_message', 'Payment Found')
            ->assertJsonPath('data.receiptNo', 'RCP-ANY');
    }

    public function test_module_clients_send_the_key_from_config(): void
    {
        config(['services.module_api.key' => 'shared-secret', 'services.payment_service.url' => 'http://payments.test/api/payment-status']);
        Http::fake(['payments.test/*' => Http::response(['status' => 200, 'status_message' => 'Payment Not Found', 'data' => null])]);

        PaymentStatusClient::status(1);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'payments.test') && $request->hasHeader('X-Module-Key', 'shared-secret');
        });
    }

    public function test_lookup_shows_own_and_joined_bookings_but_not_other_members_bookings(): void
    {
        $this->asMember();
        $own = $this->demoMember()->bookings()->first();
        $other = Booking::where('member_id', '!=', $this->demoMember()->user_id)->firstOrFail();

        $this->get('/payments/booking-lookup?bookingID=' . $other->id)
            ->assertOk()
            ->assertSee('No booking found');

        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/api/booking-details'));

        BookingParticipant::create(['booking_id' => $other->id, 'member_id' => $this->demoMember()->user_id]);

        foreach ([$own, $other] as $booking) {
            $this->get('/payments/booking-lookup?bookingID=' . $booking->id)
                ->assertOk()
                ->assertDontSee('No booking found');
        }

        Http::assertSent(fn ($request) => str_contains($request->url(), '/api/booking-details') && $request['bookingID'] == $other->id);
    }

    public function test_lookup_shows_an_admin_any_booking(): void
    {
        $admin = User::where('email', 'admin@tarc.edu.my')->firstOrFail();
        Member::create(['user_id' => $admin->id, 'member_no' => 'M0099', 'joined_at' => now(), 'email' => $admin->email]);
        $this->actingAs($admin);
        $other = Booking::where('member_id', '!=', $admin->id)->firstOrFail();

        $this->get('/payments/booking-lookup?bookingID=' . $other->id)
            ->assertOk()
            ->assertDontSee('No booking found');
    }

    public function test_split_is_refused_when_a_share_would_be_under_two_ringgit(): void
    {
        $this->asMember();
        $booking = $this->pendingBooking();
        $payment = $this->pendingPayment($booking, null);
        $payment->update(['amount' => 5.00]);

        foreach ([['Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002'], ['Lim Wei Jie', 'limwj@student.tarc.edu.my', 'M0003']] as [$name, $email, $number]) {
            $user = User::create(['name' => $name, 'email' => $email, 'password' => 'password', 'status' => 'active']);
            Member::create(['user_id' => $user->id, 'member_no' => $number, 'joined_at' => now(), 'email' => $email]);
            $booking->bookingParticipants()->create(['member_id' => $user->id]);
        }

        $this->post('/split', ['payment_id' => $payment->id])
            ->assertSessionHasErrors(['players' => 'Each share must be at least RM2.00.']);

        $this->assertCount(0, $payment->shares()->get());

        $booking->bookingParticipants()->latest('id')->first()->delete();

        $this->post('/split', ['payment_id' => $payment->id])
            ->assertSessionHasNoErrors();

        $this->assertCount(2, $payment->shares()->get());
    }

    private function approvedEventRequest(): Booking
    {
        return Booking::create([
            'member_id' => $this->demoMember()->user_id,
            'unit_id' => Unit::where('name', 'Court 2')->first()->id,
            'booking_as' => 'student',
            'starts_at' => '2027-02-01 09:00:00',
            'ends_at' => '2027-02-01 12:00:00',
            'status' => 'pending',
            'purpose' => 'Club welcome day',
            'qr_token' => Str::random(32),
        ]);
    }

    public function test_event_payment_rows_are_made_at_approval_and_not_moved_by_the_page(): void
    {
        Mail::fake();
        $this->travelTo('2026-12-07 10:00:00');
        $event = $this->approvedEventRequest();

        $this->asAdmin()->post('/admin/events/' . $event->id . '/approve')->assertRedirect(route('booking.admin.event-approval'));

        $deposit = $event->payments()->where('type', 'deposit')->firstOrFail();
        $balance = $event->payments()->where('type', 'balance')->firstOrFail();
        $this->assertSame('2026-12-21 10:00:00', $deposit->due_at->format('Y-m-d H:i:s'));
        $this->assertSame('2027-01-25 09:00:00', $balance->due_at->format('Y-m-d H:i:s'));

        $this->travelTo('2026-12-10 08:00:00');
        $this->asMember()->get('/events/payment?booking=' . $event->id)->assertOk();

        $this->assertSame(2, $event->payments()->count());
        $this->assertEquals($deposit->due_at, $deposit->fresh()->due_at);
        $this->assertEquals($balance->due_at, $balance->fresh()->due_at);
    }

    public function test_event_page_without_rows_uses_the_approval_time_not_the_visit_time(): void
    {
        $this->travelTo('2026-12-07 10:00:00');
        $event = $this->approvedEventRequest();
        $event->update(['approved_by' => $this->demoAdmin()->user_id]);
        DB::table('bookings')->where('id', $event->id)->update(['updated_at' => '2026-12-07 10:00:00']);

        $this->travelTo('2026-12-10 08:00:00');
        $this->asMember()->get('/events/payment?booking=' . $event->id)->assertOk();

        $this->assertSame('2026-12-21 10:00:00', $event->payments()->where('type', 'deposit')->first()->due_at->format('Y-m-d H:i:s'));
        $this->assertSame(2, $event->payments()->count());
    }
}
