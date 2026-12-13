<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentShare;
use App\Models\Rental;
use App\Models\User;
use App\Services\ClosureConflictProcessor;
use App\States\BookingContext;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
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

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);

        parent::tearDown();
    }

    private function fakeStripe(array $sessions, array $refundedIntents = [])
    {
        config(['services.stripe.secret' => 'sk_test_fake']);

        $client = new class($sessions, $refundedIntents) implements ClientInterface {
            public array $calls = [];

            public function __construct(private array $sessions, private array $refundedIntents)
            {
            }

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $path = parse_url($absUrl, PHP_URL_PATH);
                $this->calls[] = [$method, $path, $params];

                if (preg_match('#^/v1/checkout/sessions/([^/]+)(/expire)?$#', $path, $match)) {
                    $session = ['id' => $match[1], 'object' => 'checkout.session'] + ($this->sessions[$match[1]] ?? ['status' => 'expired', 'payment_status' => 'unpaid']);

                    if (isset($match[2])) {
                        $session['status'] = 'expired';
                    }

                    return [json_encode($session), 200, []];
                }

                if ($path === '/v1/refunds' && $method === 'get') {
                    $data = in_array($params['payment_intent'] ?? null, $this->refundedIntents) ? [['id' => 're_old', 'object' => 'refund']] : [];

                    return [json_encode(['object' => 'list', 'data' => $data, 'has_more' => false, 'url' => '/v1/refunds']), 200, []];
                }

                return [json_encode(['id' => 're_new', 'object' => 'refund']), 200, []];
            }

            public function refundCalls(): int
            {
                return count(array_filter($this->calls, fn ($call) => $call[0] === 'post' && $call[1] === '/v1/refunds'));
            }

            public function expired(): array
            {
                return array_column(array_filter($this->calls, fn ($call) => str_ends_with($call[1], '/expire')), 1);
            }
        };

        ApiRequestor::setHttpClient($client);

        return $client;
    }

    private function paidSession(string $id, bool $expanded, array $metadata = [], int $amount = 1790): array
    {
        return [
            'status' => 'complete',
            'payment_status' => 'paid',
            'amount_total' => $amount,
            'metadata' => $metadata,
            'payment_intent' => $expanded ? [
                'id' => 'pi_' . $id,
                'object' => 'payment_intent',
                'latest_charge' => ['id' => 'ch_' . $id, 'object' => 'charge', 'payment_method_details' => ['type' => 'card', 'card' => ['last4' => '4242']]],
            ] : 'pi_' . $id,
        ];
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

    public function test_a_payment_with_a_paid_share_is_skipped_when_the_booking_is_cancelled(): void
    {
        $booking = $this->bookings()->first();
        $booking->update(['status' => 'pending']);
        $payment = $this->payment($booking, 'pending');
        $share = $this->share($payment, 'paid');

        (new BookingContext($booking))->cancel();

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('paid', $share->fresh()->status);
    }

    public function test_the_command_skips_a_payment_with_a_paid_share(): void
    {
        $booking = $this->bookings()->first();
        $booking->update(['status' => 'cancelled']);
        $payment = $this->payment($booking, 'pending');
        $share = $this->share($payment, 'paid');

        $this->artisan('fbs:expire-orphan-payments')
            ->expectsOutput('Expired 0 pending payment(s) and 0 pending share(s) of cancelled bookings.')
            ->assertSuccessful();

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('paid', $share->fresh()->status);
    }

    public function test_rental_items_are_expired_when_the_booking_is_cancelled(): void
    {
        $booking = $this->bookings()->first();
        $booking->update(['status' => 'pending']);
        $payment = $this->payment($booking, 'pending');
        $racket = Equipment::create(['facility_id' => $booking->unit->facility_id, 'name' => 'Racket', 'stock' => 10, 'rental_price' => 3.50]);
        $item = Rental::create(['booking_id' => $booking->id, 'payment_id' => $payment->id, 'equipment_id' => $racket->id, 'quantity' => 1, 'unit_price' => 3.50]);

        (new BookingContext($booking))->cancel();

        $this->assertSame('expired', $payment->fresh()->status);
        $this->assertSame('expired', $item->fresh()->return_status);
    }

    public function test_a_payment_that_was_paid_meanwhile_is_not_overwritten_by_the_cancel(): void
    {
        $booking = $this->bookings()->first();
        $booking->update(['status' => 'pending']);
        $payment = $this->payment($booking, 'pending');
        $share = $this->share($payment, 'pending');
        $raced = false;

        Payment::retrieved(function (Payment $loaded) use (&$raced) {
            if (! $raced) {
                $raced = true;
                DB::table('payments')->where('id', $loaded->id)->update(['status' => 'paid']);
            }
        });

        (new BookingContext($booking))->cancel();

        $this->assertTrue($raced);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('pending', $share->fresh()->status);
    }

    public function test_paying_an_expired_payment_is_refunded_and_stays_expired(): void
    {
        $booking = $this->bookings()->first();
        $payment = $this->payment($booking, 'expired');
        $payment->update(['reference' => 'cs_test_late']);
        $client = $this->fakeStripe(['cs_test_late' => $this->paidSession('cs_test_late', true, ['payment_id' => (string) $payment->id])]);

        $this->get('/checkout/success?session_id=cs_test_late')->assertRedirect(route('payment.history'));

        $this->assertSame(1, $client->refundCalls());
        $this->assertSame('expired', $payment->fresh()->status);
    }

    public function test_sync_stripe_refunds_a_late_payment_on_an_expired_payment_once(): void
    {
        $payment = $this->payment($this->bookings()->first(), 'expired');
        $payment->update(['reference' => 'cs_test_late']);
        $client = $this->fakeStripe(['cs_test_late' => $this->paidSession('cs_test_late', true, ['payment_id' => (string) $payment->id])]);

        $this->artisan('payments:sync-stripe')->assertSuccessful();
        $this->artisan('payments:sync-stripe')->assertSuccessful();

        $this->assertSame(1, $client->refundCalls());
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame('pi_cs_test_late', $payment->fresh()->reference);
    }

    public function test_close_checkout_closes_the_open_session_of_a_share_expired_by_the_cancel(): void
    {
        $booking = $this->bookings()->first();
        $booking->update(['status' => 'pending']);
        $payment = $this->payment($booking, 'pending');
        $share = $this->share($payment, 'pending');
        $share->update(['reference' => 'cs_share_open']);
        $client = $this->fakeStripe(['cs_share_open' => ['status' => 'open', 'payment_status' => 'unpaid']]);

        (new BookingContext($booking))->cancel();
        ClosureConflictProcessor::closeCheckout($booking);

        $this->assertSame(['/v1/checkout/sessions/cs_share_open/expire'], $client->expired());
        $this->assertSame('expired', $share->fresh()->status);
        $this->assertSame('cancelled', $payment->fresh()->status);
    }

    public function test_close_checkout_leaves_an_expired_payment_alone_when_stripe_already_refunded_it(): void
    {
        $booking = $this->bookings()->first();
        $payment = $this->payment($booking, 'expired');
        $payment->update(['reference' => 'cs_test_late']);
        $client = $this->fakeStripe(['cs_test_late' => $this->paidSession('cs_test_late', false)], ['pi_cs_test_late']);

        ClosureConflictProcessor::closeCheckout($booking);

        $this->assertSame('expired', $payment->fresh()->status);
        $this->assertSame(0, $client->refundCalls());
    }

    public function test_close_checkout_ignores_an_expired_payment_older_than_a_day(): void
    {
        $booking = $this->bookings()->first();
        $payment = $this->payment($booking, 'expired');
        $payment->update(['reference' => 'cs_test_late']);
        DB::table('payments')->where('id', $payment->id)->update(['updated_at' => now()->subDays(2)]);
        $client = $this->fakeStripe(['cs_test_late' => $this->paidSession('cs_test_late', false)]);

        ClosureConflictProcessor::closeCheckout($booking);

        $this->assertSame('expired', $payment->fresh()->status);
        $this->assertSame([], $client->calls);
    }
}
