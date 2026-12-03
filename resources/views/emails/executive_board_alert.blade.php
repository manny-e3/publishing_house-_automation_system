@extends('emails.layout')

@section('content')
    <div style="background-color: #e8f5e9; border-left: 4px solid #2e7d32; padding: 14px 18px; margin-bottom: 24px; border-radius: 4px;">
        <strong style="color: #1b5e20; font-size: 15px;">⭐ Executive Board & Acquisitions Escalation</strong>
        <p style="margin: 4px 0 0 0; color: #2e7d32; font-size: 13px; line-height: 1.4;">
            A manuscript submitted under <strong>Osisi Hybrid</strong> has achieved an appraisal rating of <strong>EXCELLENT</strong> from the Editorial Board and has been nominated for a 100% publisher-funded Traditional Contract.
        </p>
    </div>

    <h1 class="h1">Executive Recommendation: Traditional Publishing Offer</h1>
    <p>Hello Executive Board & Acquisitions Team,</p>
    <p>During the editorial review pipeline, the following manuscript achieved an outstanding appraisal score of <strong>EXCELLENT</strong>. In accordance with Griots Lounge Publishing policy, high-merit hybrid submissions qualify for immediate consideration to transition to an entirely house-funded Traditional Publishing contract.</p>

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
                <td style="padding: 6px 0;">{{ $prospect->genre ?? 'General / Literary' }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748b; font-weight: 500;">Word Count:</td>
                <td style="padding: 6px 0;">{{ number_format($prospect->number_of_words) }} words</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748b; font-weight: 500;">Initial Model:</td>
                <td style="padding: 6px 0;"><span style="background: #e0f2fe; color: #0369a1; padding: 2px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">Osisi Hybrid</span></td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748b; font-weight: 500;">Appraisal Rating:</td>
                <td style="padding: 6px 0;"><strong style="color: #15803d; font-size: 15px;">⭐ EXCELLENT</strong></td>
            </tr>
            @if(!empty($notes))
            <tr>
                <td style="padding: 10px 0 6px 0; color: #64748b; font-weight: 500; vertical-align: top;">Reviewer Notes:</td>
                <td style="padding: 10px 0 6px 0; font-style: italic; color: #334155; line-height: 1.5;">
                    "{{ $notes }}"
                </td>
            </tr>
            @endif
        </table>
    </div>

    <p><strong>Recommended Next Steps:</strong></p>
    <ul>
        <li>Convene an acquisitions board review of the excerpt and synopsis.</li>
        <li>Evaluate literary quality, commercial appeal, and catalog fit for house financing.</li>
        <li>If approved, initiate a contract transition to present a formal Traditional Publishing Offer to the author.</li>
    </ul>

    <div style="text-align: center; margin: 30px 0;">
        <a href="{{ $editorialUrl }}" class="btn" style="background-color: #00382B; color: #ffffff !important; padding: 12px 24px; text-decoration: none; border-radius: 4px; font-weight: 600; display: inline-block;">
            Open Editorial Dossier &rarr;
        </a>
    </div>

    <p style="font-size: 13px; color: #64748b; text-align: center;">
        You can also review this submission in the <a href="{{ $acquisitionUrl }}" style="color: #00382B; font-weight: 600;">Acquisitions Queue</a>.
    </p>
@endsection

