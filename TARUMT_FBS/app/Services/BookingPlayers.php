<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\Facility;
use App\Models\Member;
use App\Models\OpenMatch;
use App\Models\Unit;
use Illuminate\Support\Carbon;

class BookingPlayers
{
    public static function find($id)
    {
        $id = strtoupper(trim((string) $id));

        if ($id === '') {
            return null;
        }

        return Member::with('user')
            ->where(function ($query) use ($id) {
                $query->whereHas('studentProfile', function ($query) use ($id) {
                    $query->where('student_id', $id);
                })->orWhereHas('staffProfile', function ($query) use ($id) {
                    $query->where('staff_id', $id);
                });
            })
            ->first();
    }

    public static function problem($player, Member $booker, Facility $facility, ?Carbon $startsAt = null, ?Carbon $endsAt = null)
    {
        if (! $player) {
            return 'No member has this student or staff ID.';
        }

        if ($player->user_id == $booker->user_id) {
            return 'That is your own ID. Add the other players.';
        }

        if ($player->user->status !== 'active' || BookingRules::activeBan($player)) {
            return 'This member cannot be added to a booking right now.';
        }

        if (! BookingRules::canBook($facility, BookingRules::roleOf($player))) {
            return $player->user->name . ' cannot book ' . $facility->name . '.';
        }

        if ($startsAt && BookingRules::clashFor($player, $startsAt, $endsAt)) {
            return $player->user->name . ' already has a booking at that time.';
        }

        if ($startsAt && BookingRules::dayLimitReached($player, $startsAt)) {
            return $player->user->name . ' already has ' . BookingRules::MAX_PER_DAY . ' bookings on ' . $startsAt->format('D j M') . '.';
        }

        return null;
    }

    public static function check(array $data, Unit $unit, Member $booker, ?Carbon $startsAt = null, ?Carbon $endsAt = null)
    {
        if (! isset($data['players'])) {
            return [[], [], 0];
        }

        $players = (int) $data['players'];

        if ($players > $unit->max_pax) {
            return [['players' => $unit->name . ' takes up to ' . $unit->max_pax . ' players.'], [], 0];
        }

        if ($players < $unit->min_pax) {
            return [['players' => $unit->facility->name . ' needs at least ' . $unit->min_pax . ' players.'], [], 0];
        }

        $ids = array_slice(array_values($data['player_ids'] ?? []), 0, max(0, $players - 1));
        $errors = [];
        $members = [];

        foreach ($ids as $i => $id) {
            if (trim((string) $id) === '') {
                continue;
            }

            $player = self::find($id);
            $problem = self::problem($player, $booker, $unit->facility, $startsAt, $endsAt);

            if (! $problem && isset($members[$player->user_id])) {
                $problem = 'You already added this player.';
            }

            if ($problem) {
                $errors['player_ids.' . $i] = $problem;
            } else {
                $members[$player->user_id] = $player;
            }
        }

        if ($errors) {
            return [$errors, [], 0];
        }

        $open = $players - 1 - count($members);

        return [[], $members, $open];
    }

    public static function save(Booking $booking, $members, $openPlaces)
    {
        foreach ($members as $member) {
            BookingParticipant::create(['booking_id' => $booking->id, 'member_id' => $member->user_id]);
        }

        if ($openPlaces > 0) {
            OpenMatch::create(['booking_id' => $booking->id, 'status' => 'open', 'target_pax' => 1 + count($members) + $openPlaces]);
        }
    }
}
