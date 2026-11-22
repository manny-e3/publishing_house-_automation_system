<?php

namespace App\Mail;

use App\Models\Prospect;
use App\Models\User;
use App\Models\Contract;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TraditionalManuscriptAcceptedMail extends Mailable
{
    use SerializesModels;

    public $prospect;
    public $user;
    public $password;
    public $contract;

    public function __construct(Prospect $prospect, User $user, ?string $password = null, ?Contract $contract = null)
    {
        $this->prospect = $prospect;
        $this->user = $user;
        $this->password = $password;
        $this->contract = $contract;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Congratulations! Your Manuscript has been Accepted for Traditional Publishing - Griots Lounge',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.traditional_manuscript_accepted',
            with: [
                'prospect' => $this->prospect,
                'user' => $this->user,
                'password' => $this->password,
                'contract' => $this->contract,
                'portalLink' => route('portal.author.index'),
                'loginLink' => route('login'),
                'contractLink' => $this->contract ? route('contracts.show', $this->contract->id) : route('portal.author.index'),
            ]
        );
    }

    public function attachments(): array
    {
        if ($this->contract && !empty($this->contract->document_path) && Storage::disk('local')->exists($this->contract->document_path)) {
            $filename = 'Publishing_Agreement_' . Str::slug($this->prospect->book_title ?: 'manuscript') . '.pdf';
            return [
                Attachment::fromStorage($this->contract->document_path)
                    ->as($filename)
                    ->withMime('application/pdf'),
            ];
        }

        return [];
    }
}

