<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\EmailTemplate;

class EmailTemplateSeeder extends Seeder
{
    public function run()
    {
        $templates = [
            [
                'key' => 'prospect_submitted',
                'name' => 'Manuscript Enquiry Received',
                'subject' => 'We have received your manuscript enquiry: {book_title}',
                'body' => '<p>Dear {author_name},</p><p>Thank you for submitting your manuscript excerpt for <strong>{book_title}</strong>. Our Acquisitions team is currently reviewing your submission.</p><p>You will receive an update once a decision has been reached.</p>',
                'placeholders' => ['author_name', 'book_title']
            ],
            [
                'key' => 'manuscript_accepted',
                'name' => 'Manuscript Accepted',
                'subject' => 'Congratulations! Your manuscript has been accepted',
                'body' => '<p>Dear {author_name},</p><p>We are pleased to inform you that your manuscript <strong>{book_title}</strong> has been accepted for publication.</p><p>Attached is your invoice to proceed with the first installment.</p>',
                'placeholders' => ['author_name', 'book_title']
            ],
            [
                'key' => 'manuscript_rejected',
                'name' => 'Manuscript Rejected',
                'subject' => 'Status Update: {book_title}',
                'body' => '<p>Dear {author_name},</p><p>Thank you for sharing your work with us. After careful review, we regret to inform you that we will not be proceeding with <strong>{book_title}</strong> at this time.</p><p>We wish you the best in your writing journey.</p>',
                'placeholders' => ['author_name', 'book_title']
            ],
            [
                'key' => 'otp_verification',
                'name' => 'OTP Verification Code',
                'subject' => '{otp} is your verification code',
                'body' => '<p>Your secure verification code is:</p><div style="background-color: #F4F9F6; border: 1px solid #D5E7DD; border-radius: 8px; padding: 15px; text-align: center; margin: 20px 0;"><h2 style="font-size: 32px; color: #00382B; letter-spacing: 6px; margin: 0; font-family: monospace;">{otp}</h2></div><p>This code expires in 10 minutes.</p>',
                'placeholders' => ['otp']
            ],
            [
                'key' => 'password_reset',
                'name' => 'Password Reset Request',
                'subject' => 'Reset Your Password - Griots Hybrid',
                'body' => '<h1 class="h1">Reset Your Password</h1><p>Hello <strong>{user_name}</strong>,</p><p>You recently requested to reset your password for your <strong>Griots Hybrid</strong> author account. Click the button below to securely choose a new password:</p><div style="text-align: center; margin: 32px 0;"><a href="{reset_url}" class="btn" style="background-color: #00382B; color: #ffffff !important; padding: 14px 34px; text-decoration: none; border-radius: 6px; font-weight: 600; display: inline-block; font-size: 14px; box-shadow: 0 4px 12px rgba(0, 56, 43, 0.2);">Reset Password &rarr;</a></div><div class="card-box" style="font-size: 13px; line-height: 1.5; color: #475569;"><strong>Security Notice:</strong> This password reset link will expire in <strong>60 minutes</strong>. If you did not request this password reset, no further action is needed and your account remains secure.</div>',
                'placeholders' => ['user_name', 'reset_url']
            ]
        ];

        foreach ($templates as $template) {
            EmailTemplate::updateOrCreate(['key' => $template['key']], $template);
        }
    }
}
