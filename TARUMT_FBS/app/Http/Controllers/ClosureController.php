<?php

namespace App\Http\Controllers;

use App\Models\Closure;
use App\Models\Facility;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClosureController extends Controller
{
    public function index()
    {
        $closures = Closure::with('facility', 'unit')
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->get();

        $facilities = Facility::with('units')->orderBy('building')->orderBy('id')->get();

        return view('facility.admin.closures', compact('closures', 'facilities'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'facility_id' => ['required', 'integer', 'exists:facilities,id'],
            'unit_id' => ['nullable', 'integer', Rule::exists('units', 'id')->where('facility_id', $request->integer('facility_id'))],
            'reason' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ], [
            'unit_id.exists' => 'Pick a unit that belongs to the chosen facility.',
        ]);

        Closure::create($data);

        return redirect()->route('facility.admin.closures')->with('status', 'Closure added.');
    }

    public function destroy(Closure $closure)
    {
        $closure->delete();

        return redirect()->route('facility.admin.closures')->with('status', 'Closure removed.');
    }
}
