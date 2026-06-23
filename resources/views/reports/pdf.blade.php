<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: DejaVu Sans, sans-serif; font-size:11px; color:#1e293b; }
.page { padding:32px; }
.header { display:table; width:100%; margin-bottom:24px; padding-bottom:16px; border-bottom:3px solid #1a56db; }
.hl { display:table-cell; vertical-align:middle; width:60%; }
.hr { display:table-cell; vertical-align:middle; text-align:right; }
.cn { font-size:20px; font-weight:bold; color:#1a56db; }
.cs { font-size:9px; color:#64748b; text-transform:uppercase; letter-spacing:1px; }
.rtype { font-size:16px; font-weight:bold; color:#0f172a; }
.rdate { font-size:10px; color:#64748b; }
.section-title { font-size:9px; font-weight:bold; text-transform:uppercase; letter-spacing:1px; color:#64748b; margin-bottom:8px; margin-top:18px; }
.stats-grid { display:table; width:100%; border-collapse:separate; border-spacing:6px; }
.stat-cell { display:table-cell; width:25%; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:12px; text-align:center; }
.stat-val { font-size:24px; font-weight:800; color:#1a56db; }
.stat-lbl { font-size:9px; color:#64748b; margin-top:2px; }
table.data { width:100%; border-collapse:collapse; margin-top:6px; }
table.data th { background:#f1f5f9; padding:7px 10px; text-align:left; font-size:9px; text-transform:uppercase; letter-spacing:.5px; color:#64748b; border-bottom:2px solid #e2e8f0; }
table.data td { padding:8px 10px; border-bottom:1px solid #f1f5f9; font-size:10px; }
.badge-primary { background:#1a56db; color:#fff; padding:2px 8px; border-radius:10px; font-size:9px; }
.badge-success { background:#10b981; color:#fff; padding:2px 8px; border-radius:10px; font-size:9px; }
.badge-danger  { background:#ef4444; color:#fff; padding:2px 8px; border-radius:10px; font-size:9px; }
.footer { text-align:center; font-size:9px; color:#94a3b8; border-top:1px solid #e2e8f0; padding-top:12px; margin-top:24px; }
</style>
</head>
<body>
<div class="page">
  <div class="header">
    <div class="hl">
      <div class="cn">{{ $company['company_name'] ?? 'Speedaf Logistics' }}</div>
      <div class="cs">China — Pakistan Import & Logistics CRM</div>
    </div>
    <div class="hr">
      <div class="rtype">{{ ucfirst($period) }} Business Report</div>
      <div class="rdate">{{ \Carbon\Carbon::parse($data['from'])->format('d M Y') }} — {{ \Carbon\Carbon::parse($data['to'])->format('d M Y') }}</div>
      <div class="rdate">Generated: {{ now()->format('d M Y, H:i') }}</div>
    </div>
  </div>

  <div class="section-title">Key Metrics</div>
  <table class="stats-grid">
    <tr>
      <td class="stat-cell"><div class="stat-val">{{ $data['new_customers'] }}</div><div class="stat-lbl">New Customers</div></td>
      <td class="stat-cell"><div class="stat-val">{{ $data['new_inquiries'] }}</div><div class="stat-lbl">New Inquiries</div></td>
      <td class="stat-cell"><div class="stat-val">{{ $data['new_quotations'] }}</div><div class="stat-lbl">Quotations</div></td>
      <td class="stat-cell"><div class="stat-val">{{ $data['new_shipments'] }}</div><div class="stat-lbl">Shipments</div></td>
    </tr>
    <tr>
      <td class="stat-cell"><div class="stat-val" style="color:#10b981;">{{ $data['confirmed'] }}</div><div class="stat-lbl">Confirmed Deals</div></td>
      <td class="stat-cell"><div class="stat-val" style="color:#ef4444;">{{ $data['lost'] }}</div><div class="stat-lbl">Lost Deals</div></td>
      <td class="stat-cell"><div class="stat-val">{{ $data['air_shipments'] }}</div><div class="stat-lbl">✈ Air Cargo</div></td>
      <td class="stat-cell"><div class="stat-val" style="color:#0ea5e9;">{{ $data['sea_shipments'] }}</div><div class="stat-lbl">🚢 Sea Cargo</div></td>
    </tr>
  </table>

  <div class="section-title">Conversion Summary</div>
  <table class="data">
    <thead><tr><th>Metric</th><th>Count</th><th>Notes</th></tr></thead>
    <tbody>
      <tr><td>Total Inquiries</td><td><span class="badge-primary">{{ $data['new_inquiries'] }}</span></td><td>All new leads received</td></tr>
      <tr><td>Confirmed Deals</td><td><span class="badge-success">{{ $data['confirmed'] }}</span></td><td>Successfully closed</td></tr>
      <tr><td>Lost Deals</td><td><span class="badge-danger">{{ $data['lost'] }}</span></td><td>Could not convert</td></tr>
      <tr><td>Conversion Rate</td><td><strong>{{ $data['new_inquiries'] > 0 ? round($data['confirmed']/$data['new_inquiries']*100,1) : 0 }}%</strong></td><td>Confirmed / Total Inquiries</td></tr>
      <tr><td>Delivered Shipments</td><td><span class="badge-success">{{ $data['delivered'] }}</span></td><td>Successfully delivered</td></tr>
    </tbody>
  </table>

  <div class="footer">
    {{ $company['company_name'] ?? 'Speedaf Logistics' }} CRM — Confidential Business Report — {{ now()->format('d M Y') }}
  </div>
</div>
</body>
</html>
