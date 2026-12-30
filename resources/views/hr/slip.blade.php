<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>CPLE payslip</title>
<style>
body{font:13px DejaVu Sans,sans-serif;color:#122e46;margin:22px}
h1{color:#ee6800;border-top:6px solid #ff790e;padding-top:16px;font-size:30px}
h2{font-size:19px} small{color:#586f81}table{border-collapse:collapse;width:100%;margin:22px 0}
td{padding:10px;border-bottom:1px solid #e2e9ef}td+td{text-align:right}
.total{background:#142f45;color:white;font-weight:bold;font-size:16px}
</style></head><body>
<h1>CPLE</h1><small>CONFIDENTIAL · SALARY STATEMENT</small>
<h2>{{ date('F Y',strtotime($run->period.'-01')) }} · {{ $run->state==='paid'?'Paid':'Approved / unpaid' }}</h2>
{{ $run->employee_name }} · Employee {{ $run->employee_code ?: $run->employee_id }}
<table>
@foreach(['basic'=>'Basic salary','allowance'=>'Allowances','bonus'=>'Fixed incentive','commission'=>'Commission','gross'=>'Gross salary','refund'=>'+ Expense reimbursement','advance'=>'− Salary advance recovery','deduction'=>'− Other deductions','net'=>'Net pay'] as $k=>$label)
<tr class="{{ $k==='net'?'total':'' }}"><td>{{ $label }}
@if($k==='commission' && $run->pay['rate'])
 ({{ \App\Support\Payroll::money($run->pay['rate']) }}% of {{ \App\Support\Payroll::money($run->pay['basis']) }})
@endif
@if($k==='commission' && !empty($run->pay['team_rate']))
<br>Includes PKR {{ \App\Support\Payroll::money($run->pay['team_pay']) }} team incentive
@endif
</td><td>PKR {{ \App\Support\Payroll::money($run->pay[$k]) }}</td></tr>
@endforeach
</table>
@if($run->state==='paid')Payment recorded for {{ $run->paid_on }} · Ref {{ $run->reference }}@endif
<p><small>CPLE · Payroll record #{{ $run->id }} · Revision {{ $run->version }}</small></p>
</body></html>
