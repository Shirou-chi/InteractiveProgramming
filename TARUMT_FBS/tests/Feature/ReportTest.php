<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Facility;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    private function csv(string $type): array
    {
        $response = $this->get('/admin/reports/export.csv?type=' . $type . '&' . $this->range)->assertOk();

        $this->assertStringStartsWith('text/csv', $response->headers->get('Content-Type'));

        return explode("\n", trim($response->streamedContent()));
    }

    public function test_page_shows_real_numbers(): void
    {
        $this->get('/admin/reports?' . $this->range)
            ->assertOk()
            ->assertSee('1 Nov 2026 to 7 Dec 2026')
            ->assertSee('RM70.00')
            ->assertSee('RM30.00 refunded')
            ->assertSee('33.3%')
            ->assertSee('20:00')
            ->assertSee('type=revenue', false);
    }

    public function test_revenue_per_category_is_paid_minus_approved_refunds(): void
    {
        $this->assertSame([
            'Category,"Paid (RM)","Refunded (RM)","Gross (RM)","SST (RM)","Fee (RM)","Net (RM)"',
            'Fitness,0.00,0.00,0.00,0.00,0.00,0.00',
            'Recreation,20.00,0.00,20.00,0.00,0.00,20.00',
            'Sports,80.00,30.00,50.00,0.00,0.00,50.00',
            'Total,100.00,30.00,70.00,0.00,0.00,70.00',
        ], $this->csv('revenue'));
    }

    public function test_revenue_splits_gross_into_sst_fee_and_net(): void
    {
        $booking = $this->booking(Unit::where('name', 'Room 1')->first(), '2026-11-10 10:00:00', '2026-11-10 11:00:00', 'confirmed');
        $payment = $this->payment($booking, 'paid', 10.60, '2026-11-10 09:00:00');
        $payment->update(['subtotal' => 8.00, 'sst' => 0.60, 'fee' => 2.00]);

        $this->assertContains('Recreation,30.60,0.00,30.60,0.60,2.00,28.00', $this->csv('revenue'));

        $this->get('/admin/reports?' . $this->range)
            ->assertSee('Revenue by payment date')
            ->assertSee('Bookings by booking date')
            ->assertSee('Less SST (6%)')
            ->assertSee('RM80.60')
            ->assertSee('RM78.00');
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
        $rows = $this->csv('peak');

        $this->assertSame('"Start hour",Bookings', $rows[0]);
        $this->assertCount(17, $rows);
        $this->assertSame('07:00,0', $rows[1]);
        $this->assertContains('08:00,0', $rows);
        $this->assertContains('10:00,1', $rows);
        $this->assertContains('15:00,1', $rows);
        $this->assertContains('20:00,2', $rows);
        $this->assertContains('21:00,0', $rows);
        $this->assertSame('22:00,0', $rows[16]);
    }

    public function test_peak_hours_count_a_gym_booking_at_seven(): void
    {
        $this->booking(Unit::where('name', 'Gym floor 1')->first(), '2026-11-10 07:00:00', '2026-11-10 08:00:00', 'confirmed');

        $this->assertContains('07:00,1', $this->csv('peak'));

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
            ->assertDontSee('Revenue per category')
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
            ->assertDontSee('>Download CSV<', false);
    }

    public function test_peak_hours_have_a_table_for_screen_readers(): void
    {
        $this->get('/admin/reports?' . $this->range)
            ->assertSee('<caption>Bookings by day and start hour, 07:00 to 22:00</caption>', false)
            ->assertSee('Mon 20:00: 1 booking"', false);
    }

    public function test_default_range_is_the_last_30_days(): void
    {
        $this->get('/admin/reports')
            ->assertOk()
            ->assertSee('8 Nov 2026 to 7 Dec 2026');
    }
}
