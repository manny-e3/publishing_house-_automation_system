<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Playfair Display', serif; line-height: 1.6; color: #101828; background: #F9FAFB; }
        .container { max-width: 600px; margin: 40px auto; padding: 40px; background: #ffffff; border-radius: 4px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .header { text-align: center; border-bottom: 1px solid #eee; padding-bottom: 20px; margin-bottom: 30px; }
        .brand { font-size: 24px; font-weight: bold; font-style: italic; }
        .content { padding: 0 20px; }
        .credentials { background: #f3f4f6; padding: 20px; border-radius: 4px; font-family: 'Inter', sans-serif; margin: 30px 0; }
        .credential-item { margin-bottom: 10px; font-size: 14px; }
        .label { font-weight: bold; color: #6b7280; text-transform: uppercase; letter-spacing: 0.1em; font-size: 10px; display: block; }
        .value { font-family: monospace; font-size: 16px; color: #111827; }
        .button { display: inline-block; padding: 12px 24px; background: #0f172a; color: #ffffff !important; text-decoration: none; border-radius: 2px; font-weight: bold; font-size: 12px; letter-spacing: 0.1em; text-transform: uppercase; }
        .footer { margin-top: 40px; text-align: center; font-size: 12px; color: #9ca3af; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="brand">Griots Hybrid</div>
        </div>
        <div class="content">
            <h2 style="font-size: 24px; margin-bottom: 20px;">Staff Portal Access Activated</h2>
            <p>Hello {{ $user->name }},</p>
            <p>An administrative staff account has been provisioned for you at <strong>Griots Hybrid</strong>. You have been granted access to the internal editorial and publishing console.</p>
            
            <p>Please use the direct credentials below to log in to the staff console:</p>

            <div class="credentials">
                <div class="credential-item">
                    <span class="label">Staff Console URL</span>
                    <span class="value">{{ route('admin.login') }}</span>
                </div>
                <div class="credential-item">
                    <span class="label">Username (Email)</span>
                    <span class="value">{{ $user->email }}</span>
                </div>
                <div class="credential-item">
                    <span class="label">Temporary Password</span>
                    <span class="value">{{ $password }}</span>
                </div>
            </div>

            <p style="text-align: center; margin-top: 40px;">
                <a href="{{ route('admin.login') }}" class="button" style="display: inline-block; padding: 12px 24px; background-color: #0f172a; color: #ffffff !important; text-decoration: none; border-radius: 2px; font-weight: bold; font-size: 12px; letter-spacing: 0.1em; text-transform: uppercase;"><span style="color: #ffffff;">Log In to Staff Console</span></a>
            </p>

            <p style="margin-top: 40px; font-size: 14px; color: #6b7280;"><em>For security reasons, please change your password immediately upon your first login through your profile settings.</em></p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} Griots Hybrid (griotshybrid.com). All rights reserved.</p>
        </div>
    </div>
</body>
</html>
