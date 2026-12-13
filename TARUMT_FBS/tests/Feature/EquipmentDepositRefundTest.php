<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\Facility;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\FacilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class EquipmentDepositRefundTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Rental $rental;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->seed(FacilitySeeder::class);

        $this->admin = User::where('email', 'admin@tarc.edu.my')->firstOrFail();
        $student = User::where('email', 'demo@student.tarc.edu.my')->firstOrFail();
        $badminton = Facility::where('name', 'Badminton')->firstOrFail();
        $racket = Equipment::where('name', 'Yonex racket')->firstOrFail();
        $racket->update(['stock' => 3]);

        $booking = Booking::create([
            'member_id' => $student->id,
            'unit_id' => $badminton->units()->firstOrFail()->id,
            'booking_as' => 'student',
            'starts_at' => now()->subMinutes(30),
            'ends_at' => now()->addMinutes(30),
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ]);
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'type' => 'equipment',
            'status' => 'paid',
            'subtotal' => 17.00,
            'discount' => 0,
            'sst' => 0,
            'fee' => 0,
            'amount' => 17.00,
        ]);
        $this->rental = Rental::create([
            'booking_id' => $booking->id,
            'equipment_id' => $racket->id,
            'payment_id' => $payment->id,
            'quantity' => 1,
            'unit_price' => 7.00,
            'deposit' => 10.00,
        ]);
    }

    private function returnAll()
    {
        return $this->actingAs($this->admin)->put(
            route('facility.admin.bookings.return-rentals', $this->rental->booking_id),
            ['items' => [$this->rental->id => ['damaged_quantity' => 0]]]
        );
    }

    public function test_successful_deposit_refund_redirects_without_warning(): void
    {
        Http::fake(['*/api/refunds' => Http::response(['data' => [
            'paymentID' => $this->rental->payment_id,
            'refundID' => 1,
            'refundedAmount' => '10.00',
            'remainingAmount' => '7.00',
            'paymentStatus' => 'partially_refunded',
        ]])]);

        $this->returnAll()
            ->assertRedirect()
            ->assertSessionHas('status')
            ->assertSessionMissing('warning');
        Http::assertSentCount(1);
    }

    public function test_failed_deposit_refund_shows_the_m4_message(): void
    {
        Http::fake(['*/api/refunds' => Http::response(['status_message' => 'Payment already refunded'], 409)]);

        $this->returnAll()
            ->assertRedirect()
            ->assertSessionHas('status')
            ->assertSessionHas('warning', 'Return recorded, but M4 did not confirm the deposit refund. Payment already refunded');
    }
}
