<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\Facility;
use App\Models\Member;
use App\Models\OpenMatch;
use App\Models\Unit;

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

    public static function problem($player, Member $booker, Facility $facility)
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

        return null;
    }

    public static function check(array $data, Unit $unit, Member $booker)
    {
        $players = (int) ($data['players'] ?? $unit->min_pax);
        $missing = $unit->min_pax - $players;
        $fill = $data['fill'] ?? null;

        if ($players > $unit->max_pax) {
            return [['players' => $unit->name . ' takes up to ' . $unit->max_pax . ' players.'], [], 0];
        }

        if ($missing <= 0) {
            return [[], [], 0];
        }

        if ($fill === 'match') {
            return [[], [], $missing];
        }

        if ($fill !== 'ids') {
            return [['fill' => $unit->facility->name . ' needs at least ' . $unit->min_pax . ' players. Add the missing players by ID or post the empty places as an open match.'], [], 0];
        }

        $errors = [];
        $members = [];

        for ($i = 0; $i < $missing; $i++) {
            $id = $data['player_ids'][$i] ?? '';

            if (trim((string) $id) === '') {
                $errors['player_ids.' . $i] = 'Enter a student or staff ID.';

                continue;
            }

            $player = self::find($id);
            $problem = self::problem($player, $booker, $unit->facility);

            if (! $problem && isset($members[$player->user_id])) {
                $problem = 'You already added this player.';
            }

            if ($problem) {
                $errors['player_ids.' . $i] = $problem;
            } else {
                $members[$player->user_id] = $player;
            }
        }

        return [$errors, $members, 0];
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
