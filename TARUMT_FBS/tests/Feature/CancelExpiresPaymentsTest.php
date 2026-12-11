<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentShare;
use App\Models\User;
use App\States\BookingContext;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CancelExpiresPaymentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());
    }

    private function bookings()
    {
        return $this->demoMember()->bookings()->whereNull('purpose')->orderBy('id')->get();
    }

    private function payment(Booking $booking, string $status): Payment
    {
        return Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => $status,
            'subtotal' => 15.00,
            'discount' => 0,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
        ]);
    }

    private function share(Payment $payment, string $status): PaymentShare
    {
        $friend = User::create(['name' => 'Aisyah Rahman', 'email' => 'aisyah@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);
        $member = Member::create(['user_id' => $friend->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $friend->email]);

        return PaymentShare::create(['payment_id' => $payment->id, 'member_id' => $member->user_id, 'amount' => 8.95, 'status' => $status]);
    }

    private function orphan(): array
    {
        $booking = $this->bookings()->first();
        $booking->update(['status' => 'cancelled']);
        $payment = $this->payment($booking, 'pending');

        return [$payment, $this->share($payment, 'pending')];
    }

    public function test_cancelling_a_booking_expires_its_pending_payment_and_share(): void
    {
        [$first, $second] = $this->bookings();
        $first->update(['status' => 'pending']);
        $pending = $this->payment($first, 'pending');
        $share = $this->share($pending, 'pending');
        $paidElsewhere = $this->payment($second, 'paid');

        (new BookingContext($first))->cancel();

        $this->assertSame('expired', $pending->fresh()->status);
        $this->assertSame('expired', $share->fresh()->status);
        $this->assertSame('paid', $paidElsewhere->fresh()->status);
        $this->assertSame('confirmed', $second->fresh()->status);
    }

    public function test_a_paid_payment_on_the_cancelled_booking_is_left_for_the_refund(): void
    {
        $booking = $this->bookings()->first();
        $paid = $this->payment($booking, 'paid');

        (new BookingContext($booking))->cancel();

        $this->assertSame('paid', $paid->fresh()->status);
    }

    public function test_my_payments_shows_no_pay_link_after_the_booking_is_cancelled(): void
    {
        $booking = $this->bookings()->first();
        $booking->update(['status' => 'pending']);
        $payment = $this->payment($booking, 'pending');
        $payUrl = route('payment.gateway', ['payment' => $payment->id]);

        $this->get('/payments')->assertSee($payUrl, false);

        (new BookingContext($booking))->cancel();

        $this->get('/payments')->assertDontSee($payUrl, false);
    }

    public function test_the_command_dry_run_only_prints_counts(): void
    {
        [$payment, $share] = $this->orphan();

        $this->artisan('fbs:expire-orphan-payments', ['--dry-run' => true])
            ->expectsOutput('Would expire 1 pending payment(s) and 1 pending share(s) of cancelled bookings.')
            ->assertSuccessful();

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('pending', $share->fresh()->status);
    }

    public function test_the_command_expires_orphans_and_a_second_run_finds_none(): void
    {
        [$payment, $share] = $this->orphan();
        $live = $this->payment($this->bookings()->last(), 'pending');

        $this->artisan('fbs:expire-orphan-payments')
            ->expectsOutput('Expired 1 pending payment(s) and 1 pending share(s) of cancelled bookings.')
            ->assertSuccessful();

        $this->assertSame('expired', $payment->fresh()->status);
        $this->assertSame('expired', $share->fresh()->status);
        $this->assertSame('pending', $live->fresh()->status);

        $this->artisan('fbs:expire-orphan-payments')
            ->expectsOutput('Expired 0 pending payment(s) and 0 pending share(s) of cancelled bookings.')
            ->assertSuccessful();
    }
}
