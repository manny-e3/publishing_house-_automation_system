<?php

namespace App\Mail;

use App\Models\Prospect;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ExecutiveBoardAlertMail extends Mailable
{
    use SerializesModels;

    public Prospect $prospect;
    public ?string $notes;

    public function __construct(Prospect $prospect, ?string $notes = null)
    {
        $this->prospect = $prospect;
        $this->notes = $notes;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '⭐ EXECUTIVE ALERT: Traditional Contract Recommendation for "' . $this->prospect->book_title . '" (' . $this->prospect->name . ')',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.executive_board_alert',
            with: [
                'prospect' => $this->prospect,
                'notes' => $this->notes,
                'editorialUrl' => route('dashboard.editorial.show', $this->prospect->id),
                'acquisitionUrl' => route('dashboard.acquisition.show', $this->prospect->id),
            ],
        );
    }
}

