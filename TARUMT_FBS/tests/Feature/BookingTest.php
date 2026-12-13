<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\Category;
use App\Models\Closure;
use App\Models\Facility;
use App\Models\Penalty;
use App\Models\Price;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-07 10:00:00');
        $this->seed(DemoSeeder::class);
        Http::fake();
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());
    }

    private function secondUser(): User
    {
        return User::where('email', 'demo2@student.tarc.edu.my')->first();
    }

    private function court(int $number): Unit
    {
        return Unit::where('name', 'Court ' . $number)->first();
    }

    private function book(Unit $unit, string $startsAt, int $hours = 1)
    {
        return $this->post('/book', ['unit_id' => $unit->id, 'starts_at' => $startsAt, 'hours' => $hours]);
    }

    private function secondMemberBooking(): Booking
    {
        return Booking::create([
            'member_id' => $this->secondUser()->id,
            'unit_id' => $this->court(3)->id,
            'booking_as' => 'student',
            'starts_at' => '2026-12-10 15:00:00',
            'ends_at' => '2026-12-10 16:00:00',
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ]);
    }

    private function myBooking(string $startsAt, string $status = 'confirmed'): Booking
    {
        return Booking::create([
            'member_id' => $this->demoMember()->user_id,
            'unit_id' => $this->court(2)->id,
            'booking_as' => 'student',
            'starts_at' => $startsAt,
            'ends_at' => date('Y-m-d H:i:s', strtotime($startsAt) + 3600),
            'status' => $status,
            'qr_token' => Str::random(32),
        ]);
    }

    public function test_grid_shows_seven_days_of_times(): void
    {
        $this->get('/book')
            ->assertOk()
            ->assertSee('Badminton')
            ->assertSee('4 courts')
            ->assertSee('Free for you (Student)')
            ->assertDontSee('SST 6%')
            ->assertSee('Today')
            ->assertSee('13 Dec');
    }

    public function test_court_page_shows_booked_and_closed_courts_escaped(): void
    {
        Closure::create([
            'facility_id' => $this->court(4)->facility_id,
            'unit_id' => $this->court(4)->id,
            'reason' => '<b>Torn net</b>',
            'starts_at' => '2026-12-08 17:00:00',
            'ends_at' => '2026-12-08 21:00:00',
        ]);

        $html = $this->get('/book/unit/' . $this->court(1)->facility_id . '?date=2026-12-08&time=19:00')
            ->assertOk()
            ->assertSee('Courts on Tue 8 Dec · 19:00')
            ->getContent();

        $this->assertStringContainsString('&lt;b&gt;Torn net&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>Torn net</b>', $html);
        $this->assertSame(1, substr_count($html, 'slot-closed'));
        $this->assertSame(1, substr_count($html, 'slot-booked'));
        $this->assertSame(1, substr_count($html, 'aria-pressed="true"'));
    }

    public function test_student_with_a_free_price_is_confirmed_without_checkout(): void
    {
        $response = $this->book($this->court(1), '2026-12-07 12:00', 2);

        $booking = Booking::latest('id')->first();
        $response->assertRedirect(route('booking.show-ticket', ['booking' => $booking->id]));
        $response->assertSessionHas('status', 'Booked');

        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('student', $booking->booking_as);
        $this->assertSame(0, $booking->payments()->count());
        $this->assertSame($this->demoMember()->user_id, $booking->member_id);
        $this->assertSame('2026-12-07 14:00', $booking->ends_at->format('Y-m-d H:i'));
        $this->assertSame(32, strlen($booking->qr_token));
        $this->assertDatabaseHas('notifications', [
            'user_id' => $booking->member_id,
            'type' => 'booking_reminder',
            'message' => 'Your booking at Badminton Court 1 on Mon 7 Dec, 12:00 is confirmed.',
        ]);
    }

    public function test_alumni_with_a_paid_price_stays_pending_and_goes_to_checkout(): void
    {
        $this->demoMember()->studentProfile()->delete();
        $this->demoMember()->alumniProfile()->create([
            'graduation_year' => 2020,
            'former_programme' => 'Diploma in Computer Science',
            'alumni_id' => 'A0001',
            'verified_at' => now(),
        ]);

        $response = $this->book($this->court(1), '2026-12-07 12:00');

        $booking = Booking::latest('id')->first();
        $response->assertRedirect(route('payment.checkout', ['booking' => $booking->id]));

        $this->assertSame('pending', $booking->status);
        $this->assertSame('alumni', $booking->booking_as);
    }

    public function test_double_booking_the_same_court_sends_member_to_alternatives(): void
    {
        $this->actingAs($this->secondUser());
        $count = Booking::count();

        $this->book($this->court(1), '2026-12-08 19:00')
            ->assertRedirect(route('booking.alternatives', ['unit' => $this->court(1)->id, 'starts_at' => '2026-12-08 19:00', 'hours' => 1]));

        $this->book($this->court(1), '2026-12-08 18:00', 2)->assertRedirectContains('/book/full');

        $this->assertSame($count, Booking::count());
    }

    public function test_cancelled_booking_frees_the_court(): void
    {
        Booking::where('unit_id', $this->court(1)->id)->update(['status' => 'cancelled']);

        $this->book($this->court(1), '2026-12-08 19:00')->assertRedirectContains('/ticket');
    }

    public function test_alternatives_page_lists_other_courts_and_nearest_times(): void
    {
        $this->actingAs($this->secondUser());

        $this->get('/book/full?unit=' . $this->court(1)->id . '&starts_at=2026-12-08%2019:00&hours=1')
            ->assertOk()
            ->assertSee('19:00 is not free')
            ->assertSee('Court 2')
            ->assertSee('Same day, 1 h earlier');
    }

    public function test_closure_blocks_booking(): void
    {
        Closure::create([
            'facility_id' => $this->court(2)->facility_id,
            'unit_id' => null,
            'reason' => 'Hall maintenance',
            'starts_at' => '2026-12-07 08:00:00',
            'ends_at' => '2026-12-07 22:00:00',
        ]);

        $this->book($this->court(2), '2026-12-07 14:00')->assertRedirectContains('/book/full');
    }

    public function test_banned_member_is_sent_to_the_banned_page(): void
    {
        Penalty::create([
            'member_id' => $this->demoMember()->user_id,
            'amount' => 0,
            'reason' => 'No-show on Sat 5 Dec',
            'type' => 'ban',
            'ends_at' => '2026-12-10 00:00:00',
            'status' => 'active',
        ]);

        $count = Booking::count();

        $this->book($this->court(1), '2026-12-08 09:00')->assertRedirectContains('/book/banned');
        $this->assertSame($count, Booking::count());

        $this->get('/book/banned')
            ->assertOk()
            ->assertSee('You can book again from Thu 10 Dec, 00:00.')
            ->assertSee('No-show on Sat 5 Dec');
    }

    public function test_booking_asks_the_member_eligibility_api_about_bans(): void
    {
        Http::swap(new HttpFactory);
        Http::fake(['*/api/member/eligibility*' => Http::response([
            'status' => 200,
            'status_message' => 'Member Found',
            'data' => ['userID' => $this->demoMember()->user_id, 'banned' => true, 'banUntil' => '2026-12-10 00:00:00'],
        ])]);

        $count = Booking::count();

        $this->book($this->court(1), '2026-12-08 09:00')->assertRedirectContains('/book/banned');
        $this->assertSame($count, Booking::count());

        Http::assertSent(fn ($request) => str_contains($request->url(), '/api/member/eligibility')
            && $request['userID'] == $this->demoMember()->user_id
            && str_starts_with($request['requestID'], 'M3-'));
    }

    public function test_eligibility_api_saying_not_banned_lets_the_member_book(): void
    {
        Http::swap(new HttpFactory);
        Http::fake(['*/api/member/eligibility*' => Http::response([
            'status' => 200,
            'status_message' => 'Member Found',
            'data' => ['userID' => $this->demoMember()->user_id, 'banned' => false, 'banUntil' => null],
        ])]);

        // A local ban row is ignored when M1's API answers: M1 decides.
        Penalty::create([
            'member_id' => $this->demoMember()->user_id,
            'amount' => 0,
            'reason' => 'Ban M1 has lifted',
            'type' => 'ban',
            'ends_at' => '2026-12-10 00:00:00',
            'status' => 'active',
        ]);

        $this->book($this->court(1), '2026-12-07 12:00')->assertRedirectContains('/ticket');
    }

    public function test_expired_ban_does_not_block_booking(): void
    {
        Penalty::create([
            'member_id' => $this->demoMember()->user_id,
            'amount' => 0,
            'reason' => 'Old ban',
            'type' => 'ban',
            'ends_at' => '2026-12-06 00:00:00',
            'status' => 'active',
        ]);

        $this->book($this->court(1), '2026-12-07 12:00')->assertRedirectContains('/ticket');
    }

    public function test_ban_without_an_end_date_blocks_booking(): void
    {
        Penalty::create([
            'member_id' => $this->demoMember()->user_id,
            'amount' => 0,
            'reason' => 'Repeated no-shows',
            'type' => 'ban',
            'ends_at' => null,
            'status' => 'active',
        ]);

        $this->book($this->court(1), '2026-12-08 09:00')->assertRedirectContains('/book/banned');

        $this->get('/book/banned')
            ->assertOk()
            ->assertSee('This ban has no end date.')
            ->assertSee('Repeated no-shows');
    }

    public function test_appealed_ban_blocks_but_a_fine_does_not(): void
    {
        $penalty = Penalty::create([
            'member_id' => $this->demoMember()->user_id,
            'amount' => 0,
            'reason' => 'No-show on Sat 5 Dec',
            'type' => 'ban',
            'ends_at' => '2026-12-10 00:00:00',
            'status' => 'appealed',
        ]);

        $this->book($this->court(1), '2026-12-07 12:00')->assertRedirectContains('/book/banned');

        $penalty->update(['type' => 'fine', 'amount' => 12, 'status' => 'active']);

        $this->book($this->court(1), '2026-12-07 12:00')->assertRedirectContains('/ticket');
    }

    public function test_role_not_allowed_on_facility_cannot_book(): void
    {
        $this->demoMember()->studentProfile()->delete();

        $this->book($this->court(1), '2026-12-08 09:00')->assertSessionHasErrors('unit_id');
        $this->assertNull(Booking::where('booking_as', 'public')->first());
    }

    public function test_unverified_or_rejected_alumni_book_as_public(): void
    {
        $alumni = fn () => $this->actingAs(User::where('email', 'demo.alumni@example.com')->first());
        $profile = User::where('email', 'demo.alumni@example.com')->first()->member->alumniProfile;

        $profile->update(['verified_at' => null, 'verified_by' => null]);
        $alumni()->book($this->court(1), '2026-12-08 09:00')->assertSessionHasErrors(['unit_id' => 'Public members cannot book Badminton.']);

        $profile->update(['verified_at' => now(), 'rejected_at' => now()]);
        $alumni()->book($this->court(1), '2026-12-08 09:00')->assertSessionHasErrors(['unit_id' => 'Public members cannot book Badminton.']);

        $profile->update(['rejected_at' => null]);
        $alumni()->book($this->court(1), '2026-12-08 09:00')->assertRedirectContains('/checkout');
        $this->assertSame('alumni', Booking::latest('id')->first()->booking_as);
    }

    public function test_bad_input_is_rejected(): void
    {
        $this->book($this->court(1), '2026-12-08 09:30')->assertSessionHasErrors('starts_at');
        $this->book($this->court(1), '2026-12-06 09:00')->assertSessionHasErrors('starts_at');
        $this->book($this->court(1), '2026-12-20 09:00')->assertSessionHasErrors('starts_at');
        $this->book($this->court(1), '2026-12-08 21:00', 2)->assertSessionHasErrors('starts_at');
        $this->book($this->court(1), '2026-12-08 09:00', 3)->assertSessionHasErrors('hours');
    }

    public function test_shared_session_books_spots_until_full(): void
    {
        $gym = Facility::create([
            'category_id' => Category::first()->id,
            'name' => 'Gymnasium',
            'building' => 'Sports Complex',
            'booking_mode' => 'shared',
            'opens_at' => '08:00',
            'closes_at' => '22:00',
        ]);
        $floor = Unit::create(['facility_id' => $gym->id, 'name' => 'Gym Floor', 'floor' => '1F', 'min_pax' => 1, 'max_pax' => 2]);
        Price::create(['facility_id' => $gym->id, 'role' => 'student', 'day_type' => 'weekday', 'amount' => 3]);

        $this->get('/book/session/' . $gym->id)->assertOk()->assertSee('2 of 2 left');

        $this->book($floor, '2026-12-07 12:00', 2)->assertRedirectContains('/checkout');
        $this->assertSame('2026-12-07 13:00', Booking::latest('id')->first()->ends_at->format('Y-m-d H:i'));

        $this->get('/book/session/' . $gym->id)->assertOk()->assertSee('1 of 2 left');
        Booking::latest('id')->first()->update(['member_id' => User::where('email', 'demo.alumni@example.com')->first()->id]);

        $this->book($floor, '2026-12-07 12:00')->assertRedirectContains('/checkout');
        $this->actingAs($this->secondUser())->book($floor, '2026-12-07 12:00')->assertRedirectContains('/book/full');
    }

    public function test_my_bookings_lists_upcoming_and_past(): void
    {
        $this->myBooking('2026-12-01 09:00:00');

        $this->get('/bookings')
            ->assertOk()
            ->assertSee('Upcoming · 3')
            ->assertSee('Badminton Court 1');

        $this->get('/bookings?filter=past')->assertOk()->assertSee('09:00-10:00')->assertDontSee('19:00-20:00');
        $this->get('/bookings?filter=nope')->assertSessionHasErrors('filter');

        $this->actingAs(User::where('email', 'demo.alumni@example.com')->first());
        $this->get('/bookings')->assertOk()->assertSee('Pay now');
    }

    public function test_my_bookings_are_split_into_pages_of_five(): void
    {
        $this->myBooking('2026-12-12 09:00:00');
        $this->myBooking('2026-12-13 09:00:00');
        $this->myBooking('2026-12-14 09:00:00');

        $this->get('/bookings')
            ->assertOk()
            ->assertSee('Upcoming · 6')
            ->assertSee('Sat 12 Dec')
            ->assertDontSee('Mon 14 Dec')
            ->assertSee(e(route('booking.my-bookings', ['page' => 2])) . '#bookings-list', false)
            ->assertDontSee('Show more');

        $this->get('/bookings?page=2')->assertOk()->assertSee('Mon 14 Dec')->assertDontSee('Sat 12 Dec');
        $this->get('/bookings?page=99')->assertOk()->assertSee('Mon 14 Dec');
        $this->get('/bookings?show=0')->assertSessionHasErrors('show');
    }

    public function test_event_requests_follow_the_selected_tab(): void
    {
        $event = fn (string $purpose, string $startsAt, string $status) => Booking::create([
            'member_id' => $this->demoMember()->user_id,
            'unit_id' => $this->court(2)->id,
            'booking_as' => 'student',
            'purpose' => $purpose,
            'starts_at' => $startsAt,
            'ends_at' => date('Y-m-d H:i:s', strtotime($startsAt) + 3600),
            'status' => $status,
        ]);

        $event('Coming Cup', '2026-12-09 09:00:00', 'pending');
        $event('Called Off Cup', '2026-12-09 12:00:00', 'cancelled');
        $event('Old Cup', '2026-12-01 09:00:00', 'confirmed');

        $this->get('/bookings')->assertOk()->assertSee('Coming Cup')->assertDontSee('Called Off Cup')->assertDontSee('Old Cup');
        $this->get('/bookings?filter=past')->assertOk()->assertSee('Old Cup')->assertDontSee('Coming Cup')->assertDontSee('Called Off Cup');
        $this->get('/bookings?filter=cancelled')->assertOk()->assertSee('Called Off Cup')->assertDontSee('Coming Cup')->assertDontSee('Old Cup');
    }

    public function test_booking_pay_event_and_match_actions_ask_first(): void
    {
        $modal = 'data-confirm-modal';

        $this->get('/book/unit/' . $this->court(1)->facility_id . '?date=2026-12-07&time=12:00')
            ->assertSee('id="court-pick" class="card h-100" aria-labelledby="pick-title"', false)
            ->assertSee('data-confirm-title="Book Court 1?"', false)
            ->assertSee($modal, false);
        $this->get('/events/new')->assertSee('data-confirm-title="Send this request?"', false)->assertSee($modal, false);
        $this->get('/matches')->assertSee('data-confirm-title="Join Badminton', false)->assertSee($modal, false);

        $this->actingAs(User::where('email', 'demo.alumni@example.com')->first());
        $this->book($this->court(1), '2026-12-07 12:00');
        $this->get('/bookings')->assertSee('data-confirm-title="Pay for Badminton Court 1, Mon 7 Dec 12:00?"', false)->assertSee($modal, false);
    }

    public function test_slot_states_json_follows_new_bookings(): void
    {
        $url = '/book/' . $this->court(1)->facility_id . '/slots?date=2026-12-07';

        $this->getJson($url)->assertOk()
            ->assertJsonStructure(['date', 'status', 'cells' => [['time', 'state', 'label', 'href']]])
            ->assertJsonPath('date', '2026-12-07')
            ->assertJsonFragment(['time' => '12:00', 'state' => 'free', 'label' => '4 open', 'href' => null]);

        foreach ([1, 2, 3, 4] as $number) {
            Booking::create([
                'member_id' => $this->secondUser()->id,
                'unit_id' => $this->court($number)->id,
                'booking_as' => 'student',
                'starts_at' => '2026-12-07 12:00:00',
                'ends_at' => '2026-12-07 13:00:00',
                'status' => 'confirmed',
                'qr_token' => Str::random(32),
            ]);
        }

        $this->getJson($url)->assertOk()->assertJsonFragment([
            'time' => '12:00',
            'state' => 'booked',
            'label' => 'Full',
            'href' => route('booking.alternatives', ['unit' => $this->court(1)->id, 'starts_at' => '2026-12-07 12:00', 'hours' => 1]),
        ]);

        $this->getJson('/book/' . $this->court(1)->facility_id . '/slots?date=2026-12-30')->assertNotFound();
        $this->getJson('/book/' . $this->court(1)->facility_id . '/slots?date=nope')->assertStatus(422);
        $this->getJson('/book/' . Facility::where('name', 'Gymnasium')->first()->id . '/slots?date=2026-12-07')->assertNotFound();
        $this->getJson('/book/999999/slots?date=2026-12-07')->assertNotFound();

        Auth::logout();
        $this->getJson($url)->assertUnauthorized();
    }

    public function test_booking_status_json_only_lists_my_bookings(): void
    {
        $mine = $this->myBooking('2026-12-12 09:00:00');
        $other = $this->secondMemberBooking();

        $bookings = $this->getJson('/bookings/statuses')->assertOk()->json('bookings');
        $ids = collect($bookings)->pluck('id');

        $this->assertSame(['id', 'status', 'label'], array_keys($bookings[0]));
        $this->assertTrue($ids->contains($mine->id));
        $this->assertFalse($ids->contains($other->id));
        $this->getJson('/bookings/statuses')->assertJsonFragment(['id' => $mine->id, 'status' => 'confirmed', 'label' => 'Confirmed']);

        $mine->update(['status' => 'checked_in']);
        $this->getJson('/bookings/statuses')->assertJsonFragment(['id' => $mine->id, 'status' => 'checked-in', 'label' => 'Checked-in']);

        BookingParticipant::create(['booking_id' => $other->id, 'member_id' => $this->demoMember()->user_id]);
        $this->getJson('/bookings/statuses')->assertJsonFragment(['id' => $other->id, 'status' => 'confirmed']);

        $this->get('/bookings?show=9')->assertSee('data-booking-status="' . $mine->id . '"', false)->assertSee('data-live-bookings="/bookings/statuses"', false);

        Auth::logout();
        $this->getJson('/bookings/statuses')->assertUnauthorized();
    }

    public function test_old_ticket_link_opens_the_next_booking(): void
    {
        $next = $this->demoMember()->bookings()->whereNull('purpose')->orderBy('starts_at')->first();

        $this->get('/bookings/ticket')->assertRedirect(route('booking.show-ticket', ['booking' => $next->id]));
        $this->get('/bookings/manage')->assertRedirect(route('booking.manage', ['booking' => $next->id]));
    }

    public function test_ticket_shows_a_qr_code_for_the_token(): void
    {
        $booking = $this->myBooking('2026-12-09 09:00:00');

        $this->get('/bookings/' . $booking->id . '/ticket')
            ->assertOk()
            ->assertSee('Your ticket: Badminton Court 2')
            ->assertSee('data-qr="' . $booking->qr_token . '"', false)
            ->assertSee('src="' . asset('js/qrcode.min.js') . '"', false)
            ->assertDontSee('cdnjs', false)
            ->assertDontSee('qrcodejs', false)
            ->assertDontSee('api.qrserver.com', false);
    }

    public function test_qr_component_escapes_its_value(): void
    {
        $html = Blade::render('<x-qr :value="$value" :size="200" />', ['value' => 'a"b<c>']);

        $this->assertStringContainsString('data-qr="a&quot;b&lt;c&gt;"', $html);
        $this->assertStringContainsString('data-qr-size="200"', $html);
        $this->assertStringNotContainsString('a"b<c>', $html);
    }

    public function test_cancel_more_than_two_hours_before_start_works(): void
    {
        $booking = $this->myBooking('2026-12-07 13:00:00');

        $this->post('/bookings/' . $booking->id . '/cancel')->assertRedirect(route('booking.my-bookings'));
        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_cut_off_blocks_cancel_inside_two_hours(): void
    {
        $booking = $this->myBooking('2026-12-07 11:00:00');

        $this->post('/bookings/' . $booking->id . '/cancel')->assertSessionHasErrors('booking');
        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_cut_off_blocks_reschedule_inside_two_hours(): void
    {
        $booking = $this->myBooking('2026-12-07 11:00:00');

        $this->post('/bookings/' . $booking->id . '/reschedule', ['starts_at' => '2026-12-09 09:00'])->assertSessionHasErrors('booking');
        $this->assertSame('2026-12-07 11:00', $booking->fresh()->starts_at->format('Y-m-d H:i'));
    }

    public function test_reschedule_moves_a_confirmed_booking_to_a_free_time(): void
    {
        $booking = $this->myBooking('2026-12-07 14:00:00');

        $this->get('/bookings/' . $booking->id . '/manage')->assertOk()->assertSee('Change your booking');

        $this->post('/bookings/' . $booking->id . '/reschedule', ['starts_at' => '2026-12-07 16:00'])
            ->assertRedirect(route('booking.show-ticket', ['booking' => $booking->id]));

        $booking->refresh();
        $this->assertSame('2026-12-07 16:00', $booking->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2026-12-07 17:00', $booking->ends_at->format('Y-m-d H:i'));
        $this->assertSame('confirmed', $booking->status);
    }

    public function test_reschedule_to_a_taken_time_is_blocked(): void
    {
        $booking = $this->myBooking('2026-12-07 14:00:00');
        $this->myBooking('2026-12-07 16:00:00')->update(['member_id' => $this->secondUser()->id]);

        $this->post('/bookings/' . $booking->id . '/reschedule', ['starts_at' => '2026-12-07 16:00'])
            ->assertSessionHasErrors(['starts_at' => 'That time was just taken. Please pick another.']);
        $this->assertSame('2026-12-07 14:00', $booking->fresh()->starts_at->format('Y-m-d H:i'));
    }

    public function test_pending_booking_cannot_be_rescheduled(): void
    {
        $booking = $this->myBooking('2026-12-07 14:00:00', 'pending');

        $this->post('/bookings/' . $booking->id . '/reschedule', ['starts_at' => '2026-12-07 16:00'])->assertSessionHasErrors('booking');
    }

    public function test_another_members_booking_returns_404(): void
    {
        $booking = $this->myBooking('2026-12-10 15:00:00');
        $this->actingAs($this->secondUser());

        $this->get('/bookings/' . $booking->id . '/ticket')->assertNotFound();
        $this->get('/bookings/' . $booking->id . '/manage')->assertNotFound();
        $this->post('/bookings/' . $booking->id . '/cancel')->assertNotFound();
        $this->post('/bookings/' . $booking->id . '/reschedule', ['starts_at' => '2026-12-11 09:00'])->assertNotFound();
        $this->get('/bookings/999999/ticket')->assertNotFound();

        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_participant_can_see_the_ticket_but_not_change_it(): void
    {
        $booking = $this->secondMemberBooking();
        BookingParticipant::create(['booking_id' => $booking->id, 'member_id' => $this->demoMember()->user_id]);

        $this->get('/bookings/' . $booking->id . '/ticket')->assertOk()->assertDontSee('Reschedule');
        $this->get('/bookings/' . $booking->id . '/manage')->assertNotFound();
        $this->post('/bookings/' . $booking->id . '/cancel')->assertNotFound();
    }

    public function test_event_booking_cannot_be_managed_here(): void
    {
        $event = $this->demoMember()->bookings()->whereNotNull('purpose')->first();

        $this->get('/bookings/' . $event->id . '/ticket')->assertOk();
        $this->get('/bookings/' . $event->id . '/manage')->assertNotFound();
        $this->post('/bookings/' . $event->id . '/cancel')->assertNotFound();
        $this->post('/bookings/' . $event->id . '/reschedule', ['starts_at' => '2026-12-09 09:00'])->assertNotFound();

        $this->assertSame('confirmed', $event->fresh()->status);
    }

    public function test_reschedule_from_weekday_to_weekend_is_blocked(): void
    {
        $this->travelTo('2026-12-10 21:30:00');
        $booking = $this->myBooking('2026-12-11 09:00:00');

        $this->post('/bookings/' . $booking->id . '/reschedule', ['starts_at' => '2026-12-12 09:00'])
            ->assertSessionHasErrors(['starts_at' => 'This move changes the price. Cancel and book again instead.']);
        $this->assertSame('2026-12-11 09:00', $booking->fresh()->starts_at->format('Y-m-d H:i'));
    }

    public function test_unpaid_pending_booking_stops_blocking_after_the_hold(): void
    {
        Booking::create([
            'member_id' => $this->secondUser()->id,
            'unit_id' => $this->court(1)->id,
            'booking_as' => 'student',
            'starts_at' => '2026-12-07 12:00:00',
            'ends_at' => '2026-12-07 13:00:00',
            'status' => 'pending',
            'qr_token' => Str::random(32),
        ]);

        $this->book($this->court(1), '2026-12-07 12:00')->assertRedirectContains('/book/full');

        $this->travel(16)->minutes();

        $this->book($this->court(1), '2026-12-07 12:00')->assertRedirectContains('/ticket');
    }

    public function test_seeded_shared_session_page_opens(): void
    {
        $this->get('/book/session')->assertOk()->assertSee('Gym');
    }

    public function test_booking_pages_without_params_go_to_the_grid(): void
    {
        $this->get('/book/unit')->assertRedirect(route('booking.grid'));
        $this->get('/book/full')->assertRedirect(route('booking.grid'));
    }

    public function test_second_demo_member_is_seeded(): void
    {
        $this->assertTrue(User::where('email', 'demo2@student.tarc.edu.my')->exists());
        $alumni = User::where('email', 'demo.alumni@example.com')->first()->member;

        $this->assertNotNull($alumni->alumniProfile);
        $this->assertSame(1, $alumni->bookings()->where('status', 'pending')->where('booking_as', 'alumni')->count());
    }

    public function test_member_cannot_book_two_courts_at_the_same_time(): void
    {
        $this->myBooking('2026-12-07 14:00:00');
        $count = Booking::count();

        $this->book($this->court(1), '2026-12-07 14:00')
            ->assertSessionHasErrors(['starts_at' => 'You already have a booking at 14:00-15:00 (Badminton Court 2).']);

        $this->assertSame($count, Booking::count());
    }

    public function test_free_student_is_not_stopped_by_unpaid_holds(): void
    {
        $this->demoMember()->bookings()->whereNull('purpose')->delete();
        $this->myBooking('2026-12-07 14:00:00', 'pending');
        $this->myBooking('2026-12-07 16:00:00', 'pending');

        $this->book($this->court(1), '2026-12-08 09:00')->assertRedirectContains('/ticket');
        $this->assertSame('confirmed', Booking::latest('id')->first()->status);
    }

    public function test_alumni_with_two_unpaid_holds_is_refused_and_sees_both_links(): void
    {
        $this->actingAs(User::where('email', 'demo.alumni@example.com')->first());
        $seeded = Booking::where('booking_as', 'alumni')->where('status', 'pending')->sole();

        $this->book($this->court(1), '2026-12-07 14:00')->assertRedirectContains('/checkout');
        $second = Booking::latest('id')->first();
        $count = Booking::count();

        $page = '/book/unit/' . $this->court(1)->facility_id . '?date=2026-12-08&time=09:00';
        $this->from($page)->book($this->court(1), '2026-12-08 09:00')
            ->assertRedirect($page)
            ->assertSessionHasErrors(['starts_at' => 'Finish paying or cancel these first:']);
        $this->assertSame($count, Booking::count());

        $this->from($page)->followingRedirects()->book($this->court(1), '2026-12-08 09:00')
            ->assertSee('Finish paying or cancel these first:')
            ->assertSee('Badminton Court 1 · Mon 7 Dec 14:00')
            ->assertSee('Badminton Court 2 · Sat 12 Dec 10:00')
            ->assertSee(route('payment.checkout', ['booking' => $seeded->id]), false)
            ->assertSee(route('booking.manage', ['booking' => $seeded->id]), false)
            ->assertSee(route('payment.checkout', ['booking' => $second->id]), false)
            ->assertSee(route('booking.manage', ['booking' => $second->id]), false);

        $second->payments()->create(['type' => 'booking', 'status' => 'paid', 'subtotal' => 10, 'sst' => 0, 'fee' => 0, 'amount' => 10, 'paid_at' => now()]);

        $this->book($this->court(1), '2026-12-08 09:00')->assertRedirectContains('/checkout');
    }

    public function test_booking_form_is_rate_limited(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post('/book')->assertRedirect();
        }

        $this->post('/book')->assertStatus(429);
    }

    public function test_reschedule_rechecks_the_status_under_the_lock(): void
    {
        $booking = $this->myBooking('2026-12-07 14:00:00');
        $this->changeOnFirstLoad($booking, ['status' => 'cancelled']);

        $this->post('/bookings/' . $booking->id . '/reschedule', ['starts_at' => '2026-12-07 16:00'])
            ->assertSessionHasErrors(['booking' => 'This booking is cancelled, so it cannot be changed.']);
        $this->assertSame('2026-12-07 14:00', $booking->fresh()->starts_at->format('Y-m-d H:i'));
    }

    public function test_reschedule_rechecks_the_cut_off_under_the_lock(): void
    {
        $booking = $this->myBooking('2026-12-07 14:00:00');
        $this->changeOnFirstLoad($booking, ['starts_at' => '2026-12-07 11:00:00', 'ends_at' => '2026-12-07 12:00:00']);

        $this->post('/bookings/' . $booking->id . '/reschedule', ['starts_at' => '2026-12-07 16:00'])
            ->assertSessionHasErrors(['booking' => 'Changes close 2 hours before the start time.']);
        $this->assertSame('2026-12-07 11:00', $booking->fresh()->starts_at->format('Y-m-d H:i'));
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

    public function test_guest_is_sent_to_login(): void
    {
        Auth::logout();

        $this->get('/bookings')->assertRedirect(route('login'));
        $this->post('/book')->assertRedirect(route('login'));
    }

    public function test_banned_page_shows_the_next_open_hour_by_court(): void
    {
        Penalty::create([
            'member_id' => $this->demoMember()->user_id,
            'amount' => 0,
            'reason' => 'No-show on Sat 5 Dec',
            'type' => 'ban',
            'ends_at' => '2026-12-10 00:00:00',
            'status' => 'active',
        ]);
        $this->travelTo('2026-12-07 22:30:00');

        $this->get('/book/banned?facility=' . $this->court(1)->facility_id)
            ->assertOk()
            ->assertSeeText('Next open hour: Tue 8 Dec · 08:00')
            ->assertSee('Court 1')
            ->assertSee('Open');
    }

    public function test_change_link_hides_inside_the_cut_off_and_the_next_ticket_draws_its_qr(): void
    {
        $booking = $this->demoMember()->bookings()->where('unit_id', $this->court(1)->id)->first();
        $manage = route('booking.manage', ['booking' => $booking->id]);

        $this->travelTo('2026-12-08 16:30:00');
        $this->get('/bookings')
            ->assertOk()
            ->assertSee($manage, false)
            ->assertSee('data-qr="' . $booking->qr_token . '"', false)
            ->assertSee('Open ticket');

        $this->travelTo('2026-12-08 17:30:00');
        $this->get('/bookings')->assertOk()->assertDontSee($manage, false);
    }

    public function test_cancel_asks_first_and_too_late_shows_one_message(): void
    {
        $booking = $this->demoMember()->bookings()->where('unit_id', $this->court(1)->id)->first();

        $cancelForm = 'action="' . route('booking.cancel', ['booking' => $booking->id]) . '" method="post"';

        foreach (['/bookings', '/bookings/' . $booking->id . '/ticket'] as $page) {
            $this->get($page)
                ->assertOk()
                ->assertSee('data-bs-target="#cancel-' . $booking->id . '"', false)
                ->assertSee($cancelForm, false)
                ->assertSee('Cancel Badminton Court 1, Tue 8 Dec 19:00?')
                ->assertSee('Keep booking')
                ->assertSee('If you paid, we refund you automatically.');
        }

        $this->get('/bookings/' . $booking->id . '/manage')
            ->assertOk()
            ->assertDontSee('Cancel instead')
            ->assertDontSee($cancelForm, false);

        $this->from('/bookings/' . $booking->id . '/ticket')->post('/bookings/' . $booking->id . '/cancel')->assertRedirect(route('booking.my-bookings'));
        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_upcoming_cards_show_reschedule_cancel_and_qr(): void
    {
        $booking = $this->demoMember()->bookings()->where('unit_id', $this->court(1)->id)->first();

        $html = $this->get('/bookings')->assertOk()->assertSee('Show this QR at the counter to check in.')->getContent();

        $this->assertStringContainsString('href="' . route('booking.manage', ['booking' => $booking->id]) . '" class="btn btn-secondary">Reschedule</a>', $html);
        $this->assertStringContainsString('href="' . route('booking.show-ticket', ['booking' => $booking->id]) . '" class="btn btn-secondary">Show QR</a>', $html);
        $this->assertSame(3, preg_match_all('/class="modal fade" id="cancel-\d+"/', $html));

        $booking->update(['starts_at' => '2026-12-07 11:00:00', 'ends_at' => '2026-12-07 12:00:00']);
        $this->get('/bookings')->assertOk()
            ->assertDontSee('data-bs-target="#cancel-' . $booking->id . '"', false)
            ->assertSee("You can't cancel or reschedule within 2 hours of the start.");
        $this->from('/bookings')->post('/bookings/' . $booking->id . '/cancel')->assertRedirect('/bookings');
        $this->get('/bookings')->assertSee('Changes close 2 hours before the start time.');
    }

    public function test_event_ticket_has_no_court_changes(): void
    {
        $event = $this->demoMember()->bookings()->whereNotNull('purpose')->first();

        $this->get('/bookings/' . $event->id . '/ticket')->assertOk()->assertDontSee('Reschedule')->assertDontSee('data-bs-target="#cancel-', false);
    }

    public function test_reschedule_shows_the_current_time_greyed_and_refuses_it(): void
    {
        $booking = $this->myBooking('2026-12-07 14:00:00');

        $html = $this->get('/bookings/' . $booking->id . '/manage')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<button type="button" class="slot slot-booked" data-starts="2026-12-07 14:00"[^>]*disabled/', $html);
        $this->assertStringContainsString('<span class="slot-label">Current</span>', $html);
        $this->assertStringContainsString('class="col-12"', $html);

        $this->post('/bookings/' . $booking->id . '/reschedule', ['starts_at' => '2026-12-07 14:00'])
            ->assertSessionHasErrors(['starts_at' => 'That is your current time. Pick a different one.']);
    }

    public function test_too_late_reschedule_shows_one_message(): void
    {
        $booking = $this->demoMember()->bookings()->where('unit_id', $this->court(1)->id)->first();

        $this->travelTo('2026-12-08 17:30:00');
        $html = $this->from('/bookings/' . $booking->id . '/manage')->followingRedirects()
            ->post('/bookings/' . $booking->id . '/reschedule', ['starts_at' => '2026-12-09 09:00'])
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($html, 'Changes close 2 hours'));
        $this->assertStringContainsString('<fieldset class="card-body opacity-50" disabled>', $html);
    }
}
