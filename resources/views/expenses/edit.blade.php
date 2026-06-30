@extends('layouts.app')
@section('title','Add Expense')
@section('content')

<div class="page-header">
    <div><h1 class="page-title">Add Expense</h1></div>
    <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<div class="row g-3">
<div class="col-lg-7">
<form action="{{ route('expenses.update') }}" method="POST"><input type="hidden" name="_method" value="PUT" enctype="multipart/form-data">
@csrf
<input type="hidden" name="type" id="exp_type" value="office_expense">

<div class="card mb-3" style="border-radius:14px;overflow:hidden;">
    <div class="card-body px-4 py-4">

        {{-- Type Toggle --}}
        <div class="d-flex gap-2 mb-4">
            <button type="button" id="btn-office" onclick="setType('office_expense')"
                style="flex:1;padding:16px;border-radius:12px;border:2px solid #ff8300;background:#fff7ed;cursor:pointer;text-align:center;">
                <i class="bi bi-building d-block mb-2" style="font-size:1.4rem;color:#ff8300;"></i>
                <span style="font-weight:700;font-size:.88rem;color:#0f172a;">Office Expense</span>
            </button>
            <button type="button" id="btn-worker" onclick="setType('worker_payment')"
                style="flex:1;padding:16px;border-radius:12px;border:2px solid #e2e8f0;background:#fff;cursor:pointer;text-align:center;">
                <i class="bi bi-person-fill d-block mb-2" style="font-size:1.4rem;color:#8b5cf6;"></i>
                <span style="font-weight:700;font-size:.88rem;color:#0f172a;">Worker Payment</span>
            </button>
        </div>

        {{-- Office Category --}}
        <div id="officeSection" class="mb-3">
            <label class="form-label fw-600" style="font-size:.82rem;">Expense Category</label>
            <select name="category" id="exp_category" class="form-select">
                @foreach(\App\Models\Expense::$officeCategories as $k => $v)
                <option value="{{ $k }}">{{ $v }}</option>
                @endforeach
            </select>
        </div>

        {{-- Worker Selection --}}
        <div id="workerSection" class="mb-3" style="display:none;">
            <label class="form-label fw-600" style="font-size:.82rem;">Select Worker *</label>
            <select name="employee_id" id="exp_employee" class="form-select">
                <option value="">Select worker</option>
                @foreach($employees as $emp)
                <option value="{{ $emp->id }}">{{ $emp->name }} — {{ ucfirst($emp->role) }}</option>
                @endforeach
            </select>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.82rem;">Amount (PKR) *</label>
                <input type="number" name="amount" class="form-control" placeholder="0.00" step="0.01" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.82rem;">Date *</label>
                <input type="date" name="expense_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.82rem;">Payment Method</label>
                <select name="payment_method" class="form-select">
                    <option value="cash">Cash</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="jazzcash">JazzCash</option>
                    <option value="easypaisa">EasyPaisa</option>
                    <option value="cheque">Cheque</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.82rem;">Receipt / Photo (optional)</label>
                <input type="file" name="receipt" class="form-control" accept="image/*,.pdf">
            </div>
            <div class="col-12">
                <label class="form-label fw-600" style="font-size:.82rem;">Description</label>
                <textarea name="description" class="form-control" rows="3" placeholder="e.g. Electricity bill for June, Salary advance, Fuel for delivery..."></textarea>
            </div>
        </div>

    </div>
</div>

<button type="submit" class="btn btn-crm w-100" style="padding:12px;">
    <i class="bi bi-check-circle-fill me-2"></i>Save Expense
</button>

</form>
</div>

<div class="col-lg-5">
    <div class="card" style="border-radius:14px;background:#fff7ed;border:1px solid #fed7aa;">
        <div class="card-body px-4 py-4">
            <i class="bi bi-info-circle" style="color:#ff8300;font-size:1.2rem;"></i>
            <div style="font-weight:700;margin-top:8px;margin-bottom:6px;">Tracking Expenses</div>
            <div style="font-size:.82rem;color:#64748b;line-height:1.7;">
                Office expenses ke liye category select karo (rent, utilities, etc). Worker payments ke liye us worker ka naam select karo jisko payment ki — yeh us employee ke total payments history mein add ho jayega.
            </div>
        </div>
    </div>
</div>
</div>

@endsection

@push('scripts')
<script>
function setType(type) {
    document.getElementById('exp_type').value = type;
    if (type === 'office_expense') {
        document.getElementById('officeSection').style.display = 'block';
        document.getElementById('workerSection').style.display = 'none';
        document.getElementById('btn-office').style.borderColor = '#ff8300';
        document.getElementById('btn-office').style.background = '#fff7ed';
        document.getElementById('btn-worker').style.borderColor = '#e2e8f0';
        document.getElementById('btn-worker').style.background = '#fff';
        document.getElementById('exp_employee').removeAttribute('required');
    } else {
        document.getElementById('officeSection').style.display = 'none';
        document.getElementById('workerSection').style.display = 'block';
        document.getElementById('btn-worker').style.borderColor = '#8b5cf6';
        document.getElementById('btn-worker').style.background = '#f5f3ff';
        document.getElementById('btn-office').style.borderColor = '#e2e8f0';
        document.getElementById('btn-office').style.background = '#fff';
        document.getElementById('exp_employee').setAttribute('required', 'required');
    }
}
</script>
@endpush
