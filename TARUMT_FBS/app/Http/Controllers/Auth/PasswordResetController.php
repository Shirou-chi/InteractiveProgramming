<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailOtp;
use App\Models\User;
use App\Services\EmailService;
use App\Support\PasswordPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public function create()
    {
        return view('shared.forgot-password');
    }

    public function store(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate(['email' => ['required', 'email', 'max:254']]);
        $email = $data['email'];

        defer(function () use ($email) {
            $user = User::where('email', $email)->where('status', 'active')->first();

            if (! $user || (! $user->member()->exists() && ! $user->admin()->exists())) {
                return;
            }

            $token = Str::random(64);

            EmailOtp::where('email', $email)->where('expires_at', '<=', now())->delete();
            $row = EmailOtp::create([
                'email' => $email,
                'code_hash' => Hash::make($token),
                'expires_at' => now()->addMinutes(60),
            ]);

            $sent = EmailService::send(
                $email,
                'Reset your TAR UMT password',
                "Use the button to choose a new password.\n\nThe link works once and expires in 60 minutes. If you did not ask for it, you can ignore this email.",
                'Reset password',
                route('password.reset', ['token' => $token, 'email' => $email]),
                ['heading' => 'Reset your password'],
            );

            if (! $sent) {
                $row->delete();
            }
        });

        return back()->withInput($request->only('email'))->with('status', 'If that email has an account, we sent a reset link.');
    }

    public function edit(Request $request, $token)
    {
        return view('shared.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'token' => ['required', 'string', 'size:64'],
            'email' => ['required', 'email'],
            'password' => ['required', ...PasswordPolicy::rules()],
            'password_confirmation' => ['required', 'same:password'],
        ], PasswordPolicy::messages());

        $user = User::where('email', $data['email'])->where('status', 'active')->first();
        $row = null;

        if ($user) {
            $rows = EmailOtp::where('email', $data['email'])->where('expires_at', '>', now())->get();
            $row = $rows->first(fn ($row) => Hash::check($data['token'], $row->code_hash));
        }

        if (! $row || EmailOtp::whereKey($row->id)->delete() !== 1) {
            return back()->withErrors(['token' => 'This reset link is invalid or has expired.']);
        }

        EmailOtp::where('email', $data['email'])->delete();

        $user->password = $data['password'];
        $user->setRememberToken(Str::random(60));
        $user->save();
        $user->admin()->where('must_change_password', true)->update(['must_change_password' => false]);

        return redirect()->route('login')->with('status', 'Password changed. You can sign in now.');
    }
}
