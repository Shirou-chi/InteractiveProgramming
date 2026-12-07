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
    public function create()
    {
        $member = $this->member();

        return view('facility.report-damage', [
            'facilities' => Facility::with('units')->orderBy('building')->orderBy('id')->get(),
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
            'unit_id.exists' => 'Pick a unit that belongs to the chosen facility.',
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

        return redirect()->route('facility.report-damage')->with('status', 'Report sent. The unit is blocked until the Sports Office marks it fixed.');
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
