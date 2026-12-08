<?php

namespace Tests\Feature\M2;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\Facility;
use App\Models\Price;
use App\Models\Unit;
use Database\Seeders\DatabaseSeeder;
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

    public function test_seeding_twice_gives_the_18_real_facilities(): void
    {
        $this->seed(DatabaseSeeder::class);
        $before = [Facility::count(), Unit::count(), Price::count(), Category::count(), Equipment::count(), Booking::count()];
        $bookingUnits = Booking::orderBy('id')->pluck('unit_id', 'id');
        $badmintonId = Facility::where('name', 'Badminton')->where('building', 'Sports Complex')->value('id');

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($before, [Facility::count(), Unit::count(), Price::count(), Category::count(), Equipment::count(), Booking::count()]);
        $this->assertSame(18, Facility::count());
        $this->assertSame(18, Facility::query()->get()->unique(fn ($facility) => $facility->name . '|' . $facility->building)->count());
        $this->assertSame($badmintonId, Facility::where('name', 'Badminton')->value('id'));
        $this->assertEquals($bookingUnits, Booking::orderBy('id')->pluck('unit_id', 'id'));

        foreach (Facility::with(['units', 'prices'])->get() as $facility) {
            $label = $facility->name . ' (' . $facility->building . ')';
            $roles = $facility->prices->pluck('role')->unique();

            $this->assertTrue($facility->units->where('is_active', true)->isNotEmpty(), $label);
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

        foreach (Facility::all()->countBy('name') as $name => $count) {
            $this->assertSame($count, substr_count($html, '<h4 class="mb-0">' . e($name) . '</h4>'), $name);
        }
    }
}
