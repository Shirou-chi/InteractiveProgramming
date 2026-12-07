<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Price;
use App\Models\PromoCode;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function show(Request $request)
    {
        $request->validate(['promo' => ['nullable', 'string', 'max:32']]);

        if ($request->filled('booking')) {
            $booking = $this->findBooking($request->integer('booking'));
        } else {
            $booking = Member::current()?->bookings()->where('status', '!=', 'cancelled')
                ->whereDoesntHave('payments', function ($query) {
                    $query->where('status', 'paid');
                })
                ->orderBy('starts_at')
                ->first();

            if (! $booking) {
                return view('payment.checkout', ['booking' => null]);
            }
        }

        if ($this->isPaid($booking)) {
            return redirect()->route('payment.checkout')->with('status', 'That booking is already paid.');
        }

        $code = $request->input('promo');
        $promo = null;
        $promoError = null;

        if ($code) {
            $promo = $this->findPromo($code);

            if (! $promo) {
                $promoError = $code . " isn't a valid promo code right now. Your price hasn't changed.";
            }
        }

        $breakdown = $this->breakdown($booking, $promo);

        return view('payment.checkout', compact('booking', 'breakdown', 'promo', 'code', 'promoError'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'booking_id' => ['required', 'integer'],
            'promo_code' => ['nullable', 'string', 'max:32'],
        ]);

        $booking = $this->findBooking($data['booking_id']);

        if ($this->isPaid($booking)) {
            return redirect()->route('payment.checkout')->with('status', 'That booking is already paid.');
        }

        $promo = null;

        if (! empty($data['promo_code'])) {
            $promo = $this->findPromo($data['promo_code']);

            if (! $promo) {
                return redirect()->route('payment.checkout', ['booking' => $booking->id, 'promo' => $data['promo_code']]);
            }
        }

        $breakdown = $this->breakdown($booking, $promo);

        $payment = Payment::updateOrCreate(
            ['booking_id' => $booking->id, 'type' => 'booking', 'status' => 'pending'],
            [
                'subtotal' => $breakdown['subtotal'],
                'discount' => $breakdown['discount'],
                'sst' => $breakdown['sst'],
                'fee' => $breakdown['fee'],
                'amount' => $breakdown['amount'],
                'promo_code_id' => $promo?->id,
                'due_at' => now()->addMinutes(15),
            ]
        );

        return redirect()->route('payment.gateway', ['payment' => $payment->id]);
    }

    private function findBooking($id)
    {
        $booking = Member::current()?->bookings()->where('status', '!=', 'cancelled')->with('unit.facility')->find($id);

        if (! $booking) {
            abort(404);
        }

        return $booking;
    }

    private function isPaid(Booking $booking)
    {
        return $booking->payments()->where('status', 'paid')->exists();
    }

    private function findPromo($code)
    {
        $promo = PromoCode::where('code', strtoupper($code))
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())
            ->first();

        if ($promo && $promo->max_uses !== null && $promo->payments()->where('status', 'paid')->count() >= $promo->max_uses) {
            return null;
        }

        return $promo;
    }

    private function breakdown(Booking $booking, $promo)
    {
        $dayType = $booking->starts_at->isWeekend() ? 'weekend' : 'weekday';
        $hours = $booking->starts_at->diffInHours($booking->ends_at);

        $price = Price::where('facility_id', $booking->unit->facility_id)
            ->where('role', $booking->booking_as)
            ->where('day_type', $dayType)
            ->firstOrFail();

        $subtotal = round((float) $price->amount * $hours, 2);

        $discount = 0;

        if ($promo) {
            if ($promo->discount_type === 'percent') {
                $discount = $subtotal * (float) $promo->discount_value / 100;
            } else {
                $discount = (float) $promo->discount_value;
            }

            $discount = round(min($discount, $subtotal), 2);
        }

        $sst = round(($subtotal - $discount) * 0.06, 2);
        $fee = 2.00;
        $amount = round($subtotal - $discount + $sst + $fee, 2);

        return [
            'day_type' => $dayType,
            'hours' => $hours,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'sst' => $sst,
            'fee' => $fee,
            'amount' => $amount,
        ];
    }
}
