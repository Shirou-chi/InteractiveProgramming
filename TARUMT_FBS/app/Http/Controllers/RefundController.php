<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\RefundService;
use App\Support\ListTools;
use App\States\BookingContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RefundController extends Controller
{
    const REJECTED_MESSAGE = 'Your refund for this payment was rejected. Please contact the sports office.';

    const STATUSES = ['' => 'All statuses', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    const SORTS = ['newest' => 'Newest', 'oldest' => 'Oldest', 'amount-high' => 'Amount high-low', 'amount-low' => 'Amount low-high'];

    public function create(Request $request)
    {
        if (! $request->filled('payment')) {
            return redirect()->route('payment.history')->with('warning', 'Pick a payment to refund.');
        }

        $payment = $this->findPaidPayment($request->integer('payment'));

        if (RefundService::hasOpenRefund($payment)) {
            return redirect()->route('payment.history')->with('warning', 'A refund is already requested for that payment.');
        }

        if ($payment->hasRejectedRequest()) {
            return redirect()->route('payment.history')->with('warning', self::REJECTED_MESSAGE);
        }

        $shares = $payment->shares()->with('member.user')->where('status', 'paid')->get();

        return view('payment.refund-request', compact('payment', 'shares'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'payment_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:255'],
            'confirm' => ['accepted'],
        ], [
            'reason.required' => 'Tell us what happened.',
            'reason.max' => 'Keep it under 255 characters.',
            'confirm.accepted' => 'Tick the box to confirm.',
        ], [
            'reason' => 'what happened',
        ]);

        // "Automatic:" marks system refunds, so a member's reason can't start with it.
        $reason = trim(preg_replace('/^\s*Automatic:/i', '', $data['reason']));

        if ($reason === '') {
            return back()->withInput()->withErrors(['reason' => 'Please tell us why.']);
        }

        $payment = $this->findPaidPayment($data['payment_id']);

        if (RefundService::hasOpenRefund($payment)) {
            return redirect()->route('payment.history')->with('warning', 'A refund is already requested for that payment.');
        }

        if ($payment->hasRejectedRequest()) {
            return redirect()->route('payment.history')->with('warning', self::REJECTED_MESSAGE);
        }

        Refund::create([
            'payment_id' => $payment->id,
            'amount' => $payment->amount,
            'reason' => $reason,
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        return redirect()->route('payment.history')->with('status', 'Refund request sent. An admin will review it.');
    }

    public function mine(Request $request)
    {
        $memberId = Member::current()?->user_id;
        $filters = $this->mineFilters($request);

        $refunds = $this->mineQuery($memberId, $filters)
            ->paginate(10)
            ->withQueryString();

        if ($refunds->currentPage() > $refunds->lastPage() && $refunds->total() > 0) {
            return redirect()->route('payment.refunds', array_merge($request->query(), ['page' => $refunds->lastPage()]));
        }

        $hasFilters = $filters['q'] !== '' || $filters['status'] || $filters['from'] || $filters['to'];

        return ListTools::listView($request, 'payment.refunds', 'payment.partials.refunds-list', compact('refunds', 'memberId', 'filters', 'hasFilters'));
    }

    public function exportMine(Request $request)
    {
        [$headings, $rows] = $this->mineRows(Member::current()?->user_id, $this->mineFilters($request));

        return ListTools::csv('my-refunds-' . today()->toDateString() . '.csv', array_merge([$headings], $rows));
    }

    public function printMine(Request $request)
    {
        $filters = $this->mineFilters($request);
        [$headings, $rows] = $this->mineRows(Member::current()?->user_id, $filters);

        $lines = ListTools::filterLines([
            'Search' => $filters['q'],
            'Status' => $filters['status'] === '' ? '' : self::STATUSES[$filters['status']],
            'From' => $filters['from'],
            'To' => $filters['to'],
            'Sorted by' => self::SORTS[$filters['sort']],
        ]);

        return ListTools::printPage('My refunds', $lines, $headings, $rows);
    }

    private function mineFilters(Request $request)
    {
        return [
            'q' => ListTools::text($request->query('q')),
            'status' => ListTools::pick($request->query('status'), self::STATUSES, ''),
            'from' => ListTools::date($request->query('from')),
            'to' => ListTools::date($request->query('to')),
            'sort' => ListTools::pick($request->query('sort'), self::SORTS, 'newest'),
        ];
    }

    private function mineQuery($memberId, array $filters)
    {
        $query = Refund::with('payment.booking.unit.facility', 'payment.shares.member.user')
            ->where(function ($query) use ($memberId) {
                $query->whereHas('payment.booking', function ($query) use ($memberId) {
                    $query->where('member_id', $memberId);
                })->orWhereHas('payment.shares', function ($query) use ($memberId) {
                    $query->where('member_id', $memberId)->whereIn('status', ['paid', 'refunded']);
                });
            });

        if ($filters['q'] !== '') {
            $query->whereHas('payment.booking.unit', ListTools::unitLike($filters['q']));
        }

        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if ($filters['from'] !== '') {
            $query->whereDate('requested_at', '>=', $filters['from']);
        }

        if ($filters['to'] !== '') {
            $query->whereDate('requested_at', '<=', $filters['to']);
        }

        $shownAmount = 'case when (select bookings.member_id from payments join bookings on bookings.id = payments.booking_id where payments.id = refunds.payment_id) = ? then refunds.amount else (select payment_shares.amount from payment_shares where payment_shares.payment_id = refunds.payment_id and payment_shares.member_id = ? limit 1) end';

        if ($filters['sort'] === 'oldest') {
            $query->orderBy('requested_at')->orderBy('id');
        } elseif ($filters['sort'] === 'amount-high') {
            $query->orderByRaw($shownAmount . ' desc', [$memberId, $memberId])->orderByDesc('id');
        } elseif ($filters['sort'] === 'amount-low') {
            $query->orderByRaw($shownAmount . ' asc', [$memberId, $memberId])->orderByDesc('id');
        } else {
            $query->orderByDesc('requested_at')->orderByDesc('id');
        }

        return $query;
    }

    private function mineRows($memberId, array $filters)
    {
        $headings = ['Requested', 'Facility', 'Unit', 'Booking time', 'Refund for', 'Status', 'Amount (RM)'];
        $rows = [];

        foreach ($this->mineQuery($memberId, $filters)->get() as $refund) {
            $booking = $refund->payment->booking;
            $isBooker = $booking->member_id == $memberId;
            $amount = $isBooker ? $refund->amount : $refund->payment->shares->where('member_id', $memberId)->first()->amount;

            $rows[] = [
                $refund->requested_at->format('Y-m-d'),
                $booking->unit->facility->name,
                $booking->unit->name,
                $booking->starts_at->format('Y-m-d H:i') . '-' . $booking->ends_at->format('H:i'),
                $isBooker ? 'Your booking' : 'Your share',
                ucfirst($refund->status),
                number_format($amount, 2, '.', ''),
            ];
        }

        return [$headings, $rows];
    }

    public function index(Request $request)
    {
        abort_unless(Admin::current(), 403);

        $refunds = Refund::with('payment.booking.unit.facility', 'payment.booking.member.user')
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->orderByRaw("case when status = 'pending' then requested_at end")
            ->orderByDesc('requested_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        if ($refunds->currentPage() > $refunds->lastPage() && $refunds->total() > 0) {
            return redirect()->route('payment.admin.refunds', array_merge($request->query(), ['page' => $refunds->lastPage()]));
        }

        $selected = Refund::with('payment.booking.unit.facility', 'payment.booking.member.user', 'payment.shares.member.user')->find($request->integer('refund')) ?? $refunds->first();
        $pendingCount = Refund::where('status', 'pending')->count();
        $approvedTotal = Refund::where('status', 'approved')->sum('amount');

        return view('payment.admin.refunds', compact('refunds', 'pendingCount', 'selected', 'approvedTotal'));
    }

    public function approve(Request $request, Refund $refund)
    {
        abort_unless(Admin::current(), 403);

        if ($refund->status !== 'pending') {
            abort(404);
        }

        $admin = Admin::current();

        if (! $admin) {
            abort(403);
        }

        $unfinishedSplit = $refund->payment->status === 'pending'
            && $refund->payment->shares()->where('status', 'paid')->exists();

        if ($refund->payment->status !== 'paid' && ! $unfinishedSplit) {
            return redirect()->route('payment.admin.refunds', ['page' => max(1, $request->integer('page')), 'refund' => $refund->id])
                ->withErrors(['refund' => 'This payment is no longer paid, so it cannot be refunded.']);
        }

        $result = RefundService::refundPayment($refund->payment);

        if (! $result['ok']) {
            return redirect()->route('payment.admin.refunds', ['page' => max(1, $request->integer('page')), 'refund' => $refund->id])
                ->withErrors(['stripe' => $result['message']]);
        }

        $refund->update(['status' => 'approved', 'reviewed_by' => $admin->user_id]);

        $cancelled = DB::transaction(function () use ($refund) {
            if ($refund->payment->type === 'equipment') {
                $refund->payment->rentalItems()->whereNull('return_status')->update(['return_status' => 'cancelled']);

                return null;
            }

            $booking = Booking::lockForUpdate()->find($refund->payment->booking_id);

            if ($booking && in_array($booking->status, ['pending', 'confirmed']) && $booking->starts_at->isFuture()) {
                (new BookingContext($booking))->cancel();

                return $booking;
            }

            return null;
        });

        if ($cancelled) {
            RefundService::refundBooking($cancelled, 'Booking cancelled after an approved refund');
        }

        return redirect()->route('payment.admin.refunds', ['page' => max(1, $request->integer('page')), 'refund' => $refund->id])
            ->with('status', 'Refund of RM' . number_format($refund->amount, 2) . ' approved.');
    }

    public function reject(Request $request, Refund $refund)
    {
        abort_unless(Admin::current(), 403);

        if ($refund->status !== 'pending') {
            abort(404);
        }

        $admin = Admin::current();

        if (! $admin) {
            abort(403);
        }

        $refund->update(['status' => 'rejected', 'reviewed_by' => $admin->user_id]);

        return redirect()->route('payment.admin.refunds', ['page' => max(1, $request->integer('page')), 'refund' => $refund->id])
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
}
