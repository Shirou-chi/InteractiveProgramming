<?php

/** Author: Low Jwen Siong (M3 Booking & Queue) */

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Http\Controllers\PaymentApiController;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Price;
use App\Models\User;
use App\Services\FacilityServiceClient;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingServiceClientTest extends TestCase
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

    private function pendingBooking(): Booking
    {
        $alumni = User::where('email', 'demo.alumni@example.com')->first();
        $this->actingAs($alumni);

        return $alumni->member->bookings()->where('status', 'pending')->whereNull('purpose')->first();
    }

    private function paymentStatus(string $status)
    {
        return Http::response([
            'status' => 200,
            'status_message' => 'Payment Found',
            'requestID' => 'M3-1',
            'timeStamp' => '2026-12-07 10:00:00',
            'data' => ['bookingID' => 1, 'paymentStatus' => $status, 'amount' => '17.90', 'receiptNo' => 'R-1', 'paidAt' => '2026-12-07 10:00:00'],
        ]);
    }

    public function test_court_page_shows_the_price_from_the_facility_service(): void
    {
        Http::fake([
            '*' => Http::response([
                'status' => 200,
                'status_message' => 'Availability Found',
                'data' => ['price' => '15.00', 'slots' => [], 'closures' => []],
            ]),
        ]);

        $facility = Facility::where('name', 'Badminton')->first();

        $this->get('/book/unit/' . $facility->id . '?date=2026-12-08&time=19:00')
            ->assertOk()
            ->assertSee('RM15.00');

        Http::assertSent(function ($request) use ($facility) {
            return str_contains($request->url(), '/api/facility/availability')
                && $request['facilityID'] == $facility->id
                && $request['date'] === '2026-12-08'
                && $request['role'] === 'student'
                && str_starts_with($request['requestID'], 'M3-');
        });
    }

    public function test_facility_client_reads_the_real_m2_availability_service(): void
    {
        Http::fake(function ($request) {
            $url = parse_url($request->url());
            $response = $this->withHeaders(['X-Module-Key' => $request->header('X-Module-Key')[0] ?? ''])->getJson($url['path'] . '?' . $url['query']);

            return Http::response($response->json(), $response->status());
        });

        $facility = Facility::where('name', 'Badminton')->first();
        $data = FacilityServiceClient::availability($facility->id, '2026-12-08', 'alumni');

        $this->assertSame('15.00', $data['price']);
        $this->assertSame('unit', $data['bookingMode']);
        $this->assertSame(['unitID', 'unit', 'startsAt', 'endsAt', 'available', 'spotsLeft', 'reason'], array_keys($data['slots'][0]));
        Http::assertSent(fn ($request) => str_contains($request->url(), '/api/facility/availability'));
    }

    public function test_free_member_sees_confirm_wording_on_the_booking_pages(): void
    {
        Http::fake(['*' => Http::response(['data' => ['price' => '0.00']])]);
        $facility = Facility::where('name', 'Badminton')->first();

        $this->get('/book/unit/' . $facility->id . '?date=2026-12-08&time=19:00')
            ->assertOk()
            ->assertSee('Confirm booking')
            ->assertSee('Free')
            ->assertDontSee('SST 6%')
            ->assertDontSee('Continue to payment')
            ->assertDontSee('pending');

        $this->get('/book/session')
            ->assertOk()
            ->assertSee('Confirm booking')
            ->assertDontSee('stays pending');
    }

    public function test_paid_member_sees_payment_wording_on_the_booking_pages(): void
    {
        Http::fake(['*' => Http::response(['data' => ['price' => '15.00']])]);
        $facility = Facility::where('name', 'Badminton')->first();

        $this->get('/book/unit/' . $facility->id . '?date=2026-12-08&time=19:00')
            ->assertOk()
            ->assertSee('Continue to payment')
            ->assertSee('SST 6%')
            ->assertDontSee('Confirm booking');

        $this->get('/book/session')
            ->assertOk()
            ->assertSee('Book my spot')
            ->assertSee('stays pending');
    }

    public function test_booking_pages_show_price_unavailable_when_the_facility_service_is_down(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $facility = Facility::where('name', 'Badminton')->first();

        $this->get('/book/unit/' . $facility->id . '?date=2026-12-08&time=19:00')
            ->assertOk()
            ->assertSee('Price unavailable')
            ->assertSee('Continue to payment');

        $this->get('/book/session')
            ->assertOk()
            ->assertSee('Price unavailable')
            ->assertSee('Book my spot');
    }

    public function test_paid_booking_is_confirmed_on_the_ticket_page(): void
    {
        Http::fake(['*' => $this->paymentStatus('paid')]);
        $booking = $this->pendingBooking();

        $this->get('/bookings/' . $booking->id . '/ticket')
            ->assertOk()
            ->assertSee('Payment received. Your booking is confirmed.');

        $this->assertSame('confirmed', $booking->fresh()->status);

        Http::assertSent(function ($request) use ($booking) {
            return str_contains($request->url(), '/api/payment-status') && $request['bookingID'] == $booking->id;
        });
    }

    private function useRealPaymentService()
    {
        Http::fake(function ($request) {
            $response = app(PaymentApiController::class)->status(Request::create($request->url()));

            return Http::response($response->getData(true), $response->status());
        });
    }

    public function test_ticket_confirms_with_the_real_m4_payment_status_once_paid(): void
    {
        $this->useRealPaymentService();
        $booking = $this->pendingBooking();

        $this->get('/bookings/' . $booking->id . '/ticket')->assertOk();
        $this->assertSame('pending', $booking->fresh()->status);

        Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'paid',
            'subtotal' => 15.00,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
            'receipt_no' => 'RCP-20261207-00001',
            'paid_at' => now(),
        ]);

        $this->get('/bookings/' . $booking->id . '/ticket')
            ->assertOk()
            ->assertSee('Payment received. Your booking is confirmed.');

        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertDatabaseHas('notifications', ['user_id' => $booking->member_id, 'type' => 'booking_reminder']);
    }

    public function test_ticket_confirms_when_the_real_m4_service_says_free(): void
    {
        $this->useRealPaymentService();
        $booking = $this->pendingBooking();
        Price::where('facility_id', $booking->unit->facility_id)->where('role', 'alumni')->update(['amount' => 0]);

        $this->get('/bookings/' . $booking->id . '/ticket')->assertOk();

        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_unpaid_booking_stays_pending(): void
    {
        Http::fake(['*' => $this->paymentStatus('partially_paid')]);
        $booking = $this->pendingBooking();

        $this->get('/bookings/' . $booking->id . '/ticket')
            ->assertOk()
            ->assertDontSee('Payment service unavailable');

        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_paid_booking_stays_pending_when_the_slot_was_taken(): void
    {
        Http::fake(['*' => $this->paymentStatus('paid')]);
        $booking = $this->pendingBooking();
        $other = Member::whereHas('user', function ($query) {
            $query->where('email', 'demo2@student.tarc.edu.my');
        })->first();

        Booking::create([
            'member_id' => $other->user_id,
            'unit_id' => $booking->unit_id,
            'booking_as' => 'student',
            'starts_at' => $booking->starts_at,
            'ends_at' => $booking->ends_at,
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ]);

        $this->get('/bookings/' . $booking->id . '/ticket')
            ->assertOk()
            ->assertSee('this time is no longer free');

        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_paid_hold_is_cancelled_and_refunded_when_the_member_has_an_overlapping_booking(): void
    {
        Http::fake(['*' => $this->paymentStatus('paid')]);
        $booking = $this->pendingBooking();
        $other = Booking::create([
            'member_id' => $booking->member_id,
            'unit_id' => Facility::where('booking_mode', 'shared')->first()->units()->first()->id,
            'booking_as' => 'alumni',
            'starts_at' => $booking->starts_at,
            'ends_at' => $booking->ends_at,
            'status' => 'confirmed',
            'qr_token' => Str::random(32),
        ]);
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'type' => 'booking',
            'status' => 'paid',
            'subtotal' => 15.00,
            'sst' => 0.90,
            'fee' => 2.00,
            'amount' => 17.90,
            'receipt_no' => 'RCP-20261207-00002',
            'paid_at' => now(),
        ]);

        $this->assertUnitLockedBeforeReads(fn () => $this->get('/bookings/' . $booking->id . '/ticket'))
            ->assertOk()
            ->assertSee('You already have a booking at that time or 3 bookings that day, so this booking was cancelled.')
            ->assertDontSee('Payment received. Your booking is confirmed.');

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('confirmed', $other->fresh()->status);
        $this->assertSame(1, $payment->refunds()->count());
    }

    public function test_booking_cancelled_during_the_payment_call_is_not_confirmed(): void
    {
        $booking = $this->pendingBooking();
        $response = $this->paymentStatus('paid');

        Http::fake(['*' => function () use ($booking, $response) {
            Booking::whereKey($booking->id)->update(['status' => 'cancelled']);

            return $response;
        }]);

        $this->get('/bookings/' . $booking->id . '/ticket')
            ->assertOk()
            ->assertDontSee('Payment received. Your booking is confirmed.');

        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_ticket_shows_payment_service_unavailable_when_it_is_down(): void
    {
        Http::fake([
            '*' => Http::sequence()
                ->push('Server Error', 500)
                ->pushFailedConnection(),
        ]);
        $booking = $this->pendingBooking();

        $this->get('/bookings/' . $booking->id . '/ticket')->assertOk()->assertSee('Payment service unavailable');
        $this->get('/bookings/' . $booking->id . '/ticket')->assertOk()->assertSee('Payment service unavailable');

        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_confirmed_booking_does_not_call_the_payment_service(): void
    {
        Http::fake();
        $booking = $this->demoMember()->bookings()->where('status', 'confirmed')->whereNull('purpose')->first();

        $this->get('/bookings/' . $booking->id . '/ticket')->assertOk();

        Http::assertNothingSent();
    }
}
