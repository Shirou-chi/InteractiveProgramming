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
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(['student', 'staff', 'alumni', 'public'])],
            'status' => ['nullable', Rule::in(['active', 'suspended', 'pending-alumni', 'verified-alumni', 'rejected-alumni'])],
        ]);

        $query = User::query()->whereHas('member')->with([
            'member.studentProfile',
            'member.staffProfile',
            'member.alumniProfile',
            'member.publicProfile',
            'admin',
        ]);

        if ($search = trim($filters['q'] ?? '')) {
            $query->where(function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhereHas('member', function ($member) use ($like): void {
                        $member->where('member_no', 'like', $like)
                            ->orWhereHas('studentProfile', fn ($profile) => $profile->where('student_id', 'like', $like))
                            ->orWhereHas('staffProfile', fn ($profile) => $profile->where('staff_id', 'like', $like))
                            ->orWhereHas('alumniProfile', fn ($profile) => $profile->where('alumni_id', 'like', $like));
                    });
            });
        }

        if (isset($filters['role'])) {
            $query->whereHas('member.'.($filters['role'] === 'public' ? 'publicProfile' : $filters['role'].'Profile'));
        }

        if (($filters['status'] ?? null) === 'pending-alumni') {
            $query->whereHas('member.alumniProfile', fn ($profile) => $profile->whereNull('verified_at')->whereNull('rejected_at'));
        } elseif (($filters['status'] ?? null) === 'verified-alumni') {
            $query->whereHas('member.alumniProfile', fn ($profile) => $profile->whereNotNull('verified_at'));
        } elseif (($filters['status'] ?? null) === 'rejected-alumni') {
            $query->whereHas('member.alumniProfile', fn ($profile) => $profile->whereNotNull('rejected_at'));
        } elseif (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return view('member.admin.users', [
            'users' => $query->orderByDesc('id')->paginate(15)->withQueryString(),
            'filters' => $filters,
            'counts' => [
                'total' => User::whereHas('member')->count(),
                'pending' => AlumniProfile::whereNull('verified_at')->whereNull('rejected_at')->count(),
                'suspended' => User::whereHas('member')->where('status', 'suspended')->count(),
                'new' => User::whereHas('member')->whereHas('member', fn ($member) => $member->where('joined_at', '>=', now()->startOfMonth()))->count(),
            ],
        ]);
    }

    public function show(User $user): View
    {
        abort_unless($user->member()->exists(), 404);

        $user->load(['member.studentProfile', 'member.staffProfile', 'member.alumniProfile.verifier.user', 'member.alumniProfile.rejecter.user', 'member.publicProfile', 'admin']);
        $user->member->loadCount([
            'bookings',
            'bookings as no_shows_count' => fn ($query) => $query->where('status', 'no_show'),
        ]);

        return view('member.admin.user-detail', compact('user'));
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);

        DB::transaction(function () use ($request, $user, $data): void {
            $target = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($target->member()->exists(), 404);
            abort_if($target->id === $request->user()->id || $target->admin()->whereNull('revoked_at')->exists(), 403);
            abort_if($target->status !== 'active', 409);

            $target->update(['status' => 'suspended']);
            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'Suspended account',
                'target' => 'Member #'.$target->id.' '.Str::limit($target->name, 120),
                'reason' => $data['reason'],
            ]);
        });

        try {
            NotificationCenter::send(
                $user,
                'account',
                'Your TAR UMT FBS account has been suspended. Reason: '.trim($data['reason']),
                null,
                [
                    'forceEmail' => true,
                    'emailSubject' => 'TAR UMT FBS: Account suspended',
                    'heading' => 'Your account has been suspended',
                    'badge' => 'Suspended',
                    'badgeTone' => 'danger',
                    'details' => ['Reason' => trim($data['reason'])],
                ]
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('member.admin.user-detail', $user)->with('success', 'Account suspended.');
    }

    public function restore(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);

        DB::transaction(function () use ($request, $user, $data): void {
            $target = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($target->member()->exists(), 404);
            abort_if($target->status !== 'suspended', 409);

            $target->update(['status' => 'active']);
            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'Restored account',
                'target' => 'Member #'.$target->id.' '.Str::limit($target->name, 120),
                'reason' => $data['reason'],
            ]);
        });

        try {
            NotificationCenter::send(
                $user,
                'account',
                'Your TAR UMT FBS account has been restored. You can sign in again.',
                route('login'),
                [
                    'forceEmail' => true,
                    'emailSubject' => 'TAR UMT FBS: Account restored',
                    'heading' => 'Your account is active again',
                    'badge' => 'Restored',
                    'badgeTone' => 'success',
                    'buttonText' => 'Sign in',
                ]
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('member.admin.user-detail', $user)->with('success', 'Account restored.');
    }

    public function auditLog(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', Rule::in(['Suspended account', 'Restored account', 'Approved Alumni ID', 'Rejected Alumni ID', 'Resubmitted Alumni ID', 'Updated profile', 'Approved appeal', 'Rejected appeal', 'Sent notification', 'Changed password', 'Bootstrapped super admin', 'Created facility admin', 'Updated facility admin', 'Reset facility admin password', 'Revoked facility admin', 'Restored facility admin'])],
        ]);

        $query = AuditLog::query()->with('user');
        if ($search = trim($filters['q'] ?? '')) {
            $query->where(function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where('target', 'like', $like)
                    ->orWhere('reason', 'like', $like)
                    ->orWhere('action', 'like', $like)
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $like));
            });
        }
        if (isset($filters['action'])) {
            $query->where('action', $filters['action']);
        }

        return view('member.admin.audit-log', [
            'logs' => $query->orderByDesc('id')->paginate(20)->withQueryString(),
            'filters' => $filters,
        ]);
    }
}
