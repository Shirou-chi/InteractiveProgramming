<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Http\Controllers\CheckoutController;
use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());

        Http::fake([
            '*/api/booking-details*' => Http::response(['status' => 200, 'status_message' => 'Booking Found', 'data' => ['status' => 'confirmed', 'players' => 2]]),
            '*/api/member/eligibility*' => Http::response(['status' => 200, 'status_message' => 'Member Found', 'data' => ['accountStatus' => 'active', 'banned' => false, 'banUntil' => null]]),
        ]);
    }

    private function weekdayBooking(string $role): Booking
    {
        $booking = $this->demoMember()->bookings()->first();
        $booking->update([
            'booking_as' => $role,
            'starts_at' => '2027-01-06 19:00:00',
            'ends_at' => '2027-01-06 20:00:00',
        ]);

        return $booking;
    }

    private function alumniBooking(): Booking
    {
        return $this->weekdayBooking('alumni');
    }

    public function test_student_and_staff_bookings_are_free_and_create_no_payment(): void
    {
        $message = 'Free booking for students and staff, no payment needed';

        foreach (['student', 'staff'] as $role) {
            $booking = $this->weekdayBooking($role);

            $this->get('/checkout?booking=' . $booking->id)
                ->assertOk()
                ->assertSee($message)
                ->assertSee(route('booking.my-bookings'))
                ->assertDontSee('Pay RM')
                ->assertDontSee('Platform fee');

            $this->post('/checkout', ['booking_id' => $booking->id])
                ->assertRedirect(route('payment.checkout', ['booking' => $booking->id]))
                ->assertSessionHas('status', $message);

            $this->assertSame(0, Payment::count());
        }
    }

    public function test_checkout_without_a_booking_skips_free_bookings(): void
    {
        $alumni = $this->demoMember()->bookings()->orderBy('id')->skip(2)->firstOrFail();
        $weekday = now()->next('Monday')->setTime(19, 0);
        $alumni->update(['booking_as' => 'alumni', 'starts_at' => $weekday, 'ends_at' => $weekday->copy()->addHour()]);

        $this->get('/checkout')
            ->assertOk()
            ->assertSee('name="booking_id" value="' . $alumni->id . '"', false)
            ->assertSee('RM17.90');
    }

    public function test_gateway_and_split_refuse_a_zero_amount_payment(): void
    {
        config(['services.stripe.secret' => null]);
        $booking = $this->weekdayBooking('student');
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'pending',
            'subtotal' => 0,
            'discount' => 0,
            'sst' => 0,
            'fee' => 0,
            'amount' => 0,
            'due_at' => now()->addMinutes(15),
        ]);
        $page = route('payment.checkout', ['booking' => $booking->id]);
        $message = 'Free booking for students and staff, no payment needed';

        $this->get('/checkout/gateway?payment=' . $payment->id)->assertRedirect($page)->assertSessionHas('status', $message);
        $this->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card'])->assertRedirect($page)->assertSessionHas('status', $message);
        $this->get('/split/new?payment=' . $payment->id)->assertRedirect($page)->assertSessionHas('status', $message);
        $this->post('/split', ['payment_id' => $payment->id, 'emails' => ['aisyah@student.tarc.edu.my']])->assertRedirect($page)->assertSessionHas('status', $message);

        $this->assertCount(0, $payment->shares()->get());
        $this->assertNull($payment->fresh()->reference);
        $this->assertNull($payment->fresh()->method);
    }

    public function test_alumni_weekday_booking_shows_the_full_breakdown(): void
    {
        $booking = $this->alumniBooking();

        $this->get('/checkout?booking=' . $booking->id)
            ->assertOk()
            ->assertSee('RM15.00')
            ->assertSee('RM0.90')
            ->assertSee('RM2.00')
            ->assertSee('RM17.90');
    }

    public function test_welcome10_takes_ten_percent_off(): void
    {
        $booking = $this->alumniBooking();

        $this->get('/checkout?booking=' . $booking->id . '&promo=WELCOME10')
            ->assertOk()
            ->assertSee('-RM1.50')
            ->assertSee('RM0.81')
            ->assertSee('RM16.31');
    }

    private function addPlayer(Booking $booking, string $name, string $email, string $no): Member
    {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => 'password', 'status' => 'active']);
        $member = Member::create(['user_id' => $user->id, 'member_no' => $no, 'joined_at' => now(), 'email' => $email]);
        BookingParticipant::create(['booking_id' => $booking->id, 'member_id' => $member->user_id]);

        return $member;
    }

    public function test_one_player_booking_shows_no_split_button(): void
    {
        $booking = $this->alumniBooking();

        $this->get('/checkout?booking=' . $booking->id)
            ->assertOk()
            ->assertSee('Pay RM17.90')
            ->assertDontSee('name="split"', false)
            ->assertDontSee('Split the bill');
    }

    public function test_checkout_is_one_page_with_methods_split_and_a_single_pay_button(): void
    {
        $booking = $this->alumniBooking();
        $this->addPlayer($booking, 'Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $this->addPlayer($booking, 'Lim Wei Jie', 'limwj@student.tarc.edu.my', 'M0003');
        $each = number_format(intdiv(1790, 3) / 100, 2);

        $this->get('/checkout?booking=' . $booking->id)
            ->assertOk()
            ->assertSee('action="' . route('payment.gateway.pay') . '"', false)
            ->assertSee('name="method"', false)
            ->assertSee('FPX online banking')
            ->assertSee('Pay RM17.90')
            ->assertSee('name="split"', false)
            ->assertSee('3 players pay RM' . $each . ' each')
            ->assertDontSee("Touch 'n Go")
            ->assertDontSee('<dt class="fw-normal text-body-secondary">Promo</dt>', false)
            ->assertSee('action="' . route('payment.checkout') . '#promo-title"', false);
    }

    public function test_split_button_creates_the_payment_and_opens_the_split_page(): void
    {
        $booking = $this->alumniBooking();

        $this->post('/checkout', ['booking_id' => $booking->id, 'split' => 1])
            ->assertRedirect(route('payment.split-pick', ['payment' => Payment::first()->id]));
    }

    public function test_pay_button_creates_the_payment_from_the_booking_and_comes_back_on_a_stripe_error(): void
    {
        config(['services.stripe.secret' => null]);
        $booking = $this->alumniBooking();

        $this->post('/checkout/gateway', ['booking_id' => $booking->id, 'promo_code' => 'WELCOME10', 'method' => 'card'])
            ->assertRedirect(route('payment.checkout', ['booking' => $booking->id, 'promo' => 'WELCOME10']))
            ->assertSessionHasErrors(['stripe' => CheckoutController::PAYMENT_START_FAILED_MESSAGE]);

        $payment = Payment::first();
        $this->assertSame('16.31', $payment->amount);
        $this->assertSame('pending', $payment->status);
        $this->assertNull($payment->method);
    }

    public function test_pay_without_a_method_asks_for_one(): void
    {
        $booking = $this->alumniBooking();

        $this->post('/checkout/gateway', ['booking_id' => $booking->id])
            ->assertSessionHasErrors(['method' => 'Pick how you want to pay.']);
    }

    public function test_old_gateway_page_redirects_to_the_merged_page(): void
    {
        $booking = $this->alumniBooking();
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'pending',
            'subtotal' => 15.00,
            'discount' => 0,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
            'due_at' => now()->addMinutes(15),
        ]);

        $this->get('/checkout/gateway?payment=' . $payment->id)
            ->assertRedirect(route('payment.checkout', ['booking' => $booking->id]));
    }

    public function test_a_paid_payment_opened_again_goes_to_its_receipt_without_charging(): void
    {
        $booking = $this->alumniBooking();
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'paid',
            'method' => 'card',
            'card_last4' => '4242',
            'subtotal' => 15.00,
            'discount' => 0,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
            'receipt_no' => 'RCP-20261207-00001',
            'paid_at' => now(),
        ]);
        $receipt = route('payment.receipt', ['payment' => $payment->id]);
        $message = 'Already paid. You were not charged again.';

        $this->get('/checkout/gateway?payment=' . $payment->id)->assertRedirect($receipt)->assertSessionHas('status', $message);
        $this->get('/checkout?payment=' . $payment->id)->assertRedirect($receipt)->assertSessionHas('status', $message);
        $this->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card'])->assertRedirect($receipt)->assertSessionHas('status', $message);
        $this->get('/checkout/cancelled?payment_id=' . $payment->id)->assertRedirect($receipt)->assertSessionHas('status', $message);

        $this->followingRedirects()->get('/checkout/gateway?payment=' . $payment->id)->assertOk()->assertSee($message);
    }

    public function test_stripe_cancel_page_offers_pay_now_and_cancel_booking(): void
    {
        $booking = $this->alumniBooking();
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'pending',
            'subtotal' => 15.00,
            'discount' => 0,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
            'due_at' => now()->addMinutes(15),
        ]);

        $this->get('/checkout/cancelled?payment_id=' . $payment->id)
            ->assertOk()
            ->assertSee('Payment cancelled. You have not been charged.')
            ->assertSee('We hold the court for 15 minutes.')
            ->assertSee('Pay now')
            ->assertSee('href="' . route('payment.checkout', ['booking' => $booking->id]) . '"', false)
            ->assertSee('Cancel booking')
            ->assertSee('action="' . route('booking.cancel', ['booking' => $booking->id]) . '"', false);
    }

    public function test_someone_elses_cancel_page_returns_404(): void
    {
        $user = User::create(['name' => 'Other Student', 'email' => 'other@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);
        $other = Member::create(['user_id' => $user->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $user->email]);
        $booking = $this->alumniBooking();
        $booking->update(['member_id' => $other->user_id]);
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'pending',
            'subtotal' => 15.00,
            'discount' => 0,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
        ]);

        $this->get('/checkout/cancelled?payment_id=' . $payment->id)->assertNotFound();
    }

    public function test_applied_promo_says_how_much_it_takes_off_and_can_be_removed(): void
    {
        $booking = $this->alumniBooking();

        $this->get('/checkout?booking=' . $booking->id . '&promo=WELCOME10')
            ->assertOk()
            ->assertSee('WELCOME10 applied, RM1.50 off.')
            ->assertSee('href="' . route('payment.checkout', ['booking' => $booking->id]) . '#promo-title"', false);
    }

    public function test_checkout_with_nothing_to_pay_links_to_my_bookings(): void
    {
        Booking::query()->update(['status' => 'cancelled']);

        $this->get('/checkout')
            ->assertOk()
            ->assertSee('You have no booking waiting for payment.')
            ->assertSee(route('booking.my-bookings'));
    }

    public function test_expired_and_unknown_promo_codes_are_rejected(): void
    {
        $booking = $this->alumniBooking();

        PromoCode::create([
            'code' => 'OLD20',
            'discount_type' => 'percent',
            'discount_value' => 20,
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->subDay(),
        ]);

        foreach (['OLD20', 'NOPE'] as $code) {
            $this->get('/checkout?booking=' . $booking->id . '&promo=' . $code)
                ->assertOk()
                ->assertSee("isn't a valid promo code")
                ->assertSee('aria-invalid="true" aria-describedby="promo-error"', false)
                ->assertSee('RM17.90');
        }
    }

    public function test_store_creates_a_pending_payment_and_goes_back_to_the_pay_page(): void
    {
        $booking = $this->alumniBooking();

        $response = $this->post('/checkout', [
            'booking_id' => $booking->id,
            'promo_code' => 'WELCOME10',
            'amount' => '0.01',
        ]);

        $payment = Payment::first();
        $response->assertRedirect(route('payment.checkout', ['booking' => $booking->id, 'promo' => 'WELCOME10']));

        $this->assertSame(1, Payment::count());
        $this->assertSame('booking', $payment->type);
        $this->assertSame('pending', $payment->status);
        $this->assertSame('15.00', $payment->subtotal);
        $this->assertSame('1.50', $payment->discount);
        $this->assertSame('0.81', $payment->sst);
        $this->assertSame('2.00', $payment->fee);
        $this->assertSame('16.31', $payment->amount);
        $this->assertSame(PromoCode::where('code', 'WELCOME10')->value('id'), $payment->promo_code_id);
        $this->assertTrue($payment->due_at->between(now()->addMinutes(14), now()->addMinutes(16)));
    }

    public function test_posting_twice_reuses_the_pending_payment(): void
    {
        $booking = $this->alumniBooking();

        $this->post('/checkout', ['booking_id' => $booking->id, 'promo_code' => 'WELCOME10']);
        $this->post('/checkout', ['booking_id' => $booking->id]);

        $this->assertSame(1, Payment::count());
        $this->assertSame('17.90', Payment::first()->amount);
        $this->assertNull(Payment::first()->promo_code_id);
    }

    public function test_promo_held_by_an_unexpired_pending_payment_counts_as_used(): void
    {
        $booking = $this->alumniBooking();
        $promo = PromoCode::create([
            'code' => 'ONCE',
            'discount_type' => 'fixed',
            'discount_value' => 1,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'max_uses' => 1,
        ]);
        $other = $this->demoMember()->bookings()->where('id', '!=', $booking->id)->first();
        $held = Payment::create([
            'booking_id' => $other->id,
            'type' => 'booking',
            'status' => 'pending',
            'subtotal' => 15.00,
            'discount' => 1,
            'sst' => 0.84,
            'fee' => 2.00,
            'amount' => 16.84,
            'promo_code_id' => $promo->id,
            'due_at' => now()->addMinutes(10),
        ]);

        $this->post('/checkout', ['booking_id' => $booking->id, 'promo_code' => 'ONCE'])
            ->assertRedirect(route('payment.checkout', ['booking' => $booking->id, 'promo' => 'ONCE']));
        $this->assertSame(0, $booking->payments()->count());

        $held->update(['due_at' => now()->subMinute()]);

        $this->post('/checkout', ['booking_id' => $booking->id, 'promo_code' => 'ONCE']);
        $this->assertSame($promo->id, $booking->payments()->first()->promo_code_id);
    }

    public function test_someone_elses_booking_returns_404(): void
    {
        $user = User::create(['name' => 'Other Student', 'email' => 'other@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);
        $other = Member::create(['user_id' => $user->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $user->email]);

        $booking = $this->alumniBooking();
        $booking->update(['member_id' => $other->user_id]);

        $this->get('/checkout?booking=' . $booking->id)->assertNotFound();
        $this->post('/checkout', ['booking_id' => $booking->id])->assertNotFound();
        $this->assertSame(0, Payment::count());
    }

    public function test_cancelled_booking_returns_404(): void
    {
        $booking = $this->alumniBooking();
        $booking->update(['status' => 'cancelled']);

        $this->post('/checkout', ['booking_id' => $booking->id])->assertNotFound();
        $this->assertSame(0, Payment::count());
    }
}
