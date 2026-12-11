<?php

/** Author: TAR UMT FBS team (M1-M4) */

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PickerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-07 10:00:00');
        $this->seed(DemoSeeder::class);
    }

    private function asMember()
    {
        return $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());
    }

    private function asAdmin()
    {
        return $this->actingAs(User::where('email', 'admin@tarc.edu.my')->first());
    }

    private function between(string $html, string $start, string $end): string
    {
        $from = strpos($html, $start);
        $to = strpos($html, $end, $from);

        return substr($html, $from, $to - $from);
    }

    private function values(string $html): array
    {
        preg_match_all('/data-value="([^"]+)"/', $html, $matches);

        return $matches[1];
    }

    public function test_no_view_uses_a_native_date_or_time_input(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            $this->assertDoesNotMatchRegularExpression('/type="(date|time)"/', $file->getContents(), $file->getRelativePathname());
        }
    }

    public function test_date_picker_keeps_the_real_input_name_and_limits(): void
    {
        $html = (string) $this->blade('<x-date-picker name="day" id="pick-day" label="Day" value="2026-12-09" min="2026-12-07" max="2026-12-14" required />');

        $this->assertStringContainsString('<input type="text" id="pick-day" name="day" value="2026-12-09"', $html);
        $this->assertStringContainsString('data-min="2026-12-07"', $html);
        $this->assertStringContainsString('data-max="2026-12-14"', $html);
        $this->assertStringContainsString('<span class="form-dropdown-text">Wed 9 Dec 2026</span>', $html);
        $this->assertStringContainsString('for="pick-day-toggle"', $html);
        $this->assertStringContainsString('aria-expanded="false"', $html);
        $this->assertStringContainsString('role="dialog"', $html);
        $this->assertStringContainsString('required', $html);
    }

    public function test_date_picker_shows_a_placeholder_and_an_error(): void
    {
        $html = (string) $this->blade('<x-date-picker name="day" label="Day" error="Pick the day." />');

        $this->assertStringContainsString('Pick a date</span>', $html);
        $this->assertStringContainsString('name="day" value=""', $html);
        $this->assertStringContainsString('is-invalid', $html);
        $this->assertStringContainsString('<div id="day-error" class="invalid-feedback">Pick the day.</div>', $html);
    }

    public function test_venue_time_picker_lists_whole_hours_inside_opening_hours(): void
    {
        $start = (string) $this->blade('<x-time-picker name="from" label="From" opens="10:00" closes="14:00" value="11:00" />');
        $end = (string) $this->blade('<x-time-picker name="to" label="To" opens="10:00" closes="14:00" value="13:00" end />');

        $this->assertSame(['10:00', '11:00', '12:00', '13:00'], $this->values($start));
        $this->assertSame(['11:00', '12:00', '13:00', '14:00'], $this->values($end));
        $this->assertStringContainsString('data-value="11:00" aria-current="true"', $start);
        $this->assertStringContainsString('<span class="form-dropdown-text">11:00 AM</span>', $start);
        $this->assertStringContainsString('<input type="text" id="from" name="from" value="11:00"', $start);
        $this->assertStringContainsString('data-opens="10:00" data-closes="14:00"', $start);
    }

    public function test_admin_time_picker_allows_any_time_in_five_minute_steps(): void
    {
        $html = (string) $this->blade('<x-time-picker name="opens_at" label="Opens" mode="admin" value="08:30" />');

        $this->assertStringContainsString('data-mode="admin"', $html);
        $this->assertStringContainsString('<span class="form-dropdown-text">08:30</span>', $html);
        $this->assertStringContainsString('active" data-hour="08"', $html);
        $this->assertStringContainsString('active" data-minute="30"', $html);
        $this->assertStringContainsString('data-hour="23"', $html);
        $this->assertStringContainsString('data-minute="55"', $html);
        $this->assertStringNotContainsString('data-minute="03"', $html);
    }

    public function test_facility_detail_limits_the_date_to_the_next_week(): void
    {
        $facility = Facility::firstOrFail();

        $html = $this->asMember()->get(route('facility.detail', $facility))->assertOk()->getContent();

        $this->assertStringContainsString('<input type="text" id="date" name="date" value="2026-12-07"', $html);
        $this->assertStringContainsString('data-min="2026-12-07"', $html);
        $this->assertStringContainsString('data-max="2026-12-14"', $html);
    }

    public function test_event_request_limits_the_date_and_lists_the_venue_hours(): void
    {
        $unit = Unit::where('name', 'Court 1')->firstOrFail();
        $unit->facility->update(['opens_at' => '10:00:00', 'closes_at' => '18:00:00']);

        $html = $this->asMember()->get('/events/new')->assertOk()->getContent();

        $this->assertStringContainsString('data-min="2026-12-08"', $html);
        $this->assertStringContainsString('id="event-date" name="date"', $html);

        $from = $this->between($html, 'id="time-from-toggle"', 'id="time-from" name="from"');
        $to = $this->between($html, 'id="time-to-toggle"', 'id="time-to" name="to"');

        $this->assertSame(['10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00'], $this->values($from));
        $this->assertSame(['11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00'], $this->values($to));
        $this->assertStringContainsString('data-opens="10:00" data-closes="18:00"', $html);
        $this->assertStringContainsString('<input type="text" id="time-from" name="from" value="10:00"', $html);
        $this->assertStringContainsString('<input type="text" id="time-to" name="to" value="12:00"', $html);
    }

    public function test_event_request_keeps_the_picked_values_after_an_error(): void
    {
        $this->asMember()->from('/events/new')->post('/events', [
            'unit_id' => Unit::where('name', 'Court 1')->firstOrFail()->id,
            'date' => '2026-12-19',
            'from' => '11:00',
            'to' => '10:00',
            'purpose' => 'FOCS Badminton Club day',
        ])->assertRedirect('/events/new');

        $html = $this->get('/events/new')->assertOk()->getContent();

        $this->assertStringContainsString('name="date" value="2026-12-19"', $html);
        $this->assertStringContainsString('name="from" value="11:00"', $html);
        $this->assertStringContainsString('<div id="time-to-error" class="invalid-feedback">', $html);
    }

    public function test_report_dates_use_the_picker_and_keep_the_error(): void
    {
        $html = $this->asAdmin()->get('/admin/reports?from=2026-12-07&to=2026-11-01')->assertOk()->getContent();

        $this->assertStringContainsString('data-date-range', $html);
        $this->assertStringContainsString('name="from" value="2026-12-07"', $html);
        $this->assertStringContainsString('name="to" value="2026-11-01"', $html);
        $this->assertStringNotContainsString('data-min=', $html);
        $this->assertStringContainsString('aria-invalid="true" aria-describedby="report-dates-error"', $html);
    }

    public function test_schedule_hours_use_the_admin_time_picker_and_keep_the_error(): void
    {
        $facility = Facility::firstOrFail();

        $html = $this->asAdmin()->get(route('facility.admin.schedule', ['facility' => $facility->id]))->assertOk()->getContent();

        $this->assertStringContainsString('id="opens-at" name="opens_at" value="' . substr($facility->opens_at, 0, 5) . '"', $html);
        $this->assertStringContainsString('id="closes-at" name="closes_at" value="' . substr($facility->closes_at, 0, 5) . '"', $html);
        $this->assertStringContainsString('data-mode="admin"', $html);

        $this->from(route('facility.admin.schedule', ['facility' => $facility->id]))
            ->put(route('facility.admin.schedule.update', $facility), ['opens_at' => '18:30', 'closes_at' => '09:00'])
            ->assertRedirect();

        $html = $this->get(route('facility.admin.schedule', ['facility' => $facility->id]))->getContent();

        $this->assertStringContainsString('id="opens-at" name="opens_at" value="18:30"', $html);
        $this->assertStringContainsString('id="closes-at" name="closes_at" value="09:00"', $html);
        $this->assertStringContainsString('<div id="closes-at-error" class="invalid-feedback">', $html);
    }

    public function test_new_facility_hours_use_the_admin_time_picker_and_keep_the_error(): void
    {
        $html = $this->asAdmin()->get('/admin/facilities')->assertOk()->getContent();

        $this->assertStringContainsString('id="new-opens" name="opens_at" value="09:00"', $html);
        $this->assertStringContainsString('id="new-closes" name="closes_at" value="21:00"', $html);

        $this->from('/admin/facilities')->post('/admin/facilities', ['name' => '', 'opens_at' => '08:30', 'closes_at' => '17:45'])
            ->assertRedirect('/admin/facilities');

        $html = $this->get('/admin/facilities')->getContent();

        $this->assertStringContainsString('id="new-opens" name="opens_at" value="08:30"', $html);
        $this->assertStringContainsString('id="new-closes" name="closes_at" value="17:45"', $html);
    }
}
