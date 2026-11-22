@extends('layouts.email')

@section('content')
<h1 class="h1">Sign-In Verification</h1>

<p>Hello,</p>
<p>You are attempting to sign in to your <strong>Griots Hybrid</strong> author account. To complete your login, please use the 6-digit security code below:</p>

<div class="card-box" style="text-align: center; margin: 25px 0; padding: 22px;">
    <div style="font-family: monospace; letter-spacing: 8px; font-size: 36px; font-weight: bold; color: #00382B; margin: 0;">{{ $otp }}</div>
</div>

<p style="font-size: 13px; color: #64748B;">This code will expire in 10 minutes. If you did not attempt to sign in, please ignore this email or contact support immediately.</p>

<p style="margin-top: 25px;">
    Warm regards,<br>
    <strong>Griots Hybrid</strong><br>
    <span style="font-size: 12px; color: #888;">Hybrid Publishing House &bull; griotshybrid.com</span>
</p>
@endsection
