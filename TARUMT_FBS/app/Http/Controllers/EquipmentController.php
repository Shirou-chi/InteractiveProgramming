<?php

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
        $tab = match ($request->query('view')) {
            'current' => 'current',
            'history' => 'history',
            default => 'stock',
        };
        $equipment = Equipment::with('facility')
            ->withSum(['rentals as out_now' => function ($query) {
                $query->whereNull('return_status')->whereHas('booking', function ($query) {
                    AvailabilityService::onlyTaken($query)->where('starts_at', '<=', now());
                });
            }], 'quantity')
            ->orderBy('facility_id')
            ->orderBy('name')
            ->get();
        $freeNow = $equipment->mapWithKeys(fn ($item) => [$item->id => max(0, $item->stock - (int) $item->out_now)]);

        $rentals = match ($tab) {
            'current' => Rental::with('booking.member.user', 'booking.unit', 'equipment.facility')
                ->whereNull('return_status')
                ->whereHas('booking', fn ($query) => AvailabilityService::onlyTaken($query)->where('starts_at', '<=', now()))
                ->get()->sortBy(fn (Rental $rental) => $rental->dueAt()),
            'history' => Rental::with('booking.member.user', 'booking.unit', 'equipment.facility')
                ->whereNotNull('return_status')->latest('updated_at')->latest('id')->get(),
            default => collect(),
        };

        $facilities = Facility::orderBy('building')->orderBy('id')->get();

        return view('facility.admin.equipment', [
            'equipment' => $equipment,
            'editing' => $equipment->firstWhere('id', $request->integer('equipment')),
            'rentals' => $rentals,
            'tab' => $tab,
            'facilities' => $facilities,
            'venueOptions' => $facilities->pluck('building')->merge(Facility::VENUES)->filter()->unique()
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)->mapWithKeys(fn ($venue) => [$venue => $venue])->all(),
            'freeNow' => $freeNow,
            'outNow' => $equipment->sum(fn ($item) => $item->stock - $freeNow[$item->id]),
            'lateToday' => Rental::where('return_status', 'late')->where('updated_at', '>=', today())->count(),
            'damagedThisMonth' => Rental::where('return_status', 'damaged')->where('updated_at', '>=', now()->startOfMonth())->count(),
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
        $view = $request->query('view') === 'history' ? 'history' : 'current';
        $data = $request->validate([
            'return_status' => ['required', Rule::in(Rental::RETURN_STATUSES)],
        ]);

        if ($rental->booking->starts_at->gt(now())) {
            return redirect()->route('facility.admin.equipment', ['view' => $view])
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
        $redirect = redirect()->route('facility.admin.equipment', ['view' => $view])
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
