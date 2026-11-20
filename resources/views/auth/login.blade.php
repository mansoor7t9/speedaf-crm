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
<link href="https://fonts.googleapis.com/css2?family=Comfortaa:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body {
    font-family: 'Comfortaa', sans-serif;
    min-height: 100vh;
    background: #f6f4ee;
    display: flex;
}

.login-wrap {
    width: 100%;
    min-height: 100vh;
    display: flex;
}

/* ── LEFT: dark brand panel ── */
.brand-panel {
    flex: 0 0 42%;
    max-width: 620px;
    background: #141410;
    color: #fff;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 56px 56px;
    position: relative;
    overflow: hidden;
}
.brand-panel::before {
    content: '';
    position: absolute;
    width: 480px; height: 480px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(255,106,0,.18) 0%, rgba(255,106,0,0) 70%);
    top: -160px; right: -160px;
    pointer-events: none;
}

.brand-logo { display: block; max-height: 46px; max-width: 220px; object-fit: contain; }
.brand-logo-ph {
    display: inline-flex; align-items: center; gap: 10px;
    font-size: 1.5rem; font-weight: 900; letter-spacing: -.5px;
}
.brand-logo-ph .mark {
    width: 40px; height: 40px; border-radius: 10px;
    background: #ff6a00; color: #141410;
    display: flex; align-items: center; justify-content: center;
    font-weight: 900; font-size: 1.1rem; flex-shrink: 0;
}

.brand-headline { font-size: 2.5rem; font-weight: 800; line-height: 1.12; letter-spacing: -1px; max-width: 460px; position: relative; z-index: 1; }
.brand-headline span { color: #ff8a3d; }
.brand-sub { font-size: 1rem; color: rgba(255,255,255,.62); line-height: 1.6; margin-top: 16px; max-width: 400px; position: relative; z-index: 1; }

.brand-stats { display: flex; gap: 40px; position: relative; z-index: 1; }
.brand-stat-value { font-size: 1.5rem; font-weight: 800; color: #fff; line-height: 1; }
.brand-stat-label { font-size: .74rem; color: rgba(255,255,255,.45); font-weight: 600; margin-top: 6px; }

/* ── RIGHT: form panel ── */
.form-panel {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 32px;
}
.login-card { width: 100%; max-width: 420px; }
.welcome { font-size: 1.85rem; font-weight: 800; color: #16150f; letter-spacing: -.5px; }
.welcome-sub { font-size: .9rem; color: #6b6a60; margin-top: 8px; margin-bottom: 28px; line-height: 1.5; }

.err {
    background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;
    border-radius: 10px; padding: 11px 14px; font-size: .84rem; margin-bottom: 20px;
    display: flex; align-items: center;
}

.form-group { margin-bottom: 18px; }
.form-label { font-size: .8rem; font-weight: 700; color: #334155; margin-bottom: 7px; display: block; }
.iw { position: relative; }
.ii { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 1rem; }
.form-control {
    width: 100%;
    padding: 14px 16px 14px 46px;
    border: 1.5px solid #e2ddd0;
    border-radius: 10px;
    font-size: .92rem;
    font-family: inherit;
    outline: none;
    transition: border-color .15s, box-shadow .15s;
    background: #fafaf6;
}
.form-control:focus { border-color: #ff6a00; box-shadow: 0 0 0 4px rgba(255,106,0,.1); background: #fff; }
.toggle-eye { position: absolute; right: 16px; top: 50%; transform: translateY(-50%); color: #94a3b8; cursor: pointer; font-size: 1rem; background: none; border: none; padding: 0; }

.rr { display: flex; align-items: center; justify-content: space-between; margin: 4px 0 26px; }
.rr-left { display: flex; align-items: center; gap: 8px; }
.rr-left input[type=checkbox] { width: 18px; height: 18px; accent-color: #ff6a00; cursor: pointer; }
.rr-left label { font-size: .85rem; color: #334155; cursor: pointer; }
.forgot-link { font-size: .85rem; color: #ff6a00; font-weight: 600; text-decoration: none; background: none; border: none; cursor: pointer; }
.forgot-link:hover { text-decoration: underline; }

.btn-login {
    width: 100%;
    padding: 15px;
    background: #ff6a00;
    color: #fff;
    border: none;
    border-radius: 10px;
    font-size: .95rem;
    font-weight: 700;
    cursor: pointer;
    display: flex; align-items: center; justify-content: center; gap: 8px;
    transition: background .15s, transform .1s;
}
.btn-login:hover { background: #cc5500; }
.btn-login:active { transform: scale(.99); }

.login-footer { text-align: center; margin-top: 28px; font-size: .76rem; color: #94a3b8; }

@media (max-width: 900px) {
    .brand-panel { display: none; }
    .form-panel { padding: 32px 20px; }
}
</style>
<style>
/* Comfortaa everywhere (headings, tables, inputs, buttons, tracking codes). Icons are drawn in
   ::before pseudo-elements, which this selector doesn't touch, so Bootstrap Icons keep working. */
body, body *:not(.bi) { font-family: 'Comfortaa', -apple-system, BlinkMacSystemFont, sans-serif !important; }
</style>
</head>
<body>

<div class="login-wrap">

    {{-- LEFT: brand panel --}}
    <div class="brand-panel">
        <div>
            @if($branding['logo'] ?? null)
            <img src="{{ asset('storage/'.$branding['logo']) }}" class="brand-logo" alt="Logo">
            @else
            <img src="{{ asset('images/branding/cple-logo.png') }}" class="brand-logo" alt="CPLE Logo">
            @endif
        </div>

        <div>
            @php $headline = $branding['headline'] ?? 'Ship China to Pakistan, seamlessly.'; @endphp
            <div class="brand-headline">
                @if(str_contains($headline, ' '))
                    {{ substr($headline, 0, strrpos($headline, ' ')) }} <span>{{ substr($headline, strrpos($headline, ' ')+1) }}</span>
                @else
                    <span>{{ $headline }}</span>
                @endif
            </div>
            <div class="brand-sub">{{ $branding['subtext'] ?? 'One CRM for air freight, sea freight, customs clearance and last-mile delivery — built for the CPLE team.' }}</div>
        </div>

        <div class="brand-stats">
            <div>
                <div class="brand-stat-value">{{ number_format($loginStats['orders_per_month'] ?? 0) }}</div>
                <div class="brand-stat-label">Orders / mo</div>
            </div>
            <div>
                <div class="brand-stat-value">99.2%</div>
                <div class="brand-stat-label">On-time rate</div>
            </div>
            <div>
                <div class="brand-stat-value">{{ number_format($loginStats['branches'] ?? 0) }}</div>
                <div class="brand-stat-label">Branches</div>
            </div>
        </div>
    </div>

    {{-- RIGHT: form panel --}}
    <div class="form-panel">
        <div class="login-card">
            <div class="welcome">Welcome back</div>
            <div class="welcome-sub">Sign in to your CPLE account to continue.</div>

            @if($errors->any())
            <div class="err"><i class="bi bi-exclamation-circle-fill me-2"></i>{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <div class="iw">
                        <i class="bi bi-person ii"></i>
                        <input type="email" name="email" class="form-control" placeholder="you@cple.pk" value="{{ old('email') }}" required autofocus>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="iw">
                        <i class="bi bi-lock ii"></i>
                        <input type="password" name="password" id="pwField" class="form-control" placeholder="••••••••••" required style="padding-right:44px;">
                        <button type="button" class="toggle-eye" onclick="togglePw()"><i class="bi bi-eye-slash" id="eyeIcon"></i></button>
                    </div>
                </div>
                <div class="rr">
                    <div class="rr-left">
                        <input type="checkbox" name="remember" id="rem" checked {{ old('remember') ? 'checked' : '' }}>
                        <label for="rem">Remember me</label>
                    </div>
                    <button type="button" class="forgot-link" onclick="alert('Please contact your system administrator to reset your password.')">Forgot password?</button>
                </div>
                <button type="submit" class="btn-login">Sign In <i class="bi bi-arrow-right"></i></button>
            </form>

            <div class="login-footer">© {{ now()->year }} CPLE Logistics. All rights reserved.</div>
        </div>
    </div>

</div>

<script>
function togglePw() {
    const f = document.getElementById('pwField');
    const i = document.getElementById('eyeIcon');
    if (f.type === 'password') { f.type = 'text'; i.className = 'bi bi-eye'; }
    else { f.type = 'password'; i.className = 'bi bi-eye-slash'; }
}
</script>

</body>
</html>
