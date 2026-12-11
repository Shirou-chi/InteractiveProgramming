<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Http\Controllers\CheckoutController;
use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentShare;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class SplitPaymentTest extends TestCase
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

    private function member(string $name, string $email, string $no): Member
    {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => 'password', 'status' => 'active']);

        return Member::create(['user_id' => $user->id, 'member_no' => $no, 'joined_at' => now(), 'email' => $email]);
    }

    private function addPlayers(Payment $payment, Member ...$members): void
    {
        foreach ($members as $member) {
            BookingParticipant::create(['booking_id' => $payment->booking_id, 'member_id' => $member->user_id]);
        }
    }

    private function share(Payment $payment, Member $member, float $amount, string $status = 'pending'): PaymentShare
    {
        return $payment->shares()->create(['member_id' => $member->user_id, 'amount' => $amount, 'status' => $status]);
    }

    private function fakeStripe(array $session)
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

                return [json_encode($this->session), 200, []];
            }
        };

        ApiRequestor::setHttpClient($client);

        return $client;
    }

    private function refundCalls($client): array
    {
        return array_values(array_filter($client->calls, fn ($call) => str_ends_with($call[1], '/v1/refunds')));
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);

        parent::tearDown();
    }

    public function test_split_into_three_shares_adds_up_to_the_payment(): void
    {
        $payment = $this->pendingPayment();
        $aisyah = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $lim = $this->member('Lim Wei Jie', 'limwj@student.tarc.edu.my', 'M0003');
        $this->addPlayers($payment, $aisyah, $lim);

        $this->get('/split/new?payment=' . $payment->id)
            ->assertOk()
            ->assertSee('Split RM17.90 between 3 players')
            ->assertSee('Demo Student (you)')
            ->assertSee('Aisyah Rahman')
            ->assertSee('aisyah@student.tarc.edu.my')
            ->assertSee('Lim Wei Jie')
            ->assertSee('limwj@student.tarc.edu.my')
            ->assertDontSee('type="email"', false);

        $this->post('/split', ['payment_id' => $payment->id])
            ->assertRedirect(route('payment.split-status', ['payment' => $payment->id]));

        $shares = $payment->shares()->get();
        $this->assertCount(3, $shares);
        $this->assertSame('5.98', $shares->firstWhere('member_id', $this->demoMember()->user_id)->amount);
        $this->assertSame('5.96', $shares->firstWhere('member_id', $aisyah->user_id)->amount);
        $this->assertSame('5.96', $shares->firstWhere('member_id', $lim->user_id)->amount);
        $this->assertSame(1790, $shares->sum(fn ($share) => (int) round($share->amount * 100)));
        $this->assertTrue($payment->fresh()->due_at->isFuture());

        $this->get('/split/status?payment=' . $payment->id)
            ->assertOk()
            ->assertSee('Aisyah Rahman')
            ->assertSee('Lim Wei Jie')
            ->assertSee('Pay my share RM5.98');

        $this->post('/split', ['payment_id' => $payment->id])
            ->assertSessionHas('warning', 'This bill is already split.');
        $this->assertCount(3, $payment->shares()->get());

        $this->get('/checkout/gateway?payment=' . $payment->id)->assertRedirect(route('payment.split-status', ['payment' => $payment->id]));
        $this->post('/checkout/gateway', ['payment_id' => $payment->id, 'method' => 'card'])->assertRedirect(route('payment.split-status', ['payment' => $payment->id]));
    }

    public function test_single_player_booking_cannot_be_split(): void
    {
        $payment = $this->pendingPayment();

        $this->get('/split/new?payment=' . $payment->id)
            ->assertRedirect(route('payment.checkout', ['booking' => $payment->booking_id]))
            ->assertSessionHas('warning');

        $this->post('/split', ['payment_id' => $payment->id, 'emails' => ['aisyah@student.tarc.edu.my']])
            ->assertSessionHasErrors('players');

        $this->assertCount(0, $payment->shares()->get());
    }

    public function test_split_uses_the_booking_players_and_ignores_posted_emails(): void
    {
        $payment = $this->pendingPayment();
        $aisyah = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $this->member('Lim Wei Jie', 'limwj@student.tarc.edu.my', 'M0003');
        $this->addPlayers($payment, $aisyah);

        $this->post('/split', ['payment_id' => $payment->id, 'emails' => ['limwj@student.tarc.edu.my']])
            ->assertRedirect(route('payment.split-status', ['payment' => $payment->id]));

        $this->assertEqualsCanonicalizing(
            [$this->demoMember()->user_id, $aisyah->user_id],
            $payment->shares()->pluck('member_id')->all(),
        );
        $this->assertSame([8.95, 8.95], $payment->shares()->orderBy('id')->get()->map(fn ($share) => (float) $share->amount)->all());
    }

    public function test_split_stops_when_the_players_change_during_the_split(): void
    {
        $payment = $this->pendingPayment();
        $aisyah = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $lim = $this->member('Lim Wei Jie', 'limwj@student.tarc.edu.my', 'M0003');
        $this->addPlayers($payment, $aisyah);
        $checked = false;
        $raced = false;

        DB::listen(function ($query) use ($payment, $lim, &$checked, &$raced) {
            if (! $checked && str_contains($query->sql, 'payment_shares')) {
                $checked = true;
            } elseif ($checked && ! $raced && str_contains($query->sql, 'members')) {
                $raced = true;
                $this->addPlayers($payment, $lim);
            }
        });

        $this->post('/split', ['payment_id' => $payment->id])
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('warning', 'The players changed while you were splitting it. Please check it again.');

        $this->assertTrue($raced);
        $this->assertCount(0, $payment->shares()->get());
    }

    public function test_other_member_cannot_see_or_pay_someone_elses_share(): void
    {
        $other = $this->member('Other Student', 'other@student.tarc.edu.my', 'M0002');
        $third = $this->member('Third Student', 'third@student.tarc.edu.my', 'M0003');

        $payment = $this->pendingPayment();
        $payment->booking->update(['member_id' => $other->user_id]);
        $share = $this->share($payment, $other, 8.95);
        $this->share($payment, $third, 8.95);

        $this->get('/split/status?payment=' . $payment->id)->assertNotFound();
        $this->post('/split/shares/' . $share->id . '/pay', ['method' => 'card'])->assertNotFound();
        $this->post('/split/pay-rest?payment=' . $payment->id)->assertNotFound();
        $this->get('/split/new?payment=' . $payment->id)->assertNotFound();

        $mine = $this->pendingPayment();
        $this->share($mine, $this->demoMember(), 8.95);
        $friendShare = $this->share($mine, $other, 8.95);

        $this->post('/split/shares/' . $friendShare->id . '/pay', ['method' => 'card'])->assertNotFound();
        $this->assertNull($friendShare->fresh()->reference);
    }

    public function test_status_copy_fits_the_booker_and_a_player_who_paid(): void
    {
        $payment = $this->pendingPayment();
        $payment->update(['due_at' => now()->addDay()]);
        $friend = User::where('email', 'demo2@student.tarc.edu.my')->firstOrFail();
        $this->share($payment, $this->demoMember(), 8.95);
        $this->share($payment, $friend->member, 8.95, 'paid');

        $this->get('/split/status?payment=' . $payment->id)
            ->assertOk()
            ->assertSee("If someone doesn't pay by the deadline, you pay the rest.", false)
            ->assertDontSee("You've paid your share.", false);

        $this->actingAs($friend)
            ->get('/split/status?payment=' . $payment->id)
            ->assertOk()
            ->assertSee("You've paid your share.", false)
            ->assertDontSee('Pay my share')
            ->assertDontSee('Pay your share before the deadline');
    }

    public function test_paying_the_last_share_marks_the_payment_paid(): void
    {
        $payment = $this->pendingPayment();
        $friend = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $this->share($payment, $friend, 8.95, 'paid');
        $mine = $this->share($payment, $this->demoMember(), 8.95);

        $this->fakeStripe([
            'id' => 'cs_test_share',
            'object' => 'checkout.session',
            'url' => 'https://checkout.stripe.test/cs_test_share',
            'payment_status' => 'paid',
            'amount_total' => 895,
            'metadata' => ['share_id' => (string) $mine->id],
            'payment_intent' => ['id' => 'pi_test_share', 'object' => 'payment_intent'],
        ]);

        $this->post('/split/shares/' . $mine->id . '/pay', ['method' => 'fpx'])
            ->assertRedirect('https://checkout.stripe.test/cs_test_share');
        $this->assertSame('cs_test_share', $mine->fresh()->reference);

        $this->get('/checkout/success?session_id=cs_test_share')
            ->assertRedirect(route('payment.split-status', ['payment' => $payment->id]))
            ->assertSessionHas('status', 'Your share is paid.');

        $this->assertSame('paid', $mine->fresh()->status);
        $this->assertSame('pi_test_share', $mine->fresh()->reference);

        $payment->refresh();
        $this->assertSame('paid', $payment->status);
        $this->assertSame('split', $payment->method);
        $this->assertNotNull($payment->receipt_no);
        $this->assertNotNull($payment->paid_at);
    }

    public function test_paying_a_share_while_others_are_unpaid_keeps_the_payment_pending(): void
    {
        $payment = $this->pendingPayment();
        $friend = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $this->share($payment, $friend, 8.95);
        $mine = $this->share($payment, $this->demoMember(), 8.95);
        $mine->update(['reference' => 'cs_test_share']);

        $this->fakeStripe([
            'id' => 'cs_test_share',
            'object' => 'checkout.session',
            'payment_status' => 'paid',
            'amount_total' => 895,
            'metadata' => ['share_id' => (string) $mine->id],
            'payment_intent' => ['id' => 'pi_test_share', 'object' => 'payment_intent'],
        ]);

        $this->get('/checkout/success?session_id=cs_test_share')->assertRedirect();

        $this->assertSame('paid', $mine->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_pay_rest_moves_unpaid_amounts_to_the_booker_share(): void
    {
        $payment = $this->pendingPayment();
        $aisyah = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $lim = $this->member('Lim Wei Jie', 'limwj@student.tarc.edu.my', 'M0003');
        $payment->update(['due_at' => now()->subMinute()]);
        $mine = $this->share($payment, $this->demoMember(), 5.98);
        $this->share($payment, $aisyah, 5.96, 'paid');
        $limShare = $this->share($payment, $lim, 5.96);

        $this->post('/split/pay-rest?payment=' . $payment->id)
            ->assertRedirect(route('payment.split-status', ['payment' => $payment->id]));

        $this->assertSame('expired', $limShare->fresh()->status);
        $this->assertSame('11.94', $mine->fresh()->amount);
        $this->assertSame('pending', $mine->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->status);

        $this->get('/split/status?payment=' . $payment->id)
            ->assertOk()
            ->assertSee('Pay my share RM11.94')
            ->assertDontSee('Pay the rest myself');
    }

    public function test_pay_rest_before_the_deadline_is_refused(): void
    {
        $payment = $this->pendingPayment();
        $lim = $this->member('Lim Wei Jie', 'limwj@student.tarc.edu.my', 'M0003');
        $payment->update(['due_at' => now()->addHour()]);
        $mine = $this->share($payment, $this->demoMember(), 8.95);
        $limShare = $this->share($payment, $lim, 8.95);

        $this->post('/split/pay-rest?payment=' . $payment->id)
            ->assertRedirect(route('payment.split-status', ['payment' => $payment->id]))
            ->assertSessionHas('warning', 'You can pay the rest after the deadline.');

        $this->assertSame('pending', $limShare->fresh()->status);
        $this->assertSame('8.95', $mine->fresh()->amount);

        $this->get('/split/status?payment=' . $payment->id)->assertOk()->assertDontSee('Pay the rest myself');
    }

    public function test_pay_rest_marks_a_completed_player_session_paid(): void
    {
        $payment = $this->pendingPayment();
        $aisyah = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $lim = $this->member('Lim Wei Jie', 'limwj@student.tarc.edu.my', 'M0003');
        $payment->update(['due_at' => now()->subMinute()]);
        $mine = $this->share($payment, $this->demoMember(), 5.98);
        $aisyahShare = $this->share($payment, $aisyah, 5.96);
        $aisyahShare->update(['reference' => 'cs_test_aisyah']);
        $limShare = $this->share($payment, $lim, 5.96);

        $this->fakeStripe([
            'id' => 'cs_test_aisyah',
            'object' => 'checkout.session',
            'status' => 'complete',
            'payment_status' => 'paid',
            'amount_total' => 596,
            'payment_intent' => 'pi_test_aisyah',
        ]);

        $this->post('/split/pay-rest?payment=' . $payment->id)
            ->assertRedirect(route('payment.split-status', ['payment' => $payment->id]));

        $this->assertSame('paid', $aisyahShare->fresh()->status);
        $this->assertSame('pi_test_aisyah', $aisyahShare->fresh()->reference);
        $this->assertSame('expired', $limShare->fresh()->status);
        $this->assertSame('11.94', $mine->fresh()->amount);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_pay_rest_marks_the_payment_paid_when_every_share_is_paid(): void
    {
        $payment = $this->pendingPayment();
        $aisyah = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $payment->update(['due_at' => now()->subMinute()]);
        $this->share($payment, $this->demoMember(), 8.95, 'paid');
        $aisyahShare = $this->share($payment, $aisyah, 8.95);
        $aisyahShare->update(['reference' => 'cs_test_aisyah']);

        $this->fakeStripe([
            'id' => 'cs_test_aisyah',
            'object' => 'checkout.session',
            'status' => 'complete',
            'payment_status' => 'paid',
            'amount_total' => 895,
            'payment_intent' => 'pi_test_aisyah',
        ]);

        $this->post('/split/pay-rest?payment=' . $payment->id)
            ->assertSessionHas('status', 'Everyone else has paid.');

        $this->assertSame('paid', $aisyahShare->fresh()->status);
        $this->assertCount(2, $payment->shares()->get());
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('split', $payment->fresh()->method);
    }

    public function test_pay_rest_stops_when_stripe_cannot_be_checked(): void
    {
        $payment = $this->pendingPayment();
        $lim = $this->member('Lim Wei Jie', 'limwj@student.tarc.edu.my', 'M0003');
        $payment->update(['due_at' => now()->subMinute()]);
        $mine = $this->share($payment, $this->demoMember(), 8.95);
        $limShare = $this->share($payment, $lim, 8.95);
        $limShare->update(['reference' => 'cs_test_lim']);

        $this->post('/split/pay-rest?payment=' . $payment->id)->assertSessionHasErrors('stripe');

        $this->assertSame('pending', $limShare->fresh()->status);
        $this->assertSame('8.95', $mine->fresh()->amount);
    }

    public function test_share_paid_after_it_expired_is_refunded(): void
    {
        $payment = $this->pendingPayment();
        $mine = $this->share($payment, $this->demoMember(), 8.95, 'expired');
        $mine->update(['reference' => 'cs_test_share']);

        $client = $this->fakeStripe([
            'id' => 'cs_test_share',
            'object' => 'checkout.session',
            'payment_status' => 'paid',
            'amount_total' => 895,
            'metadata' => ['share_id' => (string) $mine->id],
            'payment_intent' => ['id' => 'pi_test_share', 'object' => 'payment_intent'],
        ]);

        $this->get('/checkout/success?session_id=cs_test_share')
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('warning', CheckoutController::OLD_SESSION_REFUNDED_MESSAGE);

        $refunds = $this->refundCalls($client);
        $this->assertCount(1, $refunds);
        $this->assertSame('pi_test_share', $refunds[0][2]['payment_intent']);
        $this->assertSame('expired', $mine->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_share_success_on_an_old_session_refunds_it(): void
    {
        $payment = $this->pendingPayment();
        $mine = $this->share($payment, $this->demoMember(), 8.95);
        $mine->update(['reference' => 'cs_test_new']);

        $client = $this->fakeStripe([
            'id' => 'cs_test_old',
            'object' => 'checkout.session',
            'payment_status' => 'paid',
            'amount_total' => 895,
            'metadata' => ['share_id' => (string) $mine->id],
            'payment_intent' => ['id' => 'pi_test_old', 'object' => 'payment_intent'],
        ]);

        $this->get('/checkout/success?session_id=cs_test_old')
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('warning', CheckoutController::OLD_SESSION_REFUNDED_MESSAGE);

        $refunds = $this->refundCalls($client);
        $this->assertCount(1, $refunds);
        $this->assertSame('pi_test_old', $refunds[0][2]['payment_intent']);
        $this->assertSame('pending', $mine->fresh()->status);
        $this->assertSame('cs_test_new', $mine->fresh()->reference);
    }

    public function test_paying_a_share_whose_old_session_was_paid_goes_to_success(): void
    {
        $payment = $this->pendingPayment();
        $friend = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $this->share($payment, $friend, 8.95);
        $mine = $this->share($payment, $this->demoMember(), 8.95);
        $mine->update(['reference' => 'cs_test_share']);

        $client = $this->fakeStripe([
            'id' => 'cs_test_share',
            'object' => 'checkout.session',
            'status' => 'complete',
            'payment_status' => 'paid',
            'amount_total' => 895,
            'metadata' => ['share_id' => (string) $mine->id],
            'payment_intent' => ['id' => 'pi_test_share', 'object' => 'payment_intent'],
        ]);

        $this->post('/split/shares/' . $mine->id . '/pay', ['method' => 'card'])
            ->assertRedirect(route('payment.success', ['session_id' => 'cs_test_share']));

        $this->assertCount(1, $client->calls);
        $this->assertSame('get', $client->calls[0][0]);
        $this->assertSame('cs_test_share', $mine->fresh()->reference);

        $this->get('/checkout/success?session_id=cs_test_share')
            ->assertSessionHas('status', 'Your share is paid.');

        $this->assertSame('paid', $mine->fresh()->status);
    }

    public function test_splitting_twice_at_the_same_time_keeps_one_set_of_shares(): void
    {
        $payment = $this->pendingPayment();
        $aisyah = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $other = $this->member('Lim Wei Jie', 'limwj@student.tarc.edu.my', 'M0003');
        $this->addPlayers($payment, $aisyah);
        $checked = false;
        $raced = false;

        DB::listen(function ($query) use ($payment, $other, &$checked, &$raced) {
            if (! $checked && str_contains($query->sql, 'payment_shares')) {
                $checked = true;
            } elseif ($checked && ! $raced && str_contains($query->sql, 'members')) {
                $raced = true;
                $this->share($payment, $other, 17.90);
            }
        });

        $this->post('/split', ['payment_id' => $payment->id])
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('warning', 'This bill is already split.');

        $this->assertTrue($raced);
        $this->assertCount(1, $payment->shares()->get());
    }

    public function test_split_stops_when_a_full_payment_started_meanwhile(): void
    {
        $payment = $this->pendingPayment();
        $this->addPlayers($payment, $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002'));
        $checked = false;
        $raced = false;

        DB::listen(function ($query) use ($payment, &$checked, &$raced) {
            if (! $checked && str_contains($query->sql, 'payment_shares')) {
                $checked = true;
            } elseif ($checked && ! $raced && str_contains($query->sql, 'members')) {
                $raced = true;
                Payment::whereKey($payment->id)->update(['reference' => 'cs_test_racing']);
            }
        });

        $this->post('/split', ['payment_id' => $payment->id])
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('warning', 'This payment changed while you were splitting it. Please check it again.');

        $this->assertTrue($raced);
        $this->assertCount(0, $payment->shares()->get());
    }

    public function test_split_and_pay_share_stop_when_the_old_session_cannot_be_checked(): void
    {
        $payment = $this->pendingPayment();
        $payment->update(['reference' => 'cs_test_old']);
        $this->addPlayers($payment, $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002'));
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
        $pickPage = route('payment.split-pick', ['payment' => $payment->id]);

        $this->from($pickPage)
            ->post('/split', ['payment_id' => $payment->id])
            ->assertRedirect($pickPage)
            ->assertSessionHasErrors(['stripe' => CheckoutController::SESSION_CHECK_FAILED_MESSAGE]);

        $this->assertCount(0, $payment->shares()->get());
        $this->assertSame('cs_test_old', $payment->fresh()->reference);

        $mine = $this->share($payment, $this->demoMember(), 17.90);
        $mine->update(['reference' => 'cs_test_share']);
        $statusPage = route('payment.split-status', ['payment' => $payment->id]);

        $this->from($statusPage)
            ->post('/split/shares/' . $mine->id . '/pay', ['method' => 'card'])
            ->assertRedirect($statusPage)
            ->assertSessionHasErrors(['stripe' => CheckoutController::SESSION_CHECK_FAILED_MESSAGE]);

        $this->assertCount(2, $client->calls);
        $this->assertSame('get', $client->calls[1][0]);
        $this->assertSame('cs_test_share', $mine->fresh()->reference);
    }

    public function test_deadline_passed_blocks_other_players_from_paying(): void
    {
        $booker = $this->member('Chong Mei Ling', 'chong@student.tarc.edu.my', 'M0002');

        $payment = $this->pendingPayment();
        $payment->booking->update(['member_id' => $booker->user_id]);
        $payment->update(['due_at' => now()->subMinute()]);
        $this->share($payment, $booker, 8.95);
        $mine = $this->share($payment, $this->demoMember(), 8.95);

        $this->post('/split/shares/' . $mine->id . '/pay', ['method' => 'card'])
            ->assertRedirect(route('payment.split-status', ['payment' => $payment->id]))
            ->assertSessionHas('warning', 'The deadline has passed, so the booker pays the rest.');

        $this->assertSame('pending', $mine->fresh()->status);
        $this->assertNull($mine->fresh()->reference);

        $this->get('/split/status?payment=' . $payment->id)
            ->assertOk()
            ->assertDontSee('Pay my share')
            ->assertSee('Chong Mei Ling pays the rest');
    }

    public function test_paying_a_share_without_stripe_keys_shows_an_error(): void
    {
        $payment = $this->pendingPayment();
        $mine = $this->share($payment, $this->demoMember(), 17.90);

        $this->followingRedirects()
            ->post('/split/shares/' . $mine->id . '/pay', ['method' => 'card'])
            ->assertOk()
            ->assertSee(CheckoutController::PAYMENT_START_FAILED_MESSAGE)
            ->assertDontSee('STRIPE_KEY');
    }

    public function test_paying_the_last_share_confirms_the_booking(): void
    {
        $payment = $this->pendingPayment();
        $payment->booking->update(['status' => 'pending']);
        $friend = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $this->share($payment, $friend, 8.95, 'paid');
        $mine = $this->share($payment, $this->demoMember(), 8.95);
        $mine->update(['reference' => 'cs_test_share']);

        $this->fakeStripe([
            'id' => 'cs_test_share',
            'object' => 'checkout.session',
            'payment_status' => 'paid',
            'amount_total' => 895,
            'metadata' => ['share_id' => (string) $mine->id],
            'payment_intent' => ['id' => 'pi_test_share', 'object' => 'payment_intent'],
        ]);

        $this->get('/checkout/success?session_id=cs_test_share')->assertRedirect();

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('confirmed', $payment->booking->fresh()->status);
    }

    public function test_paying_the_last_share_does_not_confirm_a_cancelled_booking(): void
    {
        $payment = $this->pendingPayment();
        $payment->booking->update(['status' => 'cancelled']);
        $friend = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $this->share($payment, $friend, 8.95, 'paid');
        $mine = $this->share($payment, $this->demoMember(), 8.95);
        $mine->update(['reference' => 'cs_test_share']);

        $this->fakeStripe([
            'id' => 'cs_test_share',
            'object' => 'checkout.session',
            'payment_status' => 'paid',
            'amount_total' => 895,
            'metadata' => ['share_id' => (string) $mine->id],
            'payment_intent' => ['id' => 'pi_test_share', 'object' => 'payment_intent'],
        ]);

        $this->get('/checkout/success?session_id=cs_test_share')->assertRedirect();

        $this->assertSame('cancelled', $payment->booking->fresh()->status);
    }

    private function takeTheSlot(Booking $booking): void
    {
        $other = $this->member('Tan Jia Wei', 'tanjw@student.tarc.edu.my', 'M0009');

        Booking::create([
            'member_id' => $other->user_id,
            'unit_id' => $booking->unit_id,
            'booking_as' => 'alumni',
            'starts_at' => $booking->starts_at,
            'ends_at' => $booking->ends_at,
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ]);
    }

    public function test_last_share_on_a_taken_slot_goes_to_payment_history(): void
    {
        $payment = $this->pendingPayment();
        $payment->booking->update(['status' => 'pending']);
        $this->takeTheSlot($payment->booking);
        $friend = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $this->share($payment, $friend, 8.95, 'paid');
        $mine = $this->share($payment, $this->demoMember(), 8.95);
        $mine->update(['reference' => 'cs_test_share']);

        $this->fakeStripe([
            'id' => 'cs_test_share',
            'object' => 'checkout.session',
            'payment_status' => 'paid',
            'amount_total' => 895,
            'metadata' => ['share_id' => (string) $mine->id],
            'payment_intent' => ['id' => 'pi_test_share', 'object' => 'payment_intent'],
        ]);

        $this->get('/checkout/success?session_id=cs_test_share')
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('error', 'Sorry, this time slot was taken while you were paying, so your booking is not confirmed. Your payment is being refunded.');

        $this->get('/checkout/success?session_id=cs_test_share')
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('warning', CheckoutController::CANCELLED_MESSAGE);

        $this->assertSame('cancelled', $payment->booking->fresh()->status);
        $this->assertSame(1, $payment->refunds()->count());
    }

    public function test_pay_rest_on_a_taken_slot_goes_to_payment_history(): void
    {
        $payment = $this->pendingPayment();
        $payment->booking->update(['status' => 'pending']);
        $this->takeTheSlot($payment->booking);
        $aisyah = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $payment->update(['due_at' => now()->subMinute()]);
        $this->share($payment, $this->demoMember(), 8.95, 'paid');
        $aisyahShare = $this->share($payment, $aisyah, 8.95);
        $aisyahShare->update(['reference' => 'cs_test_aisyah']);

        $this->fakeStripe([
            'id' => 'cs_test_aisyah',
            'object' => 'checkout.session',
            'status' => 'complete',
            'payment_status' => 'paid',
            'amount_total' => 895,
            'payment_intent' => 'pi_test_aisyah',
        ]);

        $this->post('/split/pay-rest?payment=' . $payment->id)
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('error', 'Sorry, this time slot was taken while you were paying, so your booking is not confirmed. Your payment is being refunded.');

        $this->assertSame('cancelled', $payment->booking->fresh()->status);
        $this->assertSame(1, $payment->refunds()->count());
    }

    public function test_share_paid_after_the_booking_was_cancelled_is_refunded_once(): void
    {
        $payment = $this->pendingPayment();
        $payment->booking->update(['status' => 'cancelled']);
        $friend = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $friendShare = $this->share($payment, $friend, 8.95);
        $mine = $this->share($payment, $this->demoMember(), 8.95);
        $mine->update(['reference' => 'cs_test_share']);

        $this->fakeStripe([
            'id' => 'cs_test_share',
            'object' => 'checkout.session',
            'payment_status' => 'paid',
            'amount_total' => 895,
            'metadata' => ['share_id' => (string) $mine->id],
            'payment_intent' => ['id' => 'pi_test_share', 'object' => 'payment_intent'],
        ]);

        $this->get('/checkout/success?session_id=cs_test_share')
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('warning', CheckoutController::CANCELLED_WHILE_PAYING_MESSAGE);

        $this->assertSame('refunded', $mine->fresh()->status);
        $this->assertSame('pi_test_share', $mine->fresh()->reference);
        $this->assertSame('expired', $friendShare->fresh()->status);
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame(1, $payment->refunds()->count());
        $this->assertSame('8.95', $payment->refunds()->first()->amount);

        $this->get('/checkout/success?session_id=cs_test_share')
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('warning', CheckoutController::CANCELLED_MESSAGE);

        $this->assertSame(1, $payment->refunds()->count());
    }

    public function test_friend_sees_only_their_own_paid_share_with_a_receipt(): void
    {
        $payment = $this->pendingPayment();
        $payment->update(['due_at' => now()->addDay()]);
        $friend = User::where('email', 'demo2@student.tarc.edu.my')->firstOrFail();
        $this->share($payment, $this->demoMember(), 8.95);
        $share = $this->share($payment, $friend->member, 8.95, 'paid');
        $share->update(['reference' => 'pi_test_friend']);

        $this->fakeStripe([
            'id' => 'pi_test_friend',
            'object' => 'payment_intent',
            'latest_charge' => ['id' => 'ch_test_friend', 'object' => 'charge', 'payment_method_details' => ['type' => 'fpx']],
        ]);

        $this->actingAs($friend)
            ->get('/payments')
            ->assertOk()
            ->assertSee('Shares you paid')
            ->assertSee('RM8.95')
            ->assertSee(route('payment.share-receipt', $share))
            ->assertDontSee('No payments yet');

        $this->get(route('payment.share-receipt', $share))
            ->assertOk()
            ->assertSee('Split share')
            ->assertSee('RM8.95')
            ->assertSee('FPX')
            ->assertDontSee('RM17.90')
            ->assertDontSee($payment->booking->qr_token);

        $this->get(route('payment.receipt', $payment))->assertNotFound();
        $this->get(route('payment.refund-request', ['payment' => $payment->id]))->assertNotFound();
    }

    public function test_share_receipt_is_only_for_the_member_who_paid_it(): void
    {
        $payment = $this->pendingPayment();
        $friend = User::where('email', 'demo2@student.tarc.edu.my')->firstOrFail();
        $paid = $this->share($payment, $friend->member, 8.95, 'paid');
        $pending = $this->share($payment, $this->demoMember(), 8.95);

        $this->get(route('payment.share-receipt', $paid))->assertNotFound();

        $this->actingAs($friend)->get(route('payment.share-receipt', $pending))->assertNotFound();
    }

    public function test_booker_history_counts_the_paid_share_of_an_unfinished_split(): void
    {
        $payment = $this->pendingPayment();
        $friend = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $this->share($payment, $this->demoMember(), 8.95, 'paid');
        $this->share($payment, $friend, 8.95);

        $this->get('/payments')
            ->assertOk()
            ->assertSee('Split (2 people)')
            ->assertSee('RM8.95 of RM17.90 paid')
            ->assertSee('RM8.95 paid this year.')
            ->assertDontSee('Not paid yet');

        $this->get(route('booking.show-ticket', ['booking' => $payment->booking_id]))
            ->assertOk()
            ->assertSee('RM8.95')
            ->assertDontSee('Not paid yet');
    }

    public function test_split_receipt_says_split_with_the_number_of_people(): void
    {
        $payment = $this->pendingPayment();
        $friend = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $this->share($payment, $this->demoMember(), 8.95, 'paid');
        $this->share($payment, $friend, 8.95, 'paid');
        $payment->update(['status' => 'paid', 'method' => 'split', 'reference' => 'cs_old', 'receipt_no' => 'RCP-20261207-00009', 'paid_at' => now()]);

        $this->get('/payments/' . $payment->id . '/receipt')
            ->assertOk()
            ->assertSee('Split (2 people)')
            ->assertDontSee('GrabPay')
            ->assertDontSee('cs_old');
    }

    public function test_refund_form_for_a_split_explains_each_share_goes_back_to_its_payer(): void
    {
        $payment = $this->pendingPayment();
        $friend = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $this->share($payment, $this->demoMember(), 8.95, 'paid');
        $this->share($payment, $friend, 8.95, 'paid');
        $payment->update(['status' => 'paid', 'method' => 'split', 'receipt_no' => 'RCP-20261207-00009', 'paid_at' => now()]);

        $this->get('/payments/refund?payment=' . $payment->id)
            ->assertOk()
            ->assertSee('Each share goes back to whoever paid it')
            ->assertSee('Aisyah Rahman')
            ->assertSee('(you)')
            ->assertSee('RM8.95')
            ->assertDontSee('Ask for RM17.90 back');
    }

    public function test_cancelling_on_stripe_for_a_share_returns_to_the_split_page(): void
    {
        $payment = $this->pendingPayment();
        $mine = $this->share($payment, $this->demoMember(), 8.95);
        $this->share($payment, $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002'), 8.95);

        $this->get('/checkout/cancelled?share_id=' . $mine->id)
            ->assertRedirect(route('payment.split-status', ['payment' => $payment->id]))
            ->assertSessionHas('warning', 'Payment cancelled. You have not been charged.');
    }
}
