<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Penalty;
use App\Models\User;
use App\Services\BookingServiceClient;
use App\Services\EligibilityClient;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ServiceClientTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());
        config(['services.stripe.key' => null, 'services.stripe.secret' => null]);
    }

    private function alumniBooking(): Booking
    {
        $booking = $this->demoMember()->bookings()->whereNull('purpose')->first();
        $booking->update([
            'booking_as' => 'alumni',
            'starts_at' => '2027-01-06 19:00:00',
            'ends_at' => '2027-01-06 20:00:00',
        ]);

        return $booking;
    }

    private function pendingPayment(): Payment
    {
        return Payment::create([
            'booking_id' => $this->alumniBooking()->id,
            'type' => 'booking',
            'status' => 'pending',
            'subtotal' => 15.00,
            'discount' => 0,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
        ]);
    }

    private function fakeServices($bookingData, $memberData): void
    {
        Http::fake([
            '*/api/stub/booking-details*' => Http::response(['status' => 200, 'status_message' => 'Booking Found', 'data' => $bookingData]),
            '*/api/member/eligibility*' => Http::response(['status' => 200, 'status_message' => 'Member Found', 'data' => $memberData]),
        ]);
    }

    private function payGateway(Payment $payment)
    {
        return $this->from('/checkout/gateway?payment=' . $payment->id)
            ->followingRedirects()
            ->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card']);
    }

    public function test_booking_client_returns_the_data(): void
    {
        Http::fake(['*' => Http::response(['status' => 200, 'status_message' => 'Booking Found', 'data' => ['bookingID' => 7, 'players' => 3]])]);

        $this->assertSame(['bookingID' => 7, 'players' => 3], BookingServiceClient::details(7));

        Http::assertSent(function ($request) {
            return $request['bookingID'] == 7 && str_starts_with($request['requestID'], 'M4-') && $request['timeStamp'] !== null;
        });
    }

    public function test_booking_client_returns_null_on_500_and_timeout(): void
    {
        Http::fake([
            '*' => Http::sequence()
                ->push(['status' => 500, 'status_message' => 'Server Error', 'data' => ['bookingID' => 7]], 500)
                ->pushFailedConnection(),
        ]);

        $this->assertNull(BookingServiceClient::details(7));
        $this->assertNull(BookingServiceClient::details(7));
    }

    public function test_eligibility_client_returns_the_data(): void
    {
        config(['services.member_service.url' => '', 'app.url' => 'http://localhost:8000']);
        Http::fake(['*' => Http::response(['status' => 200, 'status_message' => 'Member Found', 'data' => ['userID' => 5, 'banned' => false]])]);

        $this->assertSame(['userID' => 5, 'banned' => false], EligibilityClient::check(5));

        Http::assertSent(function ($request) {
            return str_starts_with($request->url(), 'http://localhost:8000/api/member/eligibility?')
                && $request['userID'] == 5
                && str_starts_with($request['requestID'], 'M4-');
        });
    }

    public function test_eligibility_client_returns_null_on_500_and_timeout(): void
    {
        Http::fake([
            '*' => Http::sequence()
                ->push(['status' => 500, 'status_message' => 'Server Error', 'data' => ['userID' => 5]], 500)
                ->pushFailedConnection(),
        ]);

        $this->assertNull(EligibilityClient::check(5));
        $this->assertNull(EligibilityClient::check(5));
    }

    public function test_m1_eligibility_service_returns_the_fields_m4_reads(): void
    {
        $member = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail()->member;

        $result = $this->getJson('/api/member/eligibility?requestID=M4-1&timeStamp=2026-12-08 10:00:00&userID=' . $member->user_id)
            ->assertOk()
            ->json();

        $this->assertSame('M4-1', $result['requestID']);
        $this->assertSame($member->user_id, $result['data']['userID']);
        $this->assertSame('active', $result['data']['accountStatus']);
        $this->assertFalse($result['data']['banned']);
        $this->assertArrayHasKey('banUntil', $result['data']);
    }

    public function test_booking_stub_returns_players_and_price(): void
    {
        $booking = $this->alumniBooking();
        $friend = User::create(['name' => 'Aisyah Rahman', 'email' => 'aisyah@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);
        Member::create(['user_id' => $friend->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $friend->email]);
        $booking->bookingParticipants()->create(['member_id' => $friend->id]);

        $this->getJson('/api/stub/booking-details?requestID=M4-1&timeStamp=2026-12-07 10:00:00&bookingID=' . $booking->id)
            ->assertOk()
            ->assertJsonPath('data.players', 2)
            ->assertJsonPath('data.price', '15.00');
    }

    public function test_member_stub_returns_role_status_and_ban(): void
    {
        $member = $this->demoMember();
        $url = '/api/stub/member-eligibility?requestID=M4-1&timeStamp=2026-12-07 10:00:00&userID=' . $member->user_id;

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('status_message', 'Member Found')
            ->assertJsonPath('requestID', 'M4-1')
            ->assertJsonPath('data.userID', $member->user_id)
            ->assertJsonPath('data.role', 'student')
            ->assertJsonPath('data.accountStatus', 'active')
            ->assertJsonPath('data.banned', false)
            ->assertJsonPath('data.banUntil', null);

        Penalty::create(['member_id' => $member->user_id, 'amount' => 0, 'reason' => 'No-show', 'type' => 'ban', 'ends_at' => '2099-01-03 10:00:00', 'status' => 'active']);
        Penalty::create(['member_id' => $member->user_id, 'amount' => 0, 'reason' => 'Old no-show', 'type' => 'ban', 'ends_at' => '2020-01-01 10:00:00', 'status' => 'active']);

        $this->getJson($url)
            ->assertJsonPath('data.banned', true)
            ->assertJsonPath('data.banUntil', '2099-01-03 10:00:00');
    }

    public function test_member_stub_ignores_lifted_and_expired_bans(): void
    {
        $member = $this->demoMember();
        $url = '/api/stub/member-eligibility?requestID=M4-1&timeStamp=2026-12-07 10:00:00&userID=' . $member->user_id;

        Penalty::create(['member_id' => $member->user_id, 'amount' => 0, 'reason' => 'Lifted', 'type' => 'ban', 'ends_at' => '2099-01-03 10:00:00', 'status' => 'lifted']);
        Penalty::create(['member_id' => $member->user_id, 'amount' => 0, 'reason' => 'Expired', 'type' => 'ban', 'ends_at' => '2020-01-01 10:00:00', 'status' => 'active']);

        $this->getJson($url)
            ->assertJsonPath('data.banned', false)
            ->assertJsonPath('data.banUntil', null);
    }

    public function test_member_stub_ignores_rental_penalties(): void
    {
        $member = $this->demoMember();
        $url = '/api/stub/member-eligibility?requestID=M4-1&timeStamp=2026-12-07 10:00:00&userID=' . $member->user_id;

        Penalty::create(['member_id' => $member->user_id, 'amount' => 5, 'reason' => 'Late return', 'type' => 'rental', 'ends_at' => '2099-01-03 10:00:00', 'status' => 'active']);

        $this->getJson($url)
            ->assertJsonPath('data.banned', false)
            ->assertJsonPath('data.banUntil', null);

        Penalty::create(['member_id' => $member->user_id, 'amount' => 0, 'reason' => 'No-show', 'type' => 'ban', 'ends_at' => '2099-01-03 10:00:00', 'status' => 'active']);

        $this->getJson($url)->assertJsonPath('data.banned', true);
    }

    public function test_stubs_return_400_on_bad_input(): void
    {
        $this->getJson('/api/stub/member-eligibility?timeStamp=2026-12-07 10:00:00&userID=1')
            ->assertStatus(400)
            ->assertJsonPath('status_message', 'Invalid Request');
        $this->getJson('/api/stub/member-eligibility?requestID=R1&timeStamp=2026-12-07 10:00:00&userID=abc')
            ->assertStatus(400)
            ->assertJsonPath('requestID', 'R1');
        $this->getJson('/api/stub/booking-details?requestID=R1&timeStamp=2026-12-07 10:00:00&bookingID=abc')
            ->assertStatus(400);
    }

    public function test_checkout_shows_players_and_status_from_the_service(): void
    {
        $this->fakeServices(['status' => 'confirmed', 'players' => 3], []);

        $this->get('/checkout?booking=' . $this->alumniBooking()->id)
            ->assertOk()
            ->assertSee('Players: 3')
            ->assertSee('Status: confirmed')
            ->assertSee('RM17.90');
    }

    public function test_checkout_still_works_when_the_booking_service_is_down(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->get('/checkout?booking=' . $this->alumniBooking()->id)
            ->assertOk()
            ->assertSee('Booking service unavailable')
            ->assertSee('RM17.90');
    }

    public function test_checkout_refuses_a_booking_the_service_says_is_cancelled(): void
    {
        $this->fakeServices(['status' => 'cancelled', 'players' => 2], []);

        $this->get('/checkout?booking=' . $this->alumniBooking()->id)
            ->assertOk()
            ->assertSee("so it can't be paid")
            ->assertDontSee('Pay RM17.90');
    }

    public function test_submitting_checkout_is_refused_when_the_service_says_no_show(): void
    {
        $this->fakeServices(['status' => 'no_show', 'players' => 2], []);
        $booking = $this->alumniBooking();

        $this->followingRedirects()
            ->post('/checkout', ['booking_id' => $booking->id])
            ->assertSee("so it can't be paid");

        $this->assertSame(0, Payment::count());
    }

    public function test_pay_is_blocked_when_banned(): void
    {
        $this->fakeServices([], ['accountStatus' => 'active', 'banned' => true, 'banUntil' => '2099-01-03 10:00:00']);
        $payment = $this->pendingPayment();

        $this->payGateway($payment)
            ->assertOk()
            ->assertSee("Your account can't make payments right now. Banned until 2099-01-03 10:00:00.");

        Http::assertSent(function ($request) {
            return $request['userID'] == $this->demoMember()->user_id;
        });
    }

    public function test_pay_is_blocked_when_suspended(): void
    {
        $this->fakeServices([], ['accountStatus' => 'suspended', 'banned' => false, 'banUntil' => null]);

        $this->payGateway($this->pendingPayment())
            ->assertOk()
            ->assertSee("Your account can't make payments right now.")
            ->assertDontSee('Stripe keys are not set');
    }

    public function test_pay_is_blocked_when_the_member_service_is_down(): void
    {
        Http::fake(['*' => Http::response('Server Error', 500)]);

        $this->payGateway($this->pendingPayment())
            ->assertOk()
            ->assertSee('Member service unavailable, please try again.');
    }

    public function test_pay_goes_on_to_stripe_when_eligible(): void
    {
        $this->fakeServices([], ['accountStatus' => 'active', 'banned' => false, 'banUntil' => null]);

        $this->payGateway($this->pendingPayment())
            ->assertOk()
            ->assertSee('Stripe keys are not set');
    }

    public function test_paying_a_share_is_blocked_when_banned(): void
    {
        $this->fakeServices([], ['accountStatus' => 'active', 'banned' => true, 'banUntil' => null]);
        $payment = $this->pendingPayment();
        $share = $payment->shares()->create(['member_id' => $this->demoMember()->user_id, 'amount' => 17.90, 'status' => 'pending']);

        $this->followingRedirects()
            ->post('/split/shares/' . $share->id . '/pay', ['method' => 'card'])
            ->assertOk()
            ->assertSee("Your account can't make payments right now.")
            ->assertDontSee('Stripe keys are not set');
    }
}
