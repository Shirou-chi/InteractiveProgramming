<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Http\Controllers;

use App\Models\AlumniProfile;
use App\Models\AuditLog;
use App\Models\User;
use App\Observers\NotificationCenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminAlumniReviewController extends Controller
{
    public function approve(Request $request, User $user): RedirectResponse
    {
        return $this->review($request, $user, true);
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        return $this->review($request, $user, false);
    }

    private function review(Request $request, User $user, bool $approve): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);

        DB::transaction(function () use ($request, $user, $approve, $data): void {
            $profile = AlumniProfile::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_if($user->id === $request->user()->id, 403);
            abort_if($profile->reviewStatus() !== 'pending', 409, 'This Alumni ID has already been reviewed.');

            $profile->update($approve ? [
                'verified_at' => now(),
                'verified_by' => $request->user()->id,
                'review_reason' => trim($data['reason']),
            ] : [
                'rejected_at' => now(),
                'rejected_by' => $request->user()->id,
                'review_reason' => trim($data['reason']),
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => $approve ? 'Approved Alumni ID' : 'Rejected Alumni ID',
                'target' => 'Alumni ID '.$profile->alumni_id.' (member #'.$user->id.')',
                'reason' => trim($data['reason']),
            ]);
        });

        $message = $approve
            ? 'Your Alumni ID has been approved. You can now use Alumni booking privileges.'
            : 'Your Alumni ID was rejected. Reason: '.trim($data['reason']).' You can submit it again from your profile.';

        try {
            NotificationCenter::send(
                $user,
                'account',
                $message,
                route('member.profile'),
                [
                    'forceEmail' => true,
                    'emailSubject' => $approve ? 'TAR UMT FBS: Alumni ID approved' : 'TAR UMT FBS: Alumni ID rejected',
                    'heading' => $approve ? 'Alumni ID approved' : 'Alumni ID rejected',
                    'badge' => $approve ? 'Approved' : 'Action needed',
                    'badgeTone' => $approve ? 'success' : 'warning',
                    'buttonText' => 'View your profile',
                    'details' => ['Alumni ID' => $user->member->alumniProfile->alumni_id]
                        + ($approve ? [] : ['Reason' => trim($data['reason'])]),
                ],
                recordNotificationAudit: false
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('member.admin.user-detail', $user)
            ->with('success', $approve ? 'Alumni ID approved.' : 'Alumni ID rejected.');
    }
}
