<?php

namespace Tests\Feature\M2;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\Facility;
use App\Models\Member;
use App\Models\Penalty;
use App\Models\Rental;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\FacilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class EquipmentRentalTest extends TestCase
{
    use RefreshDatabase;

    private Facility $badminton;

    private Equipment $racket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->seed(FacilitySeeder::class);

        $this->badminton = Facility::where('name', 'Badminton')->firstOrFail();
        $this->racket = Equipment::where('name', 'Yonex racket')->firstOrFail();
        $this->racket->update(['stock' => 3]);
    }

    private function booking(Member $member, string $court, int $hour = 10, string $status = 'confirmed'): Booking
    {
        $startsAt = today()->addDays(2)->setTime($hour, 0);

        return Booking::create([
            'member_id' => $member->user_id,
            'unit_id' => $this->badminton->units()->where('name', $court)->firstOrFail()->id,
            'booking_as' => 'student',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'status' => $status,
            'qr_token' => Str::random(32),
        ]);
    }

    private function otherMember(): Member
    {
        $user = User::create(['name' => 'Other Student', 'email' => 'other@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);

        return Member::create(['user_id' => $user->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $user->email]);
    }

    private function rent(Booking $booking, int $quantity)
    {
        return $this->post('/facilities/equipment', ['booking_id' => $booking->id, 'qty' => [$this->racket->id => $quantity]]);
    }

    private function rental(Booking $booking, int $quantity): Rental
    {
        return Rental::create(['booking_id' => $booking->id, 'equipment_id' => $this->racket->id, 'quantity' => $quantity]);
    }

    public function test_admin_can_add_edit_and_delete_equipment_with_validation(): void
    {
        $this->post('/admin/equipment', ['facility_id' => $this->badminton->id, 'name' => '', 'stock' => 1000, 'rental_price' => -1])
            ->assertSessionHasErrorsIn('newItem', ['name', 'stock', 'rental_price']);
        $this->post('/admin/equipment', ['facility_id' => 999999, 'name' => 'Mat', 'stock' => 5, 'rental_price' => 1])
            ->assertSessionHasErrorsIn('newItem', ['facility_id']);
        $this->post('/admin/equipment', ['facility_id' => $this->badminton->id, 'name' => str_repeat('a', 151), 'stock' => 'ten', 'rental_price' => 10000])
            ->assertSessionHasErrorsIn('newItem', ['name', 'stock', 'rental_price']);

        $this->post('/admin/equipment', ['facility_id' => $this->badminton->id, 'name' => 'Exercise mat', 'stock' => 5, 'rental_price' => '2.50'])
            ->assertSessionHasNoErrors();
        $mat = Equipment::where('name', 'Exercise mat')->firstOrFail();
        $this->assertSame(5, $mat->stock);

        $this->put('/admin/equipment/' . $mat->id, ['name' => 'Mat', 'stock' => -1, 'rental_price' => 'abc'])
            ->assertSessionHasErrors(['stock', 'rental_price']);
        $this->put('/admin/equipment/' . $mat->id, ['name' => 'Yoga mat', 'stock' => 999, 'rental_price' => '9999.99'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Yoga mat', $mat->fresh()->name);
        $this->assertSame('9999.99', $mat->fresh()->rental_price);

        $this->get('/admin/equipment?equipment=' . $mat->id)->assertOk()->assertSee('Edit Yoga mat')->assertDontSee('<select', false);

        $this->delete('/admin/equipment/' . $mat->id)->assertSessionHas('status');
        $this->assertNull($mat->fresh());

        $this->rental($this->booking(Member::current(), 'Court 1'), 1);
        $this->delete('/admin/equipment/' . $this->racket->id)->assertSessionHas('error');
        $this->assertNotNull($this->racket->fresh());
    }

    public function test_member_cannot_rent_on_someone_elses_booking(): void
    {
        $booking = $this->booking($this->otherMember(), 'Court 1');

        $this->rent($booking, 1)->assertForbidden();
        $this->get('/facilities/equipment?booking=' . $booking->id)->assertForbidden();
        $this->assertSame(0, Rental::count());
    }

    public function test_quantity_above_available_is_rejected(): void
    {
        $booking = $this->booking(Member::current(), 'Court 1');

        $this->rent($booking, 4)->assertSessionHasErrors('qty.' . $this->racket->id);
        $this->rent($booking, 0)->assertSessionHasErrors('qty');
        $this->assertSame(0, Rental::count());

        $this->rent($booking, 3)->assertSessionHasNoErrors();
        $this->rent($booking, 1)->assertSessionHasErrors('qty.' . $this->racket->id);
        $this->assertSame(3, (int) Rental::sum('quantity'));
    }

    public function test_equipment_from_another_facility_or_past_booking_is_rejected(): void
    {
        $booking = $this->booking(Member::current(), 'Court 1');
        $squashRacket = Equipment::where('name', 'Squash racket')->firstOrFail();

        $this->post('/facilities/equipment', ['booking_id' => $booking->id, 'qty' => [$squashRacket->id => 1]])->assertSessionHasErrors('qty');

        $booking->update(['starts_at' => now()->subHour(), 'ends_at' => now()]);
        $this->rent($booking, 1)->assertSessionHasErrors('booking_id');

        $this->assertSame(0, Rental::count());
    }

    public function test_stock_reduces_for_overlapping_bookings_and_frees_after_return(): void
    {
        $mine = $this->booking(Member::current(), 'Court 1');
        $overlap = $this->booking($this->otherMember(), 'Court 2');
        $later = $this->booking(Member::current(), 'Court 2', 14);
        $cancelled = $this->booking(Member::current(), 'Court 3', 10, 'cancelled');

        $this->rent($mine, 2)->assertSessionHasNoErrors();
        $this->rental($cancelled, 3);

        $this->assertSame(1, $this->racket->availableFor($overlap));
        $this->assertSame(3, $this->racket->availableFor($later));
        $this->get('/facilities/equipment?booking=' . $mine->id)->assertOk()->assertSee('Only 1 left')->assertSee('2 × Yonex racket', false);

        $rental = Rental::where('booking_id', $mine->id)->firstOrFail();
        $this->put('/admin/rentals/' . $rental->id . '/return', ['return_status' => 'returned'])->assertSessionHasNoErrors();

        $this->assertSame(3, $this->racket->availableFor($overlap));
    }

    public function test_late_and_damaged_returns_create_exactly_one_penalty(): void
    {
        $owner = $this->otherMember();
        $late = $this->rental($this->booking($owner, 'Court 1'), 2);
        $damaged = $this->rental($this->booking($owner, 'Court 2'), 2);

        $this->put('/admin/rentals/' . $late->id . '/return', ['return_status' => 'late'])->assertSessionHas('penalty');
        $this->put('/admin/rentals/' . $late->id . '/return', ['return_status' => 'late'])->assertSessionMissing('penalty');
        $this->put('/admin/rentals/' . $damaged->id . '/return', ['return_status' => 'damaged']);
        $this->put('/admin/rentals/' . $damaged->id . '/return', ['return_status' => 'damaged']);

        $this->assertSame(1, Penalty::where('rental_id', $late->id)->count());
        $this->assertSame(1, Penalty::where('rental_id', $damaged->id)->count());

        $latePenalty = Penalty::where('rental_id', $late->id)->first();
        $this->assertEquals($owner->user_id, $latePenalty->member_id);
        $this->assertSame('10.00', $latePenalty->amount);
        $this->assertSame('rental', $latePenalty->type);
        $this->assertSame('active', $latePenalty->status);
        $this->assertSame('30.00', Penalty::where('rental_id', $damaged->id)->first()->amount);

        $this->put('/admin/rentals/' . $late->id . '/return', ['return_status' => 'returned']);
        $this->assertSame('returned', $late->fresh()->return_status);
        $this->assertSame(1, Penalty::where('rental_id', $late->id)->count());
    }

    public function test_returned_creates_no_penalty_and_bad_status_is_rejected(): void
    {
        $rental = $this->rental($this->booking(Member::current(), 'Court 1'), 1);

        $this->put('/admin/rentals/' . $rental->id . '/return', ['return_status' => 'returned'])->assertSessionHasNoErrors();
        $this->put('/admin/rentals/' . $rental->id . '/return', ['return_status' => 'returned']);
        $this->put('/admin/rentals/' . $rental->id . '/return', ['return_status' => 'lost'])->assertSessionHasErrors('return_status');

        $this->assertSame('returned', $rental->fresh()->return_status);
        $this->assertSame(0, Penalty::count());
    }

    public function test_pages_show_equipment_and_rentals_from_the_database(): void
    {
        $booking = $this->booking(Member::current(), 'Court 1');
        $booking->update(['starts_at' => today()->setTime(0, 1), 'ends_at' => today()->setTime(0, 2)]);
        $this->rental($booking, 2);

        $this->get('/admin/equipment')->assertOk()->assertSee('Yonex racket')->assertSee('2 × Yonex racket', false)->assertSee('1 of 3 free')->assertSee('Demo Student');
        $this->get('/facilities/equipment')->assertOk()->assertSee('Yonex racket')->assertSee('Shuttle tube (6)')->assertDontSee('<select', false);
    }
}
