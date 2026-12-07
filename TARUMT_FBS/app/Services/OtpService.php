<?php

namespace App\Services;

use App\Models\EmailOtp;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class OtpService
{
    public static function issue($email)
    {
        $code = sprintf('%06d', random_int(0, 999999));

        EmailOtp::where('email', $email)->delete();

        EmailOtp::create([
            'email' => $email,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(10),
        ]);

        return EmailService::send($email, 'Your TAR UMT FBS code', 'Your code is ' . $code . '. It expires in 10 minutes. If you did not ask for it, you can ignore this email.');
    }

    public static function resend($email)
    {
        $key = 'otp-resend:' . $email;

        if (RateLimiter::tooManyAttempts($key, 1)) {
            return false;
        }

        RateLimiter::hit($key, 60);
        self::issue($email);

        return true;
    }

    public static function check($email, $code)
    {
        $key = 'otp:' . $email;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return false;
        }

        $otp = preg_match('/^\d{6}$/', $code) ? self::findLiveRow($email, $code) : null;

        if (! $otp) {
            RateLimiter::hit($key, 15 * 60);

            return false;
        }

        $otp->delete();
        RateLimiter::clear($key);

        return true;
    }

    public static function findLiveRow($email, $secret)
    {
        $rows = EmailOtp::where('email', $email)->where('expires_at', '>', now())->get();

        foreach ($rows as $row) {
            if (Hash::check($secret, $row->code_hash)) {
                return $row;
            }
        }

        return null;
    }

    public static function wrongCodeMessage($email)
    {
        $left = RateLimiter::remaining('otp:' . $email, 5);

        if ($left === 0) {
            return 'Too many wrong codes. Try again in 15 minutes.';
        }

        return $left . ' ' . Str::plural('try', $left) . ' left. Use the newest email we sent you.';
    }
}
