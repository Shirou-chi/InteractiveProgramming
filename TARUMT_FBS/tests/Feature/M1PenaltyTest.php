<?php

/** Author: Pee Yong Qin (M1 Member & Access) */

namespace Tests\Feature;

use App\Mail\BasicMail;
use App\Models\Admin;
use App\Models\Member;
use App\Models\Penalty;
use App\Models\PenaltyAppeal;
use App\Models\User;
use App\Services\PenaltyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    public function test_bans_escalate_to_12_hours_24_hours_then_2_days(): void
    {
        $member = $this->member();
        $lengths = [];

        foreach (range(1, 4) as $i) {
            $lengths[] = PenaltyService::create($member, 'ban', 'No-show ' . $i)->length();
        }

        $this->assertSame(['12-hour', '24-hour', '2-day', '2-day'], $lengths);
        $this->assertSame('5-day', PenaltyService::create($member, 'ban', 'Admin ban', 0, 5)->length());
        Mail::assertSent(BasicMail::class, fn ($mail) => ($mail->options['details']['Length'] ?? null) === '24-hour');
    }

    public function test_ban_starts_at_12_hours_and_notifies_the_member(): void
    {
        $member = $this->member();

        $penalty = PenaltyService::create($member, 'ban', 'No-show at Badminton Court 3');

        $this->assertSame('active', $penalty->status);
        $this->assertSame('12-hour', $penalty->length());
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
        $this->assertSame(PenaltyService::APPEAL_REASONS['ban'][0] . "\n" . $this->explanation, $appeal->explanation);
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
        $this->sendAppeal($member, $penalty)->assertSessionHasErrors('appeal')->assertSessionHasInput('explanation', $this->explanation);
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

    public function test_rejecting_an_appeal_keeps_a_cancelled_fine_cancelled(): void
    {
        $member = $this->member();
        $admin = $this->admin();
        $fine = PenaltyService::create($member, 'fine', 'Damaged racket', 35.5);
        $this->sendAppeal($member, $fine);
        $fine->update(['status' => 'cancelled']);
        $appeal = PenaltyAppeal::first();

        $this->actingAs($admin)->post('/admin/appeals/' . $appeal->id . '/reject')
            ->assertRedirect('/admin/appeals')
            ->assertSessionHas('status', 'Appeal closed. The penalty was already cancelled, so it was left as it is.');

        $this->assertSame('cancelled', $fine->fresh()->status);
        $this->assertSame('rejected', $appeal->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $admin->id, 'action' => 'Rejected appeal']);
        $this->assertDatabaseMissing('notifications', ['user_id' => $member->user_id, 'message' => 'Your appeal was rejected. Your fine stays in place.']);
    }

    public function test_approving_an_appeal_keeps_a_cancelled_fine_cancelled(): void
    {
        $member = $this->member();
        $fine = PenaltyService::create($member, 'fine', 'Damaged racket', 35.5);
        $this->sendAppeal($member, $fine);
        $fine->update(['status' => 'cancelled']);

        $this->actingAs($this->admin())->post('/admin/appeals/' . PenaltyAppeal::first()->id . '/approve')->assertRedirect('/admin/appeals');

        $this->assertSame('cancelled', $fine->fresh()->status);
        $this->assertSame('approved', PenaltyAppeal::first()->status);
    }

    public function test_decision_notice_is_logged_with_the_admin_as_actor(): void
    {
        $member = $this->member();
        $admin = $this->admin();
        $penalty = PenaltyService::create($member, 'ban', 'Missed Badminton Court 3');
        $this->sendAppeal($member, $penalty);

        $this->actingAs($admin)->post('/admin/appeals/' . PenaltyAppeal::first()->id . '/reject');

        $this->assertDatabaseHas('audit_logs', ['user_id' => $admin->id, 'action' => 'Sent notification', 'target' => 'Member #' . $member->user_id]);
        $this->actingAs($admin)->get('/admin/audit-log?action=Sent+notification')->assertOk()->assertSee($admin->name);
        $this->actingAs($admin)->get('/admin/audit-log?action=Rejected+appeal')->assertOk()->assertSessionHasNoErrors();
    }

    public function test_short_explanation_shows_a_plain_error_under_the_box(): void
    {
        $member = $this->member();
        $penalty = PenaltyService::create($member, 'ban', 'Missed Badminton Court 3');

        $this->actingAs($member->user)->from('/penalties')
            ->post('/penalties/' . $penalty->id . '/appeal', ['reason' => PenaltyService::APPEAL_REASONS['ban'][0], 'explanation' => 'Scanner was down'])
            ->assertSessionHasErrors(['explanation' => 'Tell us what happened in at least 20 characters.']);

        $this->actingAs($member->user)->followingRedirects()->from('/penalties')
            ->post('/penalties/' . $penalty->id . '/appeal', ['reason' => PenaltyService::APPEAL_REASONS['ban'][0], 'explanation' => 'Scanner was down'])
            ->assertOk()
            ->assertSee('<title>Penalties · TAR UMT</title>', false)
            ->assertSee('is-invalid', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('<div id="appeal-error" class="invalid-feedback">Tell us what happened in at least 20 characters.</div>', false)
            ->assertSee('At least 20 characters')
            ->assertSee('Scanner was down</textarea>', false);
    }

    public function test_appeal_reasons_depend_on_the_penalty_type(): void
    {
        $member = $this->member();
        $ban = PenaltyService::create($member, 'ban', 'Missed Badminton Court 3');
        $fine = PenaltyService::create($member, 'fine', 'Racket returned late', 10);

        $this->actingAs($member->user)->get('/penalties?appeal=' . $fine->id)
            ->assertSee('I returned the equipment on time')
            ->assertDontSee("I was there but couldn&#039;t check in", false);
        $this->actingAs($member->user)->get('/penalties?appeal=' . $ban->id)
            ->assertSee("I was there but couldn&#039;t check in", false)
            ->assertDontSee('I returned the equipment on time');

        $this->actingAs($member->user)->from('/penalties')
            ->post('/penalties/' . $fine->id . '/appeal', ['reason' => "I was there but couldn't check in", 'explanation' => $this->explanation])
            ->assertSessionHasErrors(['reason' => 'Pick a reason from the list.']);
        $this->actingAs($member->user)->from('/penalties')
            ->post('/penalties/' . $ban->id . '/appeal', ['reason' => 'I returned the equipment on time', 'explanation' => $this->explanation])
            ->assertSessionHasErrors('reason');
        $this->assertSame(0, PenaltyAppeal::count());

        $this->sendAppeal($member, $fine)->assertRedirect('/penalties');
        $this->assertSame('appealed', $fine->fresh()->status);
    }

    public function test_active_ban_is_picked_first_for_the_appeal_form(): void
    {
        $member = $this->member();
        $ban = PenaltyService::create($member, 'ban', 'Missed Badminton Court 3');
        $this->travel(1)->minutes();
        $fine = PenaltyService::create($member, 'fine', 'Racket returned late', 10);

        $this->actingAs($member->user)->get('/penalties')
            ->assertViewHas('selected', fn ($selected) => $selected->is($ban));

        $this->actingAs($member->user)->get('/penalties?appeal=' . $fine->id)
            ->assertViewHas('selected', fn ($selected) => $selected->is($fine));

        $ban->update(['status' => 'lifted']);
        $this->actingAs($member->user)->get('/penalties')
            ->assertViewHas('selected', fn ($selected) => $selected->is($fine));
    }

    public function test_penalty_list_checks_appeals_in_one_query(): void
    {
        $member = $this->member();
        foreach (range(1, 4) as $i) {
            PenaltyService::create($member, 'fine', 'Late return ' . $i, 5);
        }

        DB::enableQueryLog();
        $this->actingAs($member->user)->get('/penalties')->assertOk();
        $appealQueries = collect(DB::getQueryLog())->filter(fn ($query) => str_contains($query['query'], 'penalty_appeals'));

        $this->assertCount(1, $appealQueries);
    }

    public function test_waiting_appeals_are_paged_and_an_open_one_shows_first_on_phones(): void
    {
        $member = $this->member();
        foreach (range(1, 21) as $i) {
            $penalty = Penalty::create(['member_id' => $member->user_id, 'amount' => 0, 'reason' => 'No-show ' . $i, 'type' => 'ban', 'ends_at' => now()->addDays(3), 'status' => 'appealed']);
            PenaltyAppeal::create(['penalty_id' => $penalty->id, 'explanation' => "Something else\nI was sick that day.", 'status' => 'pending']);
        }
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/appeals')
            ->assertOk()
            ->assertSee('21 waiting')
            ->assertSee('Next')
            ->assertViewHas('pending', fn ($pending) => $pending->count() === 20)
            ->assertSee('id="appeals-results"', false);

        $this->actingAs($admin)->get('/admin/appeals?page=2')
            ->assertViewHas('pending', fn ($pending) => $pending->count() === 1);

        $response = $this->actingAs($admin)->get('/admin/appeals?appeal=' . PenaltyAppeal::first()->id)
            ->assertSee('id="appeal-detail"', false);
        $this->assertTrue(strpos($response->getContent(), 'id="appeal-detail"') < strpos($response->getContent(), 'id="waiting-title"'));
    }

    public function test_penalty_list_is_paged_and_keeps_the_picked_appeal(): void
    {
        $member = $this->member();
        $penalties = collect(range(1, 25))->map(fn ($i) => Penalty::create(['member_id' => $member->user_id, 'amount' => 5, 'reason' => 'Late return ' . $i, 'type' => 'fine', 'status' => 'active']));
        $oldest = $penalties->first();
        $onPageTwo = $penalties[14];

        $this->actingAs($member->user)->get('/penalties')
            ->assertOk()
            ->assertSee('1–10 of 25')
            ->assertSee('/penalties?page=2', false);

        $this->actingAs($member->user)->get('/penalties?appeal=' . $oldest->id . '&page=2')
            ->assertOk()
            ->assertSee('11–20 of 25')
            ->assertSee('/penalties?appeal=' . $oldest->id . '&amp;page=3', false)
            ->assertSee('/penalties?appeal=' . $onPageTwo->id . '&amp;page=2', false)
            ->assertViewHas('selected', fn ($selected) => $selected->is($oldest));
    }

    public function test_decided_appeals_are_paged_and_keep_the_open_appeal(): void
    {
        $member = $this->member();
        $appeals = collect(range(1, 25))->map(function ($i) use ($member) {
            $penalty = Penalty::create(['member_id' => $member->user_id, 'amount' => 0, 'reason' => 'No-show ' . $i, 'type' => 'ban', 'ends_at' => now()->addDays(3), 'status' => 'lifted']);

            return PenaltyAppeal::create(['penalty_id' => $penalty->id, 'explanation' => "Something else\nI was sick that day.", 'status' => 'approved']);
        });
        $open = $appeals->first();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/appeals')
            ->assertOk()
            ->assertViewHas('decided', fn ($decided) => $decided->count() === 10)
            ->assertSee('/admin/appeals?decided_page=2', false);

        $this->actingAs($admin)->get('/admin/appeals?appeal=' . $open->id . '&decided_page=2')
            ->assertOk()
            ->assertViewHas('decided', fn ($decided) => $decided->count() === 10)
            ->assertViewHas('selected', fn ($selected) => $selected->is($open))
            ->assertSee('/admin/appeals?appeal=' . $open->id . '&amp;decided_page=3', false)
            ->assertSee('/admin/appeals?appeal=' . $appeals[14]->id . '&amp;decided_page=2', false);
    }

    private function sendAppeal($member, $penalty)
    {
        return $this->actingAs($member->user)->from('/penalties')->post('/penalties/' . $penalty->id . '/appeal', [
            'reason' => PenaltyService::APPEAL_REASONS[$penalty->type][0],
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
