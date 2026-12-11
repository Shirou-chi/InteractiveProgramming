<?php

/** Author: TAR UMT FBS team (M1-M4) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\DamageReport;
use App\Models\Member;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Penalty;
use App\Models\PenaltyAppeal;
use App\Models\Refund;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class HomePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
    }

    private function newMember(string $name, string $email, string $no): Member
    {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => 'password', 'status' => 'active', 'email_verified_at' => now()]);

        return Member::create(['user_id' => $user->id, 'member_no' => $no, 'joined_at' => now(), 'email' => $email]);
    }

    private function booking(Member $member, $startsAt, array $extra = []): Booking
    {
        return Booking::create(array_merge([
            'member_id' => $member->user_id,
            'unit_id' => Unit::first()->id,
            'booking_as' => 'student',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ], $extra));
    }

    private function pendingPayment(Booking $booking): Payment
    {
        return Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'pending',
            'subtotal' => 15.00,
            'discount' => 0,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
        ]);
    }

    public function test_member_home_shows_only_their_own_booking_share_and_notification(): void
    {
        $member = $this->demoMember();
        $other = $this->newMember('Other Player', 'other@student.tarc.edu.my', 'M7001');

        $mine = $member->bookings()->whereNull('purpose')->orderBy('starts_at')->first();
        $theirs = $this->booking($other, today()->addDay()->setTime(8, 0));

        $payment = $this->pendingPayment($mine);
        $payment->shares()->create(['member_id' => $member->user_id, 'amount' => 8.95, 'status' => 'pending']);
        $payment->shares()->create(['member_id' => $other->user_id, 'amount' => 8.95, 'status' => 'pending']);

        $otherPayment = $this->pendingPayment($theirs);
        $otherPayment->shares()->create(['member_id' => $other->user_id, 'amount' => 33.33, 'status' => 'pending']);

        Notification::create(['user_id' => $member->user_id, 'message' => 'Your court booking is confirmed.', 'type' => 'booking']);
        Notification::create(['user_id' => $other->user_id, 'message' => 'Someone else got a refund.', 'type' => 'refund']);

        $shareLink = route('payment.split-status', ['payment' => $payment->id]);

        $this->actingAs($member->user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('BK-' . str_pad($mine->id, 5, '0', STR_PAD_LEFT))
            ->assertSee(route('booking.show-ticket', ['booking' => $mine->id]))
            ->assertDontSee('BK-' . str_pad($theirs->id, 5, '0', STR_PAD_LEFT))
            ->assertSee('RM8.95')
            ->assertSee($shareLink)
            ->assertSee('<a href="'.route('payment.history').'" class="small">View payments</a>', false)
            ->assertDontSee('RM33.33')
            ->assertSee('Your court booking is confirmed.')
            ->assertDontSee('Someone else got a refund.');

        $this->assertStringContainsString('?payment=' . $payment->id, $shareLink);
        $this->get($shareLink)->assertOk();
    }

    public function test_member_home_skips_no_shows_and_expired_shares(): void
    {
        $member = $this->newMember('Late Player', 'late@student.tarc.edu.my', 'M7002');
        $owner = $this->newMember('Owner Player', 'owner@student.tarc.edu.my', 'M7003');
        $this->booking($member, now()->subMinutes(20), ['status' => 'no_show']);
        $payment = $this->pendingPayment($this->booking($owner, today()->addDay()->setTime(9, 0)));
        $payment->due_at = now()->subHour();
        $payment->save();
        $payment->shares()->create(['member_id' => $member->user_id, 'amount' => 7.77, 'status' => 'pending']);

        $this->actingAs($member->user)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('No-show')
            ->assertDontSee('7.77')
            ->assertDontSee('payment=' . $payment->id, false);
    }

    public function test_member_home_shows_an_unpaid_booking_as_a_to_do_without_a_ticket(): void
    {
        $member = $this->newMember('Unpaid Player', 'unpaid@student.tarc.edu.my', 'M7010');
        $booking = $this->booking($member, today()->addDay()->setTime(9, 0), ['status' => 'pending', 'booking_as' => 'alumni']);
        $code = 'BK-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT);
        $payBy = $booking->created_at->copy()->addMinutes(15)->format('H:i');

        $this->actingAs($member->user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Not paid. Pay by ' . $payBy . ' or the court is released.')
            ->assertSee('Pay now')
            ->assertSee(route('payment.checkout', ['booking' => $booking->id]))
            ->assertSee('Pay for ')
            ->assertDontSee($code)
            ->assertDontSee(route('booking.show-ticket', ['booking' => $booking->id]))
            ->assertDontSee('Nothing to do right now.');
    }

    public function test_unpaid_booking_uses_the_payment_due_time_and_hides_once_released(): void
    {
        $member = $this->newMember('Unpaid Player', 'unpaid@student.tarc.edu.my', 'M7010');
        $held = $this->booking($member, today()->addDay()->setTime(9, 0), ['status' => 'pending']);
        $payment = $this->pendingPayment($held);
        $payment->update(['due_at' => now()->addMinutes(7)]);

        $this->actingAs($member->user)
            ->get(route('home'))
            ->assertSee('Pay by ' . $payment->due_at->format('H:i') . ' or the court is released.');

        $held->forceFill(['created_at' => now()->subMinutes(20)])->save();
        $payment->update(['due_at' => now()->subMinute()]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('or the court is released.')
            ->assertDontSee('BK-' . str_pad($held->id, 5, '0', STR_PAD_LEFT));
    }

    public function test_member_home_shows_an_active_ban(): void
    {
        $member = $this->demoMember();
        Penalty::create(['member_id' => $member->user_id, 'amount' => 0, 'reason' => 'Two no-shows', 'type' => 'ban', 'ends_at' => now()->addDays(3), 'status' => 'active']);

        $this->actingAs($member->user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee("You can't book right now", false)
            ->assertSee(route('member.penalty'));
    }

    public function test_new_member_sees_no_fake_data(): void
    {
        $member = $this->newMember('Fresh Member', 'fresh@student.tarc.edu.my', 'M7002');

        $this->actingAs($member->user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Fresh Member')
            ->assertSee('No upcoming bookings yet.')
            ->assertSee('Nothing to do right now.')
            ->assertDontSee('Chong Mei Ling')
            ->assertDontSee('Daniel Wong')
            ->assertDontSee('Lim Wei Jie')
            ->assertDontSee('BK-2611')
            ->assertDontSee('RM4.48')
            ->assertDontSee(route('payment.split-status') . '"', false);
    }

    public function test_admin_home_shows_real_counts(): void
    {
        $admin = $this->demoAdmin();
        $member = $this->demoMember();

        $this->booking($member, today()->setTime(12, 0), ['checked_in_at' => now()]);
        $this->booking($member, today()->setTime(13, 0));
        $this->booking($member, today()->setTime(14, 0), ['status' => 'cancelled']);

        $payment = $this->pendingPayment($member->bookings()->first());
        Refund::create(['payment_id' => $payment->id, 'amount' => 17.90, 'reason' => 'Court was flooded', 'status' => 'pending', 'requested_at' => now()]);
        Refund::create(['payment_id' => $payment->id, 'amount' => 17.90, 'reason' => 'Lights broken', 'status' => 'pending', 'requested_at' => now()]);
        Refund::create(['payment_id' => $payment->id, 'amount' => 17.90, 'reason' => 'Old one', 'status' => 'approved', 'requested_at' => now()]);

        DamageReport::create(['unit_id' => Unit::first()->id, 'reported_by' => $member->user_id, 'description' => 'Torn net', 'status' => DamageReport::OPEN]);
        DamageReport::create(['unit_id' => Unit::first()->id, 'reported_by' => $member->user_id, 'description' => 'Fixed light', 'status' => DamageReport::RESOLVED]);

        $penalty = Penalty::create(['member_id' => $member->user_id, 'amount' => 0, 'reason' => 'No-show', 'type' => 'ban', 'ends_at' => now()->addDays(3), 'status' => 'appealed']);
        PenaltyAppeal::create(['penalty_id' => $penalty->id, 'explanation' => 'I was sick that day.', 'status' => 'pending']);

        $this->actingAs($admin->user)
            ->get(route('admin-home'))
            ->assertOk()
            ->assertViewHas('bookingsToday', 2)
            ->assertViewHas('checkedInToday', 1)
            ->assertViewHas('total', 5)
            ->assertSee('5 items waiting on you')
            ->assertSee('5 to review')
            ->assertSee('Refund requests to review')
            ->assertSee('Penalty appeals to review')
            ->assertSee('Event requests waiting for approval')
            ->assertDontSee('Alumni accounts to verify')
            ->assertDontSee('Aisyah Rahman');
    }

    public function test_admin_home_counts_open_items_once(): void
    {
        DB::enableQueryLog();

        $this->actingAs($this->demoAdmin()->user)->get(route('admin-home'))->assertOk();

        $appealCounts = collect(DB::getQueryLog())->filter(fn ($query) => str_contains($query['query'], 'count(*)') && str_contains($query['query'], 'penalty_appeals'));
        $this->assertCount(1, $appealCounts);
    }

    public function test_admin_layout_shows_the_logged_in_admin(): void
    {
        $this->actingAs($this->demoAdmin()->user)
            ->get(route('admin-home'))
            ->assertOk()
            ->assertSee('Demo Admin')
            ->assertDontSee('Nurul Huda');
    }

    public function test_guest_facilities_page_has_no_fake_profile(): void
    {
        $this->get(route('facility.browse'))
            ->assertOk()
            ->assertDontSee('Daniel Wong')
            ->assertDontSee('data-user-avatar', false);
    }

    public function test_member_cannot_open_admin_home_and_guests_are_redirected(): void
    {
        $this->actingAs($this->demoMember()->user)->get(route('admin-home'))->assertForbidden();

        auth()->logout();

        $this->get(route('admin-home'))->assertRedirect(route('admin-login'));
        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_screens_page_is_gone(): void
    {
        $this->get('/screens')->assertNotFound();
    }
}
