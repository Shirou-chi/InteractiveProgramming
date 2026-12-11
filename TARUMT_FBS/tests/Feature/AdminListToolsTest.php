<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Facility;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\Refund;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminListToolsTest extends TestCase
{
    use RefreshDatabase;

    private array $ajax = ['X-Requested-With' => 'XMLHttpRequest'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-07 10:00:00');
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'admin@tarc.edu.my')->firstOrFail());
    }

    private function library(): Unit
    {
        $facility = Facility::create([
            'category_id' => Category::create(['name' => 'Study'])->id,
            'name' => 'Study Room',
            'building' => 'Library',
            'booking_mode' => 'unit',
            'opens_at' => '08:00',
            'closes_at' => '22:00',
        ]);

        return Unit::create(['facility_id' => $facility->id, 'name' => 'Desk 1', 'floor' => '1', 'min_pax' => 1, 'max_pax' => 4]);
    }

    private function otherMember(): Member
    {
        $user = User::create(['name' => 'Other Student', 'email' => 'other@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);

        return Member::create(['user_id' => $user->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $user->email]);
    }

    private function booking(Unit $unit, string $startsAt, string $endsAt, ?Member $member = null): Booking
    {
        return Booking::create([
            'member_id' => ($member ?? $this->demoMember())->user_id,
            'unit_id' => $unit->id,
            'booking_as' => 'student',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ]);
    }

    private function payment(Booking $booking, float $amount, string $paidAt = '2026-11-02 12:00:00'): Payment
    {
        return Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'paid',
            'subtotal' => $amount,
            'discount' => 0,
            'sst' => 0,
            'fee' => 0,
            'amount' => $amount,
            'method' => 'card',
            'receipt_no' => 'RCP-' . Str::random(6),
            'paid_at' => $paidAt,
        ]);
    }

    private function refund(Payment $payment, string $status, string $requestedAt): Refund
    {
        return Refund::create([
            'payment_id' => $payment->id,
            'amount' => $payment->amount,
            'reason' => 'Court was flooded',
            'status' => $status,
            'requested_at' => $requestedAt,
        ]);
    }

    private function amountCell(string $amount): string
    {
        return '<span class="money-row-amount">RM' . $amount . '</span>';
    }

    private function makeRefunds(): void
    {
        $court = Unit::where('name', 'Court 1')->firstOrFail();
        $gym = Unit::where('name', 'Gym floor 1')->firstOrFail();

        $this->refund($this->payment($this->booking($court, '2026-12-20 10:00:00', '2026-12-20 11:00:00'), 10.00), 'pending', '2026-12-01 10:00:00');
        $this->refund($this->payment($this->booking($this->library(), '2026-12-21 10:00:00', '2026-12-21 11:00:00', $this->otherMember()), 90.00), 'approved', '2026-11-05 10:00:00');
        $this->refund($this->payment($this->booking($gym, '2026-12-22 10:00:00', '2026-12-22 11:00:00'), 40.00), 'rejected', '2026-11-20 10:00:00');
    }

    public function test_refund_search_status_venue_facility_and_dates_narrow_the_list(): void
    {
        $this->makeRefunds();

        $this->get('/admin/refunds')->assertOk()
            ->assertSee('Badminton Court 1')->assertSee('Study Room Desk 1')->assertSee('Gymnasium Gym floor 1');

        $this->get('/admin/refunds?q=Other')->assertSee('Study Room Desk 1')->assertDontSee('Badminton Court 1');
        $this->get('/admin/refunds?status=rejected')->assertSee('Gymnasium Gym floor 1')->assertDontSee('Badminton Court 1')->assertDontSee('Study Room Desk 1');
        $this->get('/admin/refunds?venue=Library')->assertSee('Study Room Desk 1')->assertDontSee('Badminton Court 1');
        $this->get('/admin/refunds?facility=' . Facility::where('name', 'Gymnasium')->value('id'))->assertSee('Gymnasium Gym floor 1')->assertDontSee('Study Room Desk 1');
        $this->get('/admin/refunds?from=2026-11-10&to=2026-11-30')->assertSee('Gymnasium Gym floor 1')->assertDontSee('Study Room Desk 1')->assertDontSee('Badminton Court 1');
        $this->get('/admin/refunds?q=nobody-has-this-name')->assertOk()->assertSee('No refunds match these filters')->assertSee('Clear filters');
    }

    public function test_refund_sort_uses_the_allow_list_and_defaults_to_pending_first(): void
    {
        $this->makeRefunds();

        $this->get('/admin/refunds')->assertSeeInOrder([$this->amountCell('10.00'), $this->amountCell('40.00'), $this->amountCell('90.00')], false);
        $this->get('/admin/refunds?sort=amount-high')->assertSeeInOrder([$this->amountCell('90.00'), $this->amountCell('40.00'), $this->amountCell('10.00')], false);
        $this->get('/admin/refunds?sort=amount-low')->assertSeeInOrder([$this->amountCell('10.00'), $this->amountCell('40.00'), $this->amountCell('90.00')], false);
        $this->get('/admin/refunds?sort=oldest')->assertSeeInOrder([$this->amountCell('90.00'), $this->amountCell('40.00'), $this->amountCell('10.00')], false);
        $this->get('/admin/refunds?sort=newest')->assertSeeInOrder([$this->amountCell('10.00'), $this->amountCell('40.00'), $this->amountCell('90.00')], false);
        $this->get('/admin/refunds?sort=id;drop+table+refunds&status=junk&venue=junk&facility=junk&from=junk')
            ->assertOk()
            ->assertSeeInOrder([$this->amountCell('10.00'), $this->amountCell('40.00'), $this->amountCell('90.00')], false);
    }

    public function test_refund_chips_show_the_counts_and_filter_by_status(): void
    {
        $this->makeRefunds();

        $this->get('/admin/refunds')
            ->assertSee('data-chip-value="pending"', false)
            ->assertSee('data-chip-value="approved"', false)
            ->assertSee('data-chip-value="rejected"', false)
            ->assertSee('RM90.00');

        $this->get('/admin/refunds?status=approved')
            ->assertSee('chip active', false)
            ->assertSee('Study Room Desk 1')
            ->assertDontSee('Gymnasium Gym floor 1');
    }

    public function test_refund_partial_request_returns_only_the_list_and_keeps_the_selected_refund(): void
    {
        $this->makeRefunds();
        $approved = Refund::where('status', 'approved')->firstOrFail();

        $this->get('/admin/refunds')->assertSee('<html', false)->assertSee('data-live-list="#refund-results"', false);

        $this->get('/admin/refunds?status=approved&refund=' . $approved->id, $this->ajax)
            ->assertOk()
            ->assertDontSee('<html', false)
            ->assertDontSee('Refunds</h1>', false)
            ->assertSeeInOrder(['Approved: </span>RM90.00', 'to Other Student'], false)
            ->assertSee('All requests');
    }

    public function test_refund_page_beyond_the_last_page_redirects_with_the_filters(): void
    {
        $this->makeRefunds();

        $this->get('/admin/refunds?status=pending&page=9')->assertRedirect('/admin/refunds?status=pending&page=1');
    }

    public function test_refund_exports_are_admin_only_and_follow_the_filters(): void
    {
        $this->makeRefunds();

        $csv = $this->get('/admin/refunds/export.csv?status=approved')->assertOk()->streamedContent();
        $this->assertStringContainsString('Other Student', $csv);
        $this->assertStringNotContainsString('Demo Student', $csv);

        $this->get('/admin/refunds/print?status=approved')->assertOk()->assertSee('Status: Approved')->assertSee('Other Student')->assertSee('window.print()', false);

        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());
        $this->get('/admin/refunds/export.csv')->assertForbidden();
        $this->get('/admin/refunds/print')->assertForbidden();
    }

    private function reportData(): void
    {
        $court = Unit::where('name', 'Court 1')->firstOrFail();
        $gym = Unit::where('name', 'Gym floor 1')->firstOrFail();

        $this->payment($this->booking($court, '2026-11-02 20:00:00', '2026-11-02 22:00:00'), 50.00, '2026-11-02 12:00:00');
        $this->payment($this->booking($this->library(), '2026-11-04 10:00:00', '2026-11-04 11:00:00'), 20.00, '2026-11-04 09:00:00');
        $this->payment($this->booking($gym, '2026-11-06 07:00:00', '2026-11-06 08:00:00'), 30.00, '2026-11-06 06:00:00');
    }

    private function reportCsv(string $type, string $filters = ''): string
    {
        return $this->get('/admin/reports/export.csv?type=' . $type . '&from=2026-11-01&to=2026-12-07' . $filters)->assertOk()->streamedContent();
    }

    public function test_report_filters_change_the_totals(): void
    {
        $this->reportData();

        $this->assertStringContainsString('Total,100.00,0.00,100.00', $this->reportCsv('revenue'));
        $this->assertStringContainsString('Total,20.00,0.00,20.00', $this->reportCsv('revenue', '&venue=Library'));
        $this->assertStringContainsString('Total,80.00,0.00,80.00', $this->reportCsv('revenue', '&venue=Sports+Complex'));
        $this->assertStringContainsString('Total,30.00,0.00,30.00', $this->reportCsv('revenue', '&category=' . Category::where('name', 'Fitness')->value('id')));
        $this->assertStringContainsString('Total,50.00,0.00,50.00', $this->reportCsv('revenue', '&facility=' . Facility::where('name', 'Badminton')->value('id')));
        $this->assertStringContainsString('Total,20.00,0.00,20.00', $this->reportCsv('revenue', '&hour_from=9&hour_to=12'));
        $this->assertStringContainsString('Total,50.00,0.00,50.00', $this->reportCsv('revenue', '&hour_from=18'));

        $usage = $this->reportCsv('usage', '&venue=Library');
        $this->assertStringContainsString('"Study Room",1,1.0', $usage);
        $this->assertStringNotContainsString('Badminton', $usage);

        $peak = $this->reportCsv('peak', '&hour_from=9&hour_to=12');
        $this->assertStringContainsString('Wed,0,0,0,1,0,', $peak);
        $this->assertStringContainsString('Mon,0,0,0,0,0,', $peak);
    }

    public function test_report_page_applies_the_filters_to_every_section(): void
    {
        $this->reportData();

        $this->get('/admin/reports?from=2026-11-01&to=2026-12-07')
            ->assertOk()
            ->assertSee('Busiest hours')
            ->assertDontSee('Peak hours')
            ->assertSee('Apply')
            ->assertSee('Export CSV / PDF')
            ->assertSee('Download CSV')
            ->assertSee('Download PDF')
            ->assertSee('RM100.00');

        $this->get('/admin/reports?from=2026-11-01&to=2026-12-07&venue=Library')
            ->assertSee('RM20.00')
            ->assertDontSee('RM100.00')
            ->assertSee('Study Room')
            ->assertDontSee('Badminton</th>', false);
    }

    public function test_report_rejects_an_end_time_before_the_start_time(): void
    {
        $this->get('/admin/reports?from=2026-11-01&to=2026-12-07&hour_from=12&hour_to=9')
            ->assertOk()
            ->assertSee('The end time must be after the start time.');

        $this->get('/admin/reports/export.csv?type=revenue&from=2026-11-01&to=2026-12-07&hour_from=12&hour_to=9')
            ->assertRedirect();
    }

    public function test_report_exports_cover_all_sections_and_are_admin_only(): void
    {
        $this->reportData();

        $all = $this->reportCsv('all', '&venue=Library');
        $this->assertStringContainsString('Revenue per category', $all);
        $this->assertStringContainsString('Busiest hours', $all);
        $this->assertStringContainsString('No-show rate', $all);
        $this->assertStringNotContainsString('Badminton', $all);

        $this->get('/admin/reports/print?from=2026-11-01&to=2026-12-07&venue=Library')
            ->assertOk()
            ->assertSee('Reports')
            ->assertSee('Venue: Library')
            ->assertSee('Facility usage')
            ->assertSee('window.print()', false);

        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());
        $this->get('/admin/reports/export.csv?type=all')->assertForbidden();
        $this->get('/admin/reports/print')->assertForbidden();
    }

    private function makePromoCodes(): void
    {
        PromoCode::create(['code' => 'SCHED1', 'discount_type' => 'fixed', 'discount_value' => 3, 'starts_at' => now()->addMonth(), 'ends_at' => now()->addMonths(2)]);
        PromoCode::create(['code' => 'ENDED1', 'discount_type' => 'fixed', 'discount_value' => 3, 'starts_at' => now()->subMonths(2), 'ends_at' => now()->subMonth()]);
        PromoCode::create(['code' => 'OFF1', 'discount_type' => 'fixed', 'discount_value' => 3, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()]);
    }

    public function test_refund_reject_and_approve_keep_the_filters(): void
    {
        $this->makeRefunds();
        $pending = Refund::where('status', 'pending')->firstOrFail();
        $filters = ['q' => '0', 'status' => 'pending', 'venue' => 'Sports Complex', 'from' => '2026-11-01', 'to' => '2026-12-31', 'sort' => 'newest'];

        $this->post('/admin/refunds/' . $pending->id . '/reject', ['page' => 1] + $filters)
            ->assertRedirect(route('payment.admin.refunds', ['page' => 1, 'refund' => $pending->id] + $filters));

        $pending->payment->update(['status' => 'failed']);
        $second = $this->refund($this->payment($this->booking(Unit::where('name', 'Court 1')->firstOrFail(), '2026-12-23 10:00:00', '2026-12-23 11:00:00'), 10.00), 'pending', '2026-12-02 10:00:00');
        $second->payment->update(['status' => 'failed']);

        $this->post('/admin/refunds/' . $second->id . '/approve', ['page' => 1, 'q' => '0', 'status' => 'pending'])
            ->assertRedirect(route('payment.admin.refunds', ['page' => 1, 'refund' => $second->id, 'q' => '0', 'status' => 'pending']));
    }

    public function test_refund_forms_post_the_current_filters(): void
    {
        $this->makeRefunds();

        $this->get('/admin/refunds?status=pending&sort=newest')
            ->assertSee('<input type="hidden" name="status" value="pending">', false)
            ->assertSee('<input type="hidden" name="sort" value="newest">', false);
    }

    public function test_promo_actions_keep_the_filters(): void
    {
        $this->makePromoCodes();
        $filters = ['q' => '0', 'status' => 'scheduled', 'sort' => 'code'];
        $sched = PromoCode::where('code', 'SCHED1')->firstOrFail();

        $this->post('/admin/promo-codes/' . $sched->id . '/deactivate', ['page' => 1] + $filters)
            ->assertRedirect(route('payment.admin.promo-codes', ['page' => 1] + $filters));

        $this->post('/admin/promo-codes/' . $sched->id . '/reactivate', ['page' => 1] + $filters)
            ->assertRedirect(route('payment.admin.promo-codes', ['page' => 1] + $filters));

        $this->put('/admin/promo-codes/' . $sched->id, [
            'page' => 1,
            'code' => 'SCHED1',
            'discount_type' => 'fixed',
            'discount_value' => 3,
            'starts_date' => '2027-01-01',
            'starts_time' => '00:00',
            'ends_date' => '2027-01-31',
            'ends_time' => '23:59',
        ] + $filters)->assertRedirect(route('payment.admin.promo-codes', ['page' => 1] + $filters));

        $this->assertSame('2027-01-31 23:59:00', $sched->fresh()->ends_at->format('Y-m-d H:i:s'));
    }

    public function test_promo_forms_post_the_current_filters_and_end_time_can_be_one_minute_steps(): void
    {
        $this->makePromoCodes();

        $this->get('/admin/promo-codes?status=scheduled&sort=code')
            ->assertSee('<input type="hidden" name="status" value="scheduled">', false)
            ->assertSee('<input type="hidden" name="sort" value="code">', false)
            ->assertSee('data-minute="59"', false);
    }

    public function test_promo_status_filter_counts_uses_with_one_query_per_page(): void
    {
        $this->makePromoCodes();
        $promo = PromoCode::where('code', 'WELCOME10')->firstOrFail();
        $promo->update(['starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(), 'max_uses' => 1]);
        $booking = $this->booking(Unit::where('name', 'Court 1')->firstOrFail(), '2026-12-20 10:00:00', '2026-12-20 11:00:00');
        $this->payment($booking, 10.00)->update(['promo_code_id' => $promo->id]);

        $this->get('/admin/promo-codes?status=ended')->assertOk();

        DB::enableQueryLog();
        $this->get('/admin/promo-codes?status=ended')->assertOk();
        $few = count(DB::getQueryLog());

        for ($i = 1; $i <= 8; $i++) {
            PromoCode::create(['code' => 'MORE' . $i, 'discount_type' => 'fixed', 'discount_value' => 1, 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);
        }

        DB::flushQueryLog();
        $this->get('/admin/promo-codes?status=ended')->assertOk();
        $this->assertSame($few, count(DB::getQueryLog()));
        $this->assertSame(1, PromoCode::withUseCount()->find($promo->id)->usesCount());
    }

    public function test_search_of_zero_counts_as_a_filter_in_the_admin_lists(): void
    {
        $this->makeRefunds();

        $this->get('/admin/refunds?q=0')->assertOk()->assertViewHas('hasFilters', true)->assertSee('refunds/export.csv?q=0', false);
        $this->get('/admin/promo-codes?q=0')->assertOk()->assertViewHas('hasFilters', true)->assertSee('promo-codes/export.csv?q=0', false);
    }

    public function test_report_with_invalid_dates_renders_blank_fields_and_the_error(): void
    {
        $this->get('/admin/reports?from=garbage&to=also-bad')
            ->assertOk()
            ->assertSee('Pick a real from date.')
            ->assertSee('name="from" value=""', false)
            ->assertSee('name="to" value=""', false)
            ->assertDontSee('garbage');

        $this->get('/admin/reports?from[]=1&to[]=2')->assertOk();
    }

    public function test_promo_search_status_and_sort(): void
    {
        $this->makePromoCodes();
        $live = PromoCode::where('code', 'WELCOME10')->firstOrFail();
        $live->update(['starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);
        PromoCode::where('code', 'RM5OFF')->update(['starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);

        $this->get('/admin/promo-codes?q=SCHED')->assertSee('SCHED1')->assertDontSee('WELCOME10')->assertDontSee('ENDED1');
        $this->get('/admin/promo-codes?status=active')->assertSee('WELCOME10')->assertSee('RM5OFF')->assertDontSee('SCHED1')->assertDontSee('ENDED1')->assertDontSee('OFF1</span>', false);
        $this->get('/admin/promo-codes?status=scheduled')->assertSee('SCHED1')->assertDontSee('WELCOME10');
        $this->get('/admin/promo-codes?status=ended')->assertSee('ENDED1')->assertDontSee('SCHED1');
        $this->get('/admin/promo-codes?status=deactivated')->assertSee('OFF1')->assertDontSee('ENDED1')->assertDontSee('WELCOME10');
        $this->get('/admin/promo-codes?q=nothing-like-this')->assertSee('No promo codes match these filters');

        $this->get('/admin/promo-codes?sort=code')->assertSeeInOrder(['ENDED1', 'OFF1', 'RM5OFF', 'SCHED1', 'WELCOME10']);
        $this->get('/admin/promo-codes?sort=oldest')->assertSeeInOrder(['WELCOME10', 'RM5OFF', 'SCHED1', 'ENDED1', 'OFF1']);
        $this->get('/admin/promo-codes?sort=newest;drop+table&status=junk')->assertOk()->assertSeeInOrder(['OFF1', 'ENDED1', 'SCHED1', 'RM5OFF', 'WELCOME10']);
    }

    public function test_promo_partial_request_and_pagination(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            PromoCode::create(['code' => 'EXTRA' . $i, 'discount_type' => 'fixed', 'discount_value' => 1, 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);
        }

        $this->get('/admin/promo-codes')->assertSee('<html', false)->assertSee('1–10 of 12');
        $this->get('/admin/promo-codes?page=2', $this->ajax)->assertSee('11–12 of 12')->assertDontSee('<html', false)->assertDontSee('Promo codes</h1>', false);
        $this->get('/admin/promo-codes?page=9')->assertRedirect('/admin/promo-codes?page=2');
    }

    public function test_promo_exports_are_admin_only_and_follow_the_filters(): void
    {
        $this->makePromoCodes();

        $csv = $this->get('/admin/promo-codes/export.csv?q=SCHED')->assertOk()->streamedContent();
        $this->assertStringContainsString('SCHED1', $csv);
        $this->assertStringContainsString('Scheduled', $csv);
        $this->assertStringNotContainsString('WELCOME10', $csv);

        $this->get('/admin/promo-codes/print?status=ended')->assertOk()->assertSee('Status: Ended')->assertSee('ENDED1')->assertDontSee('SCHED1')->assertSee('window.print()', false);

        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());
        $this->get('/admin/promo-codes/export.csv')->assertForbidden();
        $this->get('/admin/promo-codes/print')->assertForbidden();
    }

    public function test_promo_form_uses_the_date_and_time_pickers(): void
    {
        $this->get('/admin/promo-codes')
            ->assertOk()
            ->assertSee('name="starts_date"', false)
            ->assertSee('name="starts_time"', false)
            ->assertSee('name="ends_date"', false)
            ->assertSee('name="ends_time"', false)
            ->assertDontSee('datetime-local', false);
    }

    public function test_promo_date_and_time_combine_into_starts_and_ends(): void
    {
        $this->post('/admin/promo-codes', [
            'code' => 'RAYA20',
            'discount_type' => 'percent',
            'discount_value' => 20,
            'starts_date' => '2027-04-01',
            'starts_time' => '09:30',
            'ends_date' => '2027-04-14',
            'ends_time' => '18:00',
        ])->assertRedirect('/admin/promo-codes')->assertSessionHas('status');

        $promo = PromoCode::where('code', 'RAYA20')->firstOrFail();
        $this->assertSame('2027-04-01 09:30:00', $promo->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('2027-04-14 18:00:00', $promo->ends_at->format('Y-m-d H:i:s'));

        $this->put('/admin/promo-codes/' . $promo->id, [
            'code' => 'RAYA20',
            'discount_type' => 'percent',
            'discount_value' => 20,
            'starts_date' => '2027-04-02',
            'starts_time' => '08:05',
            'ends_date' => '2027-04-02',
            'ends_time' => '23:55',
        ])->assertRedirect();

        $this->assertSame('2027-04-02 08:05:00', $promo->fresh()->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('2027-04-02 23:55:00', $promo->fresh()->ends_at->format('Y-m-d H:i:s'));
    }

    public function test_promo_date_without_a_time_is_rejected_and_end_must_follow_start(): void
    {
        $this->post('/admin/promo-codes', [
            'code' => 'RAYA20',
            'discount_type' => 'percent',
            'discount_value' => 20,
            'starts_date' => '2027-04-01',
            'ends_date' => '2027-04-14',
            'ends_time' => '18:00',
        ])->assertSessionHasErrors(['starts_time', 'starts_at']);

        $this->post('/admin/promo-codes', [
            'code' => 'RAYA20',
            'discount_type' => 'percent',
            'discount_value' => 20,
            'starts_date' => '2027-04-01',
            'starts_time' => '18:00',
            'ends_date' => '2027-04-01',
            'ends_time' => '09:00',
        ])->assertSessionHasErrors('ends_at');

        $this->assertSame(0, PromoCode::where('code', 'RAYA20')->count());
    }
}
