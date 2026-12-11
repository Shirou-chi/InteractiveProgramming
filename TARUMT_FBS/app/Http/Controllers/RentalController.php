<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Rental;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class RentalController extends Controller
{
    public function index(Request $request)
    {
        $member = $this->member();
        if (! $request->filled('booking')) {
            return redirect()->route('booking.my-bookings')
                ->with('status', 'Open a booking ticket to rent equipment for that booking.');
        }

        $booking = $this->ownBooking($member, $request->integer('booking'));

        if ($booking->status !== 'confirmed' || $booking->starts_at->lte(now())) {
            abort(404);
        }

        if ($expired = $this->expireStaleHolds($booking)) {
            return $expired;
        }

        $items = [];

        if ($booking) {
            foreach ($booking->unit->facility->equipment()->orderBy('name')->get() as $equipment) {
                $items[] = ['equipment' => $equipment, 'left' => $equipment->availableFor($booking)];
            }

            $booking->load('rentals.equipment', 'rentals.payment');
        }

        $unbilledRentals = $booking->rentals
            ->whereNull('payment_id')
            ->whereNull('return_status')
            ->values();
        $pendingEquipmentPayments = $booking->payments()
            ->where('type', 'equipment')
            ->where('status', 'pending')
            ->where(function ($query) {
                $query->where('due_at', '>', now())
                    ->orWhere(function ($query) {
                        $query->whereNull('due_at')->where('created_at', '>', now()->subMinutes(AvailabilityService::PENDING_HOLD_MINUTES));
                    });
            })
            ->with('rentalItems.equipment', 'rentalItems.payment')
            ->latest('id')
            ->get();
        $pendingRentalRows = $pendingEquipmentPayments
            ->flatMap(fn (Payment $payment) => $payment->rentalItems->whereNull('return_status'))
            ->values();
        $unpaidRentals = $pendingRentalRows->merge($unbilledRentals)->values();
        $nextHoldExpiry = $unpaidRentals
            ->map(fn (Rental $rental) => $rental->payment?->due_at
                ?? $rental->payment?->created_at?->copy()->addMinutes(AvailabilityService::PENDING_HOLD_MINUTES)
                ?? $rental->created_at?->copy()->addMinutes(AvailabilityService::PENDING_HOLD_MINUTES))
            ->filter()
            ->sortBy(fn ($expiry) => $expiry->timestamp)
            ->first();
        $paidRentals = $booking->rentals
            ->filter(fn (Rental $rental) => $rental->return_status === null && $rental->payment?->status === 'paid')
            ->values();
        $unpaidTotal = $unpaidRentals->sum(fn (Rental $rental) => $rental->quantity * $rental->unitPrice())
            + ($unpaidRentals->isNotEmpty() ? Rental::DEPOSIT_AMOUNT : 0);
        $canReviewInvoice = $unbilledRentals->isNotEmpty() || $pendingEquipmentPayments->count() > 1;
        $continuePayment = $unbilledRentals->isEmpty() && $pendingEquipmentPayments->count() === 1
            ? $pendingEquipmentPayments->first()
            : null;

        return view('facility.equipment', [
            'booking' => $booking,
            'items' => $items,
            'unbilledTotal' => $unpaidTotal,
            'unpaidRentals' => $unpaidRentals,
            'nextHoldExpiry' => $nextHoldExpiry,
            'paidRentals' => $paidRentals,
            'canReviewInvoice' => $canReviewInvoice,
            'continuePayment' => $continuePayment,
        ]);
    }

    public function invoice(int $bookingId)
    {
        $booking = $this->ownBooking($this->member(), $bookingId);

        if ($booking->status !== 'confirmed' || $booking->starts_at->lte(now())) {
            abort(404);
        }

        if ($expired = $this->expireStaleHolds($booking)) {
            return $expired;
        }

        $unbilledRentals = Rental::with('equipment')
            ->where('booking_id', $booking->id)
            ->whereNull('payment_id')
            ->whereNull('return_status')
            ->where('created_at', '>', now()->subMinutes(AvailabilityService::PENDING_HOLD_MINUTES))
            ->orderBy('id')
            ->get();
        $pendingPayments = $booking->payments()
            ->where('type', 'equipment')
            ->where('status', 'pending')
            ->where(function ($query) {
                $query->where('due_at', '>', now())
                    ->orWhere(function ($query) {
                        $query->whereNull('due_at')->where('created_at', '>', now()->subMinutes(AvailabilityService::PENDING_HOLD_MINUTES));
                    });
            })
            ->with('rentalItems.equipment')
            ->orderBy('id')
            ->get();
        $pendingRentals = $pendingPayments
            ->flatMap(fn (Payment $payment) => $payment->rentalItems->whereNull('return_status'))
            ->values();
        $rentals = $pendingRentals->merge($unbilledRentals)->values();

        if ($rentals->isEmpty()) {
            return redirect()->route('facility.equipment', ['booking' => $booking->id])
                ->with('status', 'Add equipment items before creating an invoice.');
        }

        if ($unbilledRentals->isEmpty() && $pendingPayments->count() === 1) {
            return redirect()->route('payment.gateway', ['payment' => $pendingPayments->first()->id]);
        }

        $rentalAmount = round($rentals->sum(fn (Rental $rental) => $rental->quantity * $rental->unitPrice()), 2);
        $depositAmount = Rental::DEPOSIT_AMOUNT;
        $amount = round($rentalAmount + $depositAmount, 2);
        $hasPendingInvoice = $pendingPayments->isNotEmpty();

        return view('facility.equipment-invoice', compact('booking', 'rentals', 'amount', 'rentalAmount', 'depositAmount', 'hasPendingInvoice'));
    }

    public function payInvoice(int $bookingId)
    {
        $member = $this->member();

        $booking = $this->ownBooking($member, $bookingId);

        if ($booking->status !== 'confirmed' || $booking->starts_at->lte(now())) {
            abort(404);
        }

        if ($expired = $this->expireStaleHolds($booking)) {
            return $expired;
        }

        $pendingPayments = $booking->payments()
            ->where('type', 'equipment')
            ->where('status', 'pending')
            ->orderBy('id')
            ->get();

        foreach ($pendingPayments as $pendingPayment) {
            $sessionResult = $this->expirePendingSession($pendingPayment);

            if ($sessionResult) {
                return $sessionResult;
            }
        }

        $payment = DB::transaction(function () use ($bookingId, $member) {
            $booking = Booking::lockForUpdate()->findOrFail($bookingId);

            if ($booking->member_id != $member->user_id) {
                abort(404);
            }

            if ($booking->status !== 'confirmed' || $booking->starts_at->lte(now())) {
                abort(404);
            }

            $pendingPayments = Payment::where('booking_id', $booking->id)
                ->where('type', 'equipment')
                ->where('status', 'pending')
                ->where(function ($query) {
                    $query->where('due_at', '>', now())
                        ->orWhere(function ($query) {
                            $query->whereNull('due_at')->where('created_at', '>', now()->subMinutes(AvailabilityService::PENDING_HOLD_MINUTES));
                        });
                })
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $pendingIds = $pendingPayments->pluck('id');

            $rentals = Rental::with('equipment')
                ->where('booking_id', $booking->id)
                ->whereNull('return_status')
                ->where(function ($query) use ($pendingIds) {
                    $query->where(function ($query) {
                        $query->whereNull('payment_id')
                            ->where('created_at', '>', now()->subMinutes(AvailabilityService::PENDING_HOLD_MINUTES));
                    });

                    if ($pendingIds->isNotEmpty()) {
                        $query->orWhereIn('payment_id', $pendingIds);
                    }
                })
                ->lockForUpdate()
                ->get();

            if ($rentals->isEmpty()) {
                return null;
            }

            $rentalAmount = round($rentals->sum(fn (Rental $rental) => $rental->quantity * $rental->unitPrice()), 2);
            $depositAmount = Rental::DEPOSIT_AMOUNT;
            $amount = round($rentalAmount + $depositAmount, 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages(['equipment' => 'The rental invoice must have a total above RM0.00.']);
            }

            $payment = $pendingPayments->first();
            $dueAt = now()->addMinutes(AvailabilityService::PENDING_HOLD_MINUTES);

            if (! $payment) {
                $payment = Payment::create([
                    'booking_id' => $booking->id,
                    'subtotal' => $rentalAmount,
                    'discount' => 0,
                    'sst' => 0,
                    'fee' => 0,
                    'amount' => $amount,
                    'status' => 'pending',
                    'type' => 'equipment',
                    'due_at' => $dueAt,
                ]);
            }

            $lines = $rentals->groupBy(fn (Rental $rental) => $rental->equipment_id . ':' . number_format($rental->unitPrice(), 2, '.', ''));

            foreach ($lines as $line) {
                $keep = $line->first();
                $keep->unit_price = $keep->unitPrice();
                $keep->quantity = $line->sum('quantity');
                $keep->payment_id = $payment->id;
                $keep->save();

                foreach ($line->skip(1) as $duplicate) {
                    $duplicate->delete();
                }
            }

            $depositAnchor = Rental::where('payment_id', $payment->id)->orderBy('id')->first();
            Rental::where('payment_id', $payment->id)->update(['deposit' => 0]);
            $depositAnchor?->update(['deposit' => $depositAmount]);

            $pendingPayments->skip(1)->each(function (Payment $duplicate) {
                $duplicate->update([
                    'status' => 'cancelled',
                    'reference' => null,
                    'method' => null,
                    'receipt_no' => null,
                    'paid_at' => null,
                ]);
            });

            $payment->update([
                'subtotal' => $rentalAmount,
                'discount' => 0,
                'sst' => 0,
                'fee' => 0,
                'amount' => $amount,
                'promo_code_id' => null,
                'reference' => null,
                'method' => null,
                'due_at' => $dueAt,
            ]);

            return $payment;
        });

        if (! $payment) {
            return redirect()->route('facility.equipment', ['booking' => $bookingId])
                ->with('status', 'There are no unpaid equipment items to invoice.');
        }

        return redirect()->route('payment.gateway', ['payment' => $payment->id]);
    }

    private function expirePendingSession(Payment $payment)
    {
        if (! $payment->reference) {
            return null;
        }

        if (! str_starts_with($payment->reference, 'cs_')) {
            $payment->update(['reference' => null, 'method' => null]);

            return null;
        }

        if (! config('services.stripe.secret')) {
            return redirect()->route('facility.equipment', ['booking' => $payment->booking_id])
                ->with('warning', 'The current payment session must be completed or closed before its invoice can be updated.');
        }

        $stripe = new StripeClient(config('services.stripe.secret'));

        try {
            $session = $stripe->checkout->sessions->retrieve($payment->reference);

            if ($session->status === 'complete' && $session->payment_status === 'paid') {
                return redirect()->route('payment.success', ['session_id' => $session->id]);
            }

            if ($session->status === 'complete') {
                return redirect()->route('facility.equipment', ['booking' => $payment->booking_id])
                    ->with('warning', 'The existing payment is still processing. Wait for its result before changing the invoice.');
            }

            if ($session->status === 'open') {
                $stripe->checkout->sessions->expire($session->id);
            }
        } catch (ApiErrorException $exception) {
            report($exception);

            return redirect()->route('facility.equipment', ['booking' => $payment->booking_id])
                ->with('warning', 'The existing payment could not be checked. Please try again before updating the invoice.');
        }

        $payment->update(['reference' => null, 'method' => null]);

        return null;
    }

    public function store(Request $request, int $booking)
    {
        $member = $this->member();

        $data = $request->validate([
            'qty' => ['required', 'array'],
            'qty.*' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $booking = $this->ownBooking($member, $booking);

        if ($expired = $this->expireStaleHolds($booking)) {
            return $expired;
        }
        $quantities = array_filter($data['qty']);

        if ($booking->status !== 'confirmed' || $booking->starts_at->lte(now())) {
            throw ValidationException::withMessages(['qty' => 'You can only add extras to an upcoming booking.']);
        }

        if (empty($quantities)) {
            $hasUnpaidRentals = Rental::where('booking_id', $booking->id)
                ->whereNull('return_status')
                ->where(function ($query) {
                    $query->whereNull('payment_id')
                        ->orWhereHas('payment', fn ($payment) => $payment->where('status', 'pending'));
                })
                ->exists();

            if ($hasUnpaidRentals) {
                return redirect()->route('facility.equipment.invoice', ['booking' => $booking->id]);
            }

            throw ValidationException::withMessages(['qty' => 'Pick at least one item.']);
        }

        DB::transaction(function () use ($booking, $quantities) {
            foreach ($quantities as $equipmentId => $quantity) {
                $this->rent($booking, $equipmentId, $quantity);
            }
        });

        return redirect()->route('facility.equipment.invoice', ['booking' => $booking->id])
            ->with('status', 'Saved ' . array_sum($quantities) . ' ' . (array_sum($quantities) === 1 ? 'item' : 'items') . ' to the invoice.');
    }

    private function rent(Booking $booking, $equipmentId, int $quantity): void
    {
        $equipment = Equipment::where('facility_id', $booking->unit->facility_id)
            ->lockForUpdate()
            ->find($equipmentId);

        if (! $equipment) {
            throw ValidationException::withMessages(['qty' => 'Pick equipment from this facility.']);
        }

        $left = $equipment->availableFor($booking);

        if ($quantity > $left) {
            throw ValidationException::withMessages(['qty.' . $equipment->id => 'Only ' . $left . ' ' . $equipment->name . ' left for this time.']);
        }

        Rental::create([
            'booking_id' => $booking->id,
            'equipment_id' => $equipment->id,
            'quantity' => $quantity,
            'unit_price' => $equipment->rental_price,
        ]);
    }

    private function expireStaleHolds(Booking $booking)
    {
        $stalePayments = $booking->payments()
            ->where('type', 'equipment')
            ->where('status', 'pending')
            ->where(function ($query) {
                $query->where('due_at', '<=', now())
                    ->orWhere(function ($query) {
                        $query->whereNull('due_at')->where('created_at', '<=', now()->subMinutes(AvailabilityService::PENDING_HOLD_MINUTES));
                    });
            })
            ->get();

        foreach ($stalePayments as $payment) {
            if ($payment->reference && str_starts_with($payment->reference, 'cs_') && config('services.stripe.secret')) {
                $stripe = new StripeClient(config('services.stripe.secret'));

                try {
                    $session = $stripe->checkout->sessions->retrieve($payment->reference, [
                        'expand' => ['payment_intent.latest_charge'],
                    ]);

                    if ($session->status === 'complete' && $session->payment_status === 'paid') {
                        return redirect()->route('payment.success', ['session_id' => $session->id]);
                    }

                    if ($session->status === 'open') {
                        $stripe->checkout->sessions->expire($session->id);
                    }
                } catch (ApiErrorException $exception) {
                    report($exception);

                    try {
                        $session = $stripe->checkout->sessions->retrieve($payment->reference, [
                            'expand' => ['payment_intent.latest_charge'],
                        ]);

                        if ($session->status === 'complete' && $session->payment_status === 'paid') {
                            return redirect()->route('payment.success', ['session_id' => $session->id]);
                        }
                    } catch (ApiErrorException $retryException) {
                        report($retryException);
                    }
                }
            }

            DB::transaction(function () use ($payment) {
                $fresh = Payment::lockForUpdate()->find($payment->id);

                if (! $fresh || $fresh->status !== 'pending') {
                    return;
                }

                $fresh->update(['status' => 'expired']);
                $fresh->rentalItems()->whereNull('return_status')->update([
                    'return_status' => 'expired',
                    'updated_at' => now(),
                ]);
            });
        }

        Rental::where('booking_id', $booking->id)
            ->whereNull('payment_id')
            ->whereNull('return_status')
            ->where('created_at', '<=', now()->subMinutes(AvailabilityService::PENDING_HOLD_MINUTES))
            ->update(['return_status' => 'expired', 'updated_at' => now()]);

        return null;
    }

    private function ownBooking(Member $member, int $bookingId): Booking
    {
        $booking = Booking::with('unit.facility')->findOrFail($bookingId);

        if ($booking->member_id != $member->user_id) {
            abort(403);
        }

        return $booking;
    }

    private function member(): Member
    {
        $member = Member::current();

        if (! $member) {
            abort(403);
        }

        return $member;
    }
}
