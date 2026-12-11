<?php

/** Author: TAR UMT FBS team (M1-M4) */

namespace App\Http\Controllers;

use App\Models\Facility;

class LandingController extends Controller
{
    public function index()
    {
        $facilities = Facility::with('units')->orderBy('id')->get();

        return view('shared.landing', [
            'venues' => $facilities->groupBy('building'),
            'total' => $facilities->count(),
            'preview' => $facilities->first(fn ($facility) => $facility->booking_mode === 'unit' && $facility->units->isNotEmpty()),
        ]);
    }
}
