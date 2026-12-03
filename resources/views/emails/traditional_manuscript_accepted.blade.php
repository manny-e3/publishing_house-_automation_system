@extends('emails.layout')

@section('content')
    <div style="background-color: #f0fdf4; border-left: 4px solid #16a34a; padding: 14px 18px; margin-bottom: 24px; border-radius: 4px;">
        <strong style="color: #166534; font-size: 15px;">🌟 Exceptional Milestone: 100% House-Funded Traditional Acquisition Offer</strong>
        <p style="margin: 4px 0 0 0; color: #15803d; font-size: 13px; line-height: 1.4;">
            Your manuscript, <strong>"{{ $prospect->book_title }}"</strong>, has been evaluated and officially accepted for our <strong>Traditional Publishing Program</strong>.
        </p>
    </div>

    <h1 class="h1">Welcome to Griots Lounge Publishing House!</h1>
    <p>Dear {{ $prospect->name }},</p>
    <p>
        On behalf of our Editorial Board and Acquisitions Directorate, we are thrilled to extend a formal <strong>Traditional Publishing Offer</strong> for your book, <strong>"{{ $prospect->book_title }}"</strong>.
    </p>
    <p>
        Under our Traditional Model, Griots Lounge undertakes 100% of all editorial, design, offset press manufacturing, and global syndication investments. You pay zero upfront production fees and receive author royalties under our Pan-African literary banner.
    </p>

    <!-- Author Portal Access Card -->
    <div style="background-color: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 22px; margin: 26px 0;">
        <h4 style="margin: 0 0 12px 0; color: #00382B; font-size: 16px;">
            🔐 Your Author Portal Account is Ready
        </h4>
        <p style="margin: 0 0 14px 0; font-size: 13px; color: #475569; line-height: 1.5;">
            We have provisioned your dedicated <strong>Author Portal</strong> account. Through this portal, you can execute your publishing contract, review proof annotations, and follow your book's journey across all production gates.
        </p>
        <div style="background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 4px; padding: 14px; font-family: 'Courier New', Courier, monospace; font-size: 13px; color: #1e293b;">
            <div><strong>Access Portal:</strong> <a href="{{ $loginLink }}" style="color: #00382B;">{{ $loginLink }}</a></div>
            <div style="margin-top: 6px;"><strong>Login Email:</strong> {{ $user->email }}</div>
            @if($password)
                <div style="margin-top: 6px;"><strong>Temporary Password:</strong> <span style="background-color: #fef08a; padding: 2px 6px; border-radius: 3px; font-weight: bold;">{{ $password }}</span></div>
            @else
                <div style="margin-top: 6px; color: #64748b; font-size: 12px;"><em>(Linked to your existing Griots Lounge account. Use your current password to log in.)</em></div>
            @endif
        </div>
        <p style="margin: 10px 0 0 0; font-size: 12px; color: #64748b;">
            <em>We recommend updating your password in Account Settings upon your initial login.</em>
        </p>
    </div>

    <!-- Publishing Agreement Details -->
    <div style="background-color: #f7f9fa; border: 1px solid #e2e8f0; border-radius: 6px; padding: 20px; margin: 25px 0;">
        <h4 style="margin: 0 0 12px 0; color: #00382B; font-size: 15px;">Next Step: Digital Publishing Agreement</h4>
        <p style="margin: 0 0 16px 0; font-size: 13px; color: #334155; line-height: 1.5;">
            Your publishing agreement has been prepared and attached to this email. You can also review and digitally execute the contract directly inside your Author Portal.
        </p>
        <div style="text-align: center;">
            <a href="{{ $contractLink }}" class="btn" style="background-color: #00382B; color: #ffffff !important; padding: 12px 28px; text-decoration: none; border-radius: 4px; font-weight: 600; display: inline-block;">
                Review & Sign Publishing Contract &rarr;
            </a>
        </div>
    </div>

    <p style="font-size: 14px; color: #64748b; line-height: 1.6;">
        If you have any questions regarding your contract terms or production roadmap, simply reply directly to this email to connect with your assigned acquisition editor.
    </p>

    <p style="margin-top: 25px;">
        With highest literary regards,<br>
        <strong>Griots Lounge Publishing</strong><br>
        <span style="font-size: 12px; color: #888;">Executive Acquisitions Directorate · Nigeria & Canada</span>
    </p>
@endsection

