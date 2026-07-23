<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;">
@php
$o = $order;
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
        <div style="font-size:1.05rem;font-weight:700;color:#0f172a;margin-bottom:4px;">Hi {{ $o->customer?->name ?? 'Customer' }},</div>
        <p style="font-size:.92rem;color:#475569;line-height:1.6;margin:0 0 20px;">{!! $introMessage !!}</p>

        <p style="font-size:.84rem;color:#94a3b8;margin-top:24px;">
            If you have any questions, just reply to this email or contact our support team.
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
