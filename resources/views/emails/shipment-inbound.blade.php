<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;">
@php
$o = $order;
$totalWeight = $o->total_weight_kg ?? $o->items->sum('weight_kg');
$totalCbm = $o->total_cbm ?? $o->items->sum('cbm');
$rate = $o->rate_per_kg;
$total = $o->total_amount ?? $o->invoice?->total_amount;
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

        <table role="presentation" width="100%" style="background:#f8fafc;border-radius:10px;padding:4px;margin-bottom:20px;">
            <tr><td style="padding:14px 18px;">
                <table role="presentation" width="100%" style="font-size:.86rem;color:#334155;">
                    <tr><td style="padding:6px 0;color:#94a3b8;">Order Number</td><td style="padding:6px 0;text-align:right;font-weight:700;">{{ $o->order_number }}</td></tr>
                    @if($o->container_number)<tr><td style="padding:6px 0;color:#94a3b8;">Container Number</td><td style="padding:6px 0;text-align:right;font-weight:700;">{{ $o->container_number }}</td></tr>@endif
                    <tr><td style="padding:6px 0;color:#94a3b8;">Total Weight</td><td style="padding:6px 0;text-align:right;font-weight:700;">{{ number_format($totalWeight,2) }} kg</td></tr>
                    <tr><td style="padding:6px 0;color:#94a3b8;">Total CBM</td><td style="padding:6px 0;text-align:right;font-weight:700;">{{ number_format($totalCbm,3) }} m&sup3;</td></tr>
                    @if($rate)<tr><td style="padding:6px 0;color:#94a3b8;">Rate</td><td style="padding:6px 0;text-align:right;font-weight:700;">PKR {{ number_format($rate,2) }} / kg</td></tr>@endif
                </table>
            </td></tr>
        </table>

        @if($o->items->count())
        <div style="font-size:.82rem;font-weight:700;color:#0f172a;margin-bottom:8px;">Items</div>
        <table role="presentation" width="100%" style="border-collapse:collapse;margin-bottom:20px;font-size:.8rem;">
            <tr style="background:#fff7ed;">
                <td style="padding:8px 10px;color:#c2410c;font-weight:700;">Description</td>
                <td style="padding:8px 10px;color:#c2410c;font-weight:700;text-align:right;">Weight (kg)</td>
                <td style="padding:8px 10px;color:#c2410c;font-weight:700;text-align:right;">CBM</td>
            </tr>
            @foreach($o->items as $item)
            <tr style="border-bottom:1px solid #f1f5f9;">
                <td style="padding:8px 10px;color:#334155;">{{ $item->product_name ?? '—' }}</td>
                <td style="padding:8px 10px;color:#334155;text-align:right;">{{ number_format($item->weight_kg,2) }}</td>
                <td style="padding:8px 10px;color:#334155;text-align:right;">{{ number_format($item->cbm,3) }}</td>
            </tr>
            @endforeach
        </table>
        @endif

        @if($total)
        <table role="presentation" width="100%" style="background:#fff7ed;border-radius:10px;">
            <tr><td style="padding:14px 18px;display:flex;justify-content:space-between;">
                <span style="font-size:.88rem;font-weight:700;color:#c2410c;">Total Amount</span>
            </td></tr>
            <tr><td style="padding:0 18px 14px;text-align:right;">
                <span style="font-size:1.2rem;font-weight:800;color:#c2410c;">PKR {{ number_format($total,2) }}</span>
            </td></tr>
        </table>
        @endif

        <p style="font-size:.84rem;color:#94a3b8;margin-top:24px;">
            An invoice will follow separately. If you have any questions, just reply to this email or contact our support team.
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
