<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace Tests\Feature;

use App\Mail\BasicMail;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Facility;
use App\Models\Refund;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class EventRequestChangeTest extends TestCase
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

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);

        parent::tearDown();
    }

    private function fakeStripe(array $sessions)
    {
        config(['services.stripe.secret' => 'sk_test_fake']);

        $stripe = new class($sessions) implements ClientInterface {
            public $calls = [];

            public function __construct(private array $sessions)
            {
            }

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $path = parse_url($absUrl, PHP_URL_PATH);
                $this->calls[] = [$method, $path, $params];

                if (preg_match('#^/v1/checkout/sessions/([^/]+)(/expire)?$#', $path, $match)) {
                    $session = ['id' => $match[1], 'object' => 'checkout.session'] + ($this->sessions[$match[1]] ?? ['status' => 'expired', 'payment_status' => 'unpaid']);

                    if (isset($match[2])) {
                        $session['status'] = 'expired';
                    }

                    return [json_encode($session), 200, []];
                }

                if ($method === 'get' && $path === '/v1/refunds') {
                    return [json_encode(['object' => 'list', 'data' => [], 'has_more' => false, 'url' => '/v1/refunds']), 200, []];
                }

                return [json_encode(['id' => 're_' . count($this->calls), 'object' => 'refund', 'status' => 'succeeded']), 200, []];
            }
        };

        ApiRequestor::setHttpClient($stripe);

        return $stripe;
    }

    private function asMember()
    {
        return $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());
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

    private function myRequest(): Booking
    {
        return Booking::create([
            'member_id' => $this->demoMember()->user_id,
            'unit_id' => $this->court(2)->id,
            'booking_as' => 'student',
            'starts_at' => '2026-12-19 09:00:00',
            'ends_at' => '2026-12-19 12:00:00',
            'status' => 'pending',
            'purpose' => 'Club welcome day',
            'qr_token' => Str::random(32),
        ]);
    }

    private function approved(): Booking
    {
        $event = $this->myRequest();

        $this->actingAs(User::where('email', 'admin@tarc.edu.my')->first())->post('/admin/events/' . $event->id . '/approve');
        $this->asMember();

        return $event->fresh();
    }

    private function move(Booking $event, string $date, string $from, string $to)
    {
        return $this->post('/events/' . $event->id . '/reschedule', ['date' => $date, 'from' => $from, 'to' => $to]);
    }

    private function sentMail(string $subject): bool
    {
        return Mail::sent(BasicMail::class, fn ($mail) => $mail->hasSubject($subject))->isNotEmpty();
    }

    public function test_form_shows_opening_hours_and_my_requests_under_the_intro(): void
    {
        $html = $this->get('/events/new')
            ->assertOk()
            ->assertSee('Whole hours only, from 8:00 AM to 10:00 PM.')
            ->assertDontSee('data-value="07:00"', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/data-opens="08:00"\s+data-closes="22:00"/', $html);
        $this->assertStringContainsString('data-value="08:00" aria-current="false">8:00 AM', $html);
        $this->assertStringContainsString('data-value="22:00" aria-current="false">10:00 PM', $html);

        $this->assertLessThan(strpos($html, 'aria-labelledby="form-title"'), strpos($html, '>My requests</a>'));
        $this->assertStringContainsString('within 3 working days.</p>', substr($html, 0, strpos($html, '>My requests</a>')));
    }

    public function test_hours_outside_the_picked_venue_are_not_listed(): void
    {
        $hall = Facility::create([
            'category_id' => Category::first()->id,
            'name' => 'Main Hall',
            'building' => 'Sports Complex',
            'booking_mode' => 'unit',
            'opens_at' => '07:00',
            'closes_at' => '23:00',
        ]);
        $hallUnit = Unit::create(['facility_id' => $hall->id, 'name' => 'Whole hall', 'floor' => 'GF', 'min_pax' => 1, 'max_pax' => 200, 'is_active' => true]);

        $html = $this->get('/events/new')->assertOk()->getContent();

        $this->assertStringNotContainsString('data-value="07:00" aria-current', $html);
        $this->assertStringContainsString('data-value="08:00" aria-current="false">8:00 AM', $html);
        $this->assertStringNotContainsString('data-value="23:00" aria-current', $html);
        $this->assertMatchesRegularExpression('/data-opens="07:00"\s+data-closes="23:00"/', $html);

        $html = $this->withSession(['_old_input' => ['unit_id' => $hallUnit->id]])->get('/events/new')->getContent();

        $this->assertStringContainsString('data-value="07:00" aria-current="false">7:00 AM', $html);
        $this->assertStringContainsString('data-value="23:00" aria-current="false">11:00 PM', $html);
    }

    private function mainHall(): Unit
    {
        $hall = Facility::create([
            'category_id' => Category::first()->id,
            'name' => 'Main Hall',
            'building' => 'Sports Complex',
            'booking_mode' => 'unit',
            'opens_at' => '07:00',
            'closes_at' => '23:00',
        ]);

        return Unit::create(['facility_id' => $hall->id, 'name' => 'Whole hall', 'floor' => 'GF', 'min_pax' => 1, 'max_pax' => 200, 'is_active' => true]);
    }

    public function test_facility_link_picks_that_facility_and_its_first_court(): void
    {
        $hallUnit = $this->mainHall();

        $this->get('/events/new?facility=' . $hallUnit->facility_id)
            ->assertOk()
            ->assertSee('<input type="hidden" name="facility_id" value="' . $hallUnit->facility_id . '">', false)
            ->assertSee('<input type="hidden" name="unit_id" value="' . $hallUnit->id . '">', false);

        $this->get('/events/new?facility=999')
            ->assertSee('<input type="hidden" name="facility_id" value="' . $this->court(1)->facility_id . '">', false)
            ->assertSee('<input type="hidden" name="unit_id" value="' . $this->court(1)->id . '">', false);
    }

    public function test_court_list_carries_the_facility_each_court_belongs_to(): void
    {
        $hallUnit = $this->mainHall();

        $html = $this->get('/events/new')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/data-value="' . $this->court(1)->id . '"[^>]*data-filter="' . $this->court(1)->facility_id . '"/', $html);
        $this->assertMatchesRegularExpression('/data-value="' . $hallUnit->id . '"[^>]*data-filter="' . $hallUnit->facility_id . '"/', $html);
        $this->assertStringContainsString('data-filter-by="event-facility"', $html);
    }

    public function test_old_court_and_its_facility_come_back_after_an_error(): void
    {
        $hallUnit = $this->mainHall();

        $this->get('/events/new?facility=' . $this->court(1)->facility_id)
            ->assertSee('<input type="hidden" name="unit_id" value="' . $this->court(1)->id . '">', false);

        $this->withSession(['_old_input' => ['unit_id' => $hallUnit->id]])->get('/events/new?facility=' . $this->court(1)->facility_id)
            ->assertSee('<input type="hidden" name="facility_id" value="' . $hallUnit->facility_id . '">', false)
            ->assertSee('<input type="hidden" name="unit_id" value="' . $hallUnit->id . '">', false);

        $this->send(['unit_id' => $hallUnit->id, 'purpose' => ''])->assertSessionHasErrors('purpose')->assertSessionHasInput('unit_id', $hallUnit->id);
    }

    public function test_moving_an_event_keeps_its_venue_fixed(): void
    {
        $this->mainHall();
        $event = $this->myRequest();

        $this->get('/events/' . $event->id . '/reschedule')
            ->assertOk()
            ->assertSee('value="Badminton · Court 2" readonly', false)
            ->assertDontSee('name="unit_id"', false)
            ->assertDontSee('name="facility_id"', false);
    }

    public function test_time_errors_use_the_input_format_and_land_on_their_own_field(): void
    {
        $count = Booking::count();

        $this->send(['to' => '23:00'])->assertSessionHasErrors(['to' => 'Badminton closes at 10:00 PM. Pick an end time by then.'])->assertSessionDoesntHaveErrors('from');
        $this->send(['from' => '07:00'])->assertSessionHasErrors(['from' => 'Pick a start time between 8:00 AM and 9:00 PM.'])->assertSessionDoesntHaveErrors('to');
        $this->send(['from' => '22:00', 'to' => '23:00'])->assertSessionHasErrors(['from' => 'Pick a start time between 8:00 AM and 9:00 PM.']);
        $this->send(['from' => '12:00', 'to' => '10:00'])->assertSessionHasErrors(['to' => 'Pick an end time after the start time.']);
        $this->send(['from' => '09:30'])->assertSessionHasErrors(['from' => 'Use whole hours, like 9:00 AM.']);
        $this->send(['to' => '12:15'])->assertSessionHasErrors(['to' => 'Use whole hours, like 12:00 PM.']);

        $html = $this->from('/events/new')->followingRedirects()->post('/events', [
            'unit_id' => $this->court(1)->id, 'date' => '2026-12-19', 'from' => '20:00', 'to' => '23:00', 'purpose' => 'Late game',
        ])->assertOk()->getContent();

        $this->assertStringContainsString('<div id="time-to-error" class="invalid-feedback">Badminton closes at 10:00 PM. Pick an end time by then.</div>', $html);
        $this->assertStringNotContainsString('id="time-from-error"', $html);
        $this->assertSame($count, Booking::count());
    }

    public function test_member_moves_a_pending_request(): void
    {
        $event = $this->myRequest();

        $this->get('/events')->assertOk()->assertSee(route('booking.event-reschedule', ['booking' => $event->id]), false);
        $this->get('/events/' . $event->id . '/reschedule')->assertOk()->assertSee('Move your event')->assertSee('value="2026-12-19"', false);

        $this->move($event, '2026-12-20', '10:00', '14:00')->assertRedirect(route('booking.event-status'));

        $event->refresh();
        $this->assertSame('2026-12-20 10:00', $event->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2026-12-20 14:00', $event->ends_at->format('Y-m-d H:i'));
        $this->assertSame('pending', $event->status);
        $this->assertTrue($this->sentMail('Your event was moved'));
    }

    public function test_moving_checks_the_time_the_slot_and_the_owner(): void
    {
        $event = $this->myRequest();

        $this->move($event, '2026-12-19', '09:00', '12:00')->assertSessionHasErrors(['date' => 'That is the time you already have. Pick a different one.']);
        $this->move($event, '2026-12-19', '20:00', '23:00')->assertSessionHasErrors(['to' => 'Badminton closes at 10:00 PM. Pick an end time by then.']);

        Booking::create([
            'member_id' => User::where('email', 'demo2@student.tarc.edu.my')->first()->id,
            'unit_id' => $this->court(2)->id,
            'booking_as' => 'student',
            'starts_at' => '2026-12-20 10:00:00',
            'ends_at' => '2026-12-20 11:00:00',
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ]);
        $this->move($event, '2026-12-20', '09:00', '12:00')->assertSessionHasErrors(['from' => 'That venue is booked or closed at that time. Pick another time.']);

        $this->assertSame('2026-12-19 09:00', $event->fresh()->starts_at->format('Y-m-d H:i'));

        $this->actingAs(User::where('email', 'demo2@student.tarc.edu.my')->first());
        $this->get('/events/' . $event->id . '/reschedule')->assertNotFound();
        $this->move($event, '2026-12-21', '09:00', '12:00')->assertNotFound();
        $this->post('/events/' . $event->id . '/cancel')->assertNotFound();
        $this->assertSame('pending', $event->fresh()->status);
    }

    public function test_member_cancels_a_pending_request(): void
    {
        $event = $this->myRequest();

        $this->get('/events')->assertSee('action="' . route('booking.event-cancel', ['booking' => $event->id]) . '"', false)->assertSee('Keep event');

        $this->post('/events/' . $event->id . '/cancel')->assertRedirect(route('booking.event-status'));

        $event->refresh();
        $this->assertSame('cancelled', $event->status);
        $this->assertNull($event->reject_reason);
        $this->assertTrue($this->sentMail('Your event was cancelled'));

        $this->post('/events/' . $event->id . '/cancel')->assertSessionHasErrors(['event' => 'This event can no longer be cancelled.']);
        $this->move($event, '2026-12-20', '10:00', '13:00')->assertSessionHasErrors('event');
    }

    public function test_cancelling_an_approved_event_voids_unpaid_parts(): void
    {
        $event = $this->approved();
        $this->assertSame(2, $event->payments()->where('status', 'pending')->count());

        $this->post('/events/' . $event->id . '/cancel')->assertRedirect(route('booking.event-status'));

        $this->assertSame('cancelled', $event->fresh()->status);
        $this->assertSame(['cancelled', 'cancelled'], $event->payments()->orderBy('id')->pluck('status')->all());
        $this->assertSame(0, Refund::count());
    }

    public function test_cancelling_an_approved_event_refunds_the_paid_deposit_once(): void
    {
        $event = $this->approved();
        $deposit = $event->payments()->where('type', 'deposit')->first();
        $deposit->update(['status' => 'paid', 'reference' => 'pi_test_deposit', 'paid_at' => now()]);
        $event->update(['status' => 'confirmed']);

        $this->get('/events')->assertDontSee(route('booking.event-reschedule', ['booking' => $event->id]), false)->assertSee('we refund what you paid');

        $this->post('/events/' . $event->id . '/cancel')
            ->assertRedirect(route('booking.event-status'))
            ->assertSessionHas('status', 'Event cancelled. The venue is free for others now. We could not refund you automatically. The Sports Office will review your refund.');
        $this->post('/events/' . $event->id . '/cancel')->assertSessionHasErrors('event');

        $this->assertSame('cancelled', $event->fresh()->status);
        $this->assertSame('cancelled', $event->payments()->where('type', 'balance')->value('status'));
        $this->assertSame(1, Refund::count());
        $this->assertSame($deposit->id, Refund::first()->payment_id);
        $this->assertSame((float) $deposit->amount, (float) Refund::first()->amount);
    }

    public function test_moving_an_approved_event_keeps_the_due_date_rule(): void
    {
        $event = $this->approved();
        $deposit = $event->payments()->where('type', 'deposit')->first();
        $balance = $event->payments()->where('type', 'balance')->first();
        $this->assertSame('2026-12-12 09:00', $deposit->due_at->format('Y-m-d H:i'));
        $this->assertSame('2026-12-12 09:00', $balance->due_at->format('Y-m-d H:i'));

        $this->travelTo('2026-12-08 10:00:00');

        $this->move($event, '2027-01-04', '09:00', '12:00')->assertSessionHasErrors('date');
        $this->move($event, '2027-01-02', '09:00', '13:00')->assertSessionHasErrors('date');

        $this->move($event, '2027-01-02', '09:00', '12:00')->assertRedirect(route('booking.event-status'));

        $event->refresh();
        $this->assertSame('2027-01-02 09:00', $event->starts_at->format('Y-m-d H:i'));
        $this->assertSame('pending', $event->status);
        $this->assertNotNull($event->approved_by);
        $this->assertSame('2026-12-21 10:00', $deposit->fresh()->due_at->format('Y-m-d H:i'));
        $this->assertSame('2026-12-26 09:00', $balance->fresh()->due_at->format('Y-m-d H:i'));
        $this->assertSame((string) $deposit->amount, (string) $deposit->fresh()->amount);
    }

    public function test_paid_event_cannot_be_moved(): void
    {
        $event = $this->approved();
        $event->payments()->where('type', 'deposit')->update(['status' => 'paid', 'paid_at' => now()]);

        $this->get('/events/' . $event->id . '/reschedule')->assertRedirect(route('booking.event-status'));
        $this->move($event, '2026-12-26', '09:00', '12:00')->assertSessionHasErrors(['event' => 'This event can no longer be moved.']);

        $this->assertSame('2026-12-19 09:00', $event->fresh()->starts_at->format('Y-m-d H:i'));
    }

    public function test_cancelling_an_approved_event_closes_open_checkouts_and_refunds_a_finished_one(): void
    {
        $event = $this->approved();
        $deposit = $event->payments()->where('type', 'deposit')->first();
        $balance = $event->payments()->where('type', 'balance')->first();
        $deposit->update(['reference' => 'cs_paid']);
        $balance->update(['reference' => 'cs_open']);
        $stripe = $this->fakeStripe([
            'cs_paid' => ['status' => 'complete', 'payment_status' => 'paid', 'payment_intent' => 'pi_paid'],
            'cs_open' => ['status' => 'open', 'payment_status' => 'unpaid'],
        ]);

        $this->post('/events/' . $event->id . '/cancel')
            ->assertRedirect(route('booking.event-status'))
            ->assertSessionHas('status', 'Event cancelled. The venue is free for others now. Your payment is being refunded to your original payment method.');

        $posts = collect($stripe->calls)->where(0, 'post')->pluck(1)->all();
        $this->assertContains('/v1/checkout/sessions/cs_open/expire', $posts);
        $this->assertNotContains('/v1/checkout/sessions/cs_paid/expire', $posts);
        $this->assertSame(['pi_paid'], collect($stripe->calls)->where(0, 'post')->where(1, '/v1/refunds')->pluck('2.payment_intent')->all());
        $this->assertSame('cancelled', $event->fresh()->status);
        $this->assertSame('refunded', $deposit->fresh()->status);
        $this->assertSame('cancelled', $balance->fresh()->status);
        $this->assertSame($deposit->id, Refund::sole()->payment_id);
    }

    public function test_approval_landing_during_a_move_still_keeps_the_length_rule(): void
    {
        $event = $this->myRequest();
        $adminId = User::where('email', 'admin@tarc.edu.my')->value('id');

        Event::listen(TransactionBeginning::class, function () use ($event, $adminId) {
            Booking::whereKey($event->id)->update(['approved_by' => $adminId]);
        });

        $this->move($event, '2026-12-19', '09:00', '13:00')->assertSessionHasErrors('date');

        $this->assertSame('2026-12-19 12:00', $event->fresh()->ends_at->format('Y-m-d H:i'));
    }
}
