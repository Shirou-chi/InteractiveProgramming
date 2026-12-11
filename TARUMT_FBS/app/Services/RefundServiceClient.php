<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RefundServiceClient
{
    public static function refund(int $paymentId, float $amount, string $reason): array
    {
        $url = config('services.refund_service.url');
        $moduleKey = (string) config('services.module_api.key');

        if (! $url || $moduleKey === '') {
            return [
                'ok' => false,
                'message' => 'The M4 refund service URL or module key is not configured.',
            ];
        }

        $requestId = 'M2-' . Str::uuid();

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withHeaders(['X-Module-Key' => $moduleKey])
                ->timeout(10)
                ->post($url, [
                    'requestID' => $requestId,
                    'timeStamp' => now()->format('Y-m-d H:i:s'),
                    'paymentID' => $paymentId,
                    'amount' => number_format($amount, 2, '.', ''),
                    'reason' => $reason,
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('M4 refund API connection failed.', ['requestID' => $requestId]);

            return [
                'ok' => false,
                'message' => 'The payment service could not be reached. The deposit refund was not confirmed.',
            ];
        }

        $body = $response->json();
        $data = is_array($body) ? ($body['data'] ?? null) : null;
        $refundId = is_array($data) ? ($data['refundID'] ?? null) : null;

        if (! $response->successful() || ! is_array($body) || (int) ($body['status'] ?? 0) !== 200 || ! $refundId) {
            Log::warning('M4 refund API rejected a refund request.', [
                'requestID' => $requestId,
                'http_status' => $response->status(),
                'api_status' => is_array($body) ? ($body['status'] ?? null) : null,
            ]);

            return [
                'ok' => false,
                'message' => is_array($body) ? ($body['status_message'] ?? 'The payment service rejected the deposit refund.') : 'The payment service returned an invalid response.',
            ];
        }

        return [
            'ok' => true,
            'refund_id' => $refundId,
            'refunded_amount' => $data['refundedAmount'] ?? number_format($amount, 2, '.', ''),
            'remaining_amount' => $data['remainingAmount'] ?? null,
            'payment_status' => $data['paymentStatus'] ?? null,
            'request_id' => $body['requestID'] ?? $requestId,
        ];
    }
}
