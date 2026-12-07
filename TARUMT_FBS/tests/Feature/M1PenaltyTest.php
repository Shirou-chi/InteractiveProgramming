<?php

namespace Tests\Feature;

use App\Mail\BasicMail;
use App\Models\Admin;
use App\Models\Member;
use App\Models\PenaltyAppeal;
use App\Models\User;
use App\Services\PenaltyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class M1PenaltyTest extends TestCase
{
    use RefreshDatabase;

    private $explanation = 'The QR scanner at the counter was down when I arrived.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Mail::fake();
    }

    public function test_ban_lasts_three_days_and_notifies_the_member(): void
    {
        $member = $this->member();

        $penalty = PenaltyService::create($member, 'ban', 'No-show at Badminton Court 3');

        $this->assertSame('active', $penalty->status);
        $this->assertSame(3, $penalty->days());
        $this->assertSame('0.00', $penalty->amount);
        $this->assertTrue(PenaltyService::activeBan($member)->is($penalty));
        $this->assertDatabaseHas('notifications', ['user_id' => $member->user_id, 'type' => 'ban']);
        Mail::assertSent(BasicMail::class, fn ($mail) => $mail->hasTo($member->user->email));

        $this->actingAs($member->user)->get('/penalties')
            ->assertOk()
            ->assertSee('Booking paused')
            ->assertSee('No-show at Badminton Court 3')
            ->assertSee('Send appeal');
    }

    public function test_fine_is_listed_with_amount_and_never_counts_as_a_ban(): void
    {
        $member = $this->member();

        $fine = PenaltyService::create($member, 'fine', 'Racket returned 40 min late', 10);

        $this->assertNull($fine->ends_at);
        $this->assertSame('10.00', $fine->amount);
        $this->assertNull(PenaltyService::activeBan($member));
        $this->assertDatabaseHas('notifications', ['user_id' => $member->user_id, 'type' => 'ban', 'message' => 'You have a RM10.00 fine: Racket returned 40 min late.']);

        $this->actingAs($member->user)->get('/penalties')
            ->assertOk()
            ->assertSee('RM10.00')
            ->assertSee('Racket returned 40 min late')
            ->assertSee('No booking ban right now.')
            ->assertDontSee('Booking paused')
            ->assertSee('Send appeal');
    }

    public function test_fine_can_be_appealed_and_lifted(): void
    {
        $member = $this->member();
        $admin = $this->admin();
        $fine = PenaltyService::create($member, 'fine', 'Damaged racket', 35.5);

        $this->sendAppeal($member, $fine)->assertRedirect('/penalties');
        $this->assertSame('appealed', $fine->fresh()->status);

        $this->actingAs($admin)->post('/admin/appeals/' . PenaltyAppeal::first()->id . '/approve')->assertRedirect('/admin/appeals');

        $this->assertSame('lifted', $fine->fresh()->status);
        $this->assertDatabaseHas('notifications', ['user_id' => $member->user_id, 'message' => 'Your appeal was approved. Your fine is lifted.']);
    }

    public function test_member_cannot_see_or_appeal_someone_elses_penalty(): void
    {
        $me = $this->member();
        $other = $this->member();
        $penalty = PenaltyService::create($other, 'ban', 'Missed Badminton Court 3');

        $this->actingAs($me->user)->get('/penalties')
            ->assertOk()
            ->assertDontSee('Missed Badminton Court 3')
            ->assertSee('No penalties on your account.');

        $this->sendAppeal($me, $penalty)->assertNotFound();
        $this->assertSame(0, PenaltyAppeal::count());
        $this->assertSame('active', $penalty->fresh()->status);
    }

    public function test_approved_appeal_lifts_the_ban_and_writes_audit(): void
    {
        $member = $this->member();
        $admin = $this->admin();
        $penalty = PenaltyService::create($member, 'ban', 'Missed Badminton Court 3');

        $this->sendAppeal($member, $penalty)->assertRedirect('/penalties');
        $appeal = PenaltyAppeal::first();
        $this->assertSame('appealed', $penalty->fresh()->status);
        $this->assertSame('pending', $appeal->status);
        $this->assertSame(PenaltyService::APPEAL_REASONS[0] . "\n" . $this->explanation, $appeal->explanation);
        $this->assertTrue(PenaltyService::activeBan($member)->is($penalty));

        $this->actingAs($admin)->get('/admin/appeals')
            ->assertOk()
            ->assertSee($member->user->name)
            ->assertSee($this->explanation);

        $this->actingAs($admin)->post('/admin/appeals/' . $appeal->id . '/approve', ['reply' => 'Scanner was down.'])
            ->assertRedirect('/admin/appeals');

        $this->assertSame('lifted', $penalty->fresh()->status);
        $this->assertSame('approved', $appeal->fresh()->status);
        $this->assertSame($admin->id, $appeal->fresh()->reviewed_by);
        $this->assertNull(PenaltyService::activeBan($member));
        $this->assertDatabaseHas('notifications', ['user_id' => $member->user_id, 'type' => 'ban', 'message' => 'Your appeal was approved. Your booking ban is lifted. Admin note: Scanner was down.']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $admin->id, 'action' => 'Approved appeal', 'target' => 'Member #' . $member->user_id, 'reason' => 'Scanner was down.']);
    }

    public function test_rejected_appeal_puts_the_penalty_back_to_active(): void
    {
        $member = $this->member();
        $admin = $this->admin();
        $penalty = PenaltyService::create($member, 'ban', 'Missed Badminton Court 3');
        $this->sendAppeal($member, $penalty);
        $appeal = PenaltyAppeal::first();

        $this->actingAs($admin)->post('/admin/appeals/' . $appeal->id . '/reject')->assertRedirect('/admin/appeals');

        $this->assertSame('active', $penalty->fresh()->status);
        $this->assertSame('rejected', $appeal->fresh()->status);
        $this->assertTrue(PenaltyService::activeBan($member)->is($penalty));
        $this->assertDatabaseHas('notifications', ['user_id' => $member->user_id, 'type' => 'ban', 'message' => 'Your appeal was rejected. Your booking ban stays in place.']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $admin->id, 'action' => 'Rejected appeal', 'target' => 'Member #' . $member->user_id, 'reason' => null]);

        $this->actingAs($admin)->from('/admin/appeals')->post('/admin/appeals/' . $appeal->id . '/approve')
            ->assertSessionHasErrors('reply');
        $this->assertSame('rejected', $appeal->fresh()->status);
        $this->assertSame('active', $penalty->fresh()->status);
    }

    public function test_each_penalty_gets_one_appeal(): void
    {
        $member = $this->member();
        $admin = $this->admin();
        $penalty = PenaltyService::create($member, 'ban', 'Missed Badminton Court 3');

        $this->actingAs($member->user)->from('/penalties')
            ->post('/penalties/' . $penalty->id . '/appeal', ['reason' => 'Bribe', 'explanation' => 'Too short'])
            ->assertSessionHasErrors(['reason', 'explanation']);

        $this->sendAppeal($member, $penalty);
        $this->actingAs($admin)->post('/admin/appeals/' . PenaltyAppeal::first()->id . '/reject');

        $this->actingAs($member->user)->get('/penalties')->assertDontSee('Send appeal');
        $this->sendAppeal($member, $penalty)->assertSessionHasErrors('explanation');
        $this->assertSame(1, PenaltyAppeal::count());
    }

    public function test_active_ban_ignores_expired_lifted_and_fine_penalties(): void
    {
        $member = $this->member();

        $expired = PenaltyService::create($member, 'ban', 'Old no-show');
        $expired->update(['ends_at' => now()->subDay()]);
        $lifted = PenaltyService::create($member, 'ban', 'Lifted no-show');
        $lifted->update(['status' => 'lifted']);
        PenaltyService::create($member, 'fine', 'Late return', 10, 5);

        $this->assertNull(PenaltyService::activeBan($member));
        $this->actingAs($member->user)->get('/penalties')->assertSee('No booking ban right now.');

        $appealed = PenaltyService::create($member, 'ban', 'New no-show');
        $appealed->update(['status' => 'appealed']);

        $this->assertTrue(PenaltyService::activeBan($member)->is($appealed));
    }

    public function test_admin_cannot_decide_their_own_appeal(): void
    {
        $admin = $this->admin();
        Member::create(['user_id' => $admin->id, 'member_no' => 'M' . str_pad((string) $admin->id, 7, '0', STR_PAD_LEFT), 'joined_at' => now()]);
        $penalty = PenaltyService::create($admin->member, 'ban', 'Missed Gym Session 1');
        $this->sendAppeal($admin->member, $penalty);

        $this->actingAs($admin)->post('/admin/appeals/' . PenaltyAppeal::first()->id . '/approve')->assertForbidden();
        $this->assertSame('appealed', $penalty->fresh()->status);
    }

    public function test_guests_and_members_cannot_use_admin_appeal_routes(): void
    {
        $member = $this->member();
        $penalty = PenaltyService::create($member, 'ban', 'Missed Badminton Court 3');
        $this->sendAppeal($member, $penalty);
        $appealId = PenaltyAppeal::first()->id;
        auth()->logout();

        $this->get('/admin/appeals')->assertRedirect(route('admin-login'));
        $this->post('/admin/appeals/' . $appealId . '/approve')->assertRedirect(route('admin-login'));
        $this->get('/penalties')->assertRedirect(route('login'));

        $this->actingAs($member->user)->get('/admin/appeals')->assertForbidden();
        $this->actingAs($member->user)->post('/admin/appeals/' . $appealId . '/approve')->assertForbidden();
        $this->actingAs($member->user)->post('/admin/appeals/' . $appealId . '/reject')->assertForbidden();
        $this->assertSame('pending', PenaltyAppeal::first()->status);
    }

    public function test_appeals_page_shows_an_empty_state(): void
    {
        $this->actingAs($this->admin())->get('/admin/appeals')->assertOk()->assertSee('No appeals waiting.');
    }

    private function sendAppeal($member, $penalty)
    {
        return $this->actingAs($member->user)->from('/penalties')->post('/penalties/' . $penalty->id . '/appeal', [
            'reason' => PenaltyService::APPEAL_REASONS[0],
            'explanation' => $this->explanation,
        ]);
    }

    private function member(): Member
    {
        $user = User::factory()->create();

        return Member::create(['user_id' => $user->id, 'member_no' => 'M' . str_pad((string) $user->id, 7, '0', STR_PAD_LEFT), 'joined_at' => now()]);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        Admin::create(['user_id' => $user->id, 'granted_at' => now()]);

        return $user;
    }
}
