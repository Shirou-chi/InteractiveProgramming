<?php

namespace App\Http\Controllers;

use App\Models\Penalty;
use App\Services\PenaltyService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PenaltyController extends Controller
{
    public function index(Request $request)
    {
        $member = $request->user()->member;
        $penalties = $member->penalties()->with('booking.unit.facility')->latest()->latest('id')->get();
        $appealable = $penalties->filter(fn ($penalty) => PenaltyService::canAppeal($penalty));
        $selected = $appealable->firstWhere('id', $request->integer('appeal')) ?? $appealable->first();

        return view('member.penalty', [
            'ban' => PenaltyService::activeBan($member),
            'penalties' => $penalties,
            'appealable' => $appealable,
            'selected' => $selected,
        ]);
    }

    public function appeal(Request $request, $id)
    {
        $penalty = Penalty::where('member_id', $request->user()->id)->findOrFail($id);

        $data = $request->validate([
            'reason' => ['required', Rule::in(PenaltyService::APPEAL_REASONS)],
            'explanation' => ['required', 'string', 'min:20', 'max:1000'],
        ]);

        if (! PenaltyService::appeal($penalty, $data['reason'] . "\n" . $data['explanation'])) {
            return back()->withErrors(['explanation' => 'This penalty can no longer be appealed. Each penalty gets one appeal.']);
        }

        return redirect()->route('member.penalty')->with('status', 'Appeal sent. An admin will review it.');
    }
}
