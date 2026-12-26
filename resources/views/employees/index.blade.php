@extends('layouts.app')
@section('title', 'Employees')

@section('content')

<style>
.filter-grid { display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px 12px;align-items:end; }
.filter-field label { display:block;font-size:.62rem;font-weight:700;color:var(--primary);text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px; }
.filter-field .form-control,
.filter-field .form-select { height:34px;font-size:.78rem;border-radius:8px;width:100%; }
.filter-actions { display:flex;gap:8px; }

.oa-summary {
    display:flex; gap:0; margin-bottom:16px; border-radius:16px; overflow:hidden;
    background:linear-gradient(135deg, rgba(255,106,0,.07), rgba(255,106,0,.015));
    border:1px solid var(--border);
}
.oa-summary-item { flex:1; padding:18px 24px; border-right:1px solid var(--border); }
.oa-summary-item:last-child { border-right:none; }
.oa-summary-value { font-size:1.5rem; font-weight:800; color:var(--dark); line-height:1; }
.oa-summary-label { font-size:.66rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:.6px; margin-top:5px; }

.oa-card { background:#fff; border:1px solid var(--border); border-radius:16px; overflow:hidden; }
.oa-pipeline { display:flex; gap:4px; padding:14px 20px; overflow-x:auto; border-bottom:1px solid var(--border); }
.oa-pipeline::-webkit-scrollbar { height:0; }
.oa-tab {
    display:flex; align-items:center; gap:7px; padding:8px 14px; border-radius:10px;
    font-size:.78rem; font-weight:700; color:var(--text-muted); text-decoration:none; white-space:nowrap;
    transition:all .15s;
}
.oa-tab:hover { background:var(--bg-tint); color:var(--dark); }
.oa-tab.active { background:var(--primary); color:#fff; box-shadow:0 2px 8px rgba(255,106,0,.3); }

.oa-toolbar { display:flex; align-items:center; justify-content:space-between; padding:11px 20px; border-bottom:1px solid var(--border); background:var(--bg-tint); flex-wrap:wrap; gap:10px; }
.oa-toolbar-text { font-size:.76rem; color:var(--text-muted); font-weight:600; }

.crm-table-wrap { overflow-x:auto; }
.crm-table { width:100%;border-collapse:collapse;font-size:.8rem;min-width:1280px; }
.crm-table thead th {
    white-space:nowrap;
    font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;
    color:var(--text-muted);background:var(--bg-tint);padding:10px 12px;border-bottom:1px solid var(--border);text-align:left;
}
.crm-table tbody td { padding:10px 12px;vertical-align:middle;border-bottom:1px solid var(--border);white-space:nowrap; }
.crm-table tbody tr:nth-child(even) { background:#fdfcfa; }
.crm-table tbody tr:hover { background:rgba(255,106,0,.05); }
.emp-name { font-weight:700;font-size:.82rem;color:var(--dark); }
.emp-sub { font-size:.68rem;color:var(--text-muted); }
.emp-avatar { width:28px;height:28px;border-radius:50%;background:#f1efe9;color:#64748b;font-size:.68rem;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0; }
.status-badge {
    display:inline-flex;align-items:center;gap:5px;font-size:.7rem;font-weight:700;
    padding:4px 10px;border-radius:999px;white-space:nowrap;
}
.status-badge .dot { width:6px;height:6px;border-radius:50%;display:inline-block;flex-shrink:0; }
.role-chip { font-size:.7rem;font-weight:700;color:#475569;background:#f1efe9;padding:3px 9px;border-radius:6px;white-space:nowrap; }
.row-actions { display:flex;gap:4px;align-items:center;flex-wrap:nowrap; }
.icon-btn {
    width:27px;height:27px;border-radius:8px;border:1px solid var(--border);background:#fff;color:var(--text-muted);
    display:flex;align-items:center;justify-content:center;font-size:.75rem;text-decoration:none;
    cursor:pointer;transition:all .15s;flex-shrink:0;
}
.icon-btn:hover { background:var(--bg-tint);color:var(--dark);border-color:#ffd8ad; }
.crm-table-empty { padding:56px 20px;text-align:center; }
</style>

@if(auth()->user()->isSuperAdmin())
<details class="card p-3 mb-3" @if($errors->has('heads') || $errors->has('heads.*')) open @endif>
    <summary style="cursor:pointer;font-weight:700">Assign sales roles</summary>
    <p class="mt-2">Select two Sales Heads for all branches, including finance and payroll. All other employees will become Sales Managers with assigned parcels only. Super Admin accounts stay unchanged.</p>
    @php
        $candidates = \App\Models\User::where('role','!=','super_admin')->where('status','active')->orderBy('name')->get(['id','name','employee_code','email']);
    @endphp
    <form method="post" action="{{ route('employees.sales-roles') }}" class="row g-2" onsubmit="return confirm('Apply these roles to all employees across every branch?')">
        @csrf
        @foreach([0,1] as $slot)
        <label class="col-md-5">Sales Head {{ $slot+1 }}
            <select name="heads[]" class="form-select" required>
                <option value="">Select employee</option>
                @foreach($candidates as $candidate)
                <option value="{{ $candidate->id }}">{{ $candidate->name }} · {{ $candidate->employee_code }} · {{ $candidate->email }}</option>
                @endforeach
            </select>
        </label>
        @endforeach
        <div class="col-md-2 align-self-end"><button class="btn btn-dark">Apply roles</button></div>
    </form>
</details>
@endif
{{-- Filters --}}
<div class="card mb-3">
    <div class="card-body py-3 px-4">
        <form method="GET" class="filter-grid">
            <div class="filter-field">
                <label>Search</label>
                <input type="text" name="search" class="form-control" placeholder="Name, code, email..." value="{{ request('search') }}">
            </div>
            <div class="filter-field">
                <label>Department</label>
                <select name="department" class="form-select">
                    <option value="">All</option>
                    @foreach(['sales'=>'Sales','operations'=>'Operations','costing'=>'Costing','accounts'=>'Accounts','customer_support'=>'Customer Support','management'=>'Management'] as $val=>$label)
                    <option value="{{ $val }}" {{ request('department')==$val?'selected':'' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-field">
                <label>Role</label>
                <select name="role" class="form-select">
                    <option value="">All</option>
                    @foreach(['sales_manager'=>'Sales Manager','sales_head'=>'Sales Head'] as $val=>$label)
                    <option value="{{ $val }}" {{ request('role')==$val?'selected':'' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-field">
                <label>Related Site</label>
                <select name="branch_id" class="form-select">
                    <option value="">All</option>
                    @foreach($branches as $br)
                    <option value="{{ $br->id }}" {{ request('branch_id')==$br->id?'selected':'' }}>{{ $br->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-field">
                <label>Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <option value="active" {{ request('status')=='active'?'selected':'' }}>Active</option>
                    <option value="inactive" {{ request('status')=='inactive'?'selected':'' }}>Inactive</option>
                    <option value="suspended" {{ request('status')=='suspended'?'selected':'' }}>Suspended</option>
                </select>
            </div>
            <div class="filter-field filter-actions">
                <label>&nbsp;</label>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-crm" style="height:34px;"><i class="bi bi-search me-1"></i>Search</button>
                    <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary" style="height:34px;display:flex;align-items:center;"><i class="bi bi-x"></i></a>
                </div>
            </div>
            <div class="filter-field filter-actions">
                <label>&nbsp;</label>
                <button type="button" class="btn btn-crm" style="height:34px;white-space:nowrap;" onclick="openCreateEmployeeModal()">
                    <i class="bi bi-plus me-1"></i>Add Employee
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Summary strip --}}
<div class="oa-summary">
    <div class="oa-summary-item">
        <div class="oa-summary-value">{{ number_format($totalEmployees) }}</div>
        <div class="oa-summary-label">Total Employees</div>
    </div>
    <div class="oa-summary-item">
        <div class="oa-summary-value">{{ number_format($activeEmployees) }}</div>
        <div class="oa-summary-label">Active</div>
    </div>
    <div class="oa-summary-item">
        <div class="oa-summary-value">{{ number_format($onLeaveSuspended) }}</div>
        <div class="oa-summary-label">On Leave / Suspended</div>
    </div>
    <div class="oa-summary-item">
        <div class="oa-summary-value">{{ number_format($salesTeam) }}</div>
        <div class="oa-summary-label">Sales Team</div>
    </div>
</div>

<div class="oa-card">
    {{-- Status pipeline --}}
    <div class="oa-pipeline">
        <a href="{{ route('employees.index', request()->except(['employee_status','page'])) }}" class="oa-tab {{ !request('employee_status') ? 'active' : '' }}">All</a>
        <a href="{{ route('employees.index', array_merge(request()->except('page'), ['employee_status'=>'active'])) }}" class="oa-tab {{ request('employee_status')=='active' ? 'active' : '' }}">Active</a>
        <a href="{{ route('employees.index', array_merge(request()->except('page'), ['employee_status'=>'on_leave'])) }}" class="oa-tab {{ request('employee_status')=='on_leave' ? 'active' : '' }}">On Leave</a>
        <a href="{{ route('employees.index', array_merge(request()->except('page'), ['employee_status'=>'suspended'])) }}" class="oa-tab {{ request('employee_status')=='suspended' ? 'active' : '' }}">Suspended</a>
        <a href="{{ route('employees.index', array_merge(request()->except('page'), ['employee_status'=>'resigned'])) }}" class="oa-tab {{ request('employee_status')=='resigned' ? 'active' : '' }}">Resigned</a>
    </div>

    <div class="crm-table-wrap">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Employee Code</th>
                    <th>Name</th>
                    <th>Related Site</th>
                    <th>Department</th>
                    <th>Employee Type</th>
                    <th>Role</th>
                    <th>Telephone</th>
                    <th>Email</th>
                    <th>Activation Status</th>
                    <th>Last Login Time</th>
                    <th style="width:110px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($employees as $emp)
                @php
                    $empJson = $emp->only(['id','name','email','mobile','whatsapp_number','father_name','cnic','date_of_birth','gender','blood_group','personal_email','current_address','permanent_address','emergency_contact_name','emergency_contact_number','branch_id','department','designation','reporting_manager_id','employment_type','joining_date','probation_end_date','employee_status','username','role','status','sales_team','sales_manager_id','monthly_target','commission_percent','lead_auto_assignment','sales_visibility']);
                @endphp
                <tr>
                    <td><span class="emp-name">{{ $emp->employee_code ?? '—' }}</span></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="emp-avatar">{{ strtoupper(substr($emp->name,0,1)) }}</div>
                            <div>
                                <div class="emp-name">{{ $emp->name }}</div>
                                @if($emp->designation)<div class="emp-sub">{{ $emp->designation }}</div>@endif
                            </div>
                        </div>
                    </td>
                    <td style="font-size:.8rem;">{{ $emp->branch->name ?? '—' }}</td>
                    <td style="font-size:.8rem;">{{ $emp->department ? ucwords(str_replace('_',' ',$emp->department)) : '—' }}</td>
                    <td style="font-size:.8rem;">{{ $emp->employment_type ? ucwords(str_replace('_',' ',$emp->employment_type)) : '—' }}</td>
                    <td><span class="role-chip">{{ ucwords(str_replace('_',' ',$emp->role)) }}</span></td>
                    <td style="font-size:.8rem;">{{ $emp->mobile ?? '—' }}</td>
                    <td style="font-size:.8rem;">{{ $emp->email }}</td>
                    <td>
                        <span class="status-badge" style="background:{{ $emp->status==='active' ? 'rgba(255,131,0,.12)' : 'rgba(100,116,139,.12)' }};color:{{ $emp->status==='active' ? '#c2410c' : '#475569' }};">
                            <span class="dot" style="background:{{ $emp->status==='active' ? '#ff8300' : '#64748b' }};"></span>{{ ucfirst($emp->status) }}
                        </span>
                    </td>
                    <td class="emp-sub">{{ $emp->last_login_at ? \Carbon\Carbon::parse($emp->last_login_at)->diffForHumans() : 'Never' }}</td>
                    <td>
                        <div class="row-actions">
                            <button type="button" class="icon-btn" title="Edit" onclick='openEditEmployeeModal(@json($empJson))'><i class="bi bi-pencil"></i></button>
                            <button type="button" class="icon-btn" title="{{ $emp->status==='active' ? 'Pause' : 'Resume' }}" onclick="openPauseConfirm({{ $emp->id }}, {{ json_encode($emp->name) }}, {{ $emp->status==='active' ? 'true' : 'false' }})"><i class="bi bi-{{ $emp->status==='active' ? 'pause-fill' : 'play-fill' }}"></i></button>
                            <button type="button" class="icon-btn" title="Delete" onclick="openDeleteConfirm({{ $emp->id }}, {{ json_encode($emp->name) }})"><i class="bi bi-trash"></i></button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="11">
                        <div class="crm-table-empty">
                            <i class="bi bi-people" style="font-size:2.5rem;color:#cbd5e1;display:block;margin-bottom:10px;"></i>
                            <div style="font-size:.9rem;color:var(--text-muted);">No employees found</div>
                            <button type="button" class="btn btn-crm btn-sm mt-3" onclick="openCreateEmployeeModal()">Add First Employee</button>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($employees->hasPages())
    <div class="d-flex align-items-center justify-content-between px-4 py-3" style="border-top:1px solid var(--border);">
        <div class="oa-toolbar-text">Showing {{ $employees->firstItem() }}–{{ $employees->lastItem() }} of {{ $employees->total() }}</div>
        {{ $employees->withQueryString()->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

@include('employees._modal')
@include('employees._confirm_modals')

@endsection

@push('scripts')
@include('employees._modal_scripts')
@endpush
