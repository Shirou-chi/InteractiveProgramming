<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    public function store(Request $request)
    {
        return $this->checkPassword($request, 'login');
    }

    public function adminStore(Request $request)
    {
        return $this->checkPassword($request, 'admin-login');
    }

    public function showVerify()
    {
        if (! $this->inLoginFlow()) {
            return redirect()->route('login');
        }

        return view('shared.register-otp', ['flow' => session('otp_flow'), 'email' => session('otp_email')]);
    }

    public function verify(Request $request)
    {
        if (! $this->inLoginFlow()) {
            return redirect()->route('login');
        }

        $email = session('otp_email');
        $code = implode('', (array) $request->input('digits', []));

        if (! OtpService::check($email, $code)) {
            return back()->withErrors(['code' => OtpService::wrongCodeMessage($email)]);
        }

        $isAdmin = session('otp_flow') === 'admin-login';
        Auth::loginUsingId(session('pending_user_id'), (bool) session('login_remember'));
        session()->forget(['otp_flow', 'otp_email', 'pending_user_id', 'login_remember']);
        // New session id after login stops session fixation.
        $request->session()->regenerate();

        RateLimiter::clear($email . '|' . $request->ip());
        AuditLog::create(['user_id' => Auth::id(), 'action' => 'login', 'target' => $isAdmin ? 'admin' : 'member']);

        return redirect()->route($isAdmin ? 'admin-home' : 'home');
    }

    public function resend()
    {
        if (! $this->inLoginFlow()) {
            return redirect()->route('login');
        }

        if (! OtpService::resend(session('otp_email'))) {
            return back()->withErrors(['resend' => 'Wait a minute before asking for a new code.']);
        }

        return back()->with('status', 'We sent you a new code.');
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    // Step 1 of both logins: check the password, then email a code. Nobody is logged in yet.
    private function checkPassword(Request $request, $flow)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower($data['email']);
        $key = $email . '|' . $request->ip();

        // Brute force: 5 wrong passwords per email and IP, then locked for 15 minutes.
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withErrors(['email' => 'Too many login attempts. Try again in ' . $minutes . ' ' . Str::plural('minute', $minutes) . '.'])->onlyInput('email');
        }

        if (! Auth::validate(['email' => $email, 'password' => $data['password']])) {
            RateLimiter::hit($key, 15 * 60);
            $this->logFailedLogin($email, $request->ip());

            return back()->withErrors(['email' => 'Invalid email or password'])->onlyInput('email');
        }

        $user = User::where('email', $email)->first();

        if ($user->status === 'suspended') {
            return back()->withErrors(['email' => 'Your account is suspended'])->onlyInput('email');
        }

        if ($user->status === 'pending') {
            OtpService::issue($email);
            session(['otp_flow' => 'register', 'otp_email' => $email]);

            return redirect()->route('register-otp')->with('status', 'Verify your email first. We sent you a new code.');
        }

        $admin = $user->admin;
        $isActiveAdmin = $admin && $admin->revoked_at === null;

        if ($flow === 'admin-login' && ! $isActiveAdmin) {
            return back()->withErrors(['email' => 'This account has no admin access.'])->onlyInput('email');
        }

        if ($flow === 'login' && ! $user->member) {
            return back()->withErrors(['email' => 'Admin accounts sign in on the admin page.'])->onlyInput('email');
        }

        // New session id after login stops session fixation.
        $request->session()->regenerate();
        session([
            'otp_flow' => $flow,
            'otp_email' => $email,
            'pending_user_id' => $user->id,
            'login_remember' => $request->boolean('remember'),
        ]);
        OtpService::issue($email);

        return redirect()->route('login.verify');
    }

    private function logFailedLogin($email, $ip)
    {
        Log::warning('Failed login', ['email' => $email, 'ip' => $ip]);

        $user = User::where('email', $email)->first();

        if ($user) {
            AuditLog::create(['user_id' => $user->id, 'action' => 'login_failed', 'target' => 'ip ' . $ip]);
        }
    }

    // A code is only accepted inside the login flow that asked for it.
    private function inLoginFlow()
    {
        return in_array(session('otp_flow'), ['login', 'admin-login']) && session('pending_user_id');
    }
}
