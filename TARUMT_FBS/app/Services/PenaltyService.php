<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Penalty;
use App\Models\PenaltyAppeal;
use App\Observers\NotificationCenter;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PenaltyService
{
    public const TYPES = [
        'ban' => 'Booking ban',
        'fine' => 'Fine',
    ];

    public const APPEAL_REASONS = [
        'ban' => [
            "I was there but couldn't check in",
            'The facility was closed or unsafe',
            'Medical or family emergency',
            'Something else',
        ],
        'fine' => [
            'I returned the equipment on time',
            'The equipment was already damaged',
            'Medical or family emergency',
            'Something else',
        ],
    ];

    public static function create($member, $type, $reason, $amount = 0, $days = null, $bookingId = null, $rentalId = null)
    {
        if (! array_key_exists($type, self::TYPES)) {
            throw new InvalidArgumentException('Unknown penalty type: ' . $type);
        }

        $endsAt = null;

        if ($type === 'ban') {
            $endsAt = $days ? now()->addDays($days) : now()->addHours(self::banHours($member));
        } elseif ($days) {
            $endsAt = now()->addDays($days);
        }

        $penalty = Penalty::create([
            'member_id' => $member->user_id,
            'booking_id' => $bookingId,
            'rental_id' => $rentalId,
            'type' => $type,
            'reason' => $reason,
            'amount' => $amount,
            'ends_at' => $endsAt,
            'status' => 'active',
        ]);

        if ($type === 'ban') {
            $message = 'You have a ' . $penalty->length() . ' booking ban: ' . $reason . '. Ends ' . $endsAt->format('d M Y H:i') . '.';
            $options = [
                'heading' => 'Your bookings are paused',
                'badge' => 'Booking paused',
                'badgeTone' => 'warning',
                'details' => [
                    'Reason' => $reason,
                    'Length' => $penalty->length(),
                    'Ends' => $endsAt->format('D j M Y, H:i'),
                ],
            ];
        } else {
            $message = 'You have a RM' . number_format($amount, 2) . ' fine: ' . $reason . '.';
            $options = [
                'heading' => 'You have a fine',
                'badge' => 'Fine',
                'badgeTone' => 'warning',
                'details' => [
                    'Amount' => 'RM' . number_format($amount, 2),
                    'Reason' => $reason,
                ],
            ];
        }

        self::notify($penalty, $message, $options);

        return $penalty;
    }

    public static function banHours($member)
    {
        $previous = Penalty::where('member_id', $member->user_id)->where('type', 'ban')->count();

        return [12, 24, 48][min($previous, 2)];
    }

    public static function activeBan($member)
    {
        return Penalty::where('member_id', $member->user_id)
            ->where('type', 'ban')
            ->whereIn('status', ['active', 'appealed'])
            ->where(function ($query) {
                $query->whereNull('ends_at')->orWhere('ends_at', '>', now());
            })
            ->latest('ends_at')
            ->first();
    }

    public static function expireBans(): int
    {
        return DB::transaction(function (): int {
            $penaltyIds = Penalty::query()
                ->where('type', 'ban')
                ->whereIn('status', ['active', 'appealed'])
                ->whereNotNull('ends_at')
                ->where('ends_at', '<=', now())
                ->lockForUpdate()
                ->pluck('id');

            if ($penaltyIds->isEmpty()) {
                return 0;
            }

            PenaltyAppeal::query()
                ->whereIn('penalty_id', $penaltyIds)
                ->where('status', 'pending')
                ->update(['status' => 'expired']);

            return Penalty::query()
                ->whereIn('id', $penaltyIds)
                ->whereIn('status', ['active', 'appealed'])
                ->update(['status' => 'expired']);
        });
    }

    public static function canAppeal(Penalty $penalty)
    {
        $hasAppeal = $penalty->appeals_exists ?? $penalty->appeals()->exists();

        return $penalty->status === 'active' && ! $penalty->isOver() && ! $hasAppeal;
    }

    public static function appeal(Penalty $penalty, $explanation)
    {
        $sent = DB::transaction(function () use ($penalty, $explanation) {
            $penalty = Penalty::lockForUpdate()->find($penalty->id);

            if (! self::canAppeal($penalty)) {
                return false;
            }

            $penalty->appeals()->create(['explanation' => $explanation, 'status' => 'pending']);
            $penalty->update(['status' => 'appealed']);

            return true;
        });

        if ($sent) {
            self::notify($penalty, 'Your appeal was sent. An admin will review it soon.');
        }

        return $sent;
    }

    public static function decideAppeal(PenaltyAppeal $appeal, $approve, $adminId, $reply = null)
    {
        $result = DB::transaction(function () use ($appeal, $approve, $adminId, $reply) {
            $penalty = Penalty::lockForUpdate()->find($appeal->penalty_id);
            $appeal = PenaltyAppeal::lockForUpdate()->find($appeal->id);

            if ($appeal->status !== 'pending') {
                return false;
            }

            if ($penalty->type === 'ban' && $penalty->isOver()) {
                $appeal->update(['status' => 'expired']);
                if (in_array($penalty->status, ['active', 'appealed'], true)) {
                    $penalty->update(['status' => 'expired']);
                }

                return 'expired';
            }

            $appeal->update(['status' => $approve ? 'approved' : 'rejected', 'reviewed_by' => $adminId]);

            $stillAppealed = $penalty->status === 'appealed';

            if ($stillAppealed) {
                $penalty->update(['status' => $approve ? 'lifted' : 'active']);
            }

            AuditLog::create([
                'user_id' => $adminId,
                'action' => $approve ? 'Approved appeal' : 'Rejected appeal',
                'target' => 'Member #' . $penalty->member_id,
                'reason' => $reply,
            ]);

            return $stillAppealed ? 'decided' : 'closed';
        });

        if ($result !== 'decided') {
            return $result;
        }

        $penalty = $appeal->penalty;
        $what = $penalty->type === 'ban' ? 'booking ban' : 'fine';

        if ($approve) {
            $message = 'Your appeal was approved. Your ' . $what . ' is lifted.';
        } else {
            $message = 'Your appeal was rejected. Your ' . $what . ' stays in place.';
        }

        if ($reply) {
            $message .= ' Admin note: ' . $reply;
        }

        $details = [
            'Penalty' => self::TYPES[$penalty->type],
            'Reason' => $penalty->reason,
            'Result' => $approve ? 'Lifted' : 'Stays in place',
        ];

        if ($reply) {
            $details['Admin note'] = $reply;
        }

        self::notify($penalty, $message, [
            'heading' => $approve ? 'Appeal approved' : 'Appeal rejected',
            'badge' => $approve ? 'Approved' : 'Rejected',
            'badgeTone' => $approve ? 'success' : 'danger',
            'details' => $details,
        ]);

        return $result;
    }

    private static function notify(Penalty $penalty, $message, $options = [])
    {
        try {
            NotificationCenter::send($penalty->member->user, 'ban', $message, route('member.penalty'), $options);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
