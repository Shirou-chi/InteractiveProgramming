<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace Tests\Feature;

use App\Mail\BasicMail;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\Notification;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Observers\NotificationCenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Tests\TestCase;

class M1NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Mail::fake();
    }

    public function test_send_creates_in_app_row_and_audit_row(): void
    {
        $user = $this->member();

        NotificationCenter::send($user, 'booking_reminder', 'Badminton Court 2 in 2 hours');

        $this->assertDatabaseHas('notifications', ['user_id' => $user->id, 'type' => 'booking_reminder', 'message' => 'Badminton Court 2 in 2 hours', 'read_at' => null]);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'Sent notification', 'target' => 'Member #' . $user->id, 'reason' => 'Booking reminders']);
        Mail::assertNothingSent();
    }

    public function test_email_is_sent_only_when_the_preference_is_on(): void
    {
        $user = $this->member();
        NotificationPreference::create(['user_id' => $user->id, 'type' => 'event_decision', 'send_email' => true]);
        NotificationPreference::create(['user_id' => $user->id, 'type' => 'open_match', 'send_email' => false]);

        NotificationCenter::send($user, 'open_match', 'Lim Wei Jie joined your open match');
        Mail::assertNothingSent();

        NotificationCenter::send($user, 'event_decision', 'Event request approved', 'http://localhost/events');
        Mail::assertSent(BasicMail::class, fn ($mail) => $mail->hasTo($user->email));
        Mail::assertSentCount(1);
    }

    public function test_unknown_type_is_rejected(): void
    {
        $user = $this->member();

        $this->expectException(InvalidArgumentException::class);

        try {
            NotificationCenter::send($user, 'spam', 'Hello');
        } finally {
            $this->assertSame(0, Notification::count());
            $this->assertSame(0, AuditLog::count());
        }
    }

    public function test_page_lists_only_my_notifications(): void
    {
        $me = $this->member();
        $other = $this->member();
        NotificationCenter::send($me, 'account', 'Welcome <b>Aisyah</b>');
        NotificationCenter::send($other, 'account', 'Someone else message');

        $this->actingAs($me)->get('/notifications')
            ->assertOk()
            ->assertSee('Welcome &lt;b&gt;Aisyah&lt;/b&gt;', false)
            ->assertDontSee('Someone else message');
    }

    public function test_empty_state_shows_when_no_notifications(): void
    {
        $this->actingAs($this->member())->get('/notifications')
            ->assertOk()
            ->assertSee('No notifications yet.');
    }

    public function test_mark_one_read_only_works_on_my_own(): void
    {
        $me = $this->member();
        $other = $this->member();
        NotificationCenter::send($me, 'account', 'Mine');
        NotificationCenter::send($other, 'account', 'Theirs');
        $mine = Notification::where('user_id', $me->id)->first();
        $theirs = Notification::where('user_id', $other->id)->first();

        $this->actingAs($me)->post('/notifications/' . $theirs->id . '/read')->assertNotFound();
        $this->assertNull($theirs->fresh()->read_at);

        $this->actingAs($me)->get('/notifications')
            ->assertSee('id="n' . $mine->id . '"', false)
            ->assertSee('text-nowrap">Mark read', false);

        $this->actingAs($me)->from('/notifications?page=1')->post('/notifications/' . $mine->id . '/read')->assertRedirect('/notifications?page=1#n' . $mine->id);
        $this->assertNotNull($mine->fresh()->read_at);
    }

    public function test_each_notification_links_to_its_page(): void
    {
        $user = $this->member();
        $pages = [
            'booking_reminder' => route('booking.my-bookings'),
            'event_decision' => route('booking.event-status'),
            'open_match' => route('booking.open-match'),
            'split_request' => route('payment.history'),
            'ban' => route('member.penalty'),
            'account' => route('member.profile'),
        ];

        foreach ($pages as $type => $url) {
            NotificationCenter::send($user, $type, 'Notice about ' . $type);
            $this->assertSame($url, Notification::where('type', $type)->first()->link());
        }

        $this->actingAs($user)->get('/notifications')
            ->assertSee('<a href="' . route('member.penalty') . '" class="link-body-emphasis">Notice about ban</a>', false)
            ->assertSee('<a href="' . route('payment.history') . '" class="link-body-emphasis">Notice about split_request</a>', false);

        $this->actingAs($user)->get('/home')
            ->assertOk()
            ->assertSee('<a href="' . route('member.profile') . '" class="d-block fw-medium link-body-emphasis">Notice about account</a>', false);

        $this->assertNull((new Notification(['type' => 'something_new']))->link());
    }

    public function test_page_and_email_read_the_same_preference_row(): void
    {
        $user = $this->member();
        NotificationPreference::create(['user_id' => $user->id, 'type' => 'split_request', 'send_email' => true]);
        NotificationPreference::create(['user_id' => $user->id, 'type' => 'split_request', 'send_email' => false]);

        $this->actingAs($user)->get('/notifications')->assertViewHas('emailOn', fn ($emailOn) => $emailOn['split_request'] === true);
        NotificationCenter::send($user, 'split_request', 'Pay your share');
        Mail::assertSent(BasicMail::class, fn ($mail) => $mail->hasTo($user->email));
    }


    public function test_mark_all_read_only_touches_my_notifications(): void
    {
        $me = $this->member();
        $other = $this->member();
        NotificationCenter::send($me, 'account', 'One');
        NotificationCenter::send($me, 'ban', 'Two');
        NotificationCenter::send($other, 'account', 'Theirs');

        $this->actingAs($me)->post('/notifications/read-all')->assertRedirect();

        $this->assertSame(0, Notification::where('user_id', $me->id)->whereNull('read_at')->count());
        $this->assertSame(1, Notification::where('user_id', $other->id)->whereNull('read_at')->count());
    }

    public function test_preferences_are_saved(): void
    {
        $user = $this->member();

        $this->actingAs($user)->post('/notifications/preferences', ['email' => ['ban' => '1', 'split_request' => '1']])->assertRedirect();

        $this->assertSame(5, NotificationPreference::where('user_id', $user->id)->count());
        $this->assertTrue(NotificationPreference::where('user_id', $user->id)->where('type', 'split_request')->value('send_email'));
        $this->assertFalse(NotificationPreference::where('user_id', $user->id)->where('type', 'account')->value('send_email'));
        $this->assertFalse(NotificationPreference::where('user_id', $user->id)->where('type', 'ban')->exists());

        $this->actingAs($user)->post('/notifications/preferences', ['email' => []])->assertRedirect();

        $this->assertSame(5, NotificationPreference::where('user_id', $user->id)->count());
        $this->assertFalse(NotificationPreference::where('user_id', $user->id)->where('type', 'split_request')->value('send_email'));
    }

    public function test_ban_notices_are_always_emailed_and_have_no_toggle(): void
    {
        $user = $this->member();
        NotificationPreference::create(['user_id' => $user->id, 'type' => 'ban', 'send_email' => false]);

        NotificationCenter::send($user, 'ban', 'Booking paused for 3 days');

        Mail::assertSent(BasicMail::class, fn ($mail) => $mail->hasTo($user->email));

        $this->actingAs($user)->get('/notifications')
            ->assertSee('Always on')
            ->assertDontSee('name="email[ban]"', false)
            ->assertSee('name="email[account]"', false);
    }

    public function test_today_uses_kuala_lumpur_time(): void
    {
        $user = $this->member();
        Carbon::setTestNow(Carbon::parse('2026-12-06 23:00:00', 'UTC'));
        NotificationCenter::send($user, 'account', 'Late night notice');
        Carbon::setTestNow(Carbon::parse('2026-12-07 00:30:00', 'UTC'));

        $this->actingAs($user)->get('/notifications')
            ->assertSeeInOrder(['Today', '07:00', 'Late night notice'])
            ->assertDontSee('Earlier');
    }

    public function test_preferences_reject_unknown_types_and_non_booleans(): void
    {
        $user = $this->member();

        $this->actingAs($user)->post('/notifications/preferences', ['email' => ['spam' => '1']])->assertSessionHasErrors('email');
        $this->actingAs($user)->post('/notifications/preferences', ['email' => ['ban' => 'yes please']])->assertSessionHasErrors('email.ban');
        $this->assertSame(0, NotificationPreference::count());
    }

    public function test_bell_shows_unread_count(): void
    {
        $user = $this->member();
        NotificationCenter::send($user, 'account', 'Hi');

        $this->actingAs($user)->get('/notifications')->assertSee('Notifications, 1 unread');
    }

    public function test_unread_count_endpoint_returns_only_own_unread(): void
    {
        $user = $this->member();
        $other = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
        NotificationCenter::send($user, 'account', 'One');
        NotificationCenter::send($user, 'account', 'Two');
        NotificationCenter::send($other, 'account', 'Not yours');
        Notification::where('user_id', $user->id)->first()->update(['read_at' => now()]);

        $this->actingAs($user)->getJson(route('member.notifications.unread'))->assertOk()->assertExactJson(['unread' => 1]);
        $this->actingAs($user)->get('/notifications')->assertSee('data-live-bell="' . route('member.notifications.unread') . '"', false);
    }

    public function test_unread_count_endpoint_needs_a_member(): void
    {
        $this->get(route('member.notifications.unread'))->assertRedirect('/login');
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/notifications')->assertRedirect('/login');
        $this->post('/notifications/read-all')->assertRedirect('/login');
        $this->post('/notifications/preferences')->assertRedirect('/login');
    }

    public function test_user_without_member_access_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())->get('/notifications')->assertForbidden();
    }

    public function test_new_member_gets_a_welcome_notification(): void
    {
        $this->registerPublicMember();

        $user = User::where('email', 'aisyah@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('notifications', ['user_id' => $user->id, 'type' => 'account', 'message' => 'Welcome to TAR UMT FBS, Aisyah Rahman. Your account is ready.']);
    }

    public function test_failed_welcome_notification_does_not_block_registration(): void
    {
        Notification::creating(fn () => throw new \RuntimeException('notifications table down'));

        $this->registerPublicMember();

        $user = User::where('email', 'aisyah@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, Notification::count());
    }

    private function member(): User
    {
        $user = User::factory()->create();
        Member::create(['user_id' => $user->id, 'member_no' => 'M' . str_pad((string) $user->id, 7, '0', STR_PAD_LEFT), 'joined_at' => now()]);

        return $user;
    }

    private function registerPublicMember(): void
    {
        $this->post(route('register.send-code'), ['account_type' => 'public', 'email' => 'aisyah@example.com'])->assertRedirect(route('register-otp'));

        $code = null;
        Mail::assertSent(BasicMail::class, function (BasicMail $mail) use (&$code) {
            preg_match('/\d{6}/', $mail->messageText, $match);
            $code = $match[0];

            return true;
        });

        $this->post(route('register.verify'), ['code' => $code])->assertRedirect(route('register-details'));
        $this->post(route('register.complete'), [
            'name' => 'Aisyah Rahman',
            'password' => 'Password1234',
            'password_confirmation' => 'Password1234',
        ])->assertRedirect(route('home'));
    }
}
