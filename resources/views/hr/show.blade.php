@extends('layouts.app')
@section('title','Monthly salary')
@section('content')
@include('hr.style')
@php
    $state=$run?->state ?? 'new';
    $edit=$employee && in_array($state,['new','draft']);
    $money=fn($n)=>\App\Support\Payroll::money($n);
    $pay=$run?->pay ?? [];
    $retry=old('action')==='save' && old('month')===$month && (int)old('staff_id')===$id && (int)old('version')===($run?->version??0);
@endphp
<div class="hr">
 <div class="line">
  <div><div class="eyebrow">{{ date('F Y',strtotime($month.'-01')) }} · Monthly salary</div>
   <h1>{{ $run?->employee_name ?? $employee?->name }} <span class="tag {{ $state }}">{{ $state }}</span></h1>
   <small>Employee {{ $run?->employee_code ?: ($employee?->employee_code ?: $id) }} · PKR</small></div>
  <div class="tools">
   <a class="plain" target="_self" href="{{ route('hr.index',compact('month')) }}">← Monthly overview</a>
   @if(in_array($state,['approved','paid']))
    <a class="act" download href="{{ route('hr.slip',compact('id','month')) }}">Download payslip PDF</a>
   @endif
  </div>
 </div>
 <div class="split">
  <div>
   <section class="box">
    <h2>Salary &amp; incentives</h2>
    @if($previous)<small>Basic salary and allowances copied from {{ $previous->period }} for review. Other entries start at zero.</small>@endif
    @if($employee && $employee->status!=='active')<div class="alert alert-warning">Inactive account. Review eligibility before processing.</div>@endif
    <form id="salary" method="post" target="_self" action="{{ route('hr.save',compact('id')) }}">
     @csrf
     <input type="hidden" name="action" value="save">
     @include('hr.version')
     <fieldset @disabled(!$edit)>
      <div class="fields">
       @foreach($inputs as $key=>$label)
        @php
         $amount=$pay[$key] ?? (in_array($key,['basic','allowance']) ? ($previous?->pay[$key] ?? 0) : 0);
         $value=\App\Support\Payroll::money($amount,'');
        @endphp
        <label>{{ $label }}<input type="number" step="0.01" min="0" max="{{ $key==='rate'?100:9999999999.99 }}" required name="{{ $key }}" value="{{ $retry && is_numeric(old($key)) ? old($key) : $value }}"></label>
       @endforeach
      </div>
      <small>Commission uses the eligible amount you enter for this month. Leave both amount and rate at zero for a fixed incentive only.</small>
      <label class="mt-3 w-100">Internal notes<textarea rows="2" name="notes" maxlength="500" placeholder="Incentive basis, deductions or expense IDs">{{ $retry && is_string(old('notes')) ? old('notes') : $run?->notes }}</textarea></label>
     </fieldset>
     @if($edit)<button class="act mt-3">Save draft</button>@endif
    </form>
   </section>
   <section class="box">
    <div class="line"><h2>Employee expenses</h2><a class="plain" href="{{ route('expenses.create') }}">+ Add expense</a></div>
    <small>For review only. Include only outstanding reimbursements above to avoid paying twice.</small>
    @forelse($expenses as $cost)
     <div class="line mt-3"><span>#{{ $cost->id }} · {{ $cost->expense_date?->format('d M') }} · {{ $cost->category_label }}</span><span class="tag {{ $cost->status }}">{{ $cost->status }}</span><strong>{{ number_format($cost->amount,2) }}</strong></div>
    @empty
     <p class="muted mt-2">No expenses linked for this month.</p>
    @endforelse
   </section>
  </div>
  <div>
   <section class="box dark" aria-live="polite">
    <h2>Pay summary · PKR</h2>
    @foreach(['commission'=>'Commission','incentive'=>'Total incentives','gross'=>'Gross salary','refund'=>'+ Reimbursement','advance'=>'− Advance recovery','deduction'=>'− Deductions','net'=>'Net pay'] as $k=>$label)
     <div class="line {{ $k==='net'?'net':'' }}"><span>{{ $label }}</span><strong id="sum-{{ $k }}">{{ $money($pay[$k]??0) }}</strong></div>
    @endforeach
    <small id="hr-tip">Gross salary includes both fixed incentive and commission.</small>
   </section>
   @if($state==='paid')
    <section class="box"><h2>Payment recorded</h2>{{ $run->paid_on }}<div class="notes">{{ $run->reference }}</div><small>Locked for changes</small></section>
   @elseif($employee && $run)
    <section class="box">
     <form class="payform" target="_self" method="post" action="{{ route('hr.save',compact('id')) }}">
      @csrf
      @include('hr.version')
      @if($state==='draft')
       <h2>Review saved draft</h2>
       <button class="act" id="approve" name="action" value="approve" @disabled($retry)>Approve PKR {{ $money($pay['net']) }}</button>
       <small class="mt-2">Save changes before approving. Approval unlocks the PDF payslip.</small>
      @else
       <h2>Record payment</h2>
       <label>Payment date<input type="date" required name="paid_on" max="{{ now('Asia/Karachi')->toDateString() }}"></label>
       <label>Receipt or transfer reference<input required name="reference" maxlength="120"></label>
       <label><input type="checkbox" name="confirm" required> I confirm PKR {{ $money($pay['net']) }} has been paid outside this CRM.</label>
       <button class="act" name="action" value="paid">Mark paid &amp; lock</button>
       <button class="plain" name="action" value="reopen" formnovalidate>Reopen draft</button>
      @endif
     </form>
    </section>
   @endif
   @if($run)
    <section class="box"><h2>Activity · PKT</h2>
     @foreach(array_reverse($run->history) as $event)
      <details><summary>{{ ['save'=>'Draft saved','paid'=>'Payment recorded','approve'=>'Approved','reopen'=>'Reopened'][$event['action']] }} · {{ $event['by'] }}<small>{{ $event['at'] }} · PKR {{ $money($event['pay']['net']) }}</small></summary>
       @foreach($inputs as $key=>$label)<small>{{ $label }} · {{ $money($event['pay'][$key]) }}</small>@endforeach
       <div class="notes">{{ $event['notes'] }}</div>
      </details>
     @endforeach
    </section>
   @endif
  </div>
 </div>
</div>
@if($edit)
<script>
(()=>{
 const form=document.getElementById('salary'), approve=document.getElementById('approve');
 function preview(){
  const p={};
  for(const field of form.querySelectorAll('input[type=number]')){
   p[field.name]=Math.round(field.valueAsNumber*100);
  }
  p.commission=Math.floor((p.basis*p.rate+5000)/10000);
  p.incentive=p.bonus+p.commission;
  p.gross=p.basic+p.allowance+p.incentive;
  p.net=p.gross+p.refund-p.advance-p.deduction;
  for(const key of ['commission','incentive','gross','refund','advance','deduction','net']){
   document.getElementById('sum-'+key).textContent=Number.isFinite(p[key])?(p[key]/100).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2}):'—';
  }
 }
 form.addEventListener('input',()=>{
  if(approve)approve.disabled=true;
  document.getElementById('hr-tip').textContent='Unsaved preview · Save draft to confirm amounts.';
  preview();
 });
 preview();
})();
</script>
@endif
@endsection
