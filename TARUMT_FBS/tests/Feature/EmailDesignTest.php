<?php

namespace Tests\Feature;

use App\Mail\BasicMail;
use App\Services\EmailService;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailDesignTest extends TestCase
{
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
}
