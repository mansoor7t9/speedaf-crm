@extends('layouts.app')
@section('title','New Support Ticket')
@section('content')

<div class="page-header">
    <div><h1 class="page-title">🎫 New Support Ticket</h1><p class="page-subtitle">Submit a query, complaint or request</p></div>
    <a href="{{ route('crm-tickets.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<div class="row justify-content-center">
<div class="col-lg-8">
<form action="{{ route('crm-tickets.store') }}" method="POST">
@csrf
<div class="card">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Ticket Details</h6></div>
    <div class="card-body px-4 py-4">
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label fw-600">Subject <span class="text-danger">*</span></label>
                <input type="text" name="subject" class="form-control" placeholder="Brief description of your issue..." required value="{{ old('subject') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600">Category <span class="text-danger">*</span></label>
                <select name="category" class="form-select" required>
                    <option value="">— Select Category —</option>
                    <option value="order_issue" {{ old('category')==='order_issue'?'selected':'' }}>📦 Order Issue</option>
                    <option value="shipment_query" {{ old('category')==='shipment_query'?'selected':'' }}>🚢 Shipment Query</option>
                    <option value="invoice_dispute" {{ old('category')==='invoice_dispute'?'selected':'' }}>🧾 Invoice Dispute</option>
                    <option value="customer_complaint" {{ old('category')==='customer_complaint'?'selected':'' }}>👤 Customer Complaint</option>
                    <option value="system_issue" {{ old('category')==='system_issue'?'selected':'' }}>💻 System Issue</option>
                    <option value="other" {{ old('category')==='other'?'selected':'' }}>❓ Other</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600">Priority <span class="text-danger">*</span></label>
                <select name="priority" class="form-select" required>
                    <option value="low" {{ old('priority')==='low'?'selected':'' }}>🟢 Low</option>
                    <option value="medium" {{ old('priority')==='medium'?'selected':'' }} selected>🟡 Medium</option>
                    <option value="high" {{ old('priority')==='high'?'selected':'' }}>🟠 High</option>
                    <option value="urgent" {{ old('priority')==='urgent'?'selected':'' }}>🔴 Urgent</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600">Channel</label>
                <select name="channel" class="form-select">
                    <option value="whatsapp" {{ old('channel')==='whatsapp'?'selected':'' }}>💬 WhatsApp</option>
                    <option value="email" {{ old('channel')==='email'?'selected':'' }}>📧 Email</option>
                    <option value="phone" {{ old('channel')==='phone'?'selected':'' }}>📞 Phone</option>
                    <option value="chat" {{ old('channel')==='chat'?'selected':'' }}>💻 Live Chat</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600">Related Order (optional)</label>
                <select name="order_id" class="form-select select2">
                    <option value="">— None —</option>
                    @foreach($orders as $o)
                    <option value="{{ $o->id }}" {{ old('order_id')==$o->id?'selected':'' }}>{{ $o->order_number }} — {{ $o->customer->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600">Related Customer (optional)</label>
                <select name="customer_id" class="form-select select2">
                    <option value="">— None —</option>
                    @foreach($customers as $c)
                    <option value="{{ $c->id }}" {{ old('customer_id')==$c->id?'selected':'' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12">
                <label class="form-label fw-600">Description <span class="text-danger">*</span></label>
                <textarea name="description" class="form-control" rows="5"
                          placeholder="Describe your issue in detail. Include any relevant information such as order numbers, dates, amounts, etc."
                          required>{{ old('description') }}</textarea>
            </div>
        </div>
    </div>
    <div class="card-footer bg-white border-top px-4 py-3 d-flex gap-2 justify-content-end">
        <a href="{{ route('crm-tickets.index') }}" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-crm"><i class="bi bi-send me-1"></i>Submit Ticket</button>
    </div>
</div>
</form>
</div>
</div>
@endsection
