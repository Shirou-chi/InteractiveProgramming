<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\EmailOtp;
use App\Models\User;
use App\Observers\NotificationCenter;
use App\Services\EmailService;
use App\Support\PasswordPolicy;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    private const RESEND_COOLDOWN_SECONDS = 60;

    public function sendCode(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'account_type' => ['required', Rule::in(['tarumt', 'alumni', 'public'])],
            'email' => ['required', 'email', 'max:254', Rule::unique('users', 'email')],
        ], [
            'email.unique' => 'This email already has an account. Sign in instead.',
        ]);

        if ($data['account_type'] === 'tarumt' && $this->campusRole($data['email']) === null) {
            throw ValidationException::withMessages(['email' => 'Use a @tarc.edu.my or @student.tarc.edu.my address.']);
        }

        if (! $this->issueCode($data['email'])) {
            return back()->withInput()->withErrors(['email' => "We couldn't send the code. Try again."]);
        }

        $request->session()->put('registration', [
            'email' => $data['email'],
            'type' => $data['account_type'],
            'verified_at' => null,
            'resend_available_at' => now()->addSeconds(self::RESEND_COOLDOWN_SECONDS)->timestamp,
        ]);

        return redirect()->route('register-otp')->with('status', 'We sent a verification code to your email.');
    }

    public function resendCode(Request $request): RedirectResponse
    {
        $email = $request->session()->get('registration.email');

        if (! is_string($email)) {
            return redirect()->route('register');
        }

        if ($request->session()->get('registration.verified_at')) {
            return redirect()->route('register-details');
        }

        $availableAt = (int) $request->session()->get('registration.resend_available_at', 0);

        if ($availableAt > now()->timestamp) {
            return back()->withErrors(['resend' => 'Please wait ' . ($availableAt - now()->timestamp) . ' seconds before requesting another code.']);
        }

        if (! $this->issueCode($email)) {
            return back()->withErrors(['code' => "We couldn't send the code. Try again."]);
        }

        $request->session()->put('registration.resend_available_at', now()->addSeconds(self::RESEND_COOLDOWN_SECONDS)->timestamp);

        return redirect()->route('register-otp')->with('status', 'A new verification code was sent.');
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $email = $request->session()->get('registration.email');

        if (! is_string($email)) {
            return redirect()->route('register');
        }

        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $otp = EmailOtp::query()->where('email', $email)->latest('id')->first();

        if ($otp === null || $otp->expires_at->isPast() || ! Hash::check($data['code'], $otp->code_hash)) {
            throw ValidationException::withMessages(['code' => 'The code is invalid or has expired. Request a new code.']);
        }

        $otp->delete();
        $request->session()->regenerate();
        $request->session()->put('registration.verified_at', now()->timestamp);

        return redirect()->route('register-details');
    }

    public function complete(Request $request): RedirectResponse
    {
        $registration = $request->session()->get('registration');

        if (! is_array($registration) || empty($registration['verified_at']) || now()->timestamp - $registration['verified_at'] > 1800) {
            $request->session()->forget('registration');

            return redirect()->route('register')->withErrors(['email' => 'Verification expired. Please start again.']);
        }

        $role = $registration['type'] === 'tarumt'
            ? $this->campusRole($registration['email'])
            : $registration['type'];

        if ($role === null || User::query()->where('email', $registration['email'])->exists()) {
            $request->session()->forget('registration');

            return redirect()->route('register')->withErrors(['email' => 'This email is already registered or is no longer valid.']);
        }

        $profileRules = match ($role) {
            'student' => [
                'student_id' => ['required', 'string', 'max:32', Rule::unique('student_profiles', 'student_id')],
                'programme' => ['required', 'string', 'max:150'],
            ],
            'staff' => [
                'staff_id' => ['required', 'string', 'max:32', Rule::unique('staff_profiles', 'staff_id')],
                'department' => ['required', 'string', 'max:150'],
            ],
            'alumni' => [
                'alumni_id' => ['required', 'string', 'regex:/^A\d{2}-\d{5}$/', Rule::unique('alumni_profiles', 'alumni_id')],
                'graduation_year' => ['required', 'integer', 'between:1950,'.now()->year],
                'former_programme' => ['required', 'string', 'max:150'],
            ],
            'public' => [],
        };

        $data = $request->validate(array_merge([
            'name' => ['required', 'string', 'max:150'],
            'password' => ['required', ...PasswordPolicy::rules()],
            'password_confirmation' => ['required', 'same:password'],
        ], $profileRules), array_merge(PasswordPolicy::messages(), [
            'alumni_id.regex' => 'Use the format A19-04432.',
            'unique' => 'This :attribute is already registered.',
        ]), [
            'name' => 'full name',
            'student_id' => 'student ID',
            'staff_id' => 'staff ID',
            'alumni_id' => 'Alumni ID',
            'graduation_year' => 'graduation year',
            'former_programme' => 'former programme',
        ]);

        try {
            $user = DB::transaction(function () use ($data, $registration, $role): User {
                $user = User::query()->create([
                    'name' => trim($data['name']),
                    'email' => $registration['email'],
                    'password' => $data['password'],
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]);

                $member = $user->member()->create([
                    'member_no' => 'M'.str_pad((string) $user->id, 7, '0', STR_PAD_LEFT),
                    'joined_at' => now(),
                    'email' => $user->email,
                ]);

                match ($role) {
                    'student' => $member->studentProfile()->create([
                        'student_id' => $data['student_id'],
                        'programme' => $data['programme'],
                    ]),
                    'staff' => $member->staffProfile()->create([
                        'staff_id' => $data['staff_id'],
                        'department' => $data['department'],
                    ]),
                    'alumni' => $member->alumniProfile()->create([
                        'alumni_id' => $data['alumni_id'],
                        'graduation_year' => $data['graduation_year'],
                        'former_programme' => $data['former_programme'],
                    ]),
                    'public' => $member->publicProfile()->create([]),
                };

                return $user;
            });
        } catch (UniqueConstraintViolationException $e) {
            if (! User::query()->where('email', $registration['email'])->exists()) {
                throw $e;
            }

            $request->session()->forget('registration');

            return redirect()->route('login')->with('status', 'Your account is ready. Sign in.');
        }

        $request->session()->forget('registration');
        Auth::login($user);
        $request->session()->regenerate();

        try {
            NotificationCenter::send($user, 'account', 'Welcome to TAR UMT FBS, '.$user->name.'. Your account is ready.');
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('home');
    }

    private function campusRole(string $email): ?string
    {
        if (str_ends_with($email, '@student.tarc.edu.my')) {
            return 'student';
        }

        return str_ends_with($email, '@tarc.edu.my') ? 'staff' : null;
    }

    private function issueCode(string $email): bool
    {
        $previous = EmailOtp::query()->where('email', $email)->latest('id')->first();

        do {
            $code = (string) random_int(100000, 999999);
        } while ($previous !== null && Hash::check($code, $previous->code_hash));

        $otp = EmailOtp::query()->create([
            'email' => $email,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(10),
        ]);

        $sent = EmailService::send(
            $email,
            'Your TAR UMT verification code',
            "Your TAR UMT Facility Booking verification code is {$code}.\n\nIt expires in 10 minutes. If you did not request an account, you can ignore this email.",
            null,
            null,
            [
                'heading' => 'Your verification code',
                'code' => $code,
                'footnote' => 'This code expires in 10 minutes.',
            ],
        );

        if (! $sent) {
            $otp->delete();

            return false;
        }

        EmailOtp::query()->where('email', $email)->whereKeyNot($otp->id)->delete();

        return true;
    }
}
