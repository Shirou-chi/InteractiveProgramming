<?php

namespace Tests\Feature\M2;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\Closure;
use App\Models\Facility;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\FacilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Stripe\Exception\ApiConnectionException;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Stripe\HttpClient\CurlClient;
use Tests\TestCase;

class ClosureRefundTest extends TestCase
{
    use RefreshDatabase;

    private $stripe;

    private Facility $tennis;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->seed(FacilitySeeder::class);
        Mail::fake();

        $this->tennis = Facility::where('name', 'Tennis')->firstOrFail();
        $this->member = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();
        $admin = User::where('email', 'admin@tarc.edu.my')->firstOrFail();
        $this->actingAs($admin);

        $this->fakeStripe([]);
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);

        parent::tearDown();
    }

    private function fakeStripe(array $sessions): void
    {
        config(['services.stripe.secret' => 'sk_test_fake']);

        $this->stripe = new class($sessions) implements ClientInterface {
            public $calls = [];

            public function __construct(private array $sessions)
            {
            }

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $path = parse_url($absUrl, PHP_URL_PATH);
                $this->calls[] = [$method, $path, $params];

                if (preg_match('#^/v1/checkout/sessions/([^/]+)(/expire)?$#', $path, $match)) {
                    if (($this->sessions[$match[1]] ?? null) === 'down') {
                        throw new ApiConnectionException('Stripe is down');
                    }

                    $session = ['id' => $match[1], 'object' => 'checkout.session'] + ($this->sessions[$match[1]] ?? ['status' => 'expired', 'payment_status' => 'unpaid']);

                    if (isset($match[2])) {
                        $session['status'] = 'expired';
                    }

                    return [json_encode($session), 200, []];
                }

                if ($params['payment_intent'] === 'pi_fail') {
                    throw new \RuntimeException('Stripe is down');
                }

                return [json_encode(['id' => 're_' . count($this->calls), 'object' => 'refund', 'status' => 'succeeded']), 200, []];
            }

            public function paths($method)
            {
                return collect($this->calls)->where(0, $method)->pluck(1)->all();
            }

            public function refunded()
            {
                return collect($this->calls)->where(1, '/v1/refunds')->pluck('2.payment_intent')->all();
            }
        };

        ApiRequestor::setHttpClient($this->stripe);
    }

    private function booking(string $unit, int $hour, string $status = 'confirmed'): Booking
    {
        $startsAt = today()->addDays(2)->setTime($hour, 0);

        return Booking::create([
            'member_id' => $this->member->id,
            'unit_id' => $this->tennis->units()->where('name', $unit)->value('id'),
            'booking_as' => 'alumni',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'status' => $status,
            'qr_token' => Str::random(32),
        ]);
    }

    private function payment(Booking $booking, string $status, ?string $reference, string $method = 'card'): Payment
    {
        return Payment::create(['booking_id' => $booking->id, 'type' => 'booking', 'status' => $status, 'subtotal' => 20, 'discount' => 0, 'sst' => 1.20, 'fee' => 2, 'amount' => 23.20, 'method' => $method, 'reference' => $reference, 'paid_at' => $status === 'paid' ? now() : null]);
    }

    private function close()
    {
        return $this->post('/admin/closures', [
            'facility_id' => $this->tennis->id,
            'reason' => 'Court resurfacing',
            'starts_at' => today()->addDays(2)->setTime(8, 0)->format('Y-m-d\TH:i'),
            'ends_at' => today()->addDays(2)->setTime(22, 0)->format('Y-m-d\TH:i'),
        ]);
    }

    public function test_a_failed_refund_keeps_the_closure_and_the_other_refunds(): void
    {
        $failing = $this->booking('Court 1', 10);
        $this->payment($failing, 'paid', 'pi_fail');
        $working = $this->booking('Court 2', 11);
        $this->payment($working, 'paid', 'pi_ok');

        $this->close()->assertSessionHas('status', 'Closure added. 2 bookings cancelled, 1 refund started, 1 refund failed.');

        $this->assertSame($this->tennis->units()->count(), Closure::count());
        $this->assertSame('cancelled', $failing->fresh()->status);
        $this->assertSame('cancelled', $working->fresh()->status);
        $this->assertSame(['pi_fail', 'pi_ok'], $this->stripe->refunded());
        $this->assertSame('refunded', $working->payments()->first()->status);
        $this->assertSame('approved', Refund::sole()->status);
    }

    public function test_open_checkout_sessions_are_expired_and_a_finished_one_is_refunded(): void
    {
        $open = $this->booking('Court 1', 10, 'pending');
        $openPayment = $this->payment($open, 'pending', 'cs_open');
        $finished = $this->booking('Court 2', 10, 'pending');
        $finishedPayment = $this->payment($finished, 'pending', 'cs_done');
        $this->fakeStripe([
            'cs_open' => ['status' => 'open', 'payment_status' => 'unpaid'],
            'cs_done' => ['status' => 'complete', 'payment_status' => 'paid', 'payment_intent' => 'pi_done'],
        ]);

        $this->close()->assertSessionHas('status', 'Closure added. 2 bookings cancelled, 1 refund started.');

        $this->assertContains('/v1/checkout/sessions/cs_open/expire', $this->stripe->paths('post'));
        $this->assertNotContains('/v1/checkout/sessions/cs_done/expire', $this->stripe->paths('post'));
        $this->assertSame('cancelled', $openPayment->fresh()->status);
        $this->assertSame(['pi_done'], $this->stripe->refunded());
        $this->assertSame('refunded', $finishedPayment->fresh()->status);
        $this->assertSame($finishedPayment->id, Refund::sole()->payment_id);
    }

    public function test_stale_pending_split_with_a_paid_share_is_cancelled_and_refunded(): void
    {
        $split = $this->booking('Court 1', 10, 'pending');
        Booking::whereKey($split->id)->update(['created_at' => now()->subHour()]);
        $payment = $this->payment($split, 'pending', 'cs_old', 'split');
        $paidShare = $payment->shares()->create(['member_id' => $this->member->id, 'amount' => 11.60, 'status' => 'paid', 'reference' => 'pi_share']);
        $openShare = $payment->shares()->create(['member_id' => $this->member->id, 'amount' => 11.60, 'status' => 'pending', 'reference' => 'cs_share']);
        $abandoned = $this->booking('Court 2', 10, 'pending');
        Booking::whereKey($abandoned->id)->update(['created_at' => now()->subHour()]);
        $this->fakeStripe(['cs_share' => ['status' => 'open', 'payment_status' => 'unpaid']]);

        $this->close()->assertSessionHas('status', 'Closure added. 1 booking cancelled, 1 refund started.');

        $this->assertSame('cancelled', $split->fresh()->status);
        $this->assertSame('pending', $abandoned->fresh()->status);
        $this->assertContains('/v1/checkout/sessions/cs_share/expire', $this->stripe->paths('post'));
        $this->assertSame(['pi_share'], $this->stripe->refunded());
        $this->assertSame('refunded', $paidShare->fresh()->status);
        $this->assertSame('expired', $openShare->fresh()->status);
        $this->assertSame('refunded', $payment->fresh()->status);
    }

    public function test_a_checkout_error_still_refunds_the_paid_shares(): void
    {
        $split = $this->booking('Court 1', 10, 'pending');
        $payment = $this->payment($split, 'pending', 'cs_old', 'split');
        $paidShare = $payment->shares()->create(['member_id' => $this->member->id, 'amount' => 11.60, 'status' => 'paid', 'reference' => 'pi_share']);
        $payment->shares()->create(['member_id' => $this->member->id, 'amount' => 11.60, 'status' => 'pending', 'reference' => 'cs_down']);
        $this->fakeStripe(['cs_down' => 'down']);

        $this->close()->assertSessionHas('status', 'Closure added. 1 booking cancelled, 1 refund started.');

        $this->assertSame('cancelled', $split->fresh()->status);
        $this->assertSame(['pi_share'], $this->stripe->refunded());
        $this->assertSame('refunded', $paidShare->fresh()->status);
    }

    public function test_stripe_calls_from_a_closure_time_out_after_ten_seconds(): void
    {
        CurlClient::instance()->setTimeout(CurlClient::DEFAULT_TIMEOUT);

        $this->close()->assertSessionHasNoErrors();

        $this->assertSame(10, CurlClient::instance()->getTimeout());
    }

    public function test_the_same_closure_submitted_twice_is_saved_and_refunded_once(): void
    {
        $booking = $this->booking('Court 1', 10);
        $this->payment($booking, 'paid', 'pi_ok');

        $this->close()->assertSessionHas('status', 'Closure added. 1 booking cancelled, 1 refund started.');
        $this->close()->assertSessionHas('status', 'This closure already exists.');

        $this->assertSame($this->tennis->units()->count(), Closure::count());
        $this->assertSame(['pi_ok'], $this->stripe->refunded());
        $this->assertSame(1, Refund::count());
    }
}
