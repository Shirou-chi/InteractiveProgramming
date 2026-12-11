<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class M1CurrentUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_has_no_current_member_or_admin(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertNull(Member::current());
        $this->assertNull(Admin::current());
    }

    public function test_current_member_is_the_logged_in_member(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
        Member::create(['user_id' => $user->id, 'member_no' => 'M0000099', 'joined_at' => now()]);

        $this->actingAs($user);

        $this->assertSame($user->id, Member::current()->user_id);
        $this->assertNull(Admin::current());
    }

    public function test_current_admin_is_the_logged_in_admin_unless_revoked(): void
    {
        $this->seed(DemoSeeder::class);
        $admin = User::where('email', 'admin@tarc.edu.my')->first();

        $this->actingAs($admin);
        $this->assertSame($admin->id, Admin::current()->user_id);
        $this->assertNull(Member::current());

        Admin::where('user_id', $admin->id)->update(['revoked_at' => now()]);
        $admin->unsetRelation('admin');

        $this->assertNull(Admin::current());
    }

    public function test_demo_users_can_still_sign_in(): void
    {
        $this->withoutVite();
        $this->seed(DemoSeeder::class);

        $this->post(route('login.submit'), ['email' => 'demo@student.tarc.edu.my', 'password' => 'password']);
        $this->assertAuthenticated();
        $this->assertSame('demo@student.tarc.edu.my', Member::current()->user->email);

        $this->post(route('logout'));
        $this->post(route('admin-login.submit'), ['email' => 'admin@tarc.edu.my', 'password' => 'password']);
        $this->assertAuthenticated();
        $this->assertSame('admin@tarc.edu.my', Admin::current()->user->email);
    }
}
