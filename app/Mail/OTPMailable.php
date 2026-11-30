<?php

namespace App\Mail;

use App\Traits\UsesCustomEmailTemplate;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OTPMailable extends Mailable
{
    use SerializesModels, UsesCustomEmailTemplate;

    public $otp;

    public function __construct($otp)
    {
        $this->otp = $otp;
    }

    public function build()
    {
        $custom = $this->resolveCustomTemplate('otp_verification', [
            'otp' => $this->otp,
        ]);

        if ($custom) {
            return $this->subject($custom['subject'])
                        ->view('emails.dynamic')
                        ->with(['body' => $custom['body']]);
        }

        return $this->subject('Verify Your Login - Griots Hybrid')
                    ->view('emails.otp');
    }
}