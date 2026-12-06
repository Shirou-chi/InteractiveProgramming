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

    public function test_admin_sub_page_highlights_its_parent_link(): void
    {
        $this->withoutVite();

        // /admin/users/detail has no sidebar link of its own, so "Users" (bi-people) must be the active one
        $html = $this->get('/admin/users/detail')->getContent();

        $this->assertMatchesRegularExpression('/admin-nav-link active"\s+aria-current="page"\s*>\s*<i class="bi bi-people"/', $html);
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
    }
}
