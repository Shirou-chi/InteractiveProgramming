<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\States\BookingContext;
use App\States\BookingStateException;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingStateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoSeeder::class);
    }

    private function bookingWith(string $status): Booking
    {
        $booking = User::where('email', 'demo@student.tarc.edu.my')->first()->member->bookings()->whereNull('purpose')->first();
        $booking->update(['status' => $status]);

        return $booking;
    }

    public function test_pending_booking_can_be_confirmed(): void
    {
        $context = new BookingContext($this->bookingWith('pending'));
        $context->confirm();

        $this->assertSame('confirmed', $context->getStatus());
        $this->assertSame('confirmed', $context->getBooking()->fresh()->status);
    }

    public function test_pending_booking_can_be_cancelled(): void
    {
        $context = new BookingContext($this->bookingWith('pending'));
        $context->cancel();

        $this->assertSame('cancelled', $context->getBooking()->fresh()->status);
    }

    public function test_pending_booking_blocks_check_in_no_show_and_reschedule(): void
    {
        foreach (['checkIn', 'markNoShow', 'reschedule'] as $move) {
            $context = new BookingContext($this->bookingWith('pending'));

            try {
                $move === 'reschedule' ? $context->reschedule(now(), now()->addHour()) : $context->$move();
                $this->fail($move . ' should not be allowed on a pending booking.');
            } catch (BookingStateException $e) {
                $this->assertSame('pending', $context->getBooking()->fresh()->status);
            }
        }
    }

    public function test_confirmed_booking_can_check_in(): void
    {
        $context = new BookingContext($this->bookingWith('confirmed'));
        $context->checkIn();

        $booking = $context->getBooking()->fresh();
        $this->assertSame('checked_in', $booking->status);
        $this->assertNotNull($booking->checked_in_at);
    }

    public function test_confirmed_booking_can_be_marked_no_show_or_cancelled(): void
    {
        $context = new BookingContext($this->bookingWith('confirmed'));
        $context->markNoShow();
        $this->assertSame('no_show', $context->getBooking()->fresh()->status);

        $context = new BookingContext($this->bookingWith('confirmed'));
        $context->cancel();
        $this->assertSame('cancelled', $context->getBooking()->fresh()->status);
    }

    public function test_confirmed_booking_reschedule_keeps_it_confirmed(): void
    {
        $context = new BookingContext($this->bookingWith('confirmed'));
        $context->reschedule('2027-01-06 09:00:00', '2027-01-06 10:00:00');

        $booking = $context->getBooking()->fresh();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('2027-01-06 09:00', $booking->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2027-01-06 10:00', $booking->ends_at->format('Y-m-d H:i'));
    }

    public function test_confirmed_booking_cannot_be_confirmed_again(): void
    {
        $this->expectException(BookingStateException::class);

        (new BookingContext($this->bookingWith('confirmed')))->confirm();
    }

    public function test_finished_bookings_block_every_move(): void
    {
        foreach (['checked_in', 'no_show', 'cancelled'] as $status) {
            foreach (['confirm', 'checkIn', 'markNoShow', 'cancel', 'reschedule'] as $move) {
                $context = new BookingContext($this->bookingWith($status));

                try {
                    $move === 'reschedule' ? $context->reschedule(now(), now()->addHour()) : $context->$move();
                    $this->fail($move . ' should not be allowed on a ' . $status . ' booking.');
                } catch (BookingStateException $e) {
                    $this->assertSame($status, $context->getBooking()->fresh()->status);
                }
            }
        }
    }
}
