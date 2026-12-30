@extends('layouts.app')
@section('title','Salaries & Incentives')
@section('content')
@include('hr.style')
@php
 $money=fn($n)=>\App\Support\Payroll::money($n);
 $tabs=['pay'=>'Salaries & Incentives','expenses'=>'Expenses','advances'=>'Salary Advances','reports'=>'Reports'];
 $total=fn($key)=>$rows->sum(fn($row)=>$row['p'][$key]);
 $paid=$rows->sum(fn($row)=>$row['run']?->state==='paid' ? $row['p']['net'] : 0);
@endphp
<style>
#paydesk{max-width:none}
#paydesk .rail{display:flex;gap:22px;overflow:auto;border-bottom:1px solid #ddd;margin-bottom:20px}
#paydesk .rail a{white-space:nowrap;color:#586473;text-decoration:none;padding:12px 2px;font-weight:700}
#paydesk .rail a.current{border-bottom:3px solid #f87400;color:#a74500}
#paydesk .stats{grid-template-columns:repeat(auto-fit,minmax(min(175px,100%),1fr));gap:8px}
#paydesk .stat{padding:15px;border-radius:10px}
#paydesk .scroll{max-height:62vh;border:1px solid #e6e8eb;border-radius:10px;background:white}
#paydesk th{position:sticky;top:0;z-index:2}
#paydesk td:first-child,#paydesk th:first-child{position:sticky;left:0;z-index:1;background:white;box-shadow:1px 0 #eee}
#paydesk th:first-child{z-index:3;background:#f3f7fa}
#paydesk td{padding:12px 10px;font-variant-numeric:tabular-nums}
#paydesk td input[type=number]{width:85px;text-align:right;padding:7px 4px;font-size:13px;background:white}
#paydesk td input[name=basic]{width:115px}
#paydesk .earn{color:#117253;background:#f5fbf7}
#paydesk .inc{color:#a84904;background:#fff8f0}
#paydesk td a{color:#a74500;font-weight:700;text-decoration:none}
#paydesk .changed td{border-bottom:2px solid #ff790e}
#paydesk dialog{width:min(1100px,96vw);padding:12px;border:0;border-radius:16px}
#paydesk dialog::backdrop{background:#10263c88}
#paydesk iframe{width:100%;height:76vh;border:0}
@media(max-width:600px){#paydesk .stats{grid-template-columns:1fr 1fr}#paydesk .stat strong{font-size:16px}#paydesk td:first-child{white-space:normal;min-width:120px}}
</style>
<div class="hr" id="paydesk">
 <div class="line">
  <div><div class="eyebrow">HR · Super Admin · PKR</div><h1>{{ $tabs[$tab]??$tabs['pay'] }}</h1>
   <small>{{ date('F Y',strtotime($month.'-01')) }} · Pakistan time</small></div>
  <form class="tools" method="get" target="_self" action="{{ route('hr.index') }}">
   <input type="hidden" name="tab" value="{{ $tab }}">
   <input type="month" required aria-label="Month" name="month" value="{{ $month }}"><button class="plain">View month</button>
   @if(!$expenses)<a class="plain" download href="{{ route('hr.export',compact('month')) }}">Export saved CSV</a>@endif
  </form>
 </div>
 <div class="rail">
  @foreach($tabs as $key=>$label)
   <a target="_self" class="{{ $key===$tab?'current':'' }}" href="{{ route('hr.index',['month'=>$month,'tab'=>$key]) }}">{{ $label }}</a>
  @endforeach
  @if(auth()->user()->isHQ())<a target="_self" href="{{ route('hr.attendance') }}">Attendance</a>@endif
 </div>
 @if($expenses)
  <div class="line"><div>Approved <strong>{{ number_format($approved,2) }}</strong> · Pending <strong>{{ number_format($pending,2) }}</strong></div>
   <div class="tools"><a class="plain" href="{{ route('expenses.index',['date_from'=>$month.'-01','date_to'=>date('Y-m-t',strtotime($month.'-01'))]) }}">Review expenses</a>
   <a class="act" href="{{ route('expenses.create') }}">+ Add expense</a></div>
  </div>
  <div class="scroll"><table><thead><tr><th>Date</th><th>Employee</th><th>Category</th><th>Description</th><th>Amount</th><th>Receipt</th><th>Status</th></tr></thead>
   <tbody>
   @forelse($expenses as $cost)
    <tr><td>{{ $cost->expense_date->format('d M') }}</td><td>{{ $cost->employee?->name??'Office' }}</td><td>{{ $cost->category_label }}</td>
    <td style="white-space:normal">{{ $cost->description }}</td><td>{{ number_format($cost->amount,2) }}</td>
    <td>@if($cost->receipt_path)<a target="_blank" rel="noopener" href="{{ asset('storage/'.$cost->receipt_path) }}">View</a>@else — @endif</td>
    <td><span class="tag {{ $cost->status }}">{{ $cost->status }}</span></td></tr>
   @empty
    <tr><td colspan="7">No expenses this month.</td></tr>
   @endforelse
   </tbody></table></div>
   {{ $expenses->links() }}
 @else
  @if($tab==='advances')
   <div class="line">Scheduled salary recoveries · PKR {{ $money($total('advance')) }} <a class="plain" href="{{ route('expenses.advances') }}">Cash advances</a></div>
  @else
   <div class="stats">
    @foreach(['Basic salaries'=>$total('basic'),'Est. incentives'=>$total('incentive'),'Total payable'=>$total('net'),'Paid'=>$paid,'Pending'=>$total('net')-$paid] as $label=>$amount)
     <div class="stat {{ $loop->index===2?'dark':'' }}"><small>{{ $label }}</small><strong data-total>{{ $money($amount) }}</strong></div>
    @endforeach
   </div>
   <small>Payment Received orders · Air + Sea after losses. Team % applies to other sales staff only. Approved amounts stay fixed.</small>
  @endif
  <div class="line">
   <div class="tools"><input id="find-pay" type="search" aria-label="Search employee" placeholder="Search employee or code">
    <select id="pay-filter" aria-label="Status"><option value="">All statuses</option>
    @foreach(['new','draft','approved','paid'] as $status)<option value="{{ $status }}">{{ ucfirst($status) }}</option>@endforeach</select>
   </div>
   <div class="tools"><small id="pay-msg" role="status">Open a name for adjustments and approval.</small>
   @if($tab!=='advances')<button class="act" id="generate" type="button">Generate payroll drafts</button>@endif</div>
  </div>
  <div class="scroll"><table><thead><tr><th>Employee</th><th>Basic salary</th><th>Own profit</th><th>Own %</th><th>Team profit</th><th>Team %</th><th>Est. incentive</th><th>Advance</th><th>Net payable</th><th>Status</th><th>Action</th></tr></thead>
  <tbody>
  @foreach($rows as $entry)
   @php
    $person=$entry['person']; $run=$entry['run']; $p=$entry['p']; $id=$person->id;
    $state=$run?->state??'new'; $auto=!empty($p['auto']);
    $edit=$tab==='pay' && $auto && in_array($state,['new','draft']) && $person->status==='active';
    $link=route('hr.show',compact('month','id'));
   @endphp
   <tr data-state="{{ $state }}" data-basis="{{ $p['basis'] }}" data-team="{{ $p['team']??0 }}" data-bonus="{{ $p['bonus'] }}" data-rest="{{ $p['net']-$p['basic']-$p['incentive'] }}" data-basic="{{ $p['basic'] }}" data-inc="{{ $p['incentive'] }}" data-net="{{ $p['net'] }}">
    <td><a class="details-pay" target="_self" href="{{ $link }}">{{ $person->name }}</a><small>{{ $person->employee_code?:$id }} {{ $person->isSalesHead()?' · Sales Head':'' }}{{ $auto?'':' · Manual' }}</small></td>
    <td>
     @if($edit)
      <form method="post" target="_self" id="pay-{{ $id }}" action="{{ route('hr.save',compact('id')) }}">
       @csrf
       @include('hr.version')
       <input type="hidden" name="inline" value="1"><input type="hidden" name="action" value="save"><input type="hidden" name="basis" value="0">
       @foreach(['allowance','bonus','refund','advance','deduction'] as $field)
        <input type="hidden" name="{{ $field }}" value="{{ $p[$field]/100 }}">
       @endforeach

       <input type="number" name="basic" step=".01" min="0" max="9999999999.99" required aria-label="{{ $person->name }} salary" value="{{ $p['basic']/100 }}">
      </form>
     @else {{ $money($p['basic']) }} @endif
    </td>
    <td class="earn">{{ $money($p['basis']) }}@if($auto)<small>Air {{ $money($p['air']) }} · Sea {{ $money($p['sea']) }}</small>@endif</td>
    @foreach(['rate','team_rate'] as $field)
     @if($field==='team_rate')<td class="earn">{{ $auto && ($person->isSalesHead() || $p['team_rate']) ? $money($p['team']) : '—' }}</td>@endif
     <td>
      @if($field==='team_rate' && (!$auto || (!$person->isSalesHead() && !$p['team_rate']))) —
      @elseif($edit)<input type="number" form="pay-{{ $id }}" required name="{{ $field }}" min="0" max="100" step=".01" aria-label="{{ $person->name }} {{ $field }} %" value="{{ $p[$field]/100 }}">
      @else {{ $p[$field]/100 }}% @endif
     </td>
    @endforeach
    <td class="inc"><b data-est>{{ $money($p['incentive']) }}</b></td><td>{{ $money($p['advance']) }}</td><td><strong data-net-value>{{ $money($p['net']) }}</strong></td>
    <td><span class="tag {{ $state }}">{{ $state }}</span></td>
    <td>@if($edit)<button class="plain" form="pay-{{ $id }}">Save draft</button>@else<a target="_self" href="{{ $link }}">Review</a>@endif</td>
   </tr>
  @endforeach
  </tbody></table></div>
  <small class="mt-2">Estimates include fixed bonuses. Generate saves new visible rows with earnings and edited drafts. No automatic payments.</small>
  <dialog><div class="line"><strong>Salary details</strong><button type="button" class="plain">Close &amp; refresh</button></div><iframe title="Salary details"></iframe></dialog>
 @endif
</div>
@if(!$expenses)
<script>
(()=>{
 const root=document.getElementById('paydesk'), rows=[...root.querySelectorAll('tr[data-state]')];
 const find=root.querySelector('#find-pay'), filter=root.querySelector('#pay-filter'), msg=root.querySelector('#pay-msg');
 const money=n=>(n/100).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
 find.oninput=filter.onchange=()=>rows.forEach(r=>r.hidden=!!((filter.value&&r.dataset.state!==filter.value)||!r.cells[0].textContent.toLowerCase().includes(find.value.trim().toLowerCase())));
 function totals(){
  const sum=k=>rows.reduce((s,r)=>s+Number(r.dataset[k]),0);
  const paid=rows.reduce((s,r)=>s+(r.dataset.state==='paid'?Number(r.dataset.net):0),0);
  const amounts=[sum('basic'),sum('inc'),sum('net'),paid,sum('net')-paid];
  root.querySelectorAll('[data-total]').forEach((el,i)=>el.textContent=money(amounts[i]));
 }
 for(const row of rows){
  const form=row.querySelector('form');
  if(!form)continue;
  row.oninput=()=>{
   const d=row.dataset, units=k=>Math.round(Number(form.elements.namedItem(k)?.value||0)*100);
   const share=(n,k)=>Math.floor((Number(n)*units(k)+5000)/10000);
   d.basic=units('basic');
   d.inc=Number(d.bonus)+share(d.basis,'rate')+share(d.team,'team_rate');
   d.net=Number(d.rest)+Number(d.basic)+Number(d.inc);
   row.querySelector('[data-est]').textContent=money(d.inc);
   row.querySelector('[data-net-value]').textContent=money(d.net);
   row.classList.add('changed');totals();msg.textContent='Unsaved estimates';
  };
  form.onsubmit=e=>{e.preventDefault();save([row])};
 }
 let busy=false;
 async function save(list){
  if(busy)return;
  if(!list.length){msg.textContent='No new earnings or edits to save.';return}
  if(list.some(r=>!r.querySelector('form').reportValidity()))return;
  busy=true;
  root.inert=true;
  let count=0;
  try{
   for(const row of list){
    const form=row.querySelector('form');

    msg.textContent='Saving '+(count+1)+' of '+list.length;
    const result=await fetch(form.action,{method:'POST',body:new FormData(form),headers:{Accept:'application/json'}});
    const data=await result.json();
    if(!data.saved)throw Error(data.message||'Could not save draft.');
    count++;form.elements.namedItem('version').value++;
    row.dataset.state='draft';row.classList.remove('changed');
    row.querySelector('.tag').className='tag draft';row.querySelector('.tag').textContent='draft';
   }
   msg.textContent=count+' saved. Review before approval.';
   if(count===list.length&&!root.querySelector('.changed'))location.reload();
  }catch(e){msg.textContent=count+' saved. '+e.message}
  finally{busy=false;root.inert=false}
 }
 const generate=root.querySelector('#generate');
 if(generate)generate.onclick=()=>{
  const list=rows.filter(r=>!r.hidden&&r.querySelector('form')&&(r.classList.contains('changed')||(r.dataset.state==='new'&&Number(r.dataset.net)>0)));
  if(!list.length||confirm('Save '+list.length+' payroll drafts for review?'))save(list);
 };
 const dialog=root.querySelector('dialog');
 root.querySelectorAll('.details-pay').forEach(a=>a.onclick=e=>{
  if(!dialog.showModal)return;
  e.preventDefault();
  if(busy||root.querySelector('.changed')){msg.textContent='Save pending edits first.';return}
  dialog.querySelector('iframe').src=a.href;dialog.showModal();
 });
 dialog.querySelector('button').onclick=()=>dialog.close();
 dialog.onclose=()=>location.reload();
})();
</script>
@endif
@endsection