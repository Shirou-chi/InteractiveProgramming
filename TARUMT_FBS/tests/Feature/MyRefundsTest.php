<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MyRefundsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());
    }

    private function paidPayment(): Payment
    {
        $booking = $this->demoMember()->bookings()->first();

        return Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'paid',
            'subtotal' => 15.00,
            'discount' => 0,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
            'method' => 'card',
            'receipt_no' => 'RCP-20261207-00001',
            'paid_at' => now(),
        ]);
    }

    private function refundFor(Payment $payment, string $status): Refund
    {
        return Refund::create([
            'payment_id' => $payment->id,
            'amount' => $payment->amount,
            'reason' => 'Court was flooded',
            'status' => $status,
            'requested_at' => now(),
        ]);
    }

    public function test_member_sees_own_refund_with_status_badge(): void
    {
        $payment = $this->paidPayment();
        $this->refundFor($payment, 'pending');

        $this->get('/payments/refunds')
            ->assertOk()
            ->assertSee('RM17.90')
            ->assertSee('pill-warning', false)
            ->assertSee('Pending');

        Refund::query()->update(['status' => 'approved']);

        $this->get('/payments/refunds')
            ->assertSee('pill-success', false)
            ->assertSee('Refunded ' . now()->format('j M Y'));

        Refund::query()->update(['status' => 'rejected']);

        $this->get('/payments/refunds')
            ->assertSee('pill-danger', false)
            ->assertSee('Rejected');
    }

    public function test_member_does_not_see_another_members_refund(): void
    {
        $payment = $this->paidPayment();
        $this->refundFor($payment, 'pending');

        $user = User::create(['name' => 'Other Student', 'email' => 'other@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);
        Member::create(['user_id' => $user->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $user->email]);
        $payment->booking->update(['member_id' => $user->id]);

        $this->get('/payments/refunds')
            ->assertOk()
            ->assertDontSee('RM17.90')
            ->assertSee('No refunds yet');
    }

    public function test_empty_state_links_to_my_payments(): void
    {
        $this->get('/payments/refunds')
            ->assertOk()
            ->assertSee('No refunds yet')
            ->assertSee(route('payment.history'));
    }

    public function test_guest_is_sent_to_login(): void
    {
        auth()->logout();

        $this->get('/payments/refunds')->assertRedirect(route('login'));
    }
}
