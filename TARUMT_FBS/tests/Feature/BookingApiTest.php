<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\Closure;
use App\Models\Facility;
use App\Models\Member;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-07 10:00:00');
        $this->seed(DemoSeeder::class);
    }

    private function member(): Member
    {
        return User::where('email', 'demo@student.tarc.edu.my')->first()->member;
    }

    private function court(int $number): Unit
    {
        return Unit::where('name', 'Court ' . $number)->first();
    }

    private function secondMember(): Member
    {
        return Member::whereHas('user', function ($query) {
            $query->where('email', 'demo2@student.tarc.edu.my');
        })->first();
    }

    private function makeBooking(Member $member, string $role, string $startsAt, int $hours, string $status): Booking
    {
        return Booking::create([
            'member_id' => $member->user_id,
            'unit_id' => $this->court(4)->id,
            'booking_as' => $role,
            'starts_at' => $startsAt,
            'ends_at' => date('Y-m-d H:i:s', strtotime($startsAt) + 3600 * $hours),
            'status' => $status,
            'qr_token' => Str::random(32),
        ]);
    }

    public function test_booking_details_rejects_bad_input(): void
    {
        $this->getJson('/api/booking-details?timeStamp=2026-12-07 10:00:00&bookingID=1')
            ->assertStatus(400)
            ->assertJsonStructure(['status', 'status_message', 'requestID', 'timeStamp', 'data'])
            ->assertJsonPath('status_message', 'Invalid Request');

        $this->getJson('/api/booking-details?requestID=M4-1&timeStamp=2026-12-07 10:00:00&bookingID=abc')
            ->assertStatus(400)
            ->assertJsonPath('requestID', 'M4-1')
            ->assertJsonPath('data', null);
    }

    public function test_unknown_booking_is_not_found(): void
    {
        $this->getJson('/api/booking-details?requestID=M4-2&timeStamp=2026-12-07 10:00:00&bookingID=999999')
            ->assertOk()
            ->assertJsonPath('status', 200)
            ->assertJsonPath('status_message', 'Booking Not Found')
            ->assertJsonPath('data', null);
    }

    public function test_booking_details_has_players_and_price(): void
    {
        $booking = $this->makeBooking($this->member(), 'alumni', '2026-12-08 19:00:00', 2, 'confirmed');
        BookingParticipant::create(['booking_id' => $booking->id, 'member_id' => $this->secondMember()->user_id]);

        $this->getJson('/api/booking-details?requestID=M4-3&timeStamp=2026-12-07 10:00:00&bookingID=' . $booking->id)
            ->assertOk()
            ->assertJsonPath('status_message', 'Booking Found')
            ->assertJsonPath('requestID', 'M4-3')
            ->assertJsonPath('data.bookingID', $booking->id)
            ->assertJsonPath('data.facility', 'Badminton')
            ->assertJsonPath('data.unit', 'Court 4')
            ->assertJsonPath('data.startsAt', '2026-12-08 19:00:00')
            ->assertJsonPath('data.endsAt', '2026-12-08 21:00:00')
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.players', 2)
            ->assertJsonPath('data.price', '30.00');
    }

    public function test_booking_details_price_is_null_without_a_price_row(): void
    {
        $booking = $this->makeBooking($this->member(), 'public', '2026-12-08 19:00:00', 1, 'pending');

        $this->getJson('/api/booking-details?requestID=M4-4&timeStamp=2026-12-07 10:00:00&bookingID=' . $booking->id)
            ->assertOk()
            ->assertJsonPath('data.players', 1)
            ->assertJsonPath('data.price', null);
    }

    public function test_no_shows_rejects_bad_member_id(): void
    {
        $this->getJson('/api/no-shows?requestID=M1-1&timeStamp=2026-12-07 10:00:00&memberID=abc')
            ->assertStatus(400)
            ->assertJsonPath('status_message', 'Invalid Request');

        $this->getJson('/api/no-shows?requestID=M1-1')->assertStatus(400);
    }

    public function test_no_shows_lists_and_filters_by_member(): void
    {
        $mine = $this->makeBooking($this->member(), 'student', '2026-12-03 09:00:00', 1, 'no_show');
        $other = $this->makeBooking($this->secondMember(), 'student', '2026-12-04 09:00:00', 1, 'no_show');
        $this->makeBooking($this->member(), 'student', '2026-12-05 09:00:00', 1, 'checked_in');

        $this->getJson('/api/no-shows?requestID=M1-2&timeStamp=2026-12-07 10:00:00')
            ->assertOk()
            ->assertJsonPath('status_message', 'No-Shows Found')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.bookingID', $mine->id)
            ->assertJsonPath('data.1.bookingID', $other->id);

        $this->getJson('/api/no-shows?requestID=M1-3&timeStamp=2026-12-07 10:00:00&memberID=' . $this->secondMember()->user_id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.bookingID', $other->id)
            ->assertJsonPath('data.0.memberID', $this->secondMember()->user_id)
            ->assertJsonPath('data.0.facility', 'Badminton')
            ->assertJsonPath('data.0.unit', 'Court 4')
            ->assertJsonPath('data.0.startsAt', '2026-12-04 09:00:00')
            ->assertJsonPath('data.0.markedAt', '2026-12-07 10:00:00');
    }

    public function test_availability_stub_rejects_bad_input(): void
    {
        $facility = Facility::where('name', 'Badminton')->first();

        $this->getJson('/api/stub/availability?requestID=M3-1&timeStamp=2026-12-07 10:00:00&facilityID=' . $facility->id . '&date=2026-12-08&role=boss')
            ->assertStatus(400)
            ->assertJsonPath('status_message', 'Invalid Request');

        $this->getJson('/api/stub/availability?requestID=M3-1&timeStamp=2026-12-07 10:00:00&facilityID=999999&date=2026-12-08&role=student')
            ->assertOk()
            ->assertJsonPath('status_message', 'Facility Not Found');

        $this->getJson('/api/stub/availability?requestID=M3-1&timeStamp=2026-12-07 10:00:00&facilityID=' . $facility->id . '&date=2026-12-08&role=public')
            ->assertOk()
            ->assertJsonPath('status_message', 'Role Not Allowed')
            ->assertJsonPath('data', null);
    }

    public function test_availability_stub_returns_slots_closures_and_price(): void
    {
        $facility = Facility::where('name', 'Badminton')->first();
        Closure::create([
            'facility_id' => $facility->id,
            'unit_id' => $this->court(4)->id,
            'reason' => 'Torn net',
            'starts_at' => '2026-12-08 17:00:00',
            'ends_at' => '2026-12-08 21:00:00',
        ]);

        $response = $this->getJson('/api/stub/availability?requestID=M3-2&timeStamp=2026-12-07 10:00:00&facilityID=' . $facility->id . '&date=2026-12-08&role=alumni')
            ->assertOk()
            ->assertJsonPath('status_message', 'Availability Found')
            ->assertJsonPath('data.facility', 'Badminton')
            ->assertJsonPath('data.dayType', 'weekday')
            ->assertJsonPath('data.price', '15.00')
            ->assertJsonPath('data.closures.0.unit', 'Court 4')
            ->assertJsonPath('data.closures.0.reason', 'Torn net');

        $closed = collect($response->json('data.slots'))->firstWhere(fn ($slot) => $slot['unit'] === 'Court 4' && $slot['startsAt'] === '2026-12-08 18:00:00');

        $this->assertFalse($closed['available']);
        $this->assertSame('Torn net', $closed['reason']);
        $this->assertCount(4 * 14, $response->json('data.slots'));
    }
}
