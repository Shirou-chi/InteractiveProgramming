<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class EligibilityClient
{
    public static function check($userId, $module = 'M4')
    {
        $url = config('services.member_service.url') ?: rtrim(config('app.url'), '/') . '/api/member/eligibility';

        try {
            $response = Http::timeout(5)->withHeaders(['X-Module-Key' => (string) config('services.module_api.key')])->get($url, [
                'requestID' => $module . '-' . Str::uuid(),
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
