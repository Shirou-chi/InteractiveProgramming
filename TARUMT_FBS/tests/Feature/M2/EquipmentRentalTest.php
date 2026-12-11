<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace Tests\Feature\M2;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\Facility;
use App\Models\Member;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Penalty;
use App\Models\Rental;
use App\Models\User;
use App\Services\AvailabilityService;
use Database\Seeders\DemoSeeder;
use Database\Seeders\FacilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class EquipmentRentalTest extends TestCase
{
    use RefreshDatabase;

    private Facility $badminton;

    private Equipment $racket;

    private User $student;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->seed(FacilitySeeder::class);

        $this->badminton = Facility::where('name', 'Badminton')->firstOrFail();
        $this->racket = Equipment::where('name', 'Yonex racket')->firstOrFail();
        $this->racket->update(['stock' => 3]);
        $this->student = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();
        $this->admin = User::where('email', 'admin@tarc.edu.my')->firstOrFail();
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

    private function start(Booking $booking): Booking
    {
        $booking->update(['starts_at' => now()->subMinutes(30), 'ends_at' => now()->addMinutes(30)]);

        return $booking;
    }

    private function markReturn(Rental $rental, string $status)
    {
        return $this->actingAs($this->admin)->put('/admin/rentals/' . $rental->id . '/return', ['return_status' => $status]);
    }

    private function otherMember(): Member
    {
        $user = User::create(['name' => 'Other Student', 'email' => 'other@student.tarc.edu.my', 'password' => 'password', 'status' => 'active']);

        return Member::create(['user_id' => $user->id, 'member_no' => 'M0002', 'joined_at' => now(), 'email' => $user->email]);
    }

    private function rent(Booking $booking, int $quantity)
    {
        return $this->actingAs($this->student)->post('/facilities/equipment', ['booking_id' => $booking->id, 'qty' => [$this->racket->id => $quantity]]);
    }

    private function rental(Booking $booking, int $quantity): Rental
    {
        return Rental::create(['booking_id' => $booking->id, 'equipment_id' => $this->racket->id, 'quantity' => $quantity]);
    }

    private function paidRental(Booking $booking, string $paymentStatus = 'paid', ?Payment $payment = null, bool $collected = true): Rental
    {
        $payment ??= Payment::create([
            'booking_id' => $booking->id,
            'type' => 'equipment',
            'status' => $paymentStatus,
            'subtotal' => 17.00,
            'discount' => 0,
            'sst' => 0,
            'fee' => 0,
            'amount' => 17.00,
        ]);

        return Rental::create([
            'booking_id' => $booking->id,
            'equipment_id' => $this->racket->id,
            'payment_id' => $payment->id,
            'quantity' => 1,
            'unit_price' => 7.00,
            'deposit' => $payment->rentalItems()->exists() ? 0 : 10.00,
            'collected_at' => $collected ? now() : null,
        ]);
    }

    private function returnBooking(Rental $rental, array $damagedQuantities)
    {
        $items = [];
        foreach ($damagedQuantities as $rentalId => $damaged) {
            $items[$rentalId] = ['damaged_quantity' => $damaged];
        }

        return $this->actingAs($this->admin)->put('/admin/bookings/' . $rental->booking_id . '/rentals/return', ['items' => $items]);
    }

    private function depositRetainedNotices(): int
    {
        return Notification::where('message', 'like', '%deposit for that invoice has been retained%')->count();
    }

    public function test_deposit_is_refunded_when_the_payment_is_partially_refunded(): void
    {
        Http::fake(['*/api/refunds' => Http::response(['data' => [
            'paymentID' => 1,
            'refundID' => 1,
            'refundedAmount' => '10.00',
            'remainingAmount' => '7.00',
            'paymentStatus' => 'partially_refunded',
        ]])]);
        $booking = $this->start($this->booking($this->student->member, 'Court 1', 10, 'checked_in'));
        $rental = $this->paidRental($booking, 'partially_refunded');

        $this->returnBooking($rental, [$rental->id => 0])->assertSessionMissing('warning');

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['paymentID'] == $rental->payment_id && $request['amount'] === '10.00');
    }

    public function test_past_rental_count_ignores_returned_lines_of_unpaid_payments(): void
    {
        $booking = $this->start($this->booking($this->student->member, 'Court 1', 10, 'checked_in'));
        $paid = $this->paidRental($booking);
        $unpaid = $this->paidRental($booking, 'pending');
        $paid->update(['return_status' => 'returned']);
        $unpaid->update(['return_status' => 'returned']);

        $this->actingAs($this->admin)->get('/admin/equipment?view=rentals&rental_status=past')
            ->assertOk()
            ->assertViewHas('pastRentalCount', 1);
    }

    public function test_deposit_retained_email_is_sent_once_across_partial_returns(): void
    {
        Http::fake();
        $booking = $this->start($this->booking($this->student->member, 'Court 1', 10, 'checked_in'));
        $first = $this->paidRental($booking);
        $second = $this->paidRental($booking, payment: $first->payment, collected: false);

        $this->returnBooking($first, [$first->id => 1])->assertSessionHasNoErrors();
        $this->assertSame(1, $this->depositRetainedNotices());

        $second->update(['collected_at' => now()]);
        $this->returnBooking($second, [$second->id => 0])->assertSessionHasNoErrors();

        $this->assertSame('returned', $second->fresh()->return_status);
        $this->assertSame(1, $this->depositRetainedNotices());
        Http::assertNothingSent();
    }

    public function test_old_current_and_past_links_open_the_rentals_tab(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin/equipment?view=past')->assertOk()->assertViewHas('view', 'rentals')->assertViewHas('rentalStatus', 'past');
        $this->get('/admin/equipment?view=current')->assertOk()->assertViewHas('view', 'rentals')->assertViewHas('rentalStatus', 'current');
        $this->get('/admin/equipment?view=past&rental_status=waiting')->assertViewHas('rentalStatus', 'waiting');
        $this->get('/admin/equipment?view=nonsense')->assertViewHas('view', 'inventory')->assertViewHas('rentalStatus', 'all');
    }

    public function test_backfill_marks_only_paid_rentals_on_checked_in_bookings_as_collected(): void
    {
        $checkedInAt = now()->subHour()->startOfSecond();
        $checkedIn = $this->booking($this->student->member, 'Court 1', 10, 'checked_in');
        $checkedIn->update(['checked_in_at' => $checkedInAt]);
        $confirmed = $this->booking($this->student->member, 'Court 2', 10, 'confirmed');
        $alreadyCollectedAt = now()->subDay()->startOfSecond();

        $handedOut = $this->paidRental($checkedIn, collected: false);
        $unpaid = $this->paidRental($checkedIn, 'pending', collected: false);
        $notYet = $this->paidRental($confirmed, collected: false);
        $collected = $this->paidRental($checkedIn, collected: false);
        $collected->update(['collected_at' => $alreadyCollectedAt]);

        $migration = require base_path('database/migrations/2026_12_12_000001_backfill_rentals_collected_at.php');
        $migration->up();
        $migration->up();

        $this->assertEquals($checkedInAt, $handedOut->fresh()->collected_at);
        $this->assertNull($unpaid->fresh()->collected_at);
        $this->assertNull($notYet->fresh()->collected_at);
        $this->assertEquals($alreadyCollectedAt, $collected->fresh()->collected_at);
    }

    public function test_admin_can_add_edit_and_delete_equipment_with_validation(): void
    {
        $this->actingAs($this->admin);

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

        $this->rental($this->booking($this->student->member, 'Court 1'), 1);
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
        $booking = $this->booking($this->student->member, 'Court 1');

        $this->rent($booking, 4)->assertSessionHasErrors('qty.' . $this->racket->id);
        $this->rent($booking, 0)->assertSessionHasErrors('qty');
        $this->assertSame(0, Rental::count());

        $this->rent($booking, 3)->assertSessionHasNoErrors();
        $this->rent($booking, 1)->assertSessionHasErrors('qty.' . $this->racket->id);
        $this->assertSame(3, (int) Rental::sum('quantity'));
    }

    public function test_equipment_from_another_facility_or_past_booking_is_rejected(): void
    {
        $booking = $this->booking($this->student->member, 'Court 1');
        $squashRacket = Equipment::where('name', 'Squash racket')->firstOrFail();

        $this->actingAs($this->student)->post('/facilities/equipment', ['booking_id' => $booking->id, 'qty' => [$squashRacket->id => 1]])->assertSessionHasErrors('qty');

        $booking->update(['starts_at' => now()->subHour(), 'ends_at' => now()]);
        $this->rent($booking, 1)->assertSessionHasErrors('booking_id');

        $this->assertSame(0, Rental::count());
    }

    public function test_stock_reduces_for_overlapping_bookings_and_frees_after_return(): void
    {
        $mine = $this->booking($this->student->member, 'Court 1');
        $overlap = $this->booking($this->otherMember(), 'Court 2');
        $later = $this->booking($this->student->member, 'Court 2', 14);
        $cancelled = $this->booking($this->student->member, 'Court 3', 10, 'cancelled');

        $this->rent($mine, 2)->assertSessionHasNoErrors();
        $this->rental($cancelled, 3);

        $this->assertSame(1, $this->racket->availableFor($overlap));
        $this->assertSame(3, $this->racket->availableFor($later));
        $this->get('/facilities/equipment?booking=' . $mine->id)->assertOk()->assertSee('Only 1 left')->assertSee('2 × Yonex racket', false);

        $this->start($mine);
        $this->start($overlap);
        $this->assertSame(1, $this->racket->availableFor($overlap));

        $rental = Rental::where('booking_id', $mine->id)->firstOrFail();
        $this->markReturn($rental, 'returned')->assertSessionHasNoErrors();

        $this->assertSame(3, $this->racket->availableFor($overlap));
    }

    public function test_stale_pending_bookings_do_not_hold_equipment(): void
    {
        $other = $this->otherMember();
        $check = $this->booking($this->student->member, 'Court 1');

        $stale = $this->booking($other, 'Court 2', 10, 'pending');
        $stale->created_at = now()->subMinutes(AvailabilityService::PENDING_HOLD_MINUTES + 5);
        $stale->save();
        $this->rental($stale, 2);

        $this->assertSame(3, $this->racket->availableFor($check));

        $this->rental($this->booking($other, 'Court 3', 10, 'pending'), 1);

        $this->assertSame(2, $this->racket->availableFor($check));
    }

    public function test_late_and_damaged_returns_keep_exactly_one_penalty_in_step(): void
    {
        $owner = $this->otherMember();
        $late = $this->rental($this->start($this->booking($owner, 'Court 1')), 2);
        $damaged = $this->rental($this->start($this->booking($owner, 'Court 2')), 2);

        $this->markReturn($late, 'late')->assertSessionHas('penalty');
        $this->markReturn($late, 'late');
        $this->markReturn($damaged, 'damaged');
        $this->markReturn($damaged, 'damaged');

        $this->assertSame(1, Penalty::where('rental_id', $late->id)->count());
        $this->assertSame(1, Penalty::where('rental_id', $damaged->id)->count());

        $latePenalty = Penalty::where('rental_id', $late->id)->first();
        $this->assertEquals($owner->user_id, $latePenalty->member_id);
        $this->assertSame('10.00', $latePenalty->amount);
        $this->assertSame('fine', $latePenalty->type);
        $this->assertSame('active', $latePenalty->status);
        $this->assertSame('30.00', Penalty::where('rental_id', $damaged->id)->first()->amount);

        $this->markReturn($late, 'damaged');
        $this->assertSame(1, Penalty::where('rental_id', $late->id)->count());
        $this->assertSame('30.00', $latePenalty->fresh()->amount);
        $this->assertStringStartsWith('Damaged', $latePenalty->fresh()->reason);

        $this->markReturn($late, 'returned');
        $this->assertSame('returned', $late->fresh()->return_status);
        $this->assertSame(1, Penalty::where('rental_id', $late->id)->count());
        $this->assertSame('cancelled', $latePenalty->fresh()->status);

        $this->markReturn($late, 'late');
        $this->assertSame(1, Penalty::where('rental_id', $late->id)->count());
        $this->assertSame('cancelled', $latePenalty->fresh()->status);
        $this->assertSame('30.00', $latePenalty->fresh()->amount);
    }

    public function test_fine_and_its_cancellation_each_notify_the_member_once(): void
    {
        $owner = $this->otherMember();
        $rental = $this->rental($this->start($this->booking($owner, 'Court 1')), 2);
        $notices = fn () => Notification::where('user_id', $owner->user_id)->orderBy('id')->get();

        $this->markReturn($rental, 'late');
        $this->markReturn($rental, 'late');

        $this->assertCount(1, $notices());
        $this->assertSame('ban', $notices()[0]->type);
        $this->assertSame('You have a RM10.00 fine for returning 2 x Yonex racket late.', $notices()[0]->message);

        $this->markReturn($rental, 'returned');
        $this->markReturn($rental, 'returned');

        $this->assertCount(2, $notices());
        $this->assertSame('Your RM10.00 fine for 2 x Yonex racket is cancelled. It was marked returned.', $notices()[1]->message);

        $fresh = $this->rental($this->start($this->booking($owner, 'Court 2')), 1);
        $this->markReturn($fresh, 'returned');

        $this->assertCount(2, $notices());
    }

    public function test_returned_creates_no_penalty_and_bad_status_is_rejected(): void
    {
        $rental = $this->rental($this->start($this->booking($this->student->member, 'Court 1')), 1);

        $this->markReturn($rental, 'returned')->assertSessionHasNoErrors();
        $this->markReturn($rental, 'returned');
        $this->markReturn($rental, 'lost')->assertSessionHasErrors('return_status');

        $this->assertSame('returned', $rental->fresh()->return_status);
        $this->assertSame(0, Penalty::count());
    }

    public function test_return_cannot_be_marked_before_the_booking_starts(): void
    {
        $rental = $this->rental($this->booking($this->student->member, 'Court 1'), 1);

        $this->markReturn($rental, 'late')->assertSessionHasErrors('return_status');

        $this->assertNull($rental->fresh()->return_status);
        $this->assertSame(0, Penalty::count());
    }

    public function test_pages_show_equipment_and_rentals_from_the_database(): void
    {
        $booking = $this->booking($this->student->member, 'Court 1');
        $booking->update(['starts_at' => today()->setTime(0, 1), 'ends_at' => today()->setTime(0, 2)]);
        $this->rental($booking, 2);

        $this->actingAs($this->admin)->get('/admin/equipment')->assertOk()->assertSee('Yonex racket')->assertSee('2 × Yonex racket', false)->assertSee('1 of 3 free')->assertSee('Demo Student');
        $this->actingAs($this->student)->get('/facilities/equipment')->assertOk()->assertSee('Yonex racket')->assertSee('Shuttle tube (6)')->assertDontSee('<select', false);
    }

    public function test_marking_a_return_again_keeps_a_lifted_or_appealed_fine(): void
    {
        $rental = $this->rental($this->start($this->booking($this->otherMember(), 'Court 1')), 2);
        $this->markReturn($rental, 'late');
        $penalty = Penalty::where('rental_id', $rental->id)->firstOrFail();

        $penalty->update(['status' => 'lifted']);
        $this->markReturn($rental, 'late');
        $this->assertSame('lifted', $penalty->fresh()->status);

        $this->markReturn($rental, 'damaged');
        $this->assertSame('lifted', $penalty->fresh()->status);
        $this->assertSame('10.00', $penalty->fresh()->amount);

        $penalty->update(['status' => 'appealed']);
        $this->markReturn($rental, 'damaged');
        $this->markReturn($rental, 'late');
        $this->assertSame('appealed', $penalty->fresh()->status);
        $this->assertSame('10.00', $penalty->fresh()->amount);
        $this->assertSame(1, Penalty::where('rental_id', $rental->id)->count());
    }

    public function test_equipment_page_query_count_does_not_grow_with_items(): void
    {
        $this->rental($this->start($this->booking($this->student->member, 'Court 1')), 2);
        $queries = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($this->admin)->get('/admin/equipment')->assertOk()->assertSee('1 of 3 free')->assertSee('2 items out now');
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $queries();
        $before = $queries();

        foreach (range(1, 5) as $i) {
            Equipment::create(['facility_id' => $this->badminton->id, 'name' => 'Spare net ' . $i, 'stock' => 2, 'rental_price' => 1]);
        }

        $this->assertSame($before, $queries());
    }
}
