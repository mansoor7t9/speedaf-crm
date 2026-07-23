<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;">
@php
$o = $order;
$s = \App\Models\InvoiceSetting::getSettings();
@endphp
<table role="presentation" width="100%" style="background:#f1f5f9;padding:24px 0;">
<tr><td align="center">
<table role="presentation" width="600" style="background:#fff;border-radius:14px;overflow:hidden;">

    <tr><td style="background:linear-gradient(90deg,#ff8300,#ff9d33);padding:22px 28px;">
        <span style="font-size:1.3rem;font-weight:800;color:#fff;">Speedaf <span style="font-weight:400;">Express</span></span>
    </td></tr>

    <tr><td style="padding:28px;">
        <div style="font-size:1.05rem;font-weight:700;color:#0f172a;margin-bottom:4px;">Hi {{ $o->customer?->name ?? 'Customer' }},</div>
        <p style="font-size:.92rem;color:#475569;line-height:1.6;margin:0 0 20px;">{!! $introMessage !!}</p>

        <table role="presentation" width="100%" style="background:linear-gradient(135deg,#fff7ed,#fffbf5);border:1px solid #ffe4c4;border-radius:12px;">
            <tr><td style="padding:18px 20px;">
                <table role="presentation" width="100%">
                    <tr>
                        <td style="padding-bottom:12px;">
                            <span style="font-size:.68rem;font-weight:700;color:#c2410c;text-transform:uppercase;letter-spacing:.5px;">Current Status</span><br>
                            <span style="background:#ff8300;color:#fff;font-weight:700;font-size:.86rem;padding:5px 14px;border-radius:20px;display:inline-block;margin-top:6px;">{{ $statusLabel }}</span>
                        </td>
                    </tr>
                </table>
                <table role="presentation" width="100%" style="font-size:.84rem;color:#334155;border-top:1px solid #ffe4c4;padding-top:2px;">
                    <tr>
                        <td style="padding:8px 0;color:#94a3b8;">&#128230;&nbsp; Service</td>
                        <td style="padding:8px 0;text-align:right;font-weight:700;">{{ strtoupper($o->shipment_type) }} Freight</td>
                    </tr>
                    @if($o->speedaf_tracking_number)
                    <tr>
                        <td style="padding:8px 0;color:#94a3b8;">&#128205;&nbsp; Tracking Number</td>
                        <td style="padding:8px 0;text-align:right;font-weight:700;">{{ $o->speedaf_tracking_number }}</td>
                    </tr>
                    @endif
                </table>
            </td></tr>
        </table>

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
