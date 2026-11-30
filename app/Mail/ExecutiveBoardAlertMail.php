<?php

namespace App\Mail;

use App\Models\Prospect;
use App\Traits\UsesCustomEmailTemplate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ExecutiveBoardAlertMail extends Mailable
{
    use SerializesModels, UsesCustomEmailTemplate;

    public Prospect $prospect;
    public ?string $notes;

    public function __construct(Prospect $prospect, ?string $notes = null)
    {
        $this->prospect = $prospect;
        $this->notes = $notes;
    }

    protected function getCustomTemplate(): ?array
    {
        return $this->resolveCustomTemplate('executive_board_alert', [
            'author_name' => $this->prospect->name ?? '',
            'book_title' => $this->prospect->book_title ?? '',
            'notes' => $this->notes ?? '',
            'editorial_url' => route('dashboard.editorial.show', $this->prospect->id),
            'acquisition_url' => route('dashboard.acquisition.show', $this->prospect->id),
        ]);
    }

    public function envelope(): Envelope
    {
        $custom = $this->getCustomTemplate();

        return new Envelope(
            subject: $custom['subject'] ?? ('⭐ EXECUTIVE ALERT: Traditional Contract Recommendation for "' . $this->prospect->book_title . '" (' . $this->prospect->name . ')'),
        );
    }

    public function content(): Content
    {
        $custom = $this->getCustomTemplate();
        if ($custom) {
            return new Content(view: 'emails.dynamic', with: ['body' => $custom['body']]);
        }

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