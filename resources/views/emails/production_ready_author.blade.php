@extends('emails.layout')

@section('content')
    <div style="background-color: #f0fdf4; border-left: 4px solid #16a34a; padding: 14px 18px; margin-bottom: 24px; border-radius: 4px;">
        <strong style="color: #166534; font-size: 15px;">🎉 Milestone Achieved: Typesetting & Production Complete</strong>
        <p style="margin: 4px 0 0 0; color: #15803d; font-size: 13px; line-height: 1.4;">
            All 5 release formats for <strong>"{{ $prospect->book_title }}"</strong> have been generated, proofed, and certified ready for press and global distribution.
        </p>
    </div>

    <h1 class="h1">Your Book Has Entered the Printing & Distribution Stage!</h1>
    <p>Dear {{ $prospect->name }},</p>
    <p>We are delighted to share wonderful news regarding your publishing journey. Our studio design and typesetting department has completed 100% of the production packaging for <strong>"{{ $prospect->book_title }}"</strong>.</p>

    <div style="background-color: #f7f9fa; border: 1px solid #e2e8f0; border-radius: 6px; padding: 20px; margin: 25px 0;">
        <h4 style="margin: 0 0 15px 0; color: #00382B; font-size: 16px;">Production Deliverables Certified:</h4>
        <ul style="margin: 0; padding-left: 20px; line-height: 1.8; color: #334155; font-size: 14px;">
            <li><strong>Reflowable ePub:</strong> Formatted for Apple Books, Google Play, Kobo, and e-readers.</li>
            <li><strong>Tablet eBook PDF:</strong> Precision vector typography for screen and tablet reading.</li>
            <li><strong>Print-Ready PDF:</strong> Press-calibrated blueprint with 0.125" bleed, trim, and crop marks.</li>
            <li><strong>Amazon Kindle KDP Package:</strong> Optimized package for direct Amazon syndication.</li>
            <li><strong>Full Cover Artwork:</strong> 300 DPI high-resolution CMYK jacket image spanning front, spine, and back.</li>
        </ul>
    </div>

    <p><strong>What Happens Next?</strong></p>
    <p>Your manuscript has officially advanced to the <strong>Print & Distribution Department</strong>:</p>
    <ul style="line-height: 1.7; color: #475569;">
        <li><strong>Physical Printing:</strong> Our print team coordinates press calibration and offset manufacturing for physical bookstore stock.</li>
        <li><strong>Digital Channel Syndication:</strong> Marketing initializes distribution feeds to Amazon, Kobo, Apple Books, and our international retail networks.</li>
    </ul>

    <div style="text-align: center; margin: 30px 0;">
        <a href="{{ $portalUrl }}" class="btn" style="background-color: #00382B; color: #ffffff !important; padding: 12px 28px; text-decoration: none; border-radius: 4px; font-weight: 600; display: inline-block;">
            Access Author Portal &rarr;
        </a>
    </div>

    <p style="font-size: 14px; color: #64748b; line-height: 1.6;">
        If you have any questions, you can view your real-time status in the portal or reply directly to this notification.
    </p>

    <p style="margin-top: 25px;">
        Warm regards,<br>
        <strong>Griots Lounge Publishing</strong><br>
        <span style="font-size: 12px; color: #888;">Design & Production Desk · Nigeria & Canada</span>
    </p>
@endsection

