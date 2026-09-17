<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;">
@php
$s = \App\Models\InvoiceSetting::getSettings();
$emailLogo = \App\Models\Setting::get('email_logo_path');
@endphp
<table role="presentation" width="100%" style="background:#f1f5f9;padding:24px 0;">
<tr><td align="center">
<table role="presentation" width="600" style="background:#fff;border-radius:14px;overflow:hidden;">

    <tr><td style="background:linear-gradient(90deg,#ff8300,#ff9d33);padding:22px 28px;">
        @if($emailLogo)
        <img src="{{ asset('storage/'.$emailLogo) }}" style="max-height:42px;max-width:220px;" alt="{{ $s->company_name ?? 'Speedaf Express' }}">
        @else
        <span style="font-size:1.3rem;font-weight:800;color:#fff;">Speedaf <span style="font-weight:400;">Express</span></span>
        @endif
    </td></tr>

    <tr><td style="padding:28px;">
        <div style="font-size:1.05rem;font-weight:700;color:#0f172a;margin-bottom:4px;">Welcome, {{ $employee->name }}</div>
        <p style="font-size:.92rem;color:#475569;line-height:1.6;margin:0 0 20px;">
            An account has been created for you on the Speedaf CRM ({{ $employee->employee_code }}).
            Use the credentials below to sign in — you can change your password after logging in.
        </p>

        <table role="presentation" width="100%" style="background:#fff7ed;border:1px solid #fed7aa;border-radius:10px;margin-bottom:20px;">
            <tr>
                <td style="padding:16px 20px;">
                    <div style="font-size:.72rem;font-weight:700;color:#ff8300;text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px;">Login Details</div>
                    <div style="font-size:.86rem;color:#0f172a;margin-bottom:6px;"><strong>Email:</strong> {{ $employee->email }}</div>
                    @if($employee->username)
                    <div style="font-size:.86rem;color:#0f172a;margin-bottom:6px;"><strong>Username:</strong> {{ $employee->username }}</div>
                    @endif
                    <div style="font-size:.86rem;color:#0f172a;"><strong>Temporary Password:</strong> <span style="font-family:monospace;background:#fff;padding:2px 8px;border-radius:4px;border:1px solid #fed7aa;">{{ $plainPassword }}</span></div>
                </td>
            </tr>
        </table>

        <table role="presentation">
            <tr>
                <td style="background:#ff8300;border-radius:8px;">
                    <a href="{{ $loginUrl }}" style="display:inline-block;padding:11px 22px;font-size:.86rem;font-weight:700;color:#fff;text-decoration:none;">Sign In to CRM</a>
                </td>
            </tr>
        </table>

        <p style="font-size:.84rem;color:#94a3b8;margin-top:24px;">
            For security, please change your password after your first login. If you weren't expecting this account, contact your manager.
        </p>
    </td></tr>

    <tr><td style="background:#f8fafc;padding:18px 28px;text-align:center;font-size:.74rem;color:#94a3b8;">
        {{ $s->company_name ?? 'Speedaf Logistics (Pvt) Ltd.' }} &middot; {{ $s->company_phone ?? '' }} &middot; {{ $s->company_email ?? '' }}
    </td></tr>

</table>
</td></tr>
</table>
</body>
</html>
