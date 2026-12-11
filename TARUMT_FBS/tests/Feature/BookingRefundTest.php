<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class BookingRefundTest extends TestCase
{
    use RefreshDatabase;

    private $stripe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-07 10:00:00');
        $this->seed(DemoSeeder::class);
        Mail::fake();
        config(['services.stripe.secret' => 'sk_test_fake']);
        $this->fakeStripe(200);
        $this->actingAs(User::where('email', 'demo.alumni@example.com')->first());
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);

        parent::tearDown();
    }

    private function fakeStripe($status)
    {
        $this->stripe = new class($status) implements ClientInterface {
            public $calls = [];

            public $status;

            public function __construct($status)
            {
                $this->status = $status;
            }

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->calls[] = $params;

                if ($this->status !== 200) {
                    return [json_encode(['error' => ['type' => 'invalid_request_error', 'message' => 'No such payment_intent']]), $this->status, []];
                }

                return [json_encode(['id' => 're_test_1', 'object' => 'refund', 'status' => 'succeeded']), 200, []];
            }
        };

        ApiRequestor::setHttpClient($this->stripe);
    }

    private function booking(string $status = 'confirmed'): Booking
    {
        return Booking::create([
            'member_id' => auth()->id(),
            'unit_id' => Unit::where('name', 'Court 3')->first()->id,
            'booking_as' => 'alumni',
            'starts_at' => '2026-12-09 09:00:00',
            'ends_at' => '2026-12-09 10:00:00',
            'status' => $status,
            'qr_token' => Str::random(32),
        ]);
    }

    private function payment(Booking $booking, string $status = 'paid'): Payment
    {
        return Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => $status,
            'subtotal' => 15.00,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
            'method' => 'card',
            'reference' => 'pi_test_123',
            'paid_at' => $status === 'paid' ? now() : null,
        ]);
    }

    public function test_my_bookings_says_cancel_and_refund_only_for_a_paid_booking(): void
    {
        $booking = $this->booking();

        $this->get('/bookings')
            ->assertOk()
            ->assertSee('>Cancel</button>', false)
            ->assertDontSee('Cancel and refund')
            ->assertDontSee('goes back to your card');

        $this->payment($booking);

        $this->get('/bookings')
            ->assertOk()
            ->assertSee('Cancel and refund')
            ->assertSee('RM17.90 goes back to your card.');
    }

    public function test_my_bookings_shows_only_the_bookers_share_for_a_split_payment(): void
    {
        $booking = $this->booking();
        $payment = $this->payment($booking);
        $friend = User::where('email', 'demo@student.tarc.edu.my')->first();
        $payment->shares()->create(['member_id' => auth()->id(), 'amount' => 10.00, 'status' => 'paid']);
        $payment->shares()->create(['member_id' => $friend->id, 'amount' => 7.90, 'status' => 'paid']);

        $this->get('/bookings')
            ->assertOk()
            ->assertSee('RM10.00 (your share) goes back to your card.')
            ->assertSee("Each player's share goes back to the card they paid with.")
            ->assertDontSee('RM17.90');
    }

    public function test_cancelling_a_paid_booking_refunds_it(): void
    {
        $booking = $this->booking();
        $payment = $this->payment($booking);

        $this->followingRedirects()->post('/bookings/' . $booking->id . '/cancel')
            ->assertOk()
            ->assertSee('Your payment is being refunded to your original payment method.');

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertCount(1, $this->stripe->calls);
        $this->assertSame('pi_test_123', $this->stripe->calls[0]['payment_intent']);
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame('approved', Refund::sole()->status);
    }

    public function test_failed_refund_still_cancels_and_leaves_a_refund_to_review(): void
    {
        $this->fakeStripe(400);
        $booking = $this->booking();
        $payment = $this->payment($booking);

        $this->followingRedirects()->post('/bookings/' . $booking->id . '/cancel')
            ->assertOk()
            ->assertSee('We could not refund you automatically. The Sports Office will review your refund.');

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('pending', Refund::sole()->status);
    }

    public function test_booking_already_cancelled_by_a_closure_is_not_refunded_again(): void
    {
        $booking = $this->booking('cancelled');
        $payment = $this->payment($booking);
        $payment->update(['status' => 'refunded']);
        Refund::create(['payment_id' => $payment->id, 'amount' => 17.90, 'reason' => 'Automatic: Facility closed: flood', 'status' => 'approved', 'requested_at' => now()]);

        $this->post('/bookings/' . $booking->id . '/cancel')->assertSessionHasErrors('booking');

        $this->assertCount(0, $this->stripe->calls);
        $this->assertSame(1, Refund::count());
    }

    public function test_cancelling_twice_refunds_once(): void
    {
        $booking = $this->booking();
        $this->payment($booking);

        $this->post('/bookings/' . $booking->id . '/cancel')->assertRedirect(route('booking.my-bookings'));
        $this->post('/bookings/' . $booking->id . '/cancel')->assertSessionHasErrors('booking');

        $this->assertCount(1, $this->stripe->calls);
        $this->assertSame(1, Refund::count());
    }

    public function test_booking_cancelled_by_another_request_after_loading_is_not_refunded(): void
    {
        $booking = $this->booking();
        $this->payment($booking);
        $done = false;

        Booking::retrieved(function () use ($booking, &$done) {
            if (! $done) {
                $done = true;
                DB::table('bookings')->where('id', $booking->id)->update(['status' => 'cancelled']);
            }
        });

        $this->post('/bookings/' . $booking->id . '/cancel')->assertSessionHasErrors('booking');

        $this->assertCount(0, $this->stripe->calls);
        $this->assertSame(0, Refund::count());
    }

    public function test_unpaid_booking_cancel_does_not_refund(): void
    {
        $booking = $this->booking('pending');
        $this->payment($booking, 'pending');

        $this->followingRedirects()->post('/bookings/' . $booking->id . '/cancel')
            ->assertOk()
            ->assertSee('Booking cancelled.')
            ->assertDontSee('refunded')->assertDontSee('could not refund');

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertCount(0, $this->stripe->calls);
        $this->assertSame(0, Refund::count());
    }

    public function test_free_booking_cancel_does_not_refund(): void
    {
        $booking = $this->booking();

        $this->post('/bookings/' . $booking->id . '/cancel')->assertRedirect(route('booking.my-bookings'));

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertCount(0, $this->stripe->calls);
        $this->assertSame(0, Refund::count());
    }
}
