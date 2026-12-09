<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentShare;
use Illuminate\Http\Request;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class PaymentHistoryController extends Controller
{
    public function index(Request $request)
    {
        $memberId = Member::current()?->user_id;

        $payments = Payment::with('booking.unit.facility', 'refunds', 'shares')
            ->whereHas('booking', function ($query) {
                $query->where('member_id', Member::current()?->user_id);
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        if ($payments->currentPage() > $payments->lastPage() && $payments->total() > 0) {
            return redirect()->route('payment.history', array_merge($request->query(), ['page' => $payments->lastPage()]));
        }

        $paidThisYear = Payment::whereHas('booking', function ($query) {
            $query->where('member_id', Member::current()?->user_id);
        })
            ->doesntHave('shares')
            ->where('status', 'paid')
            ->whereBetween('paid_at', [now()->startOfYear(), now()->endOfYear()])
            ->sum('amount');

        $paidThisYear = $paidThisYear + PaymentShare::where('member_id', $memberId)
            ->where('status', 'paid')
            ->whereBetween('updated_at', [now()->startOfYear(), now()->endOfYear()])
            ->sum('amount');

        $friendShares = PaymentShare::with('payment.booking.unit.facility')
            ->where('member_id', $memberId)
            ->whereIn('status', ['paid', 'refunded'])
            ->whereHas('payment.booking', function ($query) use ($memberId) {
                $query->where('member_id', '!=', $memberId);
            })
            ->latest('id')
            ->get();

        $months = $payments->getCollection()->groupBy(function ($payment) {
            return $payment->created_at->format('F Y');
        });

        return view('payment.history', compact('payments', 'months', 'paidThisYear', 'friendShares'));
    }

    public function receipt(Payment $payment)
    {
        if ($payment->status !== 'paid' || $payment->booking->member_id != Member::current()?->user_id) {
            abort(404);
        }

        $payment->load('booking.unit.facility', 'booking.member.user', 'promoCode', 'rentalItems.equipment');

        return view('payment.success', ['payment' => $payment, 'receiptMode' => true]);
    }

    public function shareReceipt(PaymentShare $share)
    {
        if ($share->status !== 'paid' || $share->member_id != Member::current()?->user_id) {
            abort(404);
        }

        $share->load('payment.booking.unit.facility', 'payment.booking.member.user', 'member.user');

        return view('payment.share-receipt', ['share' => $share, 'paidWith' => $this->shareMethod($share)]);
    }

    private function shareMethod(PaymentShare $share)
    {
        if (! $share->reference || ! config('services.stripe.secret')) {
            return 'Online payment';
        }

        try {
            $stripe = new StripeClient(config('services.stripe.secret'));
            $intent = $stripe->paymentIntents->retrieve($share->reference, ['expand' => ['latest_charge']]);
            $details = $intent->latest_charge->payment_method_details;
        } catch (ApiErrorException $e) {
            return 'Online payment';
        }

        if ($details->type === 'card') {
            return 'Card ending ' . $details->card->last4;
        } elseif ($details->type === 'fpx') {
            return 'FPX';
        } elseif ($details->type === 'grabpay') {
            return 'GrabPay';
        }

        return 'Online payment';
    }

    public function calendar(Payment $payment)
    {
        if ($payment->status !== 'paid' || $payment->booking->member_id != Member::current()?->user_id) {
            abort(404);
        }

        $payment->load('booking.unit.facility');
        $booking = $payment->booking;
        $facility = $booking->unit->facility;

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//TAR UMT Facility Booking//EN',
            'BEGIN:VEVENT',
            'UID:payment-' . $payment->id . '@' . parse_url(config('app.url'), PHP_URL_HOST),
            'DTSTAMP:' . now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:' . $booking->starts_at->copy()->shiftTimezone('Asia/Kuala_Lumpur')->utc()->format('Ymd\THis\Z'),
            'DTEND:' . $booking->ends_at->copy()->shiftTimezone('Asia/Kuala_Lumpur')->utc()->format('Ymd\THis\Z'),
            'SUMMARY:' . $this->icsText($facility->name . ' ' . $booking->unit->name . ' booking'),
            'LOCATION:' . $this->icsText($facility->building),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return response(implode("\r\n", $lines) . "\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="booking-' . $booking->id . '.ics"',
        ]);
    }

    public static function googleCalendarUrl($booking)
    {
        $facility = $booking->unit->facility;
        $start = $booking->starts_at->copy()->shiftTimezone('Asia/Kuala_Lumpur')->utc()->format('Ymd\THis\Z');
        $end = $booking->ends_at->copy()->shiftTimezone('Asia/Kuala_Lumpur')->utc()->format('Ymd\THis\Z');

        return 'https://calendar.google.com/calendar/render?' . http_build_query([
            'action' => 'TEMPLATE',
            'text' => $facility->name . ' ' . $booking->unit->name . ' booking',
            'dates' => $start . '/' . $end,
            'location' => $facility->building,
        ]);
    }

    private function icsText($text)
    {
        return str_replace(['\\', ',', ';', "\r\n", "\n"], ['\\\\', '\,', '\;', '\n', '\n'], $text);
    }
}
