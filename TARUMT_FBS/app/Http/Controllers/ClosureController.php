<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Closure;
use App\Models\Facility;
use App\Observers\NotificationCenter;
use App\Services\AvailabilityService;
use App\Services\RefundService;
use App\States\BookingContext;
use App\Support\AdminFacilityAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Stripe\HttpClient\CurlClient;
use Stripe\StripeClient;

class ClosureController extends Controller
{
    public function index()
    {
        $closures = AdminFacilityAccess::scope(Closure::with('facility', 'unit'))
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->get();

        $facilities = AdminFacilityAccess::scope(Facility::with('units'), 'id')->orderBy('building')->orderBy('id')->get();

        return view('facility.admin.closures', compact('closures', 'facilities'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'facility_id' => ['required', 'integer', 'exists:facilities,id'],
            'unit_id' => ['nullable', 'integer', Rule::exists('units', 'id')->where('facility_id', $request->integer('facility_id'))],
            'reason' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ], [
            'facility_id.required' => 'Pick a facility.',
            'unit_id.exists' => 'Pick a unit that belongs to the chosen facility.',
            'ends_at.after' => 'Pick a To time after the From time.',
        ], [
            'facility_id' => 'facility',
            'unit_id' => 'unit',
            'starts_at' => 'From',
            'ends_at' => 'To',
        ]);

        AdminFacilityAccess::authorize((int) $data['facility_id']);

        $data['unit_id'] ??= null;
        $data['starts_at'] = Carbon::parse($data['starts_at']);
        $data['ends_at'] = Carbon::parse($data['ends_at']);

        $bookings = DB::transaction(function () use ($data) {
            Facility::lockForUpdate()->find($data['facility_id']);
            $closure = Closure::firstOrCreate($data);

            if (! $closure->wasRecentlyCreated) {
                return null;
            }

            $bookings = Booking::with('member.user', 'unit.facility')
                ->where(function ($query) {
                    AvailabilityService::onlyTaken($query)->orWhere(function ($query) {
                        $query->where('status', 'pending')->whereHas('payments.shares', fn ($query) => $query->where('status', 'paid'));
                    });
                })
                ->whereHas('unit', fn ($query) => $query->where('facility_id', $closure->facility_id))
                ->when($closure->unit_id, fn ($query) => $query->where('unit_id', $closure->unit_id))
                ->where('starts_at', '<', $closure->ends_at)
                ->where('ends_at', '>', $closure->starts_at)
                ->where('starts_at', '>', now())
                ->whereIn('status', ['pending', 'confirmed'])
                ->orderBy('starts_at')
                ->lockForUpdate()
                ->get();

            foreach ($bookings as $booking) {
                (new BookingContext($booking))->cancel();
            }

            return $bookings;
        });

        if ($bookings === null) {
            return redirect()->route('facility.admin.closures')->with('status', 'This closure already exists.');
        }

        $refunds = 0;
        $failed = 0;
        CurlClient::instance()->setTimeout(10);

        foreach ($bookings as $booking) {
            try {
                $this->closeCheckout($booking);
            } catch (\Throwable $e) {
                report($e);
            }

            try {
                RefundService::refundBooking($booking, 'Facility closed: ' . $data['reason']);

                if ($booking->payments()->whereHas('refunds', fn ($query) => $query->whereIn('status', ['pending', 'approved']))->exists()) {
                    $refunds++;
                }
            } catch (\Throwable $e) {
                report($e);
                $failed++;
            }

            NotificationCenter::send(
                $booking->member->user,
                'booking_reminder',
                'Your booking at ' . $booking->unit->facility->name . ' ' . $booking->unit->name . ' on ' . $booking->starts_at->format('D j M, H:i') . ' is cancelled. Facility closed: ' . $data['reason'],
                route('booking.my-bookings')
            );
        }

        $status = 'Closure added.';

        if ($bookings->isNotEmpty()) {
            $status .= ' ' . $bookings->count() . ' ' . Str::plural('booking', $bookings->count()) . ' cancelled, ' . $refunds . ' ' . Str::plural('refund', $refunds) . ' started';
            $status .= $failed > 0 ? ', ' . $failed . ' ' . Str::plural('refund', $failed) . ' failed.' : '.';
        }

        return redirect()->route('facility.admin.closures')->with('status', $status);
    }

    public function destroy(Closure $closure)
    {
        AdminFacilityAccess::authorize($closure->facility_id);
        $closure->delete();

        return redirect()->route('facility.admin.closures')->with('status', 'Closure removed.');
    }

    private function closeCheckout(Booking $booking)
    {
        foreach ($booking->payments()->where('status', 'pending')->with('shares')->get() as $payment) {
            $session = $this->closeSession($payment->reference);

            if ($session?->status === 'complete' && $session->payment_status === 'paid') {
                $payment->update(['status' => 'paid', 'reference' => $session->payment_intent, 'paid_at' => now()]);

                continue;
            }

            foreach ($payment->shares->where('status', 'pending') as $share) {
                $session = $this->closeSession($share->reference);

                if ($session?->status === 'complete' && $session->payment_status === 'paid') {
                    $share->update(['status' => 'paid', 'reference' => $session->payment_intent]);
                } else {
                    $share->update(['status' => 'expired']);
                }
            }

            if (! $payment->shares()->where('status', 'paid')->exists()) {
                $payment->update(['status' => 'cancelled']);
            }
        }
    }

    private function closeSession($reference)
    {
        if (! $reference || ! config('services.stripe.secret')) {
            return null;
        }

        $stripe = new StripeClient(config('services.stripe.secret'));
        $session = $stripe->checkout->sessions->retrieve($reference);

        if ($session->status === 'open') {
            $session = $stripe->checkout->sessions->expire($reference);
        }

        return $session;
    }
}
