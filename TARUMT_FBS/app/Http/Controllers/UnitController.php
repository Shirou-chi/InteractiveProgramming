<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Unit;
use App\Services\AvailabilityService;
use App\Support\AdminFacilityAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UnitController extends Controller
{
    private const ATTRIBUTES = ['min_pax' => 'min players', 'max_pax' => 'max players'];

    public function store(Request $request, Facility $facility)
    {
        AdminFacilityAccess::authorize($facility->id);
        $data = $request->validateWithBag('unit', $this->rules($facility->id), [], self::ATTRIBUTES);
        $data['is_active'] = $request->boolean('is_active');

        $facility->units()->create($data);

        return redirect()->route('facility.admin.facilities', ['facility' => $facility->id])
            ->with('status', 'Unit ' . $data['name'] . ' added.');
    }

    public function update(Request $request, Unit $unit)
    {
        AdminFacilityAccess::authorize($unit->facility_id);
        $data = $request->validateWithBag('unit', $this->rules($unit->facility_id, $unit->id), [], self::ATTRIBUTES);
        $data['is_active'] = $request->boolean('is_active');

        $upcoming = AvailabilityService::onlyTaken($unit->bookings())
            ->where('starts_at', '>', now())
            ->withCount('bookingParticipants')
            ->get();

        $back = redirect()->route('facility.admin.facilities', ['facility' => $unit->facility_id, 'unit' => $unit->id]);

        if (! $data['is_active'] && $upcoming->isNotEmpty()) {
            return $back->with('error', $unit->name . ' has ' . $upcoming->count() . ' upcoming booking(s), so it cannot be made inactive. Move or cancel them first.');
        }

        $players = $unit->facility->booking_mode === 'shared'
            ? $upcoming->countBy(fn ($booking) => $booking->starts_at->format('Y-m-d H:i'))->max()
            : $upcoming->max(fn ($booking) => $booking->booking_participants_count + 1);

        if ($data['max_pax'] < ($players ?? 0)) {
            return $back->with('error', 'An upcoming booking on ' . $unit->name . ' has ' . $players . ' players, so max players must be at least ' . $players . '.');
        }

        $unit->update($data);

        return redirect()->route('facility.admin.facilities', ['facility' => $unit->facility_id])
            ->with('status', 'Unit ' . $unit->name . ' saved.');
    }

    public function destroy(Unit $unit)
    {
        AdminFacilityAccess::authorize($unit->facility_id);
        if ($unit->bookings()->exists() || $unit->damageReports()->exists()) {
            return redirect()->route('facility.admin.facilities', ['facility' => $unit->facility_id])
                ->with('error', $unit->name . ' has bookings or damage reports, so it cannot be deleted. Mark it inactive instead.');
        }

        $unit->closures()->delete();
        $unit->delete();

        return redirect()->route('facility.admin.facilities', ['facility' => $unit->facility_id])
            ->with('status', 'Unit ' . $unit->name . ' deleted.');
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
