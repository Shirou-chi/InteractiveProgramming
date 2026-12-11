<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace Tests\Feature;

use App\Mail\BasicMail;
use App\Models\Admin;
use App\Models\EmailOtp;
use App\Models\Member;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class M1PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private $message = 'If that email has an account, we sent a reset link.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Mail::fake();
    }

    public function test_member_can_reset_password_with_the_emailed_link_once(): void
    {
        $user = $this->member('aisyah@example.com');

        $token = $this->requestLink('Aisyah@Example.com ');
        $this->assertSame(64, strlen($token));
        $this->assertSame(1, EmailOtp::where('email', 'aisyah@example.com')->count());

        $this->get(route('password.reset', ['token' => $token, 'email' => 'aisyah@example.com']))
            ->assertOk()
            ->assertSee('Choose a new password for aisyah@example.com.');

        $this->resetWith($token)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Password changed. You can sign in now.');

        $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
        $this->assertSame(0, EmailOtp::count());

        $this->post(route('login.submit'), ['email' => 'aisyah@example.com', 'password' => 'NewPassword123'])->assertRedirect(route('home'));
        $this->post(route('logout'));

        $this->resetWith($token, 'OtherPassword123')->assertSessionHasErrors('token');
        $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
    }

    public function test_admin_can_ask_for_a_reset_link(): void
    {
        $user = User::factory()->create(['email' => 'admin@tarc.edu.my']);
        Admin::create(['user_id' => $user->id, 'granted_at' => now()]);

        $this->requestLink('admin@tarc.edu.my');

        $this->assertSame(1, EmailOtp::where('email', 'admin@tarc.edu.my')->count());
    }

    public function test_unknown_suspended_and_roleless_emails_get_the_same_message_and_no_link(): void
    {
        $this->member('suspended@example.com')->update(['status' => 'suspended']);
        User::factory()->create(['email' => 'norole@example.com']);

        foreach (['nobody@example.com', 'suspended@example.com', 'norole@example.com'] as $email) {
            $this->from(route('forgot-password'))->post(route('password.email'), ['email' => $email])
                ->assertRedirect(route('forgot-password'))
                ->assertSessionHas('status', $this->message);
        }

        $this->assertSame(0, EmailOtp::count());
        Mail::assertNothingSent();
    }

    public function test_new_request_keeps_other_live_rows_and_removes_only_expired_ones(): void
    {
        $this->member('aisyah@example.com');
        $live = EmailOtp::create(['email' => 'aisyah@example.com', 'code_hash' => Hash::make('123456'), 'expires_at' => now()->addMinutes(5)]);
        $expired = EmailOtp::create(['email' => 'aisyah@example.com', 'code_hash' => Hash::make('654321'), 'expires_at' => now()->subMinute()]);

        $first = $this->requestLink('aisyah@example.com');
        Mail::fake();
        $second = $this->requestLink('aisyah@example.com');

        $this->assertNotNull($live->fresh());
        $this->assertNull($expired->fresh());
        $this->assertSame(3, EmailOtp::where('email', 'aisyah@example.com')->count());

        $this->resetWith($first)->assertRedirect(route('login'));
        $this->assertSame(0, EmailOtp::where('email', 'aisyah@example.com')->count());
    }

    public function test_older_reset_links_stop_working_after_a_reset(): void
    {
        $user = $this->member('aisyah@example.com');
        $tokenA = $this->requestLink('aisyah@example.com');
        Mail::fake();
        $tokenB = $this->requestLink('aisyah@example.com');

        $this->resetWith($tokenA)->assertRedirect(route('login'));
        $this->resetWith($tokenB, 'Another12345')->assertSessionHasErrors('token');

        $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
        $this->assertSame(0, EmailOtp::count());
    }

    public function test_reset_link_work_runs_after_the_response_for_every_email(): void
    {
        $deferred = new class extends DeferredCallbackCollection
        {
            public function invokeWhen(?Closure $when = null): void
            {
            }
        };
        $this->app->instance(DeferredCallbackCollection::class, $deferred);
        $this->member('aisyah@example.com');

        foreach (['aisyah@example.com', 'nobody@example.com'] as $email) {
            $this->from(route('forgot-password'))->post(route('password.email'), ['email' => $email])
                ->assertRedirect(route('forgot-password'))
                ->assertSessionHas('status', $this->message);
        }

        $this->assertCount(2, $deferred);
        $this->assertSame(0, EmailOtp::count());
        Mail::assertNothingSent();
    }

    public function test_expired_link_is_rejected(): void
    {
        $user = $this->member('aisyah@example.com');
        $token = $this->requestLink('aisyah@example.com');

        $this->travel(61)->minutes();

        $this->resetWith($token)->assertSessionHasErrors('token');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_wrong_token_and_a_six_digit_code_are_rejected(): void
    {
        $user = $this->member('aisyah@example.com');
        EmailOtp::create(['email' => 'aisyah@example.com', 'code_hash' => Hash::make('123456'), 'expires_at' => now()->addMinutes(10)]);
        $token = $this->requestLink('aisyah@example.com');

        $this->resetWith('123456')->assertSessionHasErrors('token');
        $this->resetWith(Str::random(64))->assertSessionHasErrors('token');
        $this->resetWith($token . 'x')->assertSessionHasErrors('token');
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'other@example.com',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertSessionHasErrors('token');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->assertSame(2, EmailOtp::count());
    }

    public function test_weak_password_is_rejected_and_the_link_still_works(): void
    {
        $this->member('aisyah@example.com');
        $token = $this->requestLink('aisyah@example.com');

        $this->resetWith($token, 'short1')->assertSessionHasErrors('password');
        $this->resetWith($token, 'onlyletterspassword')->assertSessionHasErrors('password');

        $this->resetWith($token)->assertRedirect(route('login'));
    }

    public function test_registration_code_check_does_not_accept_a_reset_token(): void
    {
        $this->member('aisyah@example.com');
        $token = $this->requestLink('aisyah@example.com');

        $this->withSession(['registration' => ['email' => 'aisyah@example.com', 'type' => 'public', 'verified_at' => null]])
            ->post(route('register.verify'), ['code' => $token])
            ->assertSessionHasErrors('code');

        $this->assertSame(1, EmailOtp::count());
    }

    public function test_forgot_password_does_not_break_a_pending_registration_code(): void
    {
        $this->post(route('register.send-code'), ['account_type' => 'public', 'email' => 'new@example.com'])->assertRedirect(route('register-otp'));

        $code = null;
        Mail::assertSent(BasicMail::class, function (BasicMail $mail) use (&$code): bool {
            preg_match('/\d{6}/', $mail->messageText, $match);
            $code = $match[0];

            return true;
        });

        $this->post(route('password.email'), ['email' => 'new@example.com'])->assertSessionHas('status', $this->message);
        $this->assertSame(1, EmailOtp::where('email', 'new@example.com')->count());

        $this->post(route('register.verify'), ['code' => $code])->assertRedirect(route('register-details'));
    }

    public function test_forgot_and_reset_requests_are_rate_limited(): void
    {
        $this->member('aisyah@example.com');

        for ($i = 1; $i <= 3; $i++) {
            $this->post(route('password.email'), ['email' => 'aisyah@example.com'])->assertSessionHas('status', $this->message);
        }

        $this->post(route('password.email'), ['email' => 'aisyah@example.com'])->assertTooManyRequests();

        for ($i = 1; $i <= 5; $i++) {
            $this->resetWith(Str::random(64))->assertSessionHasErrors('token');
        }

        $this->resetWith(Str::random(64))->assertTooManyRequests();
    }

    public function test_reset_limit_is_per_email_so_one_email_cannot_lock_out_another(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->resetWith(Str::random(64))->assertSessionHasErrors('token');
        }

        $this->resetWith(Str::random(64))->assertTooManyRequests();

        $this->post(route('password.update'), [
            'token' => Str::random(64),
            'email' => 'farid@example.com',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertSessionHasErrors('token');
    }

    public function test_forgot_password_keeps_the_typed_email(): void
    {
        $this->from(route('forgot-password'))->followingRedirects()
            ->post(route('password.email'), ['email' => 'aisyah@example.com'])
            ->assertSee('value="aisyah@example.com"', false)
            ->assertSee($this->message);
    }

    public function test_signed_in_member_cannot_open_reset_pages(): void
    {
        $user = $this->member('aisyah@example.com');

        $this->actingAs($user)->get(route('forgot-password'))->assertRedirect();
        $this->actingAs($user)->post(route('password.email'), ['email' => 'aisyah@example.com'])->assertRedirect();
        $this->assertSame(0, EmailOtp::count());
    }

    public function test_reset_pages_render_for_guests(): void
    {
        $this->get(route('forgot-password'))->assertOk()->assertSee('Send reset link');
        $this->get(route('login'))->assertOk()->assertSee('Forgot password?');
    }

    private function requestLink($email): string
    {
        $this->from(route('forgot-password'))->post(route('password.email'), ['email' => $email])
            ->assertRedirect(route('forgot-password'))
            ->assertSessionHas('status', $this->message);

        $url = null;
        Mail::assertSent(BasicMail::class, function (BasicMail $mail) use (&$url): bool {
            $url = $mail->buttonUrl;

            return true;
        });

        $this->assertStringContainsString('/reset-password/', $url);

        return Str::before(Str::after($url, '/reset-password/'), '?');
    }

    private function resetWith($token, $password = 'NewPassword123')
    {
        return $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'aisyah@example.com',
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }

    private function member($email): User
    {
        $user = User::factory()->create(['email' => $email]);
        Member::create(['user_id' => $user->id, 'member_no' => 'M' . str_pad((string) $user->id, 7, '0', STR_PAD_LEFT), 'joined_at' => now()]);

        return $user;
    }
}
