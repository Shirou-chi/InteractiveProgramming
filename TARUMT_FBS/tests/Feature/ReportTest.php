<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Facility;
use App\Models\Payment;
use App\Models\PaymentShare;
use App\Models\Refund;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private string $range = 'from=2026-11-01&to=2026-12-07';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-07 10:00:00');
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'admin@tarc.edu.my')->firstOrFail());

        $karaoke = Facility::create([
            'category_id' => Category::create(['name' => 'Recreation'])->id,
            'name' => 'Karaoke',
            'building' => 'Student Centre',
            'booking_mode' => 'unit',
            'opens_at' => '10:00',
            'closes_at' => '22:00',
        ]);
        $room = Unit::create(['facility_id' => $karaoke->id, 'name' => 'Room 1', 'floor' => '1', 'min_pax' => 1, 'max_pax' => 8]);
        $court = Unit::where('name', 'Court 1')->first();

        $played = $this->booking($court, '2026-11-02 20:00:00', '2026-11-02 22:00:00', 'confirmed');
        $missed = $this->booking($court, '2026-11-03 20:00:00', '2026-11-03 21:00:00', 'no_show');
        $sang = $this->booking($room, '2026-11-04 10:00:00', '2026-11-04 11:30:00', 'confirmed');
        $this->booking($court, '2026-11-05 20:00:00', '2026-11-05 21:00:00', 'cancelled');
        $this->booking($court, '2026-12-07 15:00:00', '2026-12-07 16:00:00', 'confirmed');
        $old = $this->booking($court, '2026-10-15 20:00:00', '2026-10-15 21:00:00', 'confirmed');

        $this->payment($played, 'paid', 50.00, '2026-11-02 12:00:00');
        $this->payment($played, 'pending', 99.00, null);
        $this->payment($old, 'paid', 70.00, '2026-10-15 12:00:00');
        $refunded = $this->payment($missed, 'refunded', 30.00, '2026-11-03 12:00:00');
        $rejected = $this->payment($sang, 'paid', 20.00, '2026-11-04 09:00:00');

        Refund::create(['payment_id' => $refunded->id, 'amount' => 30.00, 'reason' => 'Sick', 'status' => 'approved', 'requested_at' => now()]);
        Refund::create(['payment_id' => $rejected->id, 'amount' => 20.00, 'reason' => 'Changed mind', 'status' => 'rejected', 'requested_at' => now()]);
    }

    private function booking(Unit $unit, string $startsAt, string $endsAt, string $status): Booking
    {
        return Booking::create([
            'member_id' => $this->demoMember()->user_id,
            'unit_id' => $unit->id,
            'booking_as' => 'alumni',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => $status,
            'qr_token' => Str::random(32),
        ]);
    }

    private function payment(Booking $booking, string $status, float $amount, ?string $paidAt): Payment
    {
        return Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => $status,
            'subtotal' => $amount,
            'discount' => 0,
            'sst' => 0,
            'fee' => 0,
            'amount' => $amount,
            'paid_at' => $paidAt,
        ]);
    }

    private function csv(string $type, string $extra = ''): array
    {
        $response = $this->get('/admin/reports/export.csv?type=' . $type . '&' . $this->range . $extra)->assertOk();

        $this->assertStringStartsWith('text/csv', $response->headers->get('Content-Type'));

        return explode("\n", trim($response->streamedContent()));
    }

    public function test_page_shows_real_numbers(): void
    {
        $this->get('/admin/reports?' . $this->range)
            ->assertOk()
            ->assertSee('1 Nov 2026 to 7 Dec 2026')
            ->assertSee('RM100.00')
            ->assertSee('RM30.00')
            ->assertSee('RM70.00')
            ->assertSee('33.3%')
            ->assertSee('20:00')
            ->assertSee('type=revenue', false);
    }

    public function test_revenue_per_category_is_paid_minus_approved_refunds(): void
    {
        $this->assertSame([
            'Category,"Paid (RM)","Refunded (RM)","Net (RM)","SST (RM)","Platform fee (RM)","Promo discounts (RM)"',
            'Fitness,0.00,0.00,0.00,0.00,0.00,0.00',
            'Recreation,20.00,0.00,20.00,0.00,0.00,0.00',
            'Sports,80.00,30.00,50.00,0.00,0.00,0.00',
            'Total,100.00,30.00,70.00,0.00,0.00,0.00',
        ], $this->csv('revenue'));
    }

    public function test_revenue_shows_sst_fee_and_promo_discount(): void
    {
        $booking = $this->booking(Unit::where('name', 'Room 1')->first(), '2026-11-10 10:00:00', '2026-11-10 11:00:00', 'confirmed');
        $payment = $this->payment($booking, 'paid', 10.60, '2026-11-10 09:00:00');
        $payment->update(['subtotal' => 8.00, 'sst' => 0.60, 'fee' => 2.00, 'discount' => 2.50]);

        $this->assertContains('Recreation,30.60,0.00,30.60,0.60,2.00,2.50', $this->csv('revenue'));

        $this->get('/admin/reports?' . $this->range)
            ->assertSee('Net revenue')
            ->assertSee('by booking date')
            ->assertSee('SST (6%) included in paid')
            ->assertSee('Promo discounts given')
            ->assertSee('RM110.60')
            ->assertSee('incl. RM0.60 SST')
            ->assertViewHas('paidTotal', 110.60)
            ->assertViewHas('netTotal', 80.60)
            ->assertViewHas('discountTotal', 2.50);
    }

    public function test_usage_csv_lists_each_facility_name_once(): void
    {
        $twin = Facility::create([
            'category_id' => Category::first()->id,
            'name' => 'Karaoke',
            'building' => 'Library',
            'booking_mode' => 'unit',
            'opens_at' => '10:00',
            'closes_at' => '22:00',
        ]);
        $room = Unit::create(['facility_id' => $twin->id, 'name' => 'Room 9', 'floor' => '1', 'min_pax' => 1, 'max_pax' => 8]);
        $this->booking($room, '2026-11-06 10:00:00', '2026-11-06 11:00:00', 'confirmed');

        $lines = $this->csv('usage');

        $this->assertSame(1, count(preg_grep('/^Karaoke,/', $lines)));
        $this->assertContains('Karaoke,2,2.5', $lines);
    }

    public function test_usage_counts_bookings_and_hours_per_facility(): void
    {
        $this->assertSame([
            'Facility,Bookings,"Booked hours"',
            'Badminton,3,4.0',
            'Gymnasium,0,0.0',
            'Karaoke,1,1.5',
        ], $this->csv('usage'));
    }

    public function test_peak_hours_count_bookings_by_start_hour(): void
    {
        $this->assertSame([
            'Day,07:00,08:00,09:00,10:00,11:00,12:00,13:00,14:00,15:00,16:00,17:00,18:00,19:00,20:00,21:00,22:00',
            'Mon,0,0,0,0,0,0,0,0,1,0,0,0,0,1,0,0',
            'Tue,0,0,0,0,0,0,0,0,0,0,0,0,0,1,0,0',
            'Wed,0,0,0,1,0,0,0,0,0,0,0,0,0,0,0,0',
            'Thu,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0',
            'Fri,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0',
            'Sat,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0',
            'Sun,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0',
        ], $this->csv('peak'));
    }

    public function test_peak_hours_follow_the_filtered_facility_opening_hours(): void
    {
        $karaoke = Facility::where('name', 'Karaoke')->value('id');

        $rows = $this->csv('peak', '&facility=' . $karaoke);

        $this->assertSame('Day,10:00,11:00,12:00,13:00,14:00,15:00,16:00,17:00,18:00,19:00,20:00,21:00', $rows[0]);
        $this->assertSame('Wed,1,0,0,0,0,0,0,0,0,0,0,0', $rows[3]);
    }

    public function test_peak_hours_count_a_gym_booking_at_seven(): void
    {
        $this->booking(Unit::where('name', 'Gym floor 1')->first(), '2026-11-10 07:00:00', '2026-11-10 08:00:00', 'confirmed');

        $this->assertContains('Tue,1,0,0,0,0,0,0,0,0,0,0,0,0,1,0,0', $this->csv('peak'));

        $this->get('/admin/reports?' . $this->range)
            ->assertOk()
            ->assertSee('repeat(16, minmax(0, 1fr))', false)
            ->assertSee('07:00 to 22:00');
    }

    public function test_no_show_rate_uses_past_bookings_only(): void
    {
        $this->assertSame([
            'Facility,"Past bookings",No-shows,"No-show rate (%)"',
            'Badminton,2,1,50.0',
            'Gymnasium,0,0,0.0',
            'Karaoke,1,0,0.0',
            '"All facilities",3,1,33.3',
        ], $this->csv('noshow'));
    }

    public function test_pending_bookings_are_not_counted_in_usage_or_no_shows(): void
    {
        $court = Unit::where('name', 'Court 1')->first();
        $this->booking($court, '2026-11-10 20:00:00', '2026-11-10 21:00:00', 'pending');

        $this->assertContains('Badminton,3,4.0', $this->csv('usage'));
        $this->assertContains('Badminton,2,1,50.0', $this->csv('noshow'));
    }

    public function test_checked_in_bookings_count_as_usage(): void
    {
        $court = Unit::where('name', 'Court 1')->first();
        $this->booking($court, '2026-11-10 20:00:00', '2026-11-10 21:00:00', 'checked_in');

        $this->assertContains('Badminton,4,5.0', $this->csv('usage'));
        $this->assertContains('Badminton,3,1,33.3', $this->csv('noshow'));
    }

    public function test_multi_day_event_hours_use_the_daily_window(): void
    {
        $court = Unit::where('name', 'Court 1')->first();
        $event = $this->booking($court, '2026-11-10 09:00:00', '2026-11-12 11:00:00', 'confirmed');
        $event->update(['purpose' => 'Club tournament']);

        $this->assertContains('Badminton,4,10.0', $this->csv('usage'));
    }

    public function test_events_are_left_out_of_the_no_show_rate(): void
    {
        $court = Unit::where('name', 'Court 1')->first();
        $event = $this->booking($court, '2026-11-10 09:00:00', '2026-11-10 12:00:00', 'confirmed');
        $event->update(['purpose' => 'Club tournament']);

        $this->assertContains('Badminton,2,1,50.0', $this->csv('noshow'));
        $this->assertContains('"All facilities",3,1,33.3', $this->csv('noshow'));
    }

    public function test_refunds_count_on_the_day_they_were_approved(): void
    {
        $old = Payment::where('amount', 70)->first();
        $inRange = Refund::create(['payment_id' => $old->id, 'amount' => 70.00, 'reason' => 'Sick', 'status' => 'approved', 'requested_at' => '2026-10-16 10:00:00']);
        Refund::whereKey($inRange->id)->update(['updated_at' => '2026-11-20 10:00:00']);

        $early = Refund::create(['payment_id' => Payment::where('amount', 20)->first()->id, 'amount' => 20.00, 'reason' => 'Sick', 'status' => 'approved', 'requested_at' => '2026-11-05 10:00:00']);
        Refund::whereKey($early->id)->update(['updated_at' => '2026-10-01 10:00:00']);

        $this->assertContains('Sports,80.00,100.00,-20.00,0.00,0.00,0.00', $this->csv('revenue'));
        $this->assertContains('Recreation,20.00,0.00,20.00,0.00,0.00,0.00', $this->csv('revenue'));
    }

    public function test_money_already_paid_on_a_split_counts_before_the_payment_is_paid(): void
    {
        $room = Unit::where('name', 'Room 1')->first();
        $open = $this->payment($this->booking($room, '2026-11-12 10:00:00', '2026-11-12 11:00:00', 'confirmed'), 'pending', 40.00, null);
        $done = $this->payment($this->booking($room, '2026-11-13 10:00:00', '2026-11-13 11:00:00', 'confirmed'), 'paid', 20.00, '2026-11-09 12:00:00');

        foreach ([[$open, 15.00, 'paid'], [$open, 25.00, 'pending'], [$done, 20.00, 'paid']] as [$payment, $amount, $status]) {
            PaymentShare::create(['payment_id' => $payment->id, 'member_id' => $this->demoMember()->user_id, 'amount' => $amount, 'status' => $status, 'paid_at' => $status === 'paid' ? '2026-11-08 12:00:00' : null]);
        }

        $this->assertContains('Recreation,55.00,0.00,55.00,0.00,0.00,0.00', $this->csv('revenue'));
    }

    private function revenueFor(string $from, string $to): array
    {
        $response = $this->get('/admin/reports/export.csv?type=revenue&from=' . $from . '&to=' . $to)->assertOk();

        return explode("\n", trim($response->streamedContent()));
    }

    public function test_refunded_split_share_shows_paid_and_refunded_in_the_same_period(): void
    {
        $room = Unit::where('name', 'Room 1')->first();
        $payment = $this->payment($this->booking($room, '2026-11-12 10:00:00', '2026-11-12 11:00:00', 'confirmed'), 'pending', 40.00, null);
        $share = PaymentShare::create(['payment_id' => $payment->id, 'member_id' => $this->demoMember()->user_id, 'amount' => 15.00, 'status' => 'refunded', 'paid_at' => '2026-11-10 09:00:00']);
        $refund = Refund::create(['payment_id' => $payment->id, 'payment_share_id' => $share->id, 'amount' => 15.00, 'reason' => 'Left', 'status' => 'approved', 'requested_at' => '2026-11-11 10:00:00']);
        Refund::whereKey($refund->id)->update(['updated_at' => '2026-11-11 10:00:00']);

        $this->assertContains('Recreation,15.00,15.00,0.00,0.00,0.00,0.00', $this->revenueFor('2026-11-09', '2026-11-14'));
    }

    public function test_split_share_paid_before_the_payment_is_completed_stays_in_its_own_period(): void
    {
        $room = Unit::where('name', 'Room 1')->first();
        $payment = $this->payment($this->booking($room, '2026-11-12 10:00:00', '2026-11-12 11:00:00', 'confirmed'), 'paid', 40.00, '2026-11-10 12:00:00');
        PaymentShare::create(['payment_id' => $payment->id, 'member_id' => $this->demoMember()->user_id, 'amount' => 20.00, 'status' => 'paid', 'paid_at' => '2026-11-03 12:00:00']);
        PaymentShare::create(['payment_id' => $payment->id, 'member_id' => $this->demoMember()->user_id, 'amount' => 20.00, 'status' => 'paid', 'paid_at' => '2026-11-10 12:00:00']);

        $this->assertContains('Recreation,40.00,0.00,40.00,0.00,0.00,0.00', $this->revenueFor('2026-11-01', '2026-11-07'));
        $this->assertContains('Recreation,20.00,0.00,20.00,0.00,0.00,0.00', $this->revenueFor('2026-11-08', '2026-11-14'));
    }

    public function test_facility_that_closes_before_its_first_full_hour_still_renders(): void
    {
        $facility = Facility::create([
            'category_id' => Category::first()->id,
            'name' => 'Short desk',
            'building' => 'Student Centre',
            'booking_mode' => 'unit',
            'opens_at' => '08:00',
            'closes_at' => '08:30',
        ]);
        $unit = Unit::create(['facility_id' => $facility->id, 'name' => 'Desk 1', 'floor' => '1', 'min_pax' => 1, 'max_pax' => 2]);
        $this->booking($unit, '2026-11-10 08:00:00', '2026-11-10 08:30:00', 'confirmed');

        $this->get('/admin/reports?' . $this->range . '&facility=' . $facility->id)
            ->assertOk()
            ->assertViewHas('busiestHour', null)
            ->assertSee('No bookings start in this range.');
        $this->csv('peak', '&facility=' . $facility->id);
    }

    public function test_paid_at_migration_fills_in_shares_that_were_already_paid(): void
    {
        $room = Unit::where('name', 'Room 1')->first();
        $payment = $this->payment($this->booking($room, '2026-11-12 10:00:00', '2026-11-12 11:00:00', 'confirmed'), 'pending', 40.00, null);
        $migration = require database_path('migrations/2026_12_11_000002_add_paid_at_to_payment_shares_table.php');
        $migration->down();

        foreach (['paid', 'refunded', 'pending'] as $status) {
            DB::table('payment_shares')->insert(['payment_id' => $payment->id, 'member_id' => $this->demoMember()->user_id, 'amount' => 10, 'status' => $status, 'created_at' => '2026-11-01 08:00:00', 'updated_at' => '2026-11-06 10:00:00']);
        }

        $migration->up();

        $this->assertSame('2026-11-06 10:00:00', PaymentShare::where('status', 'paid')->first()->paid_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-06 10:00:00', PaymentShare::where('status', 'refunded')->first()->paid_at->format('Y-m-d H:i:s'));
        $this->assertNull(PaymentShare::where('status', 'pending')->first()->paid_at);
    }

    public function test_page_passes_chart_data_per_facility(): void
    {
        $this->get('/admin/reports?' . $this->range)
            ->assertViewHas('usageChart', [
                'labels' => ['Badminton', 'Gymnasium', 'Karaoke'],
                'bookings' => [3, 0, 1],
                'hours' => [4.0, 0.0, 1.5],
            ])
            ->assertViewHas('noShowChart', [
                'labels' => ['Badminton', 'Gymnasium', 'Karaoke'],
                'rates' => [50.0, 0, 0.0],
            ]);
    }

    public function test_csv_filename_names_the_type_and_dates(): void
    {
        $this->get('/admin/reports/export.csv?type=revenue&' . $this->range)
            ->assertDownload('m4-revenue-2026-11-01-to-2026-12-07.csv');
    }

    public function test_cells_that_look_like_formulas_are_escaped(): void
    {
        Category::create(['name' => '=1+2']);

        $rows = $this->csv('revenue');

        $this->assertContains("'=1+2,0.00,0.00,0.00,0.00,0.00,0.00", $rows);
        $this->assertNotContains('=1+2,0.00,0.00,0.00,0.00,0.00,0.00', $rows);
    }

    public function test_cells_starting_with_a_tab_are_escaped(): void
    {
        Category::create(['name' => "\t=1+2"]);

        $rows = implode("\n", $this->csv('revenue'));

        $this->assertStringContainsString("'\t=1+2", $rows);
    }

    public function test_bad_dates_are_rejected(): void
    {
        $this->get('/admin/reports?from=yesterday&to=2026-11-01')
            ->assertOk()
            ->assertSee('Pick a real from date.');
        $this->get('/admin/reports/export.csv?type=revenue&from=2026-12-07&to=2026-11-01')
            ->assertRedirect(route('payment.admin.reports', ['from' => '2026-12-07', 'to' => '2026-11-01']))
            ->assertSessionHasErrors('to');
        $this->get('/admin/reports/export.csv?type=everything&' . $this->range)
            ->assertSessionHasErrors('type');
    }

    public function test_bad_range_keeps_the_dates_and_hides_the_report(): void
    {
        $this->get('/admin/reports?from=2026-12-07&to=2026-11-01')
            ->assertOk()
            ->assertSee('The end date must be on or after the start date.')
            ->assertSee('value="2026-12-07"', false)
            ->assertSee('value="2026-11-01"', false)
            ->assertSee('aria-invalid="true" aria-describedby="report-dates-error"', false)
            ->assertDontSee('Revenue by category')
            ->assertDontSee('category-chart');
    }

    public function test_empty_range_says_so_instead_of_drawing_charts(): void
    {
        $this->get('/admin/reports?from=2026-01-01&to=2026-01-31')
            ->assertOk()
            ->assertSee('No paid bookings from 1 Jan 2026 to 31 Jan 2026.')
            ->assertDontSee('category-chart');
    }

    public function test_stat_cards_use_the_right_plural(): void
    {
        $this->get('/admin/reports?' . $this->range)
            ->assertSee('2 bookings start then');

        $this->get('/admin/reports?from=2026-11-04&to=2026-11-04')
            ->assertSee('1 booking starts then')
            ->assertSee('<p class="small mb-0 text-body-secondary">0 no-shows</p>', false);
    }

    public function test_each_csv_link_names_its_report(): void
    {
        $this->get('/admin/reports?' . $this->range)
            ->assertSee('Download revenue CSV')
            ->assertSee('Download usage CSV')
            ->assertSee('Download busiest hours CSV')
            ->assertSee('Download no-shows CSV')
            ->assertSeeInOrder(['>02</span>Summary', '>03</span>Revenue by category', '>04</span>Usage per facility', '>05</span>No-show rate', '>06</span>Busiest hours'], false)
            ->assertDontSee('>Download CSV<', false);
    }

    public function test_peak_hours_have_a_table_for_screen_readers(): void
    {
        $this->get('/admin/reports?' . $this->range)
            ->assertSee('<caption>Bookings by day and start hour, 07:00 to 22:00</caption>', false)
            ->assertSee('Mon 20:00: 1 booking"', false);
    }

    public function test_each_section_draws_a_chart_from_its_own_data(): void
    {
        $this->get('/admin/reports?' . $this->range)
            ->assertSee('id="category-chart"', false)
            ->assertSee('id="usage-chart"', false)
            ->assertSee('id="noshow-chart"', false)
            ->assertSee('Total (RM)')
            ->assertSee('Past bookings');
    }

    public function test_revenue_section_says_so_when_nothing_was_paid(): void
    {
        $this->booking(Unit::where('name', 'Court 1')->first(), '2026-11-20 10:00:00', '2026-11-20 11:00:00', 'confirmed');

        $this->get('/admin/reports?from=2026-11-20&to=2026-11-20')
            ->assertOk()
            ->assertSee('No payments or refunds in this range.')
            ->assertDontSee('id="category-chart"', false)
            ->assertSee('id="usage-chart"', false);
    }

    public function test_default_range_is_the_last_30_days(): void
    {
        $this->get('/admin/reports')
            ->assertOk()
            ->assertSee('8 Nov 2026 to 7 Dec 2026');
    }
}
