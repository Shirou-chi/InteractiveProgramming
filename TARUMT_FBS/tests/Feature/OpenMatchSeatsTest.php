<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\Member;
use App\Models\OpenMatch;
use App\Models\Payment;
use App\Models\PaymentShare;
use App\Models\PromoCode;
use App\Models\Refund;
use App\Models\StudentProfile;
use App\Models\Unit;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingRules;
use App\Services\OpenMatchSeats;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class OpenMatchSeatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-07 10:00:00');
        $this->seed(DemoSeeder::class);
        config(['services.stripe.key' => null, 'services.stripe.secret' => null]);

        Http::fake([
            '*/api/booking-details*' => Http::response(['status' => 200, 'status_message' => 'Booking Found', 'data' => ['status' => 'pending', 'players' => 4]]),
            '*/api/member/eligibility*' => Http::response(['status' => 200, 'status_message' => 'Member Found', 'data' => ['accountStatus' => 'active', 'banned' => false, 'banUntil' => null]]),
        ]);
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);

        parent::tearDown();
    }

    private function host(): Member
    {
        return User::where('email', 'demo.alumni@example.com')->firstOrFail()->member;
    }

    private function student(string $name, string $email, string $no): Member
    {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => 'password', 'status' => 'active', 'email_verified_at' => now()]);
        $member = Member::create(['user_id' => $user->id, 'member_no' => $no, 'joined_at' => now(), 'email' => $email]);
        StudentProfile::create(['member_id' => $member->user_id, 'student_id' => '24WMR' . substr($no, -5), 'programme' => 'Software Engineering']);

        return $member;
    }

    private function booking(string $startsAt = '2026-12-09 20:00:00', string $court = 'Court 2', int $pax = 4): Booking
    {
        $booking = Booking::create([
            'member_id' => $this->host()->user_id,
            'unit_id' => Unit::where('name', $court)->firstOrFail()->id,
            'booking_as' => 'alumni',
            'starts_at' => $startsAt,
            'ends_at' => date('Y-m-d H:i:s', strtotime($startsAt) + 3600),
            'status' => 'pending',
            'qr_token' => Str::random(32),
        ]);
        OpenMatch::create(['booking_id' => $booking->id, 'status' => 'open', 'target_pax' => $pax]);

        return $booking;
    }

    private function held(string $startsAt = '2026-12-09 20:00:00', string $court = 'Court 2', int $pax = 4): Booking
    {
        $booking = $this->booking($startsAt, $court, $pax);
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
        $payment->shares()->create([
            'member_id' => $booking->member_id,
            'amount' => OpenMatchSeats::hostSen(17.90, $pax) / 100,
            'status' => 'paid',
            'reference' => 'pi_host_' . $booking->id,
        ]);

        return $booking;
    }

    private function payment(Booking $booking): Payment
    {
        return $booking->payments()->firstOrFail();
    }

    private function paidJoiner(Booking $booking, Member $member, float $amount = 4.47): PaymentShare
    {
        BookingParticipant::create(['booking_id' => $booking->id, 'member_id' => $member->user_id]);

        return $this->payment($booking)->shares()->create([
            'member_id' => $member->user_id,
            'amount' => $amount,
            'status' => 'paid',
            'reference' => 'pi_joiner_' . $member->user_id,
        ]);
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

    private function refundCalls($client): array
    {
        return array_values(array_filter($client->calls, fn ($call) => str_ends_with($call[1], '/v1/refunds')));
    }

    private function paidSession(PaymentShare $share, string $id): array
    {
        return [
            'id' => $id,
            'object' => 'checkout.session',
            'payment_status' => 'paid',
            'amount_total' => (int) round($share->amount * 100),
            'metadata' => ['share_id' => (string) $share->id],
            'payment_intent' => ['id' => 'pi_' . $id, 'object' => 'payment_intent'],
        ];
    }

    private function payShareThroughStripe(PaymentShare $share, string $id): void
    {
        $this->fakeStripe(['id' => $id, 'object' => 'checkout.session', 'url' => 'https://checkout.stripe.test/' . $id]);
        $this->post('/split/shares/' . $share->id . '/pay', ['method' => 'card'])->assertRedirect('https://checkout.stripe.test/' . $id);

        $this->fakeStripe($this->paidSession($share->fresh(), $id));
        $this->get('/checkout/success?session_id=' . $id)->assertRedirect();
    }

    public function test_seat_price_is_floored_and_the_host_carries_the_leftover_sen(): void
    {
        $this->assertSame(447, OpenMatchSeats::seatSen(17.90, 4));
        $this->assertSame(449, OpenMatchSeats::hostSen(17.90, 4));
        $this->assertSame(333, OpenMatchSeats::seatSen(10.00, 3));
        $this->assertSame(334, OpenMatchSeats::hostSen(10.00, 3));
        $this->assertSame(1790, OpenMatchSeats::hostSen(17.90, 4) + 3 * OpenMatchSeats::seatSen(17.90, 4));
    }

    public function test_host_checkout_shows_the_seat_price_and_the_rules(): void
    {
        $booking = $this->booking();
        $this->actingAs($this->host()->user);

        $this->get('/checkout?booking=' . $booking->id)
            ->assertOk()
            ->assertSee('You pay for your seat: RM4.49 (court RM17.90 for 4 players)')
            ->assertSee("If your match isn't full 2 hours before start, you pay for the empty seats. If fewer than 2 players join, it's cancelled and refunded.", false)
            ->assertSee('Pay RM4.49')
            ->assertDontSee('Split the bill');
    }

    public function test_host_pays_their_seat_and_the_booking_stays_pending_and_held(): void
    {
        $booking = $this->booking();
        $this->actingAs($this->host()->user);

        $this->fakeStripe(['id' => 'cs_host', 'object' => 'checkout.session', 'url' => 'https://checkout.stripe.test/cs_host']);
        $this->post('/checkout/gateway', ['booking_id' => $booking->id, 'method' => 'card'])->assertRedirect('https://checkout.stripe.test/cs_host');

        $payment = $this->payment($booking);
        $this->assertSame('17.90', $payment->amount);
        $this->assertTrue($payment->due_at->eq('2026-12-07 10:15:00'));
        $share = $payment->shares()->firstOrFail();
        $this->assertSame('4.49', $share->amount);
        $this->assertSame('pending', $share->status);
        $this->assertFalse($booking->isHeldOpenMatch());

        $this->fakeStripe($this->paidSession($share, 'cs_host'));
        $this->get('/checkout/success?session_id=cs_host')->assertRedirect(route('payment.split-status', ['payment' => $payment->id]));

        $this->assertSame('paid', $share->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('pending', $booking->fresh()->status);
        $this->assertTrue($payment->fresh()->due_at->eq('2026-12-09 18:00:00'));
        $this->assertTrue($booking->isHeldOpenMatch());

        $this->get('/split/status?payment=' . $payment->id)->assertOk()->assertSee('Waiting for players: 1 of 4 paid');
        $this->get('/bookings')->assertOk()->assertSee('Waiting for players: 1 of 4 paid')->assertSee('deadline Wed 9 Dec, 18:00');
    }

    public function test_held_match_keeps_the_slot_past_fifteen_minutes_and_is_listed(): void
    {
        $booking = $this->held();
        $this->travelTo('2026-12-07 11:00:00');

        $this->assertTrue(BookingRules::activeBookings()->whereKey($booking->id)->exists());
        $this->assertTrue(AvailabilityService::onlyTaken(Booking::query())->whereKey($booking->id)->exists());
        $this->assertFalse(BookingRules::hasRoom($booking->unit, $booking->starts_at, $booking->ends_at));
        $this->assertSame(1, BookingRules::unpaidHolds($this->host())->count());

        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());
        $this->get('/matches')->assertOk()->assertSee('Badminton Court 2')->assertSee('RM4.47 per seat');
    }

    public function test_pending_booking_without_a_paid_host_seat_still_expires_after_fifteen_minutes(): void
    {
        $booking = $this->booking();
        $this->travelTo('2026-12-07 10:20:00');

        $this->assertFalse($booking->isHeldOpenMatch());
        $this->assertFalse(BookingRules::activeBookings()->whereKey($booking->id)->exists());
    }

    public function test_joining_a_paid_match_makes_a_pending_share_and_sends_the_joiner_to_pay(): void
    {
        $booking = $this->held();
        $match = $booking->openMatch;
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());

        $this->get('/matches')->assertSee('Pay RM4.47 for your seat');

        $payment = $this->payment($booking);
        $this->post('/matches/' . $match->id . '/join')->assertRedirect(route('payment.split-status', ['payment' => $payment->id]));

        $share = $payment->shares()->where('member_id', $this->demoMember()->user_id)->firstOrFail();
        $this->assertSame('4.47', $share->amount);
        $this->assertSame('pending', $share->status);
        $this->assertTrue($booking->bookingParticipants()->where('member_id', $this->demoMember()->user_id)->exists());

        $this->get('/split/status?payment=' . $payment->id)->assertOk()->assertSee('Pay my share RM4.47');
    }

    public function test_unpaid_joiner_loses_the_seat_after_fifteen_minutes(): void
    {
        $booking = $this->held(pax: 2);
        $match = $booking->openMatch;
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());
        $this->post('/matches/' . $match->id . '/join');
        $this->assertSame('closed', $match->fresh()->status);

        $this->travelTo('2026-12-07 10:10:00');
        $this->artisan('payments:open-matches')->assertSuccessful();
        $this->assertSame(1, $booking->bookingParticipants()->count());

        $this->travelTo('2026-12-07 10:16:00');
        $this->artisan('payments:open-matches')->assertSuccessful();

        $share = $this->payment($booking)->shares()->where('member_id', $this->demoMember()->user_id)->firstOrFail();
        $this->assertSame('expired', $share->status);
        $this->assertSame(0, $booking->bookingParticipants()->count());
        $this->assertSame('open', $match->fresh()->status);
        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_listing_the_matches_frees_an_unpaid_seat_too(): void
    {
        $booking = $this->held();
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());
        $this->post('/matches/' . $booking->openMatch->id . '/join');

        $this->travelTo('2026-12-07 10:16:00');
        $this->get('/matches')->assertOk()->assertSee('1 of 4 players');

        $this->assertSame(0, $booking->bookingParticipants()->count());
    }

    public function test_only_paid_seats_fill_the_match_and_confirm_the_booking(): void
    {
        $booking = $this->held(pax: 2);
        $payment = $this->payment($booking);
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());

        $this->post('/matches/' . $booking->openMatch->id . '/join');
        $share = $payment->shares()->where('member_id', $this->demoMember()->user_id)->firstOrFail();
        $this->assertSame('8.95', $share->amount);
        $this->assertSame('pending', $booking->fresh()->status);

        $this->payShareThroughStripe($share, 'cs_joiner');

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertSame('closed', $booking->openMatch->fresh()->status);
    }

    public function test_one_paid_seat_does_not_confirm_a_match_that_is_not_full(): void
    {
        $booking = $this->held();
        $payment = $this->payment($booking);
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());

        $this->post('/matches/' . $booking->openMatch->id . '/join');
        $share = $payment->shares()->where('member_id', $this->demoMember()->user_id)->firstOrFail();
        $this->payShareThroughStripe($share, 'cs_joiner');

        $this->assertSame('paid', $share->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('pending', $booking->fresh()->status);
        $this->assertTrue($booking->isHeldOpenMatch());
    }

    public function test_paid_joiner_who_leaves_is_refunded_and_the_seat_reopens(): void
    {
        $booking = $this->held(pax: 2);
        $booking->openMatch->update(['status' => 'closed']);
        $joiner = $this->student('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $share = $this->paidJoiner($booking, $joiner, 8.95);
        $this->actingAs($joiner->user);
        $client = $this->fakeStripe(['id' => 're_1', 'object' => 'refund']);

        $this->post('/matches/' . $booking->openMatch->id . '/leave')->assertRedirect(route('booking.open-match'));

        $this->assertCount(1, $this->refundCalls($client));
        $this->assertSame('refunded', $share->fresh()->status);
        $this->assertSame(0, $booking->bookingParticipants()->count());
        $this->assertSame('open', $booking->openMatch->fresh()->status);
        $this->assertSame(8.95, (float) Refund::where('payment_share_id', $share->id)->firstOrFail()->amount);
        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_nobody_can_join_or_leave_after_the_deadline(): void
    {
        $booking = $this->held();
        $joiner = $this->student('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $this->paidJoiner($booking, $joiner);
        $this->travelTo('2026-12-09 18:01:00');

        $this->actingAs($joiner->user);
        $this->post('/matches/' . $booking->openMatch->id . '/leave')
            ->assertSessionHasErrors(['match' => "You can't leave within 2 hours of the start."]);

        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());
        $this->get('/matches')->assertDontSee('Badminton Court 2');
        $this->post('/matches/' . $booking->openMatch->id . '/join')
            ->assertSessionHasErrors(['match' => 'The deadline to join this match has passed.']);
        $this->assertSame(1, $booking->bookingParticipants()->count());
    }

    public function test_deadline_below_the_minimum_cancels_and_refunds_every_paid_share(): void
    {
        $booking = $this->held();
        $booking->unit->update(['min_pax' => 3]);
        $joiner = $this->student('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $this->paidJoiner($booking, $joiner);
        $client = $this->fakeStripe(['id' => 're_1', 'object' => 'refund']);

        $this->travelTo('2026-12-09 17:59:00');
        $this->artisan('payments:open-matches')->assertSuccessful();
        $this->assertSame('pending', $booking->fresh()->status);

        $this->travelTo('2026-12-09 18:01:00');
        $this->artisan('payments:open-matches')->assertSuccessful();

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertCount(2, $this->refundCalls($client));
        $this->assertSame(['refunded', 'refunded'], $this->payment($booking)->shares()->orderBy('id')->pluck('status')->all());
        $this->assertSame('refunded', $this->payment($booking)->fresh()->status);
        $this->assertTrue($this->host()->user->notifications()->where('message', 'like', '%was cancelled%Fewer than 3 players joined%')->exists());
        $this->assertTrue($joiner->user->notifications()->where('message', 'like', '%was cancelled%')->exists());
        $this->assertFalse(BookingRules::activeBookings()->whereKey($booking->id)->exists());
    }

    public function test_deadline_with_enough_players_asks_the_host_to_pay_the_empty_seats(): void
    {
        $booking = $this->held();
        $payment = $this->payment($booking);
        $joiner = $this->student('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $this->paidJoiner($booking, $joiner);

        $this->travelTo('2026-12-09 18:01:00');
        $this->artisan('payments:open-matches')->assertSuccessful();

        $this->assertSame('pending', $booking->fresh()->status);
        $this->assertTrue($booking->isHeldOpenMatch());
        $rest = $payment->shares()->where('member_id', $this->host()->user_id)->where('status', 'pending')->firstOrFail();
        $this->assertSame('8.94', $rest->amount);
        $this->assertTrue($this->host()->user->notifications()->where('message', 'like', 'Pay for 2 empty seats RM8.94 by Wed 9 Dec, 19:00.%')->exists());

        $this->artisan('payments:open-matches')->assertSuccessful();
        $this->assertSame(1, $payment->shares()->where('status', 'pending')->count());

        $this->actingAs($this->host()->user);
        $this->get('/bookings')->assertSee('Pay for 2 empty seats RM8.94 by Wed 9 Dec, 19:00')->assertSee('Pay for empty seats');
        $this->get('/split/status?payment=' . $payment->id)->assertSee('Pay for empty seats RM8.94');

        $this->payShareThroughStripe($rest, 'cs_rest');

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertSame('closed', $booking->openMatch->fresh()->status);
        $this->assertSame(1790, (int) round($payment->shares()->where('status', 'paid')->sum('amount') * 100));
    }

    public function test_empty_seats_are_also_charged_when_the_match_has_exactly_the_minimum(): void
    {
        $booking = $this->held();
        $payment = $this->payment($booking);
        $this->paidJoiner($booking, $this->student('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002'));
        $this->assertSame(2, $booking->unit->min_pax);

        $this->travelTo('2026-12-09 18:00:00');
        $this->artisan('payments:open-matches')->assertSuccessful();

        $this->assertSame(1, $payment->shares()->where('status', 'pending')->count());
    }

    public function test_host_who_misses_the_last_hour_is_cancelled_and_everyone_refunded(): void
    {
        $booking = $this->held();
        $payment = $this->payment($booking);
        $this->paidJoiner($booking, $this->student('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002'));

        $this->travelTo('2026-12-09 18:01:00');
        $this->artisan('payments:open-matches')->assertSuccessful();

        $client = $this->fakeStripe(['id' => 're_1', 'object' => 'refund']);
        $this->travelTo('2026-12-09 18:59:00');
        $this->artisan('payments:open-matches')->assertSuccessful();
        $this->assertSame('pending', $booking->fresh()->status);

        $this->travelTo('2026-12-09 19:01:00');
        $this->artisan('payments:open-matches')->assertSuccessful();

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertCount(2, $this->refundCalls($client));
        $this->assertSame(['refunded', 'refunded', 'expired'], $payment->shares()->orderBy('id')->pluck('status')->all());
        $this->assertTrue($this->host()->user->notifications()->where('message', 'like', '%empty seats were not paid for in time%')->exists());
    }

    public function test_free_match_is_hidden_from_alumni_and_refused(): void
    {
        $match = OpenMatch::firstOrFail();
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());
        $this->get('/matches')->assertSee('Badminton Court 4');

        $this->actingAs($this->host()->user);
        $this->get('/matches')->assertOk()->assertDontSee('Badminton Court 4');
        $this->post('/matches/' . $match->id . '/join')->assertSessionHasErrors(['match' => 'This match is for students and staff only.']);
        $this->assertSame(0, $match->booking->bookingParticipants()->count());
    }

    public function test_paid_match_stays_listed_for_alumni(): void
    {
        $this->held();
        $this->actingAs($this->host()->user);
        $user = User::create(['name' => 'Second Alumni', 'email' => 'alumni2@example.com', 'password' => 'password', 'status' => 'active', 'email_verified_at' => now()]);
        $other = Member::create(['user_id' => $user->id, 'member_no' => 'M9020', 'joined_at' => now(), 'email' => $user->email]);
        $other->alumniProfile()->create(['alumni_id' => 'A20-09020', 'graduation_year' => 2020, 'former_programme' => 'Software Engineering', 'verified_at' => now()]);

        $this->actingAs($user);
        $this->get('/matches')->assertOk()->assertSee('Badminton Court 2')->assertSee('RM4.47 per seat');
    }

    public function test_host_can_hold_two_open_matches_but_not_a_third(): void
    {
        $this->held('2026-12-09 20:00:00', 'Court 2');
        $this->held('2026-12-09 21:00:00', 'Court 3');
        $third = $this->booking('2026-12-09 22:00:00', 'Court 1');
        $this->actingAs($this->host()->user);

        $this->post('/checkout/gateway', ['booking_id' => $third->id, 'method' => 'card'])
            ->assertRedirect(route('payment.checkout', ['booking' => $third->id]))
            ->assertSessionHas('error', 'You already have 2 open matches waiting for players. Wait for one to fill up or cancel one first.');

        $this->assertSame(0, $third->payments()->count());
    }

    public function test_bill_cannot_be_split_by_email_on_a_booking_with_open_places(): void
    {
        $booking = $this->booking();
        $payment = Payment::create(['booking_id' => $booking->id, 'type' => 'booking', 'status' => 'pending', 'subtotal' => 15, 'discount' => 0, 'sst' => 0.90, 'fee' => 2, 'amount' => 17.90]);
        BookingParticipant::create(['booking_id' => $booking->id, 'member_id' => $this->student('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002')->user_id]);
        $this->actingAs($this->host()->user);

        $this->get('/split/new?payment=' . $payment->id)->assertRedirect(route('payment.checkout', ['booking' => $booking->id]));
        $this->post('/split', ['payment_id' => $payment->id])->assertRedirect(route('payment.checkout', ['booking' => $booking->id]));

        $this->assertSame(0, $payment->shares()->count());
    }

    public function test_email_split_without_open_places_still_works_and_is_not_a_held_match(): void
    {
        $booking = $this->booking();
        $booking->openMatch->delete();
        $payment = Payment::create(['booking_id' => $booking->id, 'type' => 'booking', 'status' => 'pending', 'subtotal' => 15, 'discount' => 0, 'sst' => 0.90, 'fee' => 2, 'amount' => 17.90]);
        $friend = $this->student('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        BookingParticipant::create(['booking_id' => $booking->id, 'member_id' => $friend->user_id]);
        $this->actingAs($this->host()->user);

        $this->post('/split', ['payment_id' => $payment->id])->assertRedirect(route('payment.split-status', ['payment' => $payment->id]));
        $this->assertSame(2, $payment->shares()->count());

        $payment->shares()->where('member_id', $this->host()->user_id)->update(['status' => 'paid']);
        $this->travelTo('2026-12-07 11:00:00');

        $this->assertFalse($booking->isHeldOpenMatch());
        $this->assertFalse(BookingRules::activeBookings()->whereKey($booking->id)->exists());
        $this->post('/split', ['payment_id' => $payment->id])->assertSessionHas('warning', 'This bill is already split.');
    }

    public function test_spare_places_cannot_be_posted_on_a_split_booking(): void
    {
        $booking = $this->booking();
        $booking->openMatch->delete();
        $payment = Payment::create(['booking_id' => $booking->id, 'type' => 'booking', 'status' => 'pending', 'subtotal' => 15, 'discount' => 0, 'sst' => 0.90, 'fee' => 2, 'amount' => 17.90]);
        $payment->shares()->create(['member_id' => $booking->member_id, 'amount' => 8.95, 'status' => 'paid']);
        $this->actingAs($this->host()->user);

        $this->post('/matches', ['booking_id' => $booking->id, 'target_pax' => 4])
            ->assertSessionHasErrors(['booking_id' => "This booking's bill is already split, so you can't post spare places."]);

        $this->assertSame(0, OpenMatch::where('booking_id', $booking->id)->count());
    }

    private function hostSeat(Booking $booking, string $session): PaymentShare
    {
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

        return $payment->shares()->create([
            'member_id' => $booking->member_id,
            'amount' => 4.49,
            'status' => 'pending',
            'reference' => $session,
        ]);
    }

    public function test_host_seat_paid_after_the_slot_was_taken_is_refunded_and_cancelled(): void
    {
        $booking = $this->booking();
        $share = $this->hostSeat($booking, 'cs_host');
        Booking::create([
            'member_id' => $this->student('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002')->user_id,
            'unit_id' => $booking->unit_id,
            'booking_as' => 'student',
            'starts_at' => $booking->starts_at,
            'ends_at' => $booking->ends_at,
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ]);
        $this->actingAs($this->host()->user);

        $client = $this->fakeStripe($this->paidSession($share, 'cs_host'));
        $this->get('/checkout/success?session_id=cs_host')
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('error', 'Sorry, this time slot was taken while you were paying, so your booking is not confirmed. Your payment is being refunded.');

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertCount(1, $this->refundCalls($client));
        $this->assertSame('refunded', $share->fresh()->status);
        $this->assertFalse($booking->isHeldOpenMatch());
    }

    public function test_host_seat_paid_over_the_two_held_matches_cap_is_refunded_and_cancelled(): void
    {
        $this->held('2026-12-09 20:00:00', 'Court 2');
        $this->held('2026-12-09 21:00:00', 'Court 3');
        $third = $this->booking('2026-12-09 22:00:00', 'Court 1');
        $share = $this->hostSeat($third, 'cs_third');
        $this->actingAs($this->host()->user);

        $client = $this->fakeStripe($this->paidSession($share, 'cs_third'));
        $this->get('/checkout/success?session_id=cs_third')
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('error', 'You already have 2 open matches waiting for players, so this booking is not confirmed. Your payment is being refunded.');

        $this->assertSame('cancelled', $third->fresh()->status);
        $this->assertCount(1, $this->refundCalls($client));
        $this->assertSame('refunded', $share->fresh()->status);
    }

    public function test_host_seat_paid_with_room_and_under_the_cap_is_held_until_the_deadline(): void
    {
        $this->held('2026-12-09 20:00:00', 'Court 2');
        $booking = $this->booking('2026-12-09 22:00:00', 'Court 1');
        $share = $this->hostSeat($booking, 'cs_second');
        $this->actingAs($this->host()->user);

        $this->fakeStripe($this->paidSession($share, 'cs_second'));
        $this->get('/checkout/success?session_id=cs_second')->assertRedirect(route('payment.split-status', ['payment' => $share->payment_id]));

        $this->assertSame('pending', $booking->fresh()->status);
        $this->assertTrue($booking->isHeldOpenMatch());
        $this->assertTrue($this->payment($booking)->due_at->eq('2026-12-09 20:00:00'));
    }

    public function test_late_payment_on_an_expired_seat_is_refunded_once_by_the_sync_command(): void
    {
        $booking = $this->held();
        $joiner = $this->student('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $share = $this->payment($booking)->shares()->create(['member_id' => $joiner->user_id, 'amount' => 4.47, 'status' => 'expired', 'reference' => 'cs_late']);
        $client = $this->fakeStripe([
            'id' => 'cs_late',
            'object' => 'checkout.session',
            'status' => 'complete',
            'payment_status' => 'paid',
            'amount_total' => 447,
            'payment_intent' => ['id' => 'pi_late', 'object' => 'payment_intent'],
        ]);

        $this->artisan('payments:sync-stripe')->assertSuccessful();

        $this->assertCount(1, $this->refundCalls($client));
        $this->assertSame('refunded', $share->fresh()->status);

        $this->artisan('payments:sync-stripe')->assertSuccessful();

        $this->assertCount(1, $this->refundCalls($client));
    }

    public function test_unpaid_session_on_an_expired_seat_is_not_refunded(): void
    {
        $booking = $this->held();
        $joiner = $this->student('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $share = $this->payment($booking)->shares()->create(['member_id' => $joiner->user_id, 'amount' => 4.47, 'status' => 'expired', 'reference' => 'cs_unpaid']);
        $client = $this->fakeStripe(['id' => 'cs_unpaid', 'object' => 'checkout.session', 'status' => 'expired', 'payment_status' => 'unpaid']);

        $this->artisan('payments:sync-stripe')->assertSuccessful();

        $this->assertCount(0, $this->refundCalls($client));
        $this->assertSame('expired', $share->fresh()->status);
    }

    public function test_paying_from_a_payment_link_after_seat_mode_ends_charges_the_full_amount(): void
    {
        $booking = $this->booking('2026-12-07 11:30:00');
        $share = $this->hostSeat($booking, 'cs_old');
        $payment = $share->payment;
        $this->actingAs($this->host()->user);

        $client = $this->fakeStripe(['id' => 'cs_full', 'object' => 'checkout.session', 'url' => 'https://checkout.stripe.test/cs_full']);
        $this->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card'])->assertRedirect('https://checkout.stripe.test/cs_full');

        $this->assertSame(0, $payment->shares()->count());
        $this->assertSame('cs_full', $payment->fresh()->reference);
        $session = collect($client->calls)->first(fn ($call) => str_ends_with($call[1], '/v1/checkout/sessions') && $call[0] === 'post');
        $this->assertStringContainsString('1790', json_encode($session[2]));
    }

    public function test_preparing_a_payment_after_seat_mode_ends_removes_the_old_host_seat(): void
    {
        $booking = $this->booking('2026-12-07 11:30:00');
        $share = $this->hostSeat($booking, 'cs_old');
        $payment = $share->payment;
        $this->actingAs($this->host()->user);

        $this->fakeStripe(['id' => 'cs_full', 'object' => 'checkout.session', 'url' => 'https://checkout.stripe.test/cs_full']);
        $this->post('/checkout/gateway', ['booking_id' => $booking->id, 'method' => 'card'])->assertRedirect('https://checkout.stripe.test/cs_full');

        $this->assertSame(0, $payment->shares()->count());
        $this->assertSame('cs_full', $payment->fresh()->reference);
    }

    public function test_abandoned_host_checkout_does_not_hold_a_promo_use(): void
    {
        $promo = PromoCode::create([
            'code' => 'SAVE10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'starts_at' => now()->subWeek(),
            'ends_at' => now()->addWeek(),
            'max_uses' => 1,
        ]);
        $booking = $this->booking();
        $this->actingAs($this->host()->user);

        $this->fakeStripe(['id' => 'cs_promo', 'object' => 'checkout.session', 'url' => 'https://checkout.stripe.test/cs_promo']);
        $this->post('/checkout/gateway', ['booking_id' => $booking->id, 'promo_code' => 'SAVE10', 'method' => 'card'])->assertRedirect('https://checkout.stripe.test/cs_promo');

        $this->assertSame(1, $promo->usesCount());

        $this->travelTo('2026-12-07 10:16:00');

        $this->assertSame(0, $promo->usesCount());
    }

    public function test_deadline_command_run_twice_makes_one_rest_share(): void
    {
        $booking = $this->held();
        $payment = $this->payment($booking);
        $this->paidJoiner($booking, $this->student('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002'));

        $this->travelTo('2026-12-09 18:01:00');
        $this->artisan('payments:open-matches')->assertSuccessful();
        $this->artisan('payments:open-matches')->assertSuccessful();

        $this->assertSame(2, $payment->shares()->where('member_id', $this->host()->user_id)->count());
        $this->assertSame(1, $payment->shares()->where('status', 'pending')->count());
        $this->assertSame(1, $this->host()->user->notifications()->where('message', 'like', 'Pay for 2 empty seats%')->count());
    }

    public function test_joiner_inside_the_fifteen_minute_hold_can_still_pay_after_the_deadline(): void
    {
        $booking = $this->held();
        $payment = $this->payment($booking);
        $joiner = User::where('email', 'demo@student.tarc.edu.my')->first();
        $this->travelTo('2026-12-09 17:55:00');
        $this->actingAs($joiner);
        $this->post('/matches/' . $booking->openMatch->id . '/join')->assertRedirect(route('payment.split-status', ['payment' => $payment->id]));
        $share = $payment->shares()->where('member_id', $joiner->member->user_id)->firstOrFail();

        $this->travelTo('2026-12-09 18:02:00');
        $this->artisan('payments:open-matches')->assertSuccessful();
        $this->assertSame('pending', $share->fresh()->status);
        $this->assertSame(1, $payment->shares()->where('status', 'pending')->count());

        $this->get('/split/status?payment=' . $payment->id)->assertOk()->assertSee('Pay my share RM4.47');
        $this->fakeStripe(['id' => 'cs_joiner', 'object' => 'checkout.session', 'url' => 'https://checkout.stripe.test/cs_joiner']);
        $this->post('/split/shares/' . $share->id . '/pay', ['method' => 'card'])->assertRedirect('https://checkout.stripe.test/cs_joiner');

        $this->travelTo('2026-12-09 18:11:00');
        $this->artisan('payments:open-matches')->assertSuccessful();
        $this->assertSame('expired', $share->fresh()->status);
    }

    public function test_reminders_skip_open_match_joiners_whose_hold_is_fifteen_minutes(): void
    {
        Mail::fake();
        $booking = $this->held();
        $joiner = $this->student('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        BookingParticipant::create(['booking_id' => $booking->id, 'member_id' => $joiner->user_id]);
        $this->payment($booking)->shares()->create(['member_id' => $joiner->user_id, 'amount' => 4.47, 'status' => 'pending']);

        $this->travelTo('2026-12-09 12:00:00');
        $this->artisan('payments:remind')->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_host_sees_the_empty_seats_row_on_home_after_the_deadline_until_the_last_hour(): void
    {
        $booking = $this->held();
        $this->paidJoiner($booking, $this->student('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002'));
        $this->actingAs($this->host()->user);

        $this->travelTo('2026-12-09 18:01:00');
        $this->artisan('payments:open-matches')->assertSuccessful();

        $this->get('/home')->assertOk()->assertSee('Pay for Badminton Court 2')->assertSee('Pay by 19:00');

        $this->travelTo('2026-12-09 19:01:00');

        $this->get('/home')->assertOk()->assertDontSee('Pay for Badminton Court 2');
    }

    public function test_leaving_with_a_failed_refund_keeps_the_seat_paid(): void
    {
        $booking = $this->held(pax: 2);
        $booking->openMatch->update(['status' => 'closed']);
        $joiner = $this->student('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $share = $this->paidJoiner($booking, $joiner, 8.95);
        $share->update(['paid_at' => '2026-12-01 09:00:00']);
        $this->actingAs($joiner->user);

        $this->post('/matches/' . $booking->openMatch->id . '/leave')
            ->assertSessionHasErrors(['match' => "We couldn't refund your seat right now. Please try again in a few minutes."]);

        $this->assertSame('paid', $share->fresh()->status);
        $this->assertSame('2026-12-01 09:00:00', $share->fresh()->paid_at->format('Y-m-d H:i:s'));
        $this->assertSame(1, $booking->bookingParticipants()->count());
        $this->assertSame('closed', $booking->openMatch->fresh()->status);
    }
}
