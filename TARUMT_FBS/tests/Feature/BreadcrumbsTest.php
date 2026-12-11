<?php

/** Author: TAR UMT FBS team (M1-M4) */

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BreadcrumbsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_member_page_shows_home_link_and_current_page(): void
    {
        $this->actingAs($this->member('Mei Ling'))->get('/notifications')
            ->assertOk()
            ->assertSee('<nav aria-label="breadcrumb"', false)
            ->assertSee('<a href="' . route('home') . '">Home</a>', false)
            ->assertSee('<li class="breadcrumb-item active" aria-current="page">Notifications</li>', false)
            ->assertSee('Back to Home');
    }

    public function test_deeper_member_page_links_each_parent(): void
    {
        $this->actingAs($this->member('Mei Ling'))->get('/penalties')
            ->assertOk()
            ->assertSeeInOrder([
                '<a href="' . route('home') . '">Home</a>',
                '<a href="' . route('member.profile') . '">Profile</a>',
                'aria-current="page">Penalties</li>',
            ], false)
            ->assertSee('Back to Profile');
    }

    public function test_admin_detail_page_shows_admin_home_members_and_name(): void
    {
        $member = $this->member('Tan Wei Ming');

        $this->actingAs($this->admin())->get('/admin/users/' . $member->id)
            ->assertOk()
            ->assertSeeInOrder([
                '<nav aria-label="breadcrumb"',
                '<a href="' . route('admin-home') . '">Admin home</a>',
                '<a href="' . route('member.admin.users') . '">Members</a>',
                '<li class="breadcrumb-item active" aria-current="page">Tan Wei Ming</li>',
            ], false)
            ->assertSee('Back to Members');
    }

    public function test_home_pages_show_no_breadcrumb(): void
    {
        $this->actingAs($this->member('Mei Ling'))->get('/home')
            ->assertOk()
            ->assertDontSee('aria-label="breadcrumb"', false);

        $this->actingAs($this->admin())->get('/admin')
            ->assertOk()
            ->assertDontSee('aria-label="breadcrumb"', false);
    }

    public function test_every_mapped_route_and_parent_exists(): void
    {
        $map = config('breadcrumbs');

        foreach ($map as $name => [$label, $parent]) {
            $this->assertTrue(Route::has($name), "Missing route: $name");
            $this->assertNotSame('', $label);

            $steps = 0;
            while ($parent !== null) {
                $this->assertArrayHasKey($parent, $map, "Missing parent $parent for $name");
                $parent = $map[$parent][1];
                $this->assertLessThan(10, ++$steps, "Parent loop at $name");
            }
        }
    }

    private function member(string $name): User
    {
        $user = User::factory()->create(['name' => $name, 'status' => 'active', 'email_verified_at' => now()]);
        Member::create(['user_id' => $user->id, 'member_no' => 'M' . str_pad((string) $user->id, 7, '0', STR_PAD_LEFT), 'joined_at' => now()]);

        return $user;
    }

    private function admin(): User
    {
        $user = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
        Admin::create(['user_id' => $user->id, 'granted_at' => now()]);

        return $user;
    }
}
