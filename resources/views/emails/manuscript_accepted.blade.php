@extends('emails.layout')

@section('content')
    <div style="background-color: #f0fdf4; border-left: 4px solid #16a34a; padding: 14px 18px; margin-bottom: 24px; border-radius: 4px;">
        <strong style="color: #166534; font-size: 15px;">🎉 Milestone: Manuscript Accepted for Publication</strong>
        <p style="margin: 4px 0 0 0; color: #15803d; font-size: 13px; line-height: 1.4;">
            Our editorial board has appraised and approved <strong>"{{ $prospect->book_title }}"</strong> for publication under the <strong>Osisi Hybrid Publishing</strong> model.
        </p>
    </div>

    <h1 class="h1">Welcome to Griots Hybrid!</h1>
    <p>Dear {{ $prospect->name }},</p>
    <p>
        We are thrilled to inform you that following comprehensive editorial appraisal, your manuscript, <strong>"{{ $prospect->book_title }}"</strong>, has been officially accepted for publication!
    </p>
    <p>
        Under our collaborative Osisi Hybrid model, you retain up to 80% author royalties while our production and design team crafts bookstore-ready interior layouts, typography, and international distribution packages.
    </p>

    <!-- Author Portal Access Card -->
    <div style="background-color: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 22px; margin: 26px 0;">
        <h4 style="margin: 0 0 12px 0; color: #00382B; font-size: 16px;">
            🔐 Your Author Portal Account is Ready
        </h4>
        <p style="margin: 0 0 14px 0; font-size: 13px; color: #475569; line-height: 1.5;">
            We have provisioned your dedicated <strong>Author Portal</strong> account. You can log in anytime to monitor your 5-stage publishing roadmap, review editorial annotations, and track your distribution channels.
        </p>
        <div style="background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; padding: 16px; font-family: 'Courier New', Courier, monospace; font-size: 13px; color: #1e293b;">
            <div><strong>Access Portal:</strong> <a href="{{ $loginLink }}" style="color: #00382B; font-weight: bold;">{{ $loginLink }}</a></div>
            <div style="margin-top: 8px;"><strong>Login Email:</strong> <span style="font-weight: 600;">{{ $user ? $user->email : $prospect->email }}</span></div>
            @if(!empty($password))
                <div style="margin-top: 8px; background-color: #fef9c3; border: 1px solid #fde047; padding: 8px 10px; border-radius: 4px;">
                    <strong>Temporary Password:</strong> <code style="font-size: 15px; font-weight: bold; color: #854d0e; letter-spacing: 1px;">{{ $password }}</code>
                    <div style="font-size: 11px; color: #713f12; margin-top: 4px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                        Please copy this password to sign in. You can change your password anytime inside your Author Portal profile.
                    </div>
                </div>
            @else
                <div style="margin-top: 8px; color: #64748b; font-size: 12px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                    <em>(Linked to your existing Griots Hybrid author account. Use your current password to log in, or use <a href="{{ route('password.request') }}" style="color: #00382B;">Forgot Password</a> to reset.)</em>
                </div>
            @endif
        </div>
        <div style="text-align: center; margin-top: 15px;">
            <a href="{{ $loginLink }}" class="btn" style="background-color: #00382B; color: #ffffff !important; padding: 10px 22px; text-decoration: none; border-radius: 4px; font-weight: 600; display: inline-block; font-size: 13px;">
                Log In to Author Portal &rarr;
            </a>
        </div>
    </div>

    <!-- Official Invoice & Payment -->
    <div style="background-color: #f7f9fa; border: 1px solid #e2e8f0; border-radius: 6px; padding: 20px; margin: 25px 0;">
        <h4 style="margin: 0 0 12px 0; color: #00382B; font-size: 15px;">Official Production Invoice (#{{ $invoice->invoice_number }})</h4>
        <p style="margin: 0 0 14px 0; font-size: 13px; color: #334155; line-height: 1.5;">
            Your production invoice has been attached to this email. You can lock in your editorial slot and begin production immediately by completing your initial deposit via our secure payment gateway:
        </p>
        <div style="text-align: center; margin: 20px 0;">
            <a href="{{ $checkoutLink }}" class="btn" style="background-color: #00382B; color: #ffffff !important; padding: 12px 28px; text-decoration: none; border-radius: 4px; font-weight: 600; display: inline-block;">
                Proceed to Secure Payment Checkout &rarr;
            </a>
        </div>
        <p style="margin: 0; font-size: 12px; color: #64748b; text-align: center;">
            Supports Paystack, Monnify, Bank Transfer & Card Payments.
        </p>
    </div>

    <p style="font-size: 14px; color: #64748b; line-height: 1.6;">
        If you have any questions before proceeding, reply directly to this email and your dedicated acquisition editor will assist you.
    </p>

    <p style="margin-top: 25px;">
        Warm regards,<br>
        <strong>Griots Hybrid</strong><br>
        <span style="font-size: 12px; color: #888;">Hybrid Publishing House · griotshybrid.com</span>
    </p>
@endsection
