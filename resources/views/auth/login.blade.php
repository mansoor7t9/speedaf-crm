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
    background: #ff8300;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

/* Animated bubbles */
.bubble {
    position: absolute;
    border-radius: 50%;
    background: rgba(255,255,255,.08);
    animation: float linear infinite;
}
.bubble:nth-child(1)  { width:80px;  height:80px;  left:10%; bottom:-80px;  animation-duration:8s;  animation-delay:0s;   }
.bubble:nth-child(2)  { width:120px; height:120px; left:20%; bottom:-120px; animation-duration:12s; animation-delay:2s;   }
.bubble:nth-child(3)  { width:50px;  height:50px;  left:35%; bottom:-50px;  animation-duration:7s;  animation-delay:4s;   }
.bubble:nth-child(4)  { width:90px;  height:90px;  left:50%; bottom:-90px;  animation-duration:10s; animation-delay:1s;   }
.bubble:nth-child(5)  { width:60px;  height:60px;  left:65%; bottom:-60px;  animation-duration:9s;  animation-delay:3s;   }
.bubble:nth-child(6)  { width:140px; height:140px; left:75%; bottom:-140px; animation-duration:14s; animation-delay:0.5s; }
.bubble:nth-child(7)  { width:70px;  height:70px;  left:85%; bottom:-70px;  animation-duration:11s; animation-delay:2.5s; }
.bubble:nth-child(8)  { width:100px; height:100px; left:5%;  bottom:-100px; animation-duration:13s; animation-delay:1.5s; }
.bubble:nth-child(9)  { width:45px;  height:45px;  left:90%; bottom:-45px;  animation-duration:6s;  animation-delay:3.5s; }
.bubble:nth-child(10) { width:160px; height:160px; left:45%; bottom:-160px; animation-duration:15s; animation-delay:1s;   }

/* Large decorative circles */
.deco-circle {
    position: absolute;
    border-radius: 50%;
    background: rgba(255,255,255,.06);
}
.deco-1 { width:400px; height:400px; top:-150px; right:-100px; }
.deco-2 { width:300px; height:300px; bottom:-100px; left:-80px; }
.deco-3 { width:200px; height:200px; top:40%; left:-60px; background:rgba(255,255,255,.04); }

@keyframes float {
    0%   { transform: translateY(0) rotate(0deg);   opacity:.08; }
    50%  { opacity:.15; }
    100% { transform: translateY(-100vh) rotate(720deg); opacity:0; }
}

/* Card */
.login-card {
    background: rgba(255,255,255,.95);
    backdrop-filter: blur(20px);
    border-radius: 24px;
    padding: 40px 36px;
    width: 100%;
    max-width: 420px;
    position: relative;
    z-index: 10;
    box-shadow: 0 24px 64px rgba(0,0,0,.15), 0 0 0 1px rgba(255,255,255,.5);
}

/* Logo area */
.logo-area {
    text-align: center;
    margin-bottom: 28px;
}
.logo-img {
    height: 50px;
    width: auto;
    object-fit: contain;
    margin-bottom: 10px;
}
.logo-placeholder {
    width: 60px; height: 60px;
    background: linear-gradient(135deg, #ff8300, #ffb347);
    border-radius: 16px;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 10px;
    box-shadow: 0 8px 24px rgba(255,131,0,.3);
}
.logo-placeholder i { font-size: 1.6rem; color: #fff; }
.tagline {
    font-size: .72rem;
    color: #94a3b8;
    font-weight: 500;
    letter-spacing: .5px;
}

/* Heading */
.welcome-text {
    font-size: 1.5rem;
    font-weight: 800;
    color: #0f172a;
    margin-bottom: 4px;
    text-align: center;
}
.welcome-sub {
    font-size: .82rem;
    color: #94a3b8;
    text-align: center;
    margin-bottom: 28px;
}

/* Divider */
.divider {
    height: 1px;
    background: linear-gradient(90deg, transparent, #e2e8f0, transparent);
    margin-bottom: 24px;
}

/* Form */
.form-group { margin-bottom: 16px; }
.form-label {
    font-size: .78rem;
    font-weight: 600;
    color: #475569;
    display: block;
    margin-bottom: 6px;
}
.form-control {
    width: 100%;
    padding: 12px 14px;
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
    font-size: .88rem;
    font-family: 'Inter', sans-serif;
    color: #0f172a;
    outline: none;
    transition: all .15s;
    background: #fafafa;
}
.form-control:focus {
    border-color: #ff8300;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(255,131,0,.12);
}
.input-wrap { position: relative; }
.input-icon {
    position: absolute;
    left: 14px; top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: .9rem;
}
.input-wrap .form-control { padding-left: 40px; }

/* Checkbox */
.remember-row {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 20px;
}
.remember-row input[type="checkbox"] {
    width: 16px; height: 16px;
    accent-color: #ff8300;
    cursor: pointer;
}
.remember-row label {
    font-size: .78rem;
    color: #64748b;
    cursor: pointer;
}

/* Submit button */
.btn-login {
    width: 100%;
    padding: 13px;
    background: linear-gradient(135deg, #ff8300, #e67600);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-size: .92rem;
    font-weight: 700;
    font-family: 'Inter', sans-serif;
    cursor: pointer;
    transition: all .2s;
    box-shadow: 0 4px 14px rgba(255,131,0,.4);
    letter-spacing: .3px;
}
.btn-login:hover {
    background: linear-gradient(135deg, #e67600, #cc5e00);
    box-shadow: 0 6px 20px rgba(255,131,0,.5);
    transform: translateY(-1px);
}
.btn-login:active { transform: translateY(0); }

/* Error */
.error-msg {
    background: #fff1f2;
    border: 1px solid #fecdd3;
    border-radius: 8px;
    padding: 10px 14px;
    font-size: .8rem;
    color: #dc2626;
    margin-bottom: 16px;
}
.error-msg i { margin-right: 6px; }

@media (max-width: 480px) {
    .login-card { padding: 32px 24px; margin: 16px; }
    body { align-items: flex-start; padding-top: 40px; }
}
</style>
</head>
<body>

{{-- Bubbles --}}
<div class="bubble"></div>
<div class="bubble"></div>
<div class="bubble"></div>
<div class="bubble"></div>
<div class="bubble"></div>
<div class="bubble"></div>
<div class="bubble"></div>
<div class="bubble"></div>
<div class="bubble"></div>
<div class="bubble"></div>

{{-- Deco circles --}}
<div class="deco-circle deco-1"></div>
<div class="deco-circle deco-2"></div>
<div class="deco-circle deco-3"></div>

{{-- Login Card --}}
<div class="login-card">

    {{-- Logo --}}
    <div class="logo-area">
        @php $appSettings = \App\Models\InvoiceSetting::getSettings(); @endphp
        @if($appSettings->logo_path)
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

    {{-- Errors --}}
    @if($errors->any())
    <div class="error-msg">
        <i class="bi bi-exclamation-circle-fill"></i>{{ $errors->first() }}
    </div>
    @endif

    {{-- Form --}}
    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="form-group">
            <label class="form-label">Email Address</label>
            <div class="input-wrap">
                <i class="bi bi-envelope input-icon"></i>
                <input type="email" name="email" class="form-control"
                       placeholder="your@email.com"
                       value="{{ old('email') }}" required autofocus>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Password</label>
            <div class="input-wrap">
                <i class="bi bi-lock input-icon"></i>
                <input type="password" name="password" class="form-control"
                       placeholder="••••••••" required>
            </div>
        </div>

        <div class="remember-row">
            <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
            <label for="remember">Keep me signed in</label>
        </div>

        <button type="submit" class="btn-login">
            Sign In &nbsp; <i class="bi bi-arrow-right-circle"></i>
        </button>

    </form>

</div>

</body>
</html>
