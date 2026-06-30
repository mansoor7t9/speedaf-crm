@extends('layouts.app')
@section('title','Cash Advances')
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-wallet2 me-2" style="color:#ff8300;"></i>Cash Advances</h1>
        <p class="page-subtitle">Track money given to office boy / workers</p>
    </div>
    <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to Expenses</a>
</div>

@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="row g-3">
<div class="col-lg-7">

    {{-- Total Card --}}
    <div class="card mb-3" style="border-radius:14px;background:linear-gradient(135deg,#ff8300,#ffb347);">
        <div class="card-body px-4 py-4 text-white">
            <div style="font-size:.7rem;font-weight:700;opacity:.85;text-transform:uppercase;letter-spacing:.5px;">Total Cash Given (All Time)</div>
            <div style="font-size:2rem;font-weight:800;margin-top:4px;">PKR {{ number_format($totalAdvances) }}</div>
        </div>
    </div>

    {{-- List --}}
    <div class="card" style="border-radius:14px;overflow:hidden;">
        <div class="table-responsive">
            <table class="table mb-0" style="font-size:.83rem;">
                <thead><tr style="background:#fafafa;">
                    <th class="px-4 py-2">Date</th>
                    <th class="py-2">Given To</th>
                    <th class="py-2">Notes</th>
                    <th class="py-2">Given By</th>
                    <th class="py-2 text-end">Amount</th>
                    <th class="py-2 pe-4"></th>
                </tr></thead>
                <tbody>
                @forelse($advances as $adv)
                <tr>
                    <td class="px-4 py-2">{{ $adv->advance_date->format('d M Y') }}</td>
                    <td class="py-2 fw-700">{{ $adv->employee?->name ?? '—' }}</td>
                    <td class="py-2" style="color:#64748b;">{{ $adv->notes ?: '—' }}</td>
                    <td class="py-2" style="color:#64748b;">{{ $adv->givenBy?->name ?? '—' }}</td>
                    <td class="py-2 text-end fw-700" style="color:#ff8300;">PKR {{ number_format($adv->amount) }}</td>
                    <td class="py-2 pe-4 text-end">
                        <button onclick="delAdvance({{ $adv->id }})" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size:.7rem;height:24px;"><i class="bi bi-trash3"></i></button>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-5" style="color:#94a3b8;">No advances recorded yet</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($advances->hasPages())
    <div class="mt-3">{{ $advances->links('pagination::bootstrap-5') }}</div>
    @endif

</div>

{{-- Add Advance Form --}}
<div class="col-lg-5">
    <div class="card" style="border-radius:14px;overflow:hidden;position:sticky;top:20px;">
        <div class="card-header py-3 px-4" style="background:#fff7ed;">
            <h6 class="mb-0 fw-700"><i class="bi bi-plus-circle me-2" style="color:#ff8300;"></i>Record New Advance</h6>
        </div>
        <div class="card-body px-4 py-4">
            <form action="{{ route('expenses.advances.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Given To *</label>
                    <select name="employee_id" class="form-select" required>
                        <option value="">Select worker</option>
                        @foreach($employees as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->name }} — {{ ucfirst($emp->role) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Amount (PKR) *</label>
                    <input type="number" name="amount" class="form-control" placeholder="e.g. 10000" step="0.01" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Date *</label>
                    <input type="date" name="advance_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Notes</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="e.g. Petty cash for office expenses"></textarea>
                </div>
                <button type="submit" class="btn btn-crm w-100">
                    <i class="bi bi-check-circle-fill me-2"></i>Record Advance
                </button>
            </form>
        </div>
    </div>

    <div class="card mt-3" style="border-radius:14px;background:#f0f9ff;border:1px solid #bae6fd;">
        <div class="card-body px-4 py-3">
            <i class="bi bi-info-circle" style="color:#0ea5e9;"></i>
            <div style="font-size:.78rem;color:#0369a1;margin-top:6px;line-height:1.6;">
                Yahan record karo jab bhi aap office boy ya kisi worker ko cash advance / petty cash dete ho. Jab woh expenses submit karega, system automatically balance calculate kar dega.
            </div>
        </div>
    </div>
</div>
</div>

@endsection

@push('scripts')
<script>
function delAdvance(id) {
    if (!confirm('Delete this advance record?')) return;
    $.ajax({
        url: '/expenses/advances/' + id,
        method: 'DELETE',
        success: function() { location.reload(); },
        error: function() { alert('Failed to delete!'); }
    });
}
</script>
@endpush
