<?php

namespace App\Mail;

use App\Models\Prospect;
use App\Models\User;
use App\Traits\UsesCustomEmailTemplate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ChannelLiveMarketingAlert extends Mailable
{
    use SerializesModels, UsesCustomEmailTemplate;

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

    protected function getCustomTemplate(): ?array
    {
        return $this->resolveCustomTemplate('channel_live_marketing', [
            'author_name' => $this->prospect->name ?? '',
            'book_title' => $this->prospect->book_title ?? '',
            'channel_name' => $this->channelName,
            'storefront_url' => $this->storefrontUrl ?? '',
            'marketing_dashboard_url' => route('dashboard.marketing.index'),
            'distribution_dashboard_url' => route('dashboard.distribution.index'),
        ]);
    }

    public function envelope(): Envelope
    {
        $custom = $this->getCustomTemplate();

        return new Envelope(
            subject: $custom['subject'] ?? ('📢 Distribution Alert: "' . $this->prospect->book_title . '" is LIVE on ' . $this->channelName),
        );
    }

    public function content(): Content
    {
        $custom = $this->getCustomTemplate();
        if ($custom) {
            return new Content(view: 'emails.dynamic', with: ['body' => $custom['body']]);
        }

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