<?php

namespace App\Mail;

use App\Models\Prospect;
use App\Traits\UsesCustomEmailTemplate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewProspectAlert extends Mailable
{
    use SerializesModels, UsesCustomEmailTemplate;

    public $prospect;

    public function __construct(Prospect $prospect)
    {
        $this->prospect = $prospect;
    }

    protected function getCustomTemplate(): ?array
    {
        return $this->resolveCustomTemplate('new_prospect_alert', [
            'author_name' => $this->prospect->name ?? '',
            'book_title' => $this->prospect->book_title ?? '',
            'prospect_url' => route('admin.prospects.show', $this->prospect->id),
        ]);
    }

    public function envelope(): Envelope
    {
        $custom = $this->getCustomTemplate();

        return new Envelope(
            subject: $custom['subject'] ?? ('NEW PROSPECT: ' . $this->prospect->book_title . ' by ' . $this->prospect->name),
        );
    }

    public function content(): Content
    {
        $custom = $this->getCustomTemplate();
        if ($custom) {
            return new Content(view: 'emails.dynamic', with: ['body' => $custom['body']]);
        }

        return new Content(
            view: 'emails.new_prospect_alert',
            with: [
                'prospect' => $this->prospect,
                'url' => route('admin.prospects.show', $this->prospect->id),
            ],
        );
    }
}