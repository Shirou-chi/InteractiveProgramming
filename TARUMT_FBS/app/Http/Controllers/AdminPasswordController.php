<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\EmailOtp;
use App\Support\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminPasswordController extends Controller
{
    public function edit(Request $request): View
    {
        return view('member.admin.change-password', [
            'required' => (bool) $request->user()->admin->must_change_password,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'different:current_password', ...PasswordPolicy::rules()],
            'password_confirmation' => ['required', 'same:password'],
        ], PasswordPolicy::messages());

        DB::transaction(function () use ($request, $data): void {
            $user = $request->user();
            $admin = Admin::query()->whereKey($user->id)->whereNull('revoked_at')->lockForUpdate()->firstOrFail();

            $user->password = $data['password'];
            $user->setRememberToken(Str::random(60));
            $user->save();

            $admin->update(['must_change_password' => false]);
            EmailOtp::query()->where('email', $user->email)->delete();

            AuditLog::query()->create([
                'user_id' => $user->id,
                'action' => 'Changed password',
                'target' => 'Admin #'.$user->id,
            ]);
        });

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin-login')->with('status', 'Password changed. Sign in with your new password.');
    }
}
