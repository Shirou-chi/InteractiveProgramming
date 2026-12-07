<?php

namespace App\Http\Controllers;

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
use Illuminate\Validation\Rule;

class RegisterController extends Controller
{
    public function store(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'account_type' => ['required', 'in:tarumt,public'],
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required', 'email', 'max:254',
                Rule::when($request->input('account_type') === 'tarumt', ['ends_with:@student.tarc.edu.my,@tarc.edu.my']),
                // A pending account can sign up again.
                Rule::unique('users', 'email')->whereNot('status', 'pending'),
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'account_type.in' => 'Alumni sign-up opens soon. Choose Student or staff, or Public guest.',
            'email.ends_with' => 'Use your @student.tarc.edu.my or @tarc.edu.my email.',
            'email.unique' => 'This email already has an account. Sign in instead.',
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
        // New session id after login stops session fixation.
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

        // The sign-up form has no ID or programme fields, so use the part before @ for now.
        $idFromEmail = substr(explode('@', $data['email'])[0], 0, 32);

        if ($data['account_type'] === 'public') {
            PublicProfile::create(['member_id' => $member->user_id]);
        } elseif (str_ends_with($data['email'], '@student.tarc.edu.my')) {
            StudentProfile::create(['member_id' => $member->user_id, 'student_id' => $idFromEmail, 'programme' => 'Not set']);
        } else {
            StaffProfile::create(['member_id' => $member->user_id, 'staff_id' => $idFromEmail, 'department' => 'Not set']);
        }
    }

    // M0001, M0002, ...
    private function nextMemberNo()
    {
        $last = Member::orderByDesc('member_no')->lockForUpdate()->value('member_no');
        $next = $last ? (int) substr($last, 1) + 1 : 1;

        return 'M' . str_pad($next, 4, '0', STR_PAD_LEFT);
    }
}
