<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\EmailOtp;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class M1AuthPolishTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_register_details_show_each_error_under_its_field(): void
    {
        $this->verifiedRegistration('student@student.tarc.edu.my');

        $short = [
            'name' => 'Aisyah Rahman',
            'student_id' => '',
            'programme' => 'Software Engineering',
            'password' => 'short',
            'password_confirmation' => 'short',
        ];
        $this->from(route('register-details'))->post(route('register.complete'), $short)
            ->assertRedirect(route('register-details'))
            ->assertSessionHasErrors([
                'password' => 'Use at least 8 characters.',
                'student_id' => 'The student ID field is required.',
            ]);

        $this->from(route('register-details'))->followingRedirects()->post(route('register.complete'), $short)
            ->assertOk()
            ->assertSee('Check the fields marked below.')
            ->assertSee('<div id="password-error" class="invalid-feedback">Use at least 8 characters.</div>', false)
            ->assertSee('aria-describedby="password-requirements', false)
            ->assertSee('<div id="student-id-error" class="invalid-feedback">The student ID field is required.</div>', false);

        $this->from(route('register-details'))->post(route('register.complete'), [
            'name' => 'Aisyah Rahman',
            'student_id' => '24WMR00001',
            'programme' => 'Software Engineering',
            'password' => 'Password1234',
            'password_confirmation' => 'Password9999',
        ])->assertSessionHasErrors(['password_confirmation' => "Passwords don't match."]);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_register_email_and_code_errors_sit_under_their_fields(): void
    {
        User::factory()->create(['email' => 'used@example.com']);

        $this->from(route('register'))->post(route('register.send-code'), ['account_type' => 'public', 'email' => 'used@example.com'])
            ->assertSessionHasErrors(['email' => 'This email already has an account. Sign in instead.']);
        $this->from(route('register'))->followingRedirects()->post(route('register.send-code'), ['account_type' => 'public', 'email' => 'used@example.com'])
            ->assertSee('<div id="email-error" class="invalid-feedback">This email already has an account. Sign in instead.</div>', false);

        $this->withSession(['registration' => ['email' => 'new@example.com', 'type' => 'public', 'verified_at' => null]])
            ->from(route('register-otp'))->followingRedirects()->post(route('register.verify'), ['code' => '000000'])
            ->assertSee('<div id="code-error" class="invalid-feedback">The code is invalid or has expired. Request a new code.</div>', false);
    }

    public function test_wrong_password_shows_one_plain_message_under_email(): void
    {
        $this->member('member@example.com');

        $this->from(route('login'))->post(route('login.submit'), ['email' => 'member@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'Email or password is wrong. Check both and try again.']);

        $this->from(route('login'))->followingRedirects()->post(route('login.submit'), ['email' => 'member@example.com', 'password' => 'wrong'])
            ->assertSee('aria-describedby="email-error"', false)
            ->assertSee('<div id="email-error" class="invalid-feedback">Email or password is wrong. Check both and try again.</div>', false);
        $this->assertGuest();
    }

    public function test_suspended_member_sees_the_account_status_only_after_entering_the_correct_password(): void
    {
        $member = $this->member('member@example.com');
        $member->update(['status' => 'suspended']);

        $this->post(route('login.submit'), ['email' => $member->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'Email or password is wrong. Check both and try again.'])
            ->assertSessionDoesntHaveErrors('access');

        $this->from(route('login'))->followingRedirects()
            ->post(route('login.submit'), ['email' => $member->email, 'password' => 'Password1234'])
            ->assertOk()
            ->assertSee('Your account has been suspended. Contact an administrator for help.');
        $this->assertGuest();

        $member->update(['status' => 'active']);
        $this->post(route('login.submit'), ['email' => $member->email, 'password' => 'Password1234'])
            ->assertRedirect(route('home'));
    }

    public function test_revoked_admin_sees_an_access_message_only_after_entering_the_correct_password(): void
    {
        $user = User::factory()->create(['email' => 'admin@tarc.edu.my', 'password' => 'Password1234']);
        $admin = Admin::create(['user_id' => $user->id, 'granted_at' => now(), 'revoked_at' => now()]);

        $this->post(route('admin-login.submit'), ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'Email or password is wrong. Check both and try again.'])
            ->assertSessionDoesntHaveErrors('access');

        $this->from(route('admin-login'))->followingRedirects()
            ->post(route('admin-login.submit'), ['email' => $user->email, 'password' => 'Password1234'])
            ->assertOk()
            ->assertSee('Your admin access has been revoked. Contact a super admin for help.');
        $this->assertGuest();

        $admin->update(['revoked_at' => null]);
        $this->post(route('admin-login.submit'), ['email' => $user->email, 'password' => 'Password1234'])
            ->assertRedirect(route('admin-home'));
    }

    public function test_admin_login_with_a_member_account_points_to_member_sign_in(): void
    {
        $this->member('member@example.com');

        $this->from(route('admin-login'))->post(route('admin-login.submit'), ['email' => 'member@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'Email or password is wrong. Check both and try again.'])
            ->assertSessionDoesntHaveErrors('account');

        $this->from(route('admin-login'))->post(route('admin-login.submit'), ['email' => 'member@example.com', 'password' => 'Password1234'])
            ->assertSessionHasErrors(['account' => "This account isn't an admin. Use member sign in."]);
        $this->assertGuest();

        $this->from(route('admin-login'))->followingRedirects()->post(route('admin-login.submit'), ['email' => 'member@example.com', 'password' => 'Password1234'])
            ->assertSee("This account isn't an admin. Use member sign in.")
            ->assertSee('<a href="'.route('login').'">Member sign in</a>', false);
    }

    public function test_logout_says_you_signed_out(): void
    {
        $user = $this->member('member@example.com');

        $this->actingAs($user)->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', "You've signed out.");
        $this->get(route('login'))->assertSee('You&#039;ve signed out.', false);
    }

    public function test_password_reset_signs_out_other_browsers(): void
    {
        $user = $this->member('member@example.com');

        $this->actingAs($user)->get(route('home'))->assertOk();
        $oldBrowserHash = session('password_hash_web');
        $this->assertNotNull($oldBrowserHash);

        $this->post(route('logout'));
        $token = Str::random(64);
        EmailOtp::create(['email' => $user->email, 'code_hash' => Hash::make($token), 'expires_at' => now()->addHour()]);
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect(route('login'));

        $this->actingAs($user->fresh())->withSession(['password_hash_web' => $oldBrowserHash])
            ->get(route('home'))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'NewPassword123'])->assertRedirect(route('home'));
        $this->get(route('home'))->assertOk();
    }

    public function test_second_details_submit_goes_to_sign_in_instead_of_an_error(): void
    {
        $this->verifiedRegistration('guest@example.com', 'public');

        $raced = false;
        DB::listen(function ($query) use (&$raced): void {
            if (! $raced && str_starts_with($query->sql, 'select exists') && in_array('guest@example.com', $query->bindings, true)) {
                $raced = true;
                $this->member('guest@example.com');
            }
        });

        $this->post(route('register.complete'), [
            'name' => 'Guest Player',
            'password' => 'Password1234',
            'password_confirmation' => 'Password1234',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Your account is ready. Sign in.');

        $this->assertTrue($raced);
        $this->assertSame(1, User::where('email', 'guest@example.com')->count());
        $this->assertGuest();
    }

    public function test_user_detail_shows_reason_error_under_the_textarea(): void
    {
        $admin = $this->member('admin@tarc.edu.my');
        Admin::create(['user_id' => $admin->id, 'granted_at' => now()]);
        $member = $this->member('member@example.com');

        $this->actingAs($admin)->from(route('member.admin.user-detail', $member))
            ->post(route('member.admin.users.suspend', $member), ['reason' => 'no'])
            ->assertSessionHasErrors('reason');

        $this->from(route('member.admin.user-detail', $member))->followingRedirects()
            ->post(route('member.admin.users.suspend', $member), ['reason' => 'no'])
            ->assertOk()
            ->assertSee('aria-describedby="action-reason-error"', false)
            ->assertSee('<div id="action-reason-error" class="invalid-feedback">', false);
    }

    private function verifiedRegistration(string $email, string $type = 'tarumt'): void
    {
        $this->withSession(['registration' => ['email' => $email, 'type' => $type, 'verified_at' => now()->timestamp]]);
    }

    private function member(string $email): User
    {
        $user = User::factory()->create(['email' => $email, 'password' => 'Password1234']);
        Member::create(['user_id' => $user->id, 'member_no' => 'M'.str_pad((string) $user->id, 7, '0', STR_PAD_LEFT), 'joined_at' => now()]);

        return $user;
    }
}
