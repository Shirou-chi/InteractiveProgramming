<?php

/** Author: TAR UMT FBS team (M1-M4) */

namespace Tests\Feature;

use App\Mail\BasicMail;
use App\Services\EmailService;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailServiceTest extends TestCase
{
    public function test_send_emails_the_right_person_with_the_right_subject(): void
    {
        Mail::fake();

        $sent = EmailService::send('ali@student.tarc.edu.my', 'Your OTP code', 'Code: <script>alert(1)</script>', 'Open TAR UMT FBS', 'http://localhost:8000');

        $this->assertTrue($sent);

        Mail::assertSent(BasicMail::class, function ($mail) {
            $mail->assertSeeInHtml('http://localhost:8000');
            $mail->assertDontSeeInHtml('<script>', false);
            $mail->assertSeeInHtml('&lt;script&gt;', false);

            return $mail->hasTo('ali@student.tarc.edu.my') && $mail->hasSubject('Your OTP code');
        });
    }

    public function test_send_returns_false_when_mail_fails(): void
    {
        Mail::shouldReceive('to')->andThrow(new \Exception('SMTP down'));

        $this->assertFalse(EmailService::send('ali@student.tarc.edu.my', 'Hello', 'Hi'));
    }
}
