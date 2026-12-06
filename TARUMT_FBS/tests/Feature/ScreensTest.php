<?php

// Module: Shared | Owner: whole team | Every Route::view() screen must render (HTTP 200)

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ScreensTest extends TestCase
{
    public function test_every_screen_returns_200(): void
    {
        $this->withoutVite();

        // Route::view() stores the view name in the route defaults
        $screens = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => isset($route->defaults['view']));

        $this->assertGreaterThanOrEqual(50, $screens->count());

        foreach ($screens as $route) {
            $this->get('/' . ltrim($route->uri(), '/'))->assertOk();
        }
    }
}
