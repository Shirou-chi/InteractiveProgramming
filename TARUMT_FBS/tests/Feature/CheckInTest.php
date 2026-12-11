<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace Tests\Feature;

use App\Http\Controllers\BookingApiController;
use App\Mail\BasicMail;
use App\Models\Booking;
use App\Models\Penalty;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class CheckInTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-07 10:00:00');
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'admin@tarc.edu.my')->first());
    }

    private function courtOneBooking(): Booking
    {
        return $this->demoMember()->bookings()->where('unit_id', Unit::where('name', 'Court 1')->first()->id)->first();
    }

    private function checkIn(string $token)
    {
        return $this->from('/admin/check-in')->post('/admin/check-in', ['qr_token' => $token]);
    }

    public function test_check_in_inside_the_window_works(): void
    {
        $booking = $this->courtOneBooking();
        $this->travelTo('2026-12-08 19:05:00');

        $this->checkIn($booking->qr_token)->assertRedirect(route('booking.admin.check-in'));

        $booking->refresh();
        $this->assertSame('checked_in', $booking->status);
        $this->assertSame('2026-12-08 19:05', $booking->checked_in_at->format('Y-m-d H:i'));

        $this->followingRedirects()->checkIn($booking->qr_token)->assertSee('already checked in');

        $this->get('/admin/check-in')->assertOk()->assertSee('Today · Tue 8 Dec')->assertSee('Demo Student')->assertSee('Checked-in');
    }

    public function test_check_in_by_ticket_number_works(): void
    {
        $booking = $this->courtOneBooking();
        $this->travelTo('2026-12-08 19:00:00');

        $this->checkIn('BK-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT))->assertRedirect(route('booking.admin.check-in'));

        $this->assertSame('checked_in', $booking->fresh()->status);
    }

    public function test_check_in_at_the_wrong_time_is_refused(): void
    {
        $booking = $this->courtOneBooking();
        $code = 'BK-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT);

        $this->checkIn($booking->qr_token)->assertSessionHasErrors(['qr_token']);
        $this->assertSame('confirmed', $booking->fresh()->status);

        $this->travelTo('2026-12-08 18:59:00');
        $this->checkIn($booking->qr_token)->assertSessionHasErrors(['qr_token' => 'Too early: ' . $code . ' starts Tue 8 Dec, 19:00. Check-in opens at 19:00 and closes at 19:15.']);

        $this->travelTo('2026-12-08 19:16:00');
        $this->checkIn($booking->qr_token)->assertSessionHasErrors(['qr_token' => 'Too late: ' . $code . ' started Tue 8 Dec, 19:00. Check-in closed at 19:15.']);

        $this->assertNull($booking->fresh()->checked_in_at);
        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_check_in_works_exactly_at_the_start_and_at_fifteen_minutes_after(): void
    {
        $booking = $this->courtOneBooking();
        $this->travelTo('2026-12-08 19:00:00');
        $this->checkIn($booking->qr_token)->assertRedirect(route('booking.admin.check-in'));
        $this->assertSame('checked_in', $booking->fresh()->status);

        $other = $this->demoMember()->bookings()->where('status', 'confirmed')->whereNull('purpose')->where('id', '!=', $booking->id)->first();
        $other->update(['starts_at' => '2026-12-08 20:00:00', 'ends_at' => '2026-12-08 21:00:00']);
        $this->travelTo('2026-12-08 20:15:00');
        $this->checkIn($other->qr_token)->assertRedirect(route('booking.admin.check-in'));
        $this->assertSame('checked_in', $other->fresh()->status);
    }

    public function test_no_show_job_still_waits_until_fifteen_minutes_after_the_start(): void
    {
        $booking = $this->courtOneBooking();

        $this->travelTo('2026-12-08 19:15:00');
        $this->post('/admin/check-in/no-shows');
        $this->assertSame('confirmed', $booking->fresh()->status);

        $this->travelTo('2026-12-08 19:16:00');
        $this->post('/admin/check-in/no-shows');
        $this->assertSame('no_show', $booking->fresh()->status);
    }

    public function test_unpaid_booking_cannot_check_in(): void
    {
        $booking = $this->courtOneBooking();
        $booking->update(['status' => 'pending']);
        $this->travelTo('2026-12-08 19:00:00');

        $this->checkIn($booking->qr_token)->assertSessionHasErrors(['qr_token' => 'This booking is not paid yet, so it cannot be checked in.']);
        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_bad_codes_are_refused(): void
    {
        $this->checkIn('')->assertSessionHasErrors('qr_token');
        $this->checkIn(str_repeat('a', 65))->assertSessionHasErrors('qr_token');
        $this->checkIn('not-a-real-code')->assertSessionHasErrors(['qr_token' => 'No booking matches this code.']);
    }

    public function test_mark_no_shows_only_touches_late_confirmed_bookings(): void
    {
        $late = $this->courtOneBooking();
        $future = $this->demoMember()->bookings()->where('status', 'confirmed')->whereNull('purpose')->where('id', '!=', $late->id)->first();
        $this->travelTo('2026-12-08 19:16:00');

        $this->post('/admin/check-in/no-shows')->assertRedirect(route('booking.admin.check-in'));

        $this->assertSame('no_show', $late->fresh()->status);
        $this->assertSame('confirmed', $future->fresh()->status);

        $this->followingRedirects()->post('/admin/check-in/no-shows')->assertSee('Marked 0 bookings as no-show and created 0 booking bans.');
    }

    public function test_no_show_creates_one_ban_and_import_does_not_duplicate_it(): void
    {
        Mail::fake();
        Http::fake(function ($request) {
            $response = app(BookingApiController::class)->noShows(Request::create($request->url()));

            return Http::response($response->getData(true), $response->status());
        });
        $late = $this->courtOneBooking();
        $this->travelTo('2026-12-08 19:16:00');

        $this->post('/admin/check-in/no-shows');

        $this->assertDatabaseHas('notifications', ['user_id' => $late->member_id, 'type' => 'ban']);
        Mail::assertSent(BasicMail::class, fn ($mail) => $mail->hasTo('demo@student.tarc.edu.my'));
        $this->assertSame(1, Penalty::count());

        $this->post('/admin/appeals/import-no-shows')->assertRedirect(route('member.admin.appeals'));
        $this->post('/admin/appeals/import-no-shows');

        $penalty = Penalty::sole();
        $this->assertSame($late->id, $penalty->booking_id);
        $this->assertSame($late->member_id, $penalty->member_id);
        $this->assertSame('ban', $penalty->type);
    }

    public function test_scheduled_run_twice_and_import_leave_one_ban_per_no_show(): void
    {
        Mail::fake();
        Http::fake(function ($request) {
            $response = app(BookingApiController::class)->noShows(Request::create($request->url()));

            return Http::response($response->getData(true), $response->status());
        });
        $late = $this->courtOneBooking();
        $this->travelTo('2026-12-08 19:16:00');

        $this->artisan('bookings:process-no-shows')->expectsOutput('Marked 1 no-show(s) and created 1 booking ban(s).')->assertSuccessful();
        $this->artisan('bookings:process-no-shows')->expectsOutput('Marked 0 no-show(s) and created 0 booking ban(s).')->assertSuccessful();
        $this->post('/admin/appeals/import-no-shows')->assertRedirect(route('member.admin.appeals'));
        $this->assertSame([$late->id], Penalty::pluck('booking_id')->all());

        $older = $this->demoMember()->bookings()->where('id', '!=', $late->id)->whereNull('purpose')->first();
        $older->update(['status' => 'no_show']);
        $this->post('/admin/check-in/no-shows');
        $this->post('/admin/check-in/no-shows');

        $this->assertSame('no_show', $late->fresh()->status);
        $this->assertEqualsCanonicalizing([$late->id, $older->id], Penalty::pluck('booking_id')->all());
        $this->assertSame(3, $late->member->user->notifications()->where('type', 'ban')->count());
    }

    public function test_checked_in_booking_is_not_marked_as_no_show(): void
    {
        $booking = $this->courtOneBooking();
        $this->travelTo('2026-12-08 19:05:00');
        $this->checkIn($booking->qr_token);

        $this->travelTo('2026-12-08 20:30:00');
        $this->post('/admin/check-in/no-shows');

        $this->assertSame('checked_in', $booking->fresh()->status);
    }

    public function test_check_in_rechecks_the_status_under_the_lock(): void
    {
        $booking = $this->courtOneBooking();
        $this->travelTo('2026-12-08 19:00:00');
        $this->changeOnFirstLoad($booking, ['status' => 'cancelled']);

        $this->checkIn($booking->qr_token)->assertSessionHasErrors(['qr_token' => 'This booking is cancelled, so it cannot be changed.']);

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertNull($booking->fresh()->checked_in_at);
    }

    public function test_no_show_skips_a_booking_checked_in_meanwhile_and_sends_no_notice(): void
    {
        $booking = $this->courtOneBooking();
        $this->travelTo('2026-12-08 19:16:00');
        $this->changeOnFirstLoad($booking, ['status' => 'checked_in', 'checked_in_at' => '2026-12-08 19:05:00']);

        $this->followingRedirects()->post('/admin/check-in/no-shows')->assertSee('Marked 0 bookings as no-show and created 0 booking bans.');

        $this->assertSame('checked_in', $booking->fresh()->status);
        $this->assertDatabaseMissing('notifications', ['user_id' => $booking->member_id, 'type' => 'ban']);
    }

    private function changeOnFirstLoad(Booking $booking, array $changes)
    {
        $done = false;

        Booking::retrieved(function ($loaded) use ($booking, $changes, &$done) {
            if (! $done && $loaded->id === $booking->id) {
                $done = true;
                DB::table('bookings')->where('id', $booking->id)->update($changes);
            }
        });
    }

    public function test_member_cannot_open_the_check_in_page(): void
    {
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());

        $this->get('/admin/check-in')->assertForbidden();
        $this->post('/admin/check-in/no-shows')->assertForbidden();
    }

    public function test_page_counts_late_bookings_and_keeps_a_wrong_code(): void
    {
        $this->get('/admin/check-in')->assertOk()->assertSee('No late bookings')->assertDontSee('no-show-modal');

        $this->travelTo('2026-12-08 19:16:00');
        $this->get('/admin/check-in')
            ->assertOk()
            ->assertSee('Mark 1 no-show…')
            ->assertSee('Mark 1 booking as no-show?');

        $this->followingRedirects()->checkIn('not-a-real-code')
            ->assertSee('value="not-a-real-code"', false)
            ->assertSee('aria-describedby="checkin-error"', false);
    }

    public function test_scanned_qr_token_checks_in_and_an_unknown_token_is_not_found(): void
    {
        $booking = $this->courtOneBooking();
        $this->travelTo('2026-12-08 19:05:00');

        $this->checkIn(Str::random(32))->assertSessionHasErrors(['qr_token' => 'No booking matches this code.']);
        $this->checkIn('bad token!')->assertSessionHasErrors(['qr_token' => 'No booking matches this code.']);
        $this->assertSame('confirmed', $booking->fresh()->status);

        $this->checkIn($booking->qr_token)->assertRedirect(route('booking.admin.check-in'));
        $this->assertSame('checked_in', $booking->fresh()->status);
    }

    public function test_page_has_the_scan_button_and_loads_jsqr_only_here(): void
    {
        $this->assertFileExists(public_path('js/jsQR.min.js'));

        $this->get('/admin/check-in')
            ->assertOk()
            ->assertSee('id="scan-start"', false)
            ->assertSee('Scan QR')
            ->assertSee('/js/jsQR.min.js', false);

        $this->get('/admin/events')->assertOk()->assertDontSee('jsQR.min.js', false);
    }

    public function test_today_list_shows_five_per_page_and_counts_all_of_today(): void
    {
        for ($i = 0; $i < 7; $i++) {
            Booking::create([
                'member_id' => $this->demoMember()->user_id,
                'unit_id' => Unit::where('name', 'Court 1')->first()->id,
                'booking_as' => 'student',
                'starts_at' => today()->setTime(8 + $i, 0),
                'ends_at' => today()->setTime(9 + $i, 0),
                'status' => 'confirmed',
                'qr_token' => Str::random(32),
            ]);
        }

        $this->get('/admin/check-in')
            ->assertOk()
            ->assertViewHas('today', fn ($today) => $today->count() === 5 && $today->total() === 7)
            ->assertSee('1–5 of 7')
            ->assertSee('Mark 2 no-shows…');

        $this->get('/admin/check-in?page=2')
            ->assertOk()
            ->assertViewHas('today', fn ($today) => $today->count() === 2)
            ->assertSee('6–7 of 7')
            ->assertSee('Mark 2 no-shows…');
    }
}
