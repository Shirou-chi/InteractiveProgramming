<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace Tests\Feature;

use App\Mail\BasicMail;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class M1AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_login_is_limited_per_email_even_from_different_ips(): void
    {
        $user = User::factory()->create(['email' => 'member@example.com', 'password' => 'Password1234']);
        Member::query()->create(['user_id' => $user->id, 'member_no' => 'M000001', 'joined_at' => now()]);

        for ($i = 1; $i <= 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.$i])
                ->post(route('login.submit'), ['email' => $user->email, 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->post(route('login.submit'), ['email' => $user->email, 'password' => 'wrong'])
            ->assertTooManyRequests();
    }

    public function test_code_guesses_are_limited_per_email_even_from_different_ips(): void
    {
        $this->startRegistration('guest@example.com');

        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.$i])
                ->post(route('register.verify'), ['code' => '000000'])
                ->assertSessionHasErrors('code');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->post(route('register.verify'), ['code' => '000000'])
            ->assertTooManyRequests();
    }

    public function test_sending_codes_is_limited_per_email_even_from_different_ips(): void
    {
        Mail::fake();

        for ($i = 1; $i <= 3; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.$i])
                ->post(route('register.send-code'), ['account_type' => 'public', 'email' => 'guest@example.com'])
                ->assertRedirect(route('register-otp'));
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->post(route('register.send-code'), ['account_type' => 'public', 'email' => 'guest@example.com'])
            ->assertTooManyRequests();
    }

    public function test_failed_code_email_shows_an_error_and_removes_the_code(): void
    {
        Mail::shouldReceive('to')->andThrow(new \Exception('SMTP down'));

        $this->from(route('register'))
            ->post(route('register.send-code'), ['account_type' => 'public', 'email' => 'guest@example.com'])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email' => "We couldn't send the code. Try again."]);

        $this->assertDatabaseCount('email_otps', 0);
        $this->assertNull(session('registration'));
    }

    public function test_failed_resend_shows_an_error_and_keeps_the_old_code_working(): void
    {
        $oldCode = $this->startRegistration('guest@example.com');
        $this->travel(61)->seconds();
        Mail::shouldReceive('to')->andThrow(new \Exception('SMTP down'));

        $this->from(route('register-otp'))
            ->post(route('register.resend'))
            ->assertRedirect(route('register-otp'))
            ->assertSessionHasErrors(['code' => "We couldn't send the code. Try again."]);

        $this->assertDatabaseCount('email_otps', 1);
        $this->post(route('register.verify'), ['code' => $oldCode])->assertRedirect(route('register-details'));
    }

    public function test_mistakes_on_the_details_form_do_not_lock_the_email(): void
    {
        $code = $this->startRegistration('guest@example.com');
        $this->post(route('register.verify'), ['code' => $code])->assertRedirect(route('register-details'));

        for ($i = 1; $i <= 4; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.$i])
                ->post(route('register.complete'), ['name' => 'Guest', 'password' => 'short', 'password_confirmation' => 'short'])
                ->assertSessionHasErrors('password');
        }
    }

    public function test_session_id_changes_after_a_correct_code(): void
    {
        $code = $this->startRegistration('guest@example.com');
        $oldId = session()->getId();

        $this->withCookie(config('session.cookie'), $oldId)
            ->post(route('register.verify'), ['code' => $code])
            ->assertRedirect(route('register-details'));

        $this->assertNotSame($oldId, session()->getId());
    }

    public function test_guests_go_to_the_right_login_page(): void
    {
        $this->get(route('admin-home'))->assertRedirect(route('admin-login'));
        $this->get(route('member.admin.users'))->assertRedirect(route('admin-login'));
        $this->get(route('home'))->assertRedirect(route('login'));
        $this->get(route('member.profile'))->assertRedirect(route('login'));
    }

    private function startRegistration(string $email): string
    {
        Mail::fake();

        $this->post(route('register.send-code'), [
            'account_type' => 'public',
            'email' => $email,
        ])->assertRedirect(route('register-otp'));

        $code = null;
        Mail::assertSent(BasicMail::class, function (BasicMail $mail) use (&$code): bool {
            preg_match('/\d{6}/', $mail->messageText, $match);
            $code = $match[0];

            return true;
        });

        return $code;
    }
}
