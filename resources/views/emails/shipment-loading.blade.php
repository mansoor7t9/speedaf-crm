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
        <p style="font-size:.92rem;color:#475569;line-height:1.6;margin:0 0 20px;">
            {!! $introText !!}
        </p>

        <table role="presentation" width="100%" style="background:#f8fafc;border-radius:10px;">
            <tr><td style="padding:14px 18px;">
                <table role="presentation" width="100%" style="font-size:.86rem;color:#334155;">
                    <tr><td style="padding:6px 0;color:#94a3b8;">Order Number</td><td style="padding:6px 0;text-align:right;font-weight:700;">{{ $o->order_number }}</td></tr>
                    @if($o->container_number)<tr><td style="padding:6px 0;color:#94a3b8;">Container Number</td><td style="padding:6px 0;text-align:right;font-weight:700;">{{ $o->container_number }}</td></tr>@endif
                    @if($o->vessel_name)<tr><td style="padding:6px 0;color:#94a3b8;">Shipping Line / Vessel</td><td style="padding:6px 0;text-align:right;font-weight:700;">{{ $o->vessel_name }}</td></tr>@endif
                </table>
            </td></tr>
        </table>

        <table role="presentation" width="100%" style="margin-top:16px;">
            <tr>
                <td width="48%" style="background:#fff7ed;border-radius:10px;padding:14px 16px;">
                    <div style="font-size:.68rem;color:#c2410c;font-weight:700;text-transform:uppercase;">ETD (Departure)</div>
                    <div style="font-size:1.05rem;font-weight:800;color:#0f172a;margin-top:4px;">{{ $o->etd_date ? \Carbon\Carbon::parse($o->etd_date)->format('d M Y') : 'TBC' }}</div>
                </td>
                <td width="4%"></td>
                <td width="48%" style="background:#eff6ff;border-radius:10px;padding:14px 16px;">
                    <div style="font-size:.68rem;color:#1d4ed8;font-weight:700;text-transform:uppercase;">ETA (Pakistan Customs)</div>
                    <div style="font-size:1.05rem;font-weight:800;color:#0f172a;margin-top:4px;">{{ $o->eta_date ? \Carbon\Carbon::parse($o->eta_date)->format('d M Y') : 'TBC' }}</div>
                </td>
            </tr>
        </table>

        <p style="font-size:.84rem;color:#94a3b8;margin-top:24px;">
            We'll notify you again once your shipment clears customs and is ready for delivery. If you have any questions, just reply to this email.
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
