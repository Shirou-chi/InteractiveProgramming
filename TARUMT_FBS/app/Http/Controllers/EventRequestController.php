<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\NotificationPreference;
use App\Models\Unit;
use App\Observers\NotificationCenter;
use App\Services\BookingRules;
use App\Services\EmailService;
use App\States\BookingContext;
use App\States\BookingStateException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EventRequestController extends Controller
{
    public function create()
    {
        $venues = [];

        foreach ($this->venueUnits() as $unit) {
            $venues[$unit->id] = $unit->facility->name . ' · ' . $unit->name;
        }

        return view('booking.event-request', compact('venues'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'unit_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'after:today', 'before_or_equal:' . today()->addYear()->toDateString()],
            'from' => ['required', 'date_format:H:i', 'regex:/:00$/'],
            'to' => ['required', 'date_format:H:i', 'regex:/:00$/', 'after:from'],
            'purpose' => ['required', 'string', 'max:255'],
        ], [
            'purpose.required' => 'Add the event name and what it is for.',
            'purpose.max' => 'Keep the event name and purpose under 255 characters.',
            'date.required' => 'Pick the event date.',
            'date.after' => 'Pick a date from tomorrow onwards.',
            'date.before_or_equal' => 'Pick a date within the next 12 months.',
            'from.required' => 'Pick a start time.',
            'to.required' => 'Pick an end time.',
            'from.regex' => 'Use whole hours, like 09:00.',
            'to.regex' => 'Use whole hours, like 12:00.',
            'to.after' => 'Pick an end time after the start time.',
        ]);

        BookingRules::expireOverdueEvents();

        $member = $this->member();
        $unit = $this->venueUnits()->firstWhere('id', $data['unit_id']);

        if (! $unit) {
            abort(404);
        }

        $role = BookingRules::roleOf($member);

        if (! BookingRules::canBook($unit->facility, $role)) {
            return back()->withInput()->withErrors(['unit_id' => ucfirst($role) . ' members cannot book ' . $unit->facility->name . '.']);
        }

        if (BookingRules::activeBan($member)) {
            return redirect()->route('booking.banned', ['facility' => $unit->facility->id]);
        }

        $startsAt = Carbon::parse($data['date'] . ' ' . $data['from']);
        $endsAt = Carbon::parse($data['date'] . ' ' . $data['to']);

        if ($data['from'] < substr($unit->facility->opens_at, 0, 5) || $data['to'] > substr($unit->facility->closes_at, 0, 5)) {
            return back()->withInput()->withErrors(['from' => 'Pick a time between ' . substr($unit->facility->opens_at, 0, 5) . ' and ' . substr($unit->facility->closes_at, 0, 5) . '.']);
        }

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

    public function index()
    {
        $events = $this->member()->bookings()
            ->with('unit.facility', 'payments')
            ->whereNotNull('purpose')
            ->orderByDesc('starts_at')
            ->get();

        return view('booking.event-status', compact('events'));
    }

    public function pending(Request $request)
    {
        $this->admin();
        $request->validate(['booking' => ['nullable', 'integer']]);

        BookingRules::expireOverdueEvents();

        $requests = $this->pendingEvents()->get();
        $picked = $requests->firstWhere('id', $request->integer('booking')) ?? $requests->first();

        return view('booking.admin.event-approval', compact('requests', 'picked'));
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

        NotificationCenter::send($user, 'event_decision', $message, $link, $options + ['buttonText' => $button]);

        $emailed = NotificationPreference::where('user_id', $user->id)->where('type', 'event_decision')->value('send_email');

        if (! $emailed) {
            EmailService::send($user->email, $subject, $message, $button, $link, $options);
        }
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

    private function when(Booking $booking)
    {
        return $booking->starts_at->format('D j M Y, H:i') . '-' . $booking->ends_at->format('H:i');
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
