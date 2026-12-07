<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class NoShowClient
{
    public static function fetch()
    {
        $url = config('services.booking_noshow.url');

        if (! $url) {
            $path = Route::has('booking.api.no-shows') ? '/api/no-shows' : '/api/stub/no-shows';
            $url = rtrim(config('app.url'), '/') . $path;
        }

        try {
            $response = Http::timeout(5)->get($url, [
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
