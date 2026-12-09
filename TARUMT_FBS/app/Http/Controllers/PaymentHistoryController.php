<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentHistoryController extends Controller
{
    public function index(Request $request)
    {
        $payments = Payment::with('booking.unit.facility', 'refunds')
            ->withCount('shares')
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
            ->where('status', 'paid')
            ->whereBetween('paid_at', [now()->startOfYear(), now()->endOfYear()])
            ->sum('amount');

        $months = $payments->getCollection()->groupBy(function ($payment) {
            return $payment->created_at->format('F Y');
        });

        return view('payment.history', compact('payments', 'months', 'paidThisYear'));
    }

    public function receipt(Payment $payment)
    {
        if ($payment->status !== 'paid' || $payment->booking->member_id != Member::current()?->user_id) {
            abort(404);
        }

        $payment->load('booking.unit.facility', 'booking.member.user', 'promoCode', 'rentalItems.equipment');

        return view('payment.success', ['payment' => $payment, 'receiptMode' => true]);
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

    private function icsText($text)
    {
        return str_replace(['\\', ',', ';', "\r\n", "\n"], ['\\\\', '\,', '\;', '\n', '\n'], $text);
    }
}
