<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="Speedaf">
<meta name="mobile-web-app-capable" content="yes">
<link rel="manifest" href="/manifest.json">
<title>Sign In — Speedaf CRM</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body {
    font-family: 'Inter', sans-serif;
    min-height: 100vh;
    background: linear-gradient(145deg, #ff8300 0%, #ff9d33 25%, #e67600 60%, #cc5500 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

/* ── Floating Icons ── */
.fi {
    position: absolute;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: rgba(255,255,255,.1);
    border: 1px solid rgba(255,255,255,.18);
    color: rgba(255,255,255,.9);
    animation: floatUp linear infinite;
    z-index: 1;
}

@keyframes floatUp {
    0%   { transform: translateY(0) rotate(0deg);   opacity: 0; }
    8%   { opacity: .85; }
    92%  { opacity: .7; }
    100% { transform: translateY(-110vh) rotate(720deg); opacity: 0; }
}

/* orbs */
.orb { position:absolute; border-radius:50%; filter:blur(70px); z-index:0; }
.orb-1 { width:500px;height:500px;background:rgba(255,255,255,.07);top:-180px;right:-100px; }
.orb-2 { width:400px;height:400px;background:rgba(0,0,0,.08);bottom:-130px;left:-80px; }

/* Card */
.login-card {
    background: rgba(255,255,255,.97);
    border-radius: 24px;
    padding: 38px 34px;
    width: 100%;
    max-width: 410px;
    position: relative;
    z-index: 10;
    box-shadow: 0 32px 80px rgba(0,0,0,.22);
}
.logo-area { text-align:center; margin-bottom:20px; }
.logo-img { height:50px;width:auto;object-fit:contain;margin-bottom:8px; }
.logo-ph { width:62px;height:62px;background:linear-gradient(135deg,#ff8300,#ffb347);border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 8px;box-shadow:0 8px 24px rgba(255,131,0,.35); }
.logo-ph i { font-size:1.7rem;color:#fff; }
.tagline { font-size:.72rem;color:#94a3b8;font-weight:600;letter-spacing:1.5px;text-transform:uppercase; }
.divider { height:1px;background:linear-gradient(90deg,transparent,#e2e8f0,transparent);margin:18px 0; }
.welcome { font-size:1.5rem;font-weight:800;color:#0f172a;text-align:center;margin-bottom:3px;letter-spacing:-.3px; }
.welcome-sub { font-size:.82rem;color:#94a3b8;text-align:center;margin-bottom:22px; }
.form-group { margin-bottom:13px; }
.form-label { font-size:.78rem;font-weight:600;color:#475569;display:block;margin-bottom:5px; }
.iw { position:relative; }
.ii { position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.85rem; }
.form-control { width:100%;padding:11px 13px 11px 36px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:.88rem;font-family:'Inter',sans-serif;color:#0f172a;outline:none;background:#fafafa;transition:all .15s; }
.form-control:focus { border-color:#ff8300;background:#fff;box-shadow:0 0 0 3px rgba(255,131,0,.1); }
.rr { display:flex;align-items:center;gap:8px;margin-bottom:16px; }
.rr input { width:15px;height:15px;accent-color:#ff8300;cursor:pointer; }
.rr label { font-size:.78rem;color:#64748b;cursor:pointer; }
.btn-login { width:100%;padding:13px;background:linear-gradient(135deg,#ff8300,#e67600);color:#fff;border:none;border-radius:10px;font-size:.92rem;font-weight:700;font-family:'Inter',sans-serif;cursor:pointer;transition:all .2s;box-shadow:0 4px 16px rgba(255,131,0,.45); }
.btn-login:hover { transform:translateY(-1px);box-shadow:0 6px 22px rgba(255,131,0,.55); }
.err { background:#fff1f2;border:1px solid #fecdd3;border-radius:8px;padding:9px 13px;font-size:.8rem;color:#dc2626;margin-bottom:13px; }

/* ── Mobile Optimized ── */
@media (max-width: 480px) {
    .login-card {
        padding: 32px 22px;
        margin: 12px;
        border-radius: 20px;
        max-width: 100%;
    }
    body {
        align-items: flex-start;
        padding-top: 30px;
        min-height: 100vh;
    }
    .welcome { font-size: 1.3rem; }
    .logo-ph { width:54px;height:54px; }
    .logo-ph i { font-size:1.4rem; }
    /* Fewer icons on mobile for performance */
    .fi:nth-child(n+51) { display: none; }
}
@media (max-width: 360px) {
    .login-card { padding: 28px 18px; margin: 8px; }
    .fi:nth-child(n+31) { display: none; }
}
</style>
</head>
<body>

<div class="orb orb-1"></div>
<div class="orb orb-2"></div>

<script>
// Generate 100 floating icons dynamically
const icons = [
    'bi-airplane-fill','bi-airplane-fill','bi-airplane-fill',
    'bi-ship-fill','bi-ship-fill','bi-ship-fill',
    'bi-truck-fill','bi-truck-fill','bi-truck-fill',
    'bi-truck-front-fill','bi-truck-front-fill',
    'bi-box-seam-fill','bi-box-seam-fill','bi-box-seam-fill',
    'bi-box2-fill','bi-box2-fill',
    'bi-box-fill','bi-box-fill',
    'bi-archive-fill',
    'bi-cart-fill','bi-cart3',
    'bi-globe','bi-globe2',
    'bi-map-fill',
    'bi-geo-alt-fill',
    'bi-pin-map-fill',
    'bi-signpost-fill','bi-signpost-2-fill',
    'bi-building-fill',
    'bi-hospital-fill',
    'bi-house-fill',
    'bi-telephone-fill',
    'bi-bag-fill','bi-bag-check-fill',
    'bi-handbag-fill',
    'bi-briefcase-fill',
    'bi-suitcase-fill','bi-suitcase-lg-fill',
    'bi-luggage-fill',
    'bi-send-fill',
    'bi-arrow-up-circle-fill',
    'bi-chevron-up',
    'bi-chevron-double-up',
    'bi-currency-dollar',
    'bi-cash-coin',
    'bi-receipt',
    'bi-clipboard-check-fill',
    'bi-file-earmark-fill',
    'bi-file-text-fill',
    'bi-upc-scan',
    'bi-qr-code',
    'bi-barcode',
    'bi-speedometer2',
    'bi-lightning-fill',
    'bi-lightning-charge-fill',
    'bi-wind',
    'bi-stars',
    'bi-star-fill',
];

document.addEventListener('DOMContentLoaded', function() {
    for (let i = 0; i < 100; i++) {
        const icon = icons[i % icons.length];
        const size = Math.random() * 32 + 28; // 28-60px
        const left = Math.random() * 98;
        const delay = Math.random() * 6;
        const duration = Math.random() * 3 + 2.5; // 2.5-5.5s (fast!)
        const opacity = Math.random() * 0.4 + 0.5;

        const el = document.createElement('div');
        el.className = 'fi';
        el.style.cssText = `
            width:${size}px;height:${size}px;
            left:${left}%;bottom:-${size}px;
            font-size:${size * 0.45}px;
            animation-duration:${duration}s;
            animation-delay:${delay}s;
            opacity:${opacity};
        `;
        el.innerHTML = `<i class="bi ${icon}"></i>`;
        document.body.insertBefore(el, document.querySelector('.login-card'));
    }
});
</script>

<div class="login-card">
    <div class="logo-area">
        @php try { $s = \App\Models\InvoiceSetting::getSettings(); } catch(\Exception $e) { $s = null; } @endphp
        @if($s?->logo_path)
        <img src="{{ asset('storage/'.$s->logo_path) }}" class="logo-img" alt="Speedaf">
        @else
        <div class="logo-ph"><i class="bi bi-box-seam-fill"></i></div>
        @endif
        <div class="tagline">Enjoy The Speed</div>
    </div>

    <div class="divider"></div>

    <div class="welcome">Welcome Back</div>
    <div class="welcome-sub">Sign in to your account to continue</div>

    @if($errors->any())
    <div class="err"><i class="bi bi-exclamation-circle-fill me-1"></i>{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="form-group">
            <label class="form-label">Email Address</label>
            <div class="iw">
                <i class="bi bi-envelope ii"></i>
                <input type="email" name="email" class="form-control" placeholder="your@email.com" value="{{ old('email') }}" required autofocus>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Password</label>
            <div class="iw">
                <i class="bi bi-lock ii"></i>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
        </div>
        <div class="rr">
            <input type="checkbox" name="remember" id="rem" {{ old('remember') ? 'checked' : '' }}>
            <label for="rem">Keep me signed in</label>
        </div>
        <button type="submit" class="btn-login">
            Sign In &nbsp;<i class="bi bi-arrow-right-circle-fill"></i>
        </button>
    </form>
</div>

</body>
</html>
