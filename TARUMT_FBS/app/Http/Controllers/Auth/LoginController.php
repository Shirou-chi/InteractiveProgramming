<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function member(Request $request): RedirectResponse
    {
        return $this->authenticate($request, false);
    }

    public function admin(Request $request): RedirectResponse
    {
        return $this->authenticate($request, true);
    }

    public function logout(Request $request): RedirectResponse
    {
        $isAdmin = $request->user()->admin()->exists();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($isAdmin ? 'admin-login' : 'login')->with('status', "You've signed out.");
    }

    private function authenticate(Request $request, bool $admin): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $invalid = static fn () => ValidationException::withMessages([
            'email' => 'Email or password is wrong. Check both and try again.',
        ]);

        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password']], $request->boolean('remember'))) {
            throw $invalid();
        }

        /** @var User $user */
        $user = Auth::user();
        $accessMessage = null;
        if ($user->status === 'suspended') {
            $accessMessage = 'Your account has been suspended. Contact an administrator for help.';
        } elseif ($user->status !== 'active') {
            $accessMessage = 'Your account is not active. Contact an administrator for help.';
        } elseif ($user->admin?->revoked_at !== null && ($admin || ! $user->member()->exists())) {
            $accessMessage = 'Your admin access has been revoked. Contact a super admin for help.';
        }

        $allowed = $accessMessage === null && $user->email_verified_at !== null && ($admin
            ? $user->admin()->whereNull('revoked_at')->exists()
            : $user->member()->exists());

        if (! $allowed) {
            $wrongPage = null;
            if ($user->email_verified_at !== null && $admin && $user->member()->exists()) {
                $wrongPage = "This account isn't an admin. Use member sign in.";
            } elseif ($user->email_verified_at !== null && ! $admin && $user->admin()->whereNull('revoked_at')->exists()) {
                $wrongPage = 'This is an admin account. Use admin sign in.';
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($accessMessage !== null) {
                throw ValidationException::withMessages(['access' => $accessMessage]);
            }

            if ($wrongPage !== null) {
                throw ValidationException::withMessages(['account' => $wrongPage]);
            }

            throw $invalid();
        }

        $request->session()->regenerate();

        if ($admin && $user->admin?->must_change_password) {
            return redirect()->route('admin.password.edit');
        }

        return redirect()->intended(route($admin ? 'admin-home' : 'home'));
    }
}
