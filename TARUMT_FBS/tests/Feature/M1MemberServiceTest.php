<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace Tests\Feature;

use App\Models\Penalty;
use App\Models\User;
use App\Services\NoShowClient;
use App\Services\PenaltyService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class M1MemberServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->withHeaders(['X-Module-Key' => 'test-module-key']);
        Mail::fake();
        $this->seed(DemoSeeder::class);
    }

    public function test_eligibility_returns_the_envelope_for_an_unbanned_member(): void
    {
        $member = $this->demoMember();

        $this->getJson($this->eligibilityUrl($member->user_id))
            ->assertOk()
            ->assertJsonStructure(['status', 'status_message', 'requestID', 'timeStamp', 'data' => ['userID', 'role', 'accountStatus', 'banned', 'banUntil']])
            ->assertJsonPath('status', 200)
            ->assertJsonPath('status_message', 'Member Found')
            ->assertJsonPath('requestID', 'M4-1')
            ->assertJsonPath('data.userID', $member->user_id)
            ->assertJsonPath('data.role', 'student')
            ->assertJsonPath('data.accountStatus', 'active')
            ->assertJsonPath('data.banned', false)
            ->assertJsonPath('data.banUntil', null);
    }

    public function test_eligibility_rejects_bad_input(): void
    {
        $this->getJson('/api/member/eligibility?timeStamp=2026-12-07 10:00:00&userID=1')
            ->assertStatus(400)
            ->assertJsonPath('status', 400)
            ->assertJsonPath('status_message', 'Invalid Request')
            ->assertJsonPath('data', null);
        $this->getJson('/api/member/eligibility?requestID=R1&userID=1')->assertStatus(400);
        $this->getJson('/api/member/eligibility?requestID=R1&timeStamp=2026-12-07 10:00:00')->assertStatus(400);
        $this->getJson('/api/member/eligibility?requestID=R1&timeStamp=2026-12-07 10:00:00&userID=abc')
            ->assertStatus(400)
            ->assertJsonPath('requestID', 'R1');
        $this->getJson('/api/member/eligibility?requestID=R1&timeStamp=2026-12-07 10:00:00&userID=1.5')->assertStatus(400);
    }

    public function test_eligibility_reports_member_not_found(): void
    {
        $admin = $this->demoAdmin();

        foreach ([999999, $admin->user_id] as $userId) {
            $this->getJson($this->eligibilityUrl($userId))
                ->assertOk()
                ->assertJsonPath('status_message', 'Member Not Found')
                ->assertJsonPath('data', null);
        }
    }

    public function test_eligibility_reports_active_and_appealed_bans_only(): void
    {
        $member = $this->demoMember();
        $url = $this->eligibilityUrl($member->user_id);

        $ban = PenaltyService::create($member, 'ban', 'No-show at Badminton Court 1');
        $this->getJson($url)
            ->assertJsonPath('data.banned', true)
            ->assertJsonPath('data.banUntil', $ban->ends_at->format('Y-m-d H:i:s'));

        $ban->update(['status' => 'appealed']);
        $this->getJson($url)->assertJsonPath('data.banned', true);

        $ban->update(['status' => 'lifted']);
        $this->getJson($url)->assertJsonPath('data.banned', false)->assertJsonPath('data.banUntil', null);

        $ban->update(['status' => 'active', 'ends_at' => now()->subMinute()]);
        $this->getJson($url)->assertJsonPath('data.banned', false)->assertJsonPath('data.banUntil', null);
    }

    public function test_fines_never_make_a_member_banned(): void
    {
        $member = $this->demoMember();

        PenaltyService::create($member, 'fine', 'Racket returned late', 10);
        PenaltyService::create($member, 'fine', 'Damaged shuttle tube', 25, 7);

        $this->getJson($this->eligibilityUrl($member->user_id))
            ->assertJsonPath('data.banned', false)
            ->assertJsonPath('data.banUntil', null);
    }

    public function test_eligibility_shows_suspended_account_and_needs_no_login(): void
    {
        $member = $this->demoMember();
        $member->user->update(['status' => 'suspended']);
        auth()->logout();

        $this->getJson($this->eligibilityUrl($member->user_id))
            ->assertOk()
            ->assertJsonPath('data.accountStatus', 'suspended');
    }

    public function test_eligibility_is_rate_limited(): void
    {
        $url = $this->eligibilityUrl($this->demoMember()->user_id);

        for ($i = 1; $i <= 60; $i++) {
            $this->getJson($url)->assertOk();
        }

        $this->getJson($url)->assertTooManyRequests();
        $this->getJson($this->eligibilityUrl($this->demoMember()->user_id + 1000))->assertOk();
    }

    public function test_no_show_client_returns_records(): void
    {
        config(['services.booking_noshow.url' => 'http://booking.test/api/no-shows']);
        Http::fake(['booking.test/*' => Http::response(['status' => 200, 'status_message' => 'No-Shows Found', 'data' => [['bookingID' => 1]]])]);

        $this->assertSame([['bookingID' => 1]], NoShowClient::fetch());

        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'http://booking.test/api/no-shows')
            && str_starts_with($request['requestID'], 'M1-')
            && $request['timeStamp'] !== null);
    }

    public function test_no_show_client_returns_null_when_the_service_fails(): void
    {
        Http::fake(['*' => fn () => throw new ConnectionException('down')]);
        $this->assertNull(NoShowClient::fetch());

        Http::fake(['*' => Http::response(['status' => 400, 'status_message' => 'Invalid Request', 'data' => null], 400)]);
        $this->assertNull(NoShowClient::fetch());
    }

    public function test_no_show_client_calls_m3_service_by_default(): void
    {
        config(['services.booking_noshow.url' => null, 'app.url' => 'http://fbs.test']);
        Http::fake(['*' => Http::response(['data' => []])]);

        $this->assertSame([], NoShowClient::fetch());
        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'http://fbs.test/api/no-shows'));
    }

    public function test_admin_imports_no_shows_once_as_three_day_bans(): void
    {
        $member = $this->demoMember();
        $booking = $member->bookings()->whereNull('purpose')->orderBy('id')->first();
        $booking->update(['starts_at' => '2026-12-05 19:00:00', 'status' => 'no_show']);
        $records = [
            ['bookingID' => $booking->id, 'memberID' => $member->user_id, 'facility' => 'Badminton', 'unit' => $booking->unit->name, 'startsAt' => '2026-12-05 19:00:00', 'markedAt' => '2026-12-05 19:16:00'],
            ['bookingID' => $booking->id + 1000, 'memberID' => $member->user_id, 'facility' => 'Badminton', 'unit' => 'Court 9', 'startsAt' => '2026-12-05 19:00:00', 'markedAt' => '2026-12-05 19:16:00'],
            ['bookingID' => 'abc'],
        ];
        Http::fake(['*' => Http::response(['status' => 200, 'status_message' => 'No-Shows Found', 'data' => $records])]);
        $admin = $this->demoAdmin()->user;

        $this->actingAs($admin)->post('/admin/appeals/import-no-shows')
            ->assertRedirect('/admin/appeals')
            ->assertSessionHas('status', "Created 1 booking ban. 2 didn't match a no-show booking here, so they were skipped.");

        $penalty = Penalty::firstOrFail();
        $this->assertSame($booking->id, $penalty->booking_id);
        $this->assertSame('ban', $penalty->type);
        $this->assertSame('active', $penalty->status);
        $this->assertSame('No-show: Badminton ' . $booking->unit->name . ' on 05 Dec 2026', $penalty->reason);
        $this->assertSame('12-hour', $penalty->length());
        $this->assertDatabaseHas('notifications', ['user_id' => $member->user_id, 'type' => 'ban']);

        $this->actingAs($admin)->post('/admin/appeals/import-no-shows')->assertSessionHas('status', "No new no-shows. 1 was already imported. 2 didn't match a no-show booking here, so they were skipped.");
        $this->assertSame(1, Penalty::count());
    }

    public function test_import_skips_a_booking_that_is_not_a_no_show_locally(): void
    {
        $member = $this->demoMember();
        $booking = $member->bookings()->whereNull('purpose')->orderBy('id')->first();
        $booking->update(['status' => 'checked_in', 'checked_in_at' => now()]);
        Http::fake(['*' => Http::response(['status' => 200, 'status_message' => 'No-Shows Found', 'data' => [
            ['bookingID' => $booking->id, 'memberID' => $member->user_id, 'facility' => 'Badminton', 'unit' => $booking->unit->name, 'startsAt' => $booking->starts_at->format('Y-m-d H:i:s'), 'markedAt' => '2026-12-05 19:16:00'],
        ]])]);

        $this->actingAs($this->demoAdmin()->user)->post('/admin/appeals/import-no-shows')
            ->assertSessionHas('status', "No new no-shows. 1 didn't match a no-show booking here, so it was skipped.");

        $this->assertSame(0, Penalty::count());
        $this->assertNull(PenaltyService::activeBan($member));
    }

    public function test_import_shows_an_error_when_the_booking_service_is_down(): void
    {
        Http::fake(['*' => fn () => throw new ConnectionException('down')]);

        $this->actingAs($this->demoAdmin()->user)->from('/admin/appeals')->post('/admin/appeals/import-no-shows')
            ->assertRedirect('/admin/appeals')
            ->assertSessionHasErrors(['import' => 'Booking service unavailable. Try again later.']);
        $this->assertSame(0, Penalty::count());
    }

    public function test_only_admins_can_import_no_shows(): void
    {
        Http::fake();
        auth()->logout();

        $this->post('/admin/appeals/import-no-shows')->assertRedirect(route('admin-login'));
        $this->actingAs($this->demoMember()->user)->post('/admin/appeals/import-no-shows')->assertForbidden();
        $this->actingAs(User::factory()->create())->post('/admin/appeals/import-no-shows')->assertForbidden();

        Http::assertNothingSent();
    }

    private function eligibilityUrl($userId)
    {
        return '/api/member/eligibility?requestID=M4-1&timeStamp=2026-12-07 10:00:00&userID=' . $userId;
    }
}
