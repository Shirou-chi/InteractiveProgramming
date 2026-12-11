<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\Facility;
use App\Models\Member;
use App\Models\OpenMatch;
use App\Models\PaymentShare;
use App\Models\Refund;
use App\Models\Unit;
use App\Observers\NotificationCenter;
use App\Services\BookingChangeNotifier;
use App\Services\BookingPlayers;
use App\Services\BookingRules;
use App\Services\EmailService;
use App\Services\FacilityServiceClient;
use App\Services\PaymentStatusClient;
use App\Services\RefundService;
use App\States\BookingContext;
use App\States\BookingStateException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    const CUT_OFF_HOURS = 2;

    const DAYS_AHEAD = 7;

    const PER_PAGE = 5;

    public function grid(Request $request, ?Facility $facility = null)
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        BookingRules::expireOverdueEvents();

        $facility = $facility ?? Facility::where('booking_mode', '!=', 'shared')->whereHas('prices')->firstOrFail();

        abort_unless($facility->is_active, 404);

        if ($this->eventsOnly($facility)) {
            return redirect()->route('booking.event-request');
        }

        if ($this->isShared($facility)) {
            return redirect()->route('booking.book-shared', ['facility' => $facility->id]);
        }

        $role = BookingRules::roleOf($this->member());
        $units = $this->activeUnits($facility);
        $days = $this->weekDays($facility, $units);
        $pickedDay = $this->pickDay($days, $request->input('date'));
        $pickedTime = collect($days[$pickedDay]['cells'])->firstWhere('state', 'free')['time'] ?? null;
        $rate = BookingRules::priceFor($facility, $role, today());

        return view('booking.grid', compact('facility', 'role', 'units', 'days', 'pickedDay', 'pickedTime', 'rate'));
    }

    public function unit(Request $request, ?Facility $facility = null)
    {
        if (! $request->filled('date') || ! $request->filled('time')) {
            return redirect()->route('booking.grid', $facility ? ['facility' => $facility->id] : []);
        }

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
        ]);

        $facility = $facility ?? Facility::where('booking_mode', '!=', 'shared')->whereHas('prices')->firstOrFail();

        abort_unless($facility->is_active, 404);

        if ($this->eventsOnly($facility)) {
            return redirect()->route('booking.event-request');
        }

        if ($this->isShared($facility)) {
            return redirect()->route('booking.book-shared', ['facility' => $facility->id]);
        }

        $startsAt = Carbon::parse($data['date'] . ' ' . $data['time']);
        $endsAt = $startsAt->copy()->addHour();

        if (! in_array($startsAt->hour, $this->startHours($facility, 1))) {
            return redirect()->route('booking.grid', ['facility' => $facility->id, 'date' => $data['date']]);
        }

        $canBookTwo = in_array($startsAt->hour, $this->startHours($facility, 2));
        $bookings = BookingRules::bookingsBetween($facility, $startsAt, $endsAt);
        $closures = BookingRules::closuresBetween($facility, $startsAt, $endsAt);

        $courts = [];

        foreach ($this->activeUnits($facility) as $unit) {
            $courts[] = ['unit' => $unit] + (BookingRules::lockedState($startsAt) ?? BookingRules::slotState($unit, $startsAt, $endsAt, $bookings, $closures));
        }

        $picked = collect($courts)->firstWhere('state', 'free');
        $service = FacilityServiceClient::availability($facility->id, $startsAt->toDateString(), BookingRules::roleOf($this->member()));
        $rate = is_numeric($service['price'] ?? null) ? $service['price'] : null;

        return view('booking.book-unit', compact('facility', 'startsAt', 'endsAt', 'courts', 'picked', 'rate', 'canBookTwo'));
    }

    public function shared(Request $request, ?Facility $facility = null)
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        $facility = $facility ?? Facility::where('booking_mode', 'shared')->whereHas('prices')->firstOrFail();

        abort_unless($facility->is_active, 404);

        if ($this->eventsOnly($facility)) {
            return redirect()->route('booking.event-request');
        }

        if (! $this->isShared($facility)) {
            return redirect()->route('booking.grid', ['facility' => $facility->id]);
        }

        $units = $this->activeUnits($facility)->take(1);

        if ($units->isEmpty()) {
            abort(404);
        }

        $member = $this->member();
        $role = BookingRules::roleOf($member);
        $days = $this->weekDays($facility, $units);
        $pickedDay = $this->pickDay($days, $request->input('date'));
        $picked = collect($days[$pickedDay]['cells'])->firstWhere('state', 'free');
        $service = FacilityServiceClient::availability($facility->id, today()->toDateString(), $role);
        $rate = is_numeric($service['price'] ?? null) ? $service['price'] : null;

        return view('booking.book-shared', compact('facility', 'member', 'role', 'units', 'days', 'pickedDay', 'picked', 'rate'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'unit_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date_format:Y-m-d H:i', 'regex:/:00$/', 'after:now'],
            'hours' => ['nullable', 'integer', 'in:1,2'],
            'players' => ['nullable', 'integer', 'min:1'],
            'player_ids' => ['nullable', 'array', 'max:20'],
            'player_ids.*' => ['nullable', 'string', 'max:32'],
        ], $this->timeMessages());

        BookingRules::expireOverdueEvents();

        $member = $this->member();
        $unit = Unit::with('facility')->where('is_active', true)->find($data['unit_id']);

        if (! $unit || ! $unit->facility->is_active) {
            abort(404);
        }

        $facility = $unit->facility;
        $role = BookingRules::roleOf($member);

        if ($this->eventsOnly($facility)) {
            return back()->withErrors(['unit_id' => $facility->name . ' is for events only. Send an event request instead.']);
        }

        if (! BookingRules::canBook($facility, $role)) {
            return back()->withErrors(['unit_id' => ucfirst($role) . ' members cannot book ' . $facility->name . '.']);
        }

        if (BookingRules::isBanned($member)) {
            return redirect()->route('booking.banned', ['facility' => $facility->id]);
        }

        $hours = $this->isShared($facility) ? 1 : (int) ($data['hours'] ?? 1);
        $startsAt = Carbon::parse($data['starts_at']);
        $endsAt = $startsAt->copy()->addHours($hours);

        if (! in_array($startsAt->hour, $this->startHours($facility, $hours))) {
            return back()->withErrors(['starts_at' => 'Pick a time between ' . substr($facility->opens_at, 0, 5) . ' and ' . substr($facility->closes_at, 0, 5) . '.']);
        }

        if (! BookingRules::isOpen($startsAt)) {
            return back()->withErrors(['starts_at' => $this->notOpenMessage($startsAt)]);
        }

        [$playerErrors, $players, $openPlaces] = $this->isShared($facility) ? [[], [], 0] : BookingPlayers::check($data, $unit, $member, $startsAt, $endsAt);

        if ($playerErrors) {
            return back()->withInput()->withErrors($playerErrors);
        }

        $price = BookingRules::priceFor($facility, $role, $startsAt);
        $free = $price !== null && (float) $price === 0.0;
        $holds = collect();
        $dayBooking = null;

        BookingRules::hallFacilities();
        $booking = DB::transaction(function () use ($unit, $member, $role, $startsAt, $endsAt, $free, $players, $openPlaces, &$holds, &$dayBooking) {
            Member::lockForUpdate()->find($member->user_id);
            BookingRules::lockUnits($unit);

            $dayBooking = BookingRules::clashFor($member, $startsAt, $endsAt);

            if ($dayBooking) {
                return BookingRules::clashMessage($dayBooking);
            }

            if (BookingRules::dayLimitReached($member, $startsAt)) {
                return BookingRules::dayLimitMessage($startsAt);
            }

            if (! BookingRules::hasRoom($unit, $startsAt, $endsAt)) {
                return null;
            }

            if (! $free) {
                $holds = BookingRules::unpaidHolds($member);

                if ($holds->count() >= BookingRules::MAX_UNPAID_HOLDS) {
                    return 'Finish paying or cancel these first:';
                }
            }

            $booking = Booking::create([
                'member_id' => $member->user_id,
                'unit_id' => $unit->id,
                'booking_as' => $role,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'pending',
                'qr_token' => Str::random(32),
            ]);

            BookingPlayers::save($booking, $players, $openPlaces);

            return $booking;
        });

        if (! $booking) {
            return redirect()->route('booking.alternatives', ['unit' => $unit->id, 'starts_at' => $data['starts_at'], 'hours' => $hours]);
        }

        if (is_string($booking) && $dayBooking) {
            return back()->withErrors(['starts_at' => $booking])->with('day_booking', route('booking.show-ticket', ['booking' => $dayBooking->id]));
        }

        if (is_string($booking)) {
            $links = $holds->map(fn ($hold) => [
                'label' => $hold->unit->facility->name . ' ' . $hold->unit->name . ' · ' . $hold->starts_at->format('D j M H:i'),
                'pay' => route('payment.checkout', ['booking' => $hold->id]),
                'cancel' => route('booking.manage', ['booking' => $hold->id]),
            ])->all();

            return back()->withErrors(['starts_at' => $booking])->with('unpaid_holds', $links);
        }

        foreach ($players as $player) {
            NotificationCenter::send(
                $player->user,
                'booking_reminder',
                $member->user->name . ' added you as a player at ' . $facility->name . ' ' . $unit->name . ' on ' . $startsAt->format('D j M, H:i') . '. It shows in My bookings once it is confirmed. Not playing? Leave the booking from its ticket.',
                route('booking.show-ticket', ['booking' => $booking->id])
            );
        }

        if ($free) {
            (new BookingContext($booking))->confirm();
            $this->tellConfirmed($booking);

            return redirect()->route('booking.show-ticket', ['booking' => $booking->id])->with('status', 'Booked');
        }

        return redirect()->route('payment.checkout', ['booking' => $booking->id]);
    }

    public function player(Request $request)
    {
        $data = $request->validate([
            'id' => ['required', 'string', 'max:32'],
            'facility' => ['required', 'integer'],
            'starts_at' => ['nullable', 'date_format:Y-m-d H:i'],
            'hours' => ['nullable', 'integer', 'in:1,2'],
        ]);

        $facility = Facility::findOrFail($data['facility']);
        $player = BookingPlayers::find($data['id']);
        $startsAt = isset($data['starts_at']) ? Carbon::parse($data['starts_at']) : null;
        $endsAt = $startsAt?->copy()->addHours((int) ($data['hours'] ?? 1));
        $problem = BookingPlayers::problem($player, $this->member(), $facility, $startsAt, $endsAt);

        if ($problem) {
            return response()->json(['ok' => false, 'message' => $problem]);
        }

        return response()->json(['ok' => true, 'name' => $player->user->name]);
    }

    public function alternatives(Request $request)
    {
        if (! $request->filled('unit') || ! $request->filled('starts_at')) {
            return redirect()->route('booking.grid');
        }

        $data = $request->validate([
            'unit' => ['required', 'integer'],
            'starts_at' => ['required', 'date_format:Y-m-d H:i'],
            'hours' => ['required', 'integer', 'in:1,2'],
            'booking' => ['nullable', 'integer'],
        ]);

        $moving = isset($data['booking']) ? $this->findBooking($data['booking']) : null;
        $unit = $moving ? $moving->unit : Unit::with('facility')->find($data['unit']);

        if (! $unit) {
            abort(404);
        }

        $facility = $unit->facility;
        $hours = $moving ? (int) $moving->starts_at->diffInHours($moving->ends_at) : (int) $data['hours'];
        $wanted = Carbon::parse($data['starts_at']);
        $clashes = fn ($startsAt) => BookingRules::clashFor($this->member(), $startsAt, $startsAt->copy()->addHours($hours), $moving?->id) || BookingRules::dayLimitReached($this->member(), $startsAt, $moving?->id);

        $sameUnit = collect($this->weekDays($facility, collect([$unit]), $hours, $moving?->id))
            ->flatMap(fn ($day) => $day['cells'])
            ->where('state', 'free')
            ->map(fn ($cell) => Carbon::parse($cell['startsAt']))
            ->reject(fn ($startsAt) => $moving && ($startsAt->eq($moving->starts_at) || $startsAt->isWeekend() !== $moving->starts_at->isWeekend()))
            ->sortBy(fn ($startsAt) => abs($startsAt->diffInMinutes($wanted)))
            ->lazy()
            ->reject($clashes)
            ->take(3)
            ->collect();

        $otherUnits = collect();

        if (! $moving && BookingRules::isOpen($wanted) && ! $clashes($wanted)) {
            $otherUnits = $this->freeOtherUnits($unit, $wanted, $wanted->copy()->addHours($hours));
        }

        $rate = BookingRules::priceFor($facility, BookingRules::roleOf($this->member()), $wanted);

        return view('booking.alternatives', compact('unit', 'facility', 'hours', 'wanted', 'sameUnit', 'otherUnits', 'rate', 'moving'));
    }

    private function freeOtherUnits(Unit $unit, Carbon $startsAt, Carbon $endsAt)
    {
        if (! in_array($startsAt->hour, $this->startHours($unit->facility, (int) $startsAt->diffInHours($endsAt)))) {
            return collect();
        }

        $bookings = BookingRules::bookingsBetween($unit->facility, $startsAt, $endsAt);
        $closures = BookingRules::closuresBetween($unit->facility, $startsAt, $endsAt);

        return $this->activeUnits($unit->facility)
            ->where('id', '!=', $unit->id)
            ->filter(fn ($other) => BookingRules::slotState($other, $startsAt, $endsAt, $bookings, $closures)['state'] === 'free')
            ->take(3);
    }

    public function banned(Request $request)
    {
        $ban = BookingRules::activeBan($this->member());

        if (! $ban) {
            return redirect()->route('booking.my-bookings');
        }

        $facility = Facility::find($request->integer('facility')) ?? Facility::where('booking_mode', '!=', 'shared')->whereHas('prices')->first();
        $nextHour = now()->addHour()->startOfHour();
        $courts = [];

        if ($facility) {
            $hours = $this->startHours($facility, 1);

            if ($hours && $nextHour->hour > max($hours)) {
                $nextHour->addDay()->setTime(min($hours), 0);
            } elseif ($hours && $nextHour->hour < min($hours)) {
                $nextHour->setTime(min($hours), 0);
            }

            $bookings = BookingRules::bookingsBetween($facility, $nextHour, $nextHour->copy()->addHour());
            $closures = BookingRules::closuresBetween($facility, $nextHour, $nextHour->copy()->addHour());

            foreach ($this->activeUnits($facility) as $unit) {
                $courts[] = ['unit' => $unit] + BookingRules::slotState($unit, $nextHour, $nextHour->copy()->addHour(), $bookings, $closures);
            }
        }

        $daysLeft = $ban->ends_at ? (int) ceil(now()->diffInDays($ban->ends_at)) : null;

        return view('booking.banned', compact('ban', 'daysLeft', 'facility', 'nextHour', 'courts'));
    }

    public function index(Request $request)
    {
        $request->validate([
            'filter' => ['nullable', 'in:upcoming,past,cancelled'],
            'show' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'events_page' => ['nullable', 'integer', 'min:1'],
        ]);

        $filter = $request->input('filter', 'upcoming');
        $perPage = (int) $request->input('show', self::PER_PAGE);
        $member = $this->member();

        $all = $this->myBookings($member)->with('unit.facility.equipment', 'openMatch', 'payments.refunds', 'payments.shares')->orderBy('starts_at')->get();

        $refundAmounts = $all->mapWithKeys(function ($booking) {
            $amount = 0;

            foreach ($booking->payments as $payment) {
                $partlyRefunded = $payment->status === 'partially_refunded';

                if ($payment->amount <= 0 || (! $partlyRefunded && $payment->refunds->whereIn('status', ['pending', 'approved'])->isNotEmpty())) {
                    continue;
                }

                if ($payment->shares->isNotEmpty()) {
                    // Each share is refunded to its own payer, so the booker only gets their own share back.
                    if (in_array($payment->status, ['paid', 'pending'])) {
                        $amount += $payment->shares->where('status', 'paid')->where('member_id', $booking->member_id)->sum('amount');
                    }
                } elseif ($partlyRefunded) {
                    $amount += $payment->amount - $payment->refunds->where('status', 'approved')->sum('amount');
                } elseif ($payment->status === 'paid') {
                    $amount += $payment->amount;
                }
            }

            return [$booking->id => $amount];
        });

        $events = $all->filter(fn ($booking) => $booking->purpose);
        $bookings = $all->reject(fn ($booking) => $booking->purpose);

        $groups = $this->groupByTab($bookings);
        $eventGroups = $this->groupByTab($events);

        $shown = $this->paginate($groups[$filter], $perPage, 'page', $request, 'bookings-list');
        $events = $this->paginate($eventGroups[$filter], $perPage, 'events_page', $request, 'events-title');

        return view('booking.my-bookings', compact('member', 'filter', 'groups', 'shown', 'events', 'refundAmounts'));
    }

    // Upcoming, past and cancelled tabs share one rule for bookings and event requests.
    private function groupByTab($items)
    {
        return [
            'upcoming' => $items->filter(fn ($booking) => ! in_array($booking->status, ['cancelled', 'no_show']) && $booking->ends_at->isFuture())->values(),
            'past' => $items->filter(fn ($booking) => $booking->status === 'no_show' || ($booking->status !== 'cancelled' && $booking->ends_at->isPast()))->reverse()->values(),
            'cancelled' => $items->where('status', 'cancelled')->reverse()->values(),
        ];
    }

    private function paginate($items, $perPage, $pageName, Request $request, $fragment)
    {
        $page = max(1, min((int) $request->input($pageName, 1), (int) ceil(max($items->count(), 1) / $perPage)));

        return (new LengthAwarePaginator($items->forPage($page, $perPage)->values(), $items->count(), $perPage, $page, [
            'path' => $request->url(),
            'pageName' => $pageName,
        ]))->withQueryString()->fragment($fragment);
    }

    public function statuses()
    {
        $bookings = $this->myBookings($this->member())->whereNull('purpose')->get(['id', 'status']);

        return response()->json([
            'bookings' => $bookings->map(fn ($booking) => [
                'id' => $booking->id,
                'status' => str_replace('_', '-', $booking->status),
                'label' => ucfirst(str_replace('_', '-', $booking->status)),
            ])->values(),
        ]);
    }

    public function slots(Request $request, Facility $facility)
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

        if ($this->isShared($facility) || $this->eventsOnly($facility)) {
            abort(404);
        }

        $units = $this->activeUnits($facility);
        $day = collect($this->weekDays($facility, $units))->firstWhere('date', $data['date']);

        if (! $day || $units->isEmpty()) {
            abort(404);
        }

        $cells = collect($day['cells'])->map(function ($cell) use ($units) {
            $isTaken = in_array($cell['state'], ['booked', 'closed']) && $cell['label'] !== 'Past';

            return [
                'time' => $cell['time'],
                'state' => $cell['state'],
                'label' => $cell['label'],
                'href' => $isTaken ? route('booking.alternatives', ['unit' => $units->first()->id, 'starts_at' => $cell['startsAt'], 'hours' => 1]) : null,
            ];
        });

        return response()->json(['date' => $day['date'], 'status' => $day['status'], 'cells' => $cells]);
    }

    private function myBookings(Member $member)
    {
        return Booking::where(function ($query) use ($member) {
            $query->where('member_id', $member->user_id)
                ->orWhere(function ($query) use ($member) {
                    $query->where('status', '!=', 'pending')->whereHas('bookingParticipants', function ($query) use ($member) {
                        $query->where('member_id', $member->user_id);
                    });
                });
        });
    }

    public function nextTicket()
    {
        return $this->openNext('booking.show-ticket');
    }

    public function nextManage()
    {
        return $this->openNext('booking.manage');
    }

    public function ticket($booking)
    {
        $booking = $this->findBooking($booking, true);
        $paymentNote = null;

        if ($booking->status === 'pending' && ! $booking->purpose) {
            $paymentNote = $this->confirmIfPaid($booking);
        } elseif ($booking->status === 'pending' && $booking->approved_by) {
            $paymentNote = $this->confirmIfDepositPaid($booking);
        }

        $isOwner = $booking->member_id == $this->member()->user_id;
        $paid = (float) $booking->payments()->whereIn('status', ['paid', 'partially_refunded'])->sum('amount');
        $paid = $paid - (float) Refund::where('status', 'approved')
            ->whereIn('payment_id', $booking->payments()->where('status', 'partially_refunded')->select('id'))
            ->sum('amount');
        $paid = $paid + (float) PaymentShare::where('status', 'paid')
            ->whereHas('payment', fn ($query) => $query->where('booking_id', $booking->id)->where('status', 'pending'))
            ->sum('amount');

        return view('booking.ticket', compact('booking', 'isOwner', 'paid', 'paymentNote'));
    }

    public function manage($booking)
    {
        $booking = $this->findBooking($booking);
        $length = (int) $booking->starts_at->diffInHours($booking->ends_at);
        $days = $this->weekDays($booking->unit->facility, collect([$booking->unit]), $length, $booking->id);
        $tooLate = $this->tooLate($booking);

        return view('booking.cancel-reschedule', compact('booking', 'length', 'days', 'tooLate'));
    }

    public function cancel($booking)
    {
        $booking = $this->findBooking($booking);

        try {
            $error = DB::transaction(function () use ($booking) {
                $fresh = Booking::lockForUpdate()->find($booking->id);

                if (! $fresh || $fresh->member_id != $this->member()->user_id) {
                    abort(404);
                }

                if ($this->tooLate($fresh)) {
                    return $this->tooLateMessage();
                }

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

        try {
            BookingChangeNotifier::cancelled($booking);
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('booking.my-bookings')
            ->with('status', 'Booking cancelled. ' . $booking->unit->name . ' is free for others now.' . $this->refund($booking));
    }

    public function leave($booking)
    {
        $memberId = $this->member()->user_id;

        $left = DB::transaction(function () use ($booking, $memberId) {
            $fresh = Booking::lockForUpdate()->find($booking);

            if (! $fresh || ! in_array($fresh->status, ['pending', 'confirmed']) || $fresh->starts_at->isPast()) {
                return false;
            }

            if ($fresh->hasShareFor($memberId)) {
                return 'split';
            }

            $removed = BookingParticipant::where('booking_id', $fresh->id)->where('member_id', $memberId)->delete();

            if ($removed) {
                OpenMatch::where('booking_id', $fresh->id)->where('status', 'closed')->update(['status' => 'open']);
            }

            return (bool) $removed;
        });

        if ($left === 'split') {
            return back()->withErrors(['booking' => "You're in a split bill for this booking. Pay your share or ask the booker to cancel."]);
        }

        if (! $left) {
            return back()->withErrors(['booking' => 'You are not a player on this booking, or it has already started.']);
        }

        return redirect()->route('booking.my-bookings')->with('status', 'You left the booking. It is no longer in My bookings.');
    }

    public function reschedule(Request $request, $booking)
    {
        $booking = $this->findBooking($booking);

        $data = $request->validate([
            'starts_at' => ['required', 'date_format:Y-m-d H:i', 'regex:/:00$/', 'after:now'],
        ], $this->timeMessages());

        if ($this->tooLate($booking)) {
            return back()->withErrors(['booking' => $this->tooLateMessage()]);
        }

        $length = (int) $booking->starts_at->diffInHours($booking->ends_at);
        $startsAt = Carbon::parse($data['starts_at']);
        $endsAt = $startsAt->copy()->addHours($length);

        if ($startsAt->eq($booking->starts_at)) {
            return back()->withErrors(['starts_at' => 'That is your current time. Pick a different one.']);
        }

        if (! in_array($startsAt->hour, $this->startHours($booking->unit->facility, $length))) {
            return back()->withErrors(['starts_at' => 'That time is outside opening hours.']);
        }

        if (! BookingRules::isOpen($startsAt)) {
            return back()->withErrors(['starts_at' => $this->notOpenMessage($startsAt)]);
        }

        if ($startsAt->isWeekend() !== $booking->starts_at->isWeekend()) {
            return back()->withErrors(['starts_at' => 'This move changes the price. Cancel and book again instead.']);
        }

        $dayBooking = null;
        $previousStart = $booking->starts_at->copy();

        try {
            BookingRules::hallFacilities();
            $error = DB::transaction(function () use ($booking, $startsAt, $endsAt, &$dayBooking) {
                $fresh = Booking::lockForUpdate()->find($booking->id);

                if (! $fresh || $fresh->member_id != $this->member()->user_id || $fresh->purpose) {
                    abort(404);
                }

                if ($this->tooLate($fresh)) {
                    return ['booking' => $this->tooLateMessage()];
                }

                $member = Member::lockForUpdate()->find($fresh->member_id);
                BookingRules::lockUnits($booking->unit);
                $dayBooking = BookingRules::clashFor($member, $startsAt, $endsAt, $fresh->id);

                if ($dayBooking) {
                    return ['starts_at' => BookingRules::clashMessage($dayBooking)];
                }

                if (BookingRules::dayLimitReached($member, $startsAt, $fresh->id)) {
                    return ['starts_at' => BookingRules::dayLimitMessage($startsAt)];
                }

                if (! BookingRules::hasRoom($booking->unit, $startsAt, $endsAt, $fresh->id)) {
                    return ['starts_at' => 'That time was just taken. Please pick another.'];
                }

                (new BookingContext($fresh))->reschedule($startsAt, $endsAt);

                return null;
            });
        } catch (BookingStateException $e) {
            $error = ['booking' => $e->getMessage()];
        }

        if ($error && $dayBooking) {
            return back()->withErrors($error)->with('day_booking', route('booking.show-ticket', ['booking' => $dayBooking->id]));
        }

        if ($error) {
            return back()->withErrors($error);
        }

        $booking->refresh();
        try {
            BookingChangeNotifier::rescheduled($booking, $previousStart);
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('booking.show-ticket', ['booking' => $booking->id])
            ->with('status', 'Moved to ' . $startsAt->format('D j M, H:i') . '.');
    }

    private function refund(Booking $booking, $reason = 'Booking cancelled before cut-off')
    {
        $paid = $booking->payments()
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
            $refunded = RefundService::refundBooking($booking, $reason);
        } catch (\Throwable $e) {
            report($e);

            return ' We could not start your refund. Please request one from your payment history.';
        }

        if ($refunded > 0) {
            return ' Your payment is being refunded to your original payment method.';
        }

        return ' We could not refund you automatically. The Sports Office will review your refund.';
    }

    private function confirmIfPaid(Booking $booking)
    {
        $payment = PaymentStatusClient::status($booking->id);

        if (PaymentStatusClient::$message) {
            return PaymentStatusClient::$message;
        }

        if (! $payment || ! in_array($payment['paymentStatus'] ?? null, ['paid', 'partially_refunded', 'free'])) {
            return null;
        }

        try {
            BookingRules::hallFacilities();
            $confirmed = DB::transaction(function () use ($booking) {
                $fresh = Booking::lockForUpdate()->find($booking->id);

                if (! $fresh || $fresh->status !== 'pending' || $fresh->purpose) {
                    return null;
                }

                $member = Member::lockForUpdate()->find($fresh->member_id);
                BookingRules::lockUnits($booking->unit);

                if (BookingRules::clashFor($member, $fresh->starts_at, $fresh->ends_at, $fresh->id) || BookingRules::dayLimitReached($member, $fresh->starts_at, $fresh->id)) {
                    (new BookingContext($fresh))->cancel();

                    return 'day';
                }

                if (! BookingRules::hasRoom($fresh->unit, $fresh->starts_at, $fresh->ends_at, $fresh->id)) {
                    return false;
                }

                (new BookingContext($fresh))->confirm();

                return true;
            });
        } catch (BookingStateException $e) {
            $confirmed = null;
        }

        $booking->refresh();

        if ($confirmed === 'day') {
            return 'You already have a booking at that time or 3 bookings that day, so this booking was cancelled.' . $this->refund($booking, 'Member had a clashing booking or reached the daily limit');
        }

        if ($confirmed === false) {
            return 'Your payment went through, but this time is no longer free. Please request a refund.';
        }

        if ($confirmed) {
            session()->now('status', 'Payment received. Your booking is confirmed.');
            $this->tellConfirmed($booking);
        }

        return null;
    }

    private function confirmIfDepositPaid(Booking $event)
    {
        $payment = PaymentStatusClient::status($event->id);

        if (PaymentStatusClient::$message) {
            return PaymentStatusClient::$message;
        }

        if (! $payment || ! in_array($payment['paymentStatus'] ?? null, ['partially_paid', 'paid'])) {
            return null;
        }

        $confirmed = DB::transaction(function () use ($event) {
            $fresh = Booking::lockForUpdate()->find($event->id);

            if (! $fresh || $fresh->status !== 'pending' || ! $fresh->approved_by) {
                return false;
            }

            (new BookingContext($fresh))->confirm();

            return true;
        });

        $event->refresh();

        if ($confirmed) {
            session()->now('status', 'Deposit received. Your event is confirmed.');

            NotificationCenter::send(
                $event->member->user,
                'event_decision',
                $event->purpose . ' on ' . $event->starts_at->format('D j M Y, H:i') . '-' . $event->ends_at->format('H:i') . ' is confirmed. We received your deposit.',
                route('booking.event-status')
            );
        }

        return null;
    }

    private function tellConfirmed(Booking $booking)
    {
        NotificationCenter::send(
            $booking->member->user,
            'booking_reminder',
            'Your booking at ' . $booking->unit->facility->name . ' ' . $booking->unit->name . ' on ' . $booking->starts_at->format('D j M, H:i') . ' is confirmed.',
            route('booking.show-ticket', ['booking' => $booking->id]),
            EmailService::bookingConfirmedOptions($booking)
        );
    }

    private function findBooking($id, $canBeParticipant = false)
    {
        $memberId = $this->member()->user_id;
        $booking = Booking::with('unit.facility', 'member.user', 'bookingParticipants')->find($id);

        if ($booking && $booking->purpose && ! $canBeParticipant) {
            abort(404);
        }

        if ($booking && $booking->member_id == $memberId) {
            return $booking;
        }

        if ($booking && $canBeParticipant && $booking->bookingParticipants->contains('member_id', $memberId)) {
            return $booking;
        }

        abort(404);
    }

    private function member()
    {
        $member = auth()->user()?->member;

        if (! $member) {
            abort(404);
        }

        return $member;
    }

    private function openNext($route)
    {
        $booking = $this->member()->bookings()
            ->whereNull('purpose')
            ->where('status', '!=', 'cancelled')
            ->where('ends_at', '>', now())
            ->orderBy('starts_at')
            ->first();

        if (! $booking) {
            return redirect()->route('booking.my-bookings')->with('status', 'You have no upcoming booking.');
        }

        return redirect()->route($route, ['booking' => $booking->id]);
    }

    private function tooLate(Booking $booking)
    {
        return now()->gt($booking->starts_at->copy()->subHours(self::CUT_OFF_HOURS));
    }

    private function timeMessages()
    {
        return [
            'unit_id.required' => 'Pick a court first.',
            'starts_at.required' => 'Pick a time first.',
            'starts_at.regex' => 'Pick a time on the hour, like 09:00.',
            'starts_at.after' => 'That time has already started. Pick a later one.',
        ];
    }

    private function notOpenMessage(Carbon $startsAt)
    {
        return $startsAt->format('D j M') . ' is not open for booking yet. It ' . lcfirst(BookingRules::opensLabel($startsAt)) . '.';
    }

    private function tooLateMessage()
    {
        return 'Changes close ' . self::CUT_OFF_HOURS . ' hours before the start time.';
    }

    private function weekDays(Facility $facility, $units, $length = 1, $ignoreId = null)
    {
        $bookings = BookingRules::bookingsBetween($facility, today(), today()->addDays(self::DAYS_AHEAD))->where('id', '!=', $ignoreId);
        $closures = BookingRules::closuresBetween($facility, today(), today()->addDays(self::DAYS_AHEAD));
        $days = [];

        for ($i = 0; $i < self::DAYS_AHEAD; $i++) {
            $date = today()->addDays($i);
            $cells = [];

            foreach ($this->startHours($facility, $length) as $hour) {
                $startsAt = $date->copy()->setTime($hour, 0);
                $cells[] = $this->gridCell($units, $startsAt, $startsAt->copy()->addHours($length), $bookings, $closures);
            }

            $open = collect($cells)->where('state', 'free')->count();
            $locked = ! BookingRules::isOpen($date);

            $days[] = [
                'date' => $date->toDateString(),
                'name' => $i === 0 ? 'Today' : $date->format('D'),
                'short' => $date->format('j M'),
                'label' => $date->format('D j M'),
                'status' => $locked ? BookingRules::opensLabel($date) : ($open > 0 ? $open . ' open' : 'Full'),
                'locked' => $locked,
                'cells' => $cells,
            ];
        }

        return $days;
    }

    private function gridCell($units, Carbon $startsAt, Carbon $endsAt, $bookings, $closures)
    {
        $locked = BookingRules::lockedState($startsAt);

        if ($locked) {
            return ['time' => $startsAt->format('H:i'), 'ends' => $endsAt->format('H:i'), 'startsAt' => $startsAt->format('Y-m-d H:i')] + $locked;
        }

        $slots = $units->map(fn ($unit) => BookingRules::slotState($unit, $startsAt, $endsAt, $bookings, $closures));
        $left = $slots->sum('left');

        $cell = [
            'time' => $startsAt->format('H:i'),
            'ends' => $endsAt->format('H:i'),
            'startsAt' => $startsAt->format('Y-m-d H:i'),
            'left' => $left,
        ];

        if ($left > 0) {
            return $cell + ['state' => 'free', 'label' => $left . ' open'];
        }

        if ($slots->isNotEmpty() && $slots->every(fn ($slot) => $slot['state'] === 'closed')) {
            return $cell + ['state' => 'closed', 'label' => $slots->first()['label']];
        }

        return $cell + ['state' => 'booked', 'label' => $startsAt->isPast() ? 'Past' : 'Full'];
    }

    private function activeUnits(Facility $facility)
    {
        return $facility->units()->with('facility')->where('is_active', true)->orderBy('id')->get();
    }

    private function startHours(Facility $facility, $length)
    {
        $opens = (int) substr($facility->opens_at, 0, 2);
        $closes = (int) substr($facility->closes_at, 0, 2);

        if ($closes - $length < $opens) {
            return [];
        }

        return range($opens, $closes - $length);
    }

    private function pickDay($days, $date)
    {
        foreach ($days as $i => $day) {
            if ($day['date'] === $date && ! $day['locked']) {
                return $i;
            }
        }

        foreach ($days as $i => $day) {
            if ($day['status'] !== 'Full' && ! $day['locked']) {
                return $i;
            }
        }

        return 0;
    }

    private function isShared(Facility $facility)
    {
        return $facility->booking_mode === 'shared';
    }

    private function eventsOnly(Facility $facility)
    {
        return ! $facility->prices()->exists();
    }
}
