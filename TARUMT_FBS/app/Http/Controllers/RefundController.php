<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Http\Request;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class RefundController extends Controller
{
    public function create(Request $request)
    {
        if (! $request->filled('payment')) {
            return redirect()->route('payment.history')->with('status', 'Pick a payment to refund.');
        }

        $payment = $this->findPaidPayment($request->integer('payment'));

        if ($this->hasOpenRefund($payment)) {
            return redirect()->route('payment.history')->with('status', 'A refund is already requested for that payment.');
        }

        return view('payment.refund-request', compact('payment'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'payment_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:255'],
            'confirm' => ['accepted'],
        ]);

        $payment = $this->findPaidPayment($data['payment_id']);

        if ($this->hasOpenRefund($payment)) {
            return redirect()->route('payment.history')->with('status', 'A refund is already requested for that payment.');
        }

        Refund::create([
            'payment_id' => $payment->id,
            'amount' => $payment->amount,
            'reason' => $data['reason'],
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        return redirect()->route('payment.history')->with('status', 'Refund request sent. An admin will review it.');
    }

    public function index(Request $request)
    {
        abort_unless(Admin::current(), 403);

        $pending = Refund::with('payment.booking.unit.facility', 'payment.booking.member.user')
            ->where('status', 'pending')
            ->orderBy('requested_at')
            ->get();

        $others = Refund::with('payment.booking.unit.facility', 'payment.booking.member.user')
            ->where('status', '!=', 'pending')
            ->orderByDesc('requested_at')
            ->get();

        $refunds = $pending->concat($others);
        $selected = $refunds->firstWhere('id', $request->integer('refund')) ?? $refunds->first();
        $approvedTotal = Refund::where('status', 'approved')->sum('amount');

        return view('payment.admin.refunds', compact('refunds', 'pending', 'selected', 'approvedTotal'));
    }

    public function approve(Refund $refund)
    {
        if ($refund->status !== 'pending') {
            abort(404);
        }

        $admin = Admin::current();

        if (! $admin) {
            abort(403);
        }

        if ($refund->payment->status !== 'paid') {
            return redirect()->route('payment.admin.refunds', ['refund' => $refund->id])
                ->withErrors(['refund' => 'This payment is no longer paid, so it cannot be refunded.']);
        }

        if (! config('services.stripe.secret')) {
            return redirect()->route('payment.admin.refunds', ['refund' => $refund->id])
                ->withErrors(['stripe' => 'Stripe keys are not set. Add STRIPE_KEY and STRIPE_SECRET to local-dev/.env and restart the web container.']);
        }

        $stripe = new StripeClient(config('services.stripe.secret'));

        try {
            if ($refund->payment->method === 'split') {
                foreach ($refund->payment->shares()->where('status', 'paid')->get() as $share) {
                    $stripe->refunds->create(['payment_intent' => $share->reference]);
                    $share->update(['status' => 'refunded']);
                }
            } else {
                $stripe->refunds->create(['payment_intent' => $refund->payment->reference]);
            }
        } catch (ApiErrorException $e) {
            return redirect()->route('payment.admin.refunds', ['refund' => $refund->id])
                ->withErrors(['stripe' => $e->getMessage()]);
        }

        $refund->update(['status' => 'approved', 'reviewed_by' => $admin->user_id]);
        $refund->payment->update(['status' => 'refunded']);

        return redirect()->route('payment.admin.refunds', ['refund' => $refund->id])
            ->with('status', 'Refund of RM' . number_format($refund->amount, 2) . ' approved.');
    }

    public function reject(Refund $refund)
    {
        if ($refund->status !== 'pending') {
            abort(404);
        }

        $admin = Admin::current();

        if (! $admin) {
            abort(403);
        }

        $refund->update(['status' => 'rejected', 'reviewed_by' => $admin->user_id]);

        return redirect()->route('payment.admin.refunds', ['refund' => $refund->id])
            ->with('status', 'Refund request rejected.');
    }

    private function findPaidPayment($id)
    {
        $payment = Payment::with('booking.unit.facility')
            ->whereHas('booking', function ($query) {
                $query->where('member_id', Member::current()?->user_id);
            })
            ->where('status', 'paid')
            ->find($id);

        if (! $payment) {
            abort(404);
        }

        return $payment;
    }

    private function hasOpenRefund(Payment $payment)
    {
        return $payment->refunds()->whereIn('status', ['pending', 'approved'])->exists();
    }
}
