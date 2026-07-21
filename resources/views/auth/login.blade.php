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
    background: #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
}

.split-wrap {
    width: 100%;
    max-width: 1180px;
    min-height: 680px;
    background: #fff;
    border-radius: 28px;
    box-shadow: 0 30px 70px rgba(15,23,42,.14);
    display: flex;
    overflow: hidden;
}

/* ── LEFT: form ── */
.form-side {
    flex: 1 1 46%;
    padding: 56px 60px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    min-width: 0;
}
.logo-area { margin-bottom: 40px; }
.logo-img { max-height: 54px; max-width: 220px; object-fit: contain; }
.logo-ph {
    display: inline-flex; align-items: center; gap: 10px;
    font-size: 1.7rem; font-weight: 900; color: #ff8300; letter-spacing: -.5px;
}
.logo-ph i { font-size: 1.5rem; }
.logo-sub { font-size: .95rem; font-weight: 700; color: #ff8300; margin-top: -2px; margin-left: 44px; letter-spacing: .3px; }

.welcome { font-size: 1.9rem; font-weight: 800; color: #0f172a; letter-spacing: -.5px; }
.welcome span { color: #ff8300; }
.welcome-sub { font-size: .95rem; color: #64748b; margin-top: 10px; margin-bottom: 34px; max-width: 380px; line-height: 1.5; }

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
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    font-size: .92rem;
    font-family: inherit;
    outline: none;
    transition: border-color .15s, box-shadow .15s;
    background: #fff;
}
.form-control:focus { border-color: #ff8300; box-shadow: 0 0 0 4px rgba(255,131,0,.1); }
.toggle-eye { position: absolute; right: 16px; top: 50%; transform: translateY(-50%); color: #94a3b8; cursor: pointer; font-size: 1rem; background: none; border: none; padding: 0; }

.rr { display: flex; align-items: center; justify-content: space-between; margin: 4px 0 26px; }
.rr-left { display: flex; align-items: center; gap: 8px; }
.rr-left input[type=checkbox] { width: 18px; height: 18px; accent-color: #ff8300; cursor: pointer; }
.rr-left label { font-size: .85rem; color: #334155; cursor: pointer; }
.forgot-link { font-size: .85rem; color: #ff8300; font-weight: 600; text-decoration: none; background: none; border: none; cursor: pointer; }
.forgot-link:hover { text-decoration: underline; }

.btn-login {
    width: 100%;
    padding: 15px;
    background: #ff8300;
    color: #fff;
    border: none;
    border-radius: 12px;
    font-size: .96rem;
    font-weight: 700;
    cursor: pointer;
    display: flex; align-items: center; justify-content: center; gap: 8px;
    transition: background .15s, transform .1s;
}
.btn-login:hover { background: #e67600; }
.btn-login:active { transform: scale(.99); }

/* ── RIGHT: image panel ── */
.image-side {
    flex: 1 1 54%;
    position: relative;
    min-height: 100%;
    background-size: cover;
    background-position: center;
    display: flex;
    align-items: flex-end;
}
.image-side.has-photo { background-image: linear-gradient(0deg, rgba(0,0,0,.15), rgba(0,0,0,0) 40%), var(--bg-url); }
.image-side.fallback {
    background: linear-gradient(150deg, #ff9433 0%, #ff8300 35%, #e56900 70%, #c85800 100%);
    overflow: hidden;
}
.fallback-icon {
    position: absolute; color: rgba(255,255,255,.16); font-size: 15rem;
    top: 50%; left: 50%; transform: translate(-50%,-56%);
}
.image-caption {
    position: relative; z-index: 2; padding: 40px 44px; color: #fff;
}
.image-caption h3 { font-size: 1.3rem; font-weight: 800; margin-bottom: 6px; }
.image-caption p { font-size: .85rem; opacity: .9; max-width: 340px; line-height: 1.5; }

@media (max-width: 900px) {
    .split-wrap { flex-direction: column; min-height: auto; }
    .image-side { display: none; }
    .form-side { padding: 40px 28px; }
}
</style>
</head>
<body>

<div class="split-wrap">

    {{-- LEFT: form --}}
    <div class="form-side">
        <div class="logo-area">
            @if($branding['logo'] ?? null)
            <img src="{{ asset('storage/'.$branding['logo']) }}" class="logo-img" alt="Logo">
            @else
            <div class="logo-ph"><i class="bi bi-box-seam-fill"></i>Speedaf</div>
            <div class="logo-sub">express</div>
            @endif
        </div>

        <div class="welcome">
            @php $headline = $branding['headline'] ?? 'Welcome Back!'; @endphp
            @if(str_contains($headline, ' '))
                {{ substr($headline, 0, strrpos($headline, ' ')) }} <span>{{ substr($headline, strrpos($headline, ' ')+1) }}</span>
            @else
                <span>{{ $headline }}</span>
            @endif
        </div>
        <div class="welcome-sub">{{ $branding['subtext'] ?? 'Sign in to your account and continue managing your logistics operations.' }}</div>

        @if($errors->any())
        <div class="err"><i class="bi bi-exclamation-circle-fill me-2"></i>{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="form-group">
                <label class="form-label">Email address</label>
                <div class="iw">
                    <i class="bi bi-person ii"></i>
                    <input type="email" name="email" class="form-control" placeholder="Email address" value="{{ old('email') }}" required autofocus>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <div class="iw">
                    <i class="bi bi-lock ii"></i>
                    <input type="password" name="password" id="pwField" class="form-control" placeholder="Password" required style="padding-right:44px;">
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
        <div style="text-align:center;margin-top:24px;">
            <a href="{{ route('download-app') }}" style="font-size:.78rem;color:#94a3b8;text-decoration:none;">
                <i class="bi bi-android2 me-1"></i>Get the Android App
            </a>
        </div>
    </div>

    {{-- RIGHT: image --}}
    @if($branding['bg'] ?? null)
    <div class="image-side has-photo" style="--bg-url:url('{{ asset('storage/'.$branding['bg']) }}');">
        <div class="image-caption">
            <h3>Delivering Trust, On Time, Every Time</h3>
            <p>Fast, reliable air &amp; sea freight forwarding between China and Pakistan.</p>
        </div>
    </div>
    @else
    <div class="image-side fallback">
        <i class="bi bi-airplane-fill fallback-icon"></i>
        <div class="image-caption">
            <h3>Delivering Trust, On Time, Every Time</h3>
            <p>Fast, reliable air &amp; sea freight forwarding between China and Pakistan. Upload a background photo in Settings &rarr; Branding.</p>
        </div>
    </div>
    @endif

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
