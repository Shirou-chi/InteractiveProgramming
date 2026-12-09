<?php

namespace App\Http\Controllers;

use App\Models\DamageReport;
use App\Models\Facility;
use App\Models\Member;
use App\Services\PhotoUpload;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DamageReportController extends Controller
{
    public function create(Request $request)
    {
        $member = $this->member();
        $facilities = Facility::with('units')->orderBy('building')->orderBy('id')->get();

        return view('facility.report-damage', [
            'facilities' => $facilities,
            'facilityId' => $facilities->firstWhere('id', $request->integer('facility'))?->id,
            'reports' => $member->damageReports()->with('unit.facility')->latest()->take(5)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $member = $this->member();

        $data = $request->validate([
            'facility_id' => ['required', 'integer', 'exists:facilities,id'],
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->where('facility_id', $request->integer('facility_id'))],
            'description' => ['required', 'string', 'max:255'],
            'photo' => PhotoUpload::rules(),
        ], [
            'facility_id.required' => 'Pick a facility.',
            'unit_id.required' => 'Pick a unit.',
            'unit_id.exists' => 'Pick a unit that belongs to the chosen facility.',
            'description.required' => 'Describe the damage.',
        ], [
            'facility_id' => 'facility',
            'unit_id' => 'unit',
            'description' => 'description of the damage',
        ]);

        $photo = null;

        if ($request->hasFile('photo')) {
            $photo = PhotoUpload::store($request->file('photo'), 'damage-photos');
        }

        DamageReport::create([
            'unit_id' => $data['unit_id'],
            'reported_by' => $member->user_id,
            'description' => $data['description'],
            'status' => DamageReport::OPEN,
            'photo' => $photo,
        ]);

        return redirect()->route('facility.report-damage')->with('status', 'Report sent for admin review. The unit remains bookable until damage is confirmed.');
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
