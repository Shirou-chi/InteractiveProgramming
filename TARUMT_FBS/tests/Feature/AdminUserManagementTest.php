<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AlumniProfile;
use App\Models\Member;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_search_filter_and_open_real_members(): void
    {
        $this->withoutVite();
        $this->actingAs($this->makeAdmin());
        $student = $this->makeMember('Alice Student', 'alice@example.com');
        StudentProfile::create(['member_id' => $student->id, 'student_id' => 'STU123', 'programme' => 'IT']);
        $alumni = $this->makeMember('Bob Alumni', 'bob@example.com');
        AlumniProfile::create(['member_id' => $alumni->id, 'alumni_id' => 'ALU123', 'graduation_year' => 2025, 'former_programme' => 'IT']);

        $this->get(route('member.admin.users', ['q' => 'STU123']))
            ->assertOk()->assertSee('Alice Student')->assertDontSee('Bob Alumni');
        $this->get(route('member.admin.users', ['role' => 'alumni', 'status' => 'pending-alumni']))
            ->assertOk()->assertSee('Bob Alumni')->assertDontSee('Alice Student');
        $this->get(route('member.admin.user-detail', $student))
            ->assertOk()->assertSee('STU123')->assertSee('Alice Student');
        $this->get(route('member.admin.user-detail', 999999))->assertNotFound();
    }

    public function test_suspension_and_restoration_change_access_and_keep_reasons_in_audit_log(): void
    {
        $this->withoutVite();
        $admin = $this->makeAdmin();
        $member = $this->makeMember('Carol Member', 'carol@example.com');
        $this->actingAs($admin);

        $this->post(route('member.admin.users.suspend', $member), ['reason' => 'Repeated misuse of the facility'])
            ->assertRedirect(route('member.admin.user-detail', $member));
        $this->assertDatabaseHas('users', ['id' => $member->id, 'status' => 'suspended']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $admin->id, 'action' => 'Suspended account', 'reason' => 'Repeated misuse of the facility']);
        $this->get(route('member.admin.audit-log', ['q' => 'Repeated misuse']))->assertOk()->assertSee('Carol Member');

        $this->actingAs($member->refresh())->get(route('home'))->assertForbidden();
        $this->actingAs($admin)->post(route('member.admin.users.restore', $member), ['reason' => 'Case reviewed and resolved'])
            ->assertRedirect(route('member.admin.user-detail', $member));
        $this->assertDatabaseHas('users', ['id' => $member->id, 'status' => 'active']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $admin->id, 'action' => 'Restored account', 'reason' => 'Case reviewed and resolved']);
        $this->actingAs($member->refresh())->get(route('home'))->assertOk();
    }

    public function test_member_pages_are_paginated(): void
    {
        $this->withoutVite();
        $this->actingAs($this->makeAdmin());

        for ($i = 1; $i <= 16; $i++) {
            $this->makeMember('Page Member '.$i, 'page'.$i.'@example.com');
        }

        $this->get(route('member.admin.users'))->assertOk()->assertSee('1–15 of 17');
        $this->get(route('member.admin.users', ['page' => 2]))->assertOk()->assertSee('16–17 of 17')->assertSee('Page Member 1');
    }

    public function test_only_admins_can_change_member_status_and_reason_is_required(): void
    {
        $admin = $this->makeAdmin();
        $member = $this->makeMember('Dana Member', 'dana@example.com');

        $this->actingAs($member)->post(route('member.admin.users.suspend', $admin), ['reason' => 'Unauthorized change'])
            ->assertForbidden();
        $this->actingAs($admin)->post(route('member.admin.users.suspend', $member), ['reason' => ''])
            ->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post(route('member.admin.users.suspend', $admin), ['reason' => 'Trying to suspend myself'])
            ->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $member->id, 'status' => 'active']);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    private function makeAdmin(): User
    {
        $user = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
        Admin::create(['user_id' => $user->id, 'granted_at' => now()]);
        Member::create(['user_id' => $user->id, 'member_no' => 'M'.str_pad((string) $user->id, 7, '0', STR_PAD_LEFT), 'joined_at' => now()]);

        return $user;
    }

    private function makeMember(string $name, string $email): User
    {
        $user = User::factory()->create(['name' => $name, 'email' => $email, 'status' => 'active', 'email_verified_at' => now()]);
        Member::create(['user_id' => $user->id, 'member_no' => 'M'.str_pad((string) $user->id, 7, '0', STR_PAD_LEFT), 'joined_at' => now()]);

        return $user;
    }
}
