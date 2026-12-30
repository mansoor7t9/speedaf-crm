@extends('layouts.app')
@section('title','HR & Payroll')
@section('content')
@include('hr.style')
@php
    $money=fn($n)=>\App\Support\Payroll::money($n);
    $sum=fn($rows,$key)=>$rows->sum(fn($r)=>$r->pay[$key]);
    $paid=$runs->where('state','paid');
    $ready=$runs->where('state','approved');
    $filter=['date_from'=>$month.'-01','date_to'=>date('Y-m-t',strtotime($month.'-01'))];
    $existing=$runs->keyBy('employee_id');
@endphp
<div class="hr">
 <div class="line">
  <div><div class="eyebrow"><a target="_self" href="{{ route('hr.index',compact('month')) }}">← Salaries &amp; Incentives</a> · PKR</div><h1>Payroll reports</h1>
    <small>{{ date('F Y',strtotime($month.'-01')) }} · {{ $staff->where('status','active')->count() }} active staff · {{ $runs->count() }} payroll records</small>
  </div>
  @if(auth()->user()->isHQ())
    <a class="btn btn-crm" href="{{ route('hr.attendance') }}"><i class="bi bi-fingerprint me-1"></i>Attendance</a>
  @endif
  <form class="tools" method="get" target="_self" action="{{ route('hr.index') }}">
    <input type="month" name="month" aria-label="Payroll month" value="{{ $month }}" required>
    <button class="plain">View month</button>
    <a class="act" download href="{{ route('hr.export',['month'=>$month]) }}"><i class="bi bi-download"></i> Export CSV</a>
  </form>
 </div>
 <div class="stats">
  <div class="stat dark"><small>Net payroll · all records</small><strong>{{ $money($sum($runs,'net')) }}</strong><small>Includes {{ $runs->where('state','draft')->count() }} drafts</small></div>
  <div class="stat"><small>Incentives · all records</small><strong>{{ $money($sum($runs,'incentive')) }}</strong><small>Fixed + commission</small></div>
  <div class="stat"><small>Approved, unpaid</small><strong>{{ $money($sum($ready,'net')) }}</strong><small>{{ $ready->count() }} awaiting payment</small></div>
  <div class="stat"><small>Recorded as paid</small><strong>{{ $money($sum($paid,'net')) }}</strong><small>{{ $paid->count() }} of {{ $runs->count() }} records</small></div>
 </div>
 <section class="box">
   <div class="line"><h2 class="mb-0">Monthly payroll</h2>
    <div class="tools">
     <a class="plain" href="{{ route('employees.index') }}">Employees</a>
     <select id="hr-employee" aria-label="Select employee"><option value="">Select employee</option>
      @foreach($staff as $s)
       <option value="{{ route('hr.show',['id'=>$s->id,'month'=>$month]) }}">{{ $s->name }} · {{ $s->employee_code ?: $s->id }} {{ $s->status==='active'?'':'('.$s->status.')' }} {{ isset($existing[$s->id])?'· '.$existing[$s->id]->state:'' }}</option>
      @endforeach
     </select>
     <button class="act" type="button" onclick="const s=document.getElementById('hr-employee');if(s.value)location.assign(s.value);else s.focus()">Open payroll <i class="bi bi-arrow-right"></i></button>
    </div>
   </div>
   <div class="tools">
    <input type="search" id="hr-search" placeholder="Search name or employee ID" aria-label="Search payroll">
    <select id="hr-status" aria-label="Payroll status"><option value="">All statuses</option><option value="draft">Draft</option><option value="approved">Approved</option><option value="paid">Paid</option></select>
   </div>
   <div class="scroll"><table>
   <thead><tr><th>Employee</th><th>Basic</th><th>Incentives</th><th>Reimbursed</th><th>Deductions</th><th>Net pay</th><th>Status</th><th></th></tr></thead>
   <tbody>
   @forelse($runs as $r)
   <tr data-pay-state="{{ $r->state }}">
    <td><strong>{{ $r->employee_name }}</strong><small>{{ $r->employee_code ?: $r->employee_id }}</small></td>
    <td>{{ $money($r->pay['basic']) }}</td><td>{{ $money($r->pay['incentive']) }}</td><td>{{ $money($r->pay['refund']) }}</td>
    <td>{{ $money($r->pay['advance']+$r->pay['deduction']) }}</td><td><strong>{{ $money($r->pay['net']) }}</strong></td>
    <td><span class="tag {{ $r->state }}">{{ $r->state }}</span></td>
    <td><a target="_self" class="plain" href="{{ route('hr.show',['month'=>$month,'id'=>$r->employee_id]) }}">View →</a></td>
   </tr>
   @empty
   <tr><td colspan="8" class="text-center py-5">Select an employee above to prepare the first salary for this month.</td></tr>
   @endforelse
   </tbody></table></div>
 </section>
 <section class="box">
   <div class="line"><div><h2>Expense ledger · {{ $month }}</h2>
   <strong>Approved PKR {{ number_format($approved,2) }}</strong> · Pending PKR {{ number_format($pending,2) }}
   <small>Tracked separately from payroll. Existing payments and cash advances are never added or deducted automatically.</small></div>
   <div class="tools">
    <a href="{{ route('expenses.index',$filter) }}" class="plain">Review expenses</a>
    <a href="{{ route('expenses.advances') }}" class="plain">Cash advances</a>
    <a href="{{ route('expenses.create') }}" class="act">+ Add expense</a>
   </div></div>
   @foreach($staff->filter(fn($s)=>isset($byStaff[$s->id])) as $s)
    <a class="plain mb-1" href="{{ route('expenses.index',$filter+['employee_id'=>$s->id,'tab'=>'approved']) }}">{{ $s->name }} · {{ number_format($byStaff[$s->id],2) }}</a>
   @endforeach
 </section>
</div>
<script>
(()=>{
 const q=document.getElementById('hr-search'),status=document.getElementById('hr-status');
 function filter(){document.querySelectorAll('[data-pay-state]').forEach(row=>row.hidden=(status.value&&row.dataset.payState!==status.value)||!row.cells[0].innerText.toLowerCase().includes(q.value.trim().toLowerCase()))}
 q.oninput=status.onchange=filter;
})();
</script>
@endsection
