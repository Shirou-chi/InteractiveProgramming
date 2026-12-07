<?php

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
        $this->get('/admin/facilities?facility=' . $pool->id . '&unit=' . $pool->units()->first()->id)->assertOk()->assertSee('Edit Pool 1');
        $this->get('/admin/schedule?facility=' . $pool->id)->assertOk()->assertSee('07:00-08:00')->assertSee('40 spots');
        $this->get('/admin/pricing?facility=' . $pool->id)->assertOk()->assertSee('value="8.00"', false);
        $this->get('/admin/closures')->assertOk()->assertSee('No upcoming closures')->assertSee('Swimming Pool · Club House · Pool 1')->assertDontSee('<select', false);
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

        $this->assertEqualsCanonicalizing(Facility::VENUES, Facility::distinct()->pluck('building')->all());
    }

    public function test_facility_form_shows_the_venue_options(): void
    {
        $this->seedAll();
        $tennis = $this->facility('Tennis', 'Sports Complex');

        $this->get('/admin/facilities?facility=' . $tennis->id)->assertOk()
            ->assertSee('data-value="Skyfield Arena"', false)
            ->assertSee('data-value="Outdoor Facilities"', false)
            ->assertSee('<input type="hidden" name="building" value="Sports Complex">', false)
            ->assertDontSee('<select', false);
    }

    public function test_facility_with_bookings_cannot_be_deleted(): void
    {
        $this->seedAll();
        $badminton = Facility::where('name', 'Badminton')->firstOrFail();

        $this->delete('/admin/facilities/' . $badminton->id)->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseHas('facilities', ['id' => $badminton->id]);
    }

    public function test_facility_without_bookings_is_deleted_with_its_units_and_prices(): void
    {
        $this->seedAll();
        $squash = $this->facility('Squash', 'Club House');

        $this->delete('/admin/facilities/' . $squash->id)->assertRedirect()->assertSessionHas('status');

        $this->assertDatabaseMissing('facilities', ['id' => $squash->id]);
        $this->assertSame(0, Unit::where('facility_id', $squash->id)->count());
        $this->assertSame(0, Price::where('facility_id', $squash->id)->count());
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

    public function test_unit_can_be_updated_and_unit_with_bookings_cannot_be_deleted(): void
    {
        $this->seedAll();
        $court = Unit::where('name', 'Court 1')->whereHas('facility', fn ($query) => $query->where('name', 'Badminton'))->firstOrFail();
        $court->bookings()->update(['status' => 'cancelled']);

        $this->put('/admin/units/' . $court->id, ['name' => 'Court 1', 'floor' => '1F', 'min_pax' => 2, 'max_pax' => 6])->assertSessionHasNoErrors();
        $court->refresh();
        $this->assertSame(6, $court->max_pax);
        $this->assertFalse($court->is_active);

        $this->delete('/admin/units/' . $court->id)->assertSessionHas('error');
        $this->assertDatabaseHas('units', ['id' => $court->id]);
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

    public function test_members_checkbox_shows_whether_students_and_staff_can_book(): void
    {
        $this->seedAll();
        $tennis = $this->facility('Tennis', 'Sports Complex');
        $football = $this->facility('Football Field', 'Skyfield Arena');

        $this->get('/admin/pricing?facility=' . $tennis->id)->assertOk()->assertSee('name="members_can_book" value="1" checked', false);
        $this->get('/admin/pricing?facility=' . $football->id)->assertOk()->assertDontSee('name="members_can_book" value="1" checked', false);
    }

    public function test_unchecking_members_deletes_student_and_staff_rows(): void
    {
        $this->seedAll();
        $tennis = $this->facility('Tennis', 'Sports Complex');

        $this->put('/admin/pricing/' . $tennis->id, ['prices' => ['alumni' => ['weekday' => '20', 'weekend' => '20']]])->assertSessionHasNoErrors();

        $this->assertSame(0, Price::where('facility_id', $tennis->id)->whereIn('role', ['student', 'staff'])->count());
        $this->assertSame(2, Price::where(['facility_id' => $tennis->id, 'role' => 'alumni'])->count());
    }

    public function test_events_only_facility_stays_events_only_after_saving(): void
    {
        $this->seedAll();
        $football = $this->facility('Football Field', 'Skyfield Arena');

        $this->put('/admin/pricing/' . $football->id, ['prices' => ['alumni' => ['weekday' => '', 'weekend' => ''], 'public' => ['weekday' => '', 'weekend' => '']]])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, Price::where('facility_id', $football->id)->count());
    }

    public function test_checking_members_adds_free_student_and_staff_rows(): void
    {
        $this->seedAll();
        $football = $this->facility('Football Field', 'Skyfield Arena');

        $this->put('/admin/pricing/' . $football->id, ['members_can_book' => '1'])->assertSessionHasNoErrors();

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
            'starts_at' => now()->subHour()->format('Y-m-d\TH:i'),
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
            ->assertSessionHasErrors(['facility_id' => 'Pick a facility.', 'starts_at' => 'The From field is required.', 'ends_at' => 'The To field is required.']);

        $pool = $this->facility('Swimming Pool', 'Club House');
        $this->put('/admin/units/' . $pool->units()->first()->id, ['name' => 'Pool 1', 'floor' => 'G', 'min_pax' => 5, 'max_pax' => 2])
            ->assertSessionHasErrors(['max_pax' => 'The max players field must be greater than or equal to 5.'], null, 'unit');

        $this->from('/admin/closures')->followingRedirects()->post('/admin/closures', ['reason' => 'Maintenance'])
            ->assertOk()
            ->assertSee('aria-describedby="closure-facility-error"', false)
            ->assertSee('data-focus-error', false);
    }
}
