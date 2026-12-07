<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAdmin;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ScreensTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Login rules are tested in M1AuthTest. Here we only check that every screen renders.
        $this->withoutMiddleware([Authenticate::class, EnsureAdmin::class]);
    }

    public function test_every_screen_returns_200(): void
    {
        $this->withoutVite();

        $screens = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => isset($route->defaults['view']));

        foreach ($screens as $route) {
            $this->get('/' . ltrim($route->uri(), '/'))->assertOk();
        }
    }

    public function test_admin_sub_page_highlights_its_parent_link(): void
    {
        $this->withoutVite();

        $html = $this->get('/admin/users/detail')->getContent();

        $this->assertMatchesRegularExpression('/admin-nav-link active"\s+aria-current="page"\s*>\s*<i class="bi bi-people"/', $html);
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
    }

    public function test_court_page_shows_the_picked_date_and_time(): void
    {
        $this->withoutVite();

        $html = $this->get('/book/badminton/unit?date=Tue%208%20Dec&time=09:00')->getContent();
        $this->assertStringContainsString('Courts on Tue 8 Dec · 09:00', $html);
        $this->assertStringContainsString('Tue 8 Dec · 09:00-10:00', $html);
        $this->assertSame(1, substr_count($html, 'aria-pressed="true"'));

        $html = $this->get('/book/badminton/unit?date=%3Cb%3EX%3C/b%3E&time=23:00')->getContent();
        $this->assertStringContainsString('Courts on &lt;b&gt;X&lt;/b&gt; · 19:00', $html);
        $this->assertStringContainsString('19:00-20:00', $html);
    }

    public function test_only_court_4_is_damaged_and_only_at_17_and_18(): void
    {
        $this->withoutVite();

        foreach (['09:00', '16:00', '17:00', '18:00', '19:00'] as $time) {
            $html = $this->get('/book/badminton/unit?date=Tue%208%20Dec&time=' . $time)->getContent();
            $damaged = in_array($time, ['17:00', '18:00'], true);

            $this->assertSame($damaged ? 1 : 0, substr_count($html, 'Damage'));
            $this->assertSame($damaged, str_contains($html, 'Court 4 is blocked 17:00-19:00'));
        }
    }
}
