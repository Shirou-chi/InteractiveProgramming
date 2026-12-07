<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AlumniProfile;
use App\Models\AuditLog;
use App\Models\EmailOtp;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class M1AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
    }

    private function setKnownCode($email)
    {
        EmailOtp::where('email', $email)->update(['code_hash' => Hash::make('123456')]);
    }

    private function registerStudent()
    {
        return $this->from('/register')->post('/register', [
            'account_type' => 'tarumt',
            'name' => 'Ali Hassan',
            'email' => 'ali.hassan@student.tarc.edu.my',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
    }

    private function passwordStep($email = 'demo@student.tarc.edu.my', $password = 'password', $url = '/login')
    {
        return $this->from($url)->post($url, ['email' => $email, 'password' => $password]);
    }

    public function test_guest_cannot_post_to_an_admin_route_even_with_demo_fallback(): void
    {
        config(['auth.demo_fallback' => true]);
        Route::middleware(['web', 'admin'])->post('/admin/test-action', fn () => 'done');

        $this->assertNotNull(Admin::current());
        $this->post('/admin/test-action')->assertRedirect('/admin/login');
    }

    public function test_auth_pages_render_and_member_pages_need_login(): void
    {
        foreach (['/login', '/register', '/forgot-password', '/admin/login'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/profile')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/admin/login');
    }

    public function test_student_register_creates_pending_account_and_otp(): void
    {
        $this->registerStudent()->assertRedirect('/register/verify');

        $user = User::where('email', 'ali.hassan@student.tarc.edu.my')->first();
        $this->assertSame('pending', $user->status);
        $this->assertSame('M0002', $user->member->member_no);
        $this->assertSame('ali.hassan', $user->member->studentProfile->student_id);
        $this->assertSame(1, EmailOtp::where('email', $user->email)->count());
        $this->assertGuest();
    }

    public function test_tarumt_account_needs_a_tarumt_email(): void
    {
        $this->from('/register')->post('/register', [
            'account_type' => 'tarumt',
            'name' => 'Ali Hassan',
            'email' => 'ali@gmail.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'ali@gmail.com']);
    }

    public function test_alumni_register_creates_unverified_alumni_profile(): void
    {
        $alumni = [
            'account_type' => 'alumni',
            'name' => 'Daniel Wong',
            'email' => 'daniel.wong88@gmail.com',
            'alumni_id' => 'a19-04432',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $this->from('/register')->post('/register', ['alumni_id' => 'X123'] + $alumni)->assertSessionHasErrors('alumni_id');
        $this->from('/register')->post('/register', $alumni)->assertRedirect('/register/verify');

        $profile = User::where('email', 'daniel.wong88@gmail.com')->first()->member->alumniProfile;
        $this->assertSame('A19-04432', $profile->alumni_id);
        $this->assertSame(2019, $profile->graduation_year);
        $this->assertNull($profile->verified_at);

        User::where('email', 'daniel.wong88@gmail.com')->update(['status' => 'active']);
        $this->from('/register')->post('/register', ['email' => 'someone.else@gmail.com'] + $alumni)
            ->assertSessionHasErrors(['alumni_id' => 'This Alumni ID is already registered.']);
    }

    public function test_sixth_register_attempt_from_one_ip_is_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->from('/register')->post('/register', ['account_type' => 'public']);
        }

        $this->from('/register')->post('/register', ['account_type' => 'public'])
            ->assertSessionHasErrors(['email' => 'Too many sign-up attempts. Try again in 15 minutes.']);
    }

    public function test_pending_account_cannot_hold_an_alumni_id(): void
    {
        $alumni = [
            'account_type' => 'alumni',
            'name' => 'Daniel Wong',
            'alumni_id' => 'A19-04432',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $this->from('/register')->post('/register', ['email' => 'squatter@gmail.com'] + $alumni);
        $this->from('/register')->post('/register', ['email' => 'daniel.wong88@gmail.com'] + $alumni)->assertRedirect('/register/verify');

        $this->assertSame(1, AlumniProfile::where('alumni_id', 'A19-04432')->count());
        $this->assertSame('daniel.wong88@gmail.com', AlumniProfile::where('alumni_id', 'A19-04432')->first()->member->user->email);
    }

    public function test_re_register_in_another_session_does_not_change_the_account(): void
    {
        $this->registerStudent();
        $firstSession = session()->all();
        session()->flush();

        $this->from('/register')->post('/register', [
            'account_type' => 'public',
            'name' => 'Someone Else',
            'email' => 'ali.hassan@student.tarc.edu.my',
            'password' => 'other-password',
            'password_confirmation' => 'other-password',
        ])->assertRedirect('/register/verify');

        $user = User::where('email', 'ali.hassan@student.tarc.edu.my')->first();
        $this->assertSame('Ali Hassan', $user->name);
        $this->assertTrue(Hash::check('password123', $user->password));

        session()->flush();
        session()->put($firstSession);
        $this->setKnownCode('ali.hassan@student.tarc.edu.my');
        $this->post('/register/verify', ['digits' => str_split('123456')])->assertRedirect('/home');

        $user->refresh();
        $this->assertSame('active', $user->status);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertNotNull($user->member->studentProfile);
    }

    public function test_re_register_applies_new_details_after_the_code(): void
    {
        $this->registerStudent();
        $this->from('/register')->post('/register', [
            'account_type' => 'public',
            'name' => 'Ali New',
            'email' => 'ali.hassan@student.tarc.edu.my',
            'password' => 'other-password',
            'password_confirmation' => 'other-password',
        ]);
        $this->setKnownCode('ali.hassan@student.tarc.edu.my');

        $this->post('/register/verify', ['digits' => str_split('123456')])->assertRedirect('/home');

        $user = User::where('email', 'ali.hassan@student.tarc.edu.my')->first();
        $this->assertSame('Ali New', $user->name);
        $this->assertTrue(Hash::check('other-password', $user->password));
        $this->assertNull($user->member->studentProfile);
        $this->assertNotNull($user->member->publicProfile);
    }

    public function test_member_no_uses_the_highest_number(): void
    {
        foreach (['M9999', 'M10000'] as $memberNo) {
            $user = User::create(['name' => $memberNo, 'email' => strtolower($memberNo) . '@gmail.com', 'password' => 'password', 'status' => 'active']);
            Member::create(['user_id' => $user->id, 'member_no' => $memberNo, 'joined_at' => now()]);
        }

        $this->registerStudent();

        $this->assertSame('M10001', User::where('email', 'ali.hassan@student.tarc.edu.my')->first()->member->member_no);
    }

    public function test_pending_email_can_register_again(): void
    {
        $this->registerStudent();
        $this->registerStudent()->assertRedirect('/register/verify');

        $this->assertSame(1, User::where('email', 'ali.hassan@student.tarc.edu.my')->count());
    }

    public function test_right_register_code_activates_and_logs_in(): void
    {
        $this->registerStudent();
        $this->setKnownCode('ali.hassan@student.tarc.edu.my');

        $this->post('/register/verify', ['digits' => str_split('123456')])->assertRedirect('/home');

        $user = User::where('email', 'ali.hassan@student.tarc.edu.my')->first();
        $this->assertSame('active', $user->status);
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, EmailOtp::count());
    }

    public function test_code_is_locked_after_five_wrong_tries(): void
    {
        $this->registerStudent();
        $this->setKnownCode('ali.hassan@student.tarc.edu.my');

        for ($i = 0; $i < 5; $i++) {
            $this->from('/register/verify')->post('/register/verify', ['digits' => str_split('000000')])->assertSessionHasErrors('code');
        }

        $this->from('/register/verify')->post('/register/verify', ['digits' => str_split('123456')])
            ->assertSessionHasErrors(['code' => 'Too many wrong codes. Try again in 15 minutes.']);
        $this->assertGuest();
    }

    public function test_wrong_password_gives_generic_message_and_audit_row(): void
    {
        $this->passwordStep('demo@student.tarc.edu.my', 'wrong-password')
            ->assertSessionHasErrors(['email' => 'Invalid email or password']);

        $this->passwordStep('nobody@student.tarc.edu.my', 'wrong-password')
            ->assertSessionHasErrors(['email' => 'Invalid email or password']);

        $this->assertSame(1, AuditLog::where('action', 'login_failed')->count());
        $this->assertGuest();
    }

    public function test_sixth_login_attempt_is_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->passwordStep('demo@student.tarc.edu.my', 'wrong-password');
        }

        $this->passwordStep()->assertSessionHasErrors(['email' => 'Too many login attempts. Try again in 15 minutes.']);
        $this->assertSame(0, EmailOtp::count());
    }

    public function test_right_password_is_not_logged_in_until_code(): void
    {
        $this->passwordStep()->assertRedirect('/login/verify');

        $this->assertGuest();
        $this->assertSame(1, EmailOtp::where('email', 'demo@student.tarc.edu.my')->count());
        $this->get('/login/verify')->assertOk()->assertSee('Enter your sign-in code.');
    }

    public function test_right_code_logs_in_with_new_session_id(): void
    {
        $this->passwordStep();
        $this->setKnownCode('demo@student.tarc.edu.my');
        $before = session()->getId();

        $this->post('/login/verify', ['digits' => str_split('123456')])->assertRedirect('/home');

        $this->assertAuthenticatedAs(User::where('email', 'demo@student.tarc.edu.my')->first());
        $this->assertNotSame($before, session()->getId());
        $this->assertSame(1, AuditLog::where('action', 'login')->count());
    }

    public function test_register_code_does_not_work_in_login_flow(): void
    {
        $this->registerStudent();
        $this->setKnownCode('ali.hassan@student.tarc.edu.my');

        $this->post('/login/verify', ['digits' => str_split('123456')])->assertRedirect('/login');

        $this->assertGuest();
        $this->assertSame(1, EmailOtp::count());
    }

    public function test_suspended_user_is_blocked(): void
    {
        User::where('email', 'demo@student.tarc.edu.my')->update(['status' => 'suspended']);

        $this->passwordStep()->assertSessionHasErrors(['email' => 'Your account is suspended']);
        $this->assertSame(0, EmailOtp::count());
    }

    public function test_user_suspended_before_the_code_is_not_logged_in(): void
    {
        $this->passwordStep();
        $this->setKnownCode('demo@student.tarc.edu.my');
        User::where('email', 'demo@student.tarc.edu.my')->update(['status' => 'suspended']);

        $this->post('/login/verify', ['digits' => str_split('123456')])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Your account is suspended']);
        $this->assertGuest();
    }

    public function test_suspended_user_loses_access_after_login(): void
    {
        $this->from('/login')->post('/login', ['email' => 'demo@student.tarc.edu.my', 'password' => 'password', 'remember' => '1']);
        $this->setKnownCode('demo@student.tarc.edu.my');
        $this->post('/login/verify', ['digits' => str_split('123456')]);
        $this->assertAuthenticated();
        $this->assertNotNull(User::where('email', 'demo@student.tarc.edu.my')->value('remember_token'));

        User::where('email', 'demo@student.tarc.edu.my')->update(['status' => 'suspended']);
        Auth::forgetGuards();

        $this->get('/profile')->assertRedirect('/login')->assertSessionHasErrors(['email' => 'Your account is suspended']);
        $this->assertGuest();
    }

    public function test_suspended_admin_is_kept_out_of_admin_pages(): void
    {
        $admin = User::where('email', 'admin@tarc.edu.my')->first();
        $admin->update(['status' => 'suspended']);

        $this->actingAs($admin)->get('/admin/users')->assertRedirect('/admin/login');
    }

    public function test_forgot_password_keeps_a_pending_login_code(): void
    {
        $this->passwordStep();
        $this->setKnownCode('demo@student.tarc.edu.my');

        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'demo@student.tarc.edu.my']);
        $this->assertSame(2, EmailOtp::where('email', 'demo@student.tarc.edu.my')->count());

        $this->post('/login/verify', ['digits' => str_split('123456')])->assertRedirect('/home');
        $this->assertAuthenticated();
        $this->assertSame(1, EmailOtp::where('email', 'demo@student.tarc.edu.my')->count());
    }

    public function test_admin_login_needs_an_active_admin_row(): void
    {
        $this->passwordStep('demo@student.tarc.edu.my', 'password', '/admin/login')
            ->assertSessionHasErrors(['email' => 'This account has no admin access.']);

        $this->passwordStep('admin@tarc.edu.my', 'password', '/login')
            ->assertSessionHasErrors(['email' => 'Admin accounts sign in on the admin page.']);

        $this->passwordStep('admin@tarc.edu.my', 'password', '/admin/login')->assertRedirect('/login/verify');
        $this->setKnownCode('admin@tarc.edu.my');
        $this->post('/login/verify', ['digits' => str_split('123456')])->assertRedirect('/admin');

        $this->get('/admin/users')->assertOk();

        Admin::query()->update(['revoked_at' => now()]);
        Auth::forgetGuards();
        $this->get('/admin/users')->assertRedirect('/admin/login');
    }

    public function test_logout_ends_the_session(): void
    {
        $user = User::where('email', 'demo@student.tarc.edu.my')->first();
        $this->actingAs($user)->withSession(['cart' => 'x']);
        $this->get('/profile')->assertSee('action="' . route('logout') . '"', false);

        $this->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
        $this->assertFalse(session()->has('cart'));
    }

    public function test_forgot_and_reset_password(): void
    {
        $message = 'If that email has an account, we sent a reset link.';

        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nobody@gmail.com'])->assertSessionHas('status', $message);
        $this->assertSame(0, EmailOtp::count());

        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'demo@student.tarc.edu.my'])->assertSessionHas('status', $message);
        $token = str_repeat('a', 64);
        EmailOtp::where('email', 'demo@student.tarc.edu.my')->update(['code_hash' => Hash::make($token)]);

        $this->get('/reset-password/' . $token . '?email=demo@student.tarc.edu.my')->assertOk();

        $reset = [
            'token' => $token,
            'email' => 'demo@student.tarc.edu.my',
            'password' => 'brand-new-pass',
            'password_confirmation' => 'brand-new-pass',
        ];

        $this->post('/reset-password', $reset)->assertRedirect('/login');
        $this->assertTrue(Hash::check('brand-new-pass', User::where('email', 'demo@student.tarc.edu.my')->value('password')));
        $this->assertSame(0, EmailOtp::count());

        $this->from('/reset-password/' . $token)->post('/reset-password', $reset)->assertSessionHasErrors('email');
    }

    public function test_forgot_password_is_throttled(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->from('/forgot-password')->post('/forgot-password', ['email' => 'demo@student.tarc.edu.my']);
        }

        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'demo@student.tarc.edu.my'])
            ->assertSessionHasErrors('email');
    }

    public function test_member_current_uses_login_then_demo_fallback(): void
    {
        $this->registerStudent();
        $this->setKnownCode('ali.hassan@student.tarc.edu.my');
        $this->post('/register/verify', ['digits' => str_split('123456')]);

        $this->assertSame('ali.hassan@student.tarc.edu.my', Member::current()->user->email);
        $this->assertNull(Admin::current());

        Auth::logout();
        $this->assertSame('demo@student.tarc.edu.my', Member::current()->user->email);
        $this->assertSame('admin@tarc.edu.my', Admin::current()->user->email);

        config(['auth.demo_fallback' => false]);
        $this->assertNull(Member::current());
        $this->assertNull(Admin::current());
    }
}
