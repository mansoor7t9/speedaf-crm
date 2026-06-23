{{-- resources/views/quotations/pdf.blade.php --}}
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>{{ $quotation->quotation_number }}</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; background: #fff; }
  .page { padding: 32px 36px; }

  /* Header */
  .header { display: table; width: 100%; margin-bottom: 28px; border-bottom: 3px solid #1a56db; padding-bottom: 18px; }
  .header-left { display: table-cell; vertical-align: middle; width: 60%; }
  .header-right { display: table-cell; vertical-align: middle; text-align: right; }
  .logo-area { margin-bottom: 4px; }
  .company-name { font-size: 20px; font-weight: bold; color: #1a56db; }
  .company-sub { font-size: 9px; color: #64748b; letter-spacing: 1px; text-transform: uppercase; }
  .company-contact { font-size: 9px; color: #64748b; margin-top: 4px; line-height: 1.5; }
  .qt-badge { background: #1a56db; color: #fff; padding: 6px 14px; border-radius: 6px; font-size: 13px; font-weight: bold; display: inline-block; margin-bottom: 4px; }
  .qt-date { font-size: 9px; color: #64748b; }

  /* Route Banner */
  .route-banner { background: linear-gradient(135deg, #0f172a, #1e3a5f); color: #fff; padding: 12px 18px; border-radius: 8px; margin-bottom: 20px; display: table; width: 100%; }
  .route-cell { display: table-cell; vertical-align: middle; }
  .route-city { font-size: 14px; font-weight: bold; }
  .route-country { font-size: 9px; opacity: .7; }
  .route-arrow { text-align: center; font-size: 18px; opacity: .7; }
  .service-pill { background: rgba(255,255,255,.15); border-radius: 20px; padding: 3px 10px; font-size: 9px; }

  /* Customer block */
  .two-col { display: table; width: 100%; margin-bottom: 20px; }
  .col-half { display: table-cell; width: 50%; vertical-align: top; padding-right: 12px; }
  .col-half:last-child { padding-right: 0; padding-left: 12px; }
  .block-title { font-size: 8px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; color: #64748b; margin-bottom: 6px; }
  .block-box { border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; }
  .block-row { display: table; width: 100%; margin-bottom: 5px; }
  .block-label { display: table-cell; color: #64748b; font-size: 10px; width: 40%; }
  .block-value { display: table-cell; font-weight: bold; font-size: 10px; }

  /* Cost Table */
  table.costs { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
  table.costs th { background: #f1f5f9; padding: 8px 12px; text-align: left; font-size: 9px; text-transform: uppercase; letter-spacing: .5px; color: #64748b; border-bottom: 2px solid #e2e8f0; }
  table.costs td { padding: 9px 12px; border-bottom: 1px solid #f1f5f9; font-size: 11px; }
  table.costs tr:last-child td { border-bottom: none; }
  table.costs .total-row td { background: #1a56db; color: #fff; font-weight: bold; font-size: 12px; border-radius: 0; }

  /* Terms */
  .terms { background: #f8fafc; border-left: 3px solid #1a56db; padding: 12px 14px; border-radius: 0 6px 6px 0; margin-bottom: 20px; }
  .terms p { font-size: 10px; line-height: 1.7; color: #475569; }

  /* Footer */
  .footer { border-top: 1px solid #e2e8f0; padding-top: 12px; text-align: center; font-size: 9px; color: #94a3b8; }
  .stamp-area { text-align: right; margin-top: 30px; }
  .stamp-line { border-top: 1px solid #cbd5e1; width: 160px; margin-left: auto; padding-top: 4px; font-size: 9px; color: #94a3b8; }
</style>
</head>
<body>
<div class="page">

  <!-- Header -->
  <div class="header">
    <div class="header-left">
      <div class="company-name">{{ $company['company_name'] ?? 'Speedaf Logistics' }}</div>
      <div class="company-sub">China — Pakistan Import & Logistics</div>
      <div class="company-contact">
        📍 {{ $company['company_address'] ?? 'Karachi, Pakistan' }}<br>
        📞 {{ $company['company_phone'] ?? '+92-XXX-XXXXXXX' }} &nbsp;|&nbsp; ✉ {{ $company['company_email'] ?? 'info@speedaf.pk' }}
      </div>
    </div>
    <div class="header-right">
      <div class="qt-badge">{{ $quotation->quotation_number }}</div>
      <div class="qt-date">Date: {{ $quotation->created_at->format('d M Y') }}</div>
      <div class="qt-date">Valid Until: {{ $quotation->validity_date?->format('d M Y') ?? 'N/A' }}</div>
    </div>
  </div>

  <!-- Route Banner -->
  <div class="route-banner">
    <div style="display:table;width:100%;">
      <div class="route-cell" style="width:40%;">
        <div class="route-city">{{ $quotation->origin_city }}</div>
        <div class="route-country">China 🇨🇳</div>
      </div>
      <div class="route-cell route-arrow" style="width:20%;">
        ✈ ─────── ►
        @if($quotation->transit_days)
        <div style="font-size:9px;margin-top:2px;">~{{ $quotation->transit_days }} days</div>
        @endif
      </div>
      <div class="route-cell" style="width:40%;text-align:right;">
        <div class="route-city">{{ $quotation->destination_city }}</div>
        <div class="route-country">Pakistan 🇵🇰</div>
      </div>
    </div>
  </div>

  <!-- Customer & Shipment Info -->
  <div class="two-col">
    <div class="col-half">
      <div class="block-title">Bill To</div>
      <div class="block-box">
        <div class="block-row"><div class="block-label">Customer</div><div class="block-value">{{ $quotation->customer->name }}</div></div>
        @if($quotation->customer->company_name)<div class="block-row"><div class="block-label">Company</div><div class="block-value">{{ $quotation->customer->company_name }}</div></div>@endif
        <div class="block-row"><div class="block-label">Mobile</div><div class="block-value">{{ $quotation->customer->mobile }}</div></div>
        @if($quotation->customer->email)<div class="block-row"><div class="block-label">Email</div><div class="block-value">{{ $quotation->customer->email }}</div></div>@endif
        @if($quotation->customer->city)<div class="block-row"><div class="block-label">City</div><div class="block-value">{{ $quotation->customer->city }}</div></div>@endif
      </div>
    </div>
    <div class="col-half">
      <div class="block-title">Shipment Details</div>
      <div class="block-box">
        <div class="block-row"><div class="block-label">Service</div><div class="block-value">{{ $quotation->service_type === 'air_cargo' ? '✈ Air Cargo DDP' : '🚢 Sea Cargo DDP' }}</div></div>
        @if($quotation->weight_kg)<div class="block-row"><div class="block-label">Weight</div><div class="block-value">{{ $quotation->weight_kg }} kg</div></div>@endif
        @if($quotation->chargeable_weight)<div class="block-row"><div class="block-label">Chargeable Wt</div><div class="block-value">{{ $quotation->chargeable_weight }} kg</div></div>@endif
        @if($quotation->cbm)<div class="block-row"><div class="block-label">Volume</div><div class="block-value">{{ $quotation->cbm }} CBM</div></div>@endif
        @if($quotation->cargo_description)<div class="block-row"><div class="block-label">Cargo</div><div class="block-value">{{ $quotation->cargo_description }}</div></div>@endif
      </div>
    </div>
  </div>

  <!-- Cost Table -->
  <div class="block-title">Cost Breakdown</div>
  <table class="costs">
    <thead><tr><th>Description</th><th style="text-align:right;">Amount (PKR)</th></tr></thead>
    <tbody>
      @if($quotation->freight_charges > 0)<tr><td>Freight Charges</td><td style="text-align:right;">{{ number_format($quotation->freight_charges, 2) }}</td></tr>@endif
      @if($quotation->customs_charges > 0)<tr><td>Customs & Clearance Charges</td><td style="text-align:right;">{{ number_format($quotation->customs_charges, 2) }}</td></tr>@endif
      @if($quotation->handling_charges > 0)<tr><td>Handling Charges</td><td style="text-align:right;">{{ number_format($quotation->handling_charges, 2) }}</td></tr>@endif
      @if($quotation->delivery_charges > 0)<tr><td>Delivery / Door Delivery Charges</td><td style="text-align:right;">{{ number_format($quotation->delivery_charges, 2) }}</td></tr>@endif
      @if($quotation->other_charges > 0)<tr><td>Other Charges</td><td style="text-align:right;">{{ number_format($quotation->other_charges, 2) }}</td></tr>@endif
      @if($quotation->discount > 0)<tr><td style="color:#10b981;">Discount</td><td style="text-align:right;color:#10b981;">- {{ number_format($quotation->discount, 2) }}</td></tr>@endif
      <tr class="total-row"><td>TOTAL AMOUNT</td><td style="text-align:right;">PKR {{ number_format($quotation->total_amount, 2) }}</td></tr>
    </tbody>
  </table>

  <!-- Terms -->
  @if($quotation->terms_conditions)
  <div class="block-title" style="margin-bottom:6px;">Terms & Conditions</div>
  <div class="terms"><p>{{ $quotation->terms_conditions }}</p></div>
  @endif

  <!-- Signature -->
  <div class="stamp-area">
    <div style="font-size:10px;color:#475569;margin-bottom:40px;">For & On Behalf of<br><strong>{{ $company['company_name'] ?? 'Speedaf Logistics' }}</strong></div>
    <div class="stamp-line">Authorized Signature & Stamp</div>
  </div>

  <!-- Footer -->
  <div class="footer">
    This quotation was generated by {{ $company['company_name'] ?? 'Speedaf Logistics' }} CRM system on {{ now()->format('d M Y, H:i') }} •
    Quotation is valid till {{ $quotation->validity_date?->format('d M Y') ?? 'N/A' }}
  </div>
</div>
</body>
</html>
