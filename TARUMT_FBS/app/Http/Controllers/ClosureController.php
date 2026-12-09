<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Closure;
use App\Models\Facility;
use App\Observers\NotificationCenter;
use App\Services\AvailabilityService;
use App\Services\RefundService;
use App\States\BookingContext;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Stripe\HttpClient\CurlClient;
use Stripe\StripeClient;

class ClosureController extends Controller
{
    public function index(Request $request)
    {
        $now = now();
        $past = $request->query('view') === 'past';
        $closures = Closure::with('facility', 'unit', 'damageReports')
            ->where('ends_at', $past ? '<=' : '>', $now)
            ->orderBy('starts_at', $past ? 'desc' : 'asc')
            ->orderBy('id')
            ->get();

        $facilities = Facility::with(['units' => fn ($query) => $query->orderBy('name')])
            ->orderBy('name')->orderBy('building')->get();
        $editing = $closures->firstWhere('id', $request->integer('edit'));
        if ($editing?->damageReports->isNotEmpty()) {
            $editing = null;
        }

        return view('facility.admin.closures', compact('closures', 'facilities', 'editing', 'past', 'now'));
    }

    public function store(Request $request)
    {
        $unit = Rule::exists('units', 'id')->where('facility_id', $request->integer('facility_id'));
        $data = $this->closureDetails($request, true, [
            'facility_id' => ['required', 'integer', 'exists:facilities,id'],
            'unit_scope' => ['nullable', Rule::in(['all', 'selected'])],
            'unit_ids' => ['required_if:unit_scope,selected', 'array', 'list'],
            'unit_ids.*' => ['required', 'integer', 'distinct', $unit],
            'unit_id' => ['nullable', 'integer', $unit],
        ], [
            'facility_id.required' => 'Pick a facility.',
            'unit_ids.required_if' => 'Select at least one unit.',
            'unit_ids.*.exists' => 'Pick units that belong to the chosen facility.',
            'unit_id.exists' => 'Pick a unit that belongs to the chosen facility.',
        ]);
        $unitIds = match ($data['unit_scope'] ?? null) {
            'all' => [],
            'selected' => $data['unit_ids'],
            default => isset($data['unit_id']) ? [$data['unit_id']] : [],
        };

        return $this->saveClosure((int) $data['facility_id'], array_map('intval', $unitIds), Arr::only($data, ['reason', 'starts_at', 'ends_at']));
    }

    public function update(Request $request, Closure $closure)
    {
        if ($closure->damageReports()->exists()) {
            return redirect()->route('facility.admin.closures')->with('error', 'Resolve the linked damage report to end this repair closure.');
        }

        $data = $this->closureDetails($request, false);

        return $this->saveClosure($closure->facility_id, [], $data, $closure);
    }

    private function closureDetails(Request $request, bool $creating, array $rules = [], array $messages = []): array
    {
        $dateRules = $creating ? ['required', 'date', 'after_or_equal:today'] : ['required', 'date'];
        $data = $request->validate($rules + [
            'reason' => ['required', 'string', 'max:255'],
            'starts_at' => $dateRules,
            'ends_at' => [...$dateRules, 'after:starts_at'],
        ], $messages + [
            'starts_at.after_or_equal' => 'The start date must be today or later.',
            'ends_at.after_or_equal' => 'The end date must be today or later.',
        ], [
            'starts_at' => 'Start',
            'ends_at' => 'End',
        ]);

        $data['starts_at'] = Carbon::parse($data['starts_at'])->setTimezone(config('app.timezone'));
        $data['ends_at'] = Carbon::parse($data['ends_at'])->setTimezone(config('app.timezone'));

        if ($data['ends_at']->lt($data['starts_at']->copy()->addHour())) {
            throw ValidationException::withMessages(['ends_at' => 'The end time must be at least one hour after the start.']);
        }

        return $data;
    }

    private function saveClosure(int $facilityId, array $unitIds, array $data, ?Closure $editing = null)
    {
        $bookings = DB::transaction(function () use ($facilityId, $unitIds, $data, $editing) {
            $facility = Facility::lockForUpdate()->findOrFail($facilityId);
            if ($editing) {
                $editing = Closure::lockForUpdate()->findOrFail($editing->id);
                $unitIds = [$editing->unit_id];
            } elseif ($unitIds === []) {
                $unitIds = $facility->units()->pluck('id')->all() ?: [null];
            }

            $wholeFacility = $unitIds === [null];
            $overlaps = Closure::where('facility_id', $facilityId)
                ->when($editing, fn ($query) => $query->where('id', '!=', $editing->id))
                ->when(! $wholeFacility, fn ($query) => $query->where(fn ($query) => $query->whereNull('unit_id')->orWhereIn('unit_id', $unitIds)))
                ->where('starts_at', '<', $data['ends_at'])
                ->where('ends_at', '>', $data['starts_at'])
                ->get();

            if ($overlaps->isNotEmpty()) {
                $sameUnits = $overlaps->count() === count($unitIds)
                    && collect($unitIds)->every(fn ($unitId) => $overlaps->contains('unit_id', $unitId));
                if (! $editing && $sameUnits && $overlaps->every(fn ($closure) => $closure->reason === $data['reason']
                    && $closure->starts_at->eq($data['starts_at']) && $closure->ends_at->eq($data['ends_at']))) {
                    return null;
                }

                throw ValidationException::withMessages(['starts_at' => 'A closure already overlaps this time for at least one of these units.']);
            }

            if ($editing) {
                $editing->update($data);
            } else {
                foreach ($unitIds as $unitId) {
                    Closure::create($data + ['facility_id' => $facilityId, 'unit_id' => $unitId]);
                }
            }

            $bookings = Booking::with('member.user', 'unit.facility')
                ->where(function ($query) {
                    AvailabilityService::onlyTaken($query)->orWhere(function ($query) {
                        $query->where('status', 'pending')->whereHas('payments.shares', fn ($query) => $query->where('status', 'paid'));
                    });
                })
                ->whereHas('unit', fn ($query) => $query->where('facility_id', $facilityId))
                ->when(! $wholeFacility, fn ($query) => $query->whereIn('unit_id', $unitIds))
                ->where('starts_at', '<', $data['ends_at'])
                ->where('ends_at', '>', $data['starts_at'])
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

        $status = match (true) {
            $bookings === null => 'This closure already exists.',
            $editing !== null => 'Closure updated.',
            default => 'Closure added.',
        };

        if ($bookings !== null) {
            CurlClient::instance()->setTimeout(10);
        }

        if ($bookings?->isNotEmpty()) {
            $status .= $this->processCancelledBookings($bookings, $data['reason']);
        }

        $past = $editing && $data['ends_at']->lte(now());

        return redirect()->route('facility.admin.closures', $past ? ['view' => 'past'] : [])->with('status', $status);
    }

    private function processCancelledBookings(Collection $bookings, string $reason): string
    {
        $refunds = 0;
        $failed = 0;
        foreach ($bookings as $booking) {
            try {
                $this->closeCheckout($booking);
            } catch (\Throwable $e) {
                report($e);
            }

            try {
                RefundService::refundBooking($booking, 'Facility closed: ' . $reason);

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
                'Your booking at ' . $booking->unit->facility->name . ' ' . $booking->unit->name . ' on ' . $booking->starts_at->format('D j M, H:i') . ' is cancelled. Facility closed: ' . $reason,
                route('booking.my-bookings')
            );
        }

        $summary = ' ' . $bookings->count() . ' ' . Str::plural('booking', $bookings->count()) . ' cancelled, ' . $refunds . ' ' . Str::plural('refund', $refunds) . ' started';

        return $summary . ($failed > 0 ? ', ' . $failed . ' ' . Str::plural('refund', $failed) . ' failed.' : '.');
    }

    public function destroy(Closure $closure)
    {
        if ($closure->damageReports()->exists()) {
            return redirect()->route('facility.admin.closures')->with('error', 'Resolve the linked damage report to end this repair closure.');
        }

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
