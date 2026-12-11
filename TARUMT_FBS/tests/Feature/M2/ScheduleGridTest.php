<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace Tests\Feature\M2;

use App\Models\Booking;
use App\Models\Closure;
use App\Models\DamageReport;
use App\Models\Facility;
use App\Models\Unit;
use App\Models\User;
use App\Services\BookingRules;
use Database\Seeders\DemoSeeder;
use Database\Seeders\FacilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ScheduleGridTest extends TestCase
{
    use RefreshDatabase;

    private Facility $tennis;

    private Facility $pool;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->seed(FacilitySeeder::class);
        Http::fake();
        Carbon::setTestNow('2027-01-04 10:30:00');

        $this->tennis = Facility::where('name', 'Tennis')->firstOrFail();
        $this->pool = Facility::where('name', 'Swimming Pool')->firstOrFail();
        $this->member = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function book(Facility $facility, string $unit, string $startsAt): Booking
    {
        return Booking::create([
            'member_id' => $this->member->id,
            'unit_id' => $facility->units()->where('name', $unit)->value('id'),
            'booking_as' => 'student',
            'starts_at' => $startsAt,
            'ends_at' => Carbon::parse($startsAt)->addHour(),
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ]);
    }

    private function schedule(Facility $facility, string $date)
    {
        return $this->getJson('/facilities/' . $facility->id . '/schedule?date=' . $date);
    }

    public function test_today_shows_every_slot_and_marks_past_ones_disabled(): void
    {
        $grid = $this->schedule($this->tennis, '2027-01-04')->assertOk()->json();

        $this->assertSame('08:00', $grid['hours'][0]);
        $this->assertSame('21:00', end($grid['hours']));
        $this->assertCount(14, $grid['hours']);
        $this->assertSame(['hour' => '08:00', 'free' => false, 'spotsLeft' => null, 'reason' => 'Past'], $grid['rows'][0]['cells'][0]);
        $this->assertSame('Past', collect($grid['rows'][0]['cells'])->firstWhere('hour', '10:00')['reason']);
        $this->assertTrue(collect($grid['rows'][0]['cells'])->firstWhere('hour', '11:00')['free']);

        $html = $this->get('/facilities/' . $this->tennis->id . '?date=2027-01-04')
            ->assertOk()
            ->assertSee("Today's times")
            ->assertSee('>08:00</th>', false)
            ->assertSee('Book a time on Mon 4 Jan')
            ->getContent();

        $this->assertStringContainsString('data-hour="08:00" class="m2-cell m2-cell-past" aria-disabled="true" title="Past">Past', $html);
        $this->assertStringContainsString('data-hour="10:00" class="m2-cell m2-cell-past" aria-disabled="true"', $html);
        $this->assertStringContainsString('class="m2-cell m2-cell-free">Free<span class="visually-hidden"> at 11:00</span>', $html);
        $this->assertDoesNotMatchRegularExpression('/m2-cell-past[^>]*>(?:(?!<\/td>).)*<a /s', $html);
    }

    public function test_a_future_date_shows_the_whole_day(): void
    {
        $grid = $this->schedule($this->tennis, '2027-01-05')->assertOk()->json();

        $this->assertSame('08:00', $grid['hours'][0]);
        $this->assertSame('21:00', end($grid['hours']));
        $this->assertCount(14, $grid['hours']);
        $this->assertCount($this->tennis->units()->where('is_active', true)->count(), $grid['rows']);

        $this->get('/facilities/' . $this->tennis->id . '?date=2027-01-05')
            ->assertOk()
            ->assertSee('Times on Tue 5 Jan')
            ->assertSee('>08:00</th>', false);
    }

    public function test_cells_show_only_free_or_taken_and_keep_the_reason_for_screen_readers(): void
    {
        $this->book($this->tennis, 'Court 1', '2027-01-05 11:00:00');
        $court2 = $this->tennis->units()->where('name', 'Court 2')->firstOrFail();
        $court3 = $this->tennis->units()->where('name', 'Court 3')->firstOrFail();
        Closure::create(['facility_id' => $this->tennis->id, 'unit_id' => $court2->id, 'reason' => 'Net repair', 'starts_at' => '2027-01-05 12:00:00', 'ends_at' => '2027-01-05 13:00:00']);
        DamageReport::create(['unit_id' => $court3->id, 'reported_by' => $this->member->id, 'description' => 'Light is out', 'status' => DamageReport::OPEN]);

        $html = $this->get('/facilities/' . $this->tennis->id . '?date=2027-01-05')->assertOk()->getContent();

        $this->assertStringContainsString('title="Booked">Taken<span class="visually-hidden"> at 11:00: Booked</span>', $html);
        $this->assertStringContainsString('title="Net repair">Taken<span class="visually-hidden"> at 12:00: Net repair</span>', $html);
        $this->assertStringContainsString('title="Under repair">Taken<span class="visually-hidden"> at 14:00: Under repair</span>', $html);
        $this->assertStringContainsString('Free<span class="visually-hidden"> at 13:00</span>', $html);
        $this->assertStringNotContainsString('11:00-12:00', $html);

        $court1 = collect($this->schedule($this->tennis, '2027-01-05')->json('rows'))->firstWhere('unit', 'Court 1');
        $this->assertSame(['hour' => '11:00', 'free' => false, 'spotsLeft' => null, 'reason' => 'Booked'], collect($court1['cells'])->firstWhere('hour', '11:00'));
    }

    public function test_shared_facility_has_one_row_with_spots_left_or_full(): void
    {
        $spots = $this->pool->units()->where('is_active', true)->value('max_pax');
        $unit = $this->pool->units()->where('is_active', true)->value('name');

        foreach (range(1, $spots) as $i) {
            $this->book($this->pool, $unit, '2027-01-05 12:00:00');
        }

        $this->book($this->pool, $unit, '2027-01-05 13:00:00');

        $grid = $this->schedule($this->pool, '2027-01-05')->assertOk()->json();
        $cells = collect($grid['rows'][0]['cells']);

        $this->assertTrue($grid['shared']);
        $this->assertCount(1, $grid['rows']);
        $this->assertSame(['hour' => '12:00', 'free' => false, 'spotsLeft' => 0, 'reason' => 'Full'], $cells->firstWhere('hour', '12:00'));
        $this->assertSame($spots - 1, $cells->firstWhere('hour', '13:00')['spotsLeft']);

        $this->get('/facilities/' . $this->pool->id . '?date=2027-01-05')
            ->assertOk()
            ->assertSee('title="Full">Full<span class="visually-hidden"> at 12:00</span>', false)
            ->assertSee(($spots - 1) . ' left<span class="visually-hidden"> at 13:00</span>', false);
    }

    private function wholeHall(): Facility
    {
        $badminton = Facility::where('name', BookingRules::HALL_COVERS)->firstOrFail();
        $hall = Facility::create([
            'category_id' => $badminton->category_id,
            'name' => BookingRules::HALL_FACILITY,
            'building' => 'Sports Complex',
            'booking_mode' => 'unit',
            'opens_at' => '09:00',
            'closes_at' => '21:00',
        ]);
        Unit::create(['facility_id' => $hall->id, 'name' => 'Whole hall', 'floor' => 'Ground Floor', 'min_pax' => 1, 'max_pax' => 200, 'is_active' => true]);

        return $hall;
    }

    private function cell($response, string $unit, string $hour): array
    {
        return collect(collect($response->json('rows'))->firstWhere('unit', $unit)['cells'])->firstWhere('hour', $hour);
    }

    public function test_a_whole_hall_booking_takes_every_badminton_court(): void
    {
        $badminton = Facility::where('name', BookingRules::HALL_COVERS)->firstOrFail();
        $this->book($this->wholeHall(), 'Whole hall', '2027-01-05 12:00:00');

        $grid = $this->schedule($badminton, '2027-01-05')->assertOk();
        $this->assertSame($badminton->units()->count(), count($grid->json('rows')));

        foreach ($badminton->units as $court) {
            $this->assertSame(['hour' => '12:00', 'free' => false, 'spotsLeft' => null, 'reason' => 'Booked'], $this->cell($grid, $court->name, '12:00'));
            $this->assertTrue($this->cell($grid, $court->name, '13:00')['free']);
        }

        $this->get('/facilities/' . $badminton->id . '?date=2027-01-05')
            ->assertOk()
            ->assertSee('data-hour="12:00" class="m2-cell m2-cell-taken" title="Booked">Taken', false);

        $slot = collect($this->withHeaders(['X-Module-Key' => 'test-module-key'])->getJson('/api/facility/availability?' . http_build_query([
            'requestID' => 'hall-1', 'timeStamp' => '2027-01-04 10:30:00', 'facilityID' => $badminton->id, 'date' => '2027-01-05', 'role' => 'student',
        ]))->assertOk()->json('data.slots'))->where('unit', 'Court 1')->firstWhere('startsAt', '2027-01-05 12:00:00');
        $this->assertFalse($slot['available']);
        $this->assertSame('Booked', $slot['reason']);

        $this->assertTrue($this->cell($this->schedule($this->tennis, '2027-01-05'), 'Court 1', '12:00')['free']);
    }

    public function test_a_pending_hall_event_request_keeps_the_courts_taken_after_the_hold(): void
    {
        $badminton = Facility::where('name', BookingRules::HALL_COVERS)->firstOrFail();
        $event = $this->book($this->wholeHall(), 'Whole hall', '2027-01-05 12:00:00');
        $event->update(['status' => 'pending', 'purpose' => 'Faculty sports day']);
        $event->forceFill(['created_at' => now()->subHour()])->save();

        $this->assertSame('Booked', $this->cell($this->schedule($badminton, '2027-01-05'), 'Court 1', '12:00')['reason']);

        $event->update(['status' => 'cancelled']);

        $this->assertTrue($this->cell($this->schedule($badminton, '2027-01-05'), 'Court 1', '12:00')['free']);
    }

    public function test_a_badminton_court_booking_takes_the_whole_hall(): void
    {
        $hall = $this->wholeHall();
        $this->book(Facility::where('name', BookingRules::HALL_COVERS)->firstOrFail(), 'Court 2', '2027-01-05 15:00:00');

        $grid = $this->schedule($hall, '2027-01-05')->assertOk();

        $this->assertCount(1, $grid->json('rows'));
        $this->assertSame('Booked', $this->cell($grid, 'Whole hall', '15:00')['reason']);
        $this->assertTrue($this->cell($grid, 'Whole hall', '16:00')['free']);
    }

    public function test_schedule_endpoint_returns_the_grid_as_json(): void
    {
        $this->schedule($this->tennis, '2027-01-05')
            ->assertOk()
            ->assertJsonStructure([
                'facilityID', 'facility', 'date', 'shared', 'hours',
                'rows' => [['unitID', 'unit', 'cells' => [['hour', 'free', 'spotsLeft', 'reason']]]],
            ])
            ->assertJson(['facilityID' => $this->tennis->id, 'facility' => 'Tennis', 'date' => '2027-01-05', 'shared' => false]);
    }

    public function test_schedule_endpoint_validates_the_date(): void
    {
        foreach (['', '2027-01-03', '2027-01-12', '2027-13-40', 'abc'] as $date) {
            $this->schedule($this->tennis, $date)->assertStatus(422)->assertJsonValidationErrors('date');
        }

        $this->getJson('/facilities/' . $this->tennis->id . '/schedule?date[]=2027-01-05')->assertStatus(422);
        $this->schedule($this->tennis, '2027-01-11')->assertOk();
        $this->getJson('/facilities/999999/schedule?date=2027-01-05')->assertNotFound();
    }

    public function test_schedule_endpoint_allows_sixty_requests_a_minute(): void
    {
        foreach (range(1, 60) as $i) {
            $this->schedule($this->tennis, 'abc')->assertStatus(422);
        }

        $this->schedule($this->tennis, '2027-01-05')->assertStatus(429);
    }
}
