<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UnitController extends Controller
{
    public function store(Request $request, Facility $facility)
    {
        $data = $request->validateWithBag('unit', $this->rules($facility->id));
        $data['is_active'] = $request->boolean('is_active');

        $facility->units()->create($data);

        return redirect()->route('facility.admin.facilities', ['facility' => $facility->id])
            ->with('status', 'Unit ' . $data['name'] . ' added.');
    }

    public function update(Request $request, Unit $unit)
    {
        $data = $request->validateWithBag('unit', $this->rules($unit->facility_id, $unit->id));
        $data['is_active'] = $request->boolean('is_active');

        $unit->update($data);

        return redirect()->route('facility.admin.facilities', ['facility' => $unit->facility_id])
            ->with('status', 'Unit ' . $unit->name . ' saved.');
    }

    public function destroy(Unit $unit)
    {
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
