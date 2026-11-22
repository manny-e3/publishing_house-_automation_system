@extends('emails.layout')

@section('content')
    <div style="background-color: #eff6ff; border-left: 4px solid #2563eb; padding: 14px 18px; margin-bottom: 24px; border-radius: 4px;">
        <strong style="color: #1e40af; font-size: 15px;">📢 Marketing &amp; Distribution Internal Alert</strong>
        <p style="margin: 4px 0 0 0; color: #1d4ed8; font-size: 13px; line-height: 1.4;">
            A manuscript has been activated on <strong>{{ $channelName }}</strong>. Please begin promotional activities and distributor sync.
        </p>
    </div>

    <h1 class="h1">Storefront Syndication Active: {{ $channelName }}</h1>
    <p>Attention Marketing &amp; Sales Team,</p>
    <p>The manuscript below has cleared Gate 3 and has been marked as <strong>LIVE</strong> on <strong>{{ $channelName }}</strong>.</p>

    <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 20px; margin: 25px 0;">
        <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
            <tr>
                <td style="padding: 6px 0; color: #64748b; width: 140px; font-weight: 500;">Book Title:</td>
                <td style="padding: 6px 0; font-weight: bold; color: #00382B; font-size: 15px;">{{ $prospect->book_title }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748b; font-weight: 500;">Author:</td>
                <td style="padding: 6px 0; font-weight: 600;">{{ $prospect->name }} ({{ $prospect->email }})</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748b; font-weight: 500;">Platform:</td>
                <td style="padding: 6px 0;"><span style="background: #dbeafe; color: #1e40af; padding: 2px 8px; border-radius: 4px; font-size: 13px; font-weight: 600;">{{ $channelName }}</span></td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748b; font-weight: 500;">Assigned ISBN:</td>
                <td style="padding: 6px 0; font-family: monospace; font-size: 13px;">{{ $prospect->isbn_code ?? $prospect->metadata_file['isbn'] ?? 'In Registration' }}</td>
            </tr>
            @if($verifiedBy)
            <tr>
                <td style="padding: 6px 0; color: #64748b; font-weight: 500;">Activated By:</td>
                <td style="padding: 6px 0;">{{ $verifiedBy->name }} ({{ $verifiedBy->email }})</td>
            </tr>
            @endif
            @if(!empty($storefrontUrl))
            <tr>
                <td style="padding: 10px 0 6px 0; color: #64748b; font-weight: 500;">Storefront Link:</td>
                <td style="padding: 10px 0 6px 0;">
                    <a href="{{ $storefrontUrl }}" target="_blank" style="color: #00382B; font-weight: 600; text-decoration: underline;">
                        {{ $storefrontUrl }}
                    </a>
                </td>
            </tr>
            @endif
        </table>
    </div>

    <div style="background-color: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 6px; padding: 16px; margin: 20px 0;">
        <h5 style="margin: 0 0 8px 0; color: #0f172a; font-size: 14px; font-weight: bold;">🎯 Required Marketing &amp; Sales Actions:</h5>
        <ul style="margin: 0; padding-left: 20px; line-height: 1.7; color: #334155; font-size: 13px;">
            <li>Deploy branded social graphics across official Griots Hybrid channels.</li>
            <li>Initiate targeted ad campaigns or newsletter spotlight.</li>
            <li>Verify buy buttons and international currency exchange display on the live listing.</li>
        </ul>
    </div>

    <div style="text-align: center; margin: 30px 0;">
        <a href="{{ $marketingDashboardUrl }}" class="btn" style="background-color: #00382B; color: #ffffff !important; padding: 12px 24px; text-decoration: none; border-radius: 4px; font-weight: 600; display: inline-block; margin-right: 10px;">
            Marketing Dashboard &rarr;
        </a>
        <a href="{{ $distributionDashboardUrl }}" class="btn" style="background-color: #334155; color: #ffffff !important; padding: 12px 24px; text-decoration: none; border-radius: 4px; font-weight: 600; display: inline-block;">
            Distribution Manager &rarr;
        </a>
    </div>

    <p style="margin-top: 30px; font-size: 12px; color: #64748b;">
        Automated operational alert &bull; Griots Hybrid Platform (griotshybrid.com)
    </p>
@endsection

