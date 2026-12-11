<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace Tests\Feature\M2;

use App\Models\Category;
use App\Models\Closure;
use App\Models\DamageReport;
use App\Models\Equipment;
use App\Models\Facility;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\FacilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FacilityPaginationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->seed(FacilitySeeder::class);
        Http::fake();

        $this->admin = User::where('email', 'admin@tarc.edu.my')->firstOrFail();
    }

    public function test_browse_has_a_second_page_and_keeps_the_filters(): void
    {
        $category = Category::firstOrCreate(['name' => 'Indoor games']);

        foreach (range(1, 13) as $i) {
            Facility::create(['category_id' => $category->id, 'name' => 'Table Tennis ' . $i, 'building' => 'Club House', 'booking_mode' => 'unit', 'opens_at' => '09:00', 'closes_at' => '21:00']);
        }

        $total = Facility::count();
        $first = $this->get('/facilities')->assertOk()->assertSee($total . ' facilities in')->getContent();
        $second = $this->get('/facilities?page=2')->assertOk()->getContent();

        $this->assertSame(12, substr_count($first, '<h4 class="mb-0">'));
        $this->assertSame(min(12, $total - 12), substr_count($second, '<h4 class="mb-0">'));

        $this->get('/facilities?q=Table+Tennis&category=' . $category->id)
            ->assertOk()
            ->assertSee('13 facilities in 1 venue')
            ->assertSee('href="' . url('/facilities') . '?q=Table%20Tennis&amp;category=' . $category->id . '&amp;page=2"', false);

        $this->get('/facilities?q=Table+Tennis&category=' . $category->id . '&page=2')
            ->assertOk()
            ->assertSee('<h4 class="mb-0">Table Tennis 13</h4>', false)
            ->assertDontSee('<h4 class="mb-0">Table Tennis 1</h4>', false)
            ->assertDontSee('Swimming Pool');
    }

    public function test_admin_facility_tree_has_a_second_page(): void
    {
        $this->actingAs($this->admin);
        $total = Facility::count();
        $selected = Facility::orderBy('building')->orderBy('id')->firstOrFail();

        $first = $this->get('/admin/facilities')->assertOk()->getContent();
        $second = $this->get('/admin/facilities?facility=' . $selected->id . '&page=2')->assertOk()->getContent();

        $this->assertSame(12, substr_count($first, '#facility-form"'));
        $this->assertSame($total - 12, substr_count($second, '#facility-form"'));
        $this->assertStringContainsString('facility=' . $selected->id . '&amp;page=1"', $second);
        $this->assertStringContainsString('<h2 id="facility-title" class="h3 mb-1">' . e($selected->name) . '</h2>', $second);
    }

    public function test_admin_equipment_has_a_second_page(): void
    {
        $facility = Facility::firstOrFail();

        foreach (range(1, 11) as $i) {
            Equipment::create(['facility_id' => $facility->id, 'name' => 'Cone ' . $i, 'stock' => 5, 'rental_price' => 1]);
        }

        $total = Equipment::count();
        $this->actingAs($this->admin);

        $this->assertSame(10, substr_count($this->get('/admin/equipment')->assertOk()->getContent(), 'Edit<span class="visually-hidden">'));
        $this->assertSame(min(10, $total - 10), substr_count($this->get('/admin/equipment?page=2')->assertOk()->getContent(), 'Edit<span class="visually-hidden">'));
    }

    public function test_admin_closures_have_a_second_page(): void
    {
        $facility = Facility::firstOrFail();

        foreach (range(1, 11) as $i) {
            Closure::create(['facility_id' => $facility->id, 'unit_id' => null, 'reason' => 'Cleaning ' . $i, 'starts_at' => now()->addDays($i), 'ends_at' => now()->addDays($i)->addHour()]);
        }

        $total = Closure::where('ends_at', '>=', now())->count();
        $this->actingAs($this->admin);

        $this->get('/admin/closures')->assertOk()->assertSee('· ' . $total . ' upcoming');
        $this->assertSame(10, substr_count($this->get('/admin/closures')->getContent(), '>Reopen now</button>'));
        $this->assertSame($total - 10, substr_count($this->get('/admin/closures?page=2')->assertOk()->getContent(), '>Reopen now</button>'));
    }

    public function test_admin_damage_reports_have_a_second_page_and_keep_the_status_filter(): void
    {
        $unit = Facility::firstOrFail()->units()->firstOrFail();

        foreach (range(1, 11) as $i) {
            DamageReport::create(['unit_id' => $unit->id, 'reported_by' => User::where('email', 'demo@student.tarc.edu.my')->value('id'), 'description' => 'Loose panel ' . $i, 'status' => DamageReport::OPEN]);
        }

        DamageReport::create(['unit_id' => $unit->id, 'reported_by' => User::where('email', 'demo@student.tarc.edu.my')->value('id'), 'description' => 'Fixed light', 'status' => DamageReport::RESOLVED]);

        $this->actingAs($this->admin);
        $item = 'class="d-flex align-items-center gap-3 p-3 text-body';

        $first = $this->get('/admin/damage-reports?status=open')->assertOk()->getContent();
        $second = $this->get('/admin/damage-reports?status=open&page=2')->assertOk()->getContent();

        $this->assertSame(10, substr_count($first, $item));
        $this->assertSame(1, substr_count($second, $item));
        $this->assertStringContainsString('?status=open&amp;page=2"', $first);
        $this->assertStringNotContainsString('Fixed light', $second);
    }
}
