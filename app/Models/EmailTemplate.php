<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    protected $fillable = ['key', 'name', 'subject', 'body', 'placeholders'];

    protected $casts = [
        'placeholders' => 'array',
    ];

    /**
     * Central registry of all outgoing system emails, their default subjects,
     * starter HTML bodies, and supported placeholders.
     */
    public static function systemRegistry(): array
    {
        return [
            'prospect_submitted' => [
                'name' => 'Manuscript Enquiry Received',
                'subject' => 'Manuscript Excerpt Received: {book_title} — Griots Hybrid',
                'body' => '<p>Dear {author_name},</p><p>Thank you for submitting your manuscript excerpt for <strong>{book_title}</strong> ({word_count} words, {publishing_model}). Our Acquisitions team is currently reviewing your submission.</p><p>You will receive an update once a decision has been reached.</p>',
                'placeholders' => ['author_name', 'book_title', 'word_count', 'publishing_model'],
            ],
            'manuscript_accepted' => [
                'name' => 'Manuscript Accepted (Hybrid / Invoice)',
                'subject' => 'Congratulations! Manuscript Accepted - Invoice {invoice_number}',
                'body' => '<p>Dear {author_name},</p><p>We are pleased to inform you that your manuscript <strong>{book_title}</strong> has been accepted for publication.</p><p>Your invoice <strong>{invoice_number}</strong> for <strong>{amount}</strong> is attached. You can proceed to payment here: <a href="{checkout_link}">Pay Invoice</a>.</p><p>Portal Access: <a href="{login_link}">{login_link}</a> (Email: {user_email}, Password: {password})</p>',
                'placeholders' => ['author_name', 'book_title', 'invoice_number', 'amount', 'checkout_link', 'portal_link', 'login_link', 'user_email', 'password'],
            ],
            'traditional_manuscript_accepted' => [
                'name' => 'Manuscript Accepted (Traditional)',
                'subject' => 'Congratulations! Your Manuscript has been Accepted for Traditional Publishing - Griots Hybrid',
                'body' => '<p>Dear {author_name},</p><p>Congratulations! Your manuscript <strong>{book_title}</strong> has been accepted for <strong>Traditional Publishing</strong> (100% publisher-funded).</p><p>Please review and sign your Publishing Agreement here: <a href="{contract_link}">Review Contract</a></p><p>Portal Login: <a href="{login_link}">{login_link}</a> (Email: {user_email}, Password: {password})</p>',
                'placeholders' => ['author_name', 'book_title', 'portal_link', 'login_link', 'contract_link', 'user_email', 'password'],
            ],
            'manuscript_rejected' => [
                'name' => 'Manuscript Rejected',
                'subject' => 'Review Update Regarding Your Manuscript: {book_title}',
                'body' => '<p>Dear {author_name},</p><p>Thank you for sharing your work with us. After careful review, we regret to inform you that we will not be proceeding with <strong>{book_title}</strong> at this time.</p><p>We wish you the best in your writing journey.</p>',
                'placeholders' => ['author_name', 'book_title'],
            ],
            'otp_verification' => [
                'name' => 'OTP Verification Code',
                'subject' => '{otp} is your verification code',
                'body' => '<p>Your secure verification code is:</p><div style="background-color: #F4F9F6; border: 1px solid #D5E7DD; border-radius: 8px; padding: 15px; text-align: center; margin: 20px 0;"><h2 style="font-size: 32px; color: #00382B; letter-spacing: 6px; margin: 0; font-family: monospace;">{otp}</h2></div><p>This code expires in 10 minutes.</p>',
                'placeholders' => ['otp'],
            ],
            'password_reset' => [
                'name' => 'Password Reset Request',
                'subject' => 'Reset Your Password - Griots Hybrid',
                'body' => '<h1 class="h1">Reset Your Password</h1><p>Hello <strong>{user_name}</strong>,</p><p>You recently requested to reset your password for your <strong>Griots Hybrid</strong> account. Click the button below to choose a new password:</p><div style="text-align: center; margin: 32px 0;"><a href="{reset_url}" class="btn" style="background-color: #00382B; color: #ffffff !important; padding: 14px 34px; text-decoration: none; border-radius: 6px; font-weight: 600; display: inline-block; font-size: 14px;">Reset Password &rarr;</a></div><p>This password reset link will expire in 60 minutes.</p>',
                'placeholders' => ['user_name', 'reset_url'],
            ],
            'account_created' => [
                'name' => 'Author Account Created (General)',
                'subject' => 'Your Account Has Been Created - Griots Hybrid',
                'body' => '<p>Hello {user_name},</p><p>Your Griots Hybrid author account has been created.</p><p>Email: <strong>{user_email}</strong><br>Temporary Password: <strong>{password}</strong></p><p><a href="{login_url}">Login to Dashboard</a></p>',
                'placeholders' => ['user_name', 'user_email', 'password', 'login_url'],
            ],
            'author_account_created' => [
                'name' => 'Author Dashboard Access Created',
                'subject' => 'Your Publishing Dashboard Access: Griots Hybrid',
                'body' => '<p>Hello {user_name},</p><p>Your publishing dashboard access has been provisioned.</p><p>Email: <strong>{user_email}</strong><br>Password: <strong>{password}</strong></p><p><a href="{login_url}">Access Your Dashboard</a></p>',
                'placeholders' => ['user_name', 'user_email', 'password', 'login_url'],
            ],
            'user_welcome' => [
                'name' => 'Staff / Admin Welcome Email',
                'subject' => 'Administrative Access: Griots Hybrid',
                'body' => '<p>Hello {user_name},</p><p>Your administrative account on Griots Hybrid is ready.</p><p>Email: <strong>{user_email}</strong><br>Password: <strong>{password}</strong></p><p><a href="{login_url}">Login Here</a></p>',
                'placeholders' => ['user_name', 'user_email', 'password', 'login_url'],
            ],
            'payment_successful' => [
                'name' => 'Payment Confirmation & Project Activated',
                'subject' => 'Payment Confirmed - Project Activated!',
                'body' => '<p>Dear {author_name},</p><p>We have received your payment of <strong>{amount}</strong> for <strong>{book_title}</strong> (Invoice: {invoice_number}, Ref: {payment_reference}).</p><p>Your publishing project is now active! Your receipt is attached.</p>',
                'placeholders' => ['author_name', 'book_title', 'invoice_number', 'payment_reference', 'amount'],
            ],
            'balance_payment_successful' => [
                'name' => 'Balance Payment Confirmation & Receipt',
                'subject' => 'Payment Confirmation & Receipt',
                'body' => '<p>Dear {author_name},</p><p>Thank you for your balance payment of <strong>{amount}</strong> for <strong>{book_title}</strong> (Invoice: {invoice_number}, Ref: {payment_reference}).</p><p>Your official receipt is attached.</p>',
                'placeholders' => ['author_name', 'book_title', 'invoice_number', 'payment_reference', 'amount'],
            ],
            'payment_receipt_alert' => [
                'name' => 'Internal Payment Received Alert',
                'subject' => 'PAYMENT RECEIVED: Invoice {invoice_number}',
                'body' => '<p>Payment of <strong>{amount}</strong> has been received from <strong>{author_name}</strong> for <strong>{book_title}</strong>.</p><p>Invoice: {invoice_number} | Reference: {payment_reference}</p>',
                'placeholders' => ['author_name', 'book_title', 'invoice_number', 'payment_reference', 'amount'],
            ],
            'project_status_updated' => [
                'name' => 'Project Status Updated (Author)',
                'subject' => 'Update on your book: {book_title}',
                'body' => '<p>Dear {author_name},</p><p>Your book <strong>{book_title}</strong> has moved to the <strong>{status_name}</strong> stage.</p><p>{message_body}</p>',
                'placeholders' => ['author_name', 'book_title', 'status_name', 'message_body'],
            ],
            'production_ready_author' => [
                'name' => 'Production Complete (Author)',
                'subject' => '🎨 Production Complete: "{book_title}" is Ready for Print & Distribution',
                'body' => '<p>Dear {author_name},</p><p>All production formats for <strong>{book_title}</strong> are complete and certified ready for print &amp; global distribution!</p><p><a href="{portal_url}">Access Author Portal</a></p>',
                'placeholders' => ['author_name', 'book_title', 'portal_url'],
            ],
            'production_ready_internal' => [
                'name' => 'Production Handover (Internal Alert)',
                'subject' => '📦 PRODUCTION HANDOVER: "{book_title}" is Ready for Print & Distribution',
                'body' => '<p><strong>{book_title}</strong> by {author_name} has completed design &amp; typesetting and is ready for Print &amp; Distribution.</p><p><a href="{distribution_url}">Open Distribution Dashboard</a></p>',
                'placeholders' => ['author_name', 'book_title', 'distribution_url', 'design_url'],
            ],
            'channel_live_author' => [
                'name' => 'Book Live on Channel (Author)',
                'subject' => '🎉 Congratulations! "{book_title}" is now LIVE on {channel_name}',
                'body' => '<p>Dear {author_name},</p><p>Your book <strong>{book_title}</strong> is now live on <strong>{channel_name}</strong>!</p><p>Storefront Link: <a href="{storefront_url}">{storefront_url}</a></p><p><a href="{portal_url}">Visit Author Portal</a></p>',
                'placeholders' => ['author_name', 'book_title', 'channel_name', 'storefront_url', 'portal_url'],
            ],
            'channel_live_marketing' => [
                'name' => 'Book Live on Channel (Marketing Alert)',
                'subject' => '📢 Distribution Alert: "{book_title}" is LIVE on {channel_name}',
                'body' => '<p>Attention Marketing Team,</p><p><strong>{book_title}</strong> by {author_name} is now LIVE on <strong>{channel_name}</strong>.</p><p>Storefront URL: {storefront_url}</p><p><a href="{marketing_dashboard_url}">Open Marketing Dashboard</a></p>',
                'placeholders' => ['author_name', 'book_title', 'channel_name', 'storefront_url', 'marketing_dashboard_url', 'distribution_dashboard_url'],
            ],
            'development_stage_alert' => [
                'name' => 'Internal Pipeline Stage Alert',
                'subject' => 'PIPELINE ALERT: {stage} - {book_title}',
                'body' => '<p>Project <strong>{book_title}</strong> has entered the <strong>{stage}</strong> stage.</p><p>Action Required: {action_required}</p>',
                'placeholders' => ['book_title', 'stage', 'action_required'],
            ],
            'executive_board_alert' => [
                'name' => 'Executive Board Traditional Offer Alert',
                'subject' => '⭐ EXECUTIVE ALERT: Traditional Contract Recommendation for "{book_title}" ({author_name})',
                'body' => '<p><strong>{book_title}</strong> by {author_name} received an <strong>EXCELLENT</strong> rating and is recommended for a Traditional Publishing contract.</p><p>Notes: {notes}</p><p><a href="{editorial_url}">Review in Editorial Dashboard</a></p>',
                'placeholders' => ['author_name', 'book_title', 'notes', 'editorial_url', 'acquisition_url'],
            ],
            'new_project_alert' => [
                'name' => 'Internal New Project Open Alert',
                'subject' => 'NEW PROJECT OPEN: {book_title}',
                'body' => '<p>A new publishing project has been opened for <strong>{book_title}</strong> (Author: {author_name}, Invoice: {invoice_number}).</p>',
                'placeholders' => ['author_name', 'book_title', 'invoice_number'],
            ],
            'new_prospect_alert' => [
                'name' => 'Internal New Prospect Alert',
                'subject' => 'NEW PROSPECT: {book_title} by {author_name}',
                'body' => '<p>A new manuscript enquiry has been submitted: <strong>{book_title}</strong> by {author_name}.</p><p><a href="{prospect_url}">View Prospect Details</a></p>',
                'placeholders' => ['author_name', 'book_title', 'prospect_url'],
            ],
            'lead_recovery_nudge' => [
                'name' => 'Abandoned Lead Recovery Nudge',
                'subject' => 'Griots Hybrid — Follow-up on your publishing proposal for "{book_title}"',
                'body' => '<p>Dear {author_name},</p><p>We noticed you have not yet completed your submission for <strong>{book_title}</strong>. You can resume anytime here: <a href="{resume_url}">Resume Submission</a></p>',
                'placeholders' => ['author_name', 'first_name', 'book_title', 'tone', 'resume_url'],
            ],
            'lead_recovery_final_warning' => [
                'name' => 'Abandoned Lead Final Warning',
                'subject' => 'Action Required: Editorial production reservation expiring for "{book_title}"',
                'body' => '<p>Dear {author_name},</p><p>Your editorial production reservation for <strong>{book_title}</strong> is about to expire. <a href="{resume_url}">Complete Your Submission</a></p>',
                'placeholders' => ['author_name', 'book_title', 'resume_url'],
            ],
        ];
    }
}