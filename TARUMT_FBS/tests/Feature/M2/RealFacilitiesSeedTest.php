<?php

namespace Tests\Feature\M2;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\Facility;
use App\Models\Price;
use App\Models\Unit;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DiscussionRoomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RealFacilitiesSeedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::fake();
    }

    public function test_seeding_twice_keeps_the_facility_catalogue(): void
    {
        $this->seed(DatabaseSeeder::class);
        $before = [Facility::count(), Unit::count(), Price::count(), Category::count(), Equipment::count(), Booking::count()];
        $bookingUnits = Booking::orderBy('id')->pluck('unit_id', 'id');
        $badmintonId = Facility::where('name', 'Badminton')->where('building', 'Sports Complex')->value('id');

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($before, [Facility::count(), Unit::count(), Price::count(), Category::count(), Equipment::count(), Booking::count()]);
        $this->assertSame(21, Facility::count());
        $this->assertSame(21, Facility::active()->count());
        $this->assertSame(17, Equipment::count());
        $this->assertSame(3, Equipment::where('name', 'Exercise mat')->distinct()->count('facility_id'));
        $this->assertSame(21, Facility::query()->get()->unique(fn ($facility) => $facility->name . '|' . $facility->building)->count());
        $this->assertSame($badmintonId, Facility::where('name', 'Badminton')->value('id'));
        $this->assertEquals($bookingUnits, Booking::orderBy('id')->pluck('unit_id', 'id'));

        foreach (Facility::with(['units', 'prices'])->get() as $facility) {
            $label = $facility->name . ' (' . $facility->building . ')';
            $roles = $facility->prices->pluck('role')->unique();

            $this->assertTrue($facility->units->isNotEmpty(), $label);
            if ($facility->is_active) {
                $this->assertTrue($facility->units->where('is_active', true)->isNotEmpty(), $label);
            }
            $this->assertLessThan(substr($facility->closes_at, 0, 5), substr($facility->opens_at, 0, 5), $label);
            $this->assertSame($facility->allow_alumni, $roles->contains('alumni'), $label);
            $this->assertSame($facility->allow_public, $roles->contains('public'), $label);

            foreach ($roles as $role) {
                $this->assertEqualsCanonicalizing(['weekday', 'weekend'], $facility->prices->where('role', $role)->pluck('day_type')->all(), $label . ' ' . $role);
            }

            foreach ($facility->prices->whereIn('role', ['student', 'staff']) as $price) {
                $this->assertEquals(0, $price->amount, $label);
            }
        }

        foreach (Booking::with('unit')->get() as $booking) {
            $this->assertNotNull($booking->unit);
            $this->assertTrue($booking->unit->is_active);
        }

        $html = $this->get('/facilities')->assertOk()->getContent();

        foreach (Facility::active()->get()->countBy('name') as $name => $count) {
            $this->assertSame($count, substr_count($html, '<h4 class="mb-0">' . e($name) . '</h4>'), $name);
        }
    }

    public function test_discussion_room_seed_preserves_confirmed_settings_when_run_again(): void
    {
        $this->seed(DiscussionRoomSeeder::class);
        $library = Facility::where('building', 'Library')->sole();
        $citc = Facility::where('building', 'CITC')->sole();
        $arena = Facility::where('building', 'Skyfield Arena')->sole();

        $this->assertSame($before, [Facility::count(), Unit::count(), Price::count(), Category::count()]);
        $this->assertSame(19, Facility::count());
        $this->assertSame(0, User::count());
    }

    public function test_whole_hall_is_an_events_only_venue(): void
    {
        $this->seed(DatabaseSeeder::class);

        $hall = Facility::with(['units', 'prices'])->where('name', 'Sports Complex (Whole Hall)')->where('building', 'Sports Complex')->firstOrFail();
        $badminton = Facility::where('name', 'Badminton')->where('building', 'Sports Complex')->firstOrFail();

        $this->assertSame('unit', $hall->booking_mode);
        $this->assertSame($badminton->category_id, $hall->category_id);
        $this->assertSame(['09:00', '21:00'], [substr($hall->opens_at, 0, 5), substr($hall->closes_at, 0, 5)]);
        $this->assertFalse($hall->allow_alumni);
        $this->assertFalse($hall->allow_public);
        $this->assertTrue($hall->prices->isEmpty());
        $this->assertEquals([['Whole hall', 'Ground Floor', 1, 200]], $hall->units->map(fn ($unit) => [$unit->name, $unit->floor, $unit->min_pax, $unit->max_pax])->all());

        $student = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();

        $this->actingAs($student)->get('/events/new')->assertOk()->assertSee('Sports Complex (Whole Hall)')->assertSee('Whole hall');
        $this->get('/facilities?q=Whole+Hall')->assertOk()->assertSee('Events only')->assertDontSee('href="' . route('facility.detail', $hall) . '"', false);
    }
}
