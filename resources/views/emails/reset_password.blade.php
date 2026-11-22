@extends('layouts.email')

@section('content')
<h1 class="h1">Reset Your Password</h1>

<p>Hello <strong>{{ $user->name }}</strong>,</p>

<p>You recently requested to reset your password for your <strong>Griots Hybrid</strong> author account. Click the button below to securely choose a new password:</p>

<div style="text-align: center; margin: 32px 0;">
    <a href="{{ $resetUrl }}" class="btn" style="background-color: #00382B; color: #ffffff !important; padding: 14px 34px; text-decoration: none; border-radius: 6px; font-weight: 600; display: inline-block; font-size: 14px; box-shadow: 0 4px 12px rgba(0, 56, 43, 0.2);">
        Reset Password &rarr;
    </a>
</div>

<div class="card-box" style="font-size: 13px; line-height: 1.5; color: #475569;">
    <strong>Security Notice:</strong> This password reset link will expire in <strong>60 minutes</strong>. If you did not request this password reset, no further action is needed and your account remains secure.
</div>

<hr style="border: none; border-top: 1px solid #E2ECE7; margin: 28px 0;">

<p style="font-size: 12px; color: #64748B; line-height: 1.5;">
    If you have trouble clicking the button above, copy and paste this URL into your web browser:<br>
    <a href="{{ $resetUrl }}" style="color: #00382B; word-break: break-all; font-weight: 500;">{{ $resetUrl }}</a>
</p>
@endsection
