<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Unit;
use App\Services\AvailabilityService;
use App\Services\BookingRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UnitController extends Controller
{
    private const ATTRIBUTES = ['min_pax' => 'minimum people', 'max_pax' => 'maximum people'];

    public function store(Request $request, Facility $facility)
    {
        $data = $request->validateWithBag('unit', $this->rules($facility->id), [], self::ATTRIBUTES);
        $data['is_active'] = $request->boolean('is_active');

        $unit = $facility->units()->create($data);

        $sortParams = $this->sortParams($request);
        $position = $sortParams
            ? (int) $facility->unitsInNameOrder()->search(fn ($candidate) => $candidate->is($unit)) + 1
            : $facility->units()->count();
        $page = (int) ceil($position / FacilityAdminController::UNITS_PER_PAGE);

        return redirect()->route('facility.admin.facilities', ['facility' => $facility->id, 'page' => $page] + $sortParams)
            ->with('status', 'Unit ' . $data['name'] . ' added.');
    }

    public function update(Request $request, Unit $unit)
    {
        $data = $request->validateWithBag('unit', $this->rules($unit->facility_id, $unit->id), [], self::ATTRIBUTES);
        $data['is_active'] = $request->boolean('is_active');
        $list = ['facility' => $unit->facility_id, 'page' => max(1, $request->integer('page', 1))] + $this->sortParams($request);

        if ($error = $this->saveUnit($unit, $data)) {
            return redirect()->route('facility.admin.facilities', $list + ['unit' => $unit->id])
                ->with('error', $error);
        }

        return redirect()->route('facility.admin.facilities', $list)
            ->with('status', 'Unit ' . $unit->name . ' saved.');
    }

    public function updateStatus(Request $request, Unit $unit)
    {
        $request->validate(['is_active' => ['required', 'boolean']]);
        $active = $request->boolean('is_active');

        $redirect = redirect()->route('facility.admin.facilities', [
            'facility' => $unit->facility_id,
            'page' => max(1, $request->integer('page', 1)),
        ] + $this->sortParams($request));
        if ($error = $this->saveUnit($unit, ['is_active' => $active])) {
            return $redirect->with('error', $error);
        }

        return $redirect->with('status', $unit->name . ($active ? ' is now active.' : ' is now inactive.'));
    }

    private function sortParams(Request $request): array
    {
        return $request->query('sort') === 'name' ? ['sort' => 'name'] : [];
    }

    private function saveUnit(Unit $unit, array $data): ?string
    {
        return DB::transaction(function () use ($unit, $data) {
            $facility = Facility::sharedLock()->findOrFail($unit->facility_id);
            $current = Unit::lockForUpdate()->findOrFail($unit->id);

            if ($current->is_active && ! $data['is_active'] && BookingRules::bookingsBlockingDeactivation()
                ->where('unit_id', $current->id)->exists()) {
                return 'Resolve current or upcoming bookings before deactivating ' . $current->name . '.';
            }

            if (isset($data['max_pax'])) {
                $upcoming = AvailabilityService::onlyTaken($current->bookings())
                    ->where('starts_at', '>', now())
                    ->withCount('bookingParticipants')
                    ->get();
                $attendeeCount = $facility->booking_mode === 'shared'
                    ? $upcoming->countBy(fn ($booking) => $booking->starts_at->format('Y-m-d H:i'))->max()
                    : $upcoming->max(fn ($booking) => $booking->booking_participants_count + 1);

                if ($data['max_pax'] < ($attendeeCount ?? 0)) {
                    return 'An upcoming booking on ' . $current->name . ' has ' . $attendeeCount . ' people, so the capacity must be at least ' . $attendeeCount . '.';
                }
            }

            $current->update($data);

            return null;
        });
    }

    private function rules($facilityId, $unitId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:150', Rule::unique('units', 'name')->where('facility_id', $facilityId)->ignore($unitId)],
            'floor' => ['required', 'string', 'max:20'],
            'min_pax' => ['required', 'integer', 'min:1'],
            'max_pax' => ['required', 'integer', 'gte:min_pax'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
