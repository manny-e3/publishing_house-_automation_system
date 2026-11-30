<?php

namespace App\Mail;

use App\Models\Prospect;
use App\Traits\UsesCustomEmailTemplate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ChannelLiveAuthorNotification extends Mailable
{
    use SerializesModels, UsesCustomEmailTemplate;

    public Prospect $prospect;
    public string $channelName;
    public ?string $storefrontUrl;

    public function __construct(Prospect $prospect, string $channelName, ?string $storefrontUrl = null)
    {
        $this->prospect = $prospect;
        $this->channelName = $channelName;
        $this->storefrontUrl = $storefrontUrl;
    }

    protected function getCustomTemplate(): ?array
    {
        return $this->resolveCustomTemplate('channel_live_author', [
            'author_name' => $this->prospect->name ?? '',
            'book_title' => $this->prospect->book_title ?? '',
            'channel_name' => $this->channelName,
            'storefront_url' => $this->storefrontUrl ?? '',
            'portal_url' => route('portal.author.show', $this->prospect->id),
        ]);
    }

    public function envelope(): Envelope
    {
        $custom = $this->getCustomTemplate();

        return new Envelope(
            subject: $custom['subject'] ?? ('🎉 Congratulations! "' . $this->prospect->book_title . '" is now LIVE on ' . $this->channelName),
        );
    }

    public function content(): Content
    {
        $custom = $this->getCustomTemplate();
        if ($custom) {
            return new Content(view: 'emails.dynamic', with: ['body' => $custom['body']]);
        }

        return new Content(
            view: 'emails.channel_live_author',
            with: [
                'prospect' => $this->prospect,
                'channelName' => $this->channelName,
                'storefrontUrl' => $this->storefrontUrl,
                'portalUrl' => route('portal.author.show', $this->prospect->id),
            ],
        );
    }
}