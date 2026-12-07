<?php

namespace App\Services;

use App\Mail\BasicMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EmailService
{
    // Send one email using the shared template. Returns true if sent, false if it failed.
    public static function send($to, $subject, $message, $buttonText = null, $buttonUrl = null)
    {
        try {
            Mail::to($to)->send(new BasicMail($subject, $message, $buttonText, $buttonUrl));

            return true;
        } catch (\Throwable $e) {
            Log::error('Email failed: ' . $e->getMessage());

            return false;
        }
    }
}
