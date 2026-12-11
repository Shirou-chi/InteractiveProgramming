<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Mail\BasicMail;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Services\RefundService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class RefundServiceTest extends TestCase
{
    use RefreshDatabase;

    private $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoSeeder::class);
        Mail::fake();
        config(['services.stripe.secret' => 'sk_test_fake']);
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

    public function test_refund_booking_refunds_a_paid_payment_and_emails_the_member(): void
    {
        $payment = $this->paidPayment();

        $count = RefundService::refundBooking($payment->booking, 'Booking cancelled before cut-off');

        $this->assertSame(1, $count);
        $this->assertCount(1, $this->client->calls);
        $this->assertStringEndsWith('/v1/refunds', $this->client->calls[0][1]);
        $this->assertSame('pi_test_123', $this->client->calls[0][2]['payment_intent']);
        $this->assertSame('refunded', $payment->fresh()->status);

        $refund = Refund::sole();
        $this->assertSame('approved', $refund->status);
        $this->assertSame('17.90', $refund->amount);
        $this->assertSame('Automatic: Booking cancelled before cut-off', $refund->reason);
        $this->assertNull($refund->reviewed_by);
        $this->assertNotNull($refund->requested_at);

        $email = $this->demoMember()->user->email;
        Mail::assertSent(BasicMail::class, function ($mail) use ($email) {
            $mail->assertSeeInHtml('RM17.90');
            $mail->assertSeeInHtml('refunded to your original payment method');

            return $mail->hasTo($email);
        });
    }

    public function test_without_stripe_keys_it_leaves_a_pending_refund(): void
    {
        config(['services.stripe.secret' => null]);
        $payment = $this->paidPayment();

        $this->assertSame(0, RefundService::refundBooking($payment->booking, 'Facility closed: flood'));

        $this->assertCount(0, $this->client->calls);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('pending', Refund::sole()->status);
        $this->assertSame('Automatic: Facility closed: flood', Refund::sole()->reason);
        Mail::assertNothingSent();
    }

    public function test_stripe_error_leaves_a_pending_refund(): void
    {
        $this->fakeStripe(400);
        $payment = $this->paidPayment();

        $this->assertSame(0, RefundService::refundBooking($payment->booking, 'Facility closed: flood'));

        $this->assertCount(1, $this->client->calls);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('pending', Refund::sole()->status);
        Mail::assertNothingSent();
    }

    public function test_payment_with_an_approved_refund_is_skipped(): void
    {
        $payment = $this->paidPayment();
        Refund::create(['payment_id' => $payment->id, 'amount' => 17.90, 'reason' => 'Court was flooded', 'status' => 'approved', 'requested_at' => now()]);

        $this->assertSame(0, RefundService::refundBooking($payment->booking, 'Booking cancelled before cut-off'));

        $this->assertCount(0, $this->client->calls);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame(1, Refund::count());
    }

    public function test_split_payment_only_refunds_shares_still_paid(): void
    {
        $payment = $this->paidPayment();
        $payment->update(['method' => 'split', 'card_last4' => null, 'reference' => null]);
        $friend = User::create(['name' => 'Other Student', 'email' => 'other@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);
        Member::create(['user_id' => $friend->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $friend->email]);
        $done = $payment->shares()->create(['member_id' => $this->demoMember()->user_id, 'amount' => 8.95, 'status' => 'refunded', 'reference' => 'pi_share_1']);
        $left = $payment->shares()->create(['member_id' => $friend->id, 'amount' => 8.95, 'status' => 'paid', 'reference' => 'pi_share_2']);

        $this->assertSame(1, RefundService::refundBooking($payment->booking, 'Booking cancelled before cut-off'));

        $this->assertCount(1, $this->client->calls);
        $this->assertSame('pi_share_2', $this->client->calls[0][2]['payment_intent']);
        $this->assertSame('refunded', $done->fresh()->status);
        $this->assertSame('refunded', $left->fresh()->status);
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame('approved', Refund::sole()->status);
    }

    public function test_unfinished_split_refunds_only_the_paid_share(): void
    {
        $payment = $this->paidPayment();
        $payment->update(['status' => 'pending', 'reference' => 'cs_test_old', 'card_last4' => null, 'receipt_no' => null, 'paid_at' => null]);
        $friend = User::create(['name' => 'Other Student', 'email' => 'other@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);
        Member::create(['user_id' => $friend->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $friend->email]);
        $mine = $payment->shares()->create(['member_id' => $this->demoMember()->user_id, 'amount' => 8.95, 'status' => 'pending']);
        $theirs = $payment->shares()->create(['member_id' => $friend->id, 'amount' => 8.95, 'status' => 'paid', 'reference' => 'pi_share_2']);

        $this->assertSame(1, RefundService::refundBooking($payment->booking, 'Booking cancelled before cut-off'));

        $this->assertCount(1, $this->client->calls);
        $this->assertSame('pi_share_2', $this->client->calls[0][2]['payment_intent']);
        $this->assertSame('refunded', $theirs->fresh()->status);
        $this->assertSame('expired', $mine->fresh()->status);
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame('approved', Refund::sole()->status);
        $this->assertSame('8.95', Refund::sole()->amount);

        Mail::assertSentCount(1);
        Mail::assertSent(BasicMail::class, function ($mail) {
            $mail->assertSeeInHtml('RM8.95');

            return $mail->hasTo('other@student.tarc.edu.my');
        });

        $this->assertSame(0, RefundService::refundBooking($payment->booking, 'Booking cancelled before cut-off'));
        $this->assertCount(1, $this->client->calls);
        $this->assertSame(1, Refund::count());
        Mail::assertSentCount(1);
    }

    public function test_pending_shares_with_open_sessions_are_refunded_or_closed(): void
    {
        $payment = $this->paidPayment();
        $payment->update(['status' => 'pending', 'reference' => null, 'card_last4' => null, 'receipt_no' => null, 'paid_at' => null]);
        $friend = User::create(['name' => 'Other Student', 'email' => 'other@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);
        Member::create(['user_id' => $friend->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $friend->email]);
        $third = User::create(['name' => 'Third Student', 'email' => 'third@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);
        Member::create(['user_id' => $third->id, 'member_no' => 'M0003', 'joined_at' => now(), 'email' => $third->email]);
        $mine = $payment->shares()->create(['member_id' => $this->demoMember()->user_id, 'amount' => 5.98, 'status' => 'paid', 'reference' => 'pi_mine']);
        $late = $payment->shares()->create(['member_id' => $friend->id, 'amount' => 5.96, 'status' => 'pending', 'reference' => 'cs_late']);
        $open = $payment->shares()->create(['member_id' => $third->id, 'amount' => 5.96, 'status' => 'pending', 'reference' => 'cs_open']);

        $this->client = new class implements ClientInterface {
            public $calls = [];

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->calls[] = [$method, $absUrl, $params];

                if (str_ends_with($absUrl, '/cs_late')) {
                    return [json_encode(['id' => 'cs_late', 'object' => 'checkout.session', 'status' => 'complete', 'payment_status' => 'paid', 'payment_intent' => 'pi_late']), 200, []];
                }

                if (str_contains($absUrl, '/cs_open')) {
                    return [json_encode(['id' => 'cs_open', 'object' => 'checkout.session', 'status' => 'open', 'payment_status' => 'unpaid']), 200, []];
                }

                return [json_encode(['id' => 're_test_' . count($this->calls), 'object' => 'refund', 'status' => 'succeeded']), 200, []];
            }
        };
        ApiRequestor::setHttpClient($this->client);

        $this->assertSame(1, RefundService::refundBooking($payment->booking, 'Booking cancelled before cut-off'));

        $refunded = array_values(array_filter($this->client->calls, fn ($call) => str_ends_with($call[1], '/v1/refunds')));
        $this->assertSame(['pi_mine', 'pi_late'], array_map(fn ($call) => $call[2]['payment_intent'], $refunded));
        $this->assertTrue(collect($this->client->calls)->contains(fn ($call) => str_ends_with($call[1], '/cs_open/expire')));

        $this->assertSame('refunded', $mine->fresh()->status);
        $this->assertSame('refunded', $late->fresh()->status);
        $this->assertSame('pi_late', $late->fresh()->reference);
        $this->assertSame('expired', $open->fresh()->status);
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame('11.94', Refund::sole()->amount);
    }

    public function test_calling_refund_booking_twice_refunds_once(): void
    {
        $payment = $this->paidPayment();

        RefundService::refundBooking($payment->booking, 'Booking cancelled before cut-off');
        $this->assertSame(0, RefundService::refundBooking($payment->booking, 'Booking cancelled before cut-off'));

        $this->assertCount(1, $this->client->calls);
        $this->assertSame(1, Refund::count());
        Mail::assertSentCount(1);
    }
}
