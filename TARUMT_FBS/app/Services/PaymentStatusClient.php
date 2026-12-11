<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaymentStatusClient
{
    public static $message = null;

    public static function status($bookingId)
    {
        $url = config('services.payment_service.url') ?: rtrim(config('app.url'), '/') . '/api/payment-status';
        self::$message = 'Payment service unavailable';

        try {
            $response = Http::timeout(5)->withHeaders(['X-Module-Key' => (string) config('services.module_api.key')])->get($url, [
                'requestID' => 'M3-' . Str::uuid(),
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'bookingID' => $bookingId,
            ]);
        } catch (ConnectionException $e) {
            return null;
        }

        $result = $response->json();

        if ($response->status() != 200 || ! isset($result['status_message'])) {
            return null;
        }

        self::$message = null;

        if (empty($result['data']) || ! is_array($result['data'])) {
            return null;
        }

        return $result['data'];
    }
}
