<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\PaymentShare;
use App\Models\Refund;
use App\Services\RefundService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class PartialRefundTest extends TestCase
{
    use RefreshDatabase;

    private $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        Mail::fake();
        config(['services.stripe.secret' => 'sk_test_fake', 'services.module_api.key' => 'test-module-key']);
        $this->fakeStripe(200);
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);

        parent::tearDown();
    }

    private function fakeStripe($status)
    {
        $this->client = new class($status) implements ClientInterface {
            public $calls = [];
            public $status;

            public function __construct($status)
            {
                $this->status = $status;
            }

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->calls[] = [$method, $absUrl, $params];

                if ($this->status !== 200) {
                    return [json_encode(['error' => ['type' => 'invalid_request_error', 'message' => 'No such payment_intent']]), $this->status, []];
                }

                return [json_encode(['id' => 're_test_' . count($this->calls), 'object' => 'refund', 'status' => 'succeeded']), 200, []];
            }
        };

        ApiRequestor::setHttpClient($this->client);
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
            'card_last4' => '4242',
            'reference' => 'pi_test_123',
            'receipt_no' => 'RCP-20261207-00001',
            'paid_at' => now(),
        ]);
    }

    private function refundCall(Payment $payment, $amount, $requestId, $key = 'test-module-key')
    {
        return $this->postJson('/api/refunds', [
            'requestID' => $requestId,
            'timeStamp' => '2026-12-11 10:00:00',
            'paymentID' => $payment->id,
            'amount' => $amount,
            'reason' => 'Court closed for an hour',
        ], $key === null ? [] : ['X-Module-Key' => $key]);
    }

    public function test_a_partial_refund_then_the_rest_marks_the_payment_refunded(): void
    {
        $payment = $this->paidPayment();

        $this->refundCall($payment, 5.00, 'M2-first')
            ->assertOk()
            ->assertJsonPath('status_message', 'Refund Processed')
            ->assertJsonPath('data.paymentID', $payment->id)
            ->assertJsonPath('data.refundedAmount', '5.00')
            ->assertJsonPath('data.remainingAmount', '12.90')
            ->assertJsonPath('data.paymentStatus', 'partially_refunded');

        $this->assertSame('partially_refunded', $payment->fresh()->status);
        $this->assertSame('pi_test_123', $this->client->calls[0][2]['payment_intent']);
        $this->assertSame(500, $this->client->calls[0][2]['amount']);

        $this->refundCall($payment, 12.90, 'M2-second')
            ->assertOk()
            ->assertJsonPath('data.refundedAmount', '12.90')
            ->assertJsonPath('data.remainingAmount', '0.00')
            ->assertJsonPath('data.paymentStatus', 'refunded');

        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame(1290, $this->client->calls[1][2]['amount']);
        $this->assertSame(2, Refund::where('status', 'approved')->count());
    }

    public function test_refunding_more_than_is_left_is_refused_without_calling_stripe(): void
    {
        $payment = $this->paidPayment();

        $this->refundCall($payment, 10.00, 'M2-a')->assertOk();
        $this->refundCall($payment, 8.00, 'M2-b')->assertStatus(409);

        $this->assertCount(1, $this->client->calls);
        $this->assertSame(1, Refund::count());
        $this->assertSame('partially_refunded', $payment->fresh()->status);
    }

    public function test_bad_input_is_refused(): void
    {
        $payment = $this->paidPayment();

        $this->refundCall($payment, 1.234, 'M2-a')->assertStatus(400)->assertJsonPath('status_message', 'Invalid Request');
        $this->refundCall($payment, 0, 'M2-b')->assertStatus(400);
        $this->postJson('/api/refunds', ['requestID' => 'M2-c', 'timeStamp' => 'x', 'paymentID' => $payment->id, 'amount' => 1], ['X-Module-Key' => 'test-module-key'])->assertStatus(400);

        $this->assertCount(0, $this->client->calls);
    }

    public function test_an_unknown_payment_is_not_found(): void
    {
        $payment = $this->paidPayment();
        $payment->id = 999999;

        $this->refundCall($payment, 1.00, 'M2-a')->assertNotFound();
    }

    public function test_a_stripe_error_gives_502_and_records_nothing(): void
    {
        $payment = $this->paidPayment();
        $this->fakeStripe(404);

        $this->refundCall($payment, 5.00, 'M2-a')->assertStatus(502);

        $this->assertSame(0, Refund::count());
        $this->assertSame('paid', $payment->fresh()->status);
    }

    public function test_without_the_module_key_the_call_is_unauthorized(): void
    {
        $payment = $this->paidPayment();

        $this->refundCall($payment, 5.00, 'M2-a', null)->assertUnauthorized();
        $this->refundCall($payment, 5.00, 'M2-b', 'wrong-key')->assertUnauthorized();

        $this->assertCount(0, $this->client->calls);
        $this->assertSame(0, Refund::count());
    }

    public function test_a_member_session_without_the_key_is_unauthorized(): void
    {
        $payment = $this->paidPayment();
        $this->actingAs($this->demoMember()->user);

        $this->refundCall($payment, 5.00, 'M2-a', null)->assertUnauthorized();

        $this->assertCount(0, $this->client->calls);
        $this->assertSame('paid', $payment->fresh()->status);
    }

    public function test_the_same_request_id_refunds_only_once(): void
    {
        $payment = $this->paidPayment();

        $first = $this->refundCall($payment, 5.00, 'M2-same')->assertOk();
        $second = $this->refundCall($payment, 5.00, 'M2-same')->assertOk();

        $this->assertSame(1, Refund::count());
        $this->assertCount(1, $this->client->calls);
        $this->assertSame($first->json('data.refundID'), $second->json('data.refundID'));
        $this->assertSame($first->json('data'), $second->json('data'));
    }

    public function test_a_used_request_id_cannot_be_replayed_with_other_details(): void
    {
        $payment = $this->paidPayment();
        $other = $payment->replicate();
        $other->receipt_no = 'RCP-20261207-00002';
        $other->save();

        $first = $this->refundCall($payment, 5.00, 'M2-same')->assertOk();

        $this->refundCall($payment, 6.00, 'M2-same')->assertStatus(409)->assertJsonPath('status_message', 'Request ID Already Used');
        $this->refundCall($other, 5.00, 'M2-same')->assertStatus(409)->assertJsonPath('status_message', 'Request ID Already Used');
        $this->refundCall($payment, 5.00, 'M2-same')->assertOk()->assertJsonPath('data.refundID', $first->json('data.refundID'));

        $this->assertSame(1, Refund::count());
        $this->assertCount(1, $this->client->calls);
        $this->assertSame('paid', $other->fresh()->status);
    }

    public function test_approving_a_pending_request_after_a_partial_refund_only_refunds_the_rest(): void
    {
        $payment = $this->paidPayment();
        $request = Refund::create(['payment_id' => $payment->id, 'amount' => 17.90, 'reason' => 'Cannot play', 'status' => 'pending', 'requested_at' => now()]);
        $this->refundCall($payment, 5.00, 'M2-a')->assertOk();

        $this->actingAs($this->demoAdmin()->user);
        $this->post('/admin/refunds/' . $request->id . '/approve')->assertRedirect();

        $this->assertSame('approved', $request->fresh()->status);
        $this->assertSame('12.90', $request->fresh()->amount);
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertCount(2, $this->client->calls);
        $this->assertArrayNotHasKey('amount', $this->client->calls[1][2]);
        $this->assertSame(17.90, (float) Refund::where('status', 'approved')->sum('amount'));
    }

    public function test_a_partly_refunded_booking_cannot_be_paid_again(): void
    {
        $payment = $this->paidPayment();
        $this->refundCall($payment, 5.00, 'M2-a')->assertOk();

        $this->actingAs($this->demoMember()->user);
        $this->get('/checkout?booking=' . $payment->booking_id)
            ->assertRedirect(route('payment.checkout'))
            ->assertSessionHas('status', 'That booking is already paid.');
    }

    public function test_split_payments_cannot_be_partly_refunded(): void
    {
        $payment = $this->paidPayment();
        $payment->update(['method' => 'split']);
        PaymentShare::create(['payment_id' => $payment->id, 'member_id' => $this->demoMember()->user_id, 'amount' => 17.90, 'status' => 'paid', 'paid_at' => now(), 'reference' => 'pi_share_1']);

        $this->refundCall($payment, 5.00, 'M2-a')
            ->assertStatus(422)
            ->assertJsonPath('status_message', "Partial refunds aren't supported for split payments.");

        $this->assertCount(0, $this->client->calls);
        $this->assertSame(0, Refund::count());
    }

    public function test_reports_and_payment_status_show_the_partial_refund(): void
    {
        $payment = $this->paidPayment();
        $this->refundCall($payment, 5.00, 'M2-a')->assertOk();

        $this->actingAs($this->demoAdmin()->user);
        $range = 'from=' . now()->subDay()->toDateString() . '&to=' . now()->addDay()->toDateString();
        $revenue = $this->get('/admin/reports/export.csv?type=revenue&' . $range)->assertOk()->streamedContent();
        $this->assertStringContainsString('Total,17.90,5.00,12.90', $revenue);

        $this->getJson('/api/payment-status?requestID=R1&timeStamp=2026-12-11 10:00:00&bookingID=' . $payment->booking_id)
            ->assertOk()
            ->assertJsonPath('data.paymentStatus', 'partially_refunded')
            ->assertJsonPath('data.amount', '17.90')
            ->assertJsonPath('data.refundedAmount', '5.00');
    }

    public function test_a_full_refund_after_a_partial_one_only_records_the_rest(): void
    {
        $payment = $this->paidPayment();
        $this->refundCall($payment, 5.00, 'M2-a')->assertOk();

        $count = RefundService::refundBooking($payment->booking, 'Booking cancelled before cut-off');

        $this->assertSame(1, $count);
        $this->assertCount(2, $this->client->calls);
        $this->assertSame('pi_test_123', $this->client->calls[1][2]['payment_intent']);
        $this->assertArrayNotHasKey('amount', $this->client->calls[1][2]);
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame('12.90', Refund::latest('id')->first()->amount);
        $this->assertSame(17.90, (float) Refund::sum('amount'));
    }
}
