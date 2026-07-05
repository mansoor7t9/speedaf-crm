@extends('layouts.app')
@section('title', 'Lead Import')
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-cloud-download-fill me-2" style="color:#ff8300;"></i>Lead Import</h1>
        <p class="page-subtitle">Sync leads from your Meta Ads Google Sheet directly into Queries</p>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
<div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="row g-3">
<div class="col-lg-7">

    {{-- Settings --}}
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;">
        <div class="card-header py-2 px-4" style="background:#fff7ed;">
            <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-gear-fill me-2" style="color:#ff8300;"></i>Google Sheet Connection</h6>
        </div>
        <div class="card-body px-4 py-4">
            <form action="{{ route('lead-import.settings') }}" method="POST">
                @csrf
                <label class="form-label fw-600" style="font-size:.82rem;">Published CSV Link</label>
                <input type="url" name="csv_url" class="form-control mb-2" placeholder="https://docs.google.com/spreadsheets/.../pub?output=csv" value="{{ $settings->csv_url ?? '' }}" required>
                <div style="font-size:.72rem;color:#94a3b8;margin-bottom:14px;">
                    Google Sheet mein: File → Share → Publish to web → format select karo "Comma-separated values (.csv)" → Publish → link yahan paste karo.
                </div>
                <button type="submit" class="btn btn-crm btn-sm">Save Link</button>
            </form>
        </div>
    </div>

    {{-- Sync --}}
    <div class="card" style="border-radius:14px;overflow:hidden;border:2px solid #ff8300;">
        <div class="card-header py-3 px-4" style="background:#ff8300;">
            <h6 class="mb-0 fw-700 text-white" style="font-size:.85rem;"><i class="bi bi-arrow-repeat me-2"></i>Sync Leads Now</h6>
        </div>
        <div class="card-body px-4 py-4 text-center">
            @if($settings ?? false)
            <div style="font-size:.8rem;color:#64748b;margin-bottom:16px;">
                @if($settings->last_synced_at)
                Last synced: <strong>{{ \Carbon\Carbon::parse($settings->last_synced_at)->diffForHumans() }}</strong>
                — {{ $settings->last_import_count }} leads imported last time
                @else
                Never synced yet.
                @endif
            </div>
            <form action="{{ route('lead-import.sync') }}" method="POST" onsubmit="return confirmSync()">
                @csrf
                <button type="submit" class="btn btn-crm" style="padding:12px 32px;font-weight:700;">
                    <i class="bi bi-cloud-download-fill me-2"></i>Sync New Leads
                </button>
            </form>
            <div style="font-size:.7rem;color:#cbd5e1;margin-top:10px;">
                Sirf naye leads (jo pehle import nahi hue) add honge — duplicates automatically skip ho jayenge.
            </div>
            @else
            <div style="color:#94a3b8;font-size:.85rem;">Pehle Google Sheet ka link save karo upar.</div>
            @endif
        </div>
    </div>

    @if($settings ?? false)
    <div class="card mt-3" style="border-radius:14px;overflow:hidden;">
        <div class="card-header py-2 px-4" style="background:#f8fafc;">
            <h6 class="mb-0 fw-600" style="font-size:.8rem;"><i class="bi bi-tools me-2" style="color:#94a3b8;"></i>One-Time Fix</h6>
        </div>
        <div class="card-body px-4 py-3">
            <div style="font-size:.75rem;color:#64748b;margin-bottom:12px;">
                Purani leads mein Weight/Company/Email missing hai? Yeh button sirf woh missing fields fill karega — existing data ko overwrite nahi karega, aur naye leads nahi banayega.
            </div>
            <form action="{{ route('lead-import.backfill') }}" method="POST" onsubmit="return confirm('Purani leads ka missing data fill karein?')">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-repeat me-1"></i>Backfill Missing Data (One-Time)
                </button>
            </form>
        </div>
    </div>
    @endif

</div>

<div class="col-lg-5">
    <div class="card" style="border-radius:14px;background:#f0f9ff;border:none;">
        <div class="card-body px-4 py-4">
            <div style="font-size:.65rem;color:#0369a1;font-weight:700;text-transform:uppercase;margin-bottom:10px;">How It Works</div>
            <ol style="font-size:.8rem;color:#334155;padding-left:18px;line-height:1.9;">
                <li>Meta lead ads apki Google Sheet mein automatically data bhejti hain</li>
                <li>Sheet ko "Publish to Web" karo CSV format mein</li>
                <li>Woh link yahan save karo (ek dafa ka kaam)</li>
                <li>Jab bhi naye leads aayein, "Sync Now" button dabao</li>
                <li>Naye leads apne aap <strong>Queries</strong> module mein aajayenge (Air/Sea auto-detect hoga "Preferred shipping method" se)</li>
            </ol>
        </div>
    </div>
</div>
</div>

@endsection

@push('scripts')
<script>
function confirmSync() {
    return confirm('Sync new leads from Google Sheet? This may take a few seconds.');
}
</script>
@endpush
