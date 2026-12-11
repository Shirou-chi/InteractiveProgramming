<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Http\Controllers;

use App\Models\AlumniProfile;
use App\Models\AuditLog;
use App\Models\EmailOtp;
use App\Support\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MemberProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user()->load([
            'member.studentProfile',
            'member.staffProfile',
            'member.alumniProfile.verifier.user',
            'member.publicProfile',
        ]);
        $member = $user->member;
        $member->loadCount(['bookings', 'penalties']);
        $upcomingBookings = $member->bookings()->where('status', 'confirmed')->where('starts_at', '>=', now());

        return view('member.profile', [
            'user' => $user,
            'member' => $member,
            'alumni' => $member->alumniProfile,
            'upcomingCount' => (clone $upcomingBookings)->count(),
            'nextBooking' => $upcomingBookings->with('unit.facility')->orderBy('starts_at')->first(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone_number' => ['nullable', 'string', 'max:20'],
        ]);

        $user = $request->user();
        $member = $user->member;
        $name = trim($data['name']);
        $phone = trim($data['phone_number'] ?? '') ?: null;

        DB::transaction(function () use ($user, $member, $name, $phone): void {
            $changes = [];
            if ($user->name !== $name) {
                $user->update(['name' => $name]);
                $changes[] = 'name';
            }
            if ($member->phone_number !== $phone) {
                $member->update(['phone_number' => $phone]);
                $changes[] = 'phone';
            }
            if ($changes !== []) {
                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'Updated profile',
                    'target' => 'Member #'.$user->id,
                    'reason' => 'Changed '.implode(' and ', $changes),
                ]);
            }
        });

        return redirect()->route('member.profile')->with('success', 'Profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'different:current_password', ...PasswordPolicy::rules()],
            'password_confirmation' => ['required', 'same:password'],
        ], PasswordPolicy::messages());

        $user = $request->user();

        DB::transaction(function () use ($user, $data): void {
            $user->password = $data['password'];
            $user->setRememberToken(Str::random(60));
            $user->save();

            EmailOtp::where('email', $user->email)->delete();

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'Changed password',
                'target' => 'Member #'.$user->id,
            ]);
        });

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Password changed. Sign in with your new password.');
    }

    public function resubmitAlumni(Request $request): RedirectResponse
    {
        $user = $request->user();
        $profile = AlumniProfile::query()->whereKey($user->id)->first();
        abort_unless($profile, 403);
        abort_if($profile->reviewStatus() !== 'rejected', 409, 'Only rejected Alumni IDs can be resubmitted.');

        $data = $request->validate([
            'alumni_id' => ['required', 'string', 'regex:/^A\d{2}-\d{5}$/', Rule::unique('alumni_profiles', 'alumni_id')->ignore($profile->member_id, 'member_id')],
            'graduation_year' => ['required', 'integer', 'between:1950,'.now()->year],
            'former_programme' => ['required', 'string', 'max:150'],
        ]);

        DB::transaction(function () use ($user, $data): void {
            $profile = AlumniProfile::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_if($profile->reviewStatus() !== 'rejected', 409, 'Only rejected Alumni IDs can be resubmitted.');
            $previousId = $profile->alumni_id;

            $profile->update([
                'alumni_id' => $data['alumni_id'],
                'graduation_year' => $data['graduation_year'],
                'former_programme' => trim($data['former_programme']),
                'verified_at' => null,
                'verified_by' => null,
                'rejected_at' => null,
                'rejected_by' => null,
                'review_reason' => null,
            ]);

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'Resubmitted Alumni ID',
                'target' => 'Alumni ID '.$profile->alumni_id.' (member #'.$user->id.')',
                'reason' => 'Previous Alumni ID: '.$previousId,
            ]);
        });

        return redirect()->route('member.profile')->with('success', 'Alumni ID resubmitted for review.');
    }
}
