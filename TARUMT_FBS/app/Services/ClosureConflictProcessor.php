<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Services;

use App\Models\Booking;
use App\Models\Closure;
use App\Observers\NotificationCenter;
use App\States\BookingContext;
use Illuminate\Support\Facades\DB;
use Stripe\HttpClient\CurlClient;
use Stripe\StripeClient;

class ClosureConflictProcessor
{
    public const NOTICE_MINUTES = 10;

    public function processDueClosures(): array
    {
        $closureIds = Closure::query()
            ->whereNull('damage_report_id')
            ->where('starts_at', '<=', now()->addMinutes(self::NOTICE_MINUTES))
            ->where('ends_at', '>', now())
            ->orderBy('starts_at')
            ->pluck('id');

        $totals = ['cancelled' => 0, 'refunds' => 0, 'refund_failures' => 0];

        foreach ($closureIds as $closureId) {
            $totals = $this->addTotals($totals, $this->processClosure($closureId, onlyDueBookings: true, repairManaged: false));
        }

        return $totals;
    }

    public function processRepairClosureImmediately(int $closureId): array
    {
        return $this->processClosure($closureId, onlyDueBookings: false, repairManaged: true);
    }

    private function processClosure(int $closureId, bool $onlyDueBookings, bool $repairManaged): array
    {
        $result = DB::transaction(function () use ($closureId, $onlyDueBookings, $repairManaged) {
            $closure = Closure::with('facility', 'damageReport')
                ->lockForUpdate()
                ->find($closureId);

            if (! $closure
                || ($repairManaged
                    ? ($closure->damage_report_id === null || $closure->damageReport?->status !== \App\Models\DamageReport::ASSIGNED)
                    : $closure->damage_report_id !== null)
                || ($onlyDueBookings && ($closure->starts_at->gt(now()->addMinutes(self::NOTICE_MINUTES)) || $closure->ends_at->lte(now())))) {
                return null;
            }

            $bookings = AvailabilityService::closureConflictBookings(Booking::with('member.user', 'unit.facility'))
                ->whereHas('unit', fn ($query) => $query->where('facility_id', $closure->facility_id))
                ->when($closure->unit_id !== null, fn ($query) => $query->where('unit_id', $closure->unit_id))
                ->where('starts_at', '<', $closure->ends_at)
                ->where('ends_at', '>', $closure->starts_at)
                ->where('starts_at', '>', now())
                ->when($onlyDueBookings, fn ($query) => $query->where('starts_at', '<=', now()->addMinutes(self::NOTICE_MINUTES)))
                ->orderBy('starts_at')
                ->lockForUpdate()
                ->get();

            foreach ($bookings as $booking) {
                (new BookingContext($booking))->cancel();
            }

            return ['closure' => $closure, 'bookings' => $bookings];
        });

        return $this->notifyCancelledBookings($result);
    }

    private function notifyCancelledBookings(?array $result): array
    {
        $totals = ['cancelled' => 0, 'refunds' => 0, 'refund_failures' => 0];

        if (! $result) {
            return $totals;
        }

        $closure = $result['closure'];

        foreach ($result['bookings'] as $booking) {
            $totals['cancelled']++;

            try {
                self::closeCheckout($booking);
            } catch (\Throwable $exception) {
                report($exception);
            }

            try {
                RefundService::refundBooking($booking, 'Facility closed: ' . $closure->reason);

                if ($booking->payments()->whereHas('refunds', fn ($query) => $query->whereIn('status', ['pending', 'approved']))->exists()) {
                    $totals['refunds']++;
                }
            } catch (\Throwable $exception) {
                report($exception);
                $totals['refund_failures']++;
            }

            try {
                BookingChangeNotifier::facilityClosed($booking, $closure->reason);
            } catch (\Throwable $exception) {
                report($exception);
            }

            NotificationCenter::send(
                $booking->member->user,
                'booking_reminder',
                'Your booking at ' . $booking->unit->facility->name . ' ' . $booking->unit->name . ' on ' . $booking->starts_at->format('D j M, H:i') . ' is cancelled. Facility closed: ' . $closure->reason,
                route('booking.my-bookings'),
                [
                    'forceEmail' => true,
                    'emailSubject' => 'TAR UMT FBS: Booking cancelled due to a facility closure',
                    'heading' => 'Booking cancelled',
                    'badge' => 'Facility closure',
                    'badgeTone' => 'warning',
                    'details' => EmailService::bookingDetails($booking) + ['Closure reason' => $closure->reason],
                    'reference' => EmailService::bookingReference($booking),
                    'buttonText' => 'View my bookings',
                ]
            );
        }

        return $totals;
    }

    private function addTotals(array $totals, array $additional): array
    {
        foreach ($totals as $key => $value) {
            $totals[$key] += $additional[$key];
        }

        return $totals;
    }

    public static function closeCheckout(Booking $booking): void
    {
        $recent = now()->subDay();

        $payments = $booking->payments()
            ->where(function ($query) use ($recent) {
                $query->where('status', 'pending')
                    ->orWhere(fn ($query) => $query->where('status', 'expired')->where('updated_at', '>', $recent));
            })
            ->with('shares')
            ->get();

        foreach ($payments as $payment) {
            try {
                $session = self::closeSession($payment->reference);

                if ($session?->status === 'complete' && $session->payment_status === 'paid') {
                    if ($payment->status === 'expired' && self::refunded($session->payment_intent)) {
                        continue;
                    }

                    $payment->update(['status' => 'paid', 'reference' => $session->payment_intent, 'paid_at' => now()]);

                    continue;
                }

                $shares = $payment->shares->filter(fn ($share) => $share->status === 'pending'
                    || ($share->status === 'expired' && $share->updated_at->gt($recent)));

                foreach ($shares as $share) {
                    $session = self::closeSession($share->reference);

                    if ($session?->status === 'complete' && $session->payment_status === 'paid') {
                        if ($share->status === 'expired' && self::refunded($session->payment_intent)) {
                            continue;
                        }

                        $share->update(['status' => 'paid', 'paid_at' => now(), 'reference' => $session->payment_intent]);
                    } elseif ($share->status === 'pending') {
                        $share->update(['status' => 'expired']);
                    }
                }

                if (! $payment->shares()->where('status', 'paid')->exists()) {
                    $payment->update(['status' => 'cancelled']);
                } elseif ($payment->status === 'expired') {
                    $payment->update(['status' => 'pending']);
                }
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
    }

    private static function refunded($paymentIntent): bool
    {
        $stripe = new StripeClient(config('services.stripe.secret'));

        return count($stripe->refunds->all(['payment_intent' => $paymentIntent, 'limit' => 1])->data) > 0;
    }

    private static function closeSession(?string $reference)
    {
        if (! $reference || ! config('services.stripe.secret')) {
            return null;
        }

        CurlClient::instance()->setTimeout(10);
        $stripe = new StripeClient(config('services.stripe.secret'));
        $session = $stripe->checkout->sessions->retrieve($reference);

        if ($session->status === 'open') {
            $session = $stripe->checkout->sessions->expire($reference);
        }

        return $session;
    }
}
