@extends('emails.layout')

@section('content')
    <div style="background-color: #eff6ff; border-left: 4px solid #2563eb; padding: 14px 18px; margin-bottom: 24px; border-radius: 4px;">
        <strong style="color: #1e40af; font-size: 15px;">📦 Production Complete & Pipeline Handover</strong>
        <p style="margin: 4px 0 0 0; color: #1d4ed8; font-size: 13px; line-height: 1.4;">
            All 5 publication formats have been compiled and verified. The title has officially advanced to <strong>Ready for Print</strong>.
        </p>
    </div>

    <h1 class="h1">Print & Distribution Handover Alert</h1>
    <p>Hello Print & Logistics, Marketing, and Operations Teams,</p>
    <p>Design & Typesetting for <strong>"{{ $prospect->book_title }}"</strong> by <strong>{{ $prospect->name }}</strong> has reached 100% completion. The manuscript is now ready for physical press production and live channel syndication.</p>

    <div style="background-color: #f7f9fa; border: 1px solid #e2e8f0; border-radius: 6px; padding: 20px; margin: 25px 0;">
        <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
            <tr>
                <td style="padding: 6px 0; color: #64748b; width: 140px; font-weight: 500;">Book Title:</td>
                <td style="padding: 6px 0; font-weight: bold; color: #00382B; font-size: 16px;">{{ $prospect->book_title }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748b; font-weight: 500;">Author:</td>
                <td style="padding: 6px 0; font-weight: 600;">{{ $prospect->name }} ({{ $prospect->email }})</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748b; font-weight: 500;">Genre:</td>
                <td style="padding: 6px 0;">{{ $prospect->genre ?? 'General' }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748b; font-weight: 500;">Publishing Route:</td>
                <td style="padding: 6px 0;">
                    <span style="background: #e0f2fe; color: #0369a1; padding: 2px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">
                        {{ $prospect->isTraditional() ? 'Traditional (House Funded)' : 'Osisi Hybrid' }}
                    </span>
                </td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748b; font-weight: 500;">Assigned ISBN:</td>
                <td style="padding: 6px 0;">
                    <code style="background: #e2e8f0; padding: 2px 6px; border-radius: 3px; font-size: 13px;">
                        {{ $prospect->metadata_file['isbn'] ?? 'Pending Allocation' }}
                    </code>
                </td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748b; font-weight: 500;">Asset Formats:</td>
                <td style="padding: 6px 0;"><strong style="color: #15803d;">✔ All 5 Formats Ready (100%)</strong></td>
            </tr>
        </table>
    </div>

    <h4 style="margin: 20px 0 10px 0; color: #00382B; font-size: 15px;">Department Action Items:</h4>
    <ul style="line-height: 1.7; color: #334155; font-size: 14px;">
        <li>
            <strong>Print & Distribution Team:</strong>
            Retrieve the <em>Print Ready PDF (Press Blueprint)</em> and <em>300 DPI Cover Artwork</em>. Verify press specifications and schedule the physical manufacturing batch.
        </li>
        <li>
            <strong>Marketing & Sales Team:</strong>
            Use the <em>ePub</em> and <em>Amazon Ready KDP Package</em> to initiate channel listings across Amazon Kindle, Apple Books, Kobo, and local retailer networks.
        </li>
        <li>
            <strong>Inventory Management:</strong>
            Log batch quantities into the Physical Inventory register as stock is received from the press.
        </li>
    </ul>

    <div style="text-align: center; margin: 30px 0;">
        <a href="{{ $distributionUrl }}" class="btn" style="background-color: #00382B; color: #ffffff !important; padding: 12px 24px; text-decoration: none; border-radius: 4px; font-weight: 600; display: inline-block;">
            Open Print & Distribution Desk &rarr;
        </a>
    </div>

    <p style="font-size: 13px; color: #64748b; text-align: center;">
        Production files can also be reviewed at the <a href="{{ $designUrl }}" style="color: #00382B; font-weight: 600;">Design Workspace</a>.
    </p>
@endsection

