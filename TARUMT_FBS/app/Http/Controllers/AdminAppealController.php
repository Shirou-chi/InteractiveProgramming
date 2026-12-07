<?php

namespace App\Http\Controllers;

use App\Models\PenaltyAppeal;
use App\Services\PenaltyService;
use Illuminate\Http\Request;

class AdminAppealController extends Controller
{
    public function index(Request $request)
    {
        $pending = PenaltyAppeal::with('penalty.member.user')->where('status', 'pending')->latest()->latest('id')->get();
        $decided = PenaltyAppeal::with('penalty.member.user')->where('status', '!=', 'pending')->latest('updated_at')->limit(10)->get();
        $selected = $pending->first();

        if ($request->filled('appeal')) {
            $selected = PenaltyAppeal::with('penalty.member.user', 'reviewer.user')->findOrFail($request->integer('appeal'));
        }

        return view('member.admin.appeals', compact('pending', 'decided', 'selected'));
    }

    public function approve(Request $request, PenaltyAppeal $appeal)
    {
        return $this->decide($request, $appeal, true);
    }

    public function reject(Request $request, PenaltyAppeal $appeal)
    {
        return $this->decide($request, $appeal, false);
    }

    private function decide(Request $request, PenaltyAppeal $appeal, $approve)
    {
        $data = $request->validate(['reply' => ['nullable', 'string', 'max:255']]);

        abort_if($appeal->penalty->member_id == $request->user()->id, 403);

        $reply = trim($data['reply'] ?? '') ?: null;

        if (! PenaltyService::decideAppeal($appeal, $approve, $request->user()->id, $reply)) {
            return back()->withErrors(['reply' => 'This appeal was already decided.']);
        }

        return redirect()->route('member.admin.appeals')->with('status', $approve ? 'Appeal approved. The penalty is lifted.' : 'Appeal rejected.');
    }
}
