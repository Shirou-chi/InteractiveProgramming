<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class RefundServiceClient
{
    public static $message = null;

    public static function refund($paymentId, $amount, $reason)
    {
        $url = config('services.refund_service.url') ?: rtrim(config('app.url'), '/') . '/api/refunds';
        self::$message = 'Refund service unavailable';

        try {
            $response = Http::timeout(5)->acceptJson()->withHeaders(['X-Module-Key' => (string) config('services.module_api.key')])->post($url, [
                'requestID' => 'M2-' . Str::uuid(),
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'paymentID' => $paymentId,
                'amount' => number_format($amount, 2, '.', ''),
                'reason' => $reason,
            ]);
        } catch (ConnectionException $e) {
            return null;
        }

        $result = $response->json();

        if (isset($result['status_message'])) {
            self::$message = $result['status_message'];
        }

        if ($response->status() != 200 || empty($result['data']) || ! is_array($result['data'])) {
            return null;
        }

        self::$message = null;

        return $result['data'];
    }
}
