<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        // No Vite manifest needed, so the test passes on a fresh clone before `npm run build`
        $this->withoutVite();

        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
