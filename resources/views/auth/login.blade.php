<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign In — Speedaf CRM</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body {
    font-family: 'Inter', sans-serif;
    min-height: 100vh;
    background: linear-gradient(145deg, #ff8300 0%, #ff9d33 30%, #e67600 60%, #cc5500 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

/* ── Floating Icons ── */
.float-icon {
    position: absolute;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: rgba(255,255,255,.12);
    border: 1.5px solid rgba(255,255,255,.2);
    backdrop-filter: blur(4px);
    color: rgba(255,255,255,.85);
    animation: floatUp linear infinite;
    z-index: 1;
}
.float-icon i { line-height: 1; }

/* Each icon unique size, position, speed */
.fi-1  { width:52px;height:52px; left:3%;   bottom:-60px;  font-size:1.4rem; animation-duration:5s;  animation-delay:0s;   }
.fi-2  { width:40px;height:40px; left:8%;   bottom:-50px;  font-size:1.1rem; animation-duration:7s;  animation-delay:1s;   }
.fi-3  { width:64px;height:64px; left:14%;  bottom:-70px;  font-size:1.6rem; animation-duration:4s;  animation-delay:2s;   }
.fi-4  { width:44px;height:44px; left:20%;  bottom:-55px;  font-size:1.2rem; animation-duration:6s;  animation-delay:0.5s; }
.fi-5  { width:56px;height:56px; left:27%;  bottom:-65px;  font-size:1.4rem; animation-duration:5.5s;animation-delay:1.5s; }
.fi-6  { width:36px;height:36px; left:33%;  bottom:-45px;  font-size:1rem;   animation-duration:4.5s;animation-delay:3s;   }
.fi-7  { width:70px;height:70px; left:40%;  bottom:-80px;  font-size:1.8rem; animation-duration:6.5s;animation-delay:0.8s; }
.fi-8  { width:48px;height:48px; left:47%;  bottom:-58px;  font-size:1.3rem; animation-duration:5s;  animation-delay:2.5s; }
.fi-9  { width:42px;height:42px; left:54%;  bottom:-52px;  font-size:1.1rem; animation-duration:4s;  animation-delay:1.2s; }
.fi-10 { width:60px;height:60px; left:61%;  bottom:-70px;  font-size:1.5rem; animation-duration:7s;  animation-delay:0.3s; }
.fi-11 { width:38px;height:38px; left:67%;  bottom:-48px;  font-size:1rem;   animation-duration:4.8s;animation-delay:2.2s; }
.fi-12 { width:54px;height:54px; left:73%;  bottom:-64px;  font-size:1.4rem; animation-duration:5.2s;animation-delay:1.8s; }
.fi-13 { width:46px;height:46px; left:79%;  bottom:-56px;  font-size:1.2rem; animation-duration:6s;  animation-delay:0.6s; }
.fi-14 { width:66px;height:66px; left:85%;  bottom:-76px;  font-size:1.7rem; animation-duration:4.3s;animation-delay:3.5s; }
.fi-15 { width:40px;height:40px; left:91%;  bottom:-50px;  font-size:1.1rem; animation-duration:5.8s;animation-delay:1.4s; }
.fi-16 { width:50px;height:50px; left:96%;  bottom:-60px;  font-size:1.3rem; animation-duration:4.6s;animation-delay:2.8s; }
.fi-17 { width:58px;height:58px; left:5%;   bottom:-68px;  font-size:1.5rem; animation-duration:6.2s;animation-delay:4s;   }
.fi-18 { width:44px;height:44px; left:25%;  bottom:-54px;  font-size:1.2rem; animation-duration:5.4s;animation-delay:3.2s; }
.fi-19 { width:62px;height:62px; left:50%;  bottom:-72px;  font-size:1.6rem; animation-duration:4.2s;animation-delay:0.9s; }
.fi-20 { width:48px;height:48px; left:70%;  bottom:-58px;  font-size:1.3rem; animation-duration:7.2s;animation-delay:2.4s; }
.fi-21 { width:36px;height:36px; left:88%;  bottom:-46px;  font-size:1rem;   animation-duration:3.8s;animation-delay:1.6s; }
.fi-22 { width:72px;height:72px; left:16%;  bottom:-82px;  font-size:1.9rem; animation-duration:5.6s;animation-delay:0.2s; }
.fi-23 { width:42px;height:42px; left:44%;  bottom:-52px;  font-size:1.1rem; animation-duration:6.4s;animation-delay:4.5s; }
.fi-24 { width:56px;height:56px; left:63%;  bottom:-66px;  font-size:1.4rem; animation-duration:4.9s;animation-delay:3.8s; }
.fi-25 { width:68px;height:68px; left:80%;  bottom:-78px;  font-size:1.7rem; animation-duration:5.1s;animation-delay:1.1s; }

@keyframes floatUp {
    0%   { transform:translateY(0) rotate(0deg) scale(1);   opacity:0; }
    10%  { opacity:.9; }
    90%  { opacity:.6; }
    100% { transform:translateY(-110vh) rotate(720deg) scale(.8); opacity:0; }
}

/* ── Background orbs ── */
.orb {
    position:absolute;
    border-radius:50%;
    filter:blur(60px);
    z-index:0;
}
.orb-1 { width:500px;height:500px;background:rgba(255,255,255,.08);top:-200px;right:-100px; }
.orb-2 { width:400px;height:400px;background:rgba(0,0,0,.08);bottom:-150px;left:-100px; }
.orb-3 { width:300px;height:300px;background:rgba(255,200,100,.1);top:30%;left:5%; }

/* ── Card ── */
.login-card {
    background: rgba(255,255,255,.97);
    border-radius: 24px;
    padding: 40px 36px;
    width: 100%;
    max-width: 420px;
    position: relative;
    z-index: 10;
    box-shadow: 0 32px 80px rgba(0,0,0,.2), 0 0 0 1px rgba(255,255,255,.6);
}

/* Logo */
.logo-area { text-align:center; margin-bottom:24px; }
.logo-img { height:52px;width:auto;object-fit:contain;margin-bottom:8px; }
.logo-placeholder {
    width:64px;height:64px;background:linear-gradient(135deg,#ff8300,#ffb347);
    border-radius:18px;display:flex;align-items:center;justify-content:center;
    margin:0 auto 10px;box-shadow:0 8px 24px rgba(255,131,0,.35);
}
.logo-placeholder i { font-size:1.8rem;color:#fff; }
.tagline { font-size:.75rem;color:#94a3b8;font-weight:600;letter-spacing:1px;text-transform:uppercase; }

.divider { height:1px;background:linear-gradient(90deg,transparent,#e2e8f0,transparent);margin:20px 0; }

.welcome-text { font-size:1.55rem;font-weight:800;color:#0f172a;text-align:center;margin-bottom:4px;letter-spacing:-.3px; }
.welcome-sub  { font-size:.82rem;color:#94a3b8;text-align:center;margin-bottom:24px; }

/* Form */
.form-group { margin-bottom:14px; }
.form-label  { font-size:.78rem;font-weight:600;color:#475569;display:block;margin-bottom:5px; }
.input-wrap  { position:relative; }
.input-icon  { position:absolute;left:13px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.88rem; }
.form-control {
    width:100%;padding:12px 14px 12px 38px;
    border:1.5px solid #e2e8f0;border-radius:10px;
    font-size:.88rem;font-family:'Inter',sans-serif;
    color:#0f172a;outline:none;background:#fafafa;
    transition:all .15s;
}
.form-control:focus { border-color:#ff8300;background:#fff;box-shadow:0 0 0 3px rgba(255,131,0,.1); }

.remember-row { display:flex;align-items:center;gap:8px;margin-bottom:18px; }
.remember-row input { width:15px;height:15px;accent-color:#ff8300;cursor:pointer; }
.remember-row label { font-size:.78rem;color:#64748b;cursor:pointer; }

.btn-login {
    width:100%;padding:13px;
    background:linear-gradient(135deg,#ff8300,#e67600);
    color:#fff;border:none;border-radius:10px;
    font-size:.92rem;font-weight:700;font-family:'Inter',sans-serif;
    cursor:pointer;transition:all .2s;
    box-shadow:0 4px 16px rgba(255,131,0,.45);
    letter-spacing:.3px;
}
.btn-login:hover { background:linear-gradient(135deg,#e67600,#cc5500);box-shadow:0 6px 22px rgba(255,131,0,.55);transform:translateY(-1px); }
.btn-login:active { transform:translateY(0); }

.error-msg { background:#fff1f2;border:1px solid #fecdd3;border-radius:8px;padding:10px 14px;font-size:.8rem;color:#dc2626;margin-bottom:14px; }
</style>
</head>
<body>

{{-- Background orbs --}}
<div class="orb orb-1"></div>
<div class="orb orb-2"></div>
<div class="orb orb-3"></div>

{{-- 25 Floating Icons: airplane, ship, truck, box, package --}}
<div class="float-icon fi-1"><i class="bi bi-airplane-fill"></i></div>
<div class="float-icon fi-2"><i class="bi bi-truck-front-fill"></i></div>
<div class="float-icon fi-3"><i class="bi bi-box-seam-fill"></i></div>
<div class="float-icon fi-4"><i class="bi bi-ship-fill"></i></div>
<div class="float-icon fi-5"><i class="bi bi-airplane-fill"></i></div>
<div class="float-icon fi-6"><i class="bi bi-box2-fill"></i></div>
<div class="float-icon fi-7"><i class="bi bi-truck-fill"></i></div>
<div class="float-icon fi-8"><i class="bi bi-ship-fill"></i></div>
<div class="float-icon fi-9"><i class="bi bi-airplane-fill"></i></div>
<div class="float-icon fi-10"><i class="bi bi-box-seam-fill"></i></div>
<div class="float-icon fi-11"><i class="bi bi-truck-front-fill"></i></div>
<div class="float-icon fi-12"><i class="bi bi-airplane-fill"></i></div>
<div class="float-icon fi-13"><i class="bi bi-ship-fill"></i></div>
<div class="float-icon fi-14"><i class="bi bi-box2-fill"></i></div>
<div class="float-icon fi-15"><i class="bi bi-truck-fill"></i></div>
<div class="float-icon fi-16"><i class="bi bi-airplane-fill"></i></div>
<div class="float-icon fi-17"><i class="bi bi-box-seam-fill"></i></div>
<div class="float-icon fi-18"><i class="bi bi-ship-fill"></i></div>
<div class="float-icon fi-19"><i class="bi bi-truck-front-fill"></i></div>
<div class="float-icon fi-20"><i class="bi bi-airplane-fill"></i></div>
<div class="float-icon fi-21"><i class="bi bi-box2-fill"></i></div>
<div class="float-icon fi-22"><i class="bi bi-ship-fill"></i></div>
<div class="float-icon fi-23"><i class="bi bi-truck-fill"></i></div>
<div class="float-icon fi-24"><i class="bi bi-airplane-fill"></i></div>
<div class="float-icon fi-25"><i class="bi bi-box-seam-fill"></i></div>

{{-- Login Card --}}
<div class="login-card">

    <div class="logo-area">
        @php try { $appSettings = \App\Models\InvoiceSetting::getSettings(); } catch(\Exception $e) { $appSettings = null; } @endphp
        @if($appSettings?->logo_path)
        <img src="{{ asset('storage/'.$appSettings->logo_path) }}" class="logo-img" alt="Speedaf Logo">
        @else
        <div class="logo-placeholder">
            <i class="bi bi-box-seam-fill"></i>
        </div>
        @endif
        <div class="tagline">Enjoy The Speed</div>
    </div>

    <div class="divider"></div>

    <div class="welcome-text">Welcome Back</div>
    <div class="welcome-sub">Sign in to your account to continue</div>

    @if($errors->any())
    <div class="error-msg"><i class="bi bi-exclamation-circle-fill me-1"></i>{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="form-group">
            <label class="form-label">Email Address</label>
            <div class="input-wrap">
                <i class="bi bi-envelope input-icon"></i>
                <input type="email" name="email" class="form-control" placeholder="your@email.com" value="{{ old('email') }}" required autofocus>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Password</label>
            <div class="input-wrap">
                <i class="bi bi-lock input-icon"></i>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
        </div>
        <div class="remember-row">
            <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
            <label for="remember">Keep me signed in</label>
        </div>
        <button type="submit" class="btn-login">
            Sign In &nbsp;<i class="bi bi-arrow-right-circle-fill"></i>
        </button>
    </form>

</div>
</body>
</html>
