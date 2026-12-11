<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FacilityServiceClient
{
    public static function availability($facilityId, $date, $role)
    {
        $url = config('services.facility_service.url') ?: rtrim(config('app.url'), '/') . '/api/facility/availability';

        try {
            $response = Http::timeout(5)->withHeaders(['X-Module-Key' => (string) config('services.module_api.key')])->get($url, [
                'requestID' => 'M3-' . Str::uuid(),
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'facilityID' => $facilityId,
                'date' => $date,
                'role' => $role,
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
