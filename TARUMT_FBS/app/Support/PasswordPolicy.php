<?php

namespace App\Support;

final class PasswordPolicy
{
    public static function rules(): array
    {
        return [
            'string',
            'min:8',
            'max:25',
            'regex:/[A-Z]/',
        ];
    }

    public static function messages(): array
    {
        return [
            'password.min' => 'Use at least 8 characters.',
            'password.max' => 'Use no more than 25 characters.',
            'password.regex' => 'Include at least one uppercase letter.',
            'password.confirmed' => "Passwords don't match.",
            'password.different' => 'Choose a new password that differs from your current password.',
        ];
    }
}
