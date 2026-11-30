<?php

namespace App\Mail;

use App\Models\Prospect;
use App\Traits\UsesCustomEmailTemplate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LeadRecoveryNudgeMail extends Mailable
{
    use SerializesModels, UsesCustomEmailTemplate;

    public $prospect;
    public $tone;

    public function __construct(Prospect $prospect, string $tone = 'casual')
    {
        $this->prospect = $prospect;
        $this->tone = $tone;
    }

    protected function getCustomTemplate(): ?array
    {
        $firstName = explode(' ', trim($this->prospect->name))[0] ?? 'Author';

        return $this->resolveCustomTemplate('lead_recovery_nudge', [
            'author_name' => $this->prospect->name ?? '',
            'first_name' => $firstName,
            'book_title' => $this->prospect->book_title ?? '',
            'tone' => $this->tone,
            'resume_url' => url('/enquiry?resume=' . $this->prospect->id),
        ]);
    }

    public function envelope(): Envelope
    {
        $custom = $this->getCustomTemplate();
        if ($custom) {
            return new Envelope(subject: $custom['subject']);
        }

        $firstName = explode(' ', trim($this->prospect->name))[0] ?? 'Author';

        if ($this->tone === 'casual') {
            $subject = "Hey {$firstName}, your story is waiting to be told! 📖 Let's bring it to life";
        } else {
            $subject = "Griots Hybrid — Follow-up on your publishing proposal for '{$this->prospect->book_title}'";
        }

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        $custom = $this->getCustomTemplate();
        if ($custom) {
            return new Content(view: 'emails.dynamic', with: ['body' => $custom['body']]);
        }

        return new Content(
            view: 'emails.lead_recovery_nudge',
            with: [
                'prospect' => $this->prospect,
                'tone' => $this->tone,
                'resumeUrl' => url('/enquiry?resume=' . $this->prospect->id),
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}