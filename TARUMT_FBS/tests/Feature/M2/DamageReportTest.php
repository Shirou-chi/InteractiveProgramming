<?php

namespace Tests\Feature\M2;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\Closure;
use App\Models\DamageReport;
use App\Models\Facility;
use App\Models\Member;
use App\Models\Unit;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingRules;
use Database\Seeders\DemoSeeder;
use Database\Seeders\FacilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DamageReportTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private Facility $badminton;

    private Unit $court;

    private User $student;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->seed(FacilitySeeder::class);
        Storage::fake('local');

        $this->badminton = Facility::where('name', 'Badminton')->firstOrFail();
        $this->court = $this->badminton->units()->where('name', 'Court 4')->firstOrFail();
        $this->student = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();
        $this->admin = User::where('email', 'admin@tarc.edu.my')->firstOrFail();
    }

    private function report(array $fields = [])
    {
        return $this->actingAs($this->student)->post('/facilities/report-damage', $fields + [
            'facility_id' => $this->badminton->id,
            'unit_id' => $this->court->id,
            'description' => 'Net is torn near the left post.',
        ]);
    }

    private function otherMember(): Member
    {
        $user = User::create(['name' => 'Other Student', 'email' => 'other@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);

        return Member::create(['user_id' => $user->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $user->email]);
    }

    private function courtReasons(): array
    {
        $slots = AvailabilityService::slotsFor($this->badminton->fresh(), today()->addDay()->toDateString());

        return collect($slots)->where('unitID', $this->court->id)->pluck('reason')->unique()->values()->all();
    }

    public function test_report_with_a_real_photo_is_stored_privately(): void
    {
        $this->actingAs($this->student)->get('/facilities/report-damage')
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('type="file" name="photo"', false)
            ->assertDontSee('data-photo-input', false);

        $this->report(['photo' => UploadedFile::fake()->createWithContent('net.png', base64_decode(self::PNG))])
            ->assertRedirect('/facilities/report-damage')
            ->assertSessionHasNoErrors();

        $report = DamageReport::firstOrFail();

        $this->assertSame(DamageReport::OPEN, $report->status);
        $this->assertEquals($this->student->id, $report->reported_by);
        $this->assertStringStartsWith('damage-photos/', $report->photo);
        $this->assertStringNotContainsString('net', $report->photo);
        Storage::disk('local')->assertExists($report->photo);
        $this->assertFileDoesNotExist(public_path($report->photo));

        $this->get('/facilities/report-damage')->assertOk()->assertSee($report->code())->assertSee('Net is torn')->assertDontSee('<select', false);
    }

    public function test_php_file_renamed_to_jpg_is_rejected(): void
    {
        $this->report(['photo' => UploadedFile::fake()->createWithContent('shell.jpg', '<?php system($_GET["c"]); ?>')])
            ->assertSessionHasErrors('photo');

        $this->assertSame(0, DamageReport::count());
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    public function test_unit_from_another_facility_is_rejected(): void
    {
        $squashCourt = Facility::where('name', 'Squash')->firstOrFail()->units()->firstOrFail();

        $this->report(['unit_id' => $squashCourt->id])->assertSessionHasErrors('unit_id');
        $this->report(['description' => str_repeat('a', 256)])->assertSessionHasErrors('description');
        $this->report(['description' => ''])->assertSessionHasErrors('description');

        $this->assertSame(0, DamageReport::count());
    }

    public function test_confirmed_report_closes_the_unit_until_resolved(): void
    {
        $this->assertNotContains('Under repair', $this->courtReasons());

        $this->report()->assertSessionHasNoErrors();
        $report = DamageReport::firstOrFail();
        $this->assertSame([null], $this->courtReasons());

        $this->actingAs($this->admin)->put('/admin/damage-reports/' . $report->id . '/assign', ['assigned_to' => $this->student->id])->assertSessionHasErrors('assigned_to');
        $this->assertSame(DamageReport::OPEN, $report->fresh()->status);

        $adminId = $this->admin->id;
        $this->put('/admin/damage-reports/' . $report->id . '/assign', ['assigned_to' => $adminId])->assertSessionHas('error');
        $this->assertSame(DamageReport::OPEN, $report->fresh()->status);
        Booking::where('unit_id', $this->court->id)->update(['status' => 'cancelled']);
        $this->put('/admin/damage-reports/' . $report->id . '/assign', ['assigned_to' => $adminId])->assertSessionHasNoErrors();
        $this->assertSame(DamageReport::ASSIGNED, $report->fresh()->status);
        $this->assertEquals($adminId, $report->fresh()->assigned_to);
        $this->assertSame(['Under repair'], $this->courtReasons());
        $closure = $report->fresh()->closure;
        $this->assertSame($this->court->id, $closure->unit_id);
        $this->assertFalse(BookingRules::hasRoom($this->court, today()->addDay()->setTime(10, 0), today()->addDay()->setTime(11, 0)));
        $this->get('/admin/closures')->assertOk()->assertSee('View report')->assertSee('Until resolved');
        $this->delete('/admin/closures/' . $closure->id)->assertSessionHas('error');
        $this->assertNotNull($closure->fresh());

        $this->put('/admin/damage-reports/' . $report->id . '/resolve')->assertRedirect();
        $this->assertSame(DamageReport::RESOLVED, $report->fresh()->status);
        $this->assertNotContains('Under repair', $this->courtReasons());
        $this->assertContains(null, $this->courtReasons());
        $this->assertTrue(BookingRules::hasRoom($this->court, today()->addDay()->setTime(10, 0), today()->addDay()->setTime(11, 0)));
        $this->assertTrue($closure->fresh()->ends_at->lte(now()));

        $this->put('/admin/damage-reports/' . $report->id . '/assign', ['assigned_to' => $adminId])->assertSessionHas('error');
        $this->assertSame(DamageReport::RESOLVED, $report->fresh()->status);
        $this->assertNotContains('Under repair', $this->courtReasons());
    }

    public function test_status_filter_ignores_values_outside_the_whitelist(): void
    {
        DamageReport::create(['unit_id' => $this->court->id, 'reported_by' => $this->student->id, 'description' => 'Light is flickering', 'status' => DamageReport::OPEN]);
        DamageReport::create(['unit_id' => $this->court->id, 'reported_by' => $this->student->id, 'description' => 'Paddle rack loose', 'status' => DamageReport::RESOLVED]);

        $this->actingAs($this->admin)->get('/admin/damage-reports?status=' . urlencode("open' OR '1'='1"))
            ->assertOk()
            ->assertSee('Light is flickering')
            ->assertSee('Paddle rack loose');

        $this->get('/admin/damage-reports?status=resolved')
            ->assertOk()
            ->assertSee('Paddle rack loose')
            ->assertDontSee('Light is flickering')
            ->assertDontSee('<select', false);
    }

    public function test_damage_photo_is_only_reachable_through_the_admin_route(): void
    {
        $other = $this->otherMember();
        $path = UploadedFile::fake()->createWithContent('net.png', base64_decode(self::PNG))->store('damage-photos', 'local');
        $report = DamageReport::create(['unit_id' => $this->court->id, 'reported_by' => $other->user_id, 'description' => 'Secret photo report', 'status' => DamageReport::OPEN, 'photo' => $path]);

        $response = $this->actingAs($this->admin)->get('/admin/damage-reports/' . $report->id . '/photo');
        $response->assertOk();
        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));

        $this->actingAs($this->student)->get('/facilities/report-damage')->assertOk()->assertDontSee('Secret photo report')->assertDontSee($path);

        Admin::where('user_id', $this->admin->id)->update(['revoked_at' => now()]);

        $this->actingAs($this->admin)->get('/admin/damage-reports/' . $report->id . '/photo')->assertForbidden();
        $this->get('/admin/damage-reports')->assertForbidden();
        $this->put('/admin/damage-reports/' . $report->id . '/resolve')->assertForbidden();
        $this->assertSame(DamageReport::OPEN, $report->fresh()->status);
    }

    public function test_photo_route_returns_404_for_missing_or_foreign_paths(): void
    {
        $none = DamageReport::create(['unit_id' => $this->court->id, 'reported_by' => $this->student->id, 'description' => 'No photo', 'status' => DamageReport::OPEN]);
        $foreign = DamageReport::create(['unit_id' => $this->court->id, 'reported_by' => $this->student->id, 'description' => 'Bad path', 'status' => DamageReport::OPEN, 'photo' => 'facility-photos/x.png']);
        Storage::disk('local')->put('facility-photos/x.png', 'x');

        $this->actingAs($this->admin)->get('/admin/damage-reports/' . $none->id . '/photo')->assertNotFound();
        $this->get('/admin/damage-reports/' . $foreign->id . '/photo')->assertNotFound();
    }

    public function test_report_form_starts_with_no_facility_or_unit_and_requires_both(): void
    {
        $this->actingAs($this->student)->get('/facilities/report-damage')
            ->assertOk()
            ->assertSee('<input type="hidden" name="facility_id" value="">', false)
            ->assertSee('<input type="hidden" name="unit_id" value="">', false)
            ->assertSee('Pick a facility')
            ->assertSee('data-filter="' . $this->badminton->id . '"', false);

        $this->from('/facilities/report-damage')->followingRedirects()
            ->post('/facilities/report-damage', ['facility_id' => '', 'unit_id' => '', 'description' => ''])
            ->assertOk()
            ->assertSee('Pick a facility.')
            ->assertSee('Pick a unit.')
            ->assertSee('Describe the damage.')
            ->assertSee('aria-describedby="facility-error"', false);

        $this->report(['description' => str_repeat('a', 256)])
            ->assertSessionHasErrors(['description' => 'The description of the damage field must not be greater than 255 characters.']);

        $this->assertSame(0, DamageReport::count());
    }

    public function test_report_link_from_a_facility_preselects_it(): void
    {
        $this->actingAs($this->student)->get('/facilities/' . $this->badminton->id)
            ->assertSee('href="' . route('facility.report-damage', ['facility' => $this->badminton->id]) . '"', false);

        $this->get('/facilities/report-damage?facility=' . $this->badminton->id)
            ->assertOk()
            ->assertSee('<input type="hidden" name="facility_id" value="' . $this->badminton->id . '">', false);

        $this->get('/facilities/report-damage?facility=999999')
            ->assertOk()
            ->assertSee('<input type="hidden" name="facility_id" value="">', false);
    }

    public function test_confirm_damage_needs_an_admin_and_dismiss_is_available(): void
    {
        $report = DamageReport::create(['unit_id' => $this->court->id, 'reported_by' => $this->student->id, 'description' => 'Light is flickering', 'status' => DamageReport::OPEN]);

        $this->actingAs($this->admin)->get('/admin/damage-reports')
            ->assertOk()
            ->assertSee('<input type="hidden" name="assigned_to" value="">', false)
            ->assertSeeInOrder(['Confirm damage and close unit', 'Dismiss report'], false);

        $this->put('/admin/damage-reports/' . $report->id . '/assign', ['assigned_to' => ''])
            ->assertSessionHasErrors(['assigned_to' => 'Pick an admin to assign.']);
        $this->assertSame(DamageReport::OPEN, $report->fresh()->status);
    }

    public function test_booking_mode_lists_only_my_bookings_and_locks_facility_and_unit(): void
    {
        $squashCourt = Facility::where('name', 'Squash')->firstOrFail()->units()->firstOrFail();
        $mine = $this->bookingFor($this->student->id, $squashCourt, today()->addDays(2)->setTime(10, 0));
        $theirs = $this->bookingFor($this->otherMember()->user_id, $squashCourt, today()->addDays(3)->setTime(15, 0));
        $cancelled = $this->bookingFor($this->student->id, $squashCourt, today()->addDays(4)->setTime(16, 0), 'cancelled');

        $this->actingAs($this->student)->get('/facilities/report-damage?booking=' . $mine->id)
            ->assertOk()
            ->assertSee('Report for my booking')
            ->assertSee('Spotted damage')
            ->assertSee('<input type="hidden" name="mode" value="booking">', false)
            ->assertSee('<input type="hidden" name="mode" value="spotted">', false)
            ->assertSee('<input type="hidden" name="booking_id" value="' . $mine->id . '">', false)
            ->assertSee('Squash · ' . $squashCourt->name . ' · ' . $mine->starts_at->format('D j M H:i'))
            ->assertSee('value="' . $squashCourt->name . '" readonly', false)
            ->assertDontSee('Squash · ' . $squashCourt->name . ' · ' . $theirs->starts_at->format('D j M H:i'))
            ->assertDontSee('Squash · ' . $squashCourt->name . ' · ' . $cancelled->starts_at->format('D j M H:i'))
            ->assertDontSee('<select', false);
    }

    public function test_ticket_report_link_opens_the_form_on_that_booking(): void
    {
        $squashCourt = Facility::where('name', 'Squash')->firstOrFail()->units()->firstOrFail();
        $mine = $this->bookingFor($this->student->id, $squashCourt, today()->addDays(2)->setTime(10, 0));
        $link = route('facility.report-damage', ['booking' => $mine->id]);

        $this->actingAs($this->student)->get('/bookings/' . $mine->id . '/ticket')
            ->assertOk()
            ->assertSee('href="' . $link . '"', false);

        $this->get($link)
            ->assertSee('<input type="hidden" name="booking_id" value="' . $mine->id . '">', false)
            ->assertSee('id="mode-booking-tab" class="btn btn-sm chip active"', false);
    }

    public function test_booking_mode_takes_the_unit_from_my_booking(): void
    {
        $squashCourt = Facility::where('name', 'Squash')->firstOrFail()->units()->firstOrFail();
        $mine = $this->bookingFor($this->student->id, $squashCourt, now()->subHour());
        $mine->update(['status' => 'checked_in']);

        $this->actingAs($this->student)->post('/facilities/report-damage', [
            'mode' => 'booking',
            'booking_id' => $mine->id,
            'facility_id' => $this->badminton->id,
            'unit_id' => $this->court->id,
            'description' => 'Wall panel is cracked.',
        ])->assertRedirect('/facilities/report-damage')->assertSessionHasNoErrors();

        $report = DamageReport::firstOrFail();
        $this->assertSame($squashCourt->id, $report->unit_id);
        $this->assertEquals($this->student->id, $report->reported_by);
    }

    public function test_booking_mode_rejects_bookings_that_are_not_mine(): void
    {
        $squashCourt = Facility::where('name', 'Squash')->firstOrFail()->units()->firstOrFail();
        $theirs = $this->bookingFor($this->otherMember()->user_id, $squashCourt, today()->addDay()->setTime(10, 0));
        $cancelled = $this->bookingFor($this->student->id, $squashCourt, today()->addDay()->setTime(11, 0), 'cancelled');
        $old = $this->bookingFor($this->student->id, $squashCourt, today()->subDays(10)->setTime(11, 0));
        $fields = ['mode' => 'booking', 'description' => 'Wall panel is cracked.'];

        $this->actingAs($this->student)->post('/facilities/report-damage', $fields + ['booking_id' => $theirs->id])->assertForbidden();
        $this->post('/facilities/report-damage', $fields + ['booking_id' => $cancelled->id])->assertSessionHasErrors('booking_id');
        $this->post('/facilities/report-damage', $fields + ['booking_id' => $old->id])->assertSessionHasErrors('booking_id');
        $this->post('/facilities/report-damage', $fields + ['booking_id' => 999999])->assertSessionHasErrors('booking_id');
        $this->post('/facilities/report-damage', $fields)->assertSessionHasErrors(['booking_id' => 'Pick one of your bookings.']);

        $this->assertSame(0, DamageReport::count());
    }

    public function test_mode_must_be_booking_or_spotted(): void
    {
        $this->report(['mode' => 'admin'])->assertSessionHasErrors('mode');
        $this->actingAs($this->student)->post('/facilities/report-damage', [
            'facility_id' => $this->badminton->id,
            'unit_id' => $this->court->id,
            'description' => 'Net is torn.',
        ])->assertSessionHasErrors(['mode' => 'Pick how you want to report.']);

        $this->assertSame(0, DamageReport::count());
    }

    public function test_booking_mode_errors_show_in_the_booking_form_only(): void
    {
        $squashCourt = Facility::where('name', 'Squash')->firstOrFail()->units()->firstOrFail();
        $mine = $this->bookingFor($this->student->id, $squashCourt, today()->addDay()->setTime(10, 0));

        $this->actingAs($this->student)->from('/facilities/report-damage')->followingRedirects()
            ->post('/facilities/report-damage', ['mode' => 'booking', 'booking_id' => $mine->id, 'description' => ''])
            ->assertOk()
            ->assertSee('Describe the damage.')
            ->assertSee('aria-describedby="booking-description-error"', false)
            ->assertDontSee('aria-describedby="description-error"', false)
            ->assertSee('id="mode-booking" class="tab-pane active"', false)
            ->assertSee('value="' . $squashCourt->name . '" readonly', false);
    }
}
