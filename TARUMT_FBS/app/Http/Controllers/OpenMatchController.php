<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\Facility;
use App\Models\Member;
use App\Models\OpenMatch;
use App\Observers\NotificationCenter;
use App\Services\BookingRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OpenMatchController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['facility' => ['nullable', 'integer']]);

        $member = $this->member();
        $picked = $request->integer('facility') ?: null;

        $facilities = Facility::whereHas('units.bookings', function ($query) use ($member) {
            $query->whereIn('id', $this->listedMatches($member)->select('booking_id'));
        })->orderBy('name')->get();

        $matches = $this->listedMatches($member)
            ->when($picked, function ($query) use ($picked) {
                $query->whereHas('booking.unit', function ($query) use ($picked) {
                    $query->where('facility_id', $picked);
                });
            })
            ->with('booking.unit.facility', 'booking.member.user', 'booking.bookingParticipants.member.user')
            ->orderBy(Booking::select('starts_at')->whereColumn('bookings.id', 'open_matches.booking_id'))
            ->orderBy('id')
            ->paginate(6)
            ->withQueryString();

        return view('booking.open-match', compact('member', 'matches', 'facilities', 'picked'));
    }

    public function join($match)
    {
        $member = $this->member();
        $facility = $this->openMatches()->with('booking.unit.facility')->findOrFail($match)->booking->unit->facility;
        $role = BookingRules::roleOf($member);

        if (! BookingRules::canBook($facility, $role)) {
            return back()->withErrors(['match' => ucfirst($role) . ' members cannot book ' . $facility->name . '.']);
        }

        if (BookingRules::activeBan($member)) {
            return redirect()->route('booking.banned', ['facility' => $facility->id]);
        }

        $result = DB::transaction(function () use ($match, $member) {
            Member::lockForUpdate()->find($member->user_id);
            $match = $this->openMatches()->lockForUpdate()->find($match);

            if (! $match) {
                abort(404);
            }

            $booking = $match->booking;
            $players = 1 + $booking->bookingParticipants()->count();

            if ($booking->member_id == $member->user_id || $booking->bookingParticipants()->where('member_id', $member->user_id)->exists()) {
                return 'You are already playing in this match.';
            }

            if ($booking->isSplit()) {
                return "This booking's bill is already split, so no new players can join.";
            }

            if ($players >= $match->target_pax) {
                return 'This match is full.';
            }

            $dayBooking = BookingRules::clashFor($member, $booking->starts_at, $booking->ends_at);

            if ($dayBooking) {
                return BookingRules::clashMessage($dayBooking);
            }

            if (BookingRules::dayLimitReached($member, $booking->starts_at)) {
                return BookingRules::dayLimitMessage($booking->starts_at);
            }

            BookingParticipant::create(['booking_id' => $booking->id, 'member_id' => $member->user_id]);

            if ($players + 1 >= $match->target_pax) {
                $match->status = 'closed';
                $match->save();
            }

            return $booking;
        });

        if (is_string($result)) {
            return back()->withErrors(['match' => $result]);
        }

        $booking = $result->loadMissing('unit.facility', 'member.user');

        try {
            NotificationCenter::send(
                $booking->member->user,
                'open_match',
                $member->user->name.' joined your open match for '.$booking->unit->facility->name.' '.$booking->unit->name.' on '.$booking->starts_at->format('D j M, H:i').'.',
                route('booking.show-ticket', ['booking' => $booking->id]),
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('booking.open-match')->with('status', 'You joined the match. It is in My bookings now.');
    }

    public function leave($match)
    {
        $member = $this->member();

        $message = DB::transaction(function () use ($match, $member) {
            $match = OpenMatch::whereHas('booking', function ($query) {
                $this->stillOn($query);
            })->lockForUpdate()->find($match);

            if (! $match) {
                abort(404);
            }

            $booking = Booking::lockForUpdate()->find($match->booking_id);
            $player = BookingParticipant::where('booking_id', $booking->id)->where('member_id', $member->user_id);

            if (! $player->exists()) {
                return 'You are not playing in this match.';
            }

            if (now()->gt($booking->starts_at->copy()->subHours(BookingController::CUT_OFF_HOURS))) {
                return "You can't leave within " . BookingController::CUT_OFF_HOURS . ' hours of the start.';
            }

            if ($booking->hasShareFor($member->user_id)) {
                return "You're in a split bill for this booking. Pay your share or ask the booker to cancel.";
            }

            $player->delete();

            if ($match->status === 'closed') {
                $match->status = 'open';
                $match->save();
            }

            return null;
        });

        if ($message) {
            return back()->withErrors(['match' => $message]);
        }

        return redirect()->route('booking.open-match')->with('status', 'You left the match. Your place is open for others now.');
    }

    public function create(Request $request)
    {
        $request->validate(['booking' => ['nullable', 'integer']]);

        $bookings = $this->shareableBookings()->whereDoesntHave('openMatch')->with('unit.facility', 'bookingParticipants')->get();
        $picked = $bookings->firstWhere('id', $request->integer('booking')) ?? $bookings->first();
        $players = $picked ? 1 + $picked->bookingParticipants->count() : 0;

        $alreadyListed = ! $picked && $this->shareableBookings()->whereHas('openMatch')->exists();

        return view('booking.post-spare', compact('bookings', 'picked', 'players', 'alreadyListed'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'booking_id' => ['required', 'integer'],
            'target_pax' => ['required', 'integer'],
        ], [
            'target_pax.required' => 'Pick how many spare places to post.',
        ]);

        $booking = $this->shareableBookings()->with('unit')->find($data['booking_id']);

        if (! $booking) {
            abort(404);
        }

        $players = 1 + $booking->bookingParticipants()->count();

        $request->validate([
            'target_pax' => ['integer', 'min:' . ($players + 1), 'max:' . $booking->unit->max_pax],
        ], [
            'target_pax.min' => 'Pick at least 1 spare place.',
            'target_pax.max' => 'That is more players than ' . $booking->unit->name . ' allows. Pick fewer places.',
        ]);

        $posted = DB::transaction(function () use ($booking, $data) {
            Booking::lockForUpdate()->find($booking->id);

            if ($booking->openMatch()->exists()) {
                return false;
            }

            OpenMatch::create(['booking_id' => $booking->id, 'status' => 'open', 'target_pax' => $data['target_pax']]);

            return true;
        });

        if (! $posted) {
            return back()->withErrors(['booking_id' => 'You already posted spare places for this booking.']);
        }

        return redirect()->route('booking.open-match')->with('status', 'Spare places posted. Others can join now.');
    }

    private function openMatches()
    {
        return OpenMatch::where('status', 'open')
            ->whereHas('booking', function ($query) {
                $this->stillOn($query);
            });
    }

    private function listedMatches($member)
    {
        return OpenMatch::where(function ($query) use ($member) {
            $query->where(function ($query) {
                $query->where('status', 'open')->whereDoesntHave('booking.payments.shares');
            })
                ->orWhereHas('booking.bookingParticipants', function ($query) use ($member) {
                    $query->where('member_id', $member->user_id);
                });
        })->whereHas('booking', function ($query) {
            $this->stillOn($query);
        });
    }

    private function shareableBookings()
    {
        $query = $this->member()->bookings()
            ->whereNull('purpose')
            ->whereHas('unit.facility', function ($query) {
                $query->where('booking_mode', '!=', 'shared');
            })
            ->orderBy('starts_at');

        return $this->stillOn($query);
    }

    private function stillOn($query)
    {
        return $query->where('starts_at', '>', now())
            ->where(function ($query) {
                $query->where('status', 'confirmed')
                    ->orWhere(function ($query) {
                        $query->where('status', 'pending')
                            ->where('created_at', '>', now()->subMinutes(BookingRules::PENDING_HOLD_MINUTES));
                    });
            });
    }

    private function member()
    {
        $member = auth()->user()?->member;

        if (! $member) {
            abort(404);
        }

        return $member;
    }
}
