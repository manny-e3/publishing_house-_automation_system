<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Griots Hybrid' }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background-color: #F8FAF9; margin: 0; padding: 0; color: #334155; -webkit-font-smoothing: antialiased; }
        .email-wrapper { width: 100%; background-color: #F8FAF9; padding: 40px 15px; }
        .email-container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; border: 1px solid #E2ECE7; box-shadow: 0 4px 16px rgba(0, 56, 43, 0.06); }
        .email-header { background: linear-gradient(135deg, #00271E 0%, #00382B 60%, #014737 100%); padding: 32px 25px; text-align: center; border-bottom: 3px solid #96BBA4; }
        .email-header-title { color: #ffffff; margin: 0; font-family: 'EB Garamond', Georgia, serif; font-size: 26px; font-weight: 700; font-style: italic; letter-spacing: 0.5px; }
        .email-header-subtitle { color: #96BBA4; margin-top: 5px; font-size: 11px; text-transform: uppercase; letter-spacing: 2.5px; font-weight: 600; }
        .email-body { padding: 36px 32px; line-height: 1.65; color: #334155; font-size: 15px; }
        .email-body p { margin-top: 0; margin-bottom: 16px; }
        .email-footer { padding: 24px 30px; text-align: center; font-size: 12px; color: #64748B; background-color: #F9FBFA; border-top: 1px solid #EBF1EE; line-height: 1.5; }
        .btn { display: inline-block; padding: 13px 32px; background-color: #00382B; color: #ffffff !important; text-decoration: none; border-radius: 6px; font-weight: 600; font-size: 14px; text-align: center; }
        .btn:hover { background-color: #00271E; }
        .h1 { font-size: 22px; font-weight: 700; color: #00382B; margin-bottom: 18px; font-family: 'EB Garamond', Georgia, serif; }
        .card-box { background-color: #F4F9F6; border: 1px solid #D5E7DD; border-radius: 8px; padding: 18px; margin: 20px 0; }
        .text-soft { color: #64748B; }
    </style>
</head>
<body>
    <div class="email-wrapper">
        <div class="email-container">
            <div class="email-header">
                <div class="email-header-title">GRIOTS HYBRID</div>
                <div class="email-header-subtitle">Hybrid Publishing &bull; griotshybrid.com</div>
            </div>
            <div class="email-body">
                @yield('content')
            </div>
            <div class="email-footer">
                &copy; {{ date('Y') }} Griots Hybrid (griotshybrid.com). All rights reserved.<br>
                Preserving narratives &bull; Celebrating culture &bull; Amplifying diverse voices
            </div>
        </div>
    </div>
</body>
</html>
