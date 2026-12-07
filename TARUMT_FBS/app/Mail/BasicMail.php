<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BasicMail extends Mailable
{
    public $subjectLine;
    public $messageText;
    public $buttonText;
    public $buttonUrl;

    public function __construct($subjectLine, $messageText, $buttonText = null, $buttonUrl = null)
    {
        $this->subjectLine = $subjectLine;
        $this->messageText = $messageText;
        $this->buttonText = $buttonText;
        $this->buttonUrl = $buttonUrl;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.basic');
    }
}
