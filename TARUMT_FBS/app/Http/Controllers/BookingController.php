<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Closure;
use App\Models\Facility;
use App\Models\Member;
use App\Models\Price;
use App\Models\Unit;
use App\States\BookingContext;
use App\States\BookingStateException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    const CUT_OFF_HOURS = 2;

    const DAYS_AHEAD = 7;

    const PENDING_HOLD_MINUTES = 15;

    public function grid(Request $request, ?Facility $facility = null)
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        $facility = $facility ?? Facility::where('booking_mode', '!=', 'shared')->firstOrFail();

        if ($this->isShared($facility)) {
            return redirect()->route('booking.book-shared', ['facility' => $facility->id]);
        }

        $role = $this->roleOf($this->member());
        $units = $this->activeUnits($facility);
        $days = $this->weekDays($facility, $units);
        $pickedDay = $this->pickDay($days, $request->input('date'));
        $pickedTime = collect($days[$pickedDay]['cells'])->firstWhere('state', 'free')['time'] ?? null;
        $rate = $this->rate($facility, $role, today());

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

        $facility = $facility ?? Facility::where('booking_mode', '!=', 'shared')->firstOrFail();

        if ($this->isShared($facility)) {
            return redirect()->route('booking.book-shared', ['facility' => $facility->id]);
        }

        $startsAt = Carbon::parse($data['date'] . ' ' . $data['time']);
        $endsAt = $startsAt->copy()->addHour();
        $bookings = $this->bookingsBetween($facility, $startsAt, $endsAt);
        $closures = $this->closuresBetween($facility, $startsAt, $endsAt);

        $courts = [];

        foreach ($this->activeUnits($facility) as $unit) {
            $courts[] = ['unit' => $unit] + $this->slotState($unit, $startsAt, $endsAt, $bookings, $closures);
        }

        $picked = collect($courts)->firstWhere('state', 'free');
        $rate = $this->rate($facility, $this->roleOf($this->member()), $startsAt);

        return view('booking.book-unit', compact('facility', 'startsAt', 'endsAt', 'courts', 'picked', 'rate'));
    }

    public function shared(Request $request, ?Facility $facility = null)
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        $facility = $facility ?? Facility::where('booking_mode', 'shared')->firstOrFail();

        if (! $this->isShared($facility)) {
            return redirect()->route('booking.grid', ['facility' => $facility->id]);
        }

        $units = $this->activeUnits($facility)->take(1);

        if ($units->isEmpty()) {
            abort(404);
        }

        $member = $this->member();
        $role = $this->roleOf($member);
        $days = $this->weekDays($facility, $units);
        $pickedDay = $this->pickDay($days, $request->input('date'));
        $picked = collect($days[$pickedDay]['cells'])->firstWhere('state', 'free');
        $rate = $this->rate($facility, $role, today());

        return view('booking.book-shared', compact('facility', 'member', 'role', 'units', 'days', 'pickedDay', 'picked', 'rate'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'unit_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date_format:Y-m-d H:i', 'regex:/:00$/', 'after:now', 'before:' . today()->addDays(self::DAYS_AHEAD)->toDateString()],
            'hours' => ['nullable', 'integer', 'in:1,2'],
        ]);

        $member = $this->member();
        $unit = Unit::with('facility')->where('is_active', true)->find($data['unit_id']);

        if (! $unit) {
            abort(404);
        }

        $facility = $unit->facility;
        $role = $this->roleOf($member);

        if (! $this->canBook($facility, $role)) {
            return back()->withErrors(['unit_id' => ucfirst($role) . ' members cannot book ' . $facility->name . '.']);
        }

        if ($this->activeBan($member)) {
            return redirect()->route('booking.banned', ['facility' => $facility->id]);
        }

        $hours = $this->isShared($facility) ? 1 : (int) ($data['hours'] ?? 1);
        $startsAt = Carbon::parse($data['starts_at']);
        $endsAt = $startsAt->copy()->addHours($hours);

        if (! in_array($startsAt->hour, $this->startHours($facility, $hours))) {
            return back()->withErrors(['starts_at' => $facility->name . ' is open ' . substr($facility->opens_at, 0, 5) . '-' . substr($facility->closes_at, 0, 5) . '.']);
        }

        $booking = DB::transaction(function () use ($unit, $member, $role, $startsAt, $endsAt) {
            if (! $this->hasRoom($unit, $startsAt, $endsAt)) {
                return null;
            }

            return Booking::create([
                'member_id' => $member->user_id,
                'unit_id' => $unit->id,
                'booking_as' => $role,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'pending',
                'qr_token' => Str::random(32),
            ]);
        });

        if (! $booking) {
            return redirect()->route('booking.alternatives', ['unit' => $unit->id, 'starts_at' => $data['starts_at'], 'hours' => $hours]);
        }

        return redirect()->route('payment.checkout', ['booking' => $booking->id]);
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
        ]);

        $unit = Unit::with('facility')->find($data['unit']);

        if (! $unit) {
            abort(404);
        }

        $facility = $unit->facility;
        $hours = (int) $data['hours'];
        $wanted = Carbon::parse($data['starts_at']);
        $wantedEnd = $wanted->copy()->addHours($hours);

        $sameUnit = collect($this->weekDays($facility, collect([$unit]), $hours))
            ->flatMap(fn ($day) => $day['cells'])
            ->where('state', 'free')
            ->map(fn ($cell) => Carbon::parse($cell['startsAt']))
            ->sortBy(fn ($startsAt) => abs($startsAt->diffInMinutes($wanted)))
            ->take(3);

        $bookings = $this->bookingsBetween($facility, $wanted, $wantedEnd);
        $closures = $this->closuresBetween($facility, $wanted, $wantedEnd);

        $otherUnits = $this->activeUnits($facility)
            ->where('id', '!=', $unit->id)
            ->filter(fn ($other) => $this->slotState($other, $wanted, $wantedEnd, $bookings, $closures)['state'] === 'free')
            ->take(3);

        $rate = $this->rate($facility, $this->roleOf($this->member()), $wanted);

        return view('booking.alternatives', compact('unit', 'facility', 'hours', 'wanted', 'sameUnit', 'otherUnits', 'rate'));
    }

    public function banned(Request $request)
    {
        $ban = $this->activeBan($this->member());

        if (! $ban) {
            return redirect()->route('booking.my-bookings');
        }

        $facility = Facility::find($request->integer('facility')) ?? Facility::where('booking_mode', '!=', 'shared')->first();
        $nextHour = now()->addHour()->startOfHour();
        $courts = [];

        if ($facility) {
            $bookings = $this->bookingsBetween($facility, $nextHour, $nextHour->copy()->addHour());
            $closures = $this->closuresBetween($facility, $nextHour, $nextHour->copy()->addHour());

            foreach ($this->activeUnits($facility) as $unit) {
                $courts[] = ['unit' => $unit] + $this->slotState($unit, $nextHour, $nextHour->copy()->addHour(), $bookings, $closures);
            }
        }

        $daysLeft = (int) ceil(now()->diffInDays($ban->ends_at));

        return view('booking.banned', compact('ban', 'daysLeft', 'facility', 'nextHour', 'courts'));
    }

    public function index(Request $request)
    {
        $request->validate(['filter' => ['nullable', 'in:upcoming,past,cancelled']]);

        $filter = $request->input('filter', 'upcoming');
        $member = $this->member();

        $all = Booking::with('unit.facility')
            ->where(function ($query) use ($member) {
                $query->where('member_id', $member->user_id)
                    ->orWhereHas('bookingParticipants', function ($query) use ($member) {
                        $query->where('member_id', $member->user_id);
                    });
            })
            ->orderBy('starts_at')
            ->get();

        $events = $all->filter(fn ($booking) => $booking->purpose);
        $bookings = $all->reject(fn ($booking) => $booking->purpose);

        $groups = [
            'upcoming' => $bookings->filter(fn ($booking) => $booking->status !== 'cancelled' && $booking->ends_at->isFuture()),
            'past' => $bookings->filter(fn ($booking) => $booking->status !== 'cancelled' && $booking->ends_at->isPast())->reverse(),
            'cancelled' => $bookings->where('status', 'cancelled')->reverse(),
        ];

        $shown = $groups[$filter];

        return view('booking.my-bookings', compact('member', 'filter', 'groups', 'shown', 'events'));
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
        $isOwner = $booking->member_id == $this->member()->user_id;
        $paid = (float) $booking->payments()->where('status', 'paid')->sum('amount');

        return view('booking.ticket', compact('booking', 'isOwner', 'paid'));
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

        if ($this->tooLate($booking)) {
            return back()->withErrors(['booking' => $this->tooLateMessage()]);
        }

        try {
            (new BookingContext($booking))->cancel();
        } catch (BookingStateException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('booking.my-bookings')
            ->with('status', 'Booking cancelled. ' . $booking->unit->name . ' is free for others now.');
    }

    public function reschedule(Request $request, $booking)
    {
        $booking = $this->findBooking($booking);

        $data = $request->validate([
            'starts_at' => ['required', 'date_format:Y-m-d H:i', 'regex:/:00$/', 'after:now', 'before:' . today()->addDays(self::DAYS_AHEAD)->toDateString()],
        ]);

        if ($this->tooLate($booking)) {
            return back()->withErrors(['booking' => $this->tooLateMessage()]);
        }

        $length = (int) $booking->starts_at->diffInHours($booking->ends_at);
        $startsAt = Carbon::parse($data['starts_at']);
        $endsAt = $startsAt->copy()->addHours($length);

        if (! in_array($startsAt->hour, $this->startHours($booking->unit->facility, $length))) {
            return back()->withErrors(['starts_at' => 'That time is outside opening hours.']);
        }

        if ($startsAt->isWeekend() !== $booking->starts_at->isWeekend()) {
            return back()->withErrors(['starts_at' => 'This move changes the price. Cancel and book again instead.']);
        }

        try {
            $moved = DB::transaction(function () use ($booking, $startsAt, $endsAt) {
                if (! $this->hasRoom($booking->unit, $startsAt, $endsAt, $booking->id)) {
                    return false;
                }

                (new BookingContext($booking))->reschedule($startsAt, $endsAt);

                return true;
            });
        } catch (BookingStateException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        if (! $moved) {
            return back()->withErrors(['starts_at' => 'That time was just taken. Please pick another.']);
        }

        return redirect()->route('booking.show-ticket', ['booking' => $booking->id])
            ->with('status', 'Moved to ' . $startsAt->format('D j M, H:i') . '.');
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

    private function tooLateMessage()
    {
        return 'Changes close ' . self::CUT_OFF_HOURS . ' hours before the start time.';
    }

    private function hasRoom(Unit $unit, Carbon $startsAt, Carbon $endsAt, $ignoreId = null)
    {
        Unit::lockForUpdate()->find($unit->id);

        $bookings = $this->bookingsBetween($unit->facility, $startsAt, $endsAt)->where('id', '!=', $ignoreId);
        $closures = $this->closuresBetween($unit->facility, $startsAt, $endsAt);

        return $this->slotState($unit, $startsAt, $endsAt, $bookings, $closures)['state'] === 'free';
    }

    private function weekDays(Facility $facility, $units, $length = 1, $ignoreId = null)
    {
        $bookings = $this->bookingsBetween($facility, today(), today()->addDays(self::DAYS_AHEAD))->where('id', '!=', $ignoreId);
        $closures = $this->closuresBetween($facility, today(), today()->addDays(self::DAYS_AHEAD));
        $days = [];

        for ($i = 0; $i < self::DAYS_AHEAD; $i++) {
            $date = today()->addDays($i);
            $cells = [];

            foreach ($this->startHours($facility, $length) as $hour) {
                $startsAt = $date->copy()->setTime($hour, 0);
                $cells[] = $this->gridCell($units, $startsAt, $startsAt->copy()->addHours($length), $bookings, $closures);
            }

            $open = collect($cells)->where('state', 'free')->count();

            $days[] = [
                'date' => $date->toDateString(),
                'name' => $i === 0 ? 'Today' : $date->format('D'),
                'short' => $date->format('j M'),
                'label' => $date->format('D j M'),
                'status' => $open > 0 ? $open . ' free' : 'Full',
                'cells' => $cells,
            ];
        }

        return $days;
    }

    private function gridCell($units, Carbon $startsAt, Carbon $endsAt, $bookings, $closures)
    {
        $slots = $units->map(fn ($unit) => $this->slotState($unit, $startsAt, $endsAt, $bookings, $closures));
        $left = $slots->sum('left');

        $cell = [
            'time' => $startsAt->format('H:i'),
            'ends' => $endsAt->format('H:i'),
            'startsAt' => $startsAt->format('Y-m-d H:i'),
            'left' => $left,
        ];

        if ($left > 0) {
            return $cell + ['state' => 'free', 'label' => $left . ' free'];
        }

        if ($slots->isNotEmpty() && $slots->every(fn ($slot) => $slot['state'] === 'closed')) {
            return $cell + ['state' => 'closed', 'label' => $slots->first()['label']];
        }

        return $cell + ['state' => 'booked', 'label' => $startsAt->isPast() ? 'Past' : 'Full'];
    }

    private function slotState(Unit $unit, Carbon $startsAt, Carbon $endsAt, $bookings, $closures)
    {
        if ($startsAt->isPast()) {
            return ['state' => 'booked', 'label' => 'Past', 'left' => 0];
        }

        foreach ($closures as $closure) {
            $coversUnit = $closure->unit_id === null || $closure->unit_id == $unit->id;

            if ($coversUnit && $closure->starts_at < $endsAt && $closure->ends_at > $startsAt) {
                return ['state' => 'closed', 'label' => $closure->reason, 'left' => 0];
            }
        }

        $taken = $bookings->filter(function ($booking) use ($unit, $startsAt, $endsAt) {
            return $booking->unit_id == $unit->id && $booking->starts_at < $endsAt && $booking->ends_at > $startsAt;
        })->count();

        $room = $this->isShared($unit->facility) ? $unit->max_pax : 1;

        if ($taken >= $room) {
            return ['state' => 'booked', 'label' => $room === 1 ? 'Booked' : 'Full', 'left' => 0];
        }

        return ['state' => 'free', 'label' => 'Free', 'left' => $room - $taken];
    }

    private function bookingsBetween(Facility $facility, Carbon $from, Carbon $to)
    {
        return Booking::whereIn('unit_id', $facility->units()->pluck('id'))
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where(function ($query) {
                $query->where('status', '!=', 'pending')
                    ->orWhere('created_at', '>', now()->subMinutes(self::PENDING_HOLD_MINUTES));
            })
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->get();
    }

    private function closuresBetween(Facility $facility, Carbon $from, Carbon $to)
    {
        return Closure::where('facility_id', $facility->id)
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->get();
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
            if ($day['date'] === $date) {
                return $i;
            }
        }

        foreach ($days as $i => $day) {
            if ($day['status'] !== 'Full') {
                return $i;
            }
        }

        return 0;
    }

    private function isShared(Facility $facility)
    {
        return $facility->booking_mode === 'shared';
    }

    private function roleOf(Member $member)
    {
        if ($member->studentProfile) {
            return 'student';
        } elseif ($member->staffProfile) {
            return 'staff';
        } elseif ($member->alumniProfile?->verified_at && ! $member->alumniProfile->rejected_at) {
            return 'alumni';
        }

        return 'public';
    }

    private function canBook(Facility $facility, $role)
    {
        if ($role === 'alumni') {
            return $facility->allow_alumni;
        } elseif ($role === 'public') {
            return $facility->allow_public;
        }

        return true;
    }

    private function activeBan(Member $member)
    {
        return $member->penalties()
            ->where('type', 'ban')
            ->whereIn('status', ['active', 'appealed'])
            ->where('ends_at', '>', now())
            ->orderByDesc('ends_at')
            ->first();
    }

    private function rate(Facility $facility, $role, Carbon $date)
    {
        return Price::where('facility_id', $facility->id)
            ->where('role', $role)
            ->where('day_type', $date->isWeekend() ? 'weekend' : 'weekday')
            ->value('amount');
    }
}
