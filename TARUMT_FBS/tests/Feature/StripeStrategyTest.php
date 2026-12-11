<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Http\Controllers\CheckoutController;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Member;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\Refund;
use App\Models\Unit;
use App\Models\User;
use App\Services\BookingRules;
use App\Strategies\PaymentContext;
use App\Strategies\PaymentStrategy;
use App\Strategies\StripeCardPayment;
use App\Strategies\StripeFpxPayment;
use App\Strategies\StripeGrabPayPayment;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class StripeStrategyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());
        config(['services.stripe.key' => null, 'services.stripe.secret' => null]);

        Http::fake([
            '*/api/booking-details*' => Http::response(['status' => 200, 'status_message' => 'Booking Found', 'data' => ['status' => 'confirmed', 'players' => 2]]),
            '*/api/member/eligibility*' => Http::response(['status' => 200, 'status_message' => 'Member Found', 'data' => ['accountStatus' => 'active', 'banned' => false, 'banUntil' => null]]),
        ]);
    }

    private function pendingPayment(): Payment
    {
        $booking = $this->demoMember()->bookings()->first();
        $booking->update(['booking_as' => 'alumni']);

        return Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'pending',
            'subtotal' => 15.00,
            'discount' => 0,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
        ]);
    }

    private function fakePaidSession(Payment $payment)
    {
        $payment->update(['reference' => 'cs_test_paid']);
        config(['services.stripe.secret' => 'sk_test_fake']);

        $session = [
            'id' => 'cs_test_paid',
            'object' => 'checkout.session',
            'payment_status' => 'paid',
            'amount_total' => 1790,
            'metadata' => ['payment_id' => (string) $payment->id],
            'payment_intent' => [
                'id' => 'pi_test_paid',
                'object' => 'payment_intent',
                'latest_charge' => [
                    'id' => 'ch_test_paid',
                    'object' => 'charge',
                    'payment_method_details' => ['type' => 'card', 'card' => ['last4' => '4242']],
                ],
            ],
        ];

        $client = new class($session) implements ClientInterface {
            public int $refundCalls = 0;

            public function __construct(private array $session)
            {
            }

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                if (str_contains($absUrl, '/v1/refunds')) {
                    $this->refundCalls++;
                }

                return [json_encode($this->session), 200, []];
            }
        };

        ApiRequestor::setHttpClient($client);

        return $client;
    }

    private function takeTheSlot(Booking $booking): void
    {
        $other = User::create(['name' => 'Other Student', 'email' => 'other@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);
        $otherMember = Member::create(['user_id' => $other->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $other->email]);

        Booking::create([
            'member_id' => $otherMember->user_id,
            'unit_id' => $booking->unit_id,
            'booking_as' => 'alumni',
            'starts_at' => $booking->starts_at,
            'ends_at' => $booking->ends_at,
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ]);
    }

    public function test_context_runs_whichever_strategy_it_holds(): void
    {
        $payment = $this->pendingPayment();

        $first = new class implements PaymentStrategy {
            public function pay(float $amount, string $name, array $metadata)
            {
                return 'https://pay.test/first/' . $metadata['payment_id'] . '/' . $amount;
            }
        };

        $second = new class implements PaymentStrategy {
            public function pay(float $amount, string $name, array $metadata)
            {
                return 'https://pay.test/second/' . $metadata['payment_id'] . '/' . $amount;
            }
        };

        $context = new PaymentContext($first);
        $this->assertSame('https://pay.test/first/' . $payment->id . '/17.9', $context->executePayment((float) $payment->amount, 'Booking #' . $payment->booking_id, ['payment_id' => $payment->id]));

        $context->setStrategy($second);
        $this->assertSame('https://pay.test/second/' . $payment->id . '/17.9', $context->executePayment((float) $payment->amount, 'Booking #' . $payment->booking_id, ['payment_id' => $payment->id]));
    }

    public function test_controller_maps_each_method_to_its_strategy(): void
    {
        $controller = new CheckoutController();

        $this->assertInstanceOf(StripeCardPayment::class, $controller->strategyFor('card'));
        $this->assertInstanceOf(StripeFpxPayment::class, $controller->strategyFor('fpx'));
        $this->assertInstanceOf(StripeGrabPayPayment::class, $controller->strategyFor('grabpay'));
    }

    public function test_gateway_shows_the_pending_amount(): void
    {
        $payment = $this->pendingPayment();
        $payment->booking->update(['starts_at' => '2027-01-06 19:00:00', 'ends_at' => '2027-01-06 20:00:00']);

        $this->followingRedirects()
            ->get('/checkout/gateway?payment=' . $payment->id)
            ->assertOk()
            ->assertSee('RM17.90')
            ->assertSee('GrabPay');
    }

    public function test_paying_without_stripe_keys_shows_an_error(): void
    {
        $payment = $this->pendingPayment();

        $this->from('/checkout/gateway?payment=' . $payment->id)
            ->followingRedirects()
            ->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card'])
            ->assertOk()
            ->assertSee(CheckoutController::PAYMENT_START_FAILED_MESSAGE)
            ->assertDontSee('STRIPE_KEY');

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertNull($payment->fresh()->method);
    }

    public function test_stripe_error_shows_a_plain_message_and_logs_the_detail(): void
    {
        $payment = $this->pendingPayment();
        config(['services.stripe.secret' => 'sk_test_fake']);
        Log::spy();

        ApiRequestor::setHttpClient(new class implements ClientInterface {
            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                return [json_encode(['error' => ['type' => 'invalid_request_error', 'message' => 'Invalid API Key provided']]), 401, []];
            }
        });

        try {
            $this->from('/checkout/gateway?payment=' . $payment->id)
                ->followingRedirects()
                ->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card'])
                ->assertOk()
                ->assertSee(CheckoutController::PAYMENT_START_FAILED_MESSAGE)
                ->assertDontSee('Invalid API Key');
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        Log::shouldHaveReceived('warning')->withArgs(function ($message) {
            return str_contains($message, 'Invalid API Key provided');
        })->once();
        $this->assertNull($payment->fresh()->reference);
    }

    public function test_invalid_method_is_rejected(): void
    {
        $payment = $this->pendingPayment();

        $this->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'paypal'])
            ->assertSessionHasErrors('method');

        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_someone_elses_payment_returns_404(): void
    {
        $user = User::create(['name' => 'Other Student', 'email' => 'other@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);
        $other = Member::create(['user_id' => $user->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $user->email]);

        $payment = $this->pendingPayment();
        $payment->booking->update(['member_id' => $other->user_id]);

        $this->get('/checkout/gateway?payment=' . $payment->id)->assertNotFound();
        $this->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card'])->assertNotFound();
    }

    public function test_paid_payment_cannot_be_paid_again(): void
    {
        $payment = $this->pendingPayment();
        $payment->update(['status' => 'paid']);
        $receipt = route('payment.receipt', ['payment' => $payment->id]);

        $this->get('/checkout/gateway?payment=' . $payment->id)->assertRedirect($receipt);
        $this->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card'])
            ->assertRedirect($receipt)
            ->assertSessionHas('status', 'Already paid. You were not charged again.');
    }

    public function test_success_without_a_session_returns_404(): void
    {
        $this->get('/checkout/success')->assertNotFound();
    }

    public function test_cancelled_booking_payment_returns_404(): void
    {
        $payment = $this->pendingPayment();
        $payment->booking->update(['status' => 'cancelled']);

        $this->get('/checkout/gateway?payment=' . $payment->id)->assertNotFound();
        $this->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card'])->assertNotFound();
    }

    public function test_expired_payment_sends_member_back_to_checkout(): void
    {
        $payment = $this->pendingPayment();
        $payment->update(['due_at' => now()->subMinute()]);

        $this->get('/checkout/gateway?payment=' . $payment->id)
            ->assertRedirect(route('payment.checkout', ['booking' => $payment->booking_id]))
            ->assertSessionHas('warning', 'Payment time ran out. Please check out again.');

        $this->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card'])
            ->assertRedirect(route('payment.checkout', ['booking' => $payment->booking_id]))
            ->assertSessionHas('warning', 'Payment time ran out. Please check out again.');
    }

    private function fakeStripeCalls(array $session)
    {
        config(['services.stripe.secret' => 'sk_test_fake']);

        $client = new class($session) implements ClientInterface {
            public array $calls = [];

            public function __construct(private array $session)
            {
            }

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->calls[] = [$method, $absUrl, $params];

                if (str_contains($absUrl, '/v1/refunds')) {
                    return [json_encode(['id' => 're_test_1', 'object' => 'refund', 'status' => 'succeeded']), 200, []];
                }

                return [json_encode($this->session), 200, []];
            }
        };

        ApiRequestor::setHttpClient($client);

        return $client;
    }

    public function test_success_refunds_an_old_paid_stripe_session(): void
    {
        $payment = $this->pendingPayment();
        $payment->update(['reference' => 'cs_test_new']);

        $client = $this->fakeStripeCalls([
            'id' => 'cs_test_old',
            'object' => 'checkout.session',
            'payment_status' => 'paid',
            'amount_total' => 1790,
            'metadata' => ['payment_id' => (string) $payment->id],
            'payment_intent' => ['id' => 'pi_test_old', 'object' => 'payment_intent'],
        ]);

        try {
            $this->get('/checkout/success?session_id=cs_test_old')
                ->assertRedirect(route('payment.history'))
                ->assertSessionHas('warning', CheckoutController::OLD_SESSION_REFUNDED_MESSAGE);
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $refunds = array_values(array_filter($client->calls, fn ($call) => str_ends_with($call[1], '/v1/refunds')));
        $this->assertCount(1, $refunds);
        $this->assertSame('pi_test_old', $refunds[0][2]['payment_intent']);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('cs_test_new', $payment->fresh()->reference);
    }

    public function test_paying_again_after_the_old_session_was_paid_goes_to_success(): void
    {
        $payment = $this->pendingPayment();
        $payment->update(['reference' => 'cs_test_old', 'due_at' => now()->addMinutes(10)]);

        $client = $this->fakeStripeCalls([
            'id' => 'cs_test_old',
            'object' => 'checkout.session',
            'status' => 'complete',
            'payment_status' => 'paid',
            'amount_total' => 1790,
            'metadata' => ['payment_id' => (string) $payment->id],
            'payment_intent' => [
                'id' => 'pi_test_old',
                'object' => 'payment_intent',
                'latest_charge' => [
                    'id' => 'ch_test_old',
                    'object' => 'charge',
                    'payment_method_details' => ['type' => 'card', 'card' => ['last4' => '4242']],
                ],
            ],
        ]);

        try {
            $this->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card'])
                ->assertRedirect(route('payment.success', ['session_id' => 'cs_test_old']));

            $this->post('/checkout', ['booking_id' => $payment->booking_id])
                ->assertRedirect(route('payment.success', ['session_id' => 'cs_test_old']));

            $this->assertSame('17.90', $payment->fresh()->amount);

            $this->get('/checkout/success?session_id=cs_test_old')->assertOk();
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        foreach ($client->calls as $call) {
            $this->assertStringContainsString('/v1/checkout/sessions/cs_test_old', $call[1]);
            $this->assertStringEndsNotWith('/expire', $call[1]);
        }

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('pi_test_old', $payment->fresh()->reference);
        $this->assertSame(1, Payment::where('booking_id', $payment->booking_id)->count());
    }

    public function test_checkout_and_pay_stop_when_the_old_session_cannot_be_checked(): void
    {
        $payment = $this->pendingPayment();
        $payment->update(['reference' => 'cs_test_old', 'due_at' => now()->addMinutes(10)]);
        config(['services.stripe.secret' => 'sk_test_fake']);

        $client = new class implements ClientInterface {
            public array $calls = [];

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->calls[] = [$method, $absUrl, $params];

                return [json_encode(['error' => ['type' => 'invalid_request_error', 'message' => 'Stripe is down']]), 400, []];
            }
        };

        ApiRequestor::setHttpClient($client);
        $checkoutPage = route('payment.checkout', ['booking' => $payment->booking_id]);
        $gatewayPage = route('payment.gateway', ['payment' => $payment->id]);

        try {
            $this->from($checkoutPage)
                ->followingRedirects()
                ->post('/checkout', ['booking_id' => $payment->booking_id, 'promo_code' => 'WELCOME10'])
                ->assertOk()
                ->assertSee(CheckoutController::SESSION_CHECK_FAILED_MESSAGE);

            $this->from($gatewayPage)
                ->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card'])
                ->assertRedirect($gatewayPage)
                ->assertSessionHasErrors(['stripe' => CheckoutController::SESSION_CHECK_FAILED_MESSAGE]);
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertCount(2, $client->calls);
        $this->assertSame('get', $client->calls[1][0]);
        $payment->refresh();
        $this->assertSame('17.90', $payment->amount);
        $this->assertNull($payment->promo_code_id);
        $this->assertSame('cs_test_old', $payment->reference);
    }

    public function test_pay_does_not_save_a_session_when_the_bill_was_split_meanwhile(): void
    {
        $payment = $this->pendingPayment();
        $payment->update(['due_at' => now()->addMinutes(10)]);
        config(['services.stripe.secret' => 'sk_test_fake']);
        $member = $this->demoMember();

        $client = new class($payment, $member) implements ClientInterface {
            public array $calls = [];

            public function __construct(private Payment $payment, private Member $member)
            {
            }

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->calls[] = [$method, $absUrl, $params];

                if (str_ends_with($absUrl, '/v1/checkout/sessions')) {
                    $this->payment->shares()->create(['member_id' => $this->member->user_id, 'amount' => 17.90, 'status' => 'pending']);
                }

                return [json_encode(['id' => 'cs_test_new', 'object' => 'checkout.session', 'status' => 'open', 'url' => 'https://pay.test/cs_test_new']), 200, []];
            }
        };

        ApiRequestor::setHttpClient($client);

        try {
            $this->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card'])
                ->assertRedirect(route('payment.history'))
                ->assertSessionHas('warning', 'This payment changed while you were starting to pay. Please check it again.');
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertTrue(collect($client->calls)->contains(fn ($call) => str_ends_with($call[1], '/cs_test_new/expire')));
        $this->assertNull($payment->fresh()->reference);
        $this->assertNull($payment->fresh()->method);
    }

    public function test_pay_rechecks_promo_uses_before_stripe(): void
    {
        $promo = PromoCode::create([
            'code' => 'ONCE',
            'discount_type' => 'fixed',
            'discount_value' => 1,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'max_uses' => 1,
        ]);
        $payment = $this->pendingPayment();
        $payment->update(['promo_code_id' => $promo->id, 'due_at' => now()->addMinutes(10)]);

        $other = $this->demoMember()->bookings()->where('id', '!=', $payment->booking_id)->first();
        Payment::create([
            'booking_id' => $other->id,
            'type' => 'booking',
            'status' => 'paid',
            'subtotal' => 15.00,
            'discount' => 1,
            'sst' => 0.84,
            'fee' => 2.00,
            'amount' => 16.84,
            'promo_code_id' => $promo->id,
        ]);

        $this->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card'])
            ->assertRedirect(route('payment.checkout', ['booking' => $payment->booking_id]))
            ->assertSessionHas('error', 'That promo code has no uses left. Please check out again.');

        $this->assertNull($payment->fresh()->method);
    }

    public function test_each_strategy_sends_allowed_payment_method_types(): void
    {
        $payment = $this->pendingPayment();
        config(['services.stripe.secret' => 'sk_test_fake']);

        $client = new class implements ClientInterface {
            public array $params = [];

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->params = $params;

                return [json_encode(['id' => 'cs_test_1', 'object' => 'checkout.session', 'url' => 'https://pay.test/cs_test_1']), 200, []];
            }
        };

        ApiRequestor::setHttpClient($client);

        try {
            $strategies = [
                'card' => new StripeCardPayment(),
                'fpx' => new StripeFpxPayment(),
                'grabpay' => new StripeGrabPayPayment(),
            ];

            foreach ($strategies as $method => $strategy) {
                (new PaymentContext($strategy))->executePayment(17.90, 'Booking', ['payment_id' => (string) $payment->id]);

                $this->assertSame([$method], $client->params['allowed_payment_method_types']);
                $this->assertArrayNotHasKey("payment_method_types", $client->params);
            }
        } finally {
            ApiRequestor::setHttpClient(null);
        }
    }

    public function test_each_strategy_prefills_the_logged_in_members_email(): void
    {
        $payment = $this->pendingPayment();
        config(['services.stripe.secret' => 'sk_test_fake']);

        $client = new class implements ClientInterface {
            public array $params = [];

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->params = $params;

                return [json_encode(['id' => 'cs_test_1', 'object' => 'checkout.session', 'url' => 'https://pay.test/cs_test_1']), 200, []];
            }
        };

        ApiRequestor::setHttpClient($client);

        try {
            $friend = User::create(['name' => 'Aisyah Rahman', 'email' => 'aisyah@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);
            Member::create(['user_id' => $friend->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $friend->email]);

            foreach ([new StripeCardPayment(), new StripeFpxPayment(), new StripeGrabPayPayment()] as $strategy) {
                $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());
                (new PaymentContext($strategy))->executePayment(17.90, 'Booking', ['payment_id' => (string) $payment->id]);
                $this->assertSame('demo@student.tarc.edu.my', $client->params['customer_email']);

                $this->actingAs($friend);
                (new PaymentContext($strategy))->executePayment(5.96, 'Booking', ['share_id' => '1']);
                $this->assertSame('aisyah@student.tarc.edu.my', $client->params['customer_email']);

                $this->actingAs(User::where('email', 'admin@tarc.edu.my')->firstOrFail());
                (new PaymentContext($strategy))->executePayment(17.90, 'Booking', ['payment_id' => (string) $payment->id]);
                $this->assertArrayNotHasKey('customer_email', $client->params);
            }
        } finally {
            ApiRequestor::setHttpClient(null);
        }
    }

    public function test_success_page_shows_the_real_receipt(): void
    {
        $payment = $this->pendingPayment();
        $payment->update([
            'status' => 'paid',
            'method' => 'card',
            'card_last4' => '4242',
            'reference' => 'pi_test_123',
            'receipt_no' => 'RCP-20261207-' . str_pad($payment->id, 5, '0', STR_PAD_LEFT),
            'paid_at' => now(),
        ]);

        $this->view('payment.success', ['payment' => $payment->fresh()])
            ->assertSee('RCP-20261207-')
            ->assertSee('Card ending 4242')
            ->assertSee('Reference: pi_test_123')
            ->assertSee('Payment for')
            ->assertSee('RM17.90');
    }

    public function test_paid_stripe_session_confirms_the_booking_so_admin_can_check_in(): void
    {
        $payment = $this->pendingPayment();
        $booking = $payment->booking;
        $booking->update(['status' => 'pending']);
        $this->fakePaidSession($payment);

        try {
            $this->get('/checkout/success?session_id=cs_test_paid')->assertOk()->assertSee('Confirmed');
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('confirmed', $booking->fresh()->status);

        $this->actingAs(User::where('email', 'admin@tarc.edu.my')->firstOrFail());
        $this->travelTo($booking->starts_at->copy()->addMinutes(5));

        $this->post('/admin/check-in', ['qr_token' => $booking->qr_token])
            ->assertRedirect(route('booking.admin.check-in'));

        $this->assertSame('checked_in', $booking->fresh()->status);
    }

    public function test_opening_success_twice_keeps_one_confirmed_booking(): void
    {
        $payment = $this->pendingPayment();
        $payment->booking->update(['status' => 'pending']);
        $bookingCount = Booking::count();
        $this->fakePaidSession($payment);

        try {
            $this->get('/checkout/success?session_id=cs_test_paid')->assertOk();
            $receipt = $payment->fresh()->receipt_no;
            $this->get('/checkout/success?session_id=cs_test_paid')->assertOk()->assertSee('Confirmed');
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertSame('confirmed', $payment->booking->fresh()->status);
        $this->assertSame($bookingCount, Booking::count());
        $this->assertSame($receipt, $payment->fresh()->receipt_no);
        $this->assertSame(1, Payment::where('booking_id', $payment->booking_id)->where('status', 'paid')->count());
    }

    public function test_paying_sends_one_confirmed_notification(): void
    {
        $payment = $this->pendingPayment();
        $booking = $payment->booking;
        $booking->update(['status' => 'pending']);
        $this->fakePaidSession($payment);

        try {
            $this->get('/checkout/success?session_id=cs_test_paid')->assertOk();
            $this->get('/checkout/success?session_id=cs_test_paid')->assertOk();
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->get('/bookings/' . $booking->id . '/ticket')->assertOk();

        $confirmed = Notification::where('user_id', $this->demoMember()->user_id)->where('message', 'like', '%is confirmed.');
        $this->assertSame(1, $confirmed->count());
        $this->assertSame('booking_reminder', $confirmed->first()->type);
    }

    public function test_slot_taken_while_paying_refunds_the_payment(): void
    {
        $payment = $this->pendingPayment();
        $booking = $payment->booking;
        $booking->update(['status' => 'pending']);
        $this->takeTheSlot($booking);
        $client = $this->fakePaidSession($payment);

        try {
            $this->get('/checkout/success?session_id=cs_test_paid')
                ->assertOk()
                ->assertSee('this time slot was taken while you were paying')
                ->assertSee('Payment refunded')
                ->assertDontSee('is yours')
                ->assertDontSee('Add to calendar');

            $this->get('/checkout/success?session_id=cs_test_paid')
                ->assertRedirect(route('payment.history'))
                ->assertSessionHas('warning', CheckoutController::CANCELLED_MESSAGE);
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertSame(1, $client->refundCalls);
        $this->get(route('payment.history'))->assertOk();

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->get('/checkout?booking=' . $booking->id)->assertNotFound();
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame(1, Refund::where('payment_id', $payment->id)->count());
        $this->assertSame('Automatic: Slot was taken while you were paying', Refund::where('payment_id', $payment->id)->first()->reason);
        $this->assertSame(0, Notification::where('message', 'like', '%is confirmed.')->count());
    }

    public function test_court_paid_while_the_whole_hall_is_booked_is_refunded(): void
    {
        $payment = $this->pendingPayment();
        $booking = $payment->booking;
        $booking->update(['status' => 'pending']);
        $badminton = $booking->unit->facility;
        $this->assertSame(BookingRules::HALL_COVERS, $badminton->name);

        $hallFacility = Facility::create([
            'category_id' => $badminton->category_id,
            'name' => BookingRules::HALL_FACILITY,
            'building' => 'Sports Complex',
            'booking_mode' => 'unit',
            'opens_at' => '09:00',
            'closes_at' => '21:00',
        ]);
        $hall = Unit::create(['facility_id' => $hallFacility->id, 'name' => 'Whole hall', 'floor' => 'Ground Floor', 'min_pax' => 1, 'max_pax' => 200, 'is_active' => true]);
        Booking::create([
            'member_id' => User::where('email', 'demo2@student.tarc.edu.my')->firstOrFail()->id,
            'unit_id' => $hall->id,
            'booking_as' => 'student',
            'starts_at' => $booking->starts_at,
            'ends_at' => $booking->ends_at,
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ]);

        $client = $this->fakePaidSession($payment);

        try {
            $this->get('/checkout/success?session_id=cs_test_paid')
                ->assertOk()
                ->assertSee('this time slot was taken while you were paying')
                ->assertSee('Payment refunded');
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertSame(1, $client->refundCalls);
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame('Automatic: Slot was taken while you were paying', Refund::where('payment_id', $payment->id)->value('reason'));
    }

    public function test_overlapping_booking_is_refunded_not_confirmed(): void
    {
        $payment = $this->pendingPayment();
        $booking = $payment->booking;
        $booking->update(['status' => 'pending']);
        $otherCourt = Unit::where('facility_id', $booking->unit->facility_id)->where('id', '!=', $booking->unit_id)->firstOrFail();

        Booking::create([
            'member_id' => $booking->member_id,
            'unit_id' => $otherCourt->id,
            'booking_as' => $booking->booking_as,
            'starts_at' => $booking->starts_at,
            'ends_at' => $booking->ends_at,
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ]);

        $client = $this->fakePaidSession($payment);

        try {
            $this->get('/checkout/success?session_id=cs_test_paid')
                ->assertOk()
                ->assertSee('You already have a booking at that time or 3 bookings that day')
                ->assertSee('Payment refunded')
                ->assertDontSee('is yours');
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertSame(1, $client->refundCalls);
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame('Automatic: Member had a clashing booking or reached the daily limit', Refund::where('payment_id', $payment->id)->first()->reason);
        $this->assertSame(0, Notification::where('message', 'like', '%is confirmed.')->count());
    }

    public function test_reloading_success_after_a_refund_does_not_confirm(): void
    {
        $payment = $this->pendingPayment();
        $booking = $payment->booking;
        $booking->update(['status' => 'pending']);
        $this->fakePaidSession($payment);
        $payment->update(['status' => 'refunded']);

        try {
            $this->get('/checkout/success?session_id=cs_test_paid')
                ->assertRedirect(route('payment.history'))
                ->assertSessionHas('error', 'This payment is refunded, so the booking was not confirmed.');
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertSame('pending', $booking->fresh()->status);
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame(0, Notification::where('message', 'like', '%is confirmed.')->count());
    }

    public function test_payment_finishing_after_the_start_time_is_refunded(): void
    {
        $payment = $this->pendingPayment();
        $booking = $payment->booking;
        $booking->update(['status' => 'pending']);
        $client = $this->fakePaidSession($payment);
        $this->travelTo($booking->starts_at->copy()->addMinutes(5));

        try {
            $this->get('/checkout/success?session_id=cs_test_paid')
                ->assertOk()
                ->assertSee('The booking time passed before the payment finished')
                ->assertDontSee('slot was taken')
                ->assertSee('Payment refunded');
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame(1, $client->refundCalls);
        $this->assertSame('Automatic: The booking time passed before the payment finished', Refund::where('payment_id', $payment->id)->value('reason'));
    }

    public function test_payment_finishing_after_the_booking_was_cancelled_is_recorded_and_refunded(): void
    {
        $payment = $this->pendingPayment();
        $booking = $payment->booking;
        $booking->update(['status' => 'cancelled']);
        $client = $this->fakePaidSession($payment);

        try {
            $this->get('/checkout/success?session_id=cs_test_paid')
                ->assertRedirect(route('payment.history'))
                ->assertSessionHas('warning', CheckoutController::CANCELLED_WHILE_PAYING_MESSAGE);

            $payment->refresh();
            $this->assertSame('refunded', $payment->status);
            $this->assertSame('pi_test_paid', $payment->reference);
            $this->assertSame('card', $payment->method);
            $this->assertNotNull($payment->paid_at);
            $this->assertNotNull($payment->receipt_no);
            $this->assertSame(1, $client->refundCalls);
            $this->assertSame(1, Refund::where('payment_id', $payment->id)->count());
            $this->assertSame('Automatic: Booking was cancelled while you were paying', Refund::where('payment_id', $payment->id)->value('reason'));

            $this->get('/checkout/success?session_id=cs_test_paid')
                ->assertRedirect(route('payment.history'))
                ->assertSessionHas('warning', CheckoutController::CANCELLED_MESSAGE);
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertSame(1, $client->refundCalls);
        $this->assertSame(1, Refund::where('payment_id', $payment->id)->count());
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_stripe_gets_a_readable_item_name_and_the_cancel_page(): void
    {
        $payment = $this->pendingPayment();
        $payment->booking->update(['starts_at' => '2027-01-06 19:00:00', 'ends_at' => '2027-01-06 20:00:00']);
        $payment->update(['due_at' => now()->addMinutes(10)]);
        $booking = $payment->booking->load('unit.facility');
        $expected = 'TAR UMT · ' . $booking->unit->facility->name . ' ' . $booking->unit->name . ' · Wed 6 Jan 19:00';

        $client = $this->fakeStripeCalls(['id' => 'cs_test_name', 'object' => 'checkout.session', 'status' => 'open', 'url' => 'https://pay.test/cs_test_name']);

        try {
            foreach (['card', 'fpx', 'grabpay'] as $method) {
                $this->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => $method])
                    ->assertRedirect('https://pay.test/cs_test_name');

                $params = collect($client->calls)->last(fn ($call) => str_ends_with($call[1], '/v1/checkout/sessions'))[2];

                $this->assertSame($expected, $params['line_items'][0]['price_data']['product_data']['name']);
                $this->assertSame(route('payment.cancelled', ['payment_id' => (string) $payment->id]), $params['cancel_url']);
            }
        } finally {
            ApiRequestor::setHttpClient(null);
        }
    }

    public function test_event_parts_are_named_deposit_and_balance_in_stripe(): void
    {
        $payment = $this->pendingPayment();
        $payment->booking->update(['starts_at' => '2027-01-06 19:00:00', 'ends_at' => '2027-01-06 20:00:00']);
        $payment->update(['type' => 'deposit', 'due_at' => now()->addDays(2)]);

        $client = $this->fakeStripeCalls(['id' => 'cs_test_dep', 'object' => 'checkout.session', 'status' => 'open', 'url' => 'https://pay.test/cs_test_dep']);

        try {
            $this->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card'])->assertRedirect('https://pay.test/cs_test_dep');
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $params = collect($client->calls)->last(fn ($call) => str_ends_with($call[1], '/v1/checkout/sessions'))[2];
        $this->assertStringEndsWith(' · Wed 6 Jan 19:00 · Deposit', $params['line_items'][0]['price_data']['product_data']['name']);
    }
}
