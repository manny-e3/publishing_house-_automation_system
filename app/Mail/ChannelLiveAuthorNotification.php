<?php

namespace App\Mail;

use App\Models\Prospect;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ChannelLiveAuthorNotification extends Mailable
{
    use SerializesModels;

    public Prospect $prospect;
    public string $channelName;
    public ?string $storefrontUrl;

    public function __construct(Prospect $prospect, string $channelName, ?string $storefrontUrl = null)
    {
        $this->prospect = $prospect;
        $this->channelName = $channelName;
        $this->storefrontUrl = $storefrontUrl;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '🎉 Congratulations! "' . $this->prospect->book_title . '" is now LIVE on ' . $this->channelName,
        );
    }

    public function content(): Content
    {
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

