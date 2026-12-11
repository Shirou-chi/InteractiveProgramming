<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class NoShowClient
{
    public static function fetch()
    {
        $url = config('services.booking_noshow.url') ?: rtrim(config('app.url'), '/') . '/api/no-shows';

        try {
            $response = Http::timeout(5)->withHeaders(['X-Module-Key' => (string) config('services.module_api.key')])->get($url, [
                'requestID' => 'M1-' . Str::uuid(),
                'timeStamp' => now()->format('Y-m-d H:i:s'),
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
