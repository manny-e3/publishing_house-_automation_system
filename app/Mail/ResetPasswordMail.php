<?php

namespace App\Mail;

use App\Models\User;
use App\Traits\UsesCustomEmailTemplate;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ResetPasswordMail extends Mailable
{
    use SerializesModels, UsesCustomEmailTemplate;

    public $user;
    public $resetUrl;

    public function __construct(User $user, string $resetUrl)
    {
        $this->user = $user;
        $this->resetUrl = $resetUrl;
    }

    public function build()
    {
        $custom = $this->resolveCustomTemplate('password_reset', [
            'user_name' => $this->user->name,
            'reset_url' => $this->resetUrl,
        ]);

        if ($custom) {
            return $this->subject($custom['subject'])
                        ->view('emails.dynamic')
                        ->with(['body' => $custom['body']]);
        }

        return $this->subject('Reset Your Password - Griots Hybrid')
                    ->view('emails.reset_password')
                    ->with([
                        'user' => $this->user,
                        'resetUrl' => $this->resetUrl,
                    ]);
    }
}