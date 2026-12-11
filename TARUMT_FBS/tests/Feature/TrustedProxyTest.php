<?php

/** Author: TAR UMT FBS team (M1-M4) */

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/__proxy-check', function (Request $request) {
            return [
                'secure' => $request->isSecure(),
                'host' => $request->getHost(),
                'ip' => $request->ip(),
            ];
        });
    }

    public function test_local_proxy_passes_https_and_the_visitor_ip(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('/__proxy-check', [
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Port' => '443',
                'X-Forwarded-For' => '203.0.113.7',
            ])
            ->assertExactJson(['secure' => true, 'host' => 'localhost', 'ip' => '203.0.113.7']);
    }

    public function test_forwarded_host_is_never_trusted(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('/__proxy-check', ['X-Forwarded-Host' => 'evil.test'])
            ->assertJsonPath('host', 'localhost');
    }

    public function test_untrusted_machine_cannot_fake_its_ip(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.9'])
            ->get('/__proxy-check', ['X-Forwarded-For' => '203.0.113.7', 'X-Forwarded-Proto' => 'https'])
            ->assertJsonPath('ip', '198.51.100.9')
            ->assertJsonPath('secure', false);
    }
}
