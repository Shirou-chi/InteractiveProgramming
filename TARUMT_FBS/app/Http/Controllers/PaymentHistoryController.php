<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentShare;
use App\Models\Refund;
use App\Support\ListTools;
use Illuminate\Http\Request;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class PaymentHistoryController extends Controller
{
    const TYPES = ['' => 'All types', 'booking' => 'Booking', 'equipment' => 'Equipment', 'deposit' => 'Event deposit', 'balance' => 'Event balance', 'split' => 'Split share'];

    const STATUSES = ['' => 'All statuses', 'paid' => 'Paid', 'pending' => 'Pending', 'partially_refunded' => 'Partly refunded', 'refunded' => 'Refunded', 'expired' => 'Expired'];

    const SORTS = ['newest' => 'Newest', 'oldest' => 'Oldest', 'amount-high' => 'Amount high-low', 'amount-low' => 'Amount low-high'];

    public function index(Request $request)
    {
        $memberId = Member::current()?->user_id;
        $filters = $this->filters($request);

        $payments = $this->paymentQuery($filters)
            ->paginate(10)
            ->withQueryString();

        if ($payments->currentPage() > $payments->lastPage() && $payments->total() > 0) {
            return redirect()->route('payment.history', array_merge($request->query(), ['page' => $payments->lastPage()]));
        }

        $paidThisYear = Payment::whereHas('booking', function ($query) {
            $query->where('member_id', Member::current()?->user_id);
        })
            ->doesntHave('shares')
            ->whereIn('status', ['paid', 'partially_refunded'])
            ->whereBetween('paid_at', [now()->startOfYear(), now()->endOfYear()])
            ->sum('amount');

        $paidThisYear = $paidThisYear - Refund::where('status', 'approved')
            ->whereHas('payment', function ($query) {
                $query->whereHas('booking', function ($query) {
                    $query->where('member_id', Member::current()?->user_id);
                })
                    ->doesntHave('shares')
                    ->where('status', 'partially_refunded')
                    ->whereBetween('paid_at', [now()->startOfYear(), now()->endOfYear()]);
            })
            ->sum('amount');

        $paidThisYear = $paidThisYear + PaymentShare::where('member_id', $memberId)
            ->where('status', 'paid')
            ->whereBetween('updated_at', [now()->startOfYear(), now()->endOfYear()])
            ->sum('amount');

        $friendShares = $this->shareQuery($filters)->get();

        $byAmount = in_array($filters['sort'], ['amount-high', 'amount-low']);

        $months = $payments->getCollection()->groupBy(function ($payment) use ($byAmount) {
            return $byAmount ? '' : $payment->created_at->format('F Y');
        });

        $hasFilters = $filters['q'] !== '' || $filters['type'] || $filters['status'] || $filters['from'] || $filters['to'];

        return ListTools::listView($request, 'payment.history', 'payment.partials.history-list', compact('payments', 'months', 'paidThisYear', 'friendShares', 'filters', 'hasFilters'));
    }

    public function exportCsv(Request $request)
    {
        [$headings, $rows] = $this->exportRows($this->filters($request));

        return ListTools::csv('my-payments-' . today()->toDateString() . '.csv', array_merge([$headings], $rows));
    }

    public function printList(Request $request)
    {
        $filters = $this->filters($request);
        [$headings, $rows] = $this->exportRows($filters);

        $lines = ListTools::filterLines([
            'Search' => $filters['q'],
            'Type' => $filters['type'] === '' ? '' : self::TYPES[$filters['type']],
            'Status' => $filters['status'] === '' ? '' : self::STATUSES[$filters['status']],
            'From' => $filters['from'],
            'To' => $filters['to'],
            'Sorted by' => self::SORTS[$filters['sort']],
        ]);

        return ListTools::printPage('My payments', $lines, $headings, $rows);
    }

    private function filters(Request $request)
    {
        return [
            'q' => ListTools::text($request->query('q')),
            'type' => ListTools::pick($request->query('type'), self::TYPES, ''),
            'status' => ListTools::pick($request->query('status'), self::STATUSES, ''),
            'from' => ListTools::date($request->query('from')),
            'to' => ListTools::date($request->query('to')),
            'sort' => ListTools::pick($request->query('sort'), self::SORTS, 'newest'),
        ];
    }

    private function paymentQuery(array $filters)
    {
        $query = Payment::with('booking.unit.facility', 'refunds', 'shares')
            ->whereHas('booking', function ($query) {
                $query->where('member_id', Member::current()?->user_id);
            });

        if ($filters['q'] !== '') {
            $query->where(function ($query) use ($filters) {
                $query->where('receipt_no', 'like', '%' . $filters['q'] . '%')
                    ->orWhereHas('booking.unit', ListTools::unitLike($filters['q']));
            });
        }

        if ($filters['type'] === 'split') {
            $query->has('shares');
        } elseif ($filters['type'] === 'booking') {
            $query->where('type', 'booking')->doesntHave('shares');
        } elseif ($filters['type'] !== '') {
            $query->where('type', $filters['type']);
        }

        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if ($filters['from'] !== '') {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if ($filters['to'] !== '') {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        if ($filters['sort'] === 'oldest') {
            $query->orderBy('id');
        } elseif ($filters['sort'] === 'amount-high') {
            $query->orderByDesc('amount')->orderByDesc('id');
        } elseif ($filters['sort'] === 'amount-low') {
            $query->orderBy('amount')->orderByDesc('id');
        } else {
            $query->orderByDesc('id');
        }

        return $query;
    }

    private function shareQuery(array $filters)
    {
        $memberId = Member::current()?->user_id;

        $query = PaymentShare::with('payment.booking.unit.facility')
            ->where('member_id', $memberId)
            ->whereIn('status', ['paid', 'refunded'])
            ->whereHas('payment.booking', function ($query) use ($memberId) {
                $query->where('member_id', '!=', $memberId);
            })
            ->latest('id');

        if ($filters['type'] !== '' && $filters['type'] !== 'split') {
            $query->whereRaw('0 = 1');
        }

        if ($filters['q'] !== '') {
            $query->whereHas('payment.booking.unit', ListTools::unitLike($filters['q']));
        }

        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if ($filters['from'] !== '') {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if ($filters['to'] !== '') {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        return $query;
    }

    private function exportRows(array $filters)
    {
        $headings = ['Date', 'Receipt no', 'Facility', 'Unit', 'Type', 'Status', 'Method', 'Amount (RM)'];
        $rows = [];

        $items = $this->paymentQuery($filters)->get()->concat($this->shareQuery($filters)->get());

        if ($filters['sort'] === 'amount-high') {
            $items = $items->sortByDesc('amount');
        } elseif ($filters['sort'] === 'amount-low') {
            $items = $items->sortBy('amount');
        } elseif ($filters['sort'] === 'oldest') {
            $items = $items->sortBy(fn ($item) => $item->created_at->timestamp);
        } else {
            $items = $items->sortByDesc(fn ($item) => $item->created_at->timestamp);
        }

        foreach ($items as $item) {
            if ($item instanceof Payment) {
                $unit = $item->booking->unit;
                $rows[] = [$item->created_at->format('Y-m-d'), $item->receipt_no, $unit->facility->name, $unit->name, $item->typeLabel(), ucfirst($item->status), $item->methodLabel(), number_format($item->amount, 2, '.', '')];
            } else {
                $unit = $item->payment->booking->unit;
                $rows[] = [$item->created_at->format('Y-m-d'), '', $unit->facility->name, $unit->name, 'Split share', ucfirst($item->status), '', number_format($item->amount, 2, '.', '')];
            }
        }

        return [$headings, $rows];
    }

    public function receipt(Payment $payment)
    {
        if (! in_array($payment->status, ['paid', 'partially_refunded']) || $payment->booking->member_id != Member::current()?->user_id) {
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
        if (! in_array($payment->status, ['paid', 'partially_refunded']) || $payment->booking->member_id != Member::current()?->user_id) {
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
