<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    public function test_forwarded_https_host_and_client_ip_are_trusted(): void
    {
        Route::get('/__proxy-check', function (Request $request) {
            return [
                'secure' => $request->isSecure(),
                'host' => $request->getHost(),
                'ip' => $request->ip(),
                'url' => url('/payments'),
            ];
        });

        $this->get('/__proxy-check', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'fbs.kaiminndev.com',
            'X-Forwarded-Port' => '443',
            'X-Forwarded-For' => '203.0.113.7',
        ])->assertExactJson([
            'secure' => true,
            'host' => 'fbs.kaiminndev.com',
            'ip' => '203.0.113.7',
            'url' => 'https://fbs.kaiminndev.com/payments',
        ]);
    }
}
