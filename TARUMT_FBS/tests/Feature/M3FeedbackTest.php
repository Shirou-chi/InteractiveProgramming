<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Facility;
use App\Models\Price;
use App\Models\Unit;
use App\Models\User;
use App\Services\BookingRules;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class M3FeedbackTest extends TestCase
{
    use RefreshDatabase;

    private Unit $hall;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-07 10:00:00');
        $this->seed(DemoSeeder::class);
        Http::fake();
        Mail::fake();
        $this->asMember();
    }

    private function asMember()
    {
        return $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());
    }

    private function asAlumni()
    {
        return $this->actingAs(User::where('email', 'demo.alumni@example.com')->first());
    }

    private function asAdmin()
    {
        return $this->actingAs(User::where('email', 'admin@tarc.edu.my')->first());
    }

    private function court(int $number): Unit
    {
        return Unit::where('name', 'Court ' . $number)->first();
    }

    private function makeHall(): Unit
    {
        $badminton = Facility::where('name', BookingRules::HALL_COVERS)->first();
        $facility = Facility::create([
            'category_id' => $badminton->category_id,
            'name' => BookingRules::HALL_FACILITY,
            'building' => 'Sports Complex',
            'booking_mode' => 'unit',
            'opens_at' => '09:00',
            'closes_at' => '21:00',
        ]);

        return $this->hall = Unit::create(['facility_id' => $facility->id, 'name' => 'Whole hall', 'floor' => 'Ground Floor', 'min_pax' => 1, 'max_pax' => 200, 'is_active' => true]);
    }

    private function event(string $startsAt, string $endsAt, array $changes = []): Booking
    {
        return Booking::create(array_merge([
            'member_id' => $this->demoMember()->user_id,
            'unit_id' => $this->court(2)->id,
            'booking_as' => 'student',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'pending',
            'purpose' => 'Club welcome day',
            'qr_token' => Str::random(32),
        ], $changes));
    }

    private function send(array $changes = [])
    {
        return $this->post('/events', array_merge([
            'unit_id' => $this->court(1)->id,
            'date' => '2026-12-19',
            'end_date' => '2026-12-21',
            'from' => '09:00',
            'to' => '12:00',
            'purpose' => 'Inter-faculty badminton camp',
        ], $changes));
    }

    public function test_my_bookings_event_rows_show_their_own_reschedule_and_cancel_buttons(): void
    {
        $pending = $this->event('2026-12-19 09:00:00', '2026-12-19 12:00:00');
        $confirmed = $this->event('2026-12-20 09:00:00', '2026-12-20 12:00:00', ['status' => 'confirmed', 'purpose' => 'Confirmed day']);
        $past = $this->event('2026-12-01 09:00:00', '2026-12-01 12:00:00', ['status' => 'confirmed', 'purpose' => 'Old day']);
        $cancelled = $this->event('2026-12-22 09:00:00', '2026-12-22 12:00:00', ['status' => 'cancelled', 'purpose' => 'Dropped day']);

        $html = $this->get('/bookings')->assertOk()->getContent();

        $this->assertStringContainsString(route('booking.event-reschedule', ['booking' => $pending->id]), $html);
        $this->assertStringContainsString('data-bs-target="#cancel-event-' . $pending->id . '"', $html);
        $this->assertStringContainsString('data-bs-target="#cancel-event-' . $confirmed->id . '"', $html);
        $this->assertStringNotContainsString(route('booking.event-reschedule', ['booking' => $confirmed->id]), $html);
        $this->assertStringNotContainsString('cancel-event-' . $past->id, $html);
        $this->assertStringNotContainsString('cancel-event-' . $cancelled->id, $html);
        $this->assertStringNotContainsString(route('booking.event-reschedule', ['booking' => $past->id]), $html);
    }

    public function test_my_bookings_has_a_book_event_button(): void
    {
        $this->get('/bookings')
            ->assertOk()
            ->assertSee('Book a court')
            ->assertSee('<a href="' . route('booking.event-request') . '" class="btn btn-secondary">Book event</a>', false);
    }

    public function test_event_request_breadcrumb_follows_where_you_came_from(): void
    {
        $badminton = Facility::where('name', 'Badminton')->first();

        $this->get('/events/new?facility=' . $badminton->id . '&from=facility')
            ->assertOk()
            ->assertSeeInOrder([
                '<a href="' . route('home') . '">Home</a>',
                '<a href="' . route('facility.browse') . '">Facilities</a>',
                '<a href="' . route('facility.detail', $badminton) . '">Badminton</a>',
                'aria-current="page">Event request</li>',
            ], false)
            ->assertDontSee('Event requests</a>', false);

        $this->get('/events/new')
            ->assertOk()
            ->assertSeeInOrder(['>My bookings</a>', '>Event requests</a>', 'aria-current="page">Event request</li>'], false);

        $this->get('/facilities/' . $badminton->id)
            ->assertSee('from=facility', false);
    }

    public function test_multi_day_event_is_stored_as_one_booking_and_frees_the_middle_days_outside_event_hours(): void
    {
        $this->send()->assertRedirect(route('booking.event-status'));

        $event = Booking::latest('id')->first();
        $this->assertSame('2026-12-19 09:00', $event->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2026-12-21 12:00', $event->ends_at->format('Y-m-d H:i'));
        $this->assertSame(9, (int) $event->totalHours());

        $court = $this->court(1);
        $at = fn (string $from, string $to) => BookingRules::hasRoom($court, Carbon::parse($from), Carbon::parse($to));

        $this->assertFalse($at('2026-12-19 10:00', '2026-12-19 11:00'));
        $this->assertFalse($at('2026-12-20 09:00', '2026-12-20 10:00'));
        $this->assertFalse($at('2026-12-21 11:00', '2026-12-21 12:00'));
        $this->assertTrue($at('2026-12-20 13:00', '2026-12-20 14:00'));
        $this->assertTrue($at('2026-12-19 13:00', '2026-12-19 14:00'));
        $this->assertTrue($at('2026-12-21 12:00', '2026-12-21 13:00'));
        $this->assertTrue(BookingRules::hasRoom($this->court(2), Carbon::parse('2026-12-20 10:00'), Carbon::parse('2026-12-20 11:00')));
    }

    public function test_booking_grid_treats_a_multi_day_event_as_daily_windows(): void
    {
        $this->travelTo('2026-12-07 22:00:00');
        $this->event('2026-12-08 09:00:00', '2026-12-10 12:00:00', ['unit_id' => $this->court(1)->id, 'status' => 'confirmed']);

        $this->getJson('/book/' . $this->court(1)->facility_id . '/slots?date=2026-12-09')
            ->assertOk()
            ->assertJsonFragment(['time' => '10:00', 'state' => 'free', 'label' => '3 open'])
            ->assertJsonFragment(['time' => '13:00', 'state' => 'free', 'label' => '4 open']);
    }

    public function test_multi_day_request_is_refused_when_any_day_clashes(): void
    {
        $this->event('2026-12-20 10:00:00', '2026-12-20 11:00:00', ['unit_id' => $this->court(1)->id, 'status' => 'confirmed']);
        $count = Booking::count();

        $this->send()->assertSessionHasErrors('from');
        $this->assertSame($count, Booking::count());

        $this->send(['from' => '13:00', 'to' => '15:00'])->assertRedirect(route('booking.event-status'));
        $this->assertSame($count + 1, Booking::count());
    }

    public function test_event_length_is_limited_to_seven_days_and_end_cannot_be_before_start(): void
    {
        $count = Booking::count();

        $this->send(['end_date' => '2026-12-18'])->assertSessionHasErrors('end_date');
        $this->send(['end_date' => '2026-12-27'])->assertSessionHasErrors('end_date');
        $this->send(['end_date' => 'soon'])->assertSessionHasErrors('end_date');
        $this->assertSame($count, Booking::count());

        $this->send(['end_date' => '2026-12-25'])->assertRedirect(route('booking.event-status'));
        $this->send(['unit_id' => $this->court(3)->id, 'end_date' => null])->assertRedirect(route('booking.event-status'));
        $this->assertSame('2026-12-19 12:00', Booking::latest('id')->first()->ends_at->format('Y-m-d H:i'));
    }

    public function test_multi_day_event_is_priced_by_hours_times_days(): void
    {
        $this->send()->assertRedirect(route('booking.event-status'));
        $event = Booking::latest('id')->first();

        $this->asAdmin()->post('/admin/events/' . $event->id . '/approve')->assertRedirect(route('booking.admin.event-approval'));

        $subtotal = $event->payments()->sum('subtotal');
        $this->assertEquals((18 + 18 + 15) * 3, $subtotal);
        $this->assertSame(2, $event->payments()->count());
    }

    public function test_multi_day_event_can_be_moved_to_another_range(): void
    {
        $event = $this->event('2026-12-19 09:00:00', '2026-12-21 12:00:00');

        $this->get('/events/' . $event->id . '/reschedule')->assertOk()->assertSee('value="2026-12-21"', false);

        $this->post('/events/' . $event->id . '/reschedule', ['date' => '2026-12-22', 'end_date' => '2026-12-23', 'from' => '10:00', 'to' => '12:00'])
            ->assertRedirect(route('booking.event-status'));

        $event->refresh();
        $this->assertSame('2026-12-22 10:00', $event->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2026-12-23 12:00', $event->ends_at->format('Y-m-d H:i'));

        $this->post('/events/' . $event->id . '/reschedule', ['date' => '2026-12-22', 'end_date' => '2026-12-31', 'from' => '10:00', 'to' => '12:00'])
            ->assertSessionHasErrors('end_date');
    }

    public function test_multi_day_hall_event_leaves_the_courts_free_outside_its_hours(): void
    {
        $this->makeHall();

        $this->post('/events', ['unit_id' => $this->hall->id, 'date' => '2026-12-19', 'end_date' => '2026-12-21', 'from' => '09:00', 'to' => '12:00', 'purpose' => 'Faculty sports week'])
            ->assertRedirect(route('booking.event-status'));

        $court = $this->court(1);
        $this->assertFalse(BookingRules::hasRoom($court, Carbon::parse('2026-12-20 10:00'), Carbon::parse('2026-12-20 11:00')));
        $this->assertTrue(BookingRules::hasRoom($court, Carbon::parse('2026-12-20 14:00'), Carbon::parse('2026-12-20 15:00')));
    }

    public function test_alumni_can_request_the_whole_hall_but_public_members_cannot(): void
    {
        $this->makeHall();
        $alumni = User::where('email', 'demo.alumni@example.com')->first();
        $request = ['unit_id' => $this->hall->id, 'date' => '2026-12-22', 'from' => '09:00', 'to' => '12:00', 'purpose' => 'Alumni reunion'];

        $this->asAlumni()->post('/events', $request)->assertRedirect(route('booking.event-status'));

        $event = Booking::where('purpose', 'Alumni reunion')->first();
        $this->assertSame('alumni', $event->booking_as);

        $alumni->member->alumniProfile->update(['verified_at' => null]);
        $count = Booking::count();

        $this->asAlumni()->post('/events', array_merge($request, ['purpose' => 'Public reunion', 'date' => '2026-12-23']))
            ->assertSessionHasErrors(['unit_id' => 'Public members cannot book ' . BookingRules::HALL_FACILITY . '.']);
        $this->assertSame($count, Booking::count());
    }

    public function test_alumni_hall_event_is_priced_with_the_fallback_rate(): void
    {
        $this->makeHall();

        $this->asAlumni()->post('/events', ['unit_id' => $this->hall->id, 'date' => '2026-12-22', 'from' => '09:00', 'to' => '12:00', 'purpose' => 'Alumni reunion'])
            ->assertRedirect(route('booking.event-status'));
        $event = Booking::where('purpose', 'Alumni reunion')->first();

        $this->asAdmin()->post('/admin/events/' . $event->id . '/approve')->assertRedirect(route('booking.admin.event-approval'));

        $this->assertEquals(15 * 3, $event->payments()->sum('subtotal'));

        $this->asAlumni()->get('/events/new')->assertOk()->assertSee('data-rate-weekday="15"', false);
    }

    public function test_event_rate_falls_back_from_alumni_to_staff_to_public_to_highest(): void
    {
        $facility = Facility::create(['category_id' => Category::first()->id, 'name' => 'Squash', 'building' => 'Club House', 'booking_mode' => 'unit', 'opens_at' => '09:00', 'closes_at' => '21:00']);

        $this->assertSame(0.0, BookingRules::eventRate($facility, 'weekday', 'alumni'));

        Price::create(['facility_id' => $facility->id, 'role' => 'staff', 'day_type' => 'weekday', 'amount' => 0]);
        Price::create(['facility_id' => $facility->id, 'role' => 'public', 'day_type' => 'weekday', 'amount' => 30]);
        $this->assertSame(30.0, BookingRules::eventRate($facility, 'weekday', 'alumni'));

        Price::create(['facility_id' => $facility->id, 'role' => 'staff', 'day_type' => 'weekend', 'amount' => 12]);
        Price::create(['facility_id' => $facility->id, 'role' => 'public', 'day_type' => 'weekend', 'amount' => 30]);
        $this->assertSame(12.0, BookingRules::eventRate($facility, 'weekend', 'alumni'));

        Price::create(['facility_id' => $facility->id, 'role' => 'alumni', 'day_type' => 'weekday', 'amount' => 20]);
        $this->assertSame(20.0, BookingRules::eventRate($facility, 'weekday', 'alumni'));
        $this->assertSame(30.0, BookingRules::eventRate($facility, 'weekday', 'student'));
    }
}
