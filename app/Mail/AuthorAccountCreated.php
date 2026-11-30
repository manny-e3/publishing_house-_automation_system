<?php

namespace App\Mail;

use App\Models\User;
use App\Traits\UsesCustomEmailTemplate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AuthorAccountCreated extends Mailable
{
    use SerializesModels, UsesCustomEmailTemplate;

    public $user;
    public $password;

    public function __construct(User $user, $password)
    {
        $this->user = $user;
        $this->password = $password;
    }

    protected function getCustomTemplate(): ?array
    {
        return $this->resolveCustomTemplate('author_account_created', [
            'user_name' => $this->user->name ?? '',
            'user_email' => $this->user->email ?? '',
            'password' => $this->password ?? '',
            'login_url' => route('login'),
        ]);
    }

    public function envelope(): Envelope
    {
        $custom = $this->getCustomTemplate();

        return new Envelope(
            subject: $custom['subject'] ?? 'Your Publishing Dashboard Access: The Archive',
        );
    }

    public function content(): Content
    {
        $custom = $this->getCustomTemplate();
        if ($custom) {
            return new Content(view: 'emails.dynamic', with: ['body' => $custom['body']]);
        }

        return new Content(
            view: 'emails.author_account_created',
        );
    }
}