<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\Unit;
use App\Models\User;
use App\Services\BookingRules;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class HallRuleTest extends TestCase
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
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());

        $badminton = Facility::where('name', BookingRules::HALL_COVERS)->first();
        $facility = Facility::create([
            'category_id' => $badminton->category_id,
            'name' => BookingRules::HALL_FACILITY,
            'building' => 'Sports Complex',
            'booking_mode' => 'unit',
            'opens_at' => '09:00',
            'closes_at' => '21:00',
        ]);
        $this->hall = Unit::create(['facility_id' => $facility->id, 'name' => 'Whole hall', 'floor' => 'Ground Floor', 'min_pax' => 1, 'max_pax' => 200, 'is_active' => true]);
    }

    private function court(int $number): Unit
    {
        return Unit::where('name', 'Court ' . $number)->first();
    }

    private function booking(Unit $unit, string $startsAt, string $endsAt, array $changes = []): Booking
    {
        return Booking::create(array_merge([
            'member_id' => User::where('email', 'demo2@student.tarc.edu.my')->first()->id,
            'unit_id' => $unit->id,
            'booking_as' => 'student',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ], $changes));
    }

    private function hallEvent(string $startsAt, string $endsAt): Booking
    {
        return $this->booking($this->hall, $startsAt, $endsAt, ['status' => 'pending', 'purpose' => 'Convocation rehearsal']);
    }

    private function requestHall(array $changes = [])
    {
        return $this->post('/events', array_merge([
            'unit_id' => $this->hall->id,
            'date' => '2026-12-19',
            'from' => '09:00',
            'to' => '12:00',
            'purpose' => 'Faculty sports day',
        ], $changes));
    }

    public function test_members_cannot_book_the_hall_but_can_request_it_for_an_event(): void
    {
        $count = Booking::count();

        $this->get('/book/' . $this->hall->facility_id)->assertRedirect(route('booking.event-request'));
        $this->get('/book/unit/' . $this->hall->facility_id . '?date=2026-12-07&time=12:00')->assertRedirect(route('booking.event-request'));
        $this->post('/book', ['unit_id' => $this->hall->id, 'starts_at' => '2026-12-07 12:00', 'hours' => 1])
            ->assertSessionHasErrors(['unit_id' => BookingRules::HALL_FACILITY . ' is for events only. Send an event request instead.']);
        $this->assertSame($count, Booking::count());

        $this->get('/events/new')->assertSee(BookingRules::HALL_FACILITY)->assertSee('Whole hall');
        $this->requestHall()->assertRedirect(route('booking.event-status'));
        $this->assertSame($count + 1, Booking::count());
    }

    public function test_hall_event_blocks_every_court_on_the_grid_and_in_store(): void
    {
        $this->hallEvent('2026-12-07 12:00:00', '2026-12-07 14:00:00');

        $this->get('/book/unit/' . $this->court(1)->facility_id . '?date=2026-12-07&time=12:00')->assertOk()->assertSee('No open court');
        $this->get('/book/unit/' . $this->court(1)->facility_id . '?date=2026-12-07&time=14:00')->assertOk()->assertDontSee('No open court');
        $this->getJson('/book/' . $this->court(1)->facility_id . '/slots?date=2026-12-07')
            ->assertJsonFragment(['time' => '13:00', 'state' => 'booked', 'label' => 'Full'])
            ->assertJsonFragment(['time' => '14:00', 'state' => 'free']);
        $this->getJson('/book/' . $this->hall->facility_id . '/slots?date=2026-12-07')->assertNotFound();

        $this->post('/book', ['unit_id' => $this->court(1)->id, 'starts_at' => '2026-12-07 13:00', 'hours' => 1])->assertRedirectContains('/book/full');
        $this->post('/book', ['unit_id' => $this->court(1)->id, 'starts_at' => '2026-12-07 11:00', 'hours' => 2])->assertRedirectContains('/book/full');
        $this->assertSame(0, Booking::where('unit_id', $this->court(1)->id)->whereDate('starts_at', '2026-12-07')->count());

        $this->get('/book/full?unit=' . $this->court(1)->id . '&starts_at=' . urlencode('2026-12-07 12:00') . '&hours=1')
            ->assertOk()
            ->assertDontSee('value="2026-12-07 13:00"', false)
            ->assertDontSee('Same time');
    }

    public function test_court_booking_blocks_the_hall_request_and_its_approval(): void
    {
        $this->booking($this->court(3), '2026-12-19 10:00:00', '2026-12-19 11:00:00');

        $this->requestHall()->assertSessionHasErrors(['from' => 'That venue is booked or closed at that time. Pick another time.']);
        $this->requestHall(['from' => '11:00', 'to' => '14:00'])->assertRedirect(route('booking.event-status'));

        $event = Booking::where('unit_id', $this->hall->id)->first();
        $this->post('/events/' . $event->id . '/reschedule', ['date' => '2026-12-19', 'from' => '09:00', 'to' => '12:00'])
            ->assertSessionHasErrors(['from' => 'That venue is booked or closed at that time. Pick another time.']);

        $this->booking($this->court(2), '2026-12-19 12:00:00', '2026-12-19 13:00:00');
        $this->actingAs(User::where('email', 'admin@tarc.edu.my')->first())
            ->post('/admin/events/' . $event->id . '/approve')
            ->assertSessionHasErrors(['booking' => 'This request clashes with another booking or a closure, so it cannot be approved.']);
        $this->assertNull($event->fresh()->approved_by);
    }

    public function test_court_cannot_be_moved_into_a_hall_event(): void
    {
        $mine = $this->booking($this->court(1), '2026-12-07 15:00:00', '2026-12-07 16:00:00', ['member_id' => $this->demoMember()->user_id]);
        $this->hallEvent('2026-12-07 17:00:00', '2026-12-07 19:00:00');

        $this->post('/bookings/' . $mine->id . '/reschedule', ['starts_at' => '2026-12-07 18:00'])
            ->assertSessionHasErrors(['starts_at' => 'That time was just taken. Please pick another.']);
        $this->assertSame('15:00', $mine->fresh()->starts_at->format('H:i'));
    }

    public function test_cancelled_or_expired_bookings_do_not_block_the_hall(): void
    {
        $this->booking($this->court(3), '2026-12-19 10:00:00', '2026-12-19 11:00:00', ['status' => 'cancelled']);

        $this->requestHall()->assertRedirect(route('booking.event-status'));
    }

    public function test_locks_cover_the_hall_and_its_courts_in_id_order(): void
    {
        $courts = Facility::where('name', BookingRules::HALL_COVERS)->first()->units()->orderBy('id')->pluck('id');

        $this->assertSame($courts->push($this->hall->id)->sort()->values()->all(), BookingRules::lockUnits($this->hall)->pluck('id')->all());
        $this->assertSame(collect([$this->court(2)->id, $this->hall->id])->sort()->values()->all(), BookingRules::lockUnits($this->court(2))->pluck('id')->all());

        $gym = Unit::where('name', 'Gym floor 1')->first();
        $this->assertSame([$gym->id], BookingRules::lockUnits($gym)->pluck('id')->all());
    }

    public function test_unit_locks_read_through_an_index_on_mysql(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Row locks only matter on MySQL.');
        }

        $locks = [];
        DB::listen(function ($query) use (&$locks) {
            if (str_starts_with($query->sql, 'select * from `units`') && str_ends_with($query->sql, 'for update')) {
                $locks[] = $query;
            }
        });

        BookingRules::lockUnits($this->hall);
        BookingRules::lockUnits($this->court(2));
        BookingRules::lockUnits(Unit::where('name', 'Gym floor 1')->first());

        $this->assertCount(5, $locks);

        foreach ($locks as $lock) {
            $plan = DB::select('explain ' . $lock->sql, $lock->bindings)[0];
            $this->assertNotSame('ALL', $plan->type, $lock->sql);
            $this->assertNotNull($plan->key, $lock->sql);
        }
    }
}
