<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Models\Member;
use App\Models\OpenMatch;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class HistoryRefundTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());
        config(['services.stripe.key' => null, 'services.stripe.secret' => null]);
    }

    private function signInAsAdmin(): void
    {
        $this->actingAs(User::where('email', 'admin@tarc.edu.my')->firstOrFail());
    }

    private function paidPayment(): Payment
    {
        $booking = $this->demoMember()->bookings()->first();
        $booking->update(['booking_as' => 'alumni']);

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

    private function otherMember(): Member
    {
        $user = User::create(['name' => 'Other Student', 'email' => 'other@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);

        return Member::create(['user_id' => $user->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $user->email]);
    }

    private function pendingRefund(Payment $payment): Refund
    {
        return Refund::create([
            'payment_id' => $payment->id,
            'amount' => $payment->amount,
            'reason' => 'Court was flooded',
            'status' => 'pending',
            'requested_at' => now(),
        ]);
    }

    public function test_history_shows_only_a_masked_card(): void
    {
        $payment = $this->paidPayment();

        $this->get('/payments')
            ->assertOk()
            ->assertSee('**** 4242')
            ->assertSee('RM17.90')
            ->assertSee(route('payment.receipt', $payment))
            ->assertDontSee('42424242');
    }

    public function test_history_hides_another_members_payment(): void
    {
        $payment = $this->paidPayment();
        $payment->update(['receipt_no' => 'RCP-OTHER-00001', 'card_last4' => '1881']);
        $payment->booking->update(['member_id' => $this->otherMember()->user_id]);

        $this->get('/payments')
            ->assertOk()
            ->assertDontSee('**** 1881')
            ->assertDontSee(route('payment.receipt', $payment));
    }

    public function test_history_shows_the_payment_type_and_booking_time(): void
    {
        $payment = $this->paidPayment();
        $payment->booking->update(['starts_at' => '2026-12-10 14:00:00', 'ends_at' => '2026-12-10 15:00:00']);

        $this->get('/payments')
            ->assertOk()
            ->assertSee('Booking · <span class="font-monospace">Thu 10 Dec, 14:00-15:00</span>', false);

        $payment->shares()->create(['member_id' => $this->demoMember()->user_id, 'amount' => 17.90, 'status' => 'paid']);

        $this->get('/payments')
            ->assertOk()
            ->assertSee('Split · <span class="font-monospace">Thu 10 Dec, 14:00-15:00</span>', false);
    }

    public function test_history_shows_failures_as_errors_not_success(): void
    {
        $payment = $this->paidPayment();
        $this->pendingRefund($payment);

        $this->followingRedirects()
            ->get('/payments/refund?payment=' . $payment->id)
            ->assertOk()
            ->assertSee('<div class="alert alert-warning" role="alert">A refund is already requested for that payment.</div>', false)
            ->assertDontSee('alert-success', false);

        $this->withSession(['error' => 'The refund failed.'])
            ->get('/payments')
            ->assertOk()
            ->assertSee('<div class="alert alert-danger" role="alert">The refund failed.</div>', false)
            ->assertDontSee('alert-success', false);
    }

    public function test_empty_history_points_to_booking_a_court(): void
    {
        $this->get('/payments')
            ->assertOk()
            ->assertSee('No payments yet. Book a court to get started.')
            ->assertSee(route('facility.browse'));
    }

    public function test_receipt_shows_for_own_paid_payment(): void
    {
        $payment = $this->paidPayment();

        $this->get('/payments/' . $payment->id . '/receipt')
            ->assertOk()
            ->assertSee('RCP-20261207-00001')
            ->assertSee('RM17.90');
    }

    public function test_receipt_puts_the_reference_in_a_detail_line_and_shows_what_was_paid_for(): void
    {
        $payment = $this->paidPayment();
        $place = $payment->booking->unit->facility->name . ' ' . $payment->booking->unit->name;

        $this->get('/payments/' . $payment->id . '/receipt')
            ->assertSee('Card ending 4242')
            ->assertDontSee('Card ending 4242 · pi_test_123')
            ->assertSee('Reference: pi_test_123')
            ->assertSee('Payment for')
            ->assertSee($place)
            ->assertSee('Find players for spare spots')
            ->assertSee('Post your empty spots in Open matches.');

        OpenMatch::create(['booking_id' => $payment->booking_id, 'status' => 'open', 'target_pax' => 4]);

        $this->get('/payments/' . $payment->id . '/receipt')
            ->assertSee('View your open match')
            ->assertSee('Your spare spots are already listed in Open matches.')
            ->assertDontSee('Find players for spare spots');

        $payment->booking->update(['purpose' => 'Club tournament']);

        $this->get('/payments/' . $payment->id . '/receipt')->assertDontSee('Find players for spare spots');
    }

    public function test_history_hides_the_refund_link_on_a_free_promo_payment(): void
    {
        $payment = $this->paidPayment();

        $this->get('/payments')->assertSee('Ask for a refund');

        $payment->update(['amount' => 0, 'method' => 'promo', 'card_last4' => null, 'reference' => null]);

        $this->get('/payments')->assertDontSee('Ask for a refund');
    }

    public function test_receipt_is_404_for_others_and_unpaid(): void
    {
        $unpaid = $this->paidPayment();
        $unpaid->update(['status' => 'pending', 'receipt_no' => null]);
        $this->get('/payments/' . $unpaid->id . '/receipt')->assertNotFound();

        $other = $this->paidPayment();
        $other->update(['receipt_no' => 'RCP-OTHER-00001']);
        $other->booking->update(['member_id' => $this->otherMember()->user_id]);
        $this->get('/payments/' . $other->id . '/receipt')->assertNotFound();
    }

    public function test_refund_form_shows_for_own_paid_payment(): void
    {
        $payment = $this->paidPayment();

        $this->get('/payments/refund?payment=' . $payment->id)
            ->assertOk()
            ->assertSee('Ask for RM17.90 back')
            ->assertSee('name="confirm"', false)
            ->assertSee('id="send-refund" class="btn btn-primary" data-busy-label="Sending…" disabled', false)
            ->assertDontSee('is-invalid', false);
    }

    public function test_refund_request_needs_confirm_and_reason(): void
    {
        $payment = $this->paidPayment();

        $this->post('/payments/refund', ['payment_id' => $payment->id, 'reason' => 'Court was flooded'])
            ->assertSessionHasErrors(['confirm' => 'Tick the box to confirm.']);

        $this->post('/payments/refund', ['payment_id' => $payment->id, 'confirm' => '1'])
            ->assertSessionHasErrors(['reason' => 'Tell us what happened.']);

        $this->from('/payments/refund?payment=' . $payment->id)
            ->followingRedirects()
            ->post('/payments/refund', ['payment_id' => $payment->id])
            ->assertSee('aria-invalid="true" aria-describedby="reason-error"', false)
            ->assertSee('<div id="reason-error" class="invalid-feedback">Tell us what happened.</div>', false)
            ->assertSee('aria-invalid="true" aria-describedby="confirm-error"', false);

        $this->assertSame(0, Refund::count());

        $this->post('/payments/refund', ['payment_id' => $payment->id, 'reason' => 'Court was flooded', 'confirm' => '1'])
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('status', 'Refund request sent. An admin will review it.');

        $refund = Refund::first();
        $this->assertSame('pending', $refund->status);
        $this->assertSame('17.90', $refund->amount);
        $this->assertSame('Court was flooded', $refund->reason);
        $this->assertNotNull($refund->requested_at);
    }

    public function test_refund_request_for_another_members_payment_is_404(): void
    {
        $payment = $this->paidPayment();
        $payment->booking->update(['member_id' => $this->otherMember()->user_id]);

        $this->get('/payments/refund?payment=' . $payment->id)->assertNotFound();
        $this->post('/payments/refund', ['payment_id' => $payment->id, 'reason' => 'x', 'confirm' => '1'])->assertNotFound();
        $this->assertSame(0, Refund::count());
    }

    public function test_duplicate_pending_refund_is_blocked(): void
    {
        $payment = $this->paidPayment();
        $this->pendingRefund($payment);

        $this->get('/payments/refund?payment=' . $payment->id)
            ->assertRedirect(route('payment.history'));

        $this->post('/payments/refund', ['payment_id' => $payment->id, 'reason' => 'Again', 'confirm' => '1'])
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('warning', 'A refund is already requested for that payment.');

        $this->assertSame(1, Refund::count());
    }

    public function test_admin_list_shows_pending_requests(): void
    {
        $this->signInAsAdmin();
        $this->pendingRefund($this->paidPayment());

        $response = $this->get('/admin/refunds')
            ->assertOk()
            ->assertSee('1 request waiting')
            ->assertSee('Court was flooded')
            ->assertSee('RM17.90')
            ->assertSee($this->demoMember()->user->name)
            ->assertSee('data-chip-value="approved"', false)
            ->assertDontSee('More details');

        $this->assertSame(2, substr_count($response->getContent(), '>Pending</span>'));
    }

    public function test_admin_refund_buttons_ask_a_specific_question(): void
    {
        $this->signInAsAdmin();
        $this->pendingRefund($this->paidPayment());
        $name = $this->demoMember()->user->name;

        $this->get('/admin/refunds')
            ->assertOk()
            ->assertSee('data-confirm-title="Reject this refund?"', false)
            ->assertSee("stays as it is and no money moves. " . explode(' ', $name)[0] . " can't ask again for this payment.")
            ->assertSee('data-confirm-title="Approve RM17.90 refund?"', false)
            ->assertSee(explode(' ', $name)[0] . " gets the money back to the card they paid with. You can't undo this.")
            ->assertSee('data-confirm-ok="Approve RM17.90"', false)
            ->assertSee('data-confirm-ok="Reject refund"', false)
            ->assertSee('data-confirm-cancel="Keep pending"', false)
            ->assertSee('data-confirm-modal', false)
            ->assertDontSee('onsubmit', false)
            ->assertSeeInOrder(['Refund request: </span>RM17.90', 'to ' . e($name)], false);
    }

    public function test_admin_approve_text_says_equipment_rental_for_equipment_payments(): void
    {
        $this->signInAsAdmin();
        $payment = $this->paidPayment();
        $payment->update(['type' => 'equipment']);
        $this->pendingRefund($payment);

        $this->get('/admin/refunds')->assertSee('Cancels the equipment rental.')->assertSee('Equipment rental');
    }

    public function test_rejected_refund_blocks_a_new_request(): void
    {
        $payment = $this->paidPayment();
        $this->pendingRefund($payment)->update(['status' => 'rejected']);
        $message = 'Your refund for this payment was rejected. Please contact the sports office.';

        $this->get('/payments/refund?payment=' . $payment->id)
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('warning', $message);

        $this->post('/payments/refund', ['payment_id' => $payment->id, 'reason' => 'Again', 'confirm' => '1'])
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('warning', $message);

        $this->assertSame(1, Refund::count());
    }

    public function test_member_cannot_fake_an_automatic_reason_to_dodge_a_rejection(): void
    {
        $payment = $this->paidPayment();
        $this->pendingRefund($payment)->update(['status' => 'rejected']);

        $this->post('/payments/refund', ['payment_id' => $payment->id, 'reason' => 'Court was flooded', 'confirm' => '1'])
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('warning', 'Your refund for this payment was rejected. Please contact the sports office.');

        $this->assertSame(1, Refund::count());
    }

    public function test_member_reason_loses_a_leading_automatic_prefix(): void
    {
        $payment = $this->paidPayment();

        $this->post('/payments/refund', ['payment_id' => $payment->id, 'reason' => '  automatic:  Court was flooded', 'confirm' => '1'])
            ->assertRedirect(route('payment.history'));

        $this->assertSame('Court was flooded', Refund::first()->reason);

        Refund::query()->delete();

        $this->post('/payments/refund', ['payment_id' => $payment->id, 'reason' => 'Automatic:', 'confirm' => '1'])
            ->assertSessionHasErrors(['reason' => 'Please tell us why.']);

        $this->assertSame(0, Refund::count());
    }

    public function test_history_links_a_cancelled_booking_to_its_ticket(): void
    {
        $payment = $this->paidPayment();
        $payment->booking->update(['status' => 'cancelled']);

        $this->get('/payments')
            ->assertOk()
            ->assertSee(route('booking.show-ticket', ['booking' => $payment->booking_id]))
            ->assertDontSee(route('booking.manage', ['booking' => $payment->booking_id]));
    }

    public function test_a_rejected_automatic_refund_does_not_block_a_member_request(): void
    {
        $payment = $this->paidPayment();
        $this->pendingRefund($payment)->update(['status' => 'rejected', 'reason' => 'Automatic: Booking cancelled before cut-off']);

        $this->get('/payments/refund?payment=' . $payment->id)->assertOk();

        $this->post('/payments/refund', ['payment_id' => $payment->id, 'reason' => 'Court was flooded', 'confirm' => '1'])
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('status');

        $this->assertSame(2, Refund::count());
    }

    public function test_history_shows_refund_rejected_instead_of_the_ask_link(): void
    {
        $payment = $this->paidPayment();

        $this->get('/payments')->assertSee('Ask for a refund')->assertDontSee('Refund rejected');

        $this->pendingRefund($payment)->update(['status' => 'rejected']);

        $this->get('/payments')->assertDontSee('Ask for a refund')->assertSee('Refund rejected');
    }

    public function test_history_links_each_payment_to_its_booking_and_to_the_lookup(): void
    {
        $payment = $this->paidPayment();

        $this->get('/payments')
            ->assertOk()
            ->assertSee('View booking')
            ->assertSee(route('booking.show-ticket', ['booking' => $payment->booking_id]))
            ->assertSee('Look up a booking')
            ->assertSee(route('payment.booking-lookup'));
    }

    public function test_admin_refund_heading_and_badge_follow_the_status(): void
    {
        $this->signInAsAdmin();
        $refund = $this->pendingRefund($this->paidPayment());
        $refund->update(['status' => 'rejected']);

        $this->get('/admin/refunds')
            ->assertSee('Rejected: </span>RM17.90', false)
            ->assertSee('pill-danger', false);

        $refund->update(['status' => 'approved']);

        $this->get('/admin/refunds')
            ->assertSee('Approved: </span>RM17.90', false)
            ->assertSee('pill-success', false);
    }

    public function test_admin_refund_shows_who_paid_each_share(): void
    {
        $this->signInAsAdmin();
        $payment = $this->paidPayment();
        $payment->update(['method' => 'split']);
        $payment->shares()->create(['member_id' => $this->demoMember()->user_id, 'amount' => 8.95, 'status' => 'paid', 'reference' => 'pi_share_1']);
        $payment->shares()->create(['member_id' => $this->otherMember()->user_id, 'amount' => 8.95, 'status' => 'paid', 'reference' => 'pi_share_2']);
        $this->pendingRefund($payment);

        $this->get('/admin/refunds')
            ->assertSee('Who paid')
            ->assertSee('Other Student')
            ->assertSee('RM8.95');
    }

    public function test_admin_list_explains_where_requests_come_from_when_empty(): void
    {
        $this->signInAsAdmin();

        $this->get('/admin/refunds')
            ->assertOk()
            ->assertSee('No requests waiting')
            ->assertSee('No refund requests yet')->assertSee('Members ask for a refund from their payment history.');
    }

    public function test_reject_marks_refund_rejected(): void
    {
        $this->signInAsAdmin();
        $payment = $this->paidPayment();
        $refund = $this->pendingRefund($payment);

        $this->post('/admin/refunds/' . $refund->id . '/reject')
            ->assertRedirect(route('payment.admin.refunds', ['page' => 1, 'refund' => $refund->id]));

        $this->assertSame('rejected', $refund->fresh()->status);
        $this->assertSame($this->demoAdmin()->user_id, $refund->fresh()->reviewed_by);
        $this->assertSame('paid', $payment->fresh()->status);

        $this->post('/admin/refunds/' . $refund->id . '/reject')->assertNotFound();
    }

    public function test_approve_without_stripe_keys_changes_nothing(): void
    {
        $this->signInAsAdmin();
        $payment = $this->paidPayment();
        $refund = $this->pendingRefund($payment);

        $this->from('/admin/refunds')
            ->followingRedirects()
            ->post('/admin/refunds/' . $refund->id . '/approve')
            ->assertOk()
            ->assertSee("Stripe isn't set up on this server, so refunds can't be sent yet.");

        $this->assertSame('pending', $refund->fresh()->status);
        $this->assertNull($refund->fresh()->reviewed_by);
        $this->assertSame('paid', $payment->fresh()->status);
    }

    public function test_approve_with_stripe_refunds_the_payment(): void
    {
        $this->signInAsAdmin();
        $payment = $this->paidPayment();
        $refund = $this->pendingRefund($payment);
        config(['services.stripe.secret' => 'sk_test_fake']);

        $client = new class implements ClientInterface {
            public $calls = [];

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->calls[] = [$method, $absUrl, $params];

                return [json_encode(['id' => 're_test_1', 'object' => 'refund', 'status' => 'succeeded', 'payment_intent' => 'pi_test_123']), 200, []];
            }
        };

        ApiRequestor::setHttpClient($client);

        try {
            $this->post('/admin/refunds/' . $refund->id . '/approve')
                ->assertRedirect(route('payment.admin.refunds', ['page' => 1, 'refund' => $refund->id]))
                ->assertSessionHas('status', 'Refund of RM17.90 approved.');
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertCount(1, $client->calls);
        $this->assertSame('post', $client->calls[0][0]);
        $this->assertStringEndsWith('/v1/refunds', $client->calls[0][1]);
        $this->assertSame('pi_test_123', $client->calls[0][2]['payment_intent']);

        $this->assertSame('approved', $refund->fresh()->status);
        $this->assertSame($this->demoAdmin()->user_id, $refund->fresh()->reviewed_by);
        $this->assertSame('refunded', $payment->fresh()->status);
    }

    public function test_approving_a_refund_cancels_the_future_booking(): void
    {
        $this->signInAsAdmin();
        $payment = $this->paidPayment();
        $refund = $this->pendingRefund($payment);
        config(['services.stripe.secret' => 'sk_test_fake']);

        ApiRequestor::setHttpClient(new class implements ClientInterface {
            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                return [json_encode(['id' => 're_test_1', 'object' => 'refund', 'status' => 'succeeded']), 200, []];
            }
        });

        $this->assertSame('confirmed', $payment->booking->status);
        $this->assertTrue($payment->booking->starts_at->isFuture());

        try {
            $this->post('/admin/refunds/' . $refund->id . '/approve')
                ->assertSessionHas('status', 'Refund of RM17.90 approved.');
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertSame('approved', $refund->fresh()->status);
        $this->assertSame('cancelled', $payment->booking->fresh()->status);
    }

    public function test_approving_a_deposit_refund_also_refunds_the_paid_balance(): void
    {
        $this->signInAsAdmin();
        $event = $this->demoMember()->bookings()->whereNotNull('purpose')->firstOrFail();
        $parts = [];

        foreach (['deposit', 'balance'] as $type) {
            $parts[$type] = Payment::create([
                'booking_id' => $event->id,
                'type' => $type,
                'status' => 'paid',
                'subtotal' => 100.00,
                'discount' => 0,
                'sst' => 6.00,
                'fee' => 2.00,
                'amount' => 108.00,
                'method' => 'card',
                'card_last4' => '4242',
                'reference' => 'pi_' . $type,
                'receipt_no' => 'RCP-20261207-' . $type,
                'paid_at' => now(),
            ]);
        }

        $refund = $this->pendingRefund($parts['deposit']);
        config(['services.stripe.secret' => 'sk_test_fake']);

        $client = new class implements ClientInterface {
            public $calls = [];

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->calls[] = [$method, $absUrl, $params];

                return [json_encode(['id' => 're_test_' . count($this->calls), 'object' => 'refund', 'status' => 'succeeded']), 200, []];
            }
        };

        ApiRequestor::setHttpClient($client);

        try {
            $this->post('/admin/refunds/' . $refund->id . '/approve')
                ->assertSessionHas('status', 'Refund of RM108.00 approved.');
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertSame(['pi_deposit', 'pi_balance'], array_map(fn ($call) => $call[2]['payment_intent'], $client->calls));
        $this->assertSame('cancelled', $event->fresh()->status);
        $this->assertSame('refunded', $parts['deposit']->fresh()->status);
        $this->assertSame('refunded', $parts['balance']->fresh()->status);
        $this->assertSame(1, $parts['deposit']->refunds()->count());
        $this->assertSame('approved', $parts['balance']->refunds()->sole()->status);
        $this->assertSame('Automatic: Booking cancelled after an approved refund', $parts['balance']->refunds()->sole()->reason);
    }

    public function test_approving_a_refund_keeps_a_checked_in_booking(): void
    {
        $this->signInAsAdmin();
        $payment = $this->paidPayment();
        $payment->booking->update(['status' => 'checked_in']);
        $refund = $this->pendingRefund($payment);
        config(['services.stripe.secret' => 'sk_test_fake']);

        ApiRequestor::setHttpClient(new class implements ClientInterface {
            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                return [json_encode(['id' => 're_test_1', 'object' => 'refund', 'status' => 'succeeded']), 200, []];
            }
        });

        try {
            $this->post('/admin/refunds/' . $refund->id . '/approve')
                ->assertSessionHas('status', 'Refund of RM17.90 approved.');
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertSame('checked_in', $payment->booking->fresh()->status);
    }

    public function test_approve_split_payment_refunds_each_paid_share(): void
    {
        $this->signInAsAdmin();
        $payment = $this->paidPayment();
        $payment->update(['method' => 'split', 'card_last4' => null, 'reference' => null]);
        $mine = $payment->shares()->create(['member_id' => $this->demoMember()->user_id, 'amount' => 8.95, 'status' => 'paid', 'reference' => 'pi_share_1']);
        $friend = $payment->shares()->create(['member_id' => $this->otherMember()->user_id, 'amount' => 8.95, 'status' => 'paid', 'reference' => 'pi_share_2']);
        $refund = $this->pendingRefund($payment);
        config(['services.stripe.secret' => 'sk_test_fake']);

        $client = new class implements ClientInterface {
            public $calls = [];

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->calls[] = [$method, $absUrl, $params];

                return [json_encode(['id' => 're_test_' . count($this->calls), 'object' => 'refund', 'status' => 'succeeded']), 200, []];
            }
        };

        ApiRequestor::setHttpClient($client);

        try {
            $this->post('/admin/refunds/' . $refund->id . '/approve')
                ->assertRedirect(route('payment.admin.refunds', ['page' => 1, 'refund' => $refund->id]))
                ->assertSessionHas('status', 'Refund of RM17.90 approved.');
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertCount(2, $client->calls);
        $this->assertSame('pi_share_1', $client->calls[0][2]['payment_intent']);
        $this->assertSame('pi_share_2', $client->calls[1][2]['payment_intent']);

        $this->assertSame('approved', $refund->fresh()->status);
        $this->assertSame('17.90', $refund->fresh()->amount);
        $this->assertNull($refund->fresh()->payment_share_id);
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame('refunded', $mine->fresh()->status);
        $this->assertSame('refunded', $friend->fresh()->status);
    }

    public function test_approve_unfinished_split_refunds_the_paid_share(): void
    {
        $this->signInAsAdmin();
        $payment = $this->paidPayment();
        $payment->update(['status' => 'pending', 'reference' => 'cs_test_old', 'card_last4' => null, 'receipt_no' => null, 'paid_at' => null]);
        $mine = $payment->shares()->create(['member_id' => $this->demoMember()->user_id, 'amount' => 8.95, 'status' => 'pending']);
        $friend = $payment->shares()->create(['member_id' => $this->otherMember()->user_id, 'amount' => 8.95, 'status' => 'paid', 'reference' => 'pi_share_2']);
        $refund = Refund::create(['payment_id' => $payment->id, 'amount' => 8.95, 'reason' => 'Automatic: Booking cancelled before cut-off', 'status' => 'pending', 'requested_at' => now()]);
        config(['services.stripe.secret' => 'sk_test_fake']);

        $client = new class implements ClientInterface {
            public $calls = [];

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->calls[] = [$method, $absUrl, $params];

                return [json_encode(['id' => 're_test_' . count($this->calls), 'object' => 'refund', 'status' => 'succeeded']), 200, []];
            }
        };

        ApiRequestor::setHttpClient($client);

        try {
            $this->post('/admin/refunds/' . $refund->id . '/approve')
                ->assertRedirect(route('payment.admin.refunds', ['page' => 1, 'refund' => $refund->id]))
                ->assertSessionHas('status', 'Refund of RM8.95 approved.');
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertCount(1, $client->calls);
        $this->assertSame('pi_share_2', $client->calls[0][2]['payment_intent']);

        $this->assertSame('approved', $refund->fresh()->status);
        $this->assertSame('refunded', $friend->fresh()->status);
        $this->assertSame('expired', $mine->fresh()->status);
        $this->assertSame('refunded', $payment->fresh()->status);
    }

    public function test_refund_on_a_payment_that_is_not_paid_is_blocked(): void
    {
        $this->signInAsAdmin();
        $payment = $this->paidPayment();
        $refund = $this->pendingRefund($payment);
        $payment->update(['status' => 'refunded']);
        config(['services.stripe.secret' => 'sk_test_fake']);

        $client = new class implements ClientInterface {
            public $calls = [];

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->calls[] = [$method, $absUrl, $params];

                return [json_encode(['id' => 're_test_2', 'object' => 'refund', 'status' => 'succeeded']), 200, []];
            }
        };

        ApiRequestor::setHttpClient($client);

        try {
            $this->post('/admin/refunds/' . $refund->id . '/approve')
                ->assertRedirect(route('payment.admin.refunds', ['page' => 1, 'refund' => $refund->id]))
                ->assertSessionHasErrors('refund');
        } finally {
            ApiRequestor::setHttpClient(null);
        }

        $this->assertCount(0, $client->calls);
        $this->assertSame('pending', $refund->fresh()->status);

        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());
        $this->post('/payments/refund', ['payment_id' => $payment->id, 'reason' => 'Again', 'confirm' => '1'])->assertNotFound();
        $this->assertSame(1, Refund::count());
    }

    public function test_approve_and_reject_need_an_admin(): void
    {
        $refund = $this->pendingRefund($this->paidPayment());
        User::where('email', 'admin@tarc.edu.my')->update(['email' => 'former.admin@tarc.edu.my']);
        config(['services.stripe.secret' => 'sk_test_fake']);

        $this->post('/admin/refunds/' . $refund->id . '/approve')->assertForbidden();
        $this->post('/admin/refunds/' . $refund->id . '/reject')->assertForbidden();

        $this->assertSame('pending', $refund->fresh()->status);
        $this->assertNull($refund->fresh()->reviewed_by);
    }

    public function test_refund_form_without_payment_goes_back_to_history(): void
    {
        $this->get('/payments/refund')
            ->assertRedirect(route('payment.history'))
            ->assertSessionHas('warning', 'Pick a payment to refund.');
    }

    private function manyPayments(int $count): array
    {
        $booking = $this->demoMember()->bookings()->first();
        $payments = [];

        for ($i = 1; $i <= $count; $i++) {
            $payments[] = Payment::create([
                'booking_id' => $booking->id,
                'type' => 'booking',
                'status' => 'paid',
                'subtotal' => 10.00,
                'discount' => 0,
                'sst' => 0,
                'fee' => 0,
                'amount' => 10.00,
                'method' => 'card',
                'card_last4' => '4242',
                'receipt_no' => 'RCP-PAGE-' . $i,
                'paid_at' => now(),
            ]);
        }

        return $payments;
    }

    public function test_history_shows_ten_per_page_and_totals_every_payment(): void
    {
        $this->manyPayments(11);

        $this->get('/payments')
            ->assertOk()
            ->assertViewHas('payments', fn ($payments) => $payments->count() === 10 && $payments->total() === 11)
            ->assertSee('1–10 of 11')
            ->assertSee('RM110.00 paid this year.')
            ->assertSee(now()->format('F Y'))
            ->assertSee('/payments?page=2', false);

        $this->get('/payments?page=2')
            ->assertOk()
            ->assertViewHas('payments', fn ($payments) => $payments->count() === 1)
            ->assertSee('11–11 of 11')
            ->assertSee('RM110.00 paid this year.')
            ->assertSee(now()->format('F Y'));
    }

    public function test_admin_refunds_show_ten_per_page_with_pending_first_and_totals_every_row(): void
    {
        $this->signInAsAdmin();

        foreach ($this->manyPayments(11) as $i => $payment) {
            Refund::create([
                'payment_id' => $payment->id,
                'amount' => 10.00,
                'reason' => 'Rain',
                'status' => $i < 3 ? 'pending' : 'approved',
                'requested_at' => now()->subHours($i),
            ]);
        }

        $first = Refund::where('status', 'pending')->orderBy('requested_at')->first();

        $this->get('/admin/refunds')
            ->assertOk()
            ->assertViewHas('refunds', fn ($refunds) => $refunds->count() === 10
                && $refunds->total() === 11
                && $refunds->take(3)->every(fn ($refund) => $refund->status === 'pending')
                && $refunds->first()->id === $first->id)
            ->assertSee('3 requests waiting')
            ->assertSee('1–10 of 11')
            ->assertSee('RM80.00');

        $this->get('/admin/refunds?page=2&refund=' . $first->id)
            ->assertOk()
            ->assertViewHas('refunds', fn ($refunds) => $refunds->count() === 1 && $refunds->first()->status === 'approved')
            ->assertViewHas('selected', fn ($selected) => $selected->id === $first->id)
            ->assertSee('3 requests waiting')
            ->assertSee('11–11 of 11')
            ->assertSee('RM80.00');
    }

    public function test_history_past_the_last_page_redirects_to_the_last_page(): void
    {
        $this->manyPayments(11);

        $this->get('/payments?page=99')->assertRedirect('/payments?page=2');
    }

    public function test_admin_refunds_past_the_last_page_redirect_to_the_last_page_with_the_pager(): void
    {
        $this->signInAsAdmin();

        foreach ($this->manyPayments(11) as $payment) {
            $this->pendingRefund($payment);
        }

        $this->get('/admin/refunds?page=999')->assertRedirect('/admin/refunds?page=2');

        $this->get('/admin/refunds?page=2')
            ->assertOk()
            ->assertSee('11–11 of 11')
            ->assertDontSee('No refund requests yet');
    }

    public function test_approve_and_reject_return_to_the_same_page_and_refund(): void
    {
        $this->signInAsAdmin();

        $refunds = [];

        foreach ($this->manyPayments(11) as $payment) {
            $refunds[] = $this->pendingRefund($payment);
        }

        $this->post('/admin/refunds/' . $refunds[0]->id . '/approve', ['page' => 2])
            ->assertRedirect(route('payment.admin.refunds', ['page' => 2, 'refund' => $refunds[0]->id]));

        $this->post('/admin/refunds/' . $refunds[0]->id . '/reject', ['page' => 2])
            ->assertRedirect(route('payment.admin.refunds', ['page' => 2, 'refund' => $refunds[0]->id]));

        $this->post('/admin/refunds/' . $refunds[1]->id . '/reject', ['page' => 'abc'])
            ->assertRedirect(route('payment.admin.refunds', ['page' => 1, 'refund' => $refunds[1]->id]));
    }
}
