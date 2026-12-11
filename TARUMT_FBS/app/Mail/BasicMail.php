<?php

/** Author: TAR UMT FBS team (M1-M4) */

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

class BasicMail extends Mailable
{
    public const BADGE_COLORS = [
        'success' => ['background' => '#E3F5EA', 'text' => '#116B35'],
        'warning' => ['background' => '#FDF0DC', 'text' => '#A35200'],
        'danger' => ['background' => '#FCE6E6', 'text' => '#C42B2B'],
        'info' => ['background' => '#E5ECFC', 'text' => '#2F5BD3'],
    ];

    public $subjectLine;
    public $messageText;
    public $buttonText;
    public $buttonUrl;
    public $options;

    public function __construct($subjectLine, $messageText, $buttonText = null, $buttonUrl = null, array $options = [])
    {
        $this->subjectLine = $subjectLine;
        $this->messageText = $messageText;
        $this->buttonText = $buttonText;
        $this->buttonUrl = $buttonUrl;
        $this->options = $options;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        $tone = $this->options['badgeTone'] ?? 'info';

        return new Content(
            view: 'emails.basic',
            text: 'emails.basic-text',
            with: [
                'heading' => $this->options['heading'] ?? $this->subjectLine,
                'badge' => $this->options['badge'] ?? null,
                'badgeColors' => self::BADGE_COLORS[$tone] ?? self::BADGE_COLORS['info'],
                'details' => $this->options['details'] ?? [],
                'reference' => $this->options['reference'] ?? null,
                'code' => $this->options['code'] ?? null,
                'footnote' => $this->options['footnote'] ?? null,
                'preheader' => $this->options['preheader'] ?? Str::limit(preg_replace('/\s+/', ' ', (string) $this->messageText), 110),
            ],
        );
    }
}
