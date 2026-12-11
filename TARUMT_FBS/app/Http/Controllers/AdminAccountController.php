<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\EmailOtp;
use App\Models\User;
use App\Services\EmailService;
use App\Support\PasswordPolicy;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminAccountController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'revoked'])],
        ]);
        $filters['q'] = trim($filters['q'] ?? '');
        $filters['status'] = $filters['status'] ?? '';

        $baseQuery = Admin::query()->where('role', Admin::ROLE_FACILITY_ADMIN);
        $adminsQuery = (clone $baseQuery)->with('user');

        if ($filters['q'] !== '') {
            $adminsQuery->whereHas('user', function ($query) use ($filters): void {
                $query->where(function ($query) use ($filters): void {
                    $query->where('name', 'like', '%'.$filters['q'].'%')
                        ->orWhere('email', 'like', '%'.$filters['q'].'%');
                });
            });
        }

        if ($filters['status'] === 'active') {
            $adminsQuery->whereNull('revoked_at');
        } elseif ($filters['status'] === 'revoked') {
            $adminsQuery->whereNotNull('revoked_at');
        }

        return view('member.admin.admins', [
            'admins' => $adminsQuery->orderByDesc('granted_at')->paginate(10)->withQueryString(),
            'filters' => $filters,
            'counts' => [
                'total' => (clone $baseQuery)->count(),
                'active' => (clone $baseQuery)->whereNull('revoked_at')->count(),
                'revoked' => (clone $baseQuery)->whereNotNull('revoked_at')->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validateWithBag('createAdmin', [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:254', Rule::unique('users', 'email')],
            'password' => ['required', ...PasswordPolicy::rules()],
            'password_confirmation' => ['required', 'same:password'],
        ], PasswordPolicy::messages());

        try {
            DB::transaction(function () use ($request, $data): void {
                $user = User::query()->create([
                    'name' => trim($data['name']),
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]);

                $admin = Admin::query()->create([
                    'user_id' => $user->id,
                    'role' => Admin::ROLE_FACILITY_ADMIN,
                    'granted_at' => now(),
                    'must_change_password' => true,
                ]);
                $this->audit($request, 'Created facility admin', $admin);
            });
        } catch (UniqueConstraintViolationException) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'This email already has an account.'], 'createAdmin');
        }

        $sent = EmailService::send(
            $data['email'],
            'Your TAR UMT Facility Admin account is ready',
            "Hello {$data['name']},\n\nYour Facility Admin account has been created.\n\nSign-in email: {$data['email']}\nTemporary password: {$data['password']}\n\nSign in and change this password before using the admin dashboard.",
            'Sign in as admin',
            route('admin-login'),
            ['preheader' => 'Your Facility Admin account is ready. Sign in and change your temporary password.'],
        );

        $status = 'Created facility admin '.trim($data['name']).'. ';

        if (! $sent) {
            $status .= 'The temporary password email could not be sent. Share the password securely or reset it after mail is fixed.';
        } elseif (in_array(config('mail.default'), ['log', 'array'], true)) {
            $status .= 'The temporary password email was recorded locally, not delivered to an inbox.';
        } else {
            $status .= 'The temporary password was emailed to '.$data['email'].'.';
        }

        return redirect()->route('member.admin.admins')->with('status', $status.' They must change it after signing in.');
    }

    public function update(Request $request, Admin $admin): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => Str::lower(trim((string) $request->input('email'))),
            'email_confirmation' => Str::lower(trim((string) $request->input('email_confirmation'))),
        ]);
        $emailChanged = $request->input('email') !== $admin->user->email;

        $data = $request->validateWithBag('editAdmin', [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:254', Rule::unique('users', 'email')->ignore($admin->user_id), ...($emailChanged ? ['confirmed'] : [])],
        ], [
            'email.confirmed' => "Emails don't match. Type the new email again to confirm it.",
        ]);

        $oldEmail = null;

        try {
            $changed = DB::transaction(function () use ($request, $admin, $data, &$oldEmail): bool {
                $target = $this->facilityAdminForUpdate($admin);
                $user = $target->user()->lockForUpdate()->firstOrFail();
                $fields = [];

                if ($user->name !== $data['name']) {
                    $user->name = $data['name'];
                    $fields[] = 'name';
                }

                if ($user->email !== $data['email']) {
                    $oldEmail = $user->email;
                    $user->email = $data['email'];
                    $user->email_verified_at = now();
                    $fields[] = 'email from '.$oldEmail.' to '.$data['email'];
                }

                if ($fields === []) {
                    return false;
                }

                $user->save();
                $this->audit($request, 'Updated facility admin', $target, 'Changed '.implode(' and ', $fields));

                return true;
            });
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->withErrors(['email' => 'This email already has an account.'], 'editAdmin');
        }

        if ($oldEmail !== null) {
            EmailService::send(
                $oldEmail,
                'Your admin sign-in email was changed',
                "Your admin sign-in email was changed to {$data['email']}. If this wasn't expected, contact a super admin.",
            );
        }

        return back()->with('status', $changed ? 'Updated details for '.$data['name'].'.' : 'No changes to save.');
    }

    public function revoke(Request $request, Admin $admin): RedirectResponse
    {
        DB::transaction(function () use ($request, $admin): void {
            $target = $this->facilityAdminForUpdate($admin);
            abort_if($target->revoked_at !== null, 409, 'This admin is already revoked.');

            $target->update(['revoked_at' => now()]);
            $this->audit($request, 'Revoked facility admin', $target);
        });

        return back()->with('status', 'Revoked access for '.$admin->user->name.'.');
    }

    public function resetPassword(Request $request, Admin $admin): RedirectResponse
    {
        $data = $request->validateWithBag('resetPassword', [
            'password' => ['required', ...PasswordPolicy::rules()],
            'password_confirmation' => ['required', 'same:password'],
        ], PasswordPolicy::messages());

        DB::transaction(function () use ($request, $admin, $data): void {
            $target = $this->facilityAdminForUpdate($admin);
            $user = $target->user;
            $user->password = $data['password'];
            $user->setRememberToken(Str::random(60));
            $user->save();

            EmailOtp::query()->where('email', $user->email)->delete();
            $target->update(['must_change_password' => true]);
            $this->audit($request, 'Reset facility admin password', $target);
        });

        return back()->with('status', 'Reset the password for '.$admin->user->name.'. Share the temporary password securely. They must change it after signing in.');
    }

    public function restore(Request $request, Admin $admin): RedirectResponse
    {
        DB::transaction(function () use ($request, $admin): void {
            $target = $this->facilityAdminForUpdate($admin);
            abort_if($target->revoked_at === null, 409, 'This admin is already active.');
            abort_if($target->user->status !== 'active', 409, 'Restore the user account first.');

            $target->update(['revoked_at' => null]);
            $this->audit($request, 'Restored facility admin', $target);
        });

        return back()->with('status', 'Restored access for '.$admin->user->name.'.');
    }

    private function facilityAdminForUpdate(Admin $admin): Admin
    {
        $target = Admin::query()->whereKey($admin->user_id)->lockForUpdate()->firstOrFail();
        abort_unless($target->role === Admin::ROLE_FACILITY_ADMIN, 403);

        return $target;
    }

    private function audit(Request $request, string $action, Admin $admin, ?string $reason = null): void
    {
        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'target' => Str::limit('Admin #'.$admin->user_id.' '.$admin->user->email, 150),
            'reason' => $reason,
        ]);
    }
}
