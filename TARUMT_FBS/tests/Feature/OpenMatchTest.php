<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\Category;
use App\Models\Facility;
use App\Models\Member;
use App\Models\OpenMatch;
use App\Models\Payment;
use App\Models\Penalty;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OpenMatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-07 10:00:00');
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->first());
    }

    private function seededMatch(): OpenMatch
    {
        return OpenMatch::first();
    }

    private function secondMember(): Member
    {
        return Member::whereHas('user', function ($query) {
            $query->where('email', 'demo2@student.tarc.edu.my');
        })->first();
    }

    private function thirdMember(): Member
    {
        $user = User::create(['name' => 'Third Player', 'email' => 'third@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);

        return Member::create(['user_id' => $user->id, 'member_no' => 'M9003', 'joined_at' => now(), 'email' => $user->email]);
    }

    private function myBooking(string $startsAt = '2026-12-10 09:00:00'): Booking
    {
        return Booking::create([
            'member_id' => $this->demoMember()->user_id,
            'unit_id' => Unit::where('name', 'Court 3')->first()->id,
            'booking_as' => 'student',
            'starts_at' => $startsAt,
            'ends_at' => date('Y-m-d H:i:s', strtotime($startsAt) + 3600),
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ]);
    }

    public function test_browse_lists_the_seeded_match(): void
    {
        $this->get('/matches')
            ->assertOk()
            ->assertSee('Badminton Court 4')
            ->assertSee('host Demo Student Two')
            ->assertSee('1 of 4 players')
            ->assertSee('3 left');
    }

    public function test_join_adds_the_member_once(): void
    {
        $match = $this->seededMatch();

        $this->post('/matches/' . $match->id . '/join')->assertRedirect(route('booking.open-match'));
        $this->assertTrue($match->booking->bookingParticipants()->where('member_id', $this->demoMember()->user_id)->exists());

        $this->get('/matches')->assertSee('Leave')->assertSee('2 of 4 players');

        $this->post('/matches/' . $match->id . '/join')->assertSessionHasErrors(['match' => 'You are already playing in this match.']);
        $this->assertSame(1, $match->booking->bookingParticipants()->count());
    }

    public function test_banned_member_cannot_join(): void
    {
        $match = $this->seededMatch();
        Penalty::create([
            'member_id' => $this->demoMember()->user_id,
            'amount' => 0,
            'reason' => 'Two no-shows',
            'type' => 'ban',
            'ends_at' => '2026-12-14 00:00:00',
            'status' => 'active',
        ]);

        $this->post('/matches/' . $match->id . '/join')->assertRedirectContains('/book/banned');
        $this->assertSame(0, $match->booking->bookingParticipants()->count());
    }

    public function test_role_not_allowed_on_facility_cannot_join(): void
    {
        $match = $this->seededMatch();
        $this->demoMember()->studentProfile()->delete();

        $this->post('/matches/' . $match->id . '/join')->assertSessionHasErrors('match');
        $this->assertSame(0, $match->booking->bookingParticipants()->count());
    }

    public function test_member_with_an_overlapping_booking_cannot_join(): void
    {
        $match = $this->seededMatch();
        $clash = $this->myBooking($match->booking->starts_at->toDateTimeString());

        $this->post('/matches/' . $match->id . '/join')
            ->assertSessionHasErrors(['match' => 'You already have a booking at ' . $clash->starts_at->format('H:i') . '-' . $clash->ends_at->format('H:i') . ' (Badminton Court 3).']);
        $this->assertSame(0, $match->booking->bookingParticipants()->count());
    }

    public function test_member_with_a_booking_on_another_hour_can_join(): void
    {
        $match = $this->seededMatch();
        $this->myBooking($match->booking->starts_at->copy()->setTime(12, 0)->toDateTimeString());

        $this->post('/matches/' . $match->id . '/join')->assertRedirect(route('booking.open-match'));
        $this->assertSame(1, $match->booking->bookingParticipants()->count());
    }

    public function test_member_with_three_bookings_that_day_cannot_join(): void
    {
        $match = $this->seededMatch();
        $day = $match->booking->starts_at->copy();

        foreach ([9, 12, 15] as $hour) {
            $this->myBooking($day->copy()->setTime($hour, 0)->toDateTimeString());
        }

        $this->post('/matches/' . $match->id . '/join')
            ->assertSessionHasErrors(['match' => "You've reached 3 bookings on " . $day->format('D j M') . '.']);
        $this->assertSame(0, $match->booking->bookingParticipants()->count());
    }

    public function test_my_bookings_shows_leave_match_and_disables_it_inside_two_hours(): void
    {
        $match = $this->seededMatch();
        $this->post('/matches/' . $match->id . '/join');
        $action = 'action="' . route('booking.open-match.leave', ['match' => $match->id]) . '"';

        $this->get('/bookings?show=20')->assertOk()->assertSee($action, false)->assertSee('Leave match')->assertDontSee("You can't leave within 2 hours of the start.");

        $match->booking->update(['starts_at' => '2026-12-07 11:30:00', 'ends_at' => '2026-12-07 12:30:00']);
        $this->get('/bookings?show=20')->assertOk()->assertSee($action, false)->assertSee("You can't leave within 2 hours of the start.");
    }

    public function test_owner_cannot_join_their_own_match(): void
    {
        $booking = $this->myBooking();
        $match = OpenMatch::create(['booking_id' => $booking->id, 'status' => 'open', 'target_pax' => 4]);

        $this->post('/matches/' . $match->id . '/join')->assertSessionHasErrors('match');
        $this->assertSame(0, $booking->bookingParticipants()->count());
    }

    public function test_full_match_refuses_new_players(): void
    {
        $match = $this->seededMatch();
        $match->update(['target_pax' => 2]);
        BookingParticipant::create(['booking_id' => $match->booking_id, 'member_id' => $this->thirdMember()->user_id]);

        $this->post('/matches/' . $match->id . '/join')->assertSessionHasErrors(['match' => 'This match is full.']);
        $this->assertSame(1, $match->booking->bookingParticipants()->count());
    }

    public function test_taking_the_last_place_closes_the_match(): void
    {
        $match = $this->seededMatch();
        $match->update(['target_pax' => 2]);

        $this->post('/matches/' . $match->id . '/join')->assertRedirect(route('booking.open-match'));

        $this->assertSame('closed', $match->fresh()->status);
        $this->get('/matches')->assertSee('Badminton Court 4')->assertSee('Leave');

        $this->actingAs(User::where('email', 'demo.alumni@example.com')->first());
        $this->get('/matches')->assertDontSee('Badminton Court 4');
        $this->post('/matches/' . $match->id . '/join')->assertNotFound();
    }

    private function splitBill(OpenMatch $match, Member $member): void
    {
        $payment = Payment::create([
            'booking_id' => $match->booking_id,
            'type' => 'booking',
            'status' => 'pending',
            'subtotal' => 10.00,
            'discount' => 0,
            'sst' => 0.60,
            'fee' => 2.00,
            'amount' => 12.60,
        ]);
        $payment->shares()->create(['member_id' => $member->user_id, 'amount' => 6.30, 'status' => 'pending']);
    }

    public function test_split_booking_refuses_new_players_and_leaves_the_listing(): void
    {
        $match = $this->seededMatch();
        $this->splitBill($match, $this->thirdMember());

        $this->post('/matches/' . $match->id . '/join')
            ->assertSessionHasErrors(['match' => "This booking's bill is already split, so no new players can join."]);

        $this->assertSame(0, $match->booking->bookingParticipants()->count());
        $this->get('/matches')->assertDontSee('Badminton Court 4');
    }

    public function test_player_with_a_share_cannot_leave(): void
    {
        $match = $this->seededMatch();
        $this->post('/matches/' . $match->id . '/join');
        $this->splitBill($match, $this->demoMember());
        $message = "You're in a split bill for this booking. Pay your share or ask the booker to cancel.";

        $this->post('/matches/' . $match->id . '/leave')->assertSessionHasErrors(['match' => $message]);
        $this->post('/bookings/' . $match->booking_id . '/leave')->assertSessionHasErrors(['booking' => $message]);

        $this->assertSame(1, $match->booking->bookingParticipants()->count());
    }

    public function test_matches_page_has_no_post_button(): void
    {
        $this->get('/matches')->assertOk()->assertDontSee(route('booking.post-spare'), false)->assertDontSee('Post spare places');
    }

    public function test_player_leaves_and_the_place_opens_again(): void
    {
        $match = $this->seededMatch();
        $match->update(['target_pax' => 2]);

        $this->post('/matches/' . $match->id . '/join');
        $this->assertSame('closed', $match->fresh()->status);

        $this->post('/matches/' . $match->id . '/leave')->assertRedirect(route('booking.open-match'));

        $this->assertSame(0, $match->booking->bookingParticipants()->count());
        $this->assertSame('open', $match->fresh()->status);
        $this->get('/matches')->assertSee('1 of 2 players')->assertSee('Join');

        $this->post('/matches/' . $match->id . '/leave')->assertSessionHasErrors(['match' => 'You are not playing in this match.']);
        $this->post('/matches/999999/leave')->assertNotFound();
    }

    public function test_leaving_keeps_the_other_players(): void
    {
        $match = $this->seededMatch();
        $third = $this->thirdMember();
        BookingParticipant::create(['booking_id' => $match->booking_id, 'member_id' => $third->user_id]);
        $this->post('/matches/' . $match->id . '/join');

        $this->post('/matches/' . $match->id . '/leave');

        $this->assertSame([$third->user_id], $match->booking->bookingParticipants()->pluck('member_id')->all());
        $this->assertSame('open', $match->fresh()->status);
    }

    public function test_match_cannot_be_left_inside_two_hours_of_the_start(): void
    {
        $match = $this->seededMatch();
        $this->post('/matches/' . $match->id . '/join');
        $match->booking->update(['starts_at' => '2026-12-07 11:30:00', 'ends_at' => '2026-12-07 12:30:00']);

        $this->post('/matches/' . $match->id . '/leave')
            ->assertSessionHasErrors(['match' => "You can't leave within 2 hours of the start."]);

        $this->assertSame(1, $match->booking->bookingParticipants()->count());
        $this->assertSame('confirmed', $match->booking->fresh()->status);

        $match->booking->update(['starts_at' => '2026-12-07 12:30:00', 'ends_at' => '2026-12-07 13:30:00']);
        $this->post('/matches/' . $match->id . '/leave')->assertRedirect(route('booking.open-match'));
        $this->assertSame(0, $match->booking->bookingParticipants()->count());
    }

    public function test_past_match_cannot_be_left(): void
    {
        $match = $this->seededMatch();
        $this->post('/matches/' . $match->id . '/join');
        $match->booking->update(['starts_at' => '2026-12-06 20:00:00', 'ends_at' => '2026-12-06 21:00:00']);

        $this->post('/matches/' . $match->id . '/leave')->assertNotFound();
        $this->assertSame(1, $match->booking->bookingParticipants()->count());
    }

    public function test_matches_are_filtered_by_sport_and_shown_six_a_page(): void
    {
        $squash = Facility::create([
            'category_id' => Category::first()->id,
            'name' => 'Squash',
            'building' => 'Club House',
            'booking_mode' => 'unit',
            'opens_at' => '09:00',
            'closes_at' => '21:00',
        ]);
        $squashCourt = Unit::create(['facility_id' => $squash->id, 'name' => 'Court A', 'floor' => 'GF', 'min_pax' => 2, 'max_pax' => 4, 'is_active' => true]);
        $host = $this->secondMember();

        for ($i = 0; $i < 6; $i++) {
            $booking = Booking::create([
                'member_id' => $host->user_id,
                'unit_id' => Unit::where('name', 'Court ' . ($i % 3 + 1))->first()->id,
                'booking_as' => 'student',
                'starts_at' => '2026-12-11 ' . (9 + $i) . ':00:00',
                'ends_at' => '2026-12-11 ' . (10 + $i) . ':00:00',
                'status' => 'confirmed',
                'qr_token' => Str::random(32),
            ]);
            OpenMatch::create(['booking_id' => $booking->id, 'status' => 'open', 'target_pax' => 4]);
        }

        $squashBooking = Booking::create([
            'member_id' => $host->user_id,
            'unit_id' => $squashCourt->id,
            'booking_as' => 'student',
            'starts_at' => '2026-12-12 09:00:00',
            'ends_at' => '2026-12-12 10:00:00',
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ]);
        OpenMatch::create(['booking_id' => $squashBooking->id, 'status' => 'open', 'target_pax' => 4]);

        $first = $this->get('/matches')->assertOk()->assertSee('1–6 of 8')->assertSee('All sports')->assertSee('Squash')->getContent();
        $this->assertSame(6, substr_count($first, 'class="m3-match py-4'));
        $this->assertStringContainsString('Badminton Court 1', $first);
        $this->assertStringNotContainsString('Squash Court A', $first);

        $second = $this->get('/matches?page=2')->assertOk()->assertSee('7–8 of 8')->getContent();
        $this->assertSame(2, substr_count($second, 'class="m3-match py-4'));
        $this->assertStringContainsString('Squash Court A', $second);
        $this->assertStringContainsString('Badminton Court 4', $second);

        $filtered = $this->get('/matches?facility=' . $squash->id)->assertOk()->getContent();
        $this->assertSame(1, substr_count($filtered, 'class="m3-match py-4'));
        $this->assertStringContainsString('Squash Court A', $filtered);

        $this->get('/matches?facility=' . ($squash->id + 99))->assertOk()->assertSee('No open matches for this sport right now.');
        $this->get('/matches?facility=abc')->assertSessionHasErrors('facility');
    }

    public function test_past_or_cancelled_match_cannot_be_joined(): void
    {
        $match = $this->seededMatch();
        $match->booking->update(['status' => 'cancelled']);

        $this->post('/matches/' . $match->id . '/join')->assertNotFound();

        $match->booking->update(['status' => 'confirmed', 'starts_at' => '2026-12-06 20:00:00', 'ends_at' => '2026-12-06 21:00:00']);

        $this->post('/matches/' . $match->id . '/join')->assertNotFound();
        $this->post('/matches/999999/join')->assertNotFound();
    }

    public function test_owner_posts_spare_places_on_their_booking(): void
    {
        $booking = $this->myBooking();

        $this->get('/matches/post?booking=' . $booking->id)->assertOk()->assertSee('Badminton Court 3')->assertSee('Court limit');

        $this->post('/matches', ['booking_id' => $booking->id, 'target_pax' => 3])->assertRedirect(route('booking.open-match'));

        $match = OpenMatch::where('booking_id', $booking->id)->first();
        $this->assertSame('open', $match->status);
        $this->assertSame(3, $match->target_pax);

        $this->post('/matches', ['booking_id' => $booking->id, 'target_pax' => 4])->assertSessionHasErrors('booking_id');
        $this->assertSame(1, OpenMatch::where('booking_id', $booking->id)->count());
    }

    public function test_spare_places_must_fit_the_court(): void
    {
        $booking = $this->myBooking();

        $this->post('/matches', ['booking_id' => $booking->id, 'target_pax' => 1])->assertSessionHasErrors('target_pax');
        $this->post('/matches', ['booking_id' => $booking->id, 'target_pax' => 5])->assertSessionHasErrors('target_pax');
        $this->post('/matches', ['booking_id' => $booking->id])->assertSessionHasErrors('target_pax');

        $this->assertNull($booking->openMatch);
    }

    public function test_cannot_post_spare_places_on_someone_elses_booking(): void
    {
        $other = $this->secondMember()->bookings()->whereNull('purpose')->first();

        $this->post('/matches', ['booking_id' => $other->id, 'target_pax' => 3])->assertNotFound();
        $this->post('/matches', ['booking_id' => 999999, 'target_pax' => 3])->assertNotFound();
        $this->get('/matches/post?booking=' . $other->id)->assertOk()->assertDontSee('Badminton Court 4');
    }

    public function test_post_page_without_bookings_says_so(): void
    {
        Booking::where('member_id', $this->demoMember()->user_id)->update(['status' => 'cancelled']);

        $this->get('/matches/post')->assertOk()->assertSee('You have no upcoming court booking to share.');
    }

    public function test_post_page_says_courts_are_listed_when_all_are_already_open_matches(): void
    {
        Booking::where('member_id', $this->demoMember()->user_id)->update(['status' => 'cancelled']);
        OpenMatch::create(['booking_id' => $this->myBooking()->id, 'status' => 'open', 'target_pax' => 4]);

        $this->get('/matches/post')
            ->assertOk()
            ->assertSee('Your upcoming courts are already listed in Open matches.')
            ->assertDontSee('You have no upcoming court booking to share.');
    }
}
