<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Price;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class EventPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());
        $this->travelTo('2026-12-07 10:00:00');
    }

    private function event(string $startsAt = '2027-01-06 09:00:00', string $endsAt = '2027-01-06 13:00:00'): Booking
    {
        return Booking::create([
            'member_id' => $this->demoMember()->user_id,
            'approved_by' => $this->demoAdmin()->user_id,
            'unit_id' => Booking::first()->unit_id,
            'booking_as' => 'alumni',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'confirmed',
            'purpose' => 'Club tournament',
            'qr_token' => Str::random(32),
        ]);
    }

    private function parts(Booking $booking): array
    {
        return [
            $booking->payments()->where('type', 'deposit')->first(),
            $booking->payments()->where('type', 'balance')->first(),
        ];
    }

    public function test_first_visit_splits_the_full_price_in_two(): void
    {
        $booking = $this->event();

        $this->get('/events/payment?booking=' . $booking->id)
            ->assertOk()
            ->assertSee('Pay for Club tournament')
            ->assertSee('RM65.60')
            ->assertSee('Pay deposit RM32.80')
            ->assertDontSee('Pay balance');

        $this->assertSame(2, $booking->payments()->count());
        [$deposit, $balance] = $this->parts($booking);

        $this->assertSame('30.00', $deposit->subtotal);
        $this->assertSame('1.80', $deposit->sst);
        $this->assertSame('1.00', $deposit->fee);
        $this->assertSame('32.80', $deposit->amount);
        $this->assertSame('32.80', $balance->amount);
        $this->assertSame('pending', $deposit->status);
        $this->assertSame('pending', $balance->status);
        $this->assertSame('2026-12-21 10:00:00', $deposit->due_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-30 09:00:00', $balance->due_at->format('Y-m-d H:i:s'));

        $this->get('/events/payment?booking=' . $booking->id)->assertOk();
        $this->assertSame(2, $booking->payments()->count());
    }

    public function test_one_due_line_when_deposit_and_balance_are_due_together(): void
    {
        $booking = $this->event('2026-12-10 09:00:00', '2026-12-10 10:00:00');

        $response = $this->get('/events/payment?booking=' . $booking->id)->assertOk();
        [$deposit, $balance] = $this->parts($booking);

        $this->assertSame($deposit->due_at->format('Y-m-d H:i'), $balance->due_at->format('Y-m-d H:i'));
        $this->assertSame(1, substr_count($response->getContent(), 'Due ' . $deposit->due_at->format('D j M, H:i')));
        $response->assertSee('both due then');
    }

    public function test_student_event_pays_the_highest_rate(): void
    {
        $booking = $this->event();
        $booking->update(['booking_as' => 'student']);

        $this->get('/events/payment?booking=' . $booking->id)
            ->assertOk()
            ->assertSee('RM65.60')
            ->assertSee('Pay deposit RM32.80');
        [$deposit, $balance] = $this->parts($booking);

        $this->assertSame('30.00', $deposit->subtotal);
        $this->assertSame('1.80', $deposit->sst);
        $this->assertSame('1.00', $deposit->fee);
        $this->assertSame('32.80', $deposit->amount);
        $this->assertSame('30.00', $balance->subtotal);
        $this->assertSame('32.80', $balance->amount);
        $this->assertSame(6560, (int) round($deposit->amount * 100) + (int) round($balance->amount * 100));
    }

    public function test_odd_cents_still_add_up_to_the_full_amount(): void
    {
        Price::where('role', 'alumni')->where('day_type', 'weekday')->update(['amount' => 15.75]);
        $booking = $this->event('2027-01-06 09:00:00', '2027-01-06 10:00:00');

        $this->get('/events/payment?booking=' . $booking->id)->assertOk();
        [$deposit, $balance] = $this->parts($booking);

        $this->assertSame('7.88', $deposit->subtotal);
        $this->assertSame('0.48', $deposit->sst);
        $this->assertSame('9.36', $deposit->amount);
        $this->assertSame('7.87', $balance->subtotal);
        $this->assertSame('0.47', $balance->sst);
        $this->assertSame('9.34', $balance->amount);

        foreach (['subtotal' => 1575, 'sst' => 95, 'fee' => 200, 'amount' => 1870] as $field => $sen) {
            $this->assertSame($sen, (int) round($deposit->$field * 100) + (int) round($balance->$field * 100));
        }

        foreach ([$deposit, $balance] as $part) {
            $lines = (int) round($part->subtotal * 100) - (int) round($part->discount * 100) + (int) round($part->sst * 100) + (int) round($part->fee * 100);
            $this->assertSame((int) round($part->amount * 100), $lines);
        }
    }

    public function test_deposit_deadline_never_passes_the_balance_deadline(): void
    {
        $booking = $this->event('2026-12-16 09:00:00', '2026-12-16 13:00:00');

        $this->get('/events/payment?booking=' . $booking->id)->assertOk();
        [$deposit, $balance] = $this->parts($booking);

        $this->assertSame('2026-12-09 09:00:00', $deposit->due_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-09 09:00:00', $balance->due_at->format('Y-m-d H:i:s'));
    }

    public function test_late_page_visit_counts_from_approval_and_still_gives_a_day(): void
    {
        $this->travelTo('2026-11-01 10:00:00');
        $booking = $this->event();
        $this->travelTo('2026-12-07 10:00:00');

        $this->get('/events/payment?booking=' . $booking->id)
            ->assertOk()
            ->assertDontSee('approved Sun 1 Nov')
            ->assertDontSee('request approved');
        [$deposit, $balance] = $this->parts($booking);

        $this->assertSame('2026-12-08 10:00:00', $deposit->due_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-30 09:00:00', $balance->due_at->format('Y-m-d H:i:s'));
    }

    public function test_late_approval_still_gets_a_day_to_pay(): void
    {
        $booking = $this->event('2026-12-10 09:00:00', '2026-12-10 13:00:00');

        $this->get('/events/payment?booking=' . $booking->id)->assertOk()->assertSee('Pay deposit');
        [$deposit, $balance] = $this->parts($booking);

        $this->assertSame('2026-12-08 10:00:00', $deposit->due_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-08 10:00:00', $balance->due_at->format('Y-m-d H:i:s'));
    }

    public function test_refunded_or_cancelled_parts_show_their_status_and_cannot_be_paid(): void
    {
        $booking = $this->event();
        $this->get('/events/payment?booking=' . $booking->id);
        [$deposit, $balance] = $this->parts($booking);

        $deposit->update(['status' => 'refunded']);
        $balance->update(['status' => 'cancelled']);
        $this->travelTo('2027-01-02 10:00:00');

        $this->get('/events/payment?booking=' . $booking->id)
            ->assertOk()
            ->assertSee('Refunded')
            ->assertSee('Cancelled')
            ->assertDontSee('Due in')
            ->assertDontSee('Overdue')
            ->assertDontSee('Reminder:')
            ->assertDontSee('Pay deposit')
            ->assertDontSee('Pay balance');
        $this->get('/checkout/gateway?payment=' . $deposit->id)->assertNotFound();
        $this->get('/checkout/gateway?payment=' . $balance->id)->assertNotFound();
    }

    public function test_balance_is_payable_only_after_the_deposit(): void
    {
        $booking = $this->event();
        $this->get('/events/payment?booking=' . $booking->id);
        [$deposit, $balance] = $this->parts($booking);

        $this->get('/checkout/gateway?payment=' . $balance->id)
            ->assertRedirect(route('payment.event-deposit', ['booking' => $booking->id]))
            ->assertSessionHas('warning', 'Please pay the deposit first.');
        $this->post('/checkout/gateway', ['payment_id' => $balance->id, 'method' => 'card'])
            ->assertRedirect(route('payment.event-deposit', ['booking' => $booking->id]));
        $this->get('/checkout/gateway?payment=' . $deposit->id)->assertRedirect(route('payment.checkout', ['payment' => $deposit->id]));
        $this->get('/checkout?payment=' . $deposit->id)
            ->assertOk()
            ->assertSee('Pay the deposit')
            ->assertSee('Deposit to pay')
            ->assertSee('Pay RM32.80')
            ->assertSee('name="method"', false)
            ->assertSee('name="payment_id" value="' . $deposit->id . '"', false);

        $deposit->update(['status' => 'paid', 'paid_at' => now()]);

        $this->get('/events/payment?booking=' . $booking->id)
            ->assertSee('Pay balance RM32.80')
            ->assertDontSee('Pay deposit');
        $this->get('/checkout?payment=' . $balance->id)->assertOk()->assertSee('Pay the balance')->assertSee('Balance to pay');
    }

    public function test_overdue_part_sends_the_member_back_with_a_message(): void
    {
        $booking = $this->event();
        $this->get('/events/payment?booking=' . $booking->id);
        [$deposit] = $this->parts($booking);

        $this->travelTo('2026-12-22 10:00:00');

        $this->get('/events/payment?booking=' . $booking->id)->assertSee('Overdue')->assertDontSee('Pay deposit');
        $this->get('/checkout/gateway?payment=' . $deposit->id)
            ->assertRedirect(route('payment.event-deposit', ['booking' => $booking->id]))
            ->assertSessionHas('error', 'This part is overdue. Please contact the sports office.');
        $this->post('/checkout/gateway', ['payment_id' => $deposit->id, 'method' => 'card'])
            ->assertSessionHas('error', 'This part is overdue. Please contact the sports office.');
    }

    public function test_reminder_shows_when_a_part_is_due_within_three_days(): void
    {
        $booking = $this->event();

        $this->get('/events/payment?booking=' . $booking->id)->assertDontSee('Reminder:');

        $this->travelTo('2026-12-19 10:00:00');

        $this->get('/events/payment?booking=' . $booking->id)->assertSee('Reminder: your deposit (50%) of RM32.80');
    }

    public function test_normal_checkout_refuses_event_bookings(): void
    {
        $booking = $this->event();
        $page = route('payment.event-deposit', ['booking' => $booking->id]);

        $this->get('/checkout?booking=' . $booking->id)->assertRedirect($page);
        $this->post('/checkout', ['booking_id' => $booking->id])->assertRedirect($page);
        $this->assertSame(0, Payment::where('type', 'booking')->count());
    }

    public function test_unapproved_event_waits_for_admin_approval(): void
    {
        $booking = $this->event();
        $booking->update(['approved_by' => null]);
        $page = route('payment.event-deposit', ['booking' => $booking->id]);

        $this->get('/checkout?booking=' . $booking->id)->assertRedirect($page);
        $this->post('/checkout', ['booking_id' => $booking->id])->assertRedirect($page);
        $this->get($page)
            ->assertOk()
            ->assertSee('Waiting for admin approval')
            ->assertDontSee('Pay deposit');
        $this->assertSame(0, $booking->payments()->count());
    }

    public function test_event_payments_cannot_be_split(): void
    {
        $booking = $this->event();
        $this->get('/events/payment?booking=' . $booking->id);
        [$deposit, $balance] = $this->parts($booking);

        foreach ([$deposit, $balance] as $payment) {
            $this->get('/split/new?payment=' . $payment->id)->assertNotFound();
            $this->post('/split', ['payment_id' => $payment->id, 'emails' => ['aisyah@student.tarc.edu.my']])->assertNotFound();
            $this->assertCount(0, $payment->shares()->get());
        }
    }

    public function test_non_event_and_other_members_bookings_return_404(): void
    {
        $normal = $this->demoMember()->bookings()->whereNull('approved_by')->first();
        $this->get('/events/payment?booking=' . $normal->id)->assertNotFound();
        $this->get('/events/payment')->assertNotFound();

        $user = User::create(['name' => 'Other Student', 'email' => 'other@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);
        $other = Member::create(['user_id' => $user->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $user->email]);
        $booking = $this->event();
        $booking->update(['member_id' => $other->user_id]);

        $this->get('/events/payment?booking=' . $booking->id)->assertNotFound();
        $this->assertSame(0, $booking->payments()->count());

        $cancelled = $this->event();
        $cancelled->update(['status' => 'cancelled']);
        $this->get('/events/payment?booking=' . $cancelled->id)->assertNotFound();
    }

    public function test_deposit_success_page_says_when_the_balance_is_due(): void
    {
        $booking = $this->event();
        $this->get('/events/payment?booking=' . $booking->id);
        [$deposit, $balance] = $this->parts($booking);
        $deposit->update(['status' => 'paid', 'method' => 'card', 'card_last4' => '4242', 'receipt_no' => 'RCP-20261207-00005', 'paid_at' => now()]);

        $this->view('payment.success', ['payment' => $deposit->fresh()])
            ->assertSee('Deposit paid. RM32.80 balance due ' . $balance->due_at->format('D j M') . '.')
            ->assertSee('Pay balance')
            ->assertSee(route('payment.checkout', ['payment' => $balance->id]));
    }
}
