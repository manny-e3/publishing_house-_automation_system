<?php

namespace App\Mail;

use App\Models\Prospect;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ChannelLiveMarketingAlert extends Mailable
{
    use SerializesModels;

    public Prospect $prospect;
    public string $channelName;
    public ?string $storefrontUrl;
    public ?User $verifiedBy;

    public function __construct(Prospect $prospect, string $channelName, ?string $storefrontUrl = null, ?User $verifiedBy = null)
    {
        $this->prospect = $prospect;
        $this->channelName = $channelName;
        $this->storefrontUrl = $storefrontUrl;
        $this->verifiedBy = $verifiedBy;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '📢 Distribution Alert: "' . $this->prospect->book_title . '" is LIVE on ' . $this->channelName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.channel_live_marketing',
            with: [
                'prospect' => $this->prospect,
                'channelName' => $this->channelName,
                'storefrontUrl' => $this->storefrontUrl,
                'verifiedBy' => $this->verifiedBy,
                'marketingDashboardUrl' => route('dashboard.marketing.index'),
                'distributionDashboardUrl' => route('dashboard.distribution.index'),
            ],
        );
    }
}

