<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\EmailOtp;
use App\Models\User;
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
    public function index(): View
    {
        return view('member.admin.admins', [
            'admins' => Admin::query()->where('role', Admin::ROLE_FACILITY_ADMIN)
                ->with('user')
                ->orderByDesc('granted_at')
                ->paginate(10),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validateWithBag('createAdmin', [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:254', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', ...PasswordPolicy::rules()],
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
                ]);
                $this->audit($request, 'Created facility admin', $admin);
            });
        } catch (UniqueConstraintViolationException) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'This email already has an account.'], 'createAdmin');
        }

        return redirect()->route('member.admin.admins')->with('status', 'Facility admin created. Share the initial password securely.');
    }

    public function revoke(Request $request, Admin $admin): RedirectResponse
    {
        DB::transaction(function () use ($request, $admin): void {
            $target = $this->facilityAdminForUpdate($admin);
            abort_if($target->revoked_at !== null, 409, 'This admin is already revoked.');

            $target->update(['revoked_at' => now()]);
            $this->audit($request, 'Revoked facility admin', $target);
        });

        return redirect()->route('member.admin.admins')->with('status', 'Facility admin access revoked.');
    }

    public function resetPassword(Request $request, Admin $admin): RedirectResponse
    {
        $data = $request->validateWithBag('resetPassword', [
            'password' => ['required', 'confirmed', ...PasswordPolicy::rules()],
        ], PasswordPolicy::messages());

        DB::transaction(function () use ($request, $admin, $data): void {
            $target = $this->facilityAdminForUpdate($admin);
            $user = $target->user;
            $user->password = $data['password'];
            $user->setRememberToken(Str::random(60));
            $user->save();

            EmailOtp::query()->where('email', $user->email)->delete();
            $this->audit($request, 'Reset facility admin password', $target);
        });

        return redirect()->route('member.admin.admins')->with('status', 'Facility admin password reset. Share the new password securely.');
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

        return redirect()->route('member.admin.admins')->with('status', 'Facility admin access restored.');
    }

    private function facilityAdminForUpdate(Admin $admin): Admin
    {
        $target = Admin::query()->whereKey($admin->user_id)->lockForUpdate()->firstOrFail();
        abort_unless($target->role === Admin::ROLE_FACILITY_ADMIN, 403);

        return $target;
    }

    private function audit(Request $request, string $action, Admin $admin): void
    {
        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'target' => Str::limit('Admin #'.$admin->user_id.' '.$admin->user->email, 150),
            'reason' => null,
        ]);
    }
}
