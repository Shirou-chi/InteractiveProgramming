<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class EligibilityClient
{
    // Ask the role and eligibility service (M1) about one user. Returns the data array, or null.
    public static function check($userId)
    {
        $url = config('services.member_service.url') ?: rtrim(config('app.url'), '/') . '/api/stub/member-eligibility';

        try {
            $response = Http::timeout(5)->get($url, [
                'requestID' => 'M4-' . Str::uuid(),
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'userID' => $userId,
            ]);
        } catch (ConnectionException $e) {
            return null;
        }

        $result = $response->json();

        if ($response->status() != 200 || ! isset($result['data']) || ! is_array($result['data'])) {
            return null;
        }

        return $result['data'];
    }
}
