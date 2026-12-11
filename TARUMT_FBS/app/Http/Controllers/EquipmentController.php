<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Facility;
use App\Models\Booking;
use App\Models\Penalty;
use App\Models\Payment;
use App\Models\Rental;
use App\Observers\NotificationCenter;
use App\Services\AvailabilityService;
use App\Services\PenaltyService;
use App\Services\RefundServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EquipmentController extends Controller
{
    public function index(Request $request)
    {
        $requestedView = $request->query('view');
        $legacyStatus = in_array($requestedView, ['current', 'past'], true) ? $requestedView : null;
        $view = $legacyStatus || $requestedView === 'rentals' ? 'rentals' : 'inventory';
        $requestedStatus = $request->query('rental_status', $legacyStatus);
        $rentalStatus = in_array($requestedStatus, ['all', 'waiting', 'pickup', 'current', 'past'], true)
            ? $requestedStatus
            : 'all';
        $rentalStatus = $rentalStatus === 'pickup' ? 'waiting' : $rentalStatus;
        $search = trim((string) $request->query('search', ''));
        $buildingOptions = Facility::whereNotNull('building')->distinct()->orderBy('building')->pluck('building', 'building')->all();
        $requestedBuilding = (string) $request->query('building', '');
        $selectedBuilding = array_key_exists($requestedBuilding, $buildingOptions) ? $requestedBuilding : null;

        $query = Equipment::with('facility')
            ->withSum(['rentals as out_now' => function ($query) {
                $query->holdingStock()->whereNotNull('collected_at')->whereHas('booking', function ($query) {
                    AvailabilityService::onlyTaken($query)->where('starts_at', '<=', now());
                });
            }], 'quantity')
            ->orderBy('facility_id')
            ->orderBy('name');
        if ($selectedBuilding) {
            $query->whereHas('facility', fn ($facility) => $facility->where('building', $selectedBuilding));
        }
        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%')
                    ->orWhereHas('facility', fn ($facility) => $facility->where('name', 'like', '%' . $search . '%')->orWhere('building', 'like', '%' . $search . '%'));
            });
        }

        $equipment = (clone $query)->paginate(10)->withQueryString();
        $allEquipment = (clone $query)->get();

        $paidRentalLines = function ($query): void {
            $query->whereNotNull('payment_id')
                ->whereHas('payment', fn ($payment) => $payment->whereIn('status', ['paid', 'partially_refunded']));
        };
        $rentalLineFilter = function ($query) use ($rentalStatus, $paidRentalLines): void {
            $paidRentalLines($query);

            if ($rentalStatus === 'waiting') {
                $query->whereNull('return_status')->whereNull('collected_at');
            } elseif ($rentalStatus === 'current') {
                $query->whereNull('return_status')->whereNotNull('collected_at');
            } elseif ($rentalStatus === 'past') {
                $query->whereIn('return_status', Rental::RETURN_STATUSES);
            } else {
                $query->where(function ($query) {
                    $query->whereNull('return_status')->orWhereIn('return_status', Rental::RETURN_STATUSES);
                });
            }
        };
        $pastRentalLines = function ($query) use ($paidRentalLines): void {
            $paidRentalLines($query);
            $query->whereIn('return_status', Rental::RETURN_STATUSES);
        };
        $withRentalItems = function ($query) use ($rentalLineFilter): void {
            $rentalLineFilter($query);
            $query->with(['equipment', 'penalty', 'payment.refunds'])->orderBy('equipment_id')->orderBy('id');
        };

        $rentalsQuery = Booking::with([
            'member.user',
            'unit.facility',
            'rentals' => $withRentalItems,
        ])->whereNotIn('status', AvailabilityService::NOT_TAKEN_STATUSES);

        if ($rentalStatus === 'past') {
            $rentalsQuery->whereHas('rentals', $pastRentalLines);
        } elseif ($rentalStatus === 'waiting') {
            $rentalsQuery->whereHas('rentals', function ($query) use ($paidRentalLines) {
                $paidRentalLines($query);
                $query->whereNull('return_status')->whereNull('collected_at');
            });
        } elseif ($rentalStatus === 'current') {
            $rentalsQuery->where('status', 'checked_in')
                ->where('starts_at', '<=', now())
                ->whereHas('rentals', $rentalLineFilter);
        } else {
            $rentalsQuery->whereHas('rentals', $rentalLineFilter);
        }

        if ($selectedBuilding) {
            $rentalsQuery->whereHas('unit.facility', fn ($facility) => $facility->where('building', $selectedBuilding));
        }
        if ($search !== '') {
            $rentalsQuery->where(function ($query) use ($search, $rentalLineFilter) {
                $query->whereHas('rentals', function ($rentals) use ($search, $rentalLineFilter) {
                    $rentalLineFilter($rentals);
                    $rentals->whereHas('equipment', fn ($equipment) => $equipment->where('name', 'like', '%' . $search . '%'));
                })
                    ->orWhereHas('member.user', fn ($user) => $user->where('name', 'like', '%' . $search . '%'))
                    ->orWhereHas('unit', fn ($unit) => $unit->where('name', 'like', '%' . $search . '%'))
                    ->orWhereHas('unit.facility', fn ($facility) => $facility->where('name', 'like', '%' . $search . '%')->orWhere('building', 'like', '%' . $search . '%'));
            });
        }

        $rentals = $rentalsQuery->latest('starts_at')->latest('id')->paginate(10)->withQueryString();
        $returnBooking = null;

        if ($view === 'rentals' && $request->filled('return_booking')) {
            $returnBooking = Booking::with('member.user', 'unit.facility')
                ->where('status', 'checked_in')
                ->find($request->integer('return_booking'));

            if ($returnBooking) {
                $returnBooking->setRelation('rentals', Rental::with('equipment', 'payment')
                    ->whereNull('return_status')
                    ->whereNotNull('payment_id')
                    ->whereNotNull('collected_at')
                    ->whereHas('payment', fn ($payment) => $payment->whereIn('status', ['paid', 'partially_refunded']))
                    ->where('booking_id', $returnBooking->id)
                    ->whereHas('booking', fn ($booking) => AvailabilityService::onlyTaken($booking)->where('starts_at', '<=', now()))
                    ->orderBy('equipment_id')
                    ->orderBy('id')
                    ->get());
            }
        }

        $data = [
            'equipment' => $equipment,
            'editing' => $allEquipment->firstWhere('id', $request->integer('equipment')),
            'rentals' => $rentals,
            'returnBooking' => $returnBooking,
            'view' => $view,
            'rentalStatus' => $rentalStatus,
            'rentalStatusOptions' => ['all' => 'All rental statuses', 'waiting' => 'Waiting', 'current' => 'Current holding', 'past' => 'Past rental'],
            'search' => $search,
            'selectedBuilding' => $selectedBuilding,
            'venueOptions' => ['' => 'All venues'] + $buildingOptions,
            'facilityOptions' => Facility::orderBy('building')->orderBy('id')->get(),
            'outNow' => $allEquipment->sum(fn ($item) => (int) $item->out_now),
            'lateToday' => Rental::where('return_status', 'late')->where('updated_at', '>=', today())->count(),
            'damagedThisMonth' => Rental::where('return_status', 'damaged')->where('updated_at', '>=', now()->startOfMonth())->count(),
            'pickupCount' => Booking::where('status', 'checked_in')
                ->where('starts_at', '<=', now())
                ->whereHas('rentals', fn ($query) => $query->whereNull('return_status')->whereNull('collected_at')->whereNotNull('payment_id')->whereHas('payment', fn ($payment) => $payment->whereIn('status', ['paid', 'partially_refunded'])))
                ->count(),
            'currentRentalCount' => Booking::where('status', 'checked_in')
                ->where('starts_at', '<=', now())
                ->whereHas('rentals', fn ($query) => $query->whereNull('return_status')->whereNotNull('collected_at')->whereNotNull('payment_id')->whereHas('payment', fn ($payment) => $payment->whereIn('status', ['paid', 'partially_refunded'])))
                ->count(),
            'pastRentalCount' => Rental::where($pastRentalLines)->whereHas('booking', fn ($booking) => $booking->whereNotIn('status', AvailabilityService::NOT_TAKEN_STATUSES))->count(),
        ];

        if ($request->ajax()) {
            return view('facility.admin.partials.equipment-results', $data);
        }

        return view('facility.admin.equipment', $data);
    }

    public function store(Request $request)
    {
        $data = $request->validateWithBag('newItem', $this->rules() + [
            'facility_id' => ['required', 'integer', 'exists:facilities,id'],
        ], ['facility_id.required' => 'Pick a facility.'], ['facility_id' => 'facility', 'stock' => 'stock count', 'rental_price' => 'rental price']);

        $item = Equipment::create($data);

        return redirect()->route('facility.admin.equipment')->with('status', $item->name . ' added.');
    }

    public function update(Request $request, Equipment $equipment)
    {
        $data = $request->validate($this->rules(), [], ['stock' => 'stock count', 'rental_price' => 'rental price']);

        $equipment->update($data);

        return redirect()->route('facility.admin.equipment')->with('status', $equipment->name . ' saved.');
    }

    public function destroy(Equipment $equipment)
    {
        if ($equipment->rentals()->exists()) {
            return redirect()->route('facility.admin.equipment')
                ->with('error', $equipment->name . ' has rentals, so it cannot be deleted. Set its stock to 0 instead.');
        }

        $equipment->delete();

        return redirect()->route('facility.admin.equipment')->with('status', $equipment->name . ' deleted.');
    }

    public function markReturn(Request $request, Rental $rental)
    {
        $data = $request->validate([
            'return_status' => ['required', Rule::in(Rental::RETURN_STATUSES)],
        ]);

        if (! $rental->collected_at) {
            return redirect()->route('facility.admin.equipment', ['view' => 'rentals', 'rental_status' => 'waiting'])
                ->withErrors(['return_status' => 'Confirm the equipment handover before recording a return.']);
        }

        if ($rental->booking->starts_at->gt(now())) {
            return redirect()->route('facility.admin.equipment')
                ->withErrors(['return_status' => 'This booking has not started yet, so nothing can be returned.']);
        }

        [$penalty, $notice] = DB::transaction(function () use ($rental, $data) {
            $fresh = Rental::with('equipment', 'booking.member.user')->lockForUpdate()->findOrFail($rental->id);
            if (! $fresh->collected_at) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'return_status' => 'Confirm the equipment handover before recording a return.',
                ]);
            }
            $oldStatus = $fresh->return_status;
            $changed = $oldStatus !== $data['return_status'];
            $item = $fresh->quantity . ' x ' . $fresh->equipment->name;

            if ($changed && $oldStatus === 'damaged') {
                Equipment::whereKey($fresh->equipment_id)->increment('stock', $fresh->quantity);
            }

            if ($changed && $data['return_status'] === 'damaged') {
                $equipment = Equipment::query()->lockForUpdate()->findOrFail($fresh->equipment_id);
                if ($equipment->stock < $fresh->quantity) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'return_status' => 'There is not enough recorded stock to deduct this damaged quantity. Review the inventory count first.',
                    ]);
                }
                $equipment->decrement('stock', $fresh->quantity);
            }

            $fresh->update(['return_status' => $data['return_status']]);

            if ($fresh->return_status === 'returned') {
                $old = Penalty::where('rental_id', $fresh->id)->lockForUpdate()->first();
                $cancelled = $old && $old->status === 'active';

                if ($cancelled) {
                    $old->update(['status' => 'cancelled']);
                }

                return [null, $changed && $cancelled ? 'Your RM' . number_format($old->amount, 2) . ' fine for ' . $item . ' is cancelled. It was marked returned.' : null];
            }

            if ($changed && $fresh->return_status === 'late') {
                $penalty = PenaltyService::create(
                    $fresh->booking->member,
                    'ban',
                    'Late equipment return: ' . $item,
                    0,
                    3,
                    null,
                    $fresh->id
                );

                return [$penalty, null];
            }

            return [null, null];
        });

        if ($notice) {
            NotificationCenter::send($rental->booking->member->user, 'ban', $notice, route('member.penalty'));
        }

        $rental->load('booking.member.user', 'equipment');
        $name = $rental->booking->member->user->name;
        $redirect = redirect()->route('facility.admin.equipment', ['view' => 'rentals', 'rental_status' => 'all'])
            ->with('status', $name . ': ' . $rental->equipment->name . ' marked ' . $rental->return_status . '.');

        if ($penalty && $penalty->type === 'fine') {
            $redirect->with('penalty', [
                'title' => $name . ' · ' . $rental->equipment->name . ' ' . $rental->return_status,
                'text' => 'RM' . number_format($penalty->amount, 2) . ' penalty on their profile. They can appeal.',
            ]);
        }

        return $redirect;
    }

    public function collectBooking(Booking $booking)
    {
        $collectedAt = now();

        $count = DB::transaction(function () use ($booking, $collectedAt) {
            $freshBooking = Booking::lockForUpdate()->findOrFail($booking->id);

            if ($freshBooking->status !== 'checked_in' || $freshBooking->starts_at->gt($collectedAt)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'collection' => 'The member must check in before you confirm equipment collection.',
                ]);
            }

            $rentals = Rental::query()
                ->where('booking_id', $freshBooking->id)
                ->whereNull('return_status')
                ->whereNull('collected_at')
                ->whereNotNull('payment_id')
                ->whereHas('payment', fn ($payment) => $payment->whereIn('status', ['paid', 'partially_refunded']))
                ->lockForUpdate()
                ->get();

            if ($rentals->isEmpty()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'collection' => 'This booking has no paid equipment waiting for collection.',
                ]);
            }

            foreach ($rentals as $rental) {
                $rental->update(['collected_at' => $collectedAt]);
            }

            return $rentals->count();
        });

        return redirect()->route('facility.admin.equipment', ['view' => 'rentals', 'rental_status' => 'all'])
            ->with('status', 'Confirmed handover for BK-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT) . ' (' . $count . ' equipment line' . ($count === 1 ? '' : 's') . ').');
    }

    public function returnBooking(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.damaged_quantity' => ['required', 'integer', 'min:0'],
        ]);

        $returnRecordedAt = now();
        $result = DB::transaction(function () use ($booking, $data, $returnRecordedAt) {
            $freshBooking = Booking::with('member.user')->lockForUpdate()->findOrFail($booking->id);

            if ($freshBooking->status !== 'checked_in' || $freshBooking->starts_at->gt(now())) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'items' => 'The member must be checked in before equipment can be returned.',
                ]);
            }

            $rentals = Rental::with('equipment')
                ->holdingStock()
                ->whereNotNull('collected_at')
                ->where('booking_id', $freshBooking->id)
                ->whereHas('booking', fn ($query) => AvailabilityService::onlyTaken($query)->where('starts_at', '<=', now()))
                ->orderBy('equipment_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($rentals->isEmpty()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'items' => 'This booking has no equipment currently awaiting return.',
                ]);
            }

            $lateDeadline = $freshBooking->ends_at->copy()->addMinutes(Rental::RETURN_GRACE_MINUTES);
            $isLate = $returnRecordedAt->gt($lateDeadline);

            $lateRentalId = null;
            $returnSummary = [];
            $damagedNowPaymentIds = [];

            foreach ($rentals as $rental) {
                if (! array_key_exists($rental->id, $data['items'])) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items' => 'Refresh the page and select a return condition for every item.',
                    ]);
                }

                $damagedQuantity = (int) $data['items'][$rental->id]['damaged_quantity'];
                $returnedQuantity = $rental->quantity - $damagedQuantity;

                if ($returnedQuantity < 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items' => 'Damaged quantity cannot exceed the rented quantity for ' . $rental->equipment->name . '.',
                    ]);
                }

                $segments = array_filter([
                    $isLate ? 'late' : 'returned' => $returnedQuantity,
                    'damaged' => $damagedQuantity,
                ], fn ($quantity) => $quantity > 0);
                $useOriginal = true;

                foreach ($segments as $status => $quantity) {
                    if ($status === 'damaged') {
                        $damagedNowPaymentIds[$rental->payment_id] = true;
                        $equipment = Equipment::query()->lockForUpdate()->findOrFail($rental->equipment_id);
                        if ($equipment->stock < $quantity) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                'items' => 'There is not enough recorded stock for ' . $rental->equipment->name . '. Review the inventory count first.',
                            ]);
                        }
                        $equipment->decrement('stock', $quantity);
                    }

                    if ($useOriginal) {
                        $line = $rental;
                        $line->update(['quantity' => $quantity, 'return_status' => $status]);
                        $useOriginal = false;
                    } else {
                        $line = Rental::create([
                            'booking_id' => $rental->booking_id,
                            'equipment_id' => $rental->equipment_id,
                            'payment_id' => $rental->payment_id,
                            'quantity' => $quantity,
                            'unit_price' => $rental->unitPrice(),
                            'collected_at' => $rental->collected_at,
                            'return_status' => $status,
                        ]);
                        $line->setRelation('equipment', $rental->equipment);
                        $line->setRelation('booking', $freshBooking);
                    }

                    $returnSummary[] = $quantity . ' x ' . $rental->equipment->name . ' ' . $status;

                    if ($isLate && $lateRentalId === null) {
                        $lateRentalId = $line->id;
                    }
                }
            }

            $depositRefundRentalIds = [];
            $damagedDepositPaymentIds = [];
            $paymentIds = $rentals->pluck('payment_id')->filter()->unique();

            foreach ($paymentIds as $paymentId) {
                $payment = Payment::query()->lockForUpdate()->find($paymentId);
                $depositRental = Rental::where('payment_id', $paymentId)
                    ->where('deposit', '>', 0)
                    ->orderBy('id')
                    ->first();

                if (! $payment || ! $depositRental || ! in_array($payment->status, ['paid', 'partially_refunded'], true)) {
                    continue;
                }

                $allItemsReturned = $payment->rentalItems()->whereNull('return_status')->doesntExist();
                $hasDamage = $payment->rentalItems()->where('return_status', 'damaged')->exists();

                if ($hasDamage) {
                    if (isset($damagedNowPaymentIds[$payment->id])) {
                        $damagedDepositPaymentIds[] = [
                            'payment_id' => $payment->id,
                            'amount' => (float) $depositRental->deposit,
                        ];
                    }
                } elseif ($allItemsReturned) {
                    $depositRefundRentalIds[] = $depositRental->id;
                }
            }

            return [
                'booking' => $freshBooking,
                'late_rental_id' => $lateRentalId,
                'deposit_refund_rental_ids' => $depositRefundRentalIds,
                'damaged_deposit_payment_ids' => $damagedDepositPaymentIds,
                'summary' => $returnSummary,
            ];
        });

        if ($result['late_rental_id']) {
            PenaltyService::create(
                $result['booking']->member,
                'ban',
                'Late equipment return for BK-' . str_pad($result['booking']->id, 5, '0', STR_PAD_LEFT),
                0,
                3,
                null,
                $result['late_rental_id']
            );
        }

        $refundError = null;
        foreach ($result['deposit_refund_rental_ids'] as $rentalId) {
            $rental = Rental::findOrFail($rentalId);
            $refund = RefundServiceClient::refund(
                $rental->payment_id,
                (float) $rental->deposit,
                'Deposit returned'
            );
            if ($refund === null) {
                $refundError = RefundServiceClient::$message ?? 'Refund service unavailable';
            }
        }

        foreach ($result['damaged_deposit_payment_ids'] as $retainedDeposit) {
            $payment = Payment::with('booking.member.user')->findOrFail($retainedDeposit['payment_id']);
            $amount = (float) $retainedDeposit['amount'];
            NotificationCenter::send(
                $payment->booking->member->user,
                'account',
                'An equipment item on your rental invoice was marked damaged. The RM' . number_format($amount, 2) . ' deposit for that invoice has been retained.',
                route('payment.history'),
                [
                    'forceEmail' => true,
                    'emailSubject' => 'TAR UMT FBS: Equipment deposit retained',
                    'heading' => 'Equipment deposit retained',
                    'badge' => 'Deposit retained',
                    'badgeTone' => 'warning',
                    'details' => ['Equipment deposit' => 'RM' . number_format($amount, 2), 'Reason' => 'An item on the rental invoice was returned damaged.'],
                ]
            );
        }

        $statusMessage = 'Equipment return recorded for BK-' . str_pad($result['booking']->id, 5, '0', STR_PAD_LEFT) . ': ' . implode(', ', $result['summary']) . '.';

        if ($result['late_rental_id']) {
            $statusMessage .= ' A 3-day booking pause was applied.';
        }

        if ($result['damaged_deposit_payment_ids']) {
            $statusMessage .= ' Deposits were retained for the affected rental invoice(s).';
        }

        $response = redirect()->route('facility.admin.equipment', ['view' => 'rentals', 'rental_status' => 'all'])->with('status', $statusMessage);

        if ($refundError) {
            $response->with('warning', 'Return recorded, but M4 did not confirm the deposit refund. ' . $refundError);
        }

        return $response;
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'stock' => ['required', 'integer', 'min:0', 'max:999'],
            'rental_price' => ['required', 'numeric', 'min:0', 'max:9999.99'],
        ];
    }
}
