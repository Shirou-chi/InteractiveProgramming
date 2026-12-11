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
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_student_can_verify_email_register_and_sign_in(): void
    {
        $this->withoutVite();
        $code = $this->startRegistration('tarumt', 'student@student.tarc.edu.my');

        $this->post(route('register.verify'), ['code' => $code])->assertRedirect(route('register-details'));
        $this->post(route('register.complete'), [
            'name' => 'Aisyah Rahman',
            'student_id' => '24WMR00001',
            'programme' => 'Software Engineering',
            'password' => 'Password1234',
            'password_confirmation' => 'Password1234',
        ])->assertRedirect(route('home'));

        $user = User::query()->where('email', 'student@student.tarc.edu.my')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('Password1234', $user->password));
        $this->assertSame('24WMR00001', $user->member->studentProfile->student_id);
        $this->assertDatabaseMissing('email_otps', ['email' => $user->email]);
        $this->get(route('home'))->assertOk()->assertSee('Aisyah Rahman');

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post(route('login.submit'), [
            'email' => 'student@student.tarc.edu.my',
            'password' => 'Password1234',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_staff_alumni_and_public_accounts_get_their_correct_profiles(): void
    {
        $cases = [
            ['tarumt', 'staff@tarc.edu.my', ['staff_id' => 'S123', 'department' => 'Sports Office'], 'staffProfile'],
            ['alumni', 'alumni@example.com', ['alumni_id' => 'A19-04432', 'graduation_year' => 2019, 'former_programme' => 'Accounting'], 'alumniProfile'],
            ['public', 'guest@example.com', [], 'publicProfile'],
        ];

        foreach ($cases as [$type, $email, $profile, $relation]) {
            $code = $this->startRegistration($type, $email);
            $this->post(route('register.verify'), ['code' => $code])->assertRedirect(route('register-details'));
            $this->post(route('register.complete'), array_merge([
                'name' => 'Test Member',
                'password' => 'Password1234',
                'password_confirmation' => 'Password1234',
            ], $profile))->assertRedirect(route('home'));

            $user = User::query()->where('email', $email)->firstOrFail();
            $this->assertNotNull($user->member->{$relation});
            $this->post(route('logout'))->assertRedirect(route('login'));
        }
    }

    public function test_registration_rejects_wrong_campus_domain_and_duplicate_email(): void
    {
        $this->post(route('register.send-code'), [
            'account_type' => 'tarumt',
            'email' => 'someone@example.com',
        ])->assertSessionHasErrors('email');

        User::factory()->create(['email' => 'used@example.com']);
        $this->post(route('register.send-code'), [
            'account_type' => 'public',
            'email' => 'used@example.com',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('email_otps', 0);
    }

    public function test_student_details_must_be_complete_before_an_account_is_created(): void
    {
        $code = $this->startRegistration('tarumt', 'student@student.tarc.edu.my');
        $this->post(route('register.verify'), ['code' => $code])->assertRedirect(route('register-details'));

        $this->post(route('register.complete'), [
            'name' => 'Aisyah Rahman',
            'password' => 'Password1234',
            'password_confirmation' => 'Password1234',
        ])->assertSessionHasErrors(['student_id', 'programme']);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_wrong_and_expired_codes_cannot_complete_registration(): void
    {
        $code = $this->startRegistration('public', 'guest@example.com');

        $this->post(route('register.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        EmailOtp::query()->where('email', 'guest@example.com')->update(['expires_at' => now()->subMinute()]);
        $this->post(route('register.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->post(route('register.complete'), [
            'name' => 'Guest',
            'password' => 'Password1234',
            'password_confirmation' => 'Password1234',
        ])->assertRedirect(route('register'));

        $this->assertDatabaseCount('users', 0);
    }

    public function test_resending_a_code_invalidates_the_previous_code(): void
    {
        $oldCode = $this->startRegistration('public', 'guest@example.com');

        $this->from(route('register-otp'))
            ->post(route('register.resend'))
            ->assertRedirect(route('register-otp'))
            ->assertSessionHasErrors('resend');

        $this->travel(61)->seconds();
        $this->post(route('register.resend'))->assertRedirect(route('register-otp'));

        $newCode = null;
        Mail::assertSent(BasicMail::class, function (BasicMail $mail) use (&$newCode, $oldCode): bool {
            preg_match('/\d{6}/', $mail->messageText, $match);

            if ($match[0] !== $oldCode) {
                $newCode = $match[0];
            }

            return true;
        });

        $this->assertIsString($newCode);
        $this->assertDatabaseCount('email_otps', 1);
        $this->post(route('register.verify'), ['code' => $oldCode])->assertSessionHasErrors('code');
        $this->post(route('register.verify'), ['code' => $newCode])->assertRedirect(route('register-details'));
    }

    public function test_member_login_rejects_bad_password_and_admin_only_account(): void
    {
        $memberUser = User::factory()->create(['email' => 'member@example.com', 'password' => 'Password1234']);
        Member::query()->create(['user_id' => $memberUser->id, 'member_no' => 'M000001', 'joined_at' => now()]);
        $adminUser = User::factory()->create(['email' => 'admin@tarc.edu.my', 'password' => 'Password1234']);
        Admin::query()->create(['user_id' => $adminUser->id, 'granted_at' => now()]);

        $this->get(route('home'))->assertRedirect(route('login'));
        $this->get(route('member.admin.users'))->assertRedirect(route('admin-login'));
        $this->post(route('login.submit'), ['email' => $memberUser->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->post(route('login.submit'), ['email' => $adminUser->email, 'password' => 'Password1234'])
            ->assertSessionHasErrors(['account' => 'This is an admin account. Use admin sign in.']);
        $this->assertGuest();

        $this->actingAs($memberUser)->get(route('member.admin.users'))->assertForbidden();
        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('admin-login.submit'), ['email' => $adminUser->email, 'password' => 'Password1234'])
            ->assertRedirect(route('admin-home'));
        $this->get(route('admin-home'))->assertOk();
        $this->post(route('logout'))->assertRedirect(route('admin-login'));
        $this->get(route('admin-home'))->assertRedirect(route('admin-login'));
    }

    private function startRegistration(string $type, string $email): string
    {
        Mail::fake();

        $this->post(route('register.send-code'), [
            'account_type' => $type,
            'email' => $email,
        ])->assertRedirect(route('register-otp'));

        $code = null;
        Mail::assertSent(BasicMail::class, function (BasicMail $mail) use (&$code): bool {
            preg_match('/\d{6}/', $mail->messageText, $match);
            $code = $match[0];

            return true;
        });

        $this->assertIsString($code);

        return $code;
    }
}
