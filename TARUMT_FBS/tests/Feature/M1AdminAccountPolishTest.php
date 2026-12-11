<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace Tests\Feature;

use App\Mail\BasicMail;
use App\Models\Admin;
use App\Models\EmailOtp;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class M1AdminAccountPolishTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Mail::fake();
    }

    public function test_email_change_needs_confirmation_and_tells_the_old_address(): void
    {
        $super = $this->admin('super@tarc.edu.my', Admin::ROLE_SUPER_ADMIN);
        $facility = $this->admin('yong@tarc.edu.my');
        $url = route('member.admin.admins.update', $facility);

        $this->actingAs($super->user)->put($url, ['name' => 'Yong Qin', 'email' => 'new@tarc.edu.my'])
            ->assertSessionHasErrorsIn('editAdmin', ['email' => "Emails don't match. Type the new email again to confirm it."]);
        $this->put($url, ['name' => 'Yong Qin', 'email' => 'new@tarc.edu.my', 'email_confirmation' => 'other@tarc.edu.my'])
            ->assertSessionHasErrorsIn('editAdmin', 'email');
        $this->assertSame('yong@tarc.edu.my', $facility->user->fresh()->email);
        Mail::assertNothingSent();

        $this->put($url, ['name' => 'Yong Qin', 'email' => 'New@tarc.edu.my ', 'email_confirmation' => ' new@TARC.edu.my'])
            ->assertRedirect(route('member.admin.admins'))
            ->assertSessionHas('status', 'Updated details for Yong Qin.');

        $this->assertSame('new@tarc.edu.my', $facility->user->fresh()->email);
        Mail::assertSent(BasicMail::class, fn (BasicMail $mail): bool => $mail->hasTo('yong@tarc.edu.my')
            && str_contains($mail->messageText, 'changed to new@tarc.edu.my')
            && str_contains($mail->messageText, 'contact a super admin'));
        Mail::assertSent(BasicMail::class, 1);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Updated facility admin', 'reason' => 'Changed email from yong@tarc.edu.my to new@tarc.edu.my']);

        $this->put($url, ['name' => 'Yong Qin Tan', 'email' => 'new@tarc.edu.my'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('audit_logs', ['reason' => 'Changed name']);
        Mail::assertSent(BasicMail::class, 1);

        $this->put($url, ['name' => 'Yong Qin', 'email' => 'last@tarc.edu.my', 'email_confirmation' => 'last@tarc.edu.my']);
        $this->assertDatabaseHas('audit_logs', ['reason' => 'Changed name and email from new@tarc.edu.my to last@tarc.edu.my']);
    }

    public function test_forgot_password_reset_clears_must_change_password(): void
    {
        $admin = $this->admin('yong@tarc.edu.my');
        $admin->update(['must_change_password' => true]);
        $token = Str::random(64);
        EmailOtp::create(['email' => 'yong@tarc.edu.my', 'code_hash' => Hash::make($token), 'expires_at' => now()->addMinutes(60)]);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'yong@tarc.edu.my',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect(route('login'));

        $this->assertFalse($admin->fresh()->must_change_password);
    }

    public function test_facility_admin_gets_a_friendly_403_page_on_admins(): void
    {
        $facility = $this->admin('yong@tarc.edu.my');

        $this->actingAs($facility->user)->get(route('member.admin.admins'))
            ->assertForbidden()
            ->assertSee("You can't open this page", false)
            ->assertSee('Your account doesn&#039;t have access to this page.', false)
            ->assertDontSee('This action is unauthorized.')
            ->assertSee('href="'.route('admin-home').'"', false)
            ->assertSee('Sign out');
    }

    public function test_failed_edit_does_not_fill_the_create_form(): void
    {
        $super = $this->admin('super@tarc.edu.my', Admin::ROLE_SUPER_ADMIN);
        $facility = $this->admin('yong@tarc.edu.my');

        $page = $this->actingAs($super->user)->from(route('member.admin.admins'))->followingRedirects()
            ->put(route('member.admin.admins.update', $facility), ['editing_admin' => $facility->user_id, 'name' => 'Edited Name', 'email' => 'super@tarc.edu.my', 'email_confirmation' => 'super@tarc.edu.my'])
            ->assertOk()
            ->assertSee('id="admin-'.$facility->user_id.'-email-error"', false);
        $this->assertSame(1, substr_count($page->getContent(), 'value="Edited Name"'));

        $this->from(route('member.admin.admins'))->followingRedirects()
            ->post(route('member.admin.admins.store'), ['name' => 'New Admin', 'email' => 'new@tarc.edu.my', 'password' => 'Password1234', 'password_confirmation' => 'Password9999'])
            ->assertSee('value="New Admin"', false)
            ->assertSee('<div id="admin-password-confirmation-error" class="invalid-feedback">Passwords don&#039;t match.</div>', false);
    }

    public function test_admin_logout_goes_to_admin_sign_in(): void
    {
        $admin = $this->admin('yong@tarc.edu.my');
        $this->actingAs($admin->user)->post(route('logout'))
            ->assertRedirect(route('admin-login'))
            ->assertSessionHas('status', "You've signed out.");

        $member = User::factory()->create();
        Member::create(['user_id' => $member->id, 'member_no' => 'M0000001', 'joined_at' => now()]);
        $this->actingAs($member)->post(route('logout'))->assertRedirect(route('login'));
    }

    public function test_mismatch_error_sits_on_the_confirm_field_and_length_error_stays(): void
    {
        $super = $this->admin('super@tarc.edu.my', Admin::ROLE_SUPER_ADMIN);
        $facility = $this->admin('yong@tarc.edu.my');

        $this->actingAs($super->user)->put(route('member.admin.admins.password.update', $facility), [
            'editing_admin' => $facility->user_id,
            'password' => 'Short1',
            'password_confirmation' => 'Other1',
        ])->assertSessionHasErrorsIn('resetPassword', [
            'password' => 'Use at least 8 characters.',
            'password_confirmation' => "Passwords don't match.",
        ]);
    }

    public function test_password_up_to_64_characters_is_accepted(): void
    {
        config(['mail.default' => 'array']);
        $super = $this->admin('super@tarc.edu.my', Admin::ROLE_SUPER_ADMIN);
        $thirty = 'A'.str_repeat('b', 29);
        $tooLong = 'A'.str_repeat('b', 64);

        $this->actingAs($super->user)->post(route('member.admin.admins.store'), ['name' => 'Thirty', 'email' => 'thirty@tarc.edu.my', 'password' => $thirty, 'password_confirmation' => $thirty])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Created facility admin Thirty. The temporary password email was recorded locally, not delivered to an inbox. They must change it after signing in.');
        $this->assertTrue(Hash::check($thirty, User::where('email', 'thirty@tarc.edu.my')->firstOrFail()->password));

        $this->post(route('member.admin.admins.store'), ['name' => 'Too Long', 'email' => 'long@tarc.edu.my', 'password' => $tooLong, 'password_confirmation' => $tooLong])
            ->assertSessionHasErrorsIn('createAdmin', ['password' => 'Use no more than 64 characters.']);
        $this->assertDatabaseMissing('users', ['email' => 'long@tarc.edu.my']);
    }

    private function admin($email, $role = Admin::ROLE_FACILITY_ADMIN): Admin
    {
        $user = User::factory()->create(['email' => $email, 'name' => 'Yong Qin']);

        return Admin::create(['user_id' => $user->id, 'role' => $role, 'granted_at' => now(), 'must_change_password' => false]);
    }
}
