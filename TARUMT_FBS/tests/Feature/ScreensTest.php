<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ScreensTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_screen_returns_200_for_an_authorized_staff_member(): void
    {
        $this->withoutVite();
        $this->signInAsStaffMember();

        $screens = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => isset($route->defaults['view']));

        foreach ($screens as $route) {
            $this->get('/'.ltrim($route->uri(), '/'))->assertOk();
        }
    }

    public function test_admin_sub_page_highlights_its_parent_link(): void
    {
        $this->withoutVite();
        $this->signInAsStaffMember();

        $html = $this->get(route('member.admin.user-detail', User::firstOrFail()))->getContent();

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

    private function signInAsStaffMember(): void
    {
        $user = User::factory()->create();
        Member::query()->create(['user_id' => $user->id, 'member_no' => 'M000001', 'joined_at' => now()]);
        Admin::query()->create(['user_id' => $user->id, 'granted_at' => now()]);
        $this->actingAs($user);
    }
}
