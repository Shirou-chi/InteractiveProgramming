<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AlumniProfile;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlumniReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_approve_a_pending_alumni_id_once(): void
    {
        $this->withoutVite();
        $admin = $this->makeAdmin();
        $alumni = $this->makeAlumni('A24-00001');
        $this->actingAs($admin);

        $this->get(route('member.admin.user-detail', $alumni))
            ->assertOk()->assertSee('A24-00001')->assertSee('Approve Alumni ID');
        $this->post(route('member.admin.alumni.approve', $alumni), ['reason' => 'ID matched the campus alumni record'])
            ->assertRedirect(route('member.admin.user-detail', $alumni));

        $this->assertDatabaseHas('alumni_profiles', [
            'member_id' => $alumni->id,
            'verified_by' => $admin->id,
            'review_reason' => 'ID matched the campus alumni record',
            'rejected_at' => null,
        ]);
        $this->assertNotNull($alumni->member->alumniProfile->fresh()->verified_at);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'Approved Alumni ID',
            'reason' => 'ID matched the campus alumni record',
        ]);
        $this->assertDatabaseHas('notifications', ['user_id' => $alumni->id, 'type' => 'account']);
        $this->get(route('member.admin.users', ['status' => 'pending-alumni']))->assertDontSee('A24-00001');
        $this->get(route('member.admin.users', ['status' => 'verified-alumni']))->assertSee('A24-00001');
        $this->get(route('member.admin.user-detail', $alumni))->assertSee('ID matched the campus alumni record')->assertDontSee('Approve Alumni ID');
        $this->get(route('member.admin.audit-log', ['action' => 'Approved Alumni ID']))->assertSee('A24-00001');
        $this->post(route('member.admin.alumni.reject', $alumni), ['reason' => 'Changed my mind'])->assertStatus(409);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_admin_can_reject_with_a_reason_and_remove_the_id_from_pending(): void
    {
        $this->withoutVite();
        $admin = $this->makeAdmin();
        $alumni = $this->makeAlumni('A24-00002');
        $this->actingAs($admin);

        $this->post(route('member.admin.alumni.reject', $alumni), ['reason' => 'No matching record was found'])
            ->assertRedirect(route('member.admin.user-detail', $alumni));

        $profile = $alumni->member->alumniProfile->fresh();
        $this->assertSame('rejected', $profile->reviewStatus());
        $this->assertSame($admin->id, $profile->rejected_by);
        $this->assertNull($profile->verified_at);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'Rejected Alumni ID',
            'reason' => 'No matching record was found',
        ]);
        $this->assertDatabaseHas('notifications', ['user_id' => $alumni->id, 'type' => 'account']);
        $this->get(route('member.admin.user-detail', $alumni))->assertSee('No matching record was found')->assertDontSee('Approve Alumni ID');
        $this->get(route('member.admin.users', ['status' => 'pending-alumni']))->assertDontSee('A24-00002');
        $this->get(route('member.admin.users', ['status' => 'rejected-alumni']))->assertSee('A24-00002');
    }

    public function test_review_requires_admin_access_a_reason_and_an_alumni_profile(): void
    {
        $admin = $this->makeAdmin();
        $alumni = $this->makeAlumni('A24-00003');

        $this->post(route('member.admin.alumni.approve', $alumni), ['reason' => 'Looks valid'])
            ->assertRedirect(route('admin-login'));
        $this->actingAs($alumni)->post(route('member.admin.alumni.approve', $alumni), ['reason' => 'Looks valid'])
            ->assertForbidden();
        $this->actingAs($admin)->post(route('member.admin.alumni.approve', $alumni), ['reason' => ''])
            ->assertSessionHasErrors('reason');
        $this->post(route('member.admin.alumni.approve', $admin), ['reason' => 'Looks valid'])
            ->assertNotFound();
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertSame('pending', $alumni->member->alumniProfile->fresh()->reviewStatus());
    }

    public function test_admin_cannot_review_their_own_alumni_id(): void
    {
        $admin = $this->makeAlumni('A24-00004');
        Admin::create(['user_id' => $admin->id, 'granted_at' => now()]);

        $this->actingAs($admin)->post(route('member.admin.alumni.approve', $admin), ['reason' => 'My own alumni record'])
            ->assertForbidden();
        $this->assertSame('pending', $admin->member->alumniProfile->fresh()->reviewStatus());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_rejected_alumni_can_resubmit_and_return_to_the_review_queue(): void
    {
        $this->withoutVite();
        $admin = $this->makeAdmin();
        $alumni = $this->makeAlumni('A24-00005');

        $this->actingAs($alumni)->get(route('member.profile'))
            ->assertOk()->assertSee($alumni->name)->assertSee('A24-00005')->assertSee('Pending')->assertDontSee('Submit for review');

        $this->actingAs($admin)->post(route('member.admin.alumni.reject', $alumni), [
            'reason' => 'Graduation year did not match',
        ])->assertRedirect(route('member.admin.user-detail', $alumni));

        $this->actingAs($alumni)->get(route('member.profile'))
            ->assertOk()->assertSee('Graduation year did not match')->assertSee('Submit for review');
        $this->post(route('member.profile.alumni.resubmit'), [
            'alumni_id' => 'A24-00006',
            'graduation_year' => 2023,
            'former_programme' => 'Information Technology',
        ])->assertRedirect(route('member.profile'));

        $profile = $alumni->member->alumniProfile->fresh();
        $this->assertSame('pending', $profile->reviewStatus());
        $this->assertSame('A24-00006', $profile->alumni_id);
        $this->assertNull($profile->rejected_by);
        $this->assertNull($profile->review_reason);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $alumni->id, 'action' => 'Resubmitted Alumni ID']);
        $this->actingAs($admin)->get(route('member.admin.users', ['status' => 'pending-alumni']))->assertSee('A24-00006');
        $this->post(route('member.admin.alumni.approve', $alumni), ['reason' => 'Updated details match the campus record'])
            ->assertRedirect(route('member.admin.user-detail', $alumni));
        $this->actingAs($alumni)->get(route('member.profile'))->assertSee('Verified')->assertDontSee('Submit for review');
    }

    public function test_resubmission_is_limited_to_rejected_alumni_and_validates_claimed_details(): void
    {
        $admin = $this->makeAdmin();
        $alumni = $this->makeAlumni('A24-00007');
        $other = $this->makeAlumni('A24-00008');
        $payload = ['alumni_id' => 'A24-00009', 'graduation_year' => 2024, 'former_programme' => 'Computer Science'];

        $this->post(route('member.profile.alumni.resubmit'), $payload)->assertRedirect(route('login'));
        $this->actingAs($alumni)->post(route('member.profile.alumni.resubmit'), $payload)->assertStatus(409);
        $this->actingAs($admin)->post(route('member.profile.alumni.resubmit'), $payload)->assertForbidden();
        $this->post(route('member.admin.alumni.reject', $alumni), ['reason' => 'No campus record found'])->assertRedirect();

        $this->actingAs($alumni)->post(route('member.profile.alumni.resubmit'), [
            'alumni_id' => $other->member->alumniProfile->alumni_id,
            'graduation_year' => 2030,
            'former_programme' => '',
        ])->assertSessionHasErrors(['alumni_id', 'graduation_year', 'former_programme']);
        $this->assertSame('rejected', $alumni->member->alumniProfile->fresh()->reviewStatus());
        $this->assertDatabaseCount('audit_logs', 1);
    }

    private function makeAdmin(): User
    {
        $user = User::factory()->create();
        Admin::create(['user_id' => $user->id, 'granted_at' => now()]);

        return $user;
    }

    private function makeAlumni(string $id): User
    {
        $user = User::factory()->create();
        Member::create([
            'user_id' => $user->id,
            'member_no' => 'M'.str_pad((string) $user->id, 7, '0', STR_PAD_LEFT),
            'joined_at' => now(),
        ]);
        AlumniProfile::create([
            'member_id' => $user->id,
            'alumni_id' => $id,
            'graduation_year' => 2024,
            'former_programme' => 'Computer Science',
        ]);

        return $user;
    }
}
