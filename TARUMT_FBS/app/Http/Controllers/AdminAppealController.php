<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Penalty;
use App\Models\PenaltyAppeal;
use App\Services\NoShowClient;
use App\Services\PenaltyService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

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

    public function importNoShows()
    {
        $records = NoShowClient::fetch();

        if ($records === null) {
            return back()->withErrors(['import' => 'Booking service unavailable. Try again later.']);
        }

        $imported = 0;
        $skipped = 0;

        foreach ($records as $record) {
            $check = Validator::make(is_array($record) ? $record : [], [
                'bookingID' => ['required', 'integer'],
                'memberID' => ['required', 'integer'],
                'facility' => ['required', 'string'],
                'unit' => ['required', 'string'],
                'startsAt' => ['required', 'date'],
            ]);

            if ($check->fails() || Penalty::where('booking_id', $record['bookingID'])->exists()) {
                $skipped++;
                continue;
            }

            $booking = Booking::with('member.user')->where('id', $record['bookingID'])->where('member_id', $record['memberID'])->where('status', 'no_show')->first();

            if (! $booking) {
                $skipped++;
                continue;
            }

            $reason = 'No-show: ' . $record['facility'] . ' ' . $record['unit'] . ' on ' . Carbon::parse($record['startsAt'])->format('d M Y');

            try {
                PenaltyService::create($booking->member, 'ban', Str::limit($reason, 250), 0, 3, $booking->id);
                $imported++;
            } catch (UniqueConstraintViolationException $e) {
                $skipped++;
            }
        }

        return redirect()->route('member.admin.appeals')->with('status', 'Imported ' . $imported . ', skipped ' . $skipped . '.');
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
