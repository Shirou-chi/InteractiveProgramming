<?php

/** Author: TAR UMT FBS team (M1-M4) */

namespace Tests\Feature;

use App\Mail\BasicMail;
use App\Models\Booking;
use App\Models\NotificationPreference;
use App\Models\Unit;
use App\Models\User;
use App\Services\EmailService;
use App\Services\PenaltyService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmailDesignTest extends TestCase
{
    use RefreshDatabase;

    private function seedDemo(): void
    {
        $this->withoutVite();
        $this->travelTo('2026-12-07 10:00:00');
        $this->seed(DemoSeeder::class);
        Http::fake();
        Mail::fake();
    }

    private function approvedMail(): BasicMail
    {
        return new BasicMail(
            'Your event request was approved',
            'FOCS Badminton Club day was approved.',
            'Pay deposit',
            'http://localhost/events/payment?booking=12&step=1',
            [
                'heading' => 'Event request approved',
                'badge' => 'Approved',
                'badgeTone' => 'success',
                'details' => ['Event' => '<script>alert(1)</script>', 'Deposit amount' => 'RM53.00'],
                'reference' => 'BK-00012',
                'footnote' => 'Unpaid events are cancelled after the due date.',
            ],
        );
    }

    public function test_html_shows_heading_badge_details_reference_and_button(): void
    {
        $mail = $this->approvedMail();

        $mail->assertSeeInHtml('Event request approved');
        $mail->assertSeeInHtml('Approved');
        $mail->assertSeeInHtml('#116B35', false);
        $mail->assertSeeInHtml('Deposit amount');
        $mail->assertSeeInHtml('RM53.00');
        $mail->assertSeeInHtml('Ref BK-00012');
        $mail->assertSeeInHtml('Pay deposit');
        $mail->assertSeeInHtml('http://localhost/events/payment?booking=12&amp;step=1', false);
        $mail->assertSeeInHtml('Unpaid events are cancelled after the due date.');
        $mail->assertSeeInHtml('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        $mail->assertDontSeeInHtml('<script>', false);
    }

    public function test_text_version_has_the_same_details_and_the_link(): void
    {
        $mail = $this->approvedMail();

        $mail->assertSeeInText('Event request approved');
        $mail->assertSeeInText('Status: Approved');
        $mail->assertSeeInText('Deposit amount: RM53.00');
        $mail->assertSeeInText('Ref BK-00012');
        $mail->assertSeeInText('Pay deposit: http://localhost/events/payment?booking=12&step=1', false);
    }

    public function test_code_is_shown_large_in_both_versions(): void
    {
        $mail = new BasicMail('Your TAR UMT verification code', 'Your code is 482913.', null, null, [
            'heading' => 'Your verification code',
            'code' => '482913',
            'footnote' => 'This code expires in 10 minutes.',
        ]);

        $mail->assertSeeInHtml('Your verification code');
        $mail->assertSeeInHtml('letter-spacing: 8px', false);
        $mail->assertSeeInHtml('482913');
        $mail->assertSeeInHtml('This code expires in 10 minutes.');
        $mail->assertSeeInText('Code: 482913');
    }

    public function test_old_five_argument_send_still_works(): void
    {
        Mail::fake();

        $this->assertTrue(EmailService::send('ali@student.tarc.edu.my', 'Hello', 'Hi Ali', 'Open TAR UMT FBS', 'http://localhost:8000'));

        Mail::assertSent(BasicMail::class, function (BasicMail $mail) {
            $mail->assertSeeInHtml('Hello');
            $mail->assertSeeInHtml('http://localhost:8000');
            $mail->assertSeeInText('Hi Ali');

            return $mail->hasTo('ali@student.tarc.edu.my') && $mail->options === [];
        });
    }

    public function test_event_approval_email_has_deposit_amount_due_date_and_reference(): void
    {
        $this->seedDemo();
        $event = Booking::create([
            'member_id' => $this->demoMember()->user_id,
            'unit_id' => Unit::where('name', 'Court 2')->first()->id,
            'booking_as' => 'student',
            'starts_at' => '2026-12-19 09:00:00',
            'ends_at' => '2026-12-19 12:00:00',
            'status' => 'pending',
            'purpose' => 'FOCS Badminton Club day',
            'qr_token' => Str::random(32),
        ]);

        $this->actingAs(User::where('email', 'admin@tarc.edu.my')->first())
            ->post('/admin/events/' . $event->id . '/approve')
            ->assertRedirect(route('booking.admin.event-approval'));

        $deposit = $event->payments()->where('type', 'deposit')->first();
        $this->assertSame('2026-12-12 09:00', $deposit->due_at->format('Y-m-d H:i'));

        Mail::assertSent(BasicMail::class, function (BasicMail $mail) use ($event, $deposit) {
            $details = $mail->options['details'];
            $mail->assertSeeInHtml('RM' . number_format($deposit->amount, 2));
            $mail->assertSeeInHtml('Sat 12 Dec 2026, 09:00');

            return $mail->hasTo('demo@student.tarc.edu.my')
                && $mail->options['badge'] === 'Approved'
                && $mail->options['reference'] === 'BK-' . str_pad($event->id, 5, '0', STR_PAD_LEFT)
                && $details['Event'] === 'FOCS Badminton Club day'
                && $details['Deposit amount'] === 'RM' . number_format($deposit->amount, 2)
                && $details['Deposit due'] === 'Sat 12 Dec 2026, 09:00'
                && $mail->buttonText === 'Pay deposit';
        });
    }

    public function test_free_booking_confirmed_email_has_the_booking_details(): void
    {
        $this->seedDemo();
        $member = $this->demoMember();
        NotificationPreference::create(['user_id' => $member->user_id, 'type' => 'booking_reminder', 'send_email' => true]);

        $this->actingAs($member->user)->post('/book', ['unit_id' => Unit::where('name', 'Court 1')->first()->id, 'starts_at' => '2026-12-07 12:00', 'hours' => 1]);

        $booking = Booking::latest('id')->first();
        $this->assertSame('confirmed', $booking->status);

        Mail::assertSent(BasicMail::class, function (BasicMail $mail) use ($booking) {
            $details = $mail->options['details'];

            return $mail->options['heading'] === 'Booking confirmed'
                && $details['Court'] === 'Court 1'
                && $details['Date'] === 'Mon 7 Dec 2026'
                && $details['Time'] === '12:00-13:00'
                && $details['Amount paid'] === 'Free'
                && $mail->options['reference'] === 'BK-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT)
                && $mail->buttonText === 'View ticket';
        });
    }

    public function test_ban_email_shows_reason_length_and_end(): void
    {
        $this->seedDemo();
        $member = $this->demoMember();

        PenaltyService::create($member, 'ban', 'No-show at Badminton Court 3');

        Mail::assertSent(BasicMail::class, function (BasicMail $mail) use ($member) {
            $mail->assertSeeInHtml('Booking paused');

            return $mail->hasTo($member->user->email)
                && $mail->options['badgeTone'] === 'warning'
                && $mail->options['details'] === [
                    'Reason' => 'No-show at Badminton Court 3',
                    'Length' => '12-hour',
                    'Ends' => 'Mon 7 Dec 2026, 22:00',
                ];
        });
    }

    public function test_registration_email_puts_the_code_in_the_code_box(): void
    {
        Mail::fake();

        $this->post(route('register.send-code'), ['account_type' => 'public', 'email' => 'aisyah@example.com'])
            ->assertRedirect(route('register-otp'));

        Mail::assertSent(BasicMail::class, function (BasicMail $mail) {
            preg_match('/\d{6}/', $mail->messageText, $match);

            return $mail->options['code'] === $match[0]
                && $mail->options['heading'] === 'Your verification code'
                && $mail->options['footnote'] === 'This code expires in 10 minutes.';
        });
    }
}
