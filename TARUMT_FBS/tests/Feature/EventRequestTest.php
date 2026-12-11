<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace Tests\Feature;

use App\Http\Controllers\PaymentApiController;
use App\Mail\BasicMail;
use App\Models\Booking;
use App\Models\Notification;
use App\Models\NotificationPreference;
use App\Models\Penalty;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class EventRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-07 10:00:00');
        $this->seed(DemoSeeder::class);
        $this->asMember();
        Mail::fake();
    }

    private function asMember()
    {
        return $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());
    }

    private function asAdmin()
    {
        return $this->actingAs(User::where('email', 'admin@tarc.edu.my')->first());
    }

    private function court(int $number): Unit
    {
        return Unit::where('name', 'Court ' . $number)->first();
    }

    private function send(array $changes = [])
    {
        return $this->post('/events', array_merge([
            'unit_id' => $this->court(1)->id,
            'date' => '2026-12-19',
            'from' => '09:00',
            'to' => '12:00',
            'purpose' => 'FOCS Badminton Club day',
        ], $changes));
    }

    private function myRequest(string $purpose = 'Club welcome day'): Booking
    {
        return Booking::create([
            'member_id' => $this->demoMember()->user_id,
            'unit_id' => $this->court(2)->id,
            'booking_as' => 'student',
            'starts_at' => '2026-12-19 09:00:00',
            'ends_at' => '2026-12-19 12:00:00',
            'status' => 'pending',
            'purpose' => $purpose,
            'qr_token' => Str::random(32),
        ]);
    }

    public function test_member_sends_an_event_request(): void
    {
        $this->get('/events/new')->assertOk()->assertSee('Badminton')->assertSee('Court 1')->assertDontSee('Gym floor');

        $this->send()->assertRedirect(route('booking.event-status'));

        $event = Booking::latest('id')->first();
        $this->assertSame('pending', $event->status);
        $this->assertNull($event->approved_by);
        $this->assertSame('FOCS Badminton Club day', $event->purpose);
        $this->assertSame('student', $event->booking_as);
        $this->assertSame('2026-12-19 12:00', $event->ends_at->format('Y-m-d H:i'));
        $this->assertSame(32, strlen($event->qr_token));

        $this->asMember()->get('/events')->assertOk()->assertSee('FOCS Badminton Club day')->assertSee('Pending');
    }

    public function test_request_form_carries_the_hall_rates_for_the_estimate(): void
    {
        $this->get('/events/new')
            ->assertOk()
            ->assertSee('data-event-estimate', false)
            ->assertSee('data-rate-weekday="15"', false)
            ->assertSee('data-rate-weekend=', false);
    }

    public function test_bad_event_input_is_rejected(): void
    {
        $count = Booking::count();

        $this->send(['purpose' => ''])->assertSessionHasErrors('purpose');
        $this->send(['purpose' => str_repeat('a', 256)])->assertSessionHasErrors('purpose');
        $this->send(['to' => '08:00'])->assertSessionHasErrors('to');
        $this->send(['from' => '09:30'])->assertSessionHasErrors('from');
        $this->send(['date' => '2026-12-07'])->assertSessionHasErrors('date');
        $this->send(['date' => '2027-12-08'])->assertSessionHasErrors('date');
        $this->send(['from' => '07:00'])->assertSessionHasErrors('from');
        $this->send(['unit_id' => Unit::where('name', 'Gym floor 1')->first()->id])->assertNotFound();

        $this->assertSame($count, Booking::count());
    }

    public function test_event_request_that_clashes_is_refused(): void
    {
        $count = Booking::count();

        $this->send(['date' => '2026-12-08', 'from' => '18:00', 'to' => '20:00'])->assertSessionHasErrors('from');

        $this->assertSame($count, Booking::count());
    }

    public function test_banned_member_cannot_send_an_event_request(): void
    {
        $count = Booking::count();

        Penalty::create([
            'member_id' => $this->demoMember()->user_id,
            'amount' => 0,
            'reason' => 'Two no-shows',
            'type' => 'ban',
            'ends_at' => '2026-12-14 00:00:00',
            'status' => 'active',
        ]);

        $this->send()->assertRedirectContains('/book/banned');
        $this->assertSame($count, Booking::count());
    }

    public function test_role_not_allowed_on_facility_cannot_send_an_event_request(): void
    {
        $count = Booking::count();

        $this->demoMember()->studentProfile()->delete();

        $this->send()->assertSessionHasErrors('unit_id');
        $this->assertSame($count, Booking::count());
    }

    public function test_admin_page_shows_purpose_escaped(): void
    {
        $this->send(['purpose' => '<script>alert(1)</script>']);
        $event = Booking::latest('id')->first();

        $this->asAdmin()->get('/admin/events?booking=' . $event->id)
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_admin_approves_and_member_is_emailed(): void
    {
        Http::fake();
        $event = $this->myRequest();

        $this->asAdmin()->post('/admin/events/' . $event->id . '/approve')->assertRedirect(route('booking.admin.event-approval'));

        $event->refresh();
        $this->assertSame($this->demoAdmin()->user_id, $event->approved_by);
        $this->assertSame('pending', $event->status);

        Mail::assertSent(BasicMail::class, function ($mail) {
            return $mail->hasTo('demo@student.tarc.edu.my') && $mail->hasSubject('Your event request was approved');
        });
        Mail::assertSentCount(1);
        $this->assertDatabaseHas('notifications', ['user_id' => $event->member_id, 'type' => 'event_decision']);

        $this->asMember()->get('/events')
            ->assertSee('Approved')
            ->assertSee(route('payment.event-deposit', ['booking' => $event->id]), false);
    }

    public function test_approval_message_states_the_deposit_deadline(): void
    {
        Http::fake();
        $cases = [
            '2026-12-10 09:00:00' => 'within 24 hours',
            '2026-12-19 09:00:00' => 'by Sat 12 Dec 2026',
            '2027-02-20 09:00:00' => 'within 14 days',
        ];

        foreach ($cases as $startsAt => $wording) {
            $event = $this->myRequest();
            $event->update(['starts_at' => $startsAt, 'ends_at' => date('Y-m-d H:i:s', strtotime($startsAt) + 10800)]);

            $this->asAdmin()->post('/admin/events/' . $event->id . '/approve');

            $event->refresh();

            $this->assertDatabaseHas('notifications', [
                'user_id' => $event->member_id,
                'type' => 'event_decision',
                'message' => 'Club welcome day on ' . $event->starts_at->format('D j M Y, H:i') . '-' . $event->ends_at->format('H:i') . ' was approved. Please pay the 50% deposit ' . $wording . '.',
            ]);
        }
    }

    public function test_member_with_event_emails_on_gets_one_email_from_the_notification_center(): void
    {
        $event = $this->myRequest();
        NotificationPreference::create(['user_id' => $event->member_id, 'type' => 'event_decision', 'send_email' => true]);

        $this->asAdmin()->post('/admin/events/' . $event->id . '/approve');

        Mail::assertSentCount(1);
        Mail::assertSent(BasicMail::class, fn ($mail) => $mail->hasTo('demo@student.tarc.edu.my') && $mail->hasSubject('TAR UMT FBS: Event decisions'));
    }

    public function test_approved_event_is_confirmed_once_m4_says_the_deposit_is_paid(): void
    {
        Http::fake(function ($request) {
            $response = app(PaymentApiController::class)->status(Request::create($request->url()));

            return Http::response($response->getData(true), $response->status());
        });
        $event = $this->myRequest();
        $event->update(['approved_by' => $this->demoAdmin()->user_id]);
        $parts = ['subtotal' => 100, 'sst' => 6, 'fee' => 0, 'amount' => 106];
        $deposit = $event->payments()->create($parts + ['type' => 'deposit', 'status' => 'pending', 'due_at' => now()->addDays(5)]);
        $event->payments()->create($parts + ['type' => 'balance', 'status' => 'pending', 'due_at' => now()->addDays(10)]);

        $this->get('/events')->assertOk()->assertSee('Pay deposit')->assertSee('Deposit due Sat 12 Dec 2026, 10:00');
        $this->get('/bookings')->assertSee('class="btn btn-primary btn-sm" data-confirm-title="Pay the deposit for', false);
        $this->assertSame('pending', $event->fresh()->status);

        $deposit->update(['status' => 'paid', 'receipt_no' => 'RCP-20261207-00009', 'paid_at' => now()]);

        $this->get('/events')->assertOk()->assertSee('Deposit paid. Open your ticket')->assertDontSee('Pay deposit');
        Http::assertNothingSent();
        $this->assertSame('pending', $event->fresh()->status);

        $this->get('/bookings/' . $event->id . '/ticket')->assertOk()->assertSee('Deposit received. Your event is confirmed.');
        $this->assertSame('confirmed', $event->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $event->member_id,
            'type' => 'event_decision',
            'message' => 'Club welcome day on Sat 19 Dec 2026, 09:00-12:00 is confirmed. We received your deposit.',
        ]);

        $this->get('/bookings/' . $event->id . '/ticket')->assertOk();
        $this->assertSame(1, Notification::where('type', 'event_decision')->count());
    }

    public function test_approved_event_blocks_the_court(): void
    {
        $event = $this->myRequest();
        $event->update(['starts_at' => '2026-12-07 14:00:00', 'ends_at' => '2026-12-07 17:00:00', 'status' => 'confirmed', 'approved_by' => $this->demoAdmin()->user_id]);
        $this->travel(20)->minutes();
        $this->actingAs(User::where('email', 'demo2@student.tarc.edu.my')->first());

        $this->post('/book', ['unit_id' => $this->court(2)->id, 'starts_at' => '2026-12-07 15:00', 'hours' => 1])->assertRedirectContains('/book/full');
    }

    public function test_waiting_event_request_keeps_holding_its_slot(): void
    {
        $event = $this->myRequest();
        $event->update(['starts_at' => '2026-12-08 09:00:00', 'ends_at' => '2026-12-08 12:00:00']);
        $this->travel(20)->minutes();
        $this->actingAs(User::where('email', 'demo2@student.tarc.edu.my')->first());

        $this->post('/book', ['unit_id' => $this->court(2)->id, 'starts_at' => '2026-12-08 10:00', 'hours' => 1])->assertRedirectContains('/book/full');
    }

    public function test_approve_is_refused_when_the_slot_is_taken(): void
    {
        $event = $this->myRequest();
        Booking::create([
            'member_id' => $this->demoMember()->user_id,
            'unit_id' => $this->court(2)->id,
            'booking_as' => 'student',
            'starts_at' => '2026-12-19 10:00:00',
            'ends_at' => '2026-12-19 11:00:00',
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ]);

        $this->asAdmin()->post('/admin/events/' . $event->id . '/approve')->assertSessionHasErrors('booking');
        $this->assertNull($event->fresh()->approved_by);
    }

    public function test_reject_needs_a_reason_and_cancels_the_request(): void
    {
        $event = $this->myRequest();

        $this->asAdmin()->post('/admin/events/' . $event->id . '/reject', ['reason' => ''])->assertSessionHasErrors('reason');
        $this->asAdmin()->post('/admin/events/' . $event->id . '/reject', ['reason' => str_repeat('a', 256)])->assertSessionHasErrors('reason');
        $this->assertSame('pending', $event->fresh()->status);

        $this->asAdmin()->post('/admin/events/' . $event->id . '/reject', ['reason' => '<b>Hall is closed</b>'])->assertRedirect(route('booking.admin.event-approval'));

        $event->refresh();
        $this->assertSame('cancelled', $event->status);
        $this->assertSame('<b>Hall is closed</b>', $event->reject_reason);

        Mail::assertSent(BasicMail::class, function ($mail) {
            return $mail->hasTo('demo@student.tarc.edu.my') && $mail->hasSubject('Your event request was rejected');
        });
        $this->assertDatabaseHas('notifications', ['user_id' => $event->member_id, 'type' => 'event_decision']);

        $this->asMember()->get('/events?filter=cancelled')
            ->assertSee('Rejected')
            ->assertSee('&lt;b&gt;Hall is closed&lt;/b&gt;', false)
            ->assertDontSee('<b>Hall is closed</b>', false);
    }

    public function test_rejected_event_no_longer_opens_the_deposit_page(): void
    {
        $event = $this->myRequest();
        $this->asMember()->get('/events/payment?booking=' . $event->id)->assertOk();

        $this->asAdmin()->post('/admin/events/' . $event->id . '/reject', ['reason' => 'Clashes with exams']);

        $this->asMember()->get('/events/payment?booking=' . $event->id)->assertNotFound();
    }

    public function test_decided_or_normal_bookings_cannot_be_approved(): void
    {
        $confirmed = $this->demoMember()->bookings()->whereNotNull('purpose')->first();
        $normal = $this->demoMember()->bookings()->whereNull('purpose')->first();

        $this->asAdmin()->post('/admin/events/' . $confirmed->id . '/approve')->assertNotFound();
        $this->asAdmin()->post('/admin/events/' . $normal->id . '/reject', ['reason' => 'No'])->assertNotFound();
        $this->asAdmin()->post('/admin/events/999999/approve')->assertNotFound();

        $this->assertSame('confirmed', $normal->fresh()->status);
    }

    public function test_approve_that_lost_a_race_says_already_decided(): void
    {
        $event = $this->myRequest();
        $this->changeOnFirstLoad($event, ['approved_by' => $this->demoAdmin()->user_id]);

        $this->asAdmin()->post('/admin/events/' . $event->id . '/approve')
            ->assertSessionHasErrors(['booking' => 'This request was already decided.']);

        Mail::assertNothingSent();
        $this->assertSame(0, Notification::where('type', 'event_decision')->count());
    }

    public function test_reject_that_lost_a_race_says_already_decided(): void
    {
        $event = $this->myRequest();
        $this->changeOnFirstLoad($event, ['approved_by' => $this->demoAdmin()->user_id]);

        $this->asAdmin()->post('/admin/events/' . $event->id . '/reject', ['reason' => 'Hall is closed'])
            ->assertSessionHasErrors(['booking' => 'This request was already decided.']);

        $this->assertSame('pending', $event->fresh()->status);
        $this->assertNull($event->fresh()->reject_reason);
        Mail::assertNothingSent();
        $this->assertSame(0, Notification::where('type', 'event_decision')->count());
    }

    public function test_approved_event_with_an_overdue_deposit_is_cancelled(): void
    {
        $parts = ['subtotal' => 100, 'sst' => 6, 'fee' => 0, 'amount' => 106];
        $overdue = $this->myRequest('Overdue day');
        $paid = $this->myRequest('Paid day');
        $waiting = $this->myRequest('Waiting day');

        foreach ([$overdue, $paid, $waiting] as $event) {
            $event->update(['approved_by' => $this->demoAdmin()->user_id]);
        }

        $overdue->payments()->create($parts + ['type' => 'deposit', 'status' => 'pending', 'due_at' => now()->subHour()]);
        $paid->payments()->create($parts + ['type' => 'deposit', 'status' => 'paid', 'due_at' => now()->subHour(), 'paid_at' => now()->subDay()]);
        $waiting->payments()->create($parts + ['type' => 'deposit', 'status' => 'pending', 'due_at' => now()->addDay()]);

        $this->asAdmin()->get('/admin/events')->assertOk();

        $this->assertSame('cancelled', $overdue->fresh()->status);
        $this->assertSame('Deposit not paid in time', $overdue->fresh()->reject_reason);
        $this->assertSame('pending', $paid->fresh()->status);
        $this->assertSame('pending', $waiting->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $overdue->member_id,
            'type' => 'event_decision',
            'message' => 'Overdue day on Sat 19 Dec 2026, 09:00-12:00 was cancelled because the deposit was not paid in time.',
        ]);

        $this->asAdmin()->get('/admin/events')->assertOk();
        $this->assertSame(1, Notification::where('type', 'event_decision')->count());
    }

    public function test_approved_event_without_a_deposit_expires_a_day_before_it_starts(): void
    {
        $soon = $this->myRequest('Soon day');
        $soon->update(['starts_at' => '2026-12-08 09:00:00', 'ends_at' => '2026-12-08 12:00:00', 'approved_by' => $this->demoAdmin()->user_id]);
        $later = $this->myRequest('Later day');
        $later->update(['approved_by' => $this->demoAdmin()->user_id]);
        $this->travel(20)->minutes();
        $this->actingAs(User::where('email', 'demo2@student.tarc.edu.my')->first());

        $this->post('/book', ['unit_id' => $this->court(2)->id, 'starts_at' => '2026-12-08 10:00', 'hours' => 1])->assertRedirectContains('/ticket');

        $this->assertSame('cancelled', $soon->fresh()->status);
        $this->assertSame('Deposit not paid in time', $soon->fresh()->reject_reason);

        $this->get('/book')->assertOk();
        $this->assertSame('pending', $later->fresh()->status);
    }

    private function changeOnFirstLoad(Booking $booking, array $changes)
    {
        $done = false;

        Booking::retrieved(function ($loaded) use ($booking, $changes, &$done) {
            if (! $done && $loaded->id === $booking->id) {
                $done = true;
                DB::table('bookings')->where('id', $booking->id)->update($changes);
            }
        });
    }

    public function test_seeded_request_shows_on_the_admin_page(): void
    {
        $this->asAdmin()->get('/admin/events')->assertOk()->assertSee('Pending · 1')->assertSee('Inter-faculty badminton friendly');
    }

    public function test_form_errors_show_under_their_fields(): void
    {
        $this->from('/events/new')->followingRedirects()->send(['from' => '07:00'])
            ->assertSee('Pick a start time between 8:00 AM and 9:00 PM.')
            ->assertSee('aria-invalid="true" aria-describedby="time-from-error"', false);

        $this->from('/events/new')->followingRedirects()->send(['purpose' => ''])
            ->assertSee('Add the event name and what it is for.')
            ->assertSee('aria-describedby="purpose-error"', false);
    }

    public function test_reject_without_a_reason_explains_why_next_to_the_field(): void
    {
        $event = $this->myRequest();

        $this->asAdmin()->from('/admin/events')->followingRedirects()
            ->post('/admin/events/' . $event->id . '/reject', ['reason' => ''])
            ->assertSee('Add a reason so the member knows why.')
            ->assertSee('aria-describedby="reason-error"', false);
    }

    public function test_event_list_follows_the_filter_and_shows_six_a_page(): void
    {
        $this->myRequest('Old club night')->update(['starts_at' => '2026-12-01 09:00:00', 'ends_at' => '2026-12-01 12:00:00', 'status' => 'confirmed']);
        $this->myRequest('Dropped quiz night')->update(['status' => 'cancelled']);

        for ($i = 1; $i <= 7; $i++) {
            $this->myRequest('Future meet ' . $i)->update(['starts_at' => '2026-12-' . (19 + $i) . ' 09:00:00', 'ends_at' => '2026-12-' . (19 + $i) . ' 10:00:00']);
        }

        $this->get('/events')->assertOk()
            ->assertSee('Future meet 1')
            ->assertDontSee('Future meet 7')
            ->assertDontSee('Old club night')
            ->assertDontSee('Dropped quiz night')
            ->assertSee('1–6 of', false)
            ->assertSee(route('booking.event-status', ['page' => 2]), false);
        $this->get('/events?page=2')->assertSee('Future meet 7');
        $this->get('/events?filter=past')->assertSee('Old club night')->assertDontSee('Dropped quiz night')->assertDontSee('Future meet 1');
        $this->get('/events?filter=cancelled')->assertSee('Dropped quiz night')->assertDontSee('Old club night')->assertDontSee('Future meet 1');
        $this->get('/events?filter=nope')->assertRedirect();
    }

    public function test_cancelled_event_is_not_called_rejected_and_has_no_deposit_link(): void
    {
        $event = $this->myRequest();
        $event->update(['approved_by' => $this->demoAdmin()->user_id, 'status' => 'cancelled']);
        $deposit = route('payment.event-deposit', ['booking' => $event->id]);

        $this->get('/bookings')->assertOk()->assertDontSee('Club welcome day');
        $this->get('/bookings?filter=cancelled')->assertOk()->assertSee('Club welcome day')->assertDontSee('Rejected')->assertDontSee($deposit, false);
        $this->get('/events?filter=cancelled')->assertOk()->assertSee('Club welcome day')->assertDontSee('Rejected')->assertDontSee($deposit, false);
    }

    private function decided(string $purpose, array $changes): Booking
    {
        $event = $this->myRequest($purpose);
        $event->forceFill($changes)->save();

        return $event;
    }

    public function test_history_lists_decided_requests_and_filters_by_status(): void
    {
        $this->decided('Rejected day', ['status' => 'cancelled', 'reject_reason' => 'Hall is closed']);
        $this->decided('Expired day', ['status' => 'cancelled', 'approved_by' => $this->demoAdmin()->user_id, 'reject_reason' => 'Deposit not paid in time']);
        $this->myRequest('Waiting day');

        $this->asAdmin()->get('/admin/events')->assertOk()->assertSee(route('booking.admin.event-history'), false);

        $this->get('/admin/events/history')
            ->assertOk()
            ->assertSee('Club tournament')
            ->assertSee('Rejected day')
            ->assertSee('Expired day')
            ->assertDontSee('Waiting day')
            ->assertDontSee('Inter-faculty badminton friendly');

        $this->get('/admin/events/history?status=approved')->assertOk()->assertSee('Club tournament')->assertDontSee('Rejected day')->assertDontSee('Expired day');
        $this->get('/admin/events/history?status=rejected')->assertOk()->assertSee('Rejected day')->assertDontSee('Club tournament')->assertDontSee('Expired day');
        $this->get('/admin/events/history?status=cancelled')->assertOk()->assertSee('Expired day')->assertDontSee('Rejected day')->assertDontSee('Club tournament');

        $this->get('/admin/events/history?status=pending')->assertSessionHasErrors('status');
        $this->get('/admin/events/history?q=' . str_repeat('a', 101))->assertSessionHasErrors('q');
    }

    public function test_history_search_matches_purpose_member_and_facility(): void
    {
        $gym = Unit::where('name', 'Gym floor 1')->first();
        $this->decided('Rejected day', ['status' => 'cancelled', 'reject_reason' => 'Hall is closed', 'unit_id' => $gym->id]);
        $this->decided('Other member day', ['status' => 'cancelled', 'reject_reason' => 'Clash', 'member_id' => User::where('email', 'demo2@student.tarc.edu.my')->first()->id]);

        $this->asAdmin()->get('/admin/events/history?q=tournament')->assertOk()->assertSee('Club tournament')->assertDontSee('Rejected day');
        $this->get('/admin/events/history?q=' . urlencode($gym->facility->name))->assertOk()->assertSee('Rejected day')->assertDontSee('Club tournament');
        $this->get('/admin/events/history?q=Student+Two')->assertOk()->assertSee('Other member day')->assertDontSee('Club tournament');
        $this->get('/admin/events/history?q=demo2%40student')->assertOk()->assertSee('Other member day')->assertDontSee('Rejected day');
        $this->get('/admin/events/history?q=nothing+like+this')->assertOk()->assertSee('No requests match this search or status.');
        $this->get('/admin/events/history?q=%25')->assertOk()->assertSee('No requests match this search or status.');
        $this->get('/admin/events/history?q=_')->assertOk()->assertSee('No requests match this search or status.');
    }

    public function test_history_shows_eight_per_page_without_lazy_loading(): void
    {
        for ($i = 1; $i <= 9; $i++) {
            $this->decided('Rejected day ' . $i, ['status' => 'cancelled', 'reject_reason' => 'Hall is closed']);
        }

        Model::preventLazyLoading();
        $this->beforeApplicationDestroyed(fn () => Model::preventLazyLoading(false));

        $this->asAdmin()->get('/admin/events/history?status=rejected')
            ->assertOk()
            ->assertViewHas('events', fn ($events) => $events->count() === 8 && $events->total() === 9)
            ->assertSee('Rejected day 9')
            ->assertDontSee('Rejected day 1<', false)
            ->assertSee('status=rejected&amp;page=2', false);

        $this->get('/admin/events/history?status=rejected&page=2')
            ->assertOk()
            ->assertViewHas('events', fn ($events) => $events->count() === 1)
            ->assertSee('Rejected day 1<', false);
    }

    public function test_history_details_are_read_only(): void
    {
        $event = $this->decided('Rejected day', ['status' => 'cancelled', 'reject_reason' => 'Hall is closed']);
        $waiting = $this->myRequest('Waiting day');

        $this->asAdmin()->get('/admin/events/history')->assertSee(route('booking.admin.event-history.show', ['booking' => $event->id]), false);

        $this->get('/admin/events/history/' . $event->id)
            ->assertOk()
            ->assertSee('Rejected day')
            ->assertSee('Hall is closed')
            ->assertSee('Demo Student')
            ->assertDontSee(route('booking.admin.event-approve', ['booking' => $event->id]), false)
            ->assertDontSee(route('booking.admin.event-reject', ['booking' => $event->id]), false)
            ->assertDontSee('name="reason"', false);

        $this->get('/admin/events/history/' . $waiting->id)->assertNotFound();
    }

    public function test_member_cannot_open_the_history(): void
    {
        $event = $this->decided('Rejected day', ['status' => 'cancelled', 'reject_reason' => 'Hall is closed']);

        $this->get('/admin/events/history')->assertForbidden();
        $this->get('/admin/events/history/' . $event->id)->assertForbidden();
    }
}
