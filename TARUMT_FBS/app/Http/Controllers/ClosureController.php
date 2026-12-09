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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Stripe\HttpClient\CurlClient;
use Stripe\StripeClient;

class ClosureController extends Controller
{
    public function index(Request $request)
    {
        $view = $request->query('view') === 'past' ? 'past' : 'upcoming';
        $query = Closure::with('facility', 'unit');
        $view === 'past'
            ? $query->where('ends_at', '<', now())
            : $query->where('ends_at', '>=', now());
        $closures = $query->orderByDesc('starts_at')->paginate(10)->withQueryString();
        $editing = $view === 'past'
            ? Closure::with('facility', 'unit')->find($request->integer('edit'))
            : null;

        $facilities = Facility::with('units')->orderBy('building')->orderBy('id')->get();

        return view('facility.admin.closures', compact('closures', 'facilities', 'view', 'editing'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'facility_id' => ['required', 'integer', 'exists:facilities,id'],
            'unit_id' => ['nullable', 'integer', Rule::exists('units', 'id')->where('facility_id', $request->integer('facility_id'))],
            'unit_scope' => ['nullable', Rule::in(['all', 'selected'])],
            'unit_ids' => ['required_if:unit_scope,selected', 'array', 'min:1'],
            'unit_ids.*' => ['integer', Rule::exists('units', 'id')->where('facility_id', $request->integer('facility_id'))],
            'reason' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date', 'after_or_equal:today'],
            'ends_at' => ['required', 'date', 'after:starts_at', 'after_or_equal:today'],
        ], [
            'facility_id.required' => 'Pick a facility.',
            'unit_id.exists' => 'Pick a unit that belongs to the chosen facility.',
            'unit_ids.*.exists' => 'Pick units that belong to the chosen facility.',
            'starts_at.after_or_equal' => 'The Start must not be before today.',
            'ends_at.after' => 'The End must be after the Start.',
            'ends_at.after_or_equal' => 'The End must be at least one hour after the Start.',
        ], [
            'facility_id' => 'facility',
            'unit_id' => 'unit',
            'starts_at' => 'Start',
            'ends_at' => 'End',
        ]);

        $data['starts_at'] = Carbon::parse($data['starts_at']);
        $data['ends_at'] = Carbon::parse($data['ends_at']);
        if ($data['ends_at']->lt($data['starts_at']->copy()->addHour())) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'ends_at' => 'The End must be at least one hour after the Start.',
            ]);
        }
        $facility = Facility::with('units')->findOrFail($data['facility_id']);
        $unitIds = ($data['unit_scope'] ?? null) === 'selected'
            ? array_values(array_unique($data['unit_ids'] ?? []))
            : (isset($data['unit_id']) && $data['unit_id']
                ? [(int) $data['unit_id']]
                : (array_key_exists('unit_scope', $data) ? $facility->units->modelKeys() : [null]));
        if ($unitIds === []) {
            $unitIds = [null];
        }

        $result = DB::transaction(function () use ($data, $facility, $unitIds) {
            Facility::lockForUpdate()->find($data['facility_id']);
            $overlapQuery = Closure::where('facility_id', $facility->id)
                ->where('starts_at', '<', $data['ends_at'])
                ->where('ends_at', '>', $data['starts_at']);
            if (in_array(null, $unitIds, true)) {
                $overlapQuery->whereNull('unit_id');
            } else {
                $overlapQuery->whereIn('unit_id', $unitIds);
            }
            $overlaps = $overlapQuery->lockForUpdate()->get();

            $alreadyExists = count($unitIds) === $overlaps->count();
            foreach ($unitIds as $unitId) {
                $alreadyExists = $alreadyExists && $overlaps->contains(fn ($closure) =>
                    (int) $closure->unit_id === (int) $unitId
                    && $closure->starts_at->eq($data['starts_at'])
                    && $closure->ends_at->eq($data['ends_at'])
                    && $closure->reason === $data['reason']
                );
            }

            if ($alreadyExists) {
                return ['duplicate' => true, 'bookings' => collect()];
            }

            if ($overlaps->isNotEmpty()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'starts_at' => 'This time overlaps an existing closure for one or more selected units.',
                ]);
            }

            $closures = collect($unitIds)->map(fn ($unitId) => Closure::create([
                'facility_id' => $facility->id,
                'unit_id' => $unitId,
                'reason' => $data['reason'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
            ]));

            $unitIdsForBooking = $closures->pluck('unit_id')->filter()->values();
            $isFacilityWide = $closures->contains(fn ($closure) => $closure->unit_id === null);
            $bookings = Booking::with('member.user', 'unit.facility')
                ->where(function ($query) {
                    AvailabilityService::onlyTaken($query)->orWhere(function ($query) {
                        $query->where('status', 'pending')->whereHas('payments.shares', fn ($query) => $query->where('status', 'paid'));
                    });
                })
                ->whereHas('unit', fn ($query) => $query->where('facility_id', $facility->id))
                ->when(! $isFacilityWide && $unitIdsForBooking->isNotEmpty(), fn ($query) => $query->whereIn('unit_id', $unitIdsForBooking))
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

            return ['duplicate' => false, 'bookings' => $bookings];
        });

        if ($result['duplicate']) {
            return redirect()->route('facility.admin.closures')->with('status', 'This closure already exists.');
        }

        $bookings = $result['bookings'];

        $refunds = 0;
        $failed = 0;
        CurlClient::instance()->setTimeout(10);

        foreach ($bookings as $booking) {
            try {
                self::closeCheckout($booking);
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

    public function update(Request $request, Closure $closure)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ], [], ['starts_at' => 'Start', 'ends_at' => 'End']);

        $closure->update([
            'reason' => $data['reason'],
            'starts_at' => Carbon::parse($data['starts_at']),
            'ends_at' => Carbon::parse($data['ends_at']),
        ]);

        return redirect()->route('facility.admin.closures', ['view' => 'past'])->with('status', 'Closure updated.');
    }

    public function destroy(Closure $closure)
    {
        $closure->delete();

        return redirect()->route('facility.admin.closures')->with('status', 'Closure removed.');
    }

    public static function closeCheckout(Booking $booking)
    {
        foreach ($booking->payments()->where('status', 'pending')->with('shares')->get() as $payment) {
            $session = self::closeSession($payment->reference);

            if ($session?->status === 'complete' && $session->payment_status === 'paid') {
                $payment->update(['status' => 'paid', 'reference' => $session->payment_intent, 'paid_at' => now()]);

                continue;
            }

            foreach ($payment->shares->where('status', 'pending') as $share) {
                $session = self::closeSession($share->reference);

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

    private static function closeSession($reference)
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
