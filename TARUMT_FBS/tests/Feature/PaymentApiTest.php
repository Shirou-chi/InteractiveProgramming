<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'admin@tarc.edu.my')->firstOrFail());
    }

    public function test_missing_request_id_is_an_invalid_request(): void
    {
        $this->getJson('/api/payment-status?timeStamp=2026-12-07 10:00:00&bookingID=1')
            ->assertStatus(400)
            ->assertJsonStructure(['status', 'status_message', 'requestID', 'timeStamp', 'data'])
            ->assertJsonPath('status', 400)
            ->assertJsonPath('status_message', 'Invalid Request');
    }

    public function test_non_integer_booking_id_is_an_invalid_request(): void
    {
        $this->getJson('/api/payment-status?requestID=R1&timeStamp=2026-12-07 10:00:00&bookingID=abc')
            ->assertStatus(400)
            ->assertJsonPath('requestID', 'R1');
    }

    public function test_unknown_booking_has_no_payment(): void
    {
        $this->getJson('/api/payment-status?requestID=R2&timeStamp=2026-12-07 10:00:00&bookingID=999999')
            ->assertOk()
            ->assertJsonPath('status', 200)
            ->assertJsonPath('status_message', 'Payment Not Found')
            ->assertJsonPath('data', null);
    }

    public function test_paid_payment_is_found(): void
    {
        $booking = Booking::first();
        $booking->update(['booking_as' => 'alumni']);
        Payment::where('booking_id', $booking->id)->delete();
        Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'paid',
            'subtotal' => 15.00,
            'discount' => 0,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
            'receipt_no' => 'RCP-20261207-00001',
            'paid_at' => '2026-12-07 10:15:00',
        ]);

        $this->getJson('/api/payment-status?requestID=M3-abc&timeStamp=2026-12-07 10:00:00&bookingID=' . $booking->id)
            ->assertOk()
            ->assertJsonPath('status_message', 'Payment Found')
            ->assertJsonPath('requestID', 'M3-abc')
            ->assertJsonPath('data.bookingID', $booking->id)
            ->assertJsonPath('data.paymentStatus', 'paid')
            ->assertJsonPath('data.amount', '17.90')
            ->assertJsonPath('data.receiptNo', 'RCP-20261207-00001')
            ->assertJsonPath('data.paidAt', '2026-12-07 10:15:00');
    }

    public function test_free_student_booking_reports_free(): void
    {
        $booking = Booking::whereNull('purpose')->where('booking_as', 'student')->first();
        $url = '/api/payment-status?requestID=M3-free&timeStamp=2026-12-07 10:00:00&bookingID=' . $booking->id;

        $this->getJson($url)
            ->assertOk()
            ->assertJsonStructure(['status', 'status_message', 'requestID', 'timeStamp', 'data'])
            ->assertJsonPath('status_message', 'Payment Found')
            ->assertJsonPath('requestID', 'M3-free')
            ->assertJsonPath('data.bookingID', $booking->id)
            ->assertJsonPath('data.paymentStatus', 'free')
            ->assertJsonPath('data.amount', '0.00')
            ->assertJsonPath('data.receiptNo', null)
            ->assertJsonPath('data.paidAt', null);

        $booking->update(['status' => 'cancelled']);

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('status_message', 'Payment Not Found')
            ->assertJsonPath('data', null);

        $booking->update(['status' => 'confirmed', 'booking_as' => 'alumni']);

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('status_message', 'Payment Not Found')
            ->assertJsonPath('data', null);

        $event = Booking::whereNotNull('purpose')->first();

        $this->getJson('/api/payment-status?requestID=M3-ev&timeStamp=2026-12-07 10:00:00&bookingID=' . $event->id)
            ->assertOk()
            ->assertJsonPath('status_message', 'Payment Not Found');
    }

    public function test_event_booking_reports_both_parts_together(): void
    {
        $booking = Booking::whereNotNull('purpose')->first();
        $part = ['booking_id' => $booking->id, 'status' => 'pending', 'subtotal' => 30.00, 'discount' => 0, 'sst' => 1.80, 'fee' => 1.00, 'amount' => 32.80];
        $deposit = Payment::create($part + ['type' => 'deposit']);
        $balance = Payment::create(array_merge($part, ['type' => 'balance', 'amount' => 32.70]));
        $url = '/api/payment-status?requestID=M3-ev&timeStamp=2026-12-07 10:00:00&bookingID=' . $booking->id;

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('status_message', 'Payment Found')
            ->assertJsonPath('data.paymentStatus', 'pending')
            ->assertJsonPath('data.amount', '65.50')
            ->assertJsonPath('data.receiptNo', null)
            ->assertJsonPath('data.paidAt', null);

        $deposit->update(['status' => 'paid', 'receipt_no' => 'RCP-20261207-00001', 'paid_at' => '2026-12-07 10:15:00']);

        $this->getJson($url)
            ->assertJsonPath('data.paymentStatus', 'partially_paid')
            ->assertJsonPath('data.amount', '65.50')
            ->assertJsonPath('data.receiptNo', 'RCP-20261207-00001')
            ->assertJsonPath('data.paidAt', '2026-12-07 10:15:00');

        $balance->update(['status' => 'paid', 'receipt_no' => 'RCP-20261220-00002', 'paid_at' => '2026-12-20 09:00:00']);

        $this->getJson($url)
            ->assertJsonPath('data.paymentStatus', 'paid')
            ->assertJsonPath('data.amount', '65.50')
            ->assertJsonPath('data.receiptNo', 'RCP-20261220-00002')
            ->assertJsonPath('data.paidAt', '2026-12-20 09:00:00');
    }

    public function test_equipment_payment_is_ignored_when_picking_the_booking_payment(): void
    {
        $booking = Booking::whereNull('purpose')->first();
        $booking->payments()->create(['type' => 'booking', 'status' => 'paid', 'subtotal' => 20.00, 'discount' => 0, 'sst' => 0, 'fee' => 0, 'amount' => 20.00, 'receipt_no' => 'RCP-20261207-00010', 'paid_at' => '2026-12-07 09:00:00']);
        $booking->payments()->create(['type' => 'equipment', 'status' => 'pending', 'subtotal' => 5.00, 'discount' => 0, 'sst' => 0, 'fee' => 0, 'amount' => 5.00]);

        $this->getJson('/api/payment-status?requestID=M3-eq&timeStamp=2026-12-07 10:00:00&bookingID=' . $booking->id)
            ->assertOk()
            ->assertJsonPath('data.paymentStatus', 'paid')
            ->assertJsonPath('data.amount', '20.00')
            ->assertJsonPath('data.receiptNo', 'RCP-20261207-00010');
    }

    public function test_m3_booking_service_returns_the_fields_the_lookup_page_shows(): void
    {
        $booking = Booking::with('unit.facility')->first();

        $this->withHeaders(['X-Module-Key' => 'test-module-key'])->getJson('/api/booking-details?requestID=M4-1&timeStamp=2026-12-07 10:00:00&bookingID=' . $booking->id)
            ->assertOk()
            ->assertJsonPath('status_message', 'Booking Found')
            ->assertJsonPath('requestID', 'M4-1')
            ->assertJsonPath('data.facility', $booking->unit->facility->name)
            ->assertJsonPath('data.unit', $booking->unit->name)
            ->assertJsonPath('data.status', $booking->status);
    }
}
