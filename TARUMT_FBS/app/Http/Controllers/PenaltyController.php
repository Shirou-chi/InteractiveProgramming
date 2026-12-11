<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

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
        $allPenalties = $member->penalties()->withExists('appeals')->latest()->latest('id')->get();
        $penalties = $member->penalties()->with('booking.unit.facility')->latest()->latest('id')->paginate(10)->withQueryString();
        $appealable = $allPenalties->filter(fn ($penalty) => PenaltyService::canAppeal($penalty));
        $ban = PenaltyService::activeBan($member);
        $selected = $appealable->firstWhere('id', $request->integer('appeal'))
            ?? $appealable->firstWhere('id', $ban?->id)
            ?? $appealable->first();

        return view('member.penalty', [
            'ban' => $ban,
            'penalties' => $penalties,
            'appealable' => $appealable,
            'selected' => $selected,
            'waitingAppeal' => $allPenalties->contains(fn ($penalty) => $penalty->status === 'appealed' && ! $penalty->isOver()),
        ]);
    }

    public function appeal(Request $request, $id)
    {
        $penalty = Penalty::where('member_id', $request->user()->id)->findOrFail($id);

        $data = $request->validate([
            'reason' => ['required', Rule::in(PenaltyService::APPEAL_REASONS[$penalty->type] ?? [])],
            'explanation' => ['required', 'string', 'min:20', 'max:1000'],
        ], [
            'reason.in' => 'Pick a reason from the list.',
            'explanation.required' => 'Tell us what happened in at least 20 characters.',
            'explanation.min' => 'Tell us what happened in at least 20 characters.',
        ], [
            'explanation' => 'what happened',
        ]);

        if (! PenaltyService::appeal($penalty, $data['reason'] . "\n" . $data['explanation'])) {
            return back()->withInput()->withErrors(['appeal' => 'This penalty can no longer be appealed. Each penalty gets one appeal.']);
        }

        return redirect()->route('member.penalty')->with('status', 'Appeal sent. An admin will review it.');
    }
}
