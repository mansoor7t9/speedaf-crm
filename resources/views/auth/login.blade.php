<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — Speedaf CRM</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --primary: #1a56db; --primary-d: #1246c0; }
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh; margin: 0;
            display: flex;
            background: #f1f5f9;
        }
        .login-split {
            display: flex; width: 100%; min-height: 100vh;
        }
        /* Left panel */
        .login-left {
            flex: 0 0 480px;
            background: #fff;
            display: flex; flex-direction: column;
            justify-content: center; padding: 48px 52px;
            position: relative; z-index: 1;
            box-shadow: 4px 0 30px rgba(0,0,0,.06);
        }
        .login-brand {
            display: flex; align-items: center; gap: 12px; margin-bottom: 40px;
        }
        .brand-icon {
            width: 44px; height: 44px; border-radius: 11px;
            background: linear-gradient(135deg, #1a56db, #0ea5e9);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 1.3rem;
        }
        .brand-name { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 1.1rem; font-weight: 800; color: #0f172a; }
        .brand-sub  { font-size: .72rem; color: #64748b; letter-spacing: .5px; text-transform: uppercase; }

        h1 { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 1.75rem; font-weight: 800; color: #0f172a; margin-bottom: 6px; }
        .login-sub { color: #64748b; font-size: .9rem; margin-bottom: 32px; }

        .form-label { font-weight: 600; font-size: .82rem; color: #374151; margin-bottom: 6px; }
        .form-control {
            border: 1.5px solid #e2e8f0; border-radius: 9px;
            padding: 11px 14px; font-size: .9rem;
            transition: all .15s;
        }
        .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26,86,219,.12); }
        .input-group .form-control { border-right: none; border-radius: 9px 0 0 9px; }
        .input-group .btn-outline-secondary {
            border: 1.5px solid #e2e8f0; border-left: none;
            border-radius: 0 9px 9px 0; background: #f8fafc; color: #64748b;
        }

        .btn-login {
            background: var(--primary); color: #fff; border: none;
            border-radius: 9px; padding: 13px; font-size: .95rem;
            font-weight: 600; width: 100%; transition: all .15s;
            letter-spacing: .3px;
        }
        .btn-login:hover { background: var(--primary-d); transform: translateY(-1px); box-shadow: 0 4px 12px rgba(26,86,219,.3); }

        .login-hint {
            background: #f0f7ff; border: 1px solid #bfdbfe;
            border-radius: 8px; padding: 12px 14px; font-size: .8rem;
            color: #1e40af; margin-top: 20px;
        }

        /* Right panel */
        .login-right {
            flex: 1;
            background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 50%, #0c4a6e 100%);
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            padding: 48px; position: relative; overflow: hidden;
        }
        .login-right::before {
            content: '';
            position: absolute; inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .right-content { position: relative; text-align: center; max-width: 380px; }
        .right-badge {
            display: inline-flex; align-items: center; gap: 8px;
            background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.15);
            border-radius: 20px; padding: 6px 16px; margin-bottom: 32px;
            font-size: .78rem; font-weight: 600; color: #93c5fd; letter-spacing: .5px;
        }
        .right-headline {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 2.3rem; font-weight: 800; color: #fff;
            line-height: 1.2; margin-bottom: 20px;
        }
        .right-sub { color: #94a3b8; font-size: .95rem; line-height: 1.7; margin-bottom: 40px; }

        .feature-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 40px; }
        .feature-item {
            background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.08);
            border-radius: 12px; padding: 16px; text-align: left;
        }
        .feature-icon { font-size: 1.4rem; margin-bottom: 8px; }
        .feature-name { font-size: .82rem; font-weight: 600; color: #e2e8f0; margin-bottom: 3px; }
        .feature-desc { font-size: .72rem; color: #64748b; }

        .route-badge {
            display: flex; gap: 12px; justify-content: center;
        }
        .route-pill {
            background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.12);
            border-radius: 20px; padding: 8px 18px; font-size: .8rem;
            display: flex; align-items: center; gap: 6px; color: #e2e8f0;
        }
        .route-arrow { color: #60a5fa; font-size: .9rem; }

        @media (max-width: 900px) {
            .login-right { display: none; }
            .login-left { flex: 1; padding: 32px 24px; }
        }
    </style>
</head>
<body>
<div class="login-split">

    <!-- Left: Login Form -->
    <div class="login-left">
        <div class="login-brand">
            <div class="brand-icon"><i class="bi bi-box-seam-fill"></i></div>
            <div>
                <div class="brand-name">Speedaf CRM</div>
                <div class="brand-sub">China ↔ Pakistan Logistics</div>
            </div>
        </div>

        <h1>Welcome back</h1>
        <p class="login-sub">Sign in to your CRM account to continue</p>

        @if($errors->any())
        <div class="alert alert-danger d-flex align-items-center mb-3" style="border-radius:9px; font-size:.85rem;">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            {{ $errors->first() }}
        </div>
        @endif

        <form action="{{ route('login.post') }}" method="POST">
            @csrf
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                    placeholder="you@speedaf.pk" value="{{ old('email') }}" required autofocus>
            </div>
            <div class="mb-4">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <input type="password" name="password" id="pwInput" class="form-control" placeholder="Enter password" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="togglePw()">
                        <i class="bi bi-eye" id="pwIcon"></i>
                    </button>
                </div>
            </div>
            <div class="d-flex align-items-center justify-content-between mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label" for="remember" style="font-size:.85rem;">Remember me</label>
                </div>
            </div>
            <button type="submit" class="btn btn-login">
                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
            </button>
        </form>

        <div class="login-hint">
            <i class="bi bi-info-circle-fill me-1"></i>
            <strong>Demo credentials:</strong> admin@speedaf.pk / password
        </div>
    </div>

    <!-- Right: Showcase -->
    <div class="login-right">
        <div class="right-content">
            <div class="right-badge">
                <i class="bi bi-lightning-charge-fill"></i> Logistics CRM Platform
            </div>
            <h2 class="right-headline">Manage China–Pakistan<br>Imports Effortlessly</h2>
            <p class="right-sub">Track customers, inquiries, quotations, and shipments from a single powerful dashboard.</p>

            <div class="feature-grid">
                <div class="feature-item">
                    <div class="feature-icon">✈️</div>
                    <div class="feature-name">Air Cargo</div>
                    <div class="feature-desc">Fast DDP delivery, 3–7 days</div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">🚢</div>
                    <div class="feature-name">Sea Cargo</div>
                    <div class="feature-desc">Cost-effective bulk shipping</div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">📦</div>
                    <div class="feature-name">Real-time Tracking</div>
                    <div class="feature-desc">Step-by-step shipment status</div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">📊</div>
                    <div class="feature-name">Smart Reports</div>
                    <div class="feature-desc">Daily, weekly, monthly insights</div>
                </div>
            </div>

            <div class="route-badge">
                <div class="route-pill">🇨🇳 China</div>
                <div class="route-arrow"><i class="bi bi-arrow-right-circle-fill"></i></div>
                <div class="route-pill">🇵🇰 Pakistan</div>
            </div>
        </div>
    </div>

</div>

<script>
function togglePw() {
    const input = document.getElementById('pwInput');
    const icon  = document.getElementById('pwIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>
</body>
</html>
