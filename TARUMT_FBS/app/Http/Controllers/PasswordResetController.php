<?php

namespace App\Http\Controllers;

use App\Models\EmailOtp;
use App\Models\User;
use App\Services\EmailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $email = strtolower($data['email']);
        $key = 'forgot:' . $email . '|' . $request->ip();

        // Brute force and email spam: 3 reset requests per email and IP every 15 minutes.
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withErrors(['email' => 'Too many reset requests. Try again in ' . $minutes . ' ' . Str::plural('minute', $minutes) . '.'])->onlyInput('email');
        }

        RateLimiter::hit($key, 15 * 60);

        $user = User::where('email', $email)->where('status', 'active')->first();

        if ($user) {
            $token = Str::random(64);

            EmailOtp::where('email', $email)->delete();
            EmailOtp::create([
                'email' => $email,
                'code_hash' => Hash::make($token),
                'expires_at' => now()->addMinutes(60),
            ]);

            EmailService::send($email, 'Reset your password', 'Use the button to choose a new password. The link works once and expires in 60 minutes. If you did not ask for it, you can ignore this email.', 'Reset password', route('password.reset', ['token' => $token, 'email' => $email]));
        }

        // Same message either way, so nobody can find out which emails have accounts.
        return back()->with('status', 'If that email has an account, we sent a reset link.');
    }

    public function edit(Request $request, $token)
    {
        return view('shared.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            // size:64 stops a 6-digit sign-in code from being used as a reset token.
            'token' => ['required', 'string', 'size:64'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $email = strtolower($data['email']);
        $row = EmailOtp::where('email', $email)->first();
        $user = User::where('email', $email)->first();

        if (! $row || ! $user || $row->expires_at->isPast() || ! Hash::check($data['token'], $row->code_hash)) {
            return back()->withErrors(['email' => 'This reset link is invalid or has expired.']);
        }

        $user->password = Hash::make($data['password']);
        $user->setRememberToken(Str::random(60));
        $user->save();
        $row->delete();

        return redirect()->route('login')->with('status', 'Password changed. You can sign in now.');
    }
}
