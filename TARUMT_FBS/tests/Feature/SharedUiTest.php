<?php

/** Author: TAR UMT FBS team (M1-M4) */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SharedUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_rate_limited_login_shows_the_custom_429_page(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('login.submit'), ['email' => 'nobody@example.com', 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }

        $this->post(route('login.submit'), ['email' => 'nobody@example.com', 'password' => 'wrong'])
            ->assertTooManyRequests()
            ->assertSee('Too many tries')
            ->assertSee('Wait a few minutes, then try again.')
            ->assertSee('You can try again in about 1 minute.')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('>Sign in</a>', false);
    }

    public function test_smtp_timeout_defaults_to_five_seconds(): void
    {
        $this->assertSame(5, config('mail.mailers.smtp.timeout'));
    }
}
