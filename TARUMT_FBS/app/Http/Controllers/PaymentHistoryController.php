<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Payment;

class PaymentHistoryController extends Controller
{
    public function index()
    {
        $payments = Payment::with('booking.unit.facility', 'refunds')
            ->whereHas('booking', function ($query) {
                $query->where('member_id', Member::current()?->user_id);
            })
            ->latest('id')
            ->get();

        $paidThisYear = 0;

        foreach ($payments as $payment) {
            if ($payment->status === 'paid' && $payment->paid_at && $payment->paid_at->year === now()->year) {
                $paidThisYear += $payment->amount;
            }
        }

        $months = $payments->groupBy(function ($payment) {
            return $payment->created_at->format('F Y');
        });

        return view('payment.history', compact('months', 'paidThisYear'));
    }

    public function receipt(Payment $payment)
    {
        if ($payment->status !== 'paid' || $payment->booking->member_id != Member::current()?->user_id) {
            abort(404);
        }

        $payment->load('booking.unit.facility', 'booking.member.user', 'promoCode');

        return view('payment.success', compact('payment'));
    }
}
