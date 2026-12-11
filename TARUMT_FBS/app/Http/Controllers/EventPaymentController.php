<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EventPaymentController extends CheckoutController
{
    public function show(Request $request)
    {
        $booking = Member::current()?->bookings()
            ->whereNotNull('purpose')
            ->where('purpose', '!=', '')
            ->where('status', '!=', 'cancelled')
            ->with('unit.facility')
            ->find($request->integer('booking'));

        if (! $booking) {
            abort(404);
        }

        if (! $booking->approved_by) {
            return view('payment.event-deposit', ['booking' => $booking, 'parts' => null]);
        }

        DB::transaction(function () use ($booking) {
            Booking::lockForUpdate()->find($booking->id);

            if (! $booking->payments()->whereIn('type', ['deposit', 'balance'])->exists()) {
                $this->createParts($booking, $booking->updated_at);
            }
        });

        $deposit = $booking->payments()->where('type', 'deposit')->first();
        $balance = $booking->payments()->where('type', 'balance')->first();
        $parts = [];

        foreach ([$deposit, $balance] as $payment) {
            $days = (int) today()->diffInDays($payment->due_at->copy()->startOfDay());
            $overdue = $payment->status === 'pending' && $payment->due_at->isPast();
            $waiting = $payment->type === 'balance' && $deposit->status !== 'paid';

            if ($payment->status === 'paid') {
                $pill = ['paid', 'Paid'];
            } elseif ($payment->status !== 'pending') {
                $pill = [$payment->status, ucfirst($payment->status)];
            } elseif ($overdue) {
                $pill = ['failed', 'Overdue'];
            } elseif ($waiting) {
                $pill = ['neutral', 'After the deposit'];
            } elseif ($days === 0) {
                $pill = ['warning', 'Due today'];
            } else {
                $pill = ['warning', 'Due in ' . $days . ' ' . Str::plural('day', $days)];
            }

            $parts[] = [
                'payment' => $payment,
                'title' => $payment->type === 'deposit' ? 'Deposit (50%)' : 'Balance',
                'pill' => $pill,
                'overdue' => $overdue,
                'canPay' => $payment->status === 'pending' && ! $overdue && ! $waiting,
                'remind' => $payment->status === 'pending' && ! $overdue && $payment->due_at->lte(now()->addDays(3)),
            ];
        }

        $total = (float) $deposit->amount + (float) $balance->amount;
        $paid = collect([$deposit, $balance])->where('status', 'paid')->sum(fn ($payment) => (float) $payment->amount);

        return view('payment.event-deposit', compact('booking', 'deposit', 'balance', 'parts', 'total', 'paid'));
    }

    public function dueDates(Booking $booking, $approvedAt)
    {
        $earliest = now()->addDay();
        $weekBefore = $booking->starts_at->copy()->subDays(7);

        return [
            'deposit' => $approvedAt->copy()->addDays(14)->min($weekBefore)->max($earliest),
            'balance' => $weekBefore->copy()->max($earliest),
        ];
    }

    public function createParts(Booking $booking, $approvedAt = null)
    {
        $full = $this->breakdown($booking, null);
        $due = $this->dueDates($booking, $approvedAt ?? now());
        $deposit = ['type' => 'deposit', 'status' => 'pending', 'due_at' => $due['deposit']];
        $balance = ['type' => 'balance', 'status' => 'pending', 'due_at' => $due['balance']];

        foreach (['subtotal', 'discount', 'sst', 'fee'] as $field) {
            $deposit[$field] = round($full[$field] / 2, 2);
        }

        $deposit['amount'] = round($deposit['subtotal'] - $deposit['discount'] + $deposit['sst'] + $deposit['fee'], 2);

        foreach (['subtotal', 'discount', 'sst', 'fee', 'amount'] as $field) {
            $balance[$field] = round($full[$field] - $deposit[$field], 2);
        }

        $booking->payments()->create($deposit);
        $booking->payments()->create($balance);
    }
}
