<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Support;

final class PasswordPolicy
{
    public static function rules(): array
    {
        return [
            'string',
            'min:8',
            'max:64',
            'regex:/[A-Z]/',
        ];
    }

    public static function messages(): array
    {
        return [
            'password.min' => 'Use at least 8 characters.',
            'password.max' => 'Use no more than 64 characters.',
            'password.regex' => 'Include at least one uppercase letter.',
            'password_confirmation.same' => "Passwords don't match.",
            'password.different' => 'Choose a new password that differs from your current password.',
        ];
    }
}
