<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\Member;
use App\Models\Notification;
use App\Models\OpenMatch;
use App\Models\Penalty;
use App\Models\StaffProfile;
use App\Models\Unit;
use App\Models\User;
use App\Services\BookingRules;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingPlayersTest extends TestCase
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

    private function court(): Unit
    {
        return Unit::where('name', 'Court 1')->first();
    }

    private function book(array $fields)
    {
        return $this->post('/book', array_merge(['unit_id' => $this->court()->id, 'starts_at' => '2026-12-07 12:00', 'hours' => 1], $fields));
    }

    private function staffMember(): Member
    {
        $user = User::create(['name' => 'Siti Staff', 'email' => 'siti@tarc.edu.my', 'password' => 'password', 'status' => 'active', 'email_verified_at' => now()]);
        $member = Member::create(['user_id' => $user->id, 'member_no' => 'M9600', 'joined_at' => now(), 'email' => $user->email]);
        StaffProfile::create(['member_id' => $member->user_id, 'staff_id' => 'ST1234', 'department' => 'FOCS']);

        return $member;
    }

    public function test_court_page_asks_how_many_players(): void
    {
        $this->get('/book/unit/' . $this->court()->facility_id . '?date=2026-12-07&time=12:00')
            ->assertOk()
            ->assertSee('How many players?')
            ->assertSee('Badminton needs at least 2 players.')
            ->assertSee('Empty rows go on Open matches for others to join.')
            ->assertDontSee('Open places for others to join')
            ->assertDontSee('name="open_places"', false);
    }

    public function test_enough_players_books_without_ids(): void
    {
        $this->book(['players' => 3])->assertRedirect();

        $booking = Booking::latest('id')->first();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame(0, $booking->bookingParticipants()->count());
        $this->assertSame(3, $booking->openMatch->target_pax);
    }

    public function test_missing_player_is_added_by_student_id(): void
    {
        $second = User::where('email', 'demo2@student.tarc.edu.my')->first();

        $this->book(['players' => 2, 'player_ids' => [' 24wmr09002 ']])->assertRedirect();

        $booking = Booking::latest('id')->first();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame([$second->id], $booking->bookingParticipants()->pluck('member_id')->all());
        $this->assertNull($booking->openMatch);
    }

    public function test_missing_player_is_added_by_staff_id(): void
    {
        $staff = $this->staffMember();

        $this->book(['players' => 2, 'player_ids' => ['ST1234']])->assertRedirect();

        $this->assertSame([$staff->user_id], Booking::latest('id')->first()->bookingParticipants()->pluck('member_id')->all());
    }

    public function test_bad_ids_are_refused_on_their_own_field(): void
    {
        $count = Booking::count();

        $this->book(['players' => 2, 'player_ids' => ['NOPE999']])
            ->assertSessionHasErrors(['player_ids.0' => 'No member has this student or staff ID.']);
        $this->book(['players' => 2, 'player_ids' => ['24WMR00001']])
            ->assertSessionHasErrors(['player_ids.0' => 'That is your own ID. Add the other players.']);
        $this->book(['players' => 1])
            ->assertSessionHasErrors(['players' => 'Badminton needs at least 2 players.']);
        $this->book(['players' => 5])->assertSessionHasErrors('players');
        $this->book(['players' => 0])->assertSessionHasErrors('players');

        $this->assertSame($count, Booking::count());
    }

    public function test_the_same_player_cannot_be_added_twice(): void
    {
        $this->court()->update(['min_pax' => 3]);
        $count = Booking::count();

        $this->book(['players' => 3, 'player_ids' => ['24WMR09002', '24wmr09002']])
            ->assertSessionHasErrors(['player_ids.1' => 'You already added this player.']);

        $this->assertSame($count, Booking::count());
    }

    public function test_banned_or_inactive_player_cannot_be_added(): void
    {
        $second = User::where('email', 'demo2@student.tarc.edu.my')->first();
        $count = Booking::count();

        Penalty::create(['member_id' => $second->id, 'amount' => 0, 'reason' => 'No-shows', 'type' => 'ban', 'ends_at' => '2026-12-14 00:00:00', 'status' => 'active']);
        $this->book(['players' => 2, 'player_ids' => ['24WMR09002']])
            ->assertSessionHasErrors(['player_ids.0' => 'This member cannot be added to a booking right now.']);

        Penalty::query()->delete();
        $second->update(['status' => 'suspended']);
        $this->book(['players' => 2, 'player_ids' => ['24WMR09002']])
            ->assertSessionHasErrors(['player_ids.0' => 'This member cannot be added to a booking right now.']);

        $this->assertSame($count, Booking::count());
    }

    public function test_empty_places_are_posted_as_an_open_match(): void
    {
        $this->book(['players' => 2])->assertRedirect();

        $booking = Booking::latest('id')->first();
        $match = OpenMatch::where('booking_id', $booking->id)->first();
        $this->assertSame('open', $match->status);
        $this->assertSame(2, $match->target_pax);

        $this->get('/matches')->assertSee('Badminton Court 1')->assertSee('1 of 2 players');
    }

    public function test_empty_rows_beyond_the_known_players_are_open_places(): void
    {
        $second = User::where('email', 'demo2@student.tarc.edu.my')->first();

        $this->book(['players' => 3, 'player_ids' => ['24WMR09002', '']])->assertRedirect();

        $booking = Booking::latest('id')->first();
        $this->assertSame([$second->id], $booking->bookingParticipants()->pluck('member_id')->all());
        $this->assertSame(3, $booking->openMatch->target_pax);
        $this->get('/matches')->assertSee('2 of 3 players');
    }

    public function test_a_full_court_of_known_players_opens_no_match(): void
    {
        $this->book(['players' => 2, 'player_ids' => ['24WMR09002']])->assertRedirect();

        $this->assertNull(Booking::latest('id')->first()->openMatch);
    }

    public function test_players_must_fit_the_court(): void
    {
        $count = Booking::count();

        $this->book(['players' => 5])->assertSessionHasErrors(['players' => 'Court 1 takes up to 4 players.']);

        $this->assertSame($count, Booking::count());
    }

    public function test_ids_past_the_player_count_are_ignored(): void
    {
        $this->book(['players' => 2, 'player_ids' => ['', '24WMR09002']])->assertRedirect();

        $this->assertSame(0, Booking::latest('id')->first()->bookingParticipants()->count());
    }

    public function test_paid_booking_keeps_players_and_goes_to_checkout(): void
    {
        $this->actingAs(User::where('email', 'demo.alumni@example.com')->first());

        $this->book(['players' => 2, 'player_ids' => ['24WMR00001']]);

        $booking = Booking::latest('id')->first();
        $this->assertSame('pending', $booking->status);
        $this->assertSame([$this->demoMember()->user_id], $booking->bookingParticipants()->pluck('member_id')->all());
    }

    public function test_player_lookup_shows_the_name_to_confirm(): void
    {
        $facility = $this->court()->facility_id;

        $this->getJson('/book/player?id=24wmr09002&facility=' . $facility)->assertOk()->assertJson(['ok' => true, 'name' => 'Demo Student Two']);
        $this->getJson('/book/player?id=NOPE&facility=' . $facility)->assertOk()->assertJson(['ok' => false, 'message' => 'No member has this student or staff ID.']);
        $this->getJson('/book/player?id=24WMR00001&facility=' . $facility)->assertOk()->assertJson(['ok' => false]);
        $this->getJson('/book/player?facility=' . $facility)->assertStatus(422);
    }

    private function secondBooking(string $startsAt): Booking
    {
        $second = User::where('email', 'demo2@student.tarc.edu.my')->first();

        return Booking::create([
            'member_id' => $second->id,
            'unit_id' => Unit::where('name', 'Court 2')->first()->id,
            'booking_as' => 'student',
            'starts_at' => $startsAt,
            'ends_at' => date('Y-m-d H:i:s', strtotime($startsAt) + 3600),
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ]);
    }

    public function test_player_with_a_booking_at_that_time_is_refused(): void
    {
        $this->secondBooking('2026-12-07 12:00:00');
        $count = Booking::count();
        $facility = $this->court()->facility_id;

        $this->book(['players' => 2, 'player_ids' => ['24WMR09002']])
            ->assertSessionHasErrors(['player_ids.0' => 'Demo Student Two already has a booking at that time.']);
        $this->assertSame($count, Booking::count());

        $this->getJson('/book/player?id=24WMR09002&facility=' . $facility . '&starts_at=2026-12-07%2012:00')
            ->assertJson(['ok' => false, 'message' => 'Demo Student Two already has a booking at that time.']);
        $this->getJson('/book/player?id=24WMR09002&facility=' . $facility . '&starts_at=2026-12-07%2011:00&hours=2')
            ->assertJson(['ok' => false, 'message' => 'Demo Student Two already has a booking at that time.']);
        $this->getJson('/book/player?id=24WMR09002&facility=' . $facility . '&starts_at=2026-12-07%2015:00')
            ->assertJson(['ok' => true, 'name' => 'Demo Student Two']);
    }

    public function test_player_with_three_bookings_that_day_is_refused(): void
    {
        foreach (['09:00', '10:00', '15:00'] as $time) {
            $this->secondBooking('2026-12-08 ' . $time . ':00');
        }

        $this->book(['starts_at' => '2026-12-08 12:00', 'players' => 2, 'player_ids' => ['24WMR09002']])
            ->assertSessionHasErrors(['player_ids.0' => 'Demo Student Two already has 3 bookings on Tue 8 Dec.']);

        $this->getJson('/book/player?id=24WMR09002&facility=' . $this->court()->facility_id . '&starts_at=2026-12-08%2012:00')
            ->assertJson(['ok' => false, 'message' => 'Demo Student Two already has 3 bookings on Tue 8 Dec.']);
    }

    public function test_player_added_to_a_match_cannot_book_another_at_the_same_time(): void
    {
        $this->book(['players' => 2, 'player_ids' => ['24WMR09002']])->assertRedirect();

        $this->actingAs(User::where('email', 'demo2@student.tarc.edu.my')->first());
        $this->post('/book', ['unit_id' => Unit::where('name', 'Court 2')->first()->id, 'starts_at' => '2026-12-07 12:00', 'hours' => 1, 'players' => 2])
            ->assertSessionHasErrors(['starts_at' => 'You already have a booking at 12:00-13:00 (Badminton Court 1).']);
        $this->post('/book', ['unit_id' => Unit::where('name', 'Court 2')->first()->id, 'starts_at' => '2026-12-07 15:00', 'hours' => 1, 'players' => 2])
            ->assertRedirect();
    }

    public function test_a_booking_counts_once_for_booker_and_participant(): void
    {
        $this->book(['players' => 2, 'player_ids' => ['24WMR09002']])->assertRedirect();
        $booking = Booking::latest('id')->first();
        $second = User::where('email', 'demo2@student.tarc.edu.my')->first()->member;
        $day = Carbon::parse('2026-12-07');

        $onDay = fn ($member) => BookingRules::dayBookings($member)->filter(fn ($each) => $each->starts_at->isSameDay($day))->pluck('id')->all();

        $this->assertSame([$booking->id], $onDay($this->demoMember()));
        $this->assertSame([$booking->id], $onDay($second));
        $this->assertSame($booking->id, BookingRules::clashFor($second, $booking->starts_at, $booking->ends_at)->id);
        $this->assertNull(BookingRules::clashFor($second, $booking->starts_at, $booking->ends_at, $booking->id));

        BookingParticipant::create(['booking_id' => $booking->id, 'member_id' => $this->demoMember()->user_id]);
        $this->assertSame([$booking->id], $onDay($this->demoMember()));
    }

    public function test_booker_cannot_book_two_courts_at_the_same_time(): void
    {
        $this->book(['players' => 3])->assertRedirect();
        $count = Booking::count();

        $this->post('/book', ['unit_id' => Unit::where('name', 'Court 2')->first()->id, 'starts_at' => '2026-12-07 12:00', 'hours' => 1, 'players' => 2])
            ->assertSessionHasErrors('starts_at');
        $this->assertSame($count, Booking::count());
    }

    public function test_added_player_is_told_who_added_them(): void
    {
        $second = User::where('email', 'demo2@student.tarc.edu.my')->first();

        $this->book(['players' => 2, 'player_ids' => ['24WMR09002']])->assertRedirect();

        $notice = Notification::where('user_id', $second->id)->latest('id')->first();
        $this->assertNotNull($notice);
        $this->assertStringContainsString($this->demoMember()->user->name . ' added you as a player at Badminton Court 1 on Mon 7 Dec, 12:00.', $notice->message);
    }

    public function test_added_player_can_leave_the_booking(): void
    {
        $this->book(['players' => 2, 'player_ids' => ['24WMR09002']])->assertRedirect();
        $booking = Booking::latest('id')->first();
        $code = 'BK-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT);

        $this->post('/bookings/' . $booking->id . '/leave')->assertSessionHasErrors('booking');

        $this->actingAs(User::where('email', 'demo2@student.tarc.edu.my')->first());
        $this->get('/bookings')->assertSee($code);
        $this->get('/bookings/' . $booking->id . '/ticket')
            ->assertSee('Leave booking')
            ->assertSee('action="' . route('booking.leave', ['booking' => $booking->id]) . '"', false);

        $this->post('/bookings/' . $booking->id . '/leave')->assertRedirect(route('booking.my-bookings'));

        $this->assertSame(0, $booking->bookingParticipants()->count());
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->get('/bookings')->assertDontSee($code);
        $this->get('/bookings/' . $booking->id . '/ticket')->assertNotFound();
        $this->post('/bookings/' . $booking->id . '/leave')->assertSessionHasErrors('booking');
    }

    public function test_unpaid_hold_shows_to_added_players_only_once_confirmed(): void
    {
        $this->actingAs(User::where('email', 'demo.alumni@example.com')->first());
        $this->book(['players' => 2, 'player_ids' => ['24WMR00001']]);
        $booking = Booking::latest('id')->first();
        $code = 'BK-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT);
        $this->assertSame('pending', $booking->status);

        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());
        $this->get('/bookings')->assertOk()->assertDontSee($code);

        $booking->update(['status' => 'confirmed']);
        $this->get('/bookings')->assertSee($code);
    }
}
