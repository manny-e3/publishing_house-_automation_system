<?php

namespace App\Mail;

use App\Models\Prospect;
use App\Traits\UsesCustomEmailTemplate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ManuscriptRejected extends Mailable
{
    use SerializesModels, UsesCustomEmailTemplate;

    public $prospect;

    public function __construct(Prospect $prospect)
    {
        $this->prospect = $prospect;
    }

    protected function getCustomTemplate(): ?array
    {
        return $this->resolveCustomTemplate('manuscript_rejected', [
            'author_name' => $this->prospect->name ?? '',
            'book_title' => $this->prospect->book_title ?? '',
        ]);
    }

    public function envelope(): Envelope
    {
        $custom = $this->getCustomTemplate();

        return new Envelope(
            subject: $custom['subject'] ?? 'Review Update Regarding Your Manuscript',
        );
    }

    public function content(): Content
    {
        $custom = $this->getCustomTemplate();
        if ($custom) {
            return new Content(view: 'emails.dynamic', with: ['body' => $custom['body']]);
        }

        return new Content(
            view: 'emails.manuscript_rejected',
        );
    }
}