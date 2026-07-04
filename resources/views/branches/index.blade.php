@extends('layouts.app')
@section('title','Branch Management')
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-diagram-3-fill me-2" style="color:#ff8300;"></i>Branch Management</h1>
        <p class="page-subtitle">HQ control panel — create and manage branches across Pakistan</p>
    </div>
    <button onclick="openCreateModal()" class="btn btn-crm btn-sm">
        <i class="bi bi-plus me-1"></i>New Branch
    </button>
</div>

@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif

@if($errors->any())
<div class="alert alert-danger">
    <strong>Please fix the following:</strong>
    <ul class="mb-0 mt-1">
        @foreach($errors->all() as $e)
        <li>{{ $e }}</li>
        @endforeach
    </ul>
</div>
@endif

{{-- Summary --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Total Branches</div>
            <div style="font-size:1.5rem;font-weight:800;color:#ff8300;margin-top:4px;">{{ $branches->count() }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Active</div>
            <div style="font-size:1.5rem;font-weight:800;color:#10b981;margin-top:4px;">{{ $branches->where('status','active')->count() }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Total Staff</div>
            <div style="font-size:1.5rem;font-weight:800;color:#6366f1;margin-top:4px;">{{ $branches->sum('users_count') }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Total Orders</div>
            <div style="font-size:1.5rem;font-weight:800;color:#0ea5e9;margin-top:4px;">{{ $branches->sum('orders_count') }}</div>
        </div>
    </div>
</div>

{{-- Branches Grid --}}
<div class="row g-3">
@forelse($branches as $branch)
<div class="col-md-6 col-lg-4">
    <div class="card" style="border-radius:14px;overflow:hidden;{{ $branch->status==='inactive'?'opacity:.6;':'' }}">
        <a href="{{ route('branches.show', $branch) }}" style="text-decoration:none;color:inherit;display:block;padding:16px 20px;border-bottom:1px solid #f8fafc;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;">
            <div>
                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                    <div style="font-weight:800;font-size:1rem;color:#0f172a;">{{ $branch->name }}</div>
                    @if($branch->type === 'finance')
                    <span style="font-size:.6rem;font-weight:700;padding:2px 7px;border-radius:4px;background:rgba(16,185,129,.12);color:#10b981;"><i class="bi bi-cash-coin me-1"></i>FINANCE</span>
                    @elseif($branch->type === 'customer_service')
                    <span style="font-size:.6rem;font-weight:700;padding:2px 7px;border-radius:4px;background:rgba(14,165,233,.12);color:#0ea5e9;"><i class="bi bi-headset me-1"></i>CUSTOMER SERVICE</span>
                    @endif
                    @if($branch->ownership_type === 'franchise')
                    <span style="font-size:.6rem;font-weight:700;padding:2px 7px;border-radius:4px;background:rgba(139,92,246,.12);color:#8b5cf6;"><i class="bi bi-award-fill me-1"></i>FRANCHISE</span>
                    @endif
                </div>
                <div style="font-size:.75rem;color:#94a3b8;"><i class="bi bi-geo-alt me-1"></i>{{ $branch->city }}, {{ $branch->country->name }}</div>
                @if($branch->manager_name)
                <div style="font-size:.72rem;color:#64748b;margin-top:2px;"><i class="bi bi-person-fill me-1"></i>{{ $branch->manager_name }}</div>
                @endif
            </div>
            <span style="font-size:.65rem;font-weight:700;padding:3px 10px;border-radius:6px;background:{{ $branch->status==='active'?'rgba(16,185,129,.1)':'rgba(148,163,184,.15)' }};color:{{ $branch->status==='active'?'#10b981':'#64748b' }};">
                {{ ucfirst($branch->status) }}
            </span>
        </div>
        </a>
        <div style="padding:14px 20px;">
            <code style="font-size:.72rem;background:#fff7ed;color:#ff8300;padding:2px 8px;border-radius:4px;font-weight:700;">{{ $branch->code }}</code>
            <div style="display:flex;gap:16px;margin-top:12px;">
                <div>
                    <div style="font-size:1.1rem;font-weight:800;color:#0f172a;">{{ $branch->users_count }}</div>
                    <div style="font-size:.62rem;color:#94a3b8;font-weight:600;text-transform:uppercase;">Staff</div>
                </div>
                <div>
                    <div style="font-size:1.1rem;font-weight:800;color:#0f172a;">{{ $branch->orders_count }}</div>
                    <div style="font-size:.62rem;color:#94a3b8;font-weight:600;text-transform:uppercase;">Orders</div>
                </div>
                <div>
                    <div style="font-size:1.1rem;font-weight:800;color:#0f172a;">{{ $branch->customers_count }}</div>
                    <div style="font-size:.62rem;color:#94a3b8;font-weight:600;text-transform:uppercase;">Customers</div>
                </div>
            </div>
        </div>
        <div style="padding:12px 20px;background:#fafafa;display:flex;gap:8px;">
            <a href="{{ route('branches.edit', $branch) }}" class="btn btn-sm btn-outline-secondary" style="font-size:.72rem;"><i class="bi bi-pencil-square"></i> Edit</a>
            <button onclick="toggleBranch({{ $branch->id }})" class="btn btn-sm btn-outline-secondary flex-fill" style="font-size:.72rem;">
                {{ $branch->status==='active' ? 'Deactivate' : 'Activate' }}
            </button>
            @if($branch->users_count == 0 && $branch->orders_count == 0)
            <button onclick="deleteBranch({{ $branch->id }})" class="btn btn-sm btn-outline-danger" style="font-size:.72rem;"><i class="bi bi-trash3"></i></button>
            @endif
        </div>
    </div>
</div>
@empty
<div class="col-12">
    <div class="card text-center py-5">
        <i class="bi bi-diagram-3" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
        <div style="color:#94a3b8;">No branches yet</div>
    </div>
</div>
@endforelse
</div>

{{-- Create Branch Modal --}}
<div class="modal fade" id="createBranchModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#fff7ed;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700"><i class="bi bi-plus-circle me-2" style="color:#ff8300;"></i>Create New Branch</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('branches.store') }}" method="POST">
            @csrf
            <div class="modal-body px-4 py-3">
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Site Type *</label>
                    <select name="type" id="siteType" class="form-select" required onchange="toggleCityField()">
                        <option value="branch">City Branch (e.g. Karachi, Lahore)</option>
                        <option value="finance">Finance Department (sees all branches' financial data)</option>
                        <option value="customer_service">Customer Service Department (manages all complaints)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Country *</label>
                    <select name="country_id" class="form-select" required>
                        @foreach($countries as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Branch Name *</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Lahore Branch" required>
                </div>
                <div class="mb-3" id="cityField">
                    <label class="form-label fw-600" style="font-size:.82rem;">City *</label>
                    <input type="text" name="city" id="cityInput" class="form-control" placeholder="e.g. Lahore" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Branch Code *</label>
                    <input type="text" name="code" class="form-control" placeholder="e.g. LHE-01" required style="text-transform:uppercase;">
                    <div style="font-size:.7rem;color:#94a3b8;margin-top:4px;">Unique code, e.g. LHE-01, MUX-01</div>
                </div>
                <div class="mb-3" id="ownershipField">
                    <label class="form-label fw-600" style="font-size:.82rem;">Ownership Type</label>
                    <select name="ownership_type" class="form-select">
                        <option value="company">Company Site</option>
                        <option value="franchise">Franchise</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Branch Manager Name</label>
                    <input type="text" name="manager_name" class="form-control" placeholder="Who leads this site?">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Address</label>
                    <textarea name="address" class="form-control" rows="2" placeholder="Site address"></textarea>
                </div>

                <hr style="margin:20px 0;">
                <div style="font-size:.7rem;font-weight:700;color:#ff8300;text-transform:uppercase;letter-spacing:.5px;margin-bottom:12px;">
                    <i class="bi bi-person-badge-fill me-1"></i>Branch Admin Account
                </div>

                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Admin Name *</label>
                    <input type="text" name="admin_name" class="form-control" placeholder="e.g. Ahmed Khan" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Admin Email *</label>
                    <input type="email" name="admin_email" class="form-control" placeholder="admin@speedaf.pk" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Admin Password *</label>
                    <input type="text" name="admin_password" class="form-control" placeholder="Min 6 characters" required minlength="6">
                    <div style="font-size:.7rem;color:#94a3b8;margin-top:4px;">Admin is this branch se employees khud add kar sakega.</div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-crm btn-sm fw-600">Create Branch</button>
            </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
function toggleCityField() {
    const type = document.getElementById('siteType').value;
    const cityField = document.getElementById('cityField');
    const cityInput = document.getElementById('cityInput');
    if (type === 'branch') {
        cityField.style.display = 'block';
        cityInput.required = true;
    } else {
        cityField.style.display = 'none';
        cityInput.required = false;
    }
}

function openCreateModal() {
    new bootstrap.Modal(document.getElementById('createBranchModal')).show();
}

@if($errors->any())
document.addEventListener('DOMContentLoaded', function() {
    new bootstrap.Modal(document.getElementById('createBranchModal')).show();
});
@endif

function toggleBranch(id) {
    $.ajax({
        url: '/branches/'+id+'/toggle', method: 'PATCH',
        success: function() { location.reload(); },
        error: function() { alert('Failed to update!'); }
    });
}

function deleteBranch(id) {
    if (!confirm('Delete this branch?')) return;
    $.ajax({
        url: '/branches/'+id, method: 'DELETE',
        success: function() { location.reload(); },
        error: function(xhr) { alert(xhr.responseJSON?.message || 'Failed to delete!'); }
    });
}
</script>
@endpush
