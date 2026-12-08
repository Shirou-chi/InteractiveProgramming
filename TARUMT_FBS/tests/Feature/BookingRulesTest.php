<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Unit;
use App\Models\User;
use App\Services\BookingRules;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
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
        $this->get('/book')->assertSee('Next release · Mon 7 Dec, 21:30');

        $this->travelTo('2026-12-07 21:30:00');
        $this->assertSame('2026-12-08 21:30', BookingRules::nextRelease()->format('Y-m-d H:i'));
        $this->get('/book')->assertSee('Next release · Tue 8 Dec, 21:30');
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
}
