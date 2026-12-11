<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Facility;
use App\Models\Penalty;
use App\Models\Rental;
use App\Observers\NotificationCenter;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EquipmentController extends Controller
{
    public function index(Request $request)
    {
        $view = in_array($request->query('view'), ['inventory', 'current', 'past'], true)
            ? $request->query('view')
            : 'inventory';
        $search = trim((string) $request->query('search', ''));
        $buildingOptions = Facility::whereNotNull('building')->distinct()->orderBy('building')->pluck('building', 'building')->all();
        $requestedBuilding = (string) $request->query('building', '');
        $selectedBuilding = array_key_exists($requestedBuilding, $buildingOptions) ? $requestedBuilding : null;

        $query = Equipment::with('facility')
            ->withSum(['rentals as out_now' => function ($query) {
                $query->holdingStock()->whereHas('booking', function ($query) {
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
        $freeNow = $allEquipment->mapWithKeys(fn ($item) => [$item->id => max(0, $item->stock - (int) $item->out_now)]);

        $rentalsQuery = Rental::with('booking.member.user', 'booking.unit.facility', 'equipment', 'penalty')
            ->whereHas('booking', fn ($query) => $query->whereNotIn('status', AvailabilityService::NOT_TAKEN_STATUSES));
        if ($view === 'current') {
            $rentalsQuery->holdingStock()->whereHas('booking', fn ($booking) => $booking->where('starts_at', '<=', now()));
        } elseif ($view === 'past') {
            $rentalsQuery->whereIn('return_status', Rental::RETURN_STATUSES);
        }
        if ($selectedBuilding) {
            $rentalsQuery->whereHas('booking.unit.facility', fn ($facility) => $facility->where('building', $selectedBuilding));
        }
        if ($search !== '') {
            $rentalsQuery->where(function ($query) use ($search) {
                $query->whereHas('equipment', fn ($equipment) => $equipment->where('name', 'like', '%' . $search . '%'))
                    ->orWhereHas('booking.member.user', fn ($user) => $user->where('name', 'like', '%' . $search . '%'))
                    ->orWhereHas('booking.unit', fn ($unit) => $unit->where('name', 'like', '%' . $search . '%'))
                    ->orWhereHas('booking.unit.facility', fn ($facility) => $facility->where('name', 'like', '%' . $search . '%')->orWhere('building', 'like', '%' . $search . '%'));
            });
        }
        $rentals = $rentalsQuery->latest('updated_at')->paginate(10)->withQueryString();

        return view('facility.admin.equipment', [
            'equipment' => $equipment,
            'editing' => $allEquipment->firstWhere('id', $request->integer('equipment')),
            'rentals' => $rentals,
            'view' => $view,
            'search' => $search,
            'selectedBuilding' => $selectedBuilding,
            'venueOptions' => ['' => 'All venues'] + $buildingOptions,
            'facilityOptions' => Facility::orderBy('building')->orderBy('id')->get()
                ->mapWithKeys(fn ($facility) => [$facility->id => $facility->name . ' · ' . $facility->building])
                ->all(),
            'freeNow' => $freeNow,
            'outNow' => $allEquipment->sum(fn ($item) => $item->stock - $freeNow[$item->id]),
            'lateToday' => Rental::where('return_status', 'late')->where('updated_at', '>=', today())->count(),
            'damagedThisMonth' => Rental::where('return_status', 'damaged')->where('updated_at', '>=', now()->startOfMonth())->count(),
            'currentRentalCount' => Rental::holdingStock()->whereHas('booking', fn ($booking) => $booking->whereNotIn('status', AvailabilityService::NOT_TAKEN_STATUSES)->where('starts_at', '<=', now()))->count(),
            'pastRentalCount' => Rental::whereIn('return_status', Rental::RETURN_STATUSES)->whereHas('booking', fn ($booking) => $booking->whereNotIn('status', AvailabilityService::NOT_TAKEN_STATUSES))->count(),
        ]);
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

        if ($rental->booking->starts_at->gt(now())) {
            return redirect()->route('facility.admin.equipment')
                ->withErrors(['return_status' => 'This booking has not started yet, so nothing can be returned.']);
        }

        [$penalty, $notice] = DB::transaction(function () use ($rental, $data) {
            $changed = Rental::whereKey($rental->id)->lockForUpdate()->value('return_status') !== $data['return_status'];
            $rental->update(['return_status' => $data['return_status']]);
            $item = $rental->quantity . ' x ' . $rental->equipment->name;

            if ($rental->return_status === 'returned') {
                $old = Penalty::where('rental_id', $rental->id)->lockForUpdate()->first();
                $cancelled = $old && $old->status === 'active';

                if ($cancelled) {
                    $old->update(['status' => 'cancelled']);
                }

                return [null, $changed && $cancelled ? 'Your RM' . number_format($old->amount, 2) . ' fine for ' . $item . ' is cancelled. It was marked returned.' : null];
            }

            $penalty = $changed ? $rental->savePenalty() : null;

            return [$penalty, $penalty ? 'You have a RM' . number_format($penalty->amount, 2) . ' fine for returning ' . $item . ' ' . $rental->return_status . '.' : null];
        });

        if ($notice) {
            NotificationCenter::send($rental->booking->member->user, 'ban', $notice, route('member.penalty'));
        }

        $name = $rental->booking->member->user->name;
        $redirect = redirect()->route('facility.admin.equipment', ['view' => 'current'])
            ->with('status', $name . ': ' . $rental->equipment->name . ' marked ' . $rental->return_status . '.');

        if ($penalty) {
            $redirect->with('penalty', [
                'title' => $name . ' · ' . $rental->equipment->name . ' ' . $rental->return_status,
                'text' => 'RM' . number_format($penalty->amount, 2) . ' penalty on their profile. They can appeal.',
            ]);
        }

        return $redirect;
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
