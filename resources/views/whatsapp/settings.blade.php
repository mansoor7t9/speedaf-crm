@extends('layouts.app')
@section('title', 'WhatsApp Settings')
@section('content')

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-gear-fill me-2" style="color:#25d366;"></i>WhatsApp Settings</h1>
        <p class="page-subtitle mb-0">Configure how the shared WhatsApp inbox behaves</p>
    </div>
    <a href="{{ route('whatsapp.index') }}" class="btn btn-sm" style="background:#fff;border:1px solid #e2e8f0;border-radius:9px;font-weight:700;font-size:.78rem;"><i class="bi bi-arrow-left me-1"></i>Back to Inbox</a>
</div>

<div class="card" style="border-radius:14px;padding:24px;max-width:600px;">
    <form method="POST" action="{{ route('whatsapp.settings.update') }}">
        @csrf
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <div style="font-size:.9rem;font-weight:800;color:#0f172a;">Auto-Assign New Conversations</div>
                <div style="font-size:.78rem;color:#64748b;margin-top:4px;max-width:420px;">
                    When a customer messages for the first time, automatically assign the conversation to the next agent in a round-robin rotation
                    (cycles through Admins and anyone with Customer Service ticket permissions). If turned off, new conversations stay Unassigned until a team member picks them up.
                </div>
            </div>
            <div class="form-check form-switch flex-shrink-0 ms-3">
                <input class="form-check-input" type="checkbox" name="auto_assign" id="autoAssign" style="width:44px;height:24px;" {{ $autoAssign ? 'checked' : '' }}>
            </div>
        </div>
        <button type="submit" class="btn btn-sm mt-4" style="background:#25d366;color:#fff;border-radius:9px;font-weight:700;font-size:.8rem;padding:10px 24px;"><i class="bi bi-check-lg me-1"></i>Save Settings</button>
    </form>
</div>

@endsection
