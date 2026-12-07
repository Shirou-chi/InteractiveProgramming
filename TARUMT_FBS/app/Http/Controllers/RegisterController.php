<?php

namespace App\Http\Controllers;

use App\Models\AlumniProfile;
use App\Models\Member;
use App\Models\PublicProfile;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegisterController extends Controller
{
    public function store(Request $request)
    {
        $key = 'register:' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withErrors(['email' => 'Too many sign-up attempts. Try again in ' . $minutes . ' ' . Str::plural('minute', $minutes) . '.'])->onlyInput('email', 'name', 'account_type');
        }

        RateLimiter::hit($key, 15 * 60);

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'alumni_id' => strtoupper(trim((string) $request->input('alumni_id'))),
        ]);

        $pendingUser = User::where('email', $request->input('email'))->where('status', 'pending')->first();

        $data = $request->validate([
            'account_type' => ['required', 'in:tarumt,alumni,public'],
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required', 'email', 'max:254',
                Rule::when($request->input('account_type') === 'tarumt', ['ends_with:@student.tarc.edu.my,@tarc.edu.my']),
                Rule::unique('users', 'email')->whereNot('status', 'pending'),
            ],
            'alumni_id' => [
                Rule::when($request->input('account_type') === 'alumni', [
                    'required', 'regex:/^A\d{2}-\d{5}$/',
                    Rule::unique('alumni_profiles', 'alumni_id')->ignore($pendingUser?->id, 'member_id'),
                ]),
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.ends_with' => 'Use your @student.tarc.edu.my or @tarc.edu.my email.',
            'email.unique' => 'This email already has an account. Sign in instead.',
            'alumni_id.regex' => 'Alumni ID looks like A19-04432.',
            'alumni_id.unique' => 'This Alumni ID is already registered.',
        ]);

        $user = User::where('email', $data['email'])->first();

        if ($user) {
            $user->update(['name' => $data['name'], 'password' => Hash::make($data['password'])]);
        } else {
            DB::transaction(fn () => $this->createAccount($data));
        }

        OtpService::issue($data['email']);
        session(['otp_flow' => 'register', 'otp_email' => $data['email']]);

        return redirect()->route('register-otp');
    }

    public function showVerify()
    {
        if (session('otp_flow') !== 'register') {
            return redirect()->route('register');
        }

        return view('shared.register-otp', ['flow' => 'register', 'email' => session('otp_email')]);
    }

    public function verify(Request $request)
    {
        if (session('otp_flow') !== 'register') {
            return redirect()->route('register');
        }

        $email = session('otp_email');
        $code = implode('', (array) $request->input('digits', []));

        if (! OtpService::check($email, $code)) {
            return back()->withErrors(['code' => OtpService::wrongCodeMessage($email)]);
        }

        $user = User::where('email', $email)->first();
        $user->status = 'active';
        $user->email_verified_at = now();
        $user->save();

        session()->forget(['otp_flow', 'otp_email']);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    public function resend()
    {
        if (session('otp_flow') !== 'register') {
            return redirect()->route('register');
        }

        if (! OtpService::resend(session('otp_email'))) {
            return back()->withErrors(['resend' => 'Wait a minute before asking for a new code.']);
        }

        return back()->with('status', 'We sent you a new code.');
    }

    private function createAccount($data)
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'status' => 'pending',
        ]);

        $member = Member::create([
            'user_id' => $user->id,
            'member_no' => $this->nextMemberNo(),
            'joined_at' => now(),
            'email' => $user->email,
        ]);

        $idFromEmail = substr(explode('@', $data['email'])[0], 0, 32);

        if ($data['account_type'] === 'public') {
            PublicProfile::create(['member_id' => $member->user_id]);
        } elseif ($data['account_type'] === 'alumni') {
            AlumniProfile::create([
                'member_id' => $member->user_id,
                'alumni_id' => $data['alumni_id'],
                'graduation_year' => 2000 + (int) substr($data['alumni_id'], 1, 2),
                'former_programme' => 'Not set',
            ]);
        } elseif (str_ends_with($data['email'], '@student.tarc.edu.my')) {
            StudentProfile::create(['member_id' => $member->user_id, 'student_id' => $idFromEmail, 'programme' => 'Not set']);
        } else {
            StaffProfile::create(['member_id' => $member->user_id, 'staff_id' => $idFromEmail, 'department' => 'Not set']);
        }
    }

    private function nextMemberNo()
    {
        $last = Member::orderByDesc('member_no')->lockForUpdate()->value('member_no');
        $next = $last ? (int) substr($last, 1) + 1 : 1;

        return 'M' . str_pad($next, 4, '0', STR_PAD_LEFT);
    }
}
