<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ModuleApiKeyTest extends TestCase
{
    use RefreshDatabase;

    public static function moduleUrls(): array
    {
        return [
            'member eligibility' => ['/api/member/eligibility'],
            'facility availability' => ['/api/facility/availability'],
            'booking details' => ['/api/booking-details'],
            'no-shows' => ['/api/no-shows'],
        ];
    }

    #[DataProvider('moduleUrls')]
    public function test_request_without_a_key_is_rejected(string $url): void
    {
        $this->getJson($url . '?requestID=M4-1')
            ->assertStatus(401)
            ->assertJsonPath('status', 401)
            ->assertJsonPath('status_message', 'Unauthorized')
            ->assertJsonPath('requestID', 'M4-1')
            ->assertJsonPath('data', null);
    }

    #[DataProvider('moduleUrls')]
    public function test_request_with_a_wrong_key_is_rejected(string $url): void
    {
        $this->withHeaders(['X-Module-Key' => 'wrong-key'])->getJson($url)
            ->assertStatus(401)
            ->assertJsonPath('status_message', 'Unauthorized');
    }

    #[DataProvider('moduleUrls')]
    public function test_request_is_rejected_when_no_key_is_configured(string $url): void
    {
        config(['services.module_api.key' => '']);

        $this->withHeaders(['X-Module-Key' => ''])->getJson($url)->assertStatus(401);
    }

    #[DataProvider('moduleUrls')]
    public function test_request_with_the_right_key_passes_the_gate(string $url): void
    {
        $this->withHeaders(['X-Module-Key' => 'test-module-key'])->getJson($url)
            ->assertStatus(400)
            ->assertJsonPath('status_message', 'Invalid Request');
    }
}
