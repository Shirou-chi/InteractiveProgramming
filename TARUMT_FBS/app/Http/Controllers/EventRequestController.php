<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Unit;
use App\Observers\NotificationCenter;
use App\Services\BookingRules;
use App\Services\ClosureConflictProcessor;
use App\Services\EmailService;
use App\Services\RefundService;
use App\States\BookingContext;
use App\States\BookingStateException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EventRequestController extends Controller
{
    const PENDING_PER_PAGE = 8;

    private const MAX_DAYS = 7;

    public function create(Request $request)
    {
        $venues = [];
        $hours = [];
        $facilities = [];
        $venueFacilities = [];
        $role = BookingRules::roleOf($this->member());

        foreach ($this->venueUnits() as $unit) {
            $venues[$unit->id] = $unit->name;
            $hours[$unit->id] = $this->hoursFor($unit) + [
                'rateWeekday' => BookingRules::eventRate($unit->facility, 'weekday', $role),
                'rateWeekend' => BookingRules::eventRate($unit->facility, 'weekend', $role),
            ];
            $facilities[$unit->facility_id] = $unit->facility->name;
            $venueFacilities[$unit->id] = $unit->facility_id;
        }

        $facilityId = array_key_exists($request->integer('facility'), $facilities) ? $request->integer('facility') : array_key_first($facilities);

        return view('booking.event-request', compact('venues', 'hours', 'facilities', 'venueFacilities', 'facilityId'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'unit_id' => ['required', 'integer'],
            'date' => $this->dateRules(),
            'end_date' => $this->endDateRules(),
            'from' => ['required', 'date_format:H:i', 'regex:/:00$/'],
            'to' => ['required', 'date_format:H:i', 'regex:/:00$/', 'after:from'],
            'purpose' => ['required', 'string', 'max:255'],
        ], $this->timeMessages() + [
            'purpose.required' => 'Add the event name and what it is for.',
            'purpose.max' => 'Keep the event name and purpose under 255 characters.',
        ]);

        BookingRules::expireOverdueEvents();

        $member = $this->member();
        $unit = $this->venueUnits()->firstWhere('id', $data['unit_id']);

        if (! $unit) {
            abort(404);
        }

        $role = BookingRules::roleOf($member);

        if ($role !== 'alumni' && ! BookingRules::canBook($unit->facility, $role)) {
            return back()->withInput()->withErrors(['unit_id' => ucfirst($role) . ' members cannot book ' . $unit->facility->name . '.']);
        }

        if (BookingRules::isBanned($member)) {
            return redirect()->route('booking.banned', ['facility' => $unit->facility->id]);
        }

        $startsAt = Carbon::parse($data['date'] . ' ' . $data['from']);
        $endsAt = Carbon::parse(($data['end_date'] ?? $data['date']) . ' ' . $data['to']);

        $timeError = $this->rangeError($startsAt, $endsAt) ?? $this->timeError($unit, $data['from'], $data['to']);

        if ($timeError) {
            return back()->withInput()->withErrors($timeError);
        }

        BookingRules::hallFacilities();
        $booking = DB::transaction(function () use ($unit, $member, $role, $startsAt, $endsAt, $data) {
            if (! BookingRules::hasRoom($unit, $startsAt, $endsAt)) {
                return null;
            }

            return Booking::create([
                'member_id' => $member->user_id,
                'approved_by' => null,
                'unit_id' => $unit->id,
                'booking_as' => $role,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'pending',
                'purpose' => $data['purpose'],
                'qr_token' => Str::random(32),
            ]);
        });

        if (! $booking) {
            return back()->withInput()->withErrors(['from' => 'That venue is booked or closed at that time. Pick another time.']);
        }

        return redirect()->route('booking.event-status')->with('status', 'Request sent. The Sports Office will reply here.');
    }

    public function index(Request $request)
    {
        $request->validate(['filter' => ['nullable', 'in:upcoming,past,cancelled']]);

        $filter = $request->input('filter', 'upcoming');

        $query = $this->member()->bookings()
            ->with('unit.facility', 'payments')
            ->whereNotNull('purpose');

        if ($filter === 'cancelled') {
            $query->where('status', 'cancelled')->orderByDesc('starts_at');
        } elseif ($filter === 'past') {
            $query->where('status', '!=', 'cancelled')->where('ends_at', '<=', now())->orderByDesc('starts_at');
        } else {
            $query->where('status', '!=', 'cancelled')->where('ends_at', '>', now())->orderBy('starts_at');
        }

        $events = $query->orderByDesc('id')->paginate(6)->withQueryString();

        return view('booking.event-status', compact('events', 'filter'));
    }

    public function rescheduleForm($booking)
    {
        BookingRules::expireOverdueEvents();

        $event = $this->myEvent($booking);

        if (! $this->canMove($event)) {
            return redirect()->route('booking.event-status')->withErrors(['event' => 'This event can no longer be moved.']);
        }

        $venues = [$event->unit_id => $event->unit->facility->name . ' · ' . $event->unit->name];
        $hours = [$event->unit_id => $this->hoursFor($event->unit)];

        return view('booking.event-request', compact('venues', 'hours', 'event'));
    }

    public function reschedule(Request $request, $booking)
    {
        $event = $this->myEvent($booking);

        $data = $request->validate([
            'date' => $this->dateRules(),
            'end_date' => $this->endDateRules(),
            'from' => ['required', 'date_format:H:i', 'regex:/:00$/'],
            'to' => ['required', 'date_format:H:i', 'regex:/:00$/', 'after:from'],
        ], $this->timeMessages());

        BookingRules::expireOverdueEvents();
        $event->refresh();

        if (! $this->canMove($event)) {
            return redirect()->route('booking.event-status')->withErrors(['event' => 'This event can no longer be moved.']);
        }

        $startsAt = Carbon::parse($data['date'] . ' ' . $data['from']);
        $endsAt = Carbon::parse(($data['end_date'] ?? $data['date']) . ' ' . $data['to']);

        $timeError = $this->rangeError($startsAt, $endsAt) ?? $this->timeError($event->unit, $data['from'], $data['to']);

        if ($timeError) {
            return back()->withInput()->withErrors($timeError);
        }

        if ($startsAt->eq($event->starts_at) && $endsAt->eq($event->ends_at)) {
            return back()->withInput()->withErrors(['date' => 'That is the time you already have. Pick a different one.']);
        }

        BookingRules::hallFacilities();
        $error = DB::transaction(function () use ($event, $startsAt, $endsAt) {
            $fresh = Booking::lockForUpdate()->find($event->id);

            if (! $this->canMove($fresh)) {
                return ['from' => 'This event can no longer be moved.'];
            }

            $moved = new Booking(['purpose' => $fresh->purpose, 'starts_at' => $startsAt, 'ends_at' => $endsAt]);
            $samePrice = $moved->totalHours() == $fresh->totalHours() && $this->weekendDays($moved) == $this->weekendDays($fresh);

            if ($fresh->approved_by && ! $samePrice) {
                return ['date' => 'An approved event keeps its price, so it must stay ' . (int) $fresh->totalHours() . ' hours long in total and keep ' . $this->weekendDays($fresh) . ' weekend ' . Str::plural('day', $this->weekendDays($fresh)) . '. Cancel it and send a new request instead.'];
            }

            if (! BookingRules::hasRoom($event->unit, $startsAt, $endsAt, $fresh->id)) {
                return ['from' => 'That venue is booked or closed at that time. Pick another time.'];
            }

            $fresh->starts_at = $startsAt;
            $fresh->ends_at = $endsAt;
            $fresh->save();

            $this->moveDueDates($fresh);

            return null;
        });

        if ($error) {
            return back()->withInput()->withErrors($error);
        }

        $event->refresh();

        $this->tell(
            $event,
            'Your event was moved',
            $event->purpose . ' is now on ' . $this->when($event) . '.',
            'View request',
            route('booking.event-status'),
            [
                'heading' => 'Event moved',
                'badge' => $event->approved_by ? 'Approved' : 'Pending',
                'badgeTone' => $event->approved_by ? 'success' : 'info',
                'details' => ['Event' => $event->purpose] + EmailService::bookingDetails($event),
                'reference' => EmailService::bookingReference($event),
            ]
        );

        return redirect()->route('booking.event-status')->with('status', 'Moved to ' . $this->when($event) . '.');
    }

    public function cancel($booking)
    {
        $event = $this->myEvent($booking);

        try {
            $error = DB::transaction(function () use ($event) {
                $fresh = Booking::lockForUpdate()->find($event->id);

                if (! in_array($fresh->status, ['pending', 'confirmed']) || $fresh->starts_at->isPast()) {
                    return 'This event can no longer be cancelled.';
                }

                (new BookingContext($fresh))->cancel();

                return null;
            });
        } catch (BookingStateException $e) {
            $error = $e->getMessage();
        }

        if ($error) {
            return back()->withErrors(['event' => $error]);
        }

        $event->refresh();

        try {
            ClosureConflictProcessor::closeCheckout($event);
        } catch (\Throwable $e) {
            report($e);
        }

        $refundNote = $this->refundDeposit($event);

        $this->tell(
            $event,
            'Your event was cancelled',
            $event->purpose . ' on ' . $this->when($event) . ' was cancelled.' . $refundNote,
            'Send a new request',
            route('booking.event-request'),
            [
                'heading' => 'Event cancelled',
                'badge' => 'Cancelled',
                'badgeTone' => 'danger',
                'details' => ['Event' => $event->purpose] + EmailService::bookingDetails($event),
                'reference' => EmailService::bookingReference($event),
            ]
        );

        return redirect()->route('booking.event-status')->with('status', 'Event cancelled. The venue is free for others now.' . $refundNote);
    }

    public function pending(Request $request)
    {
        $this->admin();
        $request->validate(['booking' => ['nullable', 'integer'], 'page' => ['nullable', 'integer', 'min:1']]);

        BookingRules::expireOverdueEvents();

        $all = $this->pendingEvents()->get();
        $requests = $this->pendingPage($all, $request);
        $picked = $all->firstWhere('id', $request->integer('booking')) ?? $requests->first();

        return view('booking.admin.event-approval', compact('requests', 'picked'));
    }

    public function pendingList(Request $request)
    {
        $this->admin();
        $request->validate(['booking' => ['nullable', 'integer'], 'page' => ['nullable', 'integer', 'min:1']]);

        BookingRules::expireOverdueEvents();

        $all = $this->pendingEvents()->get();
        $requests = $this->pendingPage($all, $request);
        $picked = $all->firstWhere('id', $request->integer('booking'));

        return response()->json([
            'html' => view('booking.admin.partials.event-pending', compact('requests', 'picked'))->render(),
            'count' => $all->count(),
        ]);
    }

    // Splits the pending list into pages. Without a page number it opens the
    // page that holds the picked request, so the highlighted row stays visible.
    private function pendingPage($all, Request $request)
    {
        $perPage = self::PENDING_PER_PAGE;
        $lastPage = max(1, (int) ceil($all->count() / $perPage));

        if ($request->filled('page')) {
            $page = $request->integer('page');
        } else {
            $index = $all->search(fn ($event) => $event->id === $request->integer('booking'));
            $page = $index === false ? 1 : intdiv($index, $perPage) + 1;
        }

        $page = max(1, min($page, $lastPage));

        return new LengthAwarePaginator($all->forPage($page, $perPage)->values(), $all->count(), $perPage, $page, [
            'path' => route('booking.admin.event-approval'),
            'pageName' => 'page',
        ]);
    }

    public function history(Request $request)
    {
        $this->admin();

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['approved', 'rejected', 'cancelled'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        BookingRules::expireOverdueEvents();

        $query = $this->decidedEvents();
        $status = $filters['status'] ?? null;

        if ($status === 'approved') {
            $query->whereNotNull('approved_by')->where('status', '!=', 'cancelled');
        } elseif ($status === 'rejected') {
            $query->where('status', 'cancelled')->whereNull('approved_by')->whereNotNull('reject_reason');
        } elseif ($status === 'cancelled') {
            $query->where('status', 'cancelled')->where(function ($query) {
                $query->whereNotNull('approved_by')->orWhereNull('reject_reason');
            });
        }

        $search = trim($filters['q'] ?? '');

        if ($search !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';

            $query->where(function ($query) use ($like) {
                $query->whereRaw("purpose like ? escape '!'", [$like])
                    ->orWhereHas('member.user', function ($user) use ($like) {
                        $user->whereRaw("name like ? escape '!'", [$like])->orWhereRaw("email like ? escape '!'", [$like]);
                    })
                    ->orWhereHas('unit.facility', function ($facility) use ($like) {
                        $facility->whereRaw("name like ? escape '!'", [$like]);
                    });
            });
        }

        $events = $query->orderByDesc('id')->paginate(8)->withQueryString();

        return view('booking.admin.event-history', compact('events', 'filters'));
    }

    public function historyShow($booking)
    {
        $this->admin();

        $event = $this->decidedEvents()->with('approver.user')->findOrFail($booking);

        return view('booking.admin.event-history-show', compact('event'));
    }

    public function approve($booking)
    {
        $admin = $this->admin();
        $booking = $this->pendingEvents()->findOrFail($booking);

        BookingRules::hallFacilities();
        $error = DB::transaction(function () use ($booking, $admin) {
            $fresh = Booking::lockForUpdate()->find($booking->id);

            if (! $fresh || $fresh->status !== 'pending' || $fresh->approved_by) {
                return 'This request was already decided.';
            }

            if (! BookingRules::hasRoom($booking->unit, $fresh->starts_at, $fresh->ends_at, $fresh->id)) {
                return 'This request clashes with another booking or a closure, so it cannot be approved.';
            }

            $fresh->approved_by = $admin->user_id;
            $fresh->save();

            return null;
        });

        if ($error) {
            return back()->withErrors(['booking' => $error]);
        }

        $booking->refresh();

        $details = ['Event' => $booking->purpose] + EmailService::bookingDetails($booking);
        $deposit = $this->depositFor($booking);

        if ($deposit) {
            $details['Deposit amount'] = 'RM' . number_format($deposit->amount, 2);
            $details['Deposit due'] = $deposit->due_at->format('D j M Y, H:i');
        }

        $this->tell(
            $booking,
            'Your event request was approved',
            $booking->purpose . ' on ' . $this->when($booking) . ' was approved. Please pay the 50% deposit ' . $this->depositDeadline($booking) . '.',
            'Pay deposit',
            route('payment.event-deposit', ['booking' => $booking->id]),
            [
                'heading' => 'Event request approved',
                'badge' => 'Approved',
                'badgeTone' => 'success',
                'details' => $details,
                'reference' => EmailService::bookingReference($booking),
            ]
        );

        return redirect()->route('booking.admin.event-approval')->with('status', 'Approved: ' . $booking->purpose);
    }

    public function reject(Request $request, $booking)
    {
        $this->admin();
        $booking = $this->pendingEvents()->findOrFail($booking);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'reason.required' => 'Add a reason so the member knows why.',
            'reason.max' => 'Keep the reason under 255 characters.',
        ]);

        try {
            $error = DB::transaction(function () use ($booking, $data) {
                $fresh = Booking::lockForUpdate()->find($booking->id);

                if (! $fresh || $fresh->status !== 'pending' || $fresh->approved_by) {
                    return 'This request was already decided.';
                }

                $fresh->reject_reason = $data['reason'];
                (new BookingContext($fresh))->cancel();

                return null;
            });
        } catch (BookingStateException $e) {
            $error = $e->getMessage();
        }

        if ($error) {
            return back()->withErrors(['booking' => $error]);
        }

        $booking->refresh();

        $this->tell(
            $booking,
            'Your event request was rejected',
            $booking->purpose . ' on ' . $this->when($booking) . ' was rejected. Reason: ' . $data['reason'],
            'Send a new request',
            route('booking.event-request'),
            [
                'heading' => 'Event request rejected',
                'badge' => 'Rejected',
                'badgeTone' => 'danger',
                'details' => ['Event' => $booking->purpose] + EmailService::bookingDetails($booking) + ['Reason' => $booking->reject_reason],
                'reference' => EmailService::bookingReference($booking),
            ]
        );

        return redirect()->route('booking.admin.event-approval')->with('status', 'Rejected: ' . $booking->purpose);
    }

    private function tell(Booking $booking, $subject, $message, $button, $link, $options)
    {
        $user = $booking->member->user;

        NotificationCenter::send($user, 'event_decision', $message, $link, $options + [
            'buttonText' => $button,
            'emailSubject' => $subject,
        ]);
    }

    private function depositFor(Booking $booking)
    {
        try {
            DB::transaction(function () use ($booking) {
                Booking::lockForUpdate()->find($booking->id);

                if (! $booking->payments()->where('type', 'deposit')->exists()) {
                    app(EventPaymentController::class)->createParts($booking);
                }
            });
        } catch (ModelNotFoundException $e) {
            report($e);

            return null;
        }

        return $booking->payments()->where('type', 'deposit')->first();
    }

    private function pendingEvents()
    {
        return Booking::with('unit.facility', 'member.user')
            ->whereNotNull('purpose')
            ->where('status', 'pending')
            ->whereNull('approved_by')
            ->orderBy('starts_at');
    }

    private function decidedEvents()
    {
        return Booking::with('unit.facility', 'member.user')
            ->whereNotNull('purpose')
            ->where(function ($query) {
                $query->where('status', '!=', 'pending')->orWhereNotNull('approved_by');
            });
    }

    private function venueUnits()
    {
        return Unit::with('facility')
            ->where('is_active', true)
            ->whereHas('facility', function ($query) {
                $query->where('booking_mode', '!=', 'shared');
            })
            ->orderBy('facility_id')
            ->orderBy('id')
            ->get();
    }

    private function depositDeadline(Booking $booking)
    {
        $now = now();
        $due = $now->copy()->addDays(14)->min($booking->starts_at->copy()->subDays(7))->max($now->copy()->addDay());

        if ($due->eq($now->copy()->addDay())) {
            return 'within 24 hours';
        }

        return $due->eq($now->copy()->addDays(14)) ? 'within 14 days' : 'by ' . $due->format('D j M Y');
    }

    private function myEvent($id)
    {
        $event = $this->member()->bookings()
            ->with('unit.facility', 'member.user')
            ->whereNotNull('purpose')
            ->find($id);

        if (! $event) {
            abort(404);
        }

        return $event;
    }

    private function canMove(Booking $event)
    {
        $paid = $event->payments()
            ->where(function ($query) {
                $query->whereIn('status', ['paid', 'partially_refunded'])->orWhereHas('shares', function ($query) {
                    $query->where('status', 'paid');
                });
            })
            ->exists();

        return $event->status === 'pending' && $event->starts_at->isFuture() && ! $paid;
    }

    private function moveDueDates(Booking $event)
    {
        $deposit = $event->payments()->where('type', 'deposit')->first();

        if (! $deposit) {
            return;
        }

        $due = app(EventPaymentController::class)->dueDates($event, $deposit->created_at);

        foreach ($event->payments()->where('status', 'pending')->get() as $payment) {
            if (isset($due[$payment->type])) {
                $payment->due_at = $due[$payment->type];
                $payment->save();
            }
        }
    }

    private function refundDeposit(Booking $event)
    {
        $paid = $event->payments()
            ->where(function ($query) {
                $query->whereIn('status', ['paid', 'partially_refunded'])->orWhereHas('shares', function ($query) {
                    $query->where('status', 'paid');
                });
            })
            ->exists();

        if (! $paid) {
            return '';
        }

        try {
            $refunded = RefundService::refundBooking($event, 'Event cancelled by the member');
        } catch (\Throwable $e) {
            report($e);

            return ' We could not start your refund. Please request one from your payment history.';
        }

        if ($refunded > 0) {
            return ' Your payment is being refunded to your original payment method.';
        }

        return ' We could not refund you automatically. The Sports Office will review your refund.';
    }

    private function hoursFor(Unit $unit)
    {
        $opens = substr($unit->facility->opens_at ?: '09:00', 0, 5);
        $closes = substr($unit->facility->closes_at ?: '21:00', 0, 5);
        $lastStart = Carbon::parse($closes)->subHour()->format('H:i');

        return [
            'opens' => $opens,
            'closes' => $closes,
            'lastStart' => $lastStart,
            'firstEnd' => Carbon::parse($opens)->addHour()->format('H:i'),
            'text' => 'Whole hours only, from ' . $this->clock($opens) . ' to ' . $this->clock($closes) . '.',
            'fromError' => 'Pick a start time between ' . $this->clock($opens) . ' and ' . $this->clock($lastStart) . '.',
            'toError' => $unit->facility->name . ' closes at ' . $this->clock($closes) . '. Pick an end time by then.',
        ];
    }

    private function timeError(Unit $unit, $from, $to)
    {
        $hours = $this->hoursFor($unit);

        if ($from < $hours['opens'] || $from > $hours['lastStart']) {
            return ['from' => $hours['fromError']];
        }

        if ($to > $hours['closes']) {
            return ['to' => $hours['toError']];
        }

        return null;
    }

    private function clock($time)
    {
        return Carbon::parse($time)->format('g:i A');
    }

    private function endDateRules()
    {
        return ['nullable', 'date_format:Y-m-d', 'after_or_equal:date', 'before_or_equal:' . today()->addYear()->toDateString()];
    }

    private function rangeError(Carbon $startsAt, Carbon $endsAt)
    {
        if ($startsAt->copy()->startOfDay()->diffInDays($endsAt->copy()->startOfDay()) >= self::MAX_DAYS) {
            return ['end_date' => 'An event can last up to ' . self::MAX_DAYS . ' days. Pick an end date within ' . self::MAX_DAYS . ' days of the start.'];
        }

        return null;
    }

    private function weekendDays(Booking $booking)
    {
        return collect($booking->windows())->filter(fn ($window) => $window[0]->isWeekend())->count();
    }

    private function dateRules()
    {
        return ['required', 'date_format:Y-m-d', 'after:today', 'before_or_equal:' . today()->addYear()->toDateString()];
    }

    private function timeMessages()
    {
        return [
            'date.required' => 'Pick the event date.',
            'date.after' => 'Pick a date from tomorrow onwards.',
            'date.before_or_equal' => 'Pick a date within the next 12 months.',
            'end_date.date_format' => 'Pick the end date from the calendar.',
            'end_date.after_or_equal' => 'Pick an end date on or after the start date.',
            'end_date.before_or_equal' => 'Pick a date within the next 12 months.',
            'from.required' => 'Pick a start time.',
            'to.required' => 'Pick an end time.',
            'from.date_format' => 'Use whole hours, like 9:00 AM.',
            'to.date_format' => 'Use whole hours, like 12:00 PM.',
            'from.regex' => 'Use whole hours, like 9:00 AM.',
            'to.regex' => 'Use whole hours, like 12:00 PM.',
            'to.after' => 'Pick an end time after the start time.',
        ];
    }

    private function when(Booking $booking)
    {
        return $booking->dateText() . ', ' . $booking->starts_at->format('H:i') . '-' . $booking->ends_at->format('H:i');
    }

    private function member()
    {
        $member = auth()->user()?->member;

        if (! $member) {
            abort(404);
        }

        return $member;
    }

    private function admin()
    {
        $admin = auth()->user()?->admin;

        if (! $admin) {
            abort(404);
        }

        return $admin;
    }
}
