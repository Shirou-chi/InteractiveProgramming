<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace Tests\Feature\M2;

use App\Models\Facility;
use App\Models\User;
use App\Patterns\Facility\FacilityTypeService;
use App\Patterns\Facility\SharedFacility;
use App\Patterns\Facility\UnitFacility;
use Database\Seeders\DemoSeeder;
use Database\Seeders\FacilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FacilityCatalogueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->seed(FacilitySeeder::class);
        Http::fake();
    }

    private function allPages(string $url): string
    {
        $html = '';

        foreach ([1, 2] as $page) {
            $html .= $this->get($url . (str_contains($url, '?') ? '&' : '?') . 'page=' . $page)->assertOk()->getContent();
        }

        return $html;
    }

    public function test_browse_lists_facilities_grouped_by_venue(): void
    {
        $this->get('/facilities')
            ->assertOk()
            ->assertSee('Sports Complex')
            ->assertSee('Club House')
            ->assertSee('Swimming Pool')
            ->assertSee('Futsal')
            ->assertSee('RM62.50 / h')
            ->assertSee('images/facilities/squash.jpg');
    }

    public function test_browse_shows_free_when_nobody_pays(): void
    {
        $this->get('/facilities?q=Track')
            ->assertOk()
            ->assertSee('Track')
            ->assertSee('Free');
    }

    public function test_search_filters_by_name(): void
    {
        $this->get('/facilities?q=swim')
            ->assertOk()
            ->assertSee('Swimming Pool')
            ->assertDontSee('Futsal');
    }

    public function test_category_filter_shows_only_that_category(): void
    {
        $fitness = Facility::where('name', 'Track')->first()->category_id;

        $this->get('/facilities?category=' . $fitness)
            ->assertOk()
            ->assertSee('Track')
            ->assertDontSee('Futsal');
    }

    public function test_sql_injection_search_returns_no_rows_and_no_error(): void
    {
        $this->get('/facilities?q=' . urlencode("' OR 1=1 --"))
            ->assertOk()
            ->assertSee('No facilities match your search.')
            ->assertDontSee('Swimming Pool');

        $this->assertSame(18, Facility::count());
    }

    public function test_invalid_category_gives_a_validation_error(): void
    {
        $this->get('/facilities?category=abc')
            ->assertRedirect()
            ->assertSessionHasErrors('category');
    }

    public function test_too_long_search_gives_a_validation_error(): void
    {
        $this->get('/facilities?q=' . str_repeat('a', 101))
            ->assertSessionHasErrors('q');
    }

    public function test_only_what_i_can_book_shows_students_only_facilities_to_a_student(): void
    {
        $student = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();

        $this->actingAs($student);
        $html = $this->allPages('/facilities?mine=1');

        $this->assertStringContainsString('Snooker', $html);
        $this->assertStringContainsString('Karaoke Room', $html);
        $this->assertStringContainsString('Tennis', $html);
        $this->assertStringNotContainsString('Football Field', $html);
    }

    public function test_only_what_i_can_book_hides_students_only_facilities_from_guests(): void
    {
        $this->assertStringContainsString('Snooker', $this->allPages('/facilities'));

        $html = $this->allPages('/facilities?mine=1');

        $this->assertStringContainsString('Tennis', $html);
        $this->assertStringContainsString('Swimming Pool', $html);
        $this->assertStringNotContainsString('Snooker', $html);
        $this->assertStringNotContainsString('Karaoke Room', $html);
        $this->assertStringNotContainsString('Track', $html);
    }

    public function test_only_what_i_can_book_is_empty_for_a_banned_or_inactive_member(): void
    {
        $student = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();

        foreach ([['banned' => true, 'accountStatus' => 'active'], ['banned' => false, 'accountStatus' => 'suspended']] as $state) {
            Http::swap(new \Illuminate\Http\Client\Factory());
            Http::fake(['*/api/member/eligibility*' => Http::response(['data' => ['role' => 'student'] + $state])]);

            $this->actingAs($student)->get('/facilities?mine=1')
                ->assertOk()
                ->assertSee('No facilities match your search.')
                ->assertDontSee('Tennis');
        }
    }

    public function test_only_what_i_can_book_must_be_a_boolean(): void
    {
        $this->get('/facilities?mine=yes')
            ->assertRedirect()
            ->assertSessionHasErrors('mine');
    }

    public function test_detail_book_button_links_to_that_facility_grid(): void
    {
        $tennis = Facility::where('name', 'Tennis')->first();

        $this->get('/facilities/' . $tennis->id)
            ->assertOk()
            ->assertSee('href="' . route('booking.grid', $tennis) . '"', false)
            ->assertDontSee('href="' . route('booking.grid') . '"', false);
    }

    public function test_detail_shows_prices_and_rules(): void
    {
        $tennis = Facility::where('name', 'Tennis')->first();

        $this->get('/facilities/' . $tennis->id)
            ->assertOk()
            ->assertSee('Tennis')
            ->assertSee('RM20.00')
            ->assertSee('RM30.00')
            ->assertSee('Alumni')
            ->assertSee('Public')
            ->assertDontSee('Alumni and public, from')
            ->assertSee('Open 08:00-22:00.')
            ->assertSee('Bookings are 1-hour slots.')
            ->assertSee('Who can book: Student, Staff, Alumni, Public.')
            ->assertSee('After 15 minutes the booking is released.')
            ->assertSee('Cancel before 17:00 on the day for a full refund.')
            ->assertSee('Tennis racket');
    }

    public function test_detail_hides_roles_that_cannot_book(): void
    {
        $snooker = Facility::where('name', 'Snooker')->first();

        $this->get('/facilities/' . $snooker->id)
            ->assertOk()
            ->assertSee('Who can book: Student, Staff.')
            ->assertDontSee('pill-alumni', false)
            ->assertDontSee('pill-public', false);
    }

    public function test_unknown_facility_is_not_found(): void
    {
        $this->get('/facilities/999999')->assertNotFound();
    }

    public function test_detail_route_only_accepts_numbers(): void
    {
        $this->get('/facilities/1abc')->assertNotFound();
    }

    public function test_browse_shows_no_price_when_only_students_and_staff_can_book(): void
    {
        $this->get('/facilities?q=Snooker')
            ->assertOk()
            ->assertSee('Students &amp; Staff only', false)
            ->assertDontSee('<span class="money-row-amount">Free</span>', false);
    }

    public function test_role_without_a_price_row_is_not_listed_as_able_to_book(): void
    {
        $squash = Facility::where('name', 'Squash')->where('building', 'Sports Complex')->first();
        $squash->update(['allow_public' => true]);

        $this->get('/facilities/' . $squash->id)
            ->assertOk()
            ->assertSee('Who can book: Student, Staff, Alumni.')
            ->assertDontSee('pill-public', false)
            ->assertDontSee('Not open');
    }

    public function test_events_only_facility_lists_nobody_for_normal_slots(): void
    {
        $field = Facility::where('name', 'Football Field')->first();

        $this->get('/facilities/' . $field->id)
            ->assertOk()
            ->assertSee('Events only')
            ->assertDontSee('Who can book: Student')
            ->assertDontSee('pill-alumni', false);
    }

    public function test_static_facility_pages_still_work(): void
    {
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());

        $this->get('/facilities/report-damage')->assertOk();
        $this->get('/facilities/equipment')->assertOk();
    }

    public function test_factory_picks_the_product_from_booking_mode(): void
    {
        $badminton = Facility::where('name', 'Badminton')->first();
        $pool = Facility::where('name', 'Swimming Pool')->first();

        $this->assertInstanceOf(UnitFacility::class, FacilityTypeService::creatorFor($badminton)->createFacility());
        $this->assertInstanceOf(SharedFacility::class, FacilityTypeService::creatorFor($pool)->createFacility());
    }

    public function test_unit_facility_gives_one_hour_slots_per_active_unit(): void
    {
        $badminton = Facility::where('name', 'Badminton')->first();
        $badminton->units()->where('name', 'Court 4')->update(['is_active' => false]);
        $badminton->load('units');

        $slots = FacilityTypeService::creatorFor($badminton)->slotsFor($badminton, '2026-12-08');

        $this->assertCount(3 * 14, $slots);
        $this->assertSame('Court 1', $slots[0]['unit']);
        $this->assertSame('2026-12-08 08:00', $slots[0]['starts_at']->format('Y-m-d H:i'));
        $this->assertSame('09:00', $slots[0]['ends_at']->format('H:i'));
        $this->assertSame('22:00', end($slots)['ends_at']->format('H:i'));
    }

    public function test_shared_facility_gives_one_hour_sessions_with_spots(): void
    {
        $pool = Facility::with('units')->where('name', 'Swimming Pool')->first();

        $slots = FacilityTypeService::creatorFor($pool)->slotsFor($pool, '2026-12-08');

        $this->assertCount(14, $slots);
        $this->assertSame('07:00', $slots[0]['starts_at']->format('H:i'));
        $this->assertSame('08:00', $slots[0]['ends_at']->format('H:i'));
        $this->assertSame(40, $slots[0]['spots']);
    }

    public function test_facility_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seed(FacilitySeeder::class);

        $this->assertSame(18, Facility::count());
        $this->assertSame(1, Facility::where('name', 'Tennis')->count());
    }

    public function test_students_and_staff_are_not_listed_when_only_outsiders_have_prices(): void
    {
        $tennis = Facility::where('name', 'Tennis')->firstOrFail();
        $tennis->prices()->whereIn('role', ['student', 'staff'])->delete();
        $student = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();

        $this->get('/facilities/' . $tennis->id)
            ->assertOk()
            ->assertSee('Who can book: Alumni, Public.');

        $this->actingAs($student);
        $html = $this->allPages('/facilities?mine=1');

        $this->assertStringContainsString('Snooker', $html);
        $this->assertStringNotContainsString('href="' . route('facility.detail', $tennis) . '"', $html);
    }

    public function test_staff_is_not_listed_without_a_staff_price(): void
    {
        $snooker = Facility::where('name', 'Snooker')->firstOrFail();
        $snooker->prices()->where('role', 'staff')->delete();

        $this->get('/facilities/' . $snooker->id)
            ->assertOk()
            ->assertSee('Who can book: Student.');
    }

    public function test_browse_shows_free_to_a_student_on_a_students_only_facility(): void
    {
        $student = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();

        $this->actingAs($student)->get('/facilities?q=Snooker')
            ->assertOk()
            ->assertSee('<span class="money-row-amount">Free</span>', false)
            ->assertDontSee("You can't book this", false);
    }

    public function test_browse_shows_the_lock_line_to_guests_on_a_students_only_facility(): void
    {
        $this->get('/facilities?q=Snooker')
            ->assertOk()
            ->assertSee("You can't book this", false);
    }
}
