<?php

/** Author: Koh Kai Minn (M4 Payment & Reporting) */

namespace Tests\Feature;

use App\Mail\BasicMail;
use App\Models\Booking;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-07 10:00:00');
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'demo@student.tarc.edu.my')->firstOrFail());
        config(['services.stripe.key' => null, 'services.stripe.secret' => null]);
        Mail::fake();
    }

    private function member(string $name, string $email, string $no): Member
    {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => 'password', 'status' => 'active']);

        return Member::create(['user_id' => $user->id, 'member_no' => $no, 'joined_at' => now(), 'email' => $email]);
    }

    private function eventPart(Booking $booking, string $dueAt, string $status = 'pending'): Payment
    {
        return $booking->payments()->create([
            'type' => 'deposit',
            'status' => $status,
            'subtotal' => 30.00,
            'discount' => 0,
            'sst' => 1.80,
            'fee' => 1.00,
            'amount' => 32.80,
            'due_at' => $dueAt,
        ]);
    }

    private function eventBooking(): Booking
    {
        return $this->demoMember()->bookings()->whereNotNull('purpose')->first();
    }

    private function remind(): string
    {
        Artisan::call('payments:remind');

        return Artisan::output();
    }

    private function sentTo(string $email)
    {
        return Mail::sent(BasicMail::class, function ($mail) use ($email) {
            return $mail->hasTo($email);
        });
    }

    public function test_split_request_emails_each_player_once_but_not_the_booker(): void
    {
        $booking = $this->demoMember()->bookings()->whereNull('purpose')->first();
        $payment = $booking->payments()->create([
            'type' => 'booking', 'status' => 'pending', 'subtotal' => 15.00, 'discount' => 0, 'sst' => 0.90, 'fee' => 2.00, 'amount' => 17.90,
        ]);
        $booking->bookingParticipants()->create(['member_id' => $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002')->user_id]);
        $booking->bookingParticipants()->create(['member_id' => $this->member('Lim Wei Jie', 'limwj@student.tarc.edu.my', 'M0003')->user_id]);

        $this->post('/split', ['payment_id' => $payment->id])
            ->assertRedirect(route('payment.split-status', ['payment' => $payment->id]));

        Mail::assertSentCount(2);
        $this->assertCount(1, $this->sentTo('aisyah@student.tarc.edu.my'));
        $this->assertCount(1, $this->sentTo('limwj@student.tarc.edu.my'));
        $this->assertCount(0, $this->sentTo('demo@student.tarc.edu.my'));

        $mail = $this->sentTo('aisyah@student.tarc.edu.my')->first();
        $this->assertSame('TAR UMT FBS: Split-payment requests', $mail->subjectLine);
        $this->assertSame('Pay my share', $mail->buttonText);
        $this->assertSame(url('/split/status?payment=' . $payment->id), $mail->buttonUrl);
        $this->assertStringContainsString('RM5.96', $mail->messageText);
    }

    public function test_deposit_due_in_two_days_gets_one_reminder(): void
    {
        $booking = $this->eventBooking();
        $deposit = $this->eventPart($booking, '2026-12-09 10:00:00');

        $this->assertStringContainsString('Sent 1 reminder', $this->remind());

        $mail = $this->sentTo('demo@student.tarc.edu.my')->first();
        $this->assertSame('Payment due within 3 days', $mail->subjectLine);
        $this->assertSame('Pay now', $mail->buttonText);
        $this->assertSame(url('/events/payment?booking=' . $booking->id), $mail->buttonUrl);
        $this->assertNotNull($deposit->fresh()->last_reminded_at);

        $this->assertStringContainsString('Sent 0 reminder', $this->remind());
        Mail::assertSentCount(1);
    }

    public function test_balance_gets_no_reminder_while_the_deposit_is_unpaid(): void
    {
        $booking = $this->eventBooking();
        $deposit = $this->eventPart($booking, '2026-12-20 10:00:00');
        $balance = $this->eventPart($booking, '2026-12-09 10:00:00');
        $balance->update(['type' => 'balance']);

        $this->assertStringContainsString('Sent 0 reminder', $this->remind());
        Mail::assertNothingSent();

        $deposit->update(['status' => 'paid']);

        $this->assertStringContainsString('Sent 1 reminder', $this->remind());
        $this->assertNotNull($balance->fresh()->last_reminded_at);
    }

    public function test_due_tomorrow_reminder_comes_after_the_three_day_one(): void
    {
        $this->eventPart($this->eventBooking(), '2026-12-09 10:00:00');

        $this->remind();
        $this->travelTo('2026-12-08 14:00:00');
        $this->assertStringContainsString('Sent 1 reminder', $this->remind());

        $mails = $this->sentTo('demo@student.tarc.edu.my');
        $this->assertCount(2, $mails);
        $this->assertSame('Payment due within 24 hours', $mails->last()->subjectLine);

        $this->assertStringContainsString('Sent 0 reminder', $this->remind());
        Mail::assertSentCount(2);
    }

    public function test_paid_cancelled_and_past_due_parts_get_nothing(): void
    {
        $booking = $this->eventBooking();
        $this->eventPart($booking, '2026-12-09 10:00:00', 'paid');
        $this->eventPart($booking, '2026-12-06 10:00:00');

        $cancelled = Booking::create([
            'member_id' => $booking->member_id,
            'unit_id' => $booking->unit_id,
            'booking_as' => 'student',
            'starts_at' => '2027-01-10 09:00:00',
            'ends_at' => '2027-01-10 13:00:00',
            'status' => 'cancelled',
            'purpose' => 'Club tournament',
            'qr_token' => Str::random(32),
        ]);
        $this->eventPart($cancelled, '2026-12-09 10:00:00');

        $this->assertStringContainsString('Sent 0 reminder', $this->remind());
        Mail::assertNothingSent();
    }

    public function test_split_due_within_12_hours_emails_unpaid_players_once(): void
    {
        $booking = $this->demoMember()->bookings()->whereNull('purpose')->first();
        $payment = $booking->payments()->create([
            'type' => 'booking', 'status' => 'pending', 'subtotal' => 15.00, 'discount' => 0, 'sst' => 0.90, 'fee' => 2.00, 'amount' => 17.90,
            'due_at' => '2026-12-08 06:00:00',
        ]);
        $aisyah = $this->member('Aisyah Rahman', 'aisyah@student.tarc.edu.my', 'M0002');
        $lim = $this->member('Lim Wei Jie', 'limwj@student.tarc.edu.my', 'M0003');
        $payment->shares()->create(['member_id' => $booking->member_id, 'amount' => 5.98, 'status' => 'pending']);
        $payment->shares()->create(['member_id' => $aisyah->user_id, 'amount' => 5.96, 'status' => 'pending']);
        $payment->shares()->create(['member_id' => $lim->user_id, 'amount' => 5.96, 'status' => 'paid']);

        $this->remind();
        Mail::assertNothingSent();

        $this->travelTo('2026-12-07 20:00:00');
        $this->assertStringContainsString('Sent 1 reminder', $this->remind());

        Mail::assertSentCount(1);
        $mail = $this->sentTo('aisyah@student.tarc.edu.my')->first();
        $this->assertSame('Split payment due soon', $mail->subjectLine);
        $this->assertSame(url('/split/status?payment=' . $payment->id), $mail->buttonUrl);
        $this->assertNotNull($payment->fresh()->last_reminded_at);

        $this->remind();
        Mail::assertSentCount(1);
    }
}
