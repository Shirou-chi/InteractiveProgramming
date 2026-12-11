<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace Tests\Feature;

use App\Mail\BasicMail;
use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\Closure;
use App\Models\OpenMatch;
use App\Models\Penalty;
use App\Models\Unit;
use App\Models\User;
use App\Services\BookingRules;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-07 10:00:00');
        $this->seed(DemoSeeder::class);
        Http::fake();
        $this->actingAs(User::where('email', 'demo2@student.tarc.edu.my')->first());
    }

    private function court(int $number): Unit
    {
        return Unit::where('name', 'Court ' . $number)->first();
    }

    private function book(Unit $unit, string $startsAt, int $hours = 1)
    {
        return $this->post('/book', ['unit_id' => $unit->id, 'starts_at' => $startsAt, 'hours' => $hours]);
    }

    private function bookingFor(User $user, Unit $unit, string $startsAt, string $status = 'confirmed'): Booking
    {
        return Booking::create([
            'member_id' => $user->id,
            'unit_id' => $unit->id,
            'booking_as' => 'student',
            'starts_at' => $startsAt,
            'ends_at' => Carbon::parse($startsAt)->addHour(),
            'status' => $status,
            'qr_token' => Str::random(32),
        ]);
    }

    public function test_day_after_tomorrow_opens_at_half_past_nine_the_night_before_last(): void
    {
        $this->assertTrue(BookingRules::isOpen(Carbon::parse('2026-12-08 09:00')));
        $this->assertFalse(BookingRules::isOpen(Carbon::parse('2026-12-09 09:00')));
        $this->assertSame('2026-12-07 21:30', BookingRules::opensAt(Carbon::parse('2026-12-09 15:00'))->format('Y-m-d H:i'));

        $this->travelTo('2026-12-07 21:29:59');
        $this->assertFalse(BookingRules::isOpen(Carbon::parse('2026-12-09 09:00')));

        $this->travelTo('2026-12-07 21:30:00');
        $this->assertTrue(BookingRules::isOpen(Carbon::parse('2026-12-09 09:00')));
        $this->assertFalse(BookingRules::isOpen(Carbon::parse('2026-12-10 09:00')));
        $this->assertSame('Opens Tue 21:30', BookingRules::opensLabel(Carbon::parse('2026-12-10')));
    }

    public function test_sunday_opens_like_any_other_day(): void
    {
        $this->travelTo('2026-12-11 21:30:00');

        $this->assertTrue(BookingRules::isOpen(Carbon::parse('2026-12-13 09:00')));
        $this->assertFalse(BookingRules::isOpen(Carbon::parse('2026-12-14 09:00')));
    }

    public function test_next_release_is_tonight_before_half_past_nine_and_tomorrow_after(): void
    {
        $this->assertSame('2026-12-07 21:30', BookingRules::nextRelease()->format('Y-m-d H:i'));
        $this->get('/book')->assertSee('Booking for Wed 9 Dec opens today at 21:30');

        $this->travelTo('2026-12-07 21:30:00');
        $this->assertSame('2026-12-08 21:30', BookingRules::nextRelease()->format('Y-m-d H:i'));
        $this->get('/book')->assertSee('Booking for Thu 10 Dec opens tomorrow at 21:30');
    }

    public function test_grid_locks_days_that_are_not_open_yet(): void
    {
        $html = $this->get('/book')->assertOk()->getContent();

        $this->assertSame(7, substr_count($html, 'm3-day" data-day-target'));
        $this->assertSame(5, preg_match_all('/data-day-target="\d" aria-pressed="false" disabled/', $html));
        $this->assertStringContainsString('Opens Mon 21:30', $html);
        $this->assertStringContainsString('Opens Fri 21:30', $html);

        $this->get('/book?date=2026-12-10')->assertOk()->assertSee('data-day-target="0" aria-pressed="true"', false);
    }

    public function test_court_page_for_a_locked_day_has_no_open_court(): void
    {
        $this->get('/book/unit/' . $this->court(1)->facility_id . '?date=2026-12-09&time=09:00')
            ->assertOk()
            ->assertSee('slot-unreleased', false)
            ->assertSee('Opens Mon 21:30')
            ->assertSee('No open court');
    }

    public function test_booking_a_locked_day_is_refused_until_it_opens(): void
    {
        $count = Booking::count();

        $this->book($this->court(1), '2026-12-09 09:00')
            ->assertSessionHasErrors(['starts_at' => 'Wed 9 Dec is not open for booking yet. It opens Mon 21:30.']);
        $this->assertSame($count, Booking::count());

        Booking::where('member_id', User::where('email', 'demo2@student.tarc.edu.my')->first()->id)->update(['status' => 'cancelled']);
        $this->travelTo('2026-12-07 21:30:00');
        $this->book($this->court(1), '2026-12-09 09:00')->assertRedirectContains('/ticket');
    }

    public function test_shared_session_on_a_locked_day_is_refused(): void
    {
        $floor = Unit::whereHas('facility', fn ($query) => $query->where('booking_mode', 'shared'))->first();

        $this->book($floor, '2026-12-10 09:00')->assertSessionHasErrors('starts_at');
        $this->get('/book/session/' . $floor->facility_id)->assertOk()->assertSee('Opens Tue 21:30');
    }

    public function test_reschedule_to_a_locked_day_is_refused(): void
    {
        $user = User::where('email', 'demo2@student.tarc.edu.my')->first();
        $booking = $this->bookingFor($user, $this->court(1), '2026-12-08 09:00:00');

        $this->post('/bookings/' . $booking->id . '/reschedule', ['starts_at' => '2026-12-10 09:00'])
            ->assertSessionHasErrors(['starts_at' => 'Thu 10 Dec is not open for booking yet. It opens Tue 21:30.']);
        $this->assertSame('2026-12-08 09:00', $booking->fresh()->starts_at->format('Y-m-d H:i'));

        $this->get('/bookings/' . $booking->id . '/manage')->assertOk()->assertSee('Opens Tue 21:30');
    }

    public function test_event_requests_ignore_the_booking_window(): void
    {
        $this->post('/events', [
            'unit_id' => $this->court(1)->id,
            'date' => '2026-12-19',
            'from' => '09:00',
            'to' => '12:00',
            'purpose' => 'FOCS Badminton Club day',
        ])->assertRedirect(route('booking.event-status'));
    }

    private function me(): User
    {
        return User::where('email', 'demo2@student.tarc.edu.my')->first();
    }

    private function gymFloor(): Unit
    {
        return Unit::whereHas('facility', fn ($query) => $query->where('booking_mode', 'shared'))->first();
    }

    public function test_overlapping_booking_is_refused_with_a_link(): void
    {
        $first = $this->bookingFor($this->me(), $this->court(1), '2026-12-08 09:00:00');
        $count = Booking::count();
        $page = '/book/session/' . $this->gymFloor()->facility_id;

        $this->from($page)->book($this->gymFloor(), '2026-12-08 09:00')
            ->assertRedirect($page)
            ->assertSessionHasErrors(['starts_at' => 'You already have a booking at 09:00-10:00 (Badminton Court 1).'])
            ->assertSessionHas('day_booking', route('booking.show-ticket', ['booking' => $first->id]));
        $this->assertSame($count, Booking::count());

        $this->from($page)->followingRedirects()->book($this->gymFloor(), '2026-12-08 09:00')
            ->assertSee('You already have a booking at 09:00-10:00 (Badminton Court 1).')
            ->assertSee(route('booking.show-ticket', ['booking' => $first->id]), false);

        $this->book($this->gymFloor(), '2026-12-07 18:00')->assertRedirectContains('/ticket');
    }

    public function test_two_bookings_the_same_day_that_do_not_overlap_are_allowed(): void
    {
        $this->bookingFor($this->me(), $this->court(1), '2026-12-08 09:00:00');

        $this->book($this->court(2), '2026-12-08 10:00')->assertRedirectContains('/ticket');
        $this->book($this->court(3), '2026-12-08 14:00')->assertRedirectContains('/ticket');
    }

    public function test_fourth_booking_on_a_day_is_refused(): void
    {
        foreach (['09:00', '11:00', '13:00'] as $time) {
            $this->bookingFor($this->me(), $this->court(1), '2026-12-08 ' . $time . ':00');
        }

        $count = Booking::count();

        $this->book($this->court(2), '2026-12-08 16:00')
            ->assertSessionHasErrors(['starts_at' => "You've reached 3 bookings on Tue 8 Dec."]);
        $this->assertSame($count, Booking::count());
        $this->assertTrue(BookingRules::dayLimitReached($this->me()->member, Carbon::parse('2026-12-08')));
        $this->assertFalse(BookingRules::dayLimitReached($this->me()->member, Carbon::parse('2026-12-09')));

        $this->book($this->court(2), '2026-12-07 16:00')->assertRedirectContains('/ticket');
    }

    public function test_overlap_counts_bookings_joined_or_added_by_id(): void
    {
        $other = User::where('email', 'demo@student.tarc.edu.my')->first();
        $joined = $this->bookingFor($other, $this->court(3), '2026-12-08 09:00:00');
        BookingParticipant::create(['booking_id' => $joined->id, 'member_id' => $this->me()->id]);
        $match = OpenMatch::create(['booking_id' => $joined->id, 'status' => 'open', 'target_pax' => 4]);

        $this->book($this->court(1), '2026-12-08 09:00')
            ->assertSessionHasErrors(['starts_at' => 'You already have a booking at 09:00-10:00 (Badminton Court 3).']);

        $this->assertNotNull(BookingRules::clashFor($this->me()->member, Carbon::parse('2026-12-08 09:30'), Carbon::parse('2026-12-08 10:30')));
        $this->assertNull(BookingRules::clashFor($this->me()->member, Carbon::parse('2026-12-08 10:00'), Carbon::parse('2026-12-08 11:00')));
        $this->assertNull(BookingRules::clashFor($this->me()->member, Carbon::parse('2026-12-08 09:00'), Carbon::parse('2026-12-08 10:00'), $joined->id));
        $this->book($this->court(1), '2026-12-08 10:00')->assertRedirectContains('/ticket');
        $this->assertNotNull($match);
    }

    public function test_reschedule_ignores_the_booking_being_moved(): void
    {
        $moving = $this->bookingFor($this->me(), $this->court(2), '2026-12-08 09:00:00');
        $this->bookingFor($this->me(), $this->court(1), '2026-12-08 11:00:00');
        $this->bookingFor($this->me(), $this->court(1), '2026-12-08 13:00:00');

        $this->post('/bookings/' . $moving->id . '/reschedule', ['starts_at' => '2026-12-08 09:00'])
            ->assertSessionHasErrors(['starts_at' => 'That is your current time. Pick a different one.']);
        $this->post('/bookings/' . $moving->id . '/reschedule', ['starts_at' => '2026-12-08 15:00'])->assertRedirectContains('/ticket');
        $this->assertSame('2026-12-08 15:00', $moving->fresh()->starts_at->format('Y-m-d H:i'));
    }

    public function test_unpaid_hold_counts_but_cancelled_expired_and_no_show_bookings_do_not(): void
    {
        $hold = $this->bookingFor($this->me(), $this->court(1), '2026-12-08 09:00:00', 'pending');

        $this->book($this->court(2), '2026-12-08 09:00')->assertSessionHasErrors('starts_at');

        $hold->update(['status' => 'cancelled']);
        $this->bookingFor($this->me(), $this->court(3), '2026-12-08 09:00:00', 'no_show');
        $this->travel(16)->minutes();
        $this->bookingFor($this->me(), $this->court(4), '2026-12-08 09:00:00', 'pending')->forceFill(['created_at' => now()->subMinutes(20)])->save();

        $this->book($this->court(2), '2026-12-08 09:00')->assertRedirectContains('/ticket');
    }

    public function test_event_on_the_same_day_does_not_count(): void
    {
        Booking::create([
            'member_id' => $this->me()->id,
            'unit_id' => $this->court(4)->id,
            'booking_as' => 'student',
            'starts_at' => '2026-12-08 09:00:00',
            'ends_at' => '2026-12-08 11:00:00',
            'status' => 'pending',
            'purpose' => 'Club day',
            'qr_token' => Str::random(32),
        ]);

        $this->book($this->court(1), '2026-12-08 14:00')->assertRedirectContains('/ticket');
    }

    public function test_reschedule_onto_an_overlapping_booking_is_refused(): void
    {
        $other = $this->bookingFor($this->me(), $this->court(1), '2026-12-08 09:00:00');
        $moving = $this->bookingFor($this->me(), $this->court(2), '2026-12-07 14:00:00');

        $this->post('/bookings/' . $moving->id . '/reschedule', ['starts_at' => '2026-12-08 09:00'])
            ->assertSessionHasErrors(['starts_at' => 'You already have a booking at 09:00-10:00 (Badminton Court 1).'])
            ->assertSessionHas('day_booking', route('booking.show-ticket', ['booking' => $other->id]));
        $this->assertSame('2026-12-07 14:00', $moving->fresh()->starts_at->format('Y-m-d H:i'));

        $this->post('/bookings/' . $moving->id . '/reschedule', ['starts_at' => '2026-12-07 16:00'])->assertRedirectContains('/ticket');
    }

    public function test_court_page_near_closing_only_offers_one_hour(): void
    {
        $facilityId = $this->court(1)->facility_id;

        $this->get('/book/unit/' . $facilityId . '?date=2026-12-08&time=21:00')
            ->assertOk()
            ->assertSee('id="length-2" value="2" disabled', false)
            ->assertSee('Badminton closes at 22:00, so only 1 hour is left.');

        $this->get('/book/unit/' . $facilityId . '?date=2026-12-08&time=20:00')
            ->assertOk()
            ->assertDontSee('id="length-2" value="2" disabled', false)
            ->assertDontSee('only 1 hour is left');

        $this->get('/book/unit/' . $facilityId . '?date=2026-12-08&time=22:00')
            ->assertRedirect(route('booking.grid', ['facility' => $facilityId, 'date' => '2026-12-08']));
    }

    public function test_booking_past_closing_is_refused(): void
    {
        $count = Booking::count();

        $this->book($this->court(1), '2026-12-08 21:00', 2)->assertSessionHasErrors(['starts_at' => 'Pick a time between 08:00 and 22:00.']);
        $this->book($this->court(1), '2026-12-08 22:00')->assertSessionHasErrors('starts_at');
        $this->book($this->gymFloor(), '2026-12-08 23:00')->assertSessionHasErrors('starts_at');
        $this->assertSame($count, Booking::count());

        $this->book($this->court(1), '2026-12-08 21:00')->assertRedirectContains('/ticket');
        $this->assertSame('2026-12-08 22:00', Booking::latest('id')->first()->ends_at->format('Y-m-d H:i'));
    }

    public function test_two_hour_booking_cannot_be_moved_past_closing(): void
    {
        $booking = $this->bookingFor($this->me(), $this->court(1), '2026-12-08 09:00:00');
        $booking->update(['ends_at' => '2026-12-08 11:00:00']);

        $this->post('/bookings/' . $booking->id . '/reschedule', ['starts_at' => '2026-12-08 21:00'])
            ->assertSessionHasErrors(['starts_at' => 'That time is outside opening hours.']);
        $this->assertSame('2026-12-08 09:00', $booking->fresh()->starts_at->format('Y-m-d H:i'));

        $html = $this->get('/bookings/' . $booking->id . '/manage')->assertOk()->getContent();
        $this->assertStringContainsString('data-starts="2026-12-08 20:00"', $html);
        $this->assertStringNotContainsString('data-starts="2026-12-08 21:00"', $html);
    }

    private function locksUnit(callable $action)
    {
        $base = DB::transactionLevel();
        $locked = false;

        DB::listen(function ($query) use ($base, &$locked) {
            $isUnitRead = preg_match('/^select .* from [`"]units[`"] where [`"]units[`"]\.[`"]id[`"] = \?/', $query->sql);
            $isLock = DB::getDriverName() === 'sqlite' || str_contains($query->sql, 'for update');

            if ($isUnitRead && $isLock && DB::transactionLevel() > $base) {
                $locked = true;
            }
        });

        $response = $action();
        $this->assertTrue($locked, 'The unit row was not locked inside a transaction.');

        return $response;
    }

    private function eventFor(User $user, Unit $unit, string $from, string $to, array $changes = []): Booking
    {
        return Booking::create(array_merge([
            'member_id' => $user->id,
            'unit_id' => $unit->id,
            'booking_as' => 'student',
            'starts_at' => $from,
            'ends_at' => $to,
            'status' => 'pending',
            'purpose' => 'Club day',
            'qr_token' => Str::random(32),
        ], $changes));
    }

    public function test_new_booking_cannot_overlap_an_active_booking(): void
    {
        $this->bookingFor(User::where('email', 'demo@student.tarc.edu.my')->first(), $this->court(4), '2026-12-08 10:00:00');
        $count = Booking::count();

        $this->locksUnit(fn () => $this->book($this->court(4), '2026-12-08 09:00', 2))->assertRedirectContains('/book/full');
        $this->assertSame($count, Booking::count());

        $this->locksUnit(fn () => $this->book($this->court(4), '2026-12-08 11:00'))->assertRedirectContains('/ticket');
    }

    public function test_reschedule_cannot_overlap_an_active_booking(): void
    {
        $this->bookingFor(User::where('email', 'demo@student.tarc.edu.my')->first(), $this->court(4), '2026-12-08 12:00:00');
        $moving = $this->bookingFor($this->me(), $this->court(4), '2026-12-08 09:00:00');
        $moving->update(['ends_at' => '2026-12-08 11:00:00']);

        $this->locksUnit(fn () => $this->post('/bookings/' . $moving->id . '/reschedule', ['starts_at' => '2026-12-08 11:00']))
            ->assertSessionHasErrors(['starts_at' => 'That time was just taken. Please pick another.']);
        $this->assertSame('2026-12-08 09:00', $moving->fresh()->starts_at->format('Y-m-d H:i'));

        $this->post('/bookings/' . $moving->id . '/reschedule', ['starts_at' => '2026-12-08 10:00'])->assertRedirectContains('/ticket');
    }

    public function test_event_approval_cannot_overlap_an_active_booking(): void
    {
        $admin = User::where('email', 'admin@tarc.edu.my')->first();
        $event = $this->eventFor($this->me(), $this->court(4), '2026-12-19 09:00:00', '2026-12-19 12:00:00');
        $this->bookingFor(User::where('email', 'demo@student.tarc.edu.my')->first(), $this->court(4), '2026-12-19 11:00:00');

        $this->actingAs($admin);
        $this->locksUnit(fn () => $this->post('/admin/events/' . $event->id . '/approve'))->assertSessionHasErrors('booking');
        $this->assertNull($event->fresh()->approved_by);
        $this->assertSame(0, $event->payments()->count());
    }

    public function test_event_request_cannot_overlap_an_active_booking(): void
    {
        $this->bookingFor(User::where('email', 'demo@student.tarc.edu.my')->first(), $this->court(4), '2026-12-08 10:00:00');
        $count = Booking::count();

        $this->locksUnit(fn () => $this->post('/events', [
            'unit_id' => $this->court(4)->id,
            'date' => '2026-12-08',
            'from' => '09:00',
            'to' => '12:00',
            'purpose' => 'Club day',
        ]))->assertSessionHasErrors('from');
        $this->assertSame($count, Booking::count());
    }

    public function test_booking_cannot_overlap_a_pending_or_approved_event(): void
    {
        $demo = User::where('email', 'demo@student.tarc.edu.my')->first();
        $this->eventFor($demo, $this->court(4), '2026-12-08 09:00:00', '2026-12-08 11:00:00');
        $this->eventFor($demo, $this->court(4), '2026-12-08 14:00:00', '2026-12-08 16:00:00', ['approved_by' => $admin = User::where('email', 'admin@tarc.edu.my')->first()->id]);
        $this->eventFor($demo, $this->court(4), '2026-12-08 17:00:00', '2026-12-08 19:00:00', ['approved_by' => $admin, 'status' => 'confirmed']);
        $this->travel(20)->minutes();

        $this->locksUnit(fn () => $this->book($this->court(4), '2026-12-08 10:00'))->assertRedirectContains('/book/full');
        $this->book($this->court(4), '2026-12-08 15:00')->assertRedirectContains('/book/full');
        $this->book($this->court(4), '2026-12-08 18:00')->assertRedirectContains('/book/full');
        $this->book($this->court(4), '2026-12-08 12:00')->assertRedirectContains('/ticket');
    }

    public function test_auto_no_show_marks_late_bookings_once_and_leaves_others_alone(): void
    {
        Mail::fake();
        $demo = User::where('email', 'demo@student.tarc.edu.my')->first();
        $late = $this->bookingFor($demo, $this->court(1), '2026-12-07 09:00:00');
        $checkedIn = $this->bookingFor($this->me(), $this->court(2), '2026-12-07 09:00:00', 'checked_in');
        $checkedIn->update(['checked_in_at' => '2026-12-07 09:05:00']);
        $cancelled = $this->bookingFor($this->me(), $this->court(3), '2026-12-07 09:00:00', 'cancelled');
        $pending = $this->bookingFor($this->me(), $this->court(4), '2026-12-07 08:00:00', 'pending');
        $tooSoon = $this->bookingFor($this->me(), $this->court(4), '2026-12-07 09:50:00');
        $ended = $this->bookingFor($this->me(), $this->court(3), '2026-12-07 08:00:00');
        $this->travelTo('2026-12-07 09:20:00');

        $this->artisan('bookings:process-no-shows')->expectsOutput('Marked 1 no-show(s) and created 1 booking ban(s).')->assertSuccessful();
        $this->artisan('bookings:process-no-shows')->expectsOutput('Marked 0 no-show(s) and created 0 booking ban(s).')->assertSuccessful();

        $this->assertSame('no_show', $late->fresh()->status);
        $this->assertSame('checked_in', $checkedIn->fresh()->status);
        $this->assertSame('cancelled', $cancelled->fresh()->status);
        $this->assertSame('pending', $pending->fresh()->status);
        $this->assertSame('confirmed', $tooSoon->fresh()->status);
        $this->assertSame('confirmed', $ended->fresh()->status);
        $this->assertSame(2, $demo->notifications()->where('type', 'ban')->count());
        $this->assertSame([$late->id], Penalty::pluck('booking_id')->all());

        Mail::assertSent(BasicMail::class, 2);
        Mail::assertSent(BasicMail::class, function (BasicMail $mail) use ($late) {
            return $mail->hasTo('demo@student.tarc.edu.my')
                && $mail->options['badge'] === 'No-show'
                && $mail->options['reference'] === 'BK-' . str_pad($late->id, 5, '0', STR_PAD_LEFT)
                && $mail->options['details']['Court'] === 'Court 1'
                && $mail->options['details']['Time'] === '09:00-10:00';
        });

        $this->travelTo('2026-12-07 10:06:00');
        $this->artisan('bookings:process-no-shows')->expectsOutput('Marked 1 no-show(s) and created 1 booking ban(s).');
        $this->assertSame('no_show', $tooSoon->fresh()->status);
    }

    public function test_auto_no_show_skips_events_but_admin_marking_does_not(): void
    {
        $event = $this->eventFor($this->me(), $this->court(4), '2026-12-07 09:00:00', '2026-12-07 12:00:00', [
            'approved_by' => User::where('email', 'admin@tarc.edu.my')->first()->id,
            'status' => 'confirmed',
        ]);

        $this->artisan('bookings:process-no-shows')->assertSuccessful();
        $this->assertSame('confirmed', $event->fresh()->status);
        $this->assertSame(0, Penalty::count());

        $this->actingAs(User::where('email', 'admin@tarc.edu.my')->first());
        $this->post('/admin/check-in/no-shows')->assertRedirect(route('booking.admin.check-in'));
        $this->assertSame('no_show', $event->fresh()->status);
        $this->assertSame([$event->id], Penalty::pluck('booking_id')->all());
    }

    public function test_booking_transactions_lock_the_unit_before_any_plain_read(): void
    {
        $this->assertUnitLockedBeforeReads(fn () => $this->book($this->court(4), '2026-12-08 11:00'))->assertRedirectContains('/ticket');

        $moving = $this->bookingFor($this->me(), $this->court(2), '2026-12-07 14:00:00');
        $this->assertUnitLockedBeforeReads(fn () => $this->post('/bookings/' . $moving->id . '/reschedule', ['starts_at' => '2026-12-07 16:00']))->assertRedirectContains('/ticket');

        $event = $this->eventFor($this->me(), $this->court(3), '2026-12-19 09:00:00', '2026-12-19 12:00:00');
        $this->actingAs(User::where('email', 'admin@tarc.edu.my')->first());
        $this->assertUnitLockedBeforeReads(fn () => $this->post('/admin/events/' . $event->id . '/approve'))->assertSessionHasNoErrors();
    }

    public function test_no_show_frees_the_rest_of_the_slot(): void
    {
        $demo = User::where('email', 'demo@student.tarc.edu.my')->first();
        $late = $this->bookingFor($demo, $this->court(1), '2026-12-07 09:00:00');
        $late->update(['ends_at' => '2026-12-07 11:00:00']);
        $this->travelTo('2026-12-07 09:30:00');

        $this->book($this->court(1), '2026-12-07 10:00')->assertRedirectContains('/book/full');

        $this->artisan('bookings:process-no-shows');
        $this->book($this->court(1), '2026-12-07 10:00')->assertRedirectContains('/ticket');
    }

    public function test_no_show_command_runs_every_minute(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('bookings:process-no-shows')->assertSuccessful();
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains($event->command, 'bookings:process-no-shows'));
        $this->assertSame('* * * * *', $event->expression);
    }

    private function alternativesUrl(Unit $unit, string $startsAt, int $hours = 1, array $extra = [])
    {
        return route('booking.alternatives', array_merge(['unit' => $unit->id, 'starts_at' => $startsAt, 'hours' => $hours], $extra));
    }

    public function test_full_and_closed_spots_link_to_the_alternatives_page(): void
    {
        $facilityId = $this->court(1)->facility_id;
        $demo = User::where('email', 'demo@student.tarc.edu.my')->first();
        $this->bookingFor($demo, $this->court(1), '2026-12-07 14:00:00');
        Closure::create(['facility_id' => $facilityId, 'unit_id' => null, 'reason' => 'Floor polish', 'starts_at' => '2026-12-07 16:00:00', 'ends_at' => '2026-12-07 17:00:00']);

        $this->get('/book/unit/' . $facilityId . '?date=2026-12-07&time=14:00')
            ->assertOk()
            ->assertSee('href="' . e($this->alternativesUrl($this->court(1), '2026-12-07 14:00')) . '"', false);

        $this->get('/book?date=2026-12-07')
            ->assertOk()
            ->assertSee('href="' . e($this->alternativesUrl($this->court(1), '2026-12-07 16:00')) . '"', false)
            ->assertDontSee(e($this->alternativesUrl($this->court(1), '2026-12-07 09:00')), false);

        $floor = $this->gymFloor();
        Closure::create(['facility_id' => $floor->facility_id, 'unit_id' => null, 'reason' => 'Deep clean', 'starts_at' => '2026-12-07 16:00:00', 'ends_at' => '2026-12-07 17:00:00']);
        $this->get('/book/session/' . $floor->facility_id . '?date=2026-12-07')
            ->assertOk()
            ->assertSee('href="' . e($this->alternativesUrl($floor, '2026-12-07 16:00')) . '"', false);

        $mine = $this->bookingFor($this->me(), $this->court(1), '2026-12-07 18:00:00');
        $this->get('/bookings/' . $mine->id . '/manage')
            ->assertOk()
            ->assertSee('href="' . e($this->alternativesUrl($this->court(1), '2026-12-07 14:00', 1, ['booking' => $mine->id])) . '"', false);
    }

    public function test_alternatives_only_offer_open_days_free_days_and_times_before_closing(): void
    {
        $demo = User::where('email', 'demo@student.tarc.edu.my')->first();
        $this->bookingFor($demo, $this->court(1), '2026-12-08 21:00:00');
        $this->bookingFor($this->me(), $this->court(2), '2026-12-07 12:00:00');

        $html = $this->get($this->alternativesUrl($this->court(1), '2026-12-08 21:00', 2))->assertOk()->getContent();

        $this->assertStringNotContainsString('value="2026-12-07', $html);
        $this->assertStringNotContainsString('value="2026-12-09', $html);
        $this->assertStringNotContainsString('value="2026-12-08 21:00"', $html);
        $this->assertStringNotContainsString('value="2026-12-08 20:00"', $html);
        $this->assertStringContainsString('value="2026-12-08 17:00"', $html);
        $this->assertStringNotContainsString('Same time', $html);

        $html = $this->get($this->alternativesUrl($this->court(1), '2026-12-08 21:00'))->assertOk()->getContent();
        $this->assertStringContainsString('Same time', $html);

        $html = $this->get($this->alternativesUrl($this->court(1), '2026-12-07 12:00'))->assertOk()->getContent();
        $this->assertStringNotContainsString('value="2026-12-07 12:00"', $html);
        $this->assertStringContainsString('value="2026-12-07 13:00"', $html);
        $this->assertStringNotContainsString('Same time', $html);

        $html = $this->get($this->alternativesUrl($this->court(1), '2026-12-09 09:00'))->assertOk()->getContent();
        $this->assertStringNotContainsString('value="2026-12-09', $html);
        $this->assertStringNotContainsString('Same time', $html);
    }

    public function test_alternatives_for_a_reschedule_move_the_booking(): void
    {
        $mine = $this->bookingFor($this->me(), $this->court(1), '2026-12-08 09:00:00');
        $this->bookingFor(User::where('email', 'demo@student.tarc.edu.my')->first(), $this->court(1), '2026-12-08 10:00:00');

        $html = $this->get($this->alternativesUrl($this->court(3), '2026-12-08 10:00', 1, ['booking' => $mine->id]))
            ->assertOk()
            ->assertSee('Move here')
            ->assertSee(route('booking.reschedule', ['booking' => $mine->id]), false)
            ->assertDontSee('Other courts at the same time')
            ->getContent();
        $this->assertStringNotContainsString('value="2026-12-08 09:00"', $html);
        $this->assertStringContainsString('value="2026-12-08 11:00"', $html);
        $this->assertStringContainsString('Court 1, nearest times', $html);

        $this->post(route('booking.reschedule', ['booking' => $mine->id]), ['starts_at' => '2026-12-08 11:00'])->assertRedirectContains('/ticket');

        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());
        $this->get($this->alternativesUrl($this->court(1), '2026-12-08 10:00', 1, ['booking' => $mine->id]))->assertNotFound();
    }
}
