<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Penalty;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_shows_the_signed_in_member_and_real_activity(): void
    {
        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();
        Penalty::create([
            'member_id' => $user->id,
            'amount' => 10,
            'reason' => 'Late return',
            'type' => 'equipment',
            'status' => 'active',
        ]);

        $this->actingAs($user)->get(route('member.profile'))
            ->assertOk()
            ->assertSee('Demo Student')
            ->assertSee('24WMR00001')
            ->assertSee('Total bookings')
            ->assertSee('Upcoming bookings')
            ->assertSee('Penalties recorded')
            ->assertSee('Next booking')
            ->assertSee('Badminton')
            ->assertSee('Court 1')
            ->assertSee('Save changes')
            ->assertSee('Appearance')
            ->assertSee('<a href="'.route('payment.history').'" class="btn btn-secondary btn-sm ms-sm-auto">', false);
    }

    public function test_member_can_update_name_and_phone_without_changing_email_or_role(): void
    {
        $this->withoutVite();
        $user = User::factory()->create(['email' => 'member@example.com']);
        Member::create(['user_id' => $user->id, 'member_no' => 'M0000001', 'joined_at' => now()]);

        $this->actingAs($user)->patch(route('member.profile.update'), [
            'name' => 'Updated Member',
            'phone_number' => '+60 12-345 6789',
            'email' => 'different@example.com',
            'status' => 'suspended',
        ])->assertRedirect(route('member.profile'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Member',
            'email' => 'member@example.com',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('members', ['user_id' => $user->id, 'phone_number' => '+60 12-345 6789']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'Updated profile', 'reason' => 'Changed name and phone']);
        $this->get(route('member.profile'))->assertSee('Updated Member')->assertSee('+60 12-345 6789');
    }

    public function test_profile_update_validates_fields_and_requires_a_member_login(): void
    {
        $user = User::factory()->create();
        Member::create(['user_id' => $user->id, 'member_no' => 'M0000001', 'joined_at' => now()]);

        $this->patch(route('member.profile.update'), ['name' => 'Guest'])->assertRedirect(route('login'));
        $this->actingAs($user)->patch(route('member.profile.update'), [
            'name' => '',
            'phone_number' => str_repeat('1', 21),
        ])->assertSessionHasErrors(['name', 'phone_number']);
        $this->assertDatabaseCount('audit_logs', 0);
    }
}
