{{-- resources/views/reports/index.blade.php --}}
@extends('layouts.app')
@section('title','Reports')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">Reports</h1><p class="page-subtitle">Business intelligence & analytics</p></div>
</div>
<div class="row g-4">
    <div class="col-md-4">
        <div class="card h-100" style="border:2px solid transparent;transition:.2s;" onmouseover="this.style.borderColor='var(--crm-primary)'" onmouseout="this.style.borderColor='transparent'">
            <div class="card-body px-4 py-4 text-center">
                <div style="width:60px;height:60px;border-radius:16px;background:rgba(26,86,219,.1);color:var(--crm-primary);display:flex;align-items:center;justify-content:center;font-size:1.6rem;margin:0 auto 16px;">📋</div>
                <h5 class="fw-600 mb-2">Daily Report</h5>
                <p style="font-size:.85rem;color:var(--crm-muted);">Today's customers, inquiries, quotations and shipments summary.</p>
                <div class="d-flex gap-2 justify-content-center mt-3">
                    <a href="{{ route('reports.daily') }}" class="btn btn-crm btn-sm">View Report</a>
                    <a href="{{ route('reports.pdf') }}?period=daily" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf me-1"></i>PDF</a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100" style="border:2px solid transparent;transition:.2s;" onmouseover="this.style.borderColor='var(--crm-primary)'" onmouseout="this.style.borderColor='transparent'">
            <div class="card-body px-4 py-4 text-center">
                <div style="width:60px;height:60px;border-radius:16px;background:rgba(245,158,11,.1);color:#f59e0b;display:flex;align-items:center;justify-content:center;font-size:1.6rem;margin:0 auto 16px;">📅</div>
                <h5 class="fw-600 mb-2">Weekly Report</h5>
                <p style="font-size:.85rem;color:var(--crm-muted);">This week's performance overview with conversion metrics.</p>
                <div class="d-flex gap-2 justify-content-center mt-3">
                    <a href="{{ route('reports.weekly') }}" class="btn btn-crm btn-sm">View Report</a>
                    <a href="{{ route('reports.pdf') }}?period=weekly" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf me-1"></i>PDF</a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100" style="border:2px solid transparent;transition:.2s;" onmouseover="this.style.borderColor='var(--crm-primary)'" onmouseout="this.style.borderColor='transparent'">
            <div class="card-body px-4 py-4 text-center">
                <div style="width:60px;height:60px;border-radius:16px;background:rgba(16,185,129,.1);color:#10b981;display:flex;align-items:center;justify-content:center;font-size:1.6rem;margin:0 auto 16px;">📊</div>
                <h5 class="fw-600 mb-2">Monthly Report</h5>
                <p style="font-size:.85rem;color:var(--crm-muted);">Complete monthly breakdown with revenue and shipment stats.</p>
                <div class="d-flex gap-2 justify-content-center mt-3">
                    <a href="{{ route('reports.monthly') }}" class="btn btn-crm btn-sm">View Report</a>
                    <a href="{{ route('reports.pdf') }}?period=monthly" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf me-1"></i>PDF</a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100" style="border:2px solid transparent;transition:.2s;" onmouseover="this.style.borderColor='var(--crm-primary)'" onmouseout="this.style.borderColor='transparent'">
            <div class="card-body px-4 py-4 text-center">
                <div style="width:60px;height:60px;border-radius:16px;background:rgba(139,92,246,.1);color:#8b5cf6;display:flex;align-items:center;justify-content:center;font-size:1.6rem;margin:0 auto 16px;">👥</div>
                <h5 class="fw-600 mb-2">Employee Performance</h5>
                <p style="font-size:.85rem;color:var(--crm-muted);">Compare employee KPIs — conversion rates, customers handled, shipments managed.</p>
                <a href="{{ route('reports.employee') }}" class="btn btn-crm btn-sm mt-3">View Report</a>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100" style="border:2px solid transparent;transition:.2s;" onmouseover="this.style.borderColor='var(--crm-primary)'" onmouseout="this.style.borderColor='transparent'">
            <div class="card-body px-4 py-4 text-center">
                <div style="width:60px;height:60px;border-radius:16px;background:rgba(14,165,233,.1);color:var(--crm-secondary);display:flex;align-items:center;justify-content:center;font-size:1.6rem;margin:0 auto 16px;">📤</div>
                <h5 class="fw-600 mb-2">Export Data</h5>
                <p style="font-size:.85rem;color:var(--crm-muted);">Export your CRM data as PDF reports for any date range.</p>
                <div class="d-flex gap-2 justify-content-center mt-3">
                    <a href="{{ route('reports.pdf') }}?period=monthly" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf me-1"></i>Monthly PDF</a>
                    <a href="{{ route('reports.pdf') }}?period=weekly" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf me-1"></i>Weekly PDF</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
