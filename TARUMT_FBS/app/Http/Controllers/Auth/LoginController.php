<?php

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
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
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
            'email' => 'These credentials are invalid or this account is not ready to sign in.',
        ]);

        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password'], 'status' => 'active'], $request->boolean('remember'))) {
            throw $invalid();
        }

        /** @var User $user */
        $user = Auth::user();
        $allowed = $user->email_verified_at !== null && ($admin
            ? $user->admin()->whereNull('revoked_at')->exists()
            : $user->member()->exists());

        if (! $allowed) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw $invalid();
        }

        $request->session()->regenerate();

        return redirect()->intended(route($admin ? 'admin-home' : 'home'));
    }
}
