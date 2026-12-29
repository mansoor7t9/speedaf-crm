@extends('layouts.app')
@section('title','Employees')
@section('content')
@php
    $departments=['sales'=>'Sales','operations'=>'Operations','costing'=>'Costing','accounts'=>'Accounts','customer_support'=>'Customer Support','management'=>'Management'];
    $types=['full_time'=>'Full Time','part_time'=>'Part Time','contract'=>'Contract','intern'=>'Intern'];
    $roles=['sales_manager'=>'Sales Manager','sales_head'=>'Sales Head','super_admin'=>'Super Admin'];
    $sites=$branches->mapWithKeys(fn($br)=>[$br->id=>$br->code && $br->code!==$br->name ? $br->code.' ('.$br->name.')' : $br->name])->all();
    $tabs=['all'=>'All','active'=>'Active','on_leave'=>'On leave','suspended'=>'Suspended','resigned'=>'Resigned','inactive'=>'Inactive'];
    $filters=request()->only(['search','department','role','branch_id','employment_type']);
    $titleCase=fn($v)=>ucwords(str_replace('_',' ',(string)$v));
@endphp
<link rel="stylesheet" href="{{ asset('css/employees.css') }}?v=1">
<section id="staff" aria-label="Employees">
@if($errors->any() && !old('_staff_form'))
<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif
<form class="staff-filter" action="{{ route('employees.index') }}" method="get">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <label>Search<input name="search" type="search" value="{{ request('search') }}" placeholder="Name, code, email or phone"></label>
    @foreach(['department'=>['Department','departments',$departments],'role'=>['Role','roles',array_diff_key($roles,['super_admin'=>1])],'branch_id'=>['Site','sites',$sites],'employment_type'=>['Type','types',$types]] as $key=>$filter)
        <label>{{ $filter[0] }}<select name="{{ $key }}"><option value="">All {{ $filter[1] }}</option>
        @foreach($filter[2] as $value=>$label)
            <option value="{{ $value }}" @selected((string)request($key)===(string)$value)>{{ $label }}</option>
        @endforeach
        </select></label>
    @endforeach
    <div class="staff-tools"><button class="staff-btn orange">Search</button><a class="staff-btn" href="{{ route('employees.index') }}">Reset</a></div>
</form>
<div class="staff-bar">
    <nav aria-label="Employee status">
        @foreach($tabs as $key=>$label)
        <a href="{{ route('employees.index',array_merge($filters,['tab'=>$key])) }}" @if($tab===$key) aria-current="page" @endif>{{ $label }} {{ $counts[$key] ?? 0 }}</a>
        @endforeach
    </nav>
    <div class="staff-tools">
        <span>Sales team <strong>{{ $salesTeam }}</strong></span>
        @if(auth()->user()->isSuperAdmin())
        <button type="button" class="staff-btn" id="assignToggle" aria-controls="staffAssign" aria-expanded="false">Assign sales roles</button>
        @endif
        <a download class="staff-btn" target="_blank" rel="noopener" href="{{ route('employees.index',array_merge($filters,['tab'=>$tab,'export'=>'csv'])) }}">Export</a>
        <button type="button" class="staff-btn dark" onclick="openCreateEmployeeModal()">+ Add employee</button>
    </div>
</div>
@if(auth()->user()->isSuperAdmin())
<details id="staffAssign" class="card p-3 mb-3" @if($errors->has('heads') || $errors->has('heads.*')) open @endif>
    <summary style="cursor:pointer;font-weight:700">Assign sales roles</summary>
    <p class="mt-2">Select two Sales Heads for all branches, including finance and payroll. All other employees will become Sales Managers with assigned parcels only. Super Admin accounts stay unchanged.</p>
    @php
        $candidates = $managers->where('status','active')->where('role','!=','super_admin');
    @endphp
    <form method="post" action="{{ route('employees.sales-roles') }}" class="row g-2" onsubmit="return confirm('Apply these roles to all employees across every branch?')">
        @csrf
        @foreach([0,1] as $slot)
        <label class="col-md-5">Sales Head {{ $slot+1 }}
            <select name="heads[]" class="form-select" required>
                <option value="">Select employee</option>
                @foreach($candidates as $candidate)
                <option value="{{ $candidate->id }}">{{ $candidate->name }} · {{ $candidate->employee_code }}</option>
                @endforeach
            </select>
        </label>
        @endforeach
        <div class="col-md-2 align-self-end"><button class="btn btn-dark">Apply roles</button></div>
    </form>
</details>
@endif
<div class="staff-scroll" role="region" aria-label="Employee list" tabindex="0">
<table>
<thead><tr>
@foreach(['Code','Employee','Site','Department','Type','Role','Telephone','Email','Status','Last login','Actions'] as $heading)
<th scope="col">{{ $heading }}</th>
@endforeach
</tr></thead>
<tbody>
@forelse($employees as $emp)
    @php
        $info=$emp->only(['id','employee_code','name','mobile','email','branch_id','department','designation','employment_type','reporting_manager_id','employee_status','role','username','status']);
        $info['joining_date']=$emp->joining_date?->format('Y-m-d');
        $initials=collect(preg_split('/\s+/u',trim($emp->name)))->take(2)->map(fn($word)=>mb_substr($word,0,1))->implode('');
        $active=$emp->status==='active';
    @endphp
    <tr data-employee="{{ json_encode($info) }}" data-key="{{ $emp->id }}">
        <td><a class="staff-code" href="{{ route('employees.show',$emp) }}">{{ $emp->employee_code ?: 'Profile' }}</a></td>
        <td><div class="staff-person"><span aria-hidden="true">{{ mb_strtoupper($initials) }}</span>
        <div><strong>{{ $emp->name }}</strong>@if($emp->designation)<small>{{ $emp->designation }}</small>@endif</div></div></td>
        <td title="{{ $emp->branch?->name }}">{{ $emp->branch?->code ?: ($emp->branch?->name ?: '—') }}</td>
        <td>{{ $departments[$emp->department] ?? ($emp->department ? $titleCase($emp->department) : 'Not set') }}</td>
        <td>{{ $types[$emp->employment_type] ?? '—' }}</td>
        <td><span class="staff-role {{ $emp->role }}">{{ $roles[$emp->role] ?? $titleCase($emp->role) }}</span></td>
        <td>{{ $emp->mobile ?: 'Not added' }}</td>
        <td><span class="staff-email" title="{{ $emp->email }}">{{ $emp->email }}</span></td>
        <td><span class="staff-state {{ $emp->stage_key }}">{{ $emp->employee_status==='terminated' ? 'Terminated' : $tabs[$emp->stage_key] }}</span></td>
        <td title="{{ $emp->last_login_at }}">{{ $emp->last_login_at?->diffForHumans() ?? 'Never' }}</td>
        <td><div class="staff-tools">
        @foreach(['edit'=>['Edit','pencil'],'toggle'=>[$active?'Pause':'Resume',$active?'pause':'play'],'delete'=>['Delete','trash']] as $action=>$item)
            <button type="button" class="staff-btn" data-action="{{ $action }}" title="{{ $item[0] }}" aria-label="{{ $item[0] }} {{ $emp->name }}"><i class="bi bi-{{ $item[1] }}"></i></button>
        @endforeach
        </div></td>
    </tr>
@empty
    <tr><td colspan="11" class="text-center py-5">No employees match these filters. <a href="{{ route('employees.index') }}">Reset filters</a></td></tr>
@endforelse
</tbody>
</table>
</div>
<footer><span>{{ $employees->hasPages() ? ($employees->firstItem() ?? 0).'–'.($employees->lastItem() ?? 0) : $employees->count() }} of {{ $employees->total() }} employees</span>
@if($employees->hasPages()) {{ $employees->links('pagination::bootstrap-5') }} @endif
<span>Sign-in instructions can be emailed when adding an employee.</span></footer>
</section>
@include('employees._modal')
@include('employees._confirm_modals')
@endsection
@push('scripts')
@include('employees._modal_scripts')
@endpush
