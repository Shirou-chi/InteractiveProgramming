<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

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
        PenaltyService::expireBans();

        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $search = trim($filters['q'] ?? '');

        $pendingQuery = PenaltyAppeal::with('penalty.member.user')->waiting();
        $decidedQuery = PenaltyAppeal::with('penalty.member.user')->where('status', '!=', 'pending');

        if ($search !== '') {
            foreach ([$pendingQuery, $decidedQuery] as $query) {
                $query->where(function ($query) use ($search): void {
                    $like = '%'.$search.'%';
                    $query->where('explanation', 'like', $like)
                        ->orWhereHas('penalty', fn ($penalty) => $penalty->where('reason', 'like', $like))
                        ->orWhereHas('penalty.member.user', fn ($user) => $user->where('name', 'like', $like)->orWhere('email', 'like', $like));
                });
            }
        }

        $pending = $pendingQuery->latest()->latest('id')->paginate(20)->withQueryString();
        $decided = $decidedQuery->latest('updated_at')->latest('id')->paginate(10, ['*'], 'decided_page')->withQueryString();
        $selected = $pending->first() ?? $decided->first();

        if ($request->filled('appeal')) {
            $selected = PenaltyAppeal::with('penalty.member.user', 'reviewer.user')->findOrFail($request->integer('appeal'));
        }

        return view('member.admin.appeals', [
            'pending' => $pending,
            'decided' => $decided,
            'selected' => $selected,
            'filters' => $filters,
            'waitingTotal' => PenaltyAppeal::waiting()->count(),
            'closedTotal' => PenaltyAppeal::where('status', '!=', 'pending')->count(),
        ]);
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
        $already = 0;
        $skipped = 0;

        foreach ($records as $record) {
            $check = Validator::make(is_array($record) ? $record : [], [
                'bookingID' => ['required', 'integer'],
                'memberID' => ['required', 'integer'],
                'facility' => ['required', 'string'],
                'unit' => ['required', 'string'],
                'startsAt' => ['required', 'date'],
            ]);

            if ($check->fails()) {
                $skipped++;
                continue;
            }

            if (Penalty::where('booking_id', $record['bookingID'])->exists()) {
                $already++;
                continue;
            }

            $booking = Booking::with('member.user')->where('id', $record['bookingID'])->where('member_id', $record['memberID'])->where('status', 'no_show')->first();

            if (! $booking) {
                $skipped++;
                continue;
            }

            $reason = 'No-show: ' . $record['facility'] . ' ' . $record['unit'] . ' on ' . Carbon::parse($record['startsAt'])->format('d M Y');

            try {
                PenaltyService::create($booking->member, 'ban', Str::limit($reason, 250), 0, null, $booking->id);
                $imported++;
            } catch (UniqueConstraintViolationException $e) {
                $already++;
            }
        }

        $message = $imported > 0 ? 'Created ' . $imported . ' ' . Str::plural('booking ban', $imported) . '.' : 'No new no-shows.';

        if ($already > 0) {
            $message .= ' ' . $already . ' ' . ($already === 1 ? 'was' : 'were') . ' already imported.';
        }

        if ($skipped > 0) {
            $message .= ' ' . $skipped . " didn't match a no-show booking here, so " . ($skipped === 1 ? 'it was' : 'they were') . ' skipped.';
        }

        return redirect()->route('member.admin.appeals')->with('status', $message);
    }

    private function decide(Request $request, PenaltyAppeal $appeal, $approve)
    {
        $data = $request->validate(['reply' => ['nullable', 'string', 'max:255']]);

        abort_if($appeal->penalty->member_id == $request->user()->id, 403);

        $reply = trim($data['reply'] ?? '') ?: null;

        $result = PenaltyService::decideAppeal($appeal, $approve, $request->user()->id, $reply);

        if (! $result) {
            return back()->withErrors(['reply' => 'This appeal was already closed or decided.']);
        }

        if ($result === 'expired') {
            return redirect()->route('member.admin.appeals')->with('status', 'The booking ban has ended, so the appeal was closed automatically.');
        }

        if ($result === 'closed') {
            return redirect()->route('member.admin.appeals')->with('status', 'Appeal closed. The penalty was already ' . $appeal->penalty()->value('status') . ', so it was left as it is.');
        }

        return redirect()->route('member.admin.appeals')->with('status', $approve ? 'Appeal approved. The penalty is lifted.' : 'Appeal rejected.');
    }
}
