@extends('emails.layout')

@section('content')
    <div style="background-color: #f0fdf4; border-left: 4px solid #16a34a; padding: 14px 18px; margin-bottom: 24px; border-radius: 4px;">
        <strong style="color: #166534; font-size: 15px;">🎉 Milestone Reached: Storefront Launch Active</strong>
        <p style="margin: 4px 0 0 0; color: #15803d; font-size: 13px; line-height: 1.4;">
            Your book <strong>"{{ $prospect->book_title }}"</strong> is now officially available for global readers on <strong>{{ $channelName }}</strong>.
        </p>
    </div>

    <h1 class="h1">Congratulations, {{ $prospect->name }}!</h1>
    <p>Dear {{ $prospect->name }},</p>
    <p>We are delighted to celebrate this major achievement with you. Griots Hybrid has completed channel syndication and your book is now actively listed on <strong>{{ $channelName }}</strong>.</p>

    <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 20px; margin: 25px 0;">
        <h4 style="margin: 0 0 15px 0; color: #00382B; font-size: 16px;">Release Details:</h4>
        <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
            <tr>
                <td style="padding: 6px 0; color: #64748b; width: 140px; font-weight: 500;">Book Title:</td>
                <td style="padding: 6px 0; font-weight: bold; color: #00382B; font-size: 15px;">{{ $prospect->book_title }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748b; font-weight: 500;">Author:</td>
                <td style="padding: 6px 0; font-weight: 600;">{{ $prospect->name }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748b; font-weight: 500;">Distribution Platform:</td>
                <td style="padding: 6px 0;"><span style="background: #e0f2fe; color: #0369a1; padding: 2px 8px; border-radius: 4px; font-size: 13px; font-weight: 600;">{{ $channelName }}</span></td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748b; font-weight: 500;">Assigned ISBN:</td>
                <td style="padding: 6px 0; font-family: monospace; font-size: 13px;">{{ $prospect->isbn_code ?? $prospect->metadata_file['isbn'] ?? 'In Registration' }}</td>
            </tr>
            @if(!empty($storefrontUrl))
            <tr>
                <td style="padding: 10px 0 6px 0; color: #64748b; font-weight: 500;">Storefront Link:</td>
                <td style="padding: 10px 0 6px 0;">
                    <a href="{{ $storefrontUrl }}" target="_blank" style="color: #00382B; font-weight: 600; text-decoration: underline;">
                        {{ $storefrontUrl }} &rarr;
                    </a>
                </td>
            </tr>
            @endif
        </table>
    </div>

    @if(!empty($storefrontUrl))
    <div style="text-align: center; margin: 28px 0;">
        <a href="{{ $storefrontUrl }}" class="btn" style="background-color: #00382B; color: #ffffff !important; padding: 13px 30px; text-decoration: none; border-radius: 4px; font-weight: 600; display: inline-block; font-size: 14px;">
            Visit Your {{ $channelName }} Storefront &rarr;
        </a>
    </div>
    @endif

    <div style="background-color: #fffbeb; border: 1px solid #fef3c7; border-radius: 6px; padding: 16px; margin: 20px 0;">
        <h5 style="margin: 0 0 8px 0; color: #92400e; font-size: 14px; font-weight: bold;">💡 Recommended Author Promotion Steps:</h5>
        <ul style="margin: 0; padding-left: 20px; line-height: 1.7; color: #78350f; font-size: 13px;">
            <li>Share your public purchase link with your email list, friends, and family.</li>
            <li>Post an announcement on your Instagram, Facebook, X (Twitter), or LinkedIn profiles.</li>
            <li>Encourage early readers to leave an authentic review on {{ $channelName }}.</li>
        </ul>
    </div>

    <div style="text-align: center; margin: 24px 0;">
        <a href="{{ $portalUrl }}" style="color: #00382B; font-size: 13px; font-weight: 600; text-decoration: underline;">
            Access Your Griots Hybrid Author Portal
        </a>
    </div>

    <p style="margin-top: 30px;">
        Congratulations again on this milestone,<br>
        <strong>Griots Hybrid Publishing</strong><br>
        <span style="font-size: 12px; color: #888;">Distribution & Syndication Desk &bull; griotshybrid.com</span>
    </p>
@endsection

