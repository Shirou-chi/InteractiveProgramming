<?php

/** Author: TAR UMT FBS team (M1-M4) */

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

        $this->assertMatchesRegularExpression('/class="admin-nav-link active[^"]*"\s+aria-current="page"\s*>\s*<i class="bi bi-people"/', $html);
        $this->assertSame(1, preg_match_all('/class="admin-nav-link active[\s"]/', $html));
    }

    private function signInAsStaffMember(): void
    {
        $user = User::factory()->create();
        Member::query()->create(['user_id' => $user->id, 'member_no' => 'M000001', 'joined_at' => now()]);
        Admin::query()->create(['user_id' => $user->id, 'granted_at' => now()]);
        $this->actingAs($user);
    }
}
