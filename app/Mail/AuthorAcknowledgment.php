<?php

namespace App\Mail;

use App\Models\Prospect;
use App\Traits\UsesCustomEmailTemplate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AuthorAcknowledgment extends Mailable
{
    use SerializesModels, UsesCustomEmailTemplate;

    public $prospect;

    public function __construct(Prospect $prospect)
    {
        $this->prospect = $prospect;
    }

    protected function getCustomTemplate(): ?array
    {
        return $this->resolveCustomTemplate('prospect_submitted', [
            'author_name' => $this->prospect->name,
            'book_title' => $this->prospect->book_title,
            'word_count' => number_format((int) $this->prospect->number_of_words),
            'publishing_model' => $this->prospect->determined_model?->label() ?? $this->prospect->determined_model ?? '',
        ]);
    }

    public function envelope(): Envelope
    {
        $custom = $this->getCustomTemplate();

        return new Envelope(
            subject: $custom['subject'] ?? ('Manuscript Excerpt Received: ' . $this->prospect->book_title . ' — Griots Hybrid'),
        );
    }

    public function content(): Content
    {
        $custom = $this->getCustomTemplate();
        if ($custom) {
            return new Content(view: 'emails.dynamic', with: ['body' => $custom['body']]);
        }

        return new Content(
            view: 'emails.author_acknowledgment',
        );
    }
}