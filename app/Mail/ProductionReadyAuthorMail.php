<?php

namespace App\Mail;

use App\Models\Prospect;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProductionReadyAuthorMail extends Mailable
{
    use SerializesModels;

    public Prospect $prospect;

    public function __construct(Prospect $prospect)
    {
        $this->prospect = $prospect;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '🎨 Production Complete: "' . $this->prospect->book_title . '" is Ready for Print & Distribution',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.production_ready_author',
            with: [
                'prospect' => $this->prospect,
                'portalUrl' => route('login'),
            ],
        );
    }
}

