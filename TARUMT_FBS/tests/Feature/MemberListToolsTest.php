<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MemberListToolsTest extends TestCase
{
    use RefreshDatabase;

    private array $ajax = ['X-Requested-With' => 'XMLHttpRequest'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());
    }

    private function booking(string $unitName, ?Member $member = null): Booking
    {
        return Booking::create([
            'member_id' => ($member ?? $this->demoMember())->user_id,
            'unit_id' => Unit::where('name', $unitName)->firstOrFail()->id,
            'booking_as' => 'student',
            'starts_at' => '2026-12-20 10:00:00',
            'ends_at' => '2026-12-20 11:00:00',
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ]);
    }

    private function payment(Booking $booking, string $receipt, float $amount, string $status = 'paid', string $type = 'booking'): Payment
    {
        return Payment::create([
            'booking_id' => $booking->id,
            'type' => $type,
            'status' => $status,
            'subtotal' => $amount,
            'discount' => 0,
            'sst' => 0,
            'fee' => 0,
            'amount' => $amount,
            'method' => 'card',
            'receipt_no' => $receipt,
            'paid_at' => now(),
        ]);
    }

    private function refund(Payment $payment, string $status, float $amount, string $requestedAt = '2026-12-01 10:00:00'): Refund
    {
        return Refund::create([
            'payment_id' => $payment->id,
            'amount' => $amount,
            'reason' => 'Court was flooded',
            'status' => $status,
            'requested_at' => $requestedAt,
        ]);
    }

    private function otherMember(): Member
    {
        $user = User::create(['name' => 'Other Student', 'email' => 'other@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);

        return Member::create(['user_id' => $user->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $user->email]);
    }

    public function test_payment_search_type_and_status_narrow_the_list(): void
    {
        $this->payment($this->booking('Court 1'), 'RCP-COURT-1', 10.00);
        $this->payment($this->booking('Gym floor 1'), 'RCP-GYM-1', 20.00, 'pending', 'equipment');

        $this->get('/payments')->assertSee('Court 1')->assertSee('Gym floor 1');

        $this->get('/payments?q=Gymnasium')->assertSee('Gym floor 1')->assertDontSee('Court 1');
        $this->get('/payments?q=RCP-COURT')->assertSee('Court 1')->assertDontSee('Gym floor 1');
        $this->get('/payments?type=equipment')->assertSee('Gym floor 1')->assertDontSee('Court 1');
        $this->get('/payments?type=booking')->assertSee('Court 1')->assertDontSee('Gym floor 1');
        $this->get('/payments?status=pending')->assertSee('Gym floor 1')->assertDontSee('Court 1');
        $this->get('/payments?q=nothing-like-this')->assertSee('No payments match these filters');
    }

    public function test_payment_date_range_and_sort(): void
    {
        $old = $this->payment($this->booking('Court 1'), 'RCP-OLD', 90.00);
        $old->forceFill(['created_at' => '2026-10-05 10:00:00'])->save();
        $this->payment($this->booking('Gym floor 1'), 'RCP-NEW', 10.00);

        $this->get('/payments?from=2026-11-01')->assertSee('Gym floor 1')->assertDontSee('Court 1');
        $this->get('/payments?to=2026-10-31')->assertSee('Court 1')->assertDontSee('Gym floor 1');

        $this->get('/payments?sort=amount-high')->assertSeeInOrder(['RM90.00', 'RM10.00']);
        $this->get('/payments?sort=amount-low')->assertSeeInOrder(['RM10.00', 'RM90.00']);
        $this->get('/payments?sort=oldest')->assertSeeInOrder(['Court 1', 'Gym floor 1']);
    }

    public function test_payment_filters_ignore_values_that_are_not_allowed(): void
    {
        $this->payment($this->booking('Court 1'), 'RCP-COURT-1', 10.00);
        $this->payment($this->booking('Gym floor 1'), 'RCP-GYM-1', 20.00);

        $this->get('/payments?sort=amount;drop table payments&status=bogus&type=bogus&from=not-a-date')
            ->assertOk()
            ->assertSeeInOrder(['Gym floor 1', 'Court 1']);
    }

    public function test_payment_partial_request_returns_only_the_list(): void
    {
        $this->payment($this->booking('Court 1'), 'RCP-COURT-1', 10.00);

        $this->get('/payments')->assertSee('<html', false)->assertSee('data-live-list="#payment-results"', false);

        $this->get('/payments?q=Court', $this->ajax)
            ->assertOk()
            ->assertSee('Court 1')
            ->assertDontSee('<html', false)
            ->assertDontSee('Payments</h1>', false);
    }

    public function test_payment_csv_has_only_own_rows_and_guards_formula_cells(): void
    {
        $this->payment($this->booking('Court 1'), 'RCP-MINE', 10.00);
        $this->payment($this->booking('Gym floor 1', $this->otherMember()), 'RCP-THEIRS', 55.00);
        Facility::where('name', 'Gymnasium')->update(['name' => '=SUM(1+1)']);
        $this->payment($this->booking('Gym floor 1'), 'RCP-FORMULA', 20.00);

        $response = $this->get('/payments/export.csv');
        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();

        $this->assertStringContainsString('RCP-MINE', $csv);
        $this->assertStringContainsString('RCP-FORMULA', $csv);
        $this->assertStringNotContainsString('RCP-THEIRS', $csv);
        $this->assertStringContainsString("'=SUM(1+1)", $csv);

        $filtered = $this->get('/payments/export.csv?q=Badminton')->streamedContent();
        $this->assertStringContainsString('RCP-MINE', $filtered);
        $this->assertStringNotContainsString('RCP-FORMULA', $filtered);
    }

    public function test_payment_print_page_renders_the_filtered_rows(): void
    {
        $this->payment($this->booking('Court 1'), 'RCP-MINE', 10.00);
        $this->payment($this->booking('Gym floor 1'), 'RCP-GYM', 20.00, 'pending');

        $this->get('/payments/print?status=paid')
            ->assertOk()
            ->assertSee('My payments')
            ->assertSee('Status: Paid')
            ->assertSee('RCP-MINE')
            ->assertDontSee('RCP-GYM')
            ->assertSee('window.print()', false);
    }

    public function test_refund_filters_sort_and_search(): void
    {
        $court = $this->payment($this->booking('Court 1'), 'RCP-COURT-1', 10.00);
        $gym = $this->payment($this->booking('Gym floor 1'), 'RCP-GYM-1', 90.00);
        $this->refund($court, 'pending', 10.00, '2026-12-01 10:00:00');
        $this->refund($gym, 'approved', 90.00, '2026-11-05 10:00:00');

        $this->get('/payments/refunds?status=approved')->assertSee('Gym floor 1')->assertDontSee('Court 1');
        $this->get('/payments/refunds?q=Badminton')->assertSee('Court 1')->assertDontSee('Gym floor 1');
        $this->get('/payments/refunds?from=2026-11-20')->assertSee('Court 1')->assertDontSee('Gym floor 1');
        $this->get('/payments/refunds?to=2026-11-20')->assertSee('Gym floor 1')->assertDontSee('Court 1');
        $this->get('/payments/refunds?q=nothing-like-this')->assertSee('No refunds match these filters');

        $this->get('/payments/refunds?sort=amount-high')->assertSeeInOrder(['RM90.00', 'RM10.00']);
        $this->get('/payments/refunds?sort=oldest')->assertSeeInOrder(['Gym floor 1', 'Court 1']);
        $this->get('/payments/refunds?sort=junk&status=junk')->assertOk()->assertSeeInOrder(['Court 1', 'Gym floor 1']);
    }

    public function test_refund_list_is_paginated_and_partial_returns_only_the_list(): void
    {
        $payment = $this->payment($this->booking('Court 1'), 'RCP-COURT-1', 10.00);

        for ($i = 0; $i < 12; $i++) {
            $this->refund($payment, 'rejected', 10.00);
        }

        $this->get('/payments/refunds')->assertSee('1–10 of 12');
        $this->get('/payments/refunds?page=2', $this->ajax)
            ->assertSee('11–12 of 12')
            ->assertDontSee('<html', false);
        $this->get('/payments/refunds?page=9')->assertRedirect('/payments/refunds?page=2');
    }

    public function test_refund_csv_has_only_own_rows_and_print_page_renders(): void
    {
        $mine = $this->payment($this->booking('Court 1'), 'RCP-MINE', 10.00);
        $this->refund($mine, 'pending', 10.00);
        $theirs = $this->payment($this->booking('Gym floor 1', $this->otherMember()), 'RCP-THEIRS', 55.00);
        $this->refund($theirs, 'pending', 55.00);

        $csv = $this->get('/payments/refunds/export.csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('Badminton', $csv);
        $this->assertStringContainsString('10.00', $csv);
        $this->assertStringNotContainsString('Gymnasium', $csv);
        $this->assertStringNotContainsString('55.00', $csv);

        $this->get('/payments/refunds/print')
            ->assertOk()
            ->assertSee('My refunds')
            ->assertSee('Badminton')
            ->assertDontSee('Gymnasium')
            ->assertSee('window.print()', false);
    }
}
