<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace Tests\Feature\M2;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Closure;
use App\Models\Facility;
use App\Models\Member;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Price;
use App\Models\Refund;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\DiscussionRoomSeeder;
use Database\Seeders\FacilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FacilityAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $admin = User::factory()->create();
        Admin::create(['user_id' => $admin->id, 'granted_at' => now()]);
        $this->actingAs($admin);
    }

    private function seedAll(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(FacilitySeeder::class);
    }

    private function facility(string $name, string $building): Facility
    {
        return Facility::where('name', $name)->where('building', $building)->firstOrFail();
    }

    public function test_guest_is_sent_to_login_on_admin_and_member_pages(): void
    {
        auth()->logout();

        foreach (['/admin/facilities', '/admin/schedule', '/admin/pricing', '/admin/closures', '/admin/damage-reports', '/admin/equipment'] as $url) {
            $this->get($url)->assertRedirect(route('admin-login'));
        }

        foreach (['/facilities/report-damage', '/facilities/equipment'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $this->post('/admin/facilities', ['name' => 'Table Tennis'])->assertRedirect(route('admin-login'));
        $this->assertSame(0, Facility::count());
    }

    public function test_member_gets_403_on_admin_pages(): void
    {
        $user = User::factory()->create();
        Member::create(['user_id' => $user->id, 'member_no' => 'M0000001', 'joined_at' => now()]);
        $this->actingAs($user);

        foreach (['/admin/facilities', '/admin/schedule', '/admin/pricing', '/admin/closures', '/admin/damage-reports', '/admin/equipment'] as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->post('/admin/facilities', ['name' => 'Table Tennis'])->assertForbidden();
        $this->assertSame(0, Facility::count());
    }

    public function test_admin_pages_show_data_from_the_database(): void
    {
        $this->seedAll();
        $pool = $this->facility('Swimming Pool', 'Club House');

        $this->get('/admin/facilities?facility=' . $pool->id)->assertOk()->assertSee('Swimming Pool')->assertSee('Pool 1')->assertSee('Fitness');
        $unit = $pool->units()->firstOrFail();
        $editUrl = route('facility.admin.facilities', ['facility' => $pool->id, 'unit' => $unit->id]);
        $this->get($editUrl)->assertOk()->assertSee('Edit Pool 1');
        $this->get('/admin/schedule?facility=' . $pool->id)->assertOk()->assertSee('07:00-08:00')->assertSee('40 spots');
        $this->get('/admin/pricing?facility=' . $pool->id)->assertOk()->assertSee('value="8.00"', false);
        $this->get('/admin/closures')->assertOk()->assertSee('No upcoming closures')->assertSee('Search by facility or building')->assertSee('Pool 1');
    }

    public function test_unit_pages_paginate_large_facilities_and_keep_the_page_when_editing(): void
    {
        $this->seed(DiscussionRoomSeeder::class);
        $library = Facility::where('building', 'Library')->sole();
        $pageTwo = ['facility' => $library->id, 'page' => 2];
        $unit = $library->units()->where('name', 'A14')->sole();

        $this->get(route('facility.admin.facilities', ['facility' => $library->id]))
            ->assertOk()->assertViewHas('units', fn ($units) => $units->count() === 10 && $units->lastPage() === 4)
            ->assertSee('36 units')->assertSee('1A Zone A / 2A Zone B')->assertSee('A11')->assertDontSee('A12')
            ->assertSee('sort=name');
        $this->get(route('facility.admin.facilities', $pageTwo + ['unit' => $unit->id]))
            ->assertOk()->assertSee('Edit A14')->assertDontSee('A11');
        $this->get(route('facility.admin.facilities', ['facility' => $library->id, 'page' => 4]))
            ->assertOk()->assertViewHas('units', fn ($units) => $units->count() === 6)
            ->assertSee('B18');

        $this->put(route('facility.admin.units.update', ['unit' => $unit, 'page' => 2]), $this->unitForm($unit, 9))
            ->assertRedirect(route('facility.admin.facilities', $pageTwo));
        $this->assertSame(9, $unit->fresh()->max_pax);

        $nameSort = ['facility' => $library->id, 'sort' => 'name'];
        $this->get(route('facility.admin.facilities', $nameSort))
            ->assertOk()
            ->assertViewHas('units', fn ($units) => $units->getCollection()->pluck('name')->take(3)->all() === ['A1', 'A2', 'A3'])
            ->assertSee(route('facility.admin.facilities', $nameSort + ['page' => 2]) . '#facility-units');

        $arena = Facility::where('building', 'Skyfield Arena')->sole();
        $this->get(route('facility.admin.facilities', ['facility' => $arena->id, 'sort' => 'name']))
            ->assertOk()
            ->assertViewHas('units', fn ($units) => $units->getCollection()->pluck('name')->all()
                === array_map(fn ($number) => "TA/263 ($number)", range(1, 10)));
    }

    public function test_admin_can_create_a_facility(): void
    {
        $this->seedAll();

        $this->post('/admin/facilities', [
            'category_id' => Category::first()->id,
            'name' => 'Table Tennis',
            'building' => 'Club House',
            'booking_mode' => 'unit',
            'allow_alumni' => '1',
            'opens_at' => '09:00',
            'closes_at' => '21:00',
        ])->assertRedirect()->assertSessionHas('status');

        $facility = Facility::where('name', 'Table Tennis')->firstOrFail();
        $this->assertTrue($facility->allow_alumni);
        $this->assertFalse($facility->allow_public);

        foreach (['student', 'staff'] as $role) {
            foreach (['weekday', 'weekend'] as $dayType) {
                $this->assertSame('Free', $facility->fresh('prices')->priceLabel($role, $dayType));
            }
        }
        $this->assertSame(4, $facility->prices()->count());
    }

    public function test_facility_create_rejects_bad_input(): void
    {
        $this->seedAll();

        $this->post('/admin/facilities', [
            'category_id' => 9999,
            'name' => str_repeat('a', 151),
            'building' => 'Club House',
            'booking_mode' => 'hourly',
            'opens_at' => '21:00',
            'closes_at' => '09:00',
        ])->assertSessionHasErrors(['category_id', 'name', 'booking_mode', 'closes_at'], null, 'newFacility');

        $this->from('/admin/facilities')->followingRedirects()->post('/admin/facilities', ['name' => '', 'opens_at' => '21:00', 'closes_at' => '09:00'])
            ->assertOk()
            ->assertSee('The name field is required.')
            ->assertSee("getElementById('facility-modal')", false);

        $this->assertDatabaseMissing('facilities', ['building' => 'Club House', 'booking_mode' => 'hourly']);
    }

    public function test_admin_can_update_a_facility(): void
    {
        $this->seedAll();
        $tennis = $this->facility('Tennis', 'Sports Complex');

        $this->put('/admin/facilities/' . $tennis->id, [
            'category_id' => $tennis->category_id,
            'name' => 'Tennis Courts',
            'building' => 'Sports Complex',
            'booking_mode' => 'unit',
            'allow_alumni' => '1',
        ])->assertRedirect()->assertSessionHas('status');

        $tennis->refresh();
        $this->assertSame('Tennis Courts', $tennis->name);
        $this->assertFalse($tennis->allow_public);
    }

    public function test_venue_must_be_one_of_the_listed_venues(): void
    {
        $this->seedAll();
        $tennis = $this->facility('Tennis', 'Sports Complex');
        $payload = ['category_id' => $tennis->category_id, 'name' => 'Table Tennis', 'building' => 'Moon Base', 'booking_mode' => 'unit'];

        $this->post('/admin/facilities', $payload + ['opens_at' => '09:00', 'closes_at' => '21:00'])
            ->assertSessionHasErrors('building', null, 'newFacility');
        $this->assertDatabaseMissing('facilities', ['name' => 'Table Tennis']);

        $this->put('/admin/facilities/' . $tennis->id, $payload)->assertSessionHasErrors('building');
        $this->assertSame('Sports Complex', $tennis->fresh()->building);

        $this->put('/admin/facilities/' . $tennis->id, ['building' => 'Skyfield Arena'] + $payload)->assertSessionHasNoErrors();
        $this->assertSame('Skyfield Arena', $tennis->fresh()->building);
    }

    public function test_add_facility_form_starts_without_a_venue_and_requires_one(): void
    {
        $this->seedAll();

        $this->get('/admin/facilities')->assertOk()
            ->assertSee('<input type="hidden" name="building" value="">', false);

        $this->post('/admin/facilities', [
            'category_id' => Category::first()->id,
            'name' => 'Table Tennis',
            'building' => '',
            'booking_mode' => 'unit',
            'opens_at' => '09:00',
            'closes_at' => '21:00',
        ])->assertSessionHasErrors('building', null, 'newFacility');
    }

    public function test_every_seeded_venue_is_in_the_venue_list(): void
    {
        $this->seedAll();

        $seededVenues = Facility::distinct()->pluck('building')->all();
        $this->assertSame([], array_diff($seededVenues, Facility::VENUES));
    }

    public function test_facility_form_shows_the_venue_options(): void
    {
        $this->seedAll();
        $tennis = $this->facility('Tennis', 'Sports Complex');

        $response = $this->get('/admin/facilities?facility=' . $tennis->id)->assertOk()
            ->assertSee('data-value="Skyfield Arena"', false)
            ->assertSee('data-value="Outdoor Facilities"', false)
            ->assertSee('<input type="hidden" name="building" value="Sports Complex">', false);
        $this->assertSame(0, preg_match('/<select\b[^>]*\bname="building"/', $response->getContent()));
    }

    public function test_facility_with_upcoming_bookings_cannot_be_deactivated(): void
    {
        $this->seedAll();
        $badminton = Facility::where('name', 'Badminton')->firstOrFail();

        $this->patch(route('facility.admin.facilities.status', $badminton), ['is_active' => '0'])
            ->assertRedirect()->assertSessionHas('error');

        $this->assertTrue($badminton->fresh()->is_active);
    }

    public function test_facility_status_preserves_units_and_prices_and_can_be_reactivated(): void
    {
        $this->seedAll();
        $squash = $this->facility('Squash', 'Club House');
        $unit = $squash->units()->firstOrFail();
        $unit->update(['is_active' => false]);
        $unitCount = $squash->units()->count();
        $priceCount = $squash->prices()->count();

        $this->patch(route('facility.admin.facilities.status', $squash), ['is_active' => '0'])
            ->assertRedirect()->assertSessionHas('status');

        $this->assertFalse($squash->fresh()->is_active);
        $this->assertSame($unitCount, $squash->units()->count());
        $this->assertSame($priceCount, $squash->prices()->count());
        $this->get(route('facility.admin.facilities', ['facility' => $squash->id]))
            ->assertOk()->assertSee('Reactivate facility');

        $this->patch(route('facility.admin.facilities.status', $squash), ['is_active' => '1'])
            ->assertRedirect()->assertSessionHas('status');

        $this->assertTrue($squash->fresh()->is_active);
        $this->assertFalse($unit->fresh()->is_active);
    }

    public function test_duplicate_unit_name_in_the_same_facility_is_rejected(): void
    {
        $this->seedAll();
        $badminton = Facility::where('name', 'Badminton')->firstOrFail();
        $unit = ['name' => 'Court 1', 'floor' => 'GF', 'min_pax' => 2, 'max_pax' => 4, 'is_active' => '1'];

        $this->post('/admin/facilities/' . $badminton->id . '/units', $unit)->assertSessionHasErrors('name', null, 'unit');
        $this->assertSame(1, Unit::where('facility_id', $badminton->id)->where('name', 'Court 1')->count());

        $pool = $this->facility('Swimming Pool', 'Club House');
        $this->post('/admin/facilities/' . $pool->id . '/units', $unit)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('units', ['facility_id' => $pool->id, 'name' => 'Court 1']);
    }

    public function test_unit_max_players_must_not_be_below_min_players(): void
    {
        $this->seedAll();
        $badminton = Facility::where('name', 'Badminton')->firstOrFail();

        $this->post('/admin/facilities/' . $badminton->id . '/units', ['name' => 'Court 9', 'floor' => 'GF', 'min_pax' => 4, 'max_pax' => 2])
            ->assertSessionHasErrors('max_pax', null, 'unit');
    }

    public function test_unit_status_can_change_without_losing_cancelled_booking_history(): void
    {
        $this->seedAll();
        $court = Unit::where('name', 'Court 1')->whereHas('facility', fn ($query) => $query->where('name', 'Badminton'))->firstOrFail();
        $court->bookings()->update(['status' => 'cancelled']);
        $bookingCount = $court->bookings()->count();

        $this->put('/admin/units/' . $court->id, ['name' => 'Court 1', 'floor' => '1F', 'min_pax' => 2, 'max_pax' => 6])->assertSessionHasNoErrors();
        $court->refresh();
        $this->assertSame(6, $court->max_pax);
        $this->assertFalse($court->is_active);

        $this->patch(route('facility.admin.units.status', $court), ['is_active' => '1'])->assertSessionHas('status');
        $this->assertTrue($court->fresh()->is_active);
        $this->patch(route('facility.admin.units.status', $court), ['is_active' => '0'])->assertSessionHas('status');
        $this->assertFalse($court->fresh()->is_active);
        $this->assertSame($bookingCount, $court->bookings()->count());
    }

    public function test_booking_routes_reject_inactive_units_and_facilities(): void
    {
        $this->seedAll();
        $tennis = $this->facility('Tennis', 'Sports Complex');
        $unit = $tennis->units()->firstOrFail();
        $date = today()->addDay();
        $booking = ['unit_id' => $unit->id, 'starts_at' => $date->copy()->setHour(10)->format('Y-m-d H:i')];
        $member = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();

        $unit->update(['is_active' => false]);
        $this->actingAs($member)->post(route('booking.store'), $booking)->assertNotFound();

        $unit->update(['is_active' => true]);
        $tennis->update(['is_active' => false]);
        $this->post(route('booking.store'), $booking)->assertNotFound();
        $this->get(route('booking.grid', $tennis))->assertNotFound();
        $this->get(route('facility.detail', $tennis))->assertNotFound();
        $this->withHeaders(['X-Module-Key' => 'test-module-key'])->get(route('facility.api.availability', [
            'requestID' => 'inactive-test',
            'timeStamp' => now()->toIso8601String(),
            'facilityID' => $tennis->id,
            'date' => $date->toDateString(),
            'role' => 'student',
        ]))->assertOk()->assertJsonPath('status_message', 'Facility Inactive')->assertJsonPath('data', null);
    }

    public function test_hours_change_is_blocked_by_a_future_booking_outside_the_new_hours(): void
    {
        $this->seedAll();
        $badminton = Facility::where('name', 'Badminton')->firstOrFail();

        $this->put('/admin/schedule/' . $badminton->id, ['opens_at' => '08:00', 'closes_at' => '18:00'])->assertSessionHas('error');
        $this->assertStringStartsWith('22:00', $badminton->fresh()->closes_at);

        $this->put('/admin/schedule/' . $badminton->id, ['opens_at' => '09:00', 'closes_at' => '21:00'])->assertSessionHas('status');
        $this->assertStringStartsWith('21:00', $badminton->fresh()->closes_at);
    }

    public function test_hours_must_close_after_they_open(): void
    {
        $this->seedAll();
        $squash = $this->facility('Squash', 'Club House');

        $this->put('/admin/schedule/' . $squash->id, ['opens_at' => '22:00', 'closes_at' => '08:00'])->assertSessionHasErrors('closes_at');
    }

    public function test_saving_prices_twice_makes_no_duplicates(): void
    {
        $this->seedAll();
        $tennis = $this->facility('Tennis', 'Sports Complex');
        $prices = ['members_can_book' => '1', 'prices' => ['alumni' => ['weekday' => '22', 'weekend' => '25'], 'public' => ['weekday' => '30', 'weekend' => '35.50']]];

        $this->put('/admin/pricing/' . $tennis->id, $prices)->assertSessionHasNoErrors();
        $this->put('/admin/pricing/' . $tennis->id, $prices)->assertSessionHasNoErrors();

        $this->assertSame(8, Price::where('facility_id', $tennis->id)->count());
        $this->assertSame('35.50', Price::where(['facility_id' => $tennis->id, 'role' => 'public', 'day_type' => 'weekend'])->value('amount'));
        $this->assertSame('0.00', Price::where(['facility_id' => $tennis->id, 'role' => 'student', 'day_type' => 'weekday'])->value('amount'));
    }

    public function test_empty_price_deletes_that_row(): void
    {
        $this->seedAll();
        $tennis = $this->facility('Tennis', 'Sports Complex');

        $this->put('/admin/pricing/' . $tennis->id, ['members_can_book' => '1', 'prices' => ['alumni' => ['weekday' => '20', 'weekend' => '20'], 'public' => ['weekday' => '', 'weekend' => '']]])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, Price::where(['facility_id' => $tennis->id, 'role' => 'public'])->count());
        $this->assertSame(2, Price::where(['facility_id' => $tennis->id, 'role' => 'alumni'])->count());
    }

    public function test_pricing_shows_students_and_staff_are_always_free(): void
    {
        $this->seedAll();
        $tennis = $this->facility('Tennis', 'Sports Complex');
        $football = $this->facility('Football Field', 'Skyfield Arena');

        $this->get('/admin/pricing?facility=' . $tennis->id)->assertOk()->assertSee('Students and staff · Free')->assertDontSee('name="members_can_book"', false);
        $football->update(['allow_alumni' => false, 'allow_public' => false]);
        $this->get('/admin/pricing?facility=' . $football->id)->assertOk()
            ->assertViewHas('facilities', fn ($facilities) => ! $facilities->contains('id', $football->id)
                && $facilities->every(fn ($facility) => $facility->allow_alumni || $facility->allow_public));
        $football->update(['allow_public' => true]);
        $this->get('/admin/pricing?facility=' . $football->id)->assertOk()
            ->assertViewHas('facility', fn ($facility) => $facility->is($football))
            ->assertSee('Always RM0.00 on weekdays and weekends.');
    }

    public function test_disabled_role_rates_cannot_be_changed_until_booking_access_is_enabled(): void
    {
        $this->seedAll();
        $tennis = $this->facility('Tennis', 'Sports Complex');
        $tennis->update(['allow_alumni' => false]);
        $original = Price::where(['facility_id' => $tennis->id, 'role' => 'alumni', 'day_type' => 'weekday'])->value('amount');

        $this->get('/admin/pricing?facility=' . $tennis->id)->assertOk()
            ->assertSee('fieldset class="border rounded-3 p-3 h-100" disabled', false)
            ->assertSee('Enable Alumni bookings in facility settings to edit these rates.');

        $this->put('/admin/pricing/' . $tennis->id, ['prices' => [
            'alumni' => ['weekday' => '99', 'weekend' => '99'],
            'public' => ['weekday' => '20', 'weekend' => '25'],
        ]])->assertSessionHasNoErrors();

        $this->assertSame($original, Price::where(['facility_id' => $tennis->id, 'role' => 'alumni', 'day_type' => 'weekday'])->value('amount'));
        $this->assertSame('20.00', Price::where(['facility_id' => $tennis->id, 'role' => 'public', 'day_type' => 'weekday'])->value('amount'));
    }

    public function test_student_and_staff_rates_remain_free_without_a_checkbox(): void
    {
        $this->seedAll();
        $tennis = $this->facility('Tennis', 'Sports Complex');

        $this->put('/admin/pricing/' . $tennis->id, ['prices' => ['alumni' => ['weekday' => '20', 'weekend' => '20']]])->assertSessionHasNoErrors();

        $this->assertSame(4, Price::where('facility_id', $tennis->id)->whereIn('role', ['student', 'staff'])->where('amount', 0)->count());
        $this->assertSame(2, Price::where(['facility_id' => $tennis->id, 'role' => 'alumni'])->count());
    }

    public function test_events_only_facility_stays_events_only_after_saving(): void
    {
        $this->seedAll();
        $football = $this->facility('Football Field', 'Skyfield Arena');

        $this->put('/admin/pricing/' . $football->id, ['prices' => ['alumni' => ['weekday' => '', 'weekend' => ''], 'public' => ['weekday' => '', 'weekend' => '']]])
            ->assertSessionHasNoErrors();

        $this->assertSame(4, Price::where('facility_id', $football->id)->count());
    }

    public function test_saving_prices_adds_free_student_and_staff_rows(): void
    {
        $this->seedAll();
        $football = $this->facility('Football Field', 'Skyfield Arena');

        $this->put('/admin/pricing/' . $football->id, [])->assertSessionHasNoErrors();

        $this->assertSame(4, Price::where('facility_id', $football->id)->whereIn('role', ['student', 'staff'])->where('amount', 0)->count());
        $this->assertSame(0, Price::where('facility_id', $football->id)->whereIn('role', ['alumni', 'public'])->count());
    }

    public function test_negative_or_huge_price_is_rejected(): void
    {
        $this->seedAll();
        $tennis = $this->facility('Tennis', 'Sports Complex');

        $this->put('/admin/pricing/' . $tennis->id, ['prices' => ['alumni' => ['weekday' => '-5', 'weekend' => '10000']]])
            ->assertSessionHasErrors(['prices.alumni.weekday', 'prices.alumni.weekend']);
    }

    public function test_closure_rejects_a_unit_from_another_facility(): void
    {
        $this->seedAll();
        $pool = $this->facility('Swimming Pool', 'Club House');
        $tennisCourt = $this->facility('Tennis', 'Sports Complex')->units()->first();

        $this->post('/admin/closures', [
            'facility_id' => $pool->id,
            'unit_id' => $tennisCourt->id,
            'reason' => 'Pool maintenance',
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('unit_id');

        $this->assertSame(0, Closure::count());
    }

    public function test_closure_rejects_bad_dates_and_missing_reason(): void
    {
        $this->seedAll();
        $pool = $this->facility('Swimming Pool', 'Club House');

        $this->post('/admin/closures', [
            'facility_id' => $pool->id,
            'reason' => '',
            'starts_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors(['reason', 'ends_at']);
    }

    public function test_closure_can_be_added_listed_and_removed(): void
    {
        $this->seedAll();
        $pool = $this->facility('Swimming Pool', 'Club House');

        $this->post('/admin/closures', [
            'facility_id' => $pool->id,
            'unit_id' => $pool->units()->first()->id,
            'reason' => 'Pool maintenance: water treatment',
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        $this->get('/admin/closures')->assertOk()->assertSee('Pool maintenance: water treatment');

        $this->delete('/admin/closures/' . Closure::first()->id)->assertSessionHas('status');
        $this->assertSame(0, Closure::count());
    }

    public function test_multi_unit_closure_rejects_an_overlapping_batch_without_creating_partial_rows(): void
    {
        $this->seedAll();
        $tennis = $this->facility('Tennis', 'Sports Complex');
        $units = $tennis->units()->orderBy('id')->pluck('id');
        $start = today()->addDay()->setTime(10, 0);
        $data = [
            'facility_id' => $tennis->id,
            'unit_scope' => 'selected',
            'unit_ids' => [$units[0], $units[1]],
            'reason' => 'Net repair',
            'starts_at' => $start->format('Y-m-d\TH:i'),
            'ends_at' => $start->copy()->addHour()->format('Y-m-d\TH:i'),
        ];

        $this->post('/admin/closures', $data)->assertSessionHasNoErrors();
        $this->assertSame([$units[0], $units[1]], Closure::orderBy('unit_id')->pluck('unit_id')->all());

        $this->post('/admin/closures', array_replace($data, [
            'unit_ids' => [$units[1], $units[2]],
            'reason' => 'Court resurfacing',
        ]))->assertSessionHasErrors('starts_at');
        $this->assertSame(2, Closure::count());

        $this->post('/admin/closures', array_replace($data, [
            'starts_at' => $start->copy()->subDays(2)->format('Y-m-d\TH:i'),
            'ends_at' => $start->copy()->subDays(2)->addHour()->format('Y-m-d\TH:i'),
        ]))->assertSessionHasErrors(['starts_at', 'ends_at']);
        $this->post('/admin/closures', array_replace($data, [
            'ends_at' => $start->copy()->addMinutes(59)->format('Y-m-d\TH:i'),
        ]))->assertSessionHasErrors('ends_at');
    }

    public function test_past_closure_can_be_edited_without_changing_its_facility_or_unit(): void
    {
        $this->seedAll();
        $pool = $this->facility('Swimming Pool', 'Club House');
        $unit = $pool->units()->firstOrFail();
        $start = today()->subDay()->setTime(10, 0);
        $closure = Closure::create([
            'facility_id' => $pool->id,
            'unit_id' => $unit->id,
            'reason' => 'Past maintenance',
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHour(),
        ]);

        $this->get('/admin/closures')->assertOk()->assertDontSee('Past maintenance');
        $this->get('/admin/closures?view=past&edit=' . $closure->id)->assertOk()->assertSee('Edit closure')->assertSee('Past maintenance');

        $this->put('/admin/closures/' . $closure->id, [
            'facility_id' => $this->facility('Tennis', 'Sports Complex')->id,
            'unit_id' => null,
            'reason' => 'Corrected maintenance note',
            'starts_at' => $start->format('Y-m-d\TH:i'),
            'ends_at' => $start->copy()->addHours(2)->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('facility.admin.closures', ['view' => 'past']))->assertSessionHasNoErrors();

        $closure->refresh();
        $this->assertSame($pool->id, $closure->facility_id);
        $this->assertSame($unit->id, $closure->unit_id);
        $this->assertSame('Corrected maintenance note', $closure->reason);
        $this->assertTrue($closure->ends_at->eq($start->copy()->addHours(2)));
    }

    private function closureBooking(Facility $facility, string $unit, int $hour, string $status = 'confirmed'): Booking
    {
        $startsAt = today()->addDays(2)->setTime($hour, 0);

        return Booking::create([
            'member_id' => User::where('email', 'demo@student.tarc.edu.my')->value('id'),
            'unit_id' => $facility->units()->where('name', $unit)->value('id'),
            'booking_as' => 'alumni',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'status' => $status,
            'qr_token' => Str::random(32),
        ]);
    }

    public function test_closure_refunds_paid_bookings_cancels_free_ones_and_notifies(): void
    {
        $this->seedAll();
        config(['services.stripe.secret' => null]);
        $tennis = $this->facility('Tennis', 'Sports Complex');
        $paid = $this->closureBooking($tennis, 'Court 1', 10);
        $payment = Payment::create(['booking_id' => $paid->id, 'type' => 'booking', 'status' => 'paid', 'subtotal' => 20, 'discount' => 0, 'sst' => 1.20, 'fee' => 2, 'amount' => 23.20, 'method' => 'card', 'reference' => 'pi_test_1', 'paid_at' => now()]);
        $free = $this->closureBooking($tennis, 'Court 2', 11);
        $outside = $this->closureBooking($tennis, 'Court 3', 15);
        $alreadyCancelled = $this->closureBooking($tennis, 'Court 3', 10, 'cancelled');
        $otherFacility = $this->closureBooking($this->facility('Pickleball', 'Sports Complex'), 'Court 1', 10);

        $this->post('/admin/closures', [
            'facility_id' => $tennis->id,
            'reason' => 'Court resurfacing',
            'starts_at' => today()->addDays(2)->setTime(9, 0)->format('Y-m-d\TH:i'),
            'ends_at' => today()->addDays(2)->setTime(12, 0)->format('Y-m-d\TH:i'),
        ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Closure added. 2 bookings cancelled, 1 refund started.');

        $this->assertSame('cancelled', $paid->fresh()->status);
        $this->assertSame('cancelled', $free->fresh()->status);
        $this->assertSame('confirmed', $outside->fresh()->status);
        $this->assertSame('cancelled', $alreadyCancelled->fresh()->status);
        $this->assertSame('confirmed', $otherFacility->fresh()->status);

        $refund = Refund::sole();
        $this->assertSame($payment->id, $refund->payment_id);
        $this->assertSame('pending', $refund->status);
        $this->assertSame('23.20', $refund->amount);
        $this->assertSame('Automatic: Facility closed: Court resurfacing', $refund->reason);

        $notices = Notification::where('user_id', $paid->member_id)->where('type', 'booking_reminder')->get();
        $this->assertCount(2, $notices);
        $this->assertStringContainsString('Tennis Court 2', $notices[1]->message);
        $this->assertStringEndsWith('is cancelled. Facility closed: Court resurfacing', $notices[1]->message);
    }

    public function test_unit_closure_only_touches_that_unit_and_future_bookings(): void
    {
        $this->seedAll();
        $tennis = $this->facility('Tennis', 'Sports Complex');
        $court1 = $this->closureBooking($tennis, 'Court 1', 10);
        $court2 = $this->closureBooking($tennis, 'Court 2', 10);
        $started = $this->closureBooking($tennis, 'Court 1', 11);
        $started->update(['starts_at' => now()->subMinutes(10), 'ends_at' => now()->addMinutes(50)]);

        $this->post('/admin/closures', [
            'facility_id' => $tennis->id,
            'unit_id' => $court1->unit_id,
            'reason' => 'Net repair',
            'starts_at' => today()->format('Y-m-d\TH:i'),
            'ends_at' => today()->addDays(3)->format('Y-m-d\TH:i'),
        ])->assertSessionHas('status', 'Closure added. 1 booking cancelled, 0 refunds started.');

        $this->assertSame('cancelled', $court1->fresh()->status);
        $this->assertSame('confirmed', $court2->fresh()->status);
        $this->assertSame('confirmed', $started->fresh()->status);
        $this->assertSame(0, Refund::count());
        $this->assertSame(1, Notification::where('type', 'booking_reminder')->count());
    }

    private function futureBooking(Unit $unit, int $hour, string $status = 'confirmed'): Booking
    {
        $startsAt = today()->addDays(2)->setTime($hour, 0);

        return Booking::create([
            'member_id' => User::where('email', 'demo@student.tarc.edu.my')->value('id'),
            'unit_id' => $unit->id,
            'booking_as' => 'student',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'status' => $status,
            'qr_token' => Str::random(32),
        ]);
    }

    private function unitForm(Unit $unit, int $maxPax, bool $active = true): array
    {
        return ['name' => $unit->name, 'floor' => $unit->floor, 'min_pax' => 1, 'max_pax' => $maxPax] + ($active ? ['is_active' => '1'] : []);
    }

    public function test_unit_with_upcoming_bookings_cannot_be_deactivated_or_shrunk_below_its_players(): void
    {
        $this->seedAll();
        $court = $this->facility('Tennis', 'Sports Complex')->units()->where('name', 'Court 1')->firstOrFail();
        $booking = $this->futureBooking($court, 10);
        Member::where('user_id', '!=', $booking->member_id)->take(2)->get()
            ->each(fn ($member) => $booking->bookingParticipants()->create(['member_id' => $member->user_id]));

        $this->put('/admin/units/' . $court->id, $this->unitForm($court, 4, false))->assertSessionHas('error');
        $this->patch(route('facility.admin.units.status', $court), ['is_active' => '0'])->assertSessionHas('error');
        $this->assertTrue($court->fresh()->is_active);

        $this->put('/admin/units/' . $court->id, $this->unitForm($court, 2))->assertSessionHas('error');
        $this->assertSame(4, $court->fresh()->max_pax);

        $this->put('/admin/units/' . $court->id, $this->unitForm($court, 3))->assertSessionHasNoErrors()->assertSessionMissing('error');
        $this->assertSame(3, $court->fresh()->max_pax);

        $booking->update(['status' => 'cancelled']);
        $this->put('/admin/units/' . $court->id, $this->unitForm($court, 3, false))->assertSessionMissing('error');
        $this->assertFalse($court->fresh()->is_active);
    }

    public function test_shared_unit_max_players_cannot_drop_below_a_full_session(): void
    {
        $this->seedAll();
        $gym = $this->facility('Gymnasium', 'Sports Complex')->units()->firstOrFail();

        foreach ([10, 10, 10, 11] as $hour) {
            $this->futureBooking($gym, $hour);
        }

        $this->put('/admin/units/' . $gym->id, $this->unitForm($gym, 2))->assertSessionHas('error');
        $this->assertSame(20, $gym->fresh()->max_pax);

        $this->put('/admin/units/' . $gym->id, $this->unitForm($gym, 3))->assertSessionMissing('error');
        $this->assertSame(3, $gym->fresh()->max_pax);
    }

    public function test_admin_errors_use_the_field_labels(): void
    {
        $this->seedAll();

        $this->post('/admin/facilities', ['name' => 'Table Tennis', 'opens_at' => '09:00', 'closes_at' => '21:00'])
            ->assertSessionHasErrors(['building' => 'Pick a venue.', 'category_id' => 'Pick a category.', 'booking_mode' => 'Pick a booking mode.'], null, 'newFacility');

        $this->post('/admin/closures', ['reason' => 'Maintenance'])
            ->assertSessionHasErrors(['facility_id' => 'Pick a facility.', 'starts_at' => 'The Start field is required.', 'ends_at' => 'The End field is required.']);

        $pool = $this->facility('Swimming Pool', 'Club House');
        $this->put('/admin/units/' . $pool->units()->first()->id, ['name' => 'Pool 1', 'floor' => 'G', 'min_pax' => 5, 'max_pax' => 2])
            ->assertSessionHasErrors(['max_pax' => 'The maximum people field must be greater than or equal to 5.'], null, 'unit');

        $this->from('/admin/closures')->followingRedirects()->post('/admin/closures', ['reason' => 'Maintenance'])
            ->assertOk()
            ->assertSee('aria-describedby="closure-facility-error"', false)
            ->assertSee('data-focus-error', false);
    }
}
