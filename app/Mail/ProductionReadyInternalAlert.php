<?php

namespace App\Mail;

use App\Models\Prospect;
use App\Traits\UsesCustomEmailTemplate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProductionReadyInternalAlert extends Mailable
{
    use SerializesModels, UsesCustomEmailTemplate;

    public Prospect $prospect;

    public function __construct(Prospect $prospect)
    {
        $this->prospect = $prospect;
    }

    protected function getCustomTemplate(): ?array
    {
        return $this->resolveCustomTemplate('production_ready_internal', [
            'author_name' => $this->prospect->name ?? '',
            'book_title' => $this->prospect->book_title ?? '',
            'distribution_url' => route('dashboard.distribution.index'),
            'design_url' => route('dashboard.design.show', $this->prospect->id),
        ]);
    }

    public function envelope(): Envelope
    {
        $custom = $this->getCustomTemplate();

        return new Envelope(
            subject: $custom['subject'] ?? ('📦 PRODUCTION HANDOVER: "' . $this->prospect->book_title . '" is Ready for Print & Distribution'),
        );
    }

    public function content(): Content
    {
        $custom = $this->getCustomTemplate();
        if ($custom) {
            return new Content(view: 'emails.dynamic', with: ['body' => $custom['body']]);
        }

        return new Content(
            view: 'emails.production_ready_internal',
            with: [
                'prospect' => $this->prospect,
                'distributionUrl' => route('dashboard.distribution.index'),
                'designUrl' => route('dashboard.design.show', $this->prospect->id),
            ],
        );
    }
}