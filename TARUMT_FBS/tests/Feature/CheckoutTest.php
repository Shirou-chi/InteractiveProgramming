<?php

namespace Tests\Feature;

use App\Models\Booking;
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

        Http::fake([
            '*/api/stub/booking-details*' => Http::response(['status' => 200, 'status_message' => 'Booking Found', 'data' => ['status' => 'confirmed', 'players' => 2]]),
            '*/api/stub/member-eligibility*' => Http::response(['status' => 200, 'status_message' => 'Member Found', 'data' => ['accountStatus' => 'active', 'banned' => false, 'banUntil' => null]]),
        ]);
    }

    private function alumniBooking(): Booking
    {
        $booking = Member::current()->bookings()->first();
        $booking->update([
            'booking_as' => 'alumni',
            'starts_at' => '2027-01-06 19:00:00',
            'ends_at' => '2027-01-06 20:00:00',
        ]);

        return $booking;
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
                ->assertSee('RM17.90');
        }
    }

    public function test_store_creates_a_pending_payment_and_goes_to_the_gateway(): void
    {
        $booking = $this->alumniBooking();

        $response = $this->post('/checkout', [
            'booking_id' => $booking->id,
            'promo_code' => 'WELCOME10',
            'amount' => '0.01',
        ]);

        $payment = Payment::first();
        $response->assertRedirect('/checkout/gateway?payment=' . $payment->id);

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
