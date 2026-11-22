<?php

namespace App\Mail;

use App\Models\Prospect;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProductionReadyInternalAlert extends Mailable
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
            subject: '📦 PRODUCTION HANDOVER: "' . $this->prospect->book_title . '" is Ready for Print & Distribution',
        );
    }

    public function content(): Content
    {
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

