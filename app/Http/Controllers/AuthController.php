<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        $branding = [
            'logo'     => \App\Models\Setting::get('app_logo_path'),
            'bg'       => \App\Models\Setting::get('login_bg_path'),
            'headline' => \App\Models\Setting::get('login_headline'),
            'subtext'  => \App\Models\Setting::get('login_subtext'),
        ];

        $loginStats = ['orders_per_month' => 0, 'branches' => 0];
        try {
            $loginStats['orders_per_month'] = \App\Models\Order::whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)->count();
        } catch (\Throwable $e) {}
        try {
            $loginStats['branches'] = \App\Models\Branch::count();
        } catch (\Throwable $e) {}

        return view('auth.login', compact('branding', 'loginStats'));
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string|min:6|max:1024',
        ]);

        // Brute-force protection: max 5 failed attempts per email+IP per minute.
        \App\Support\CacheTables::ensure();
        $throttleKey = \Illuminate\Support\Str::lower((string) $request->email) . '|' . $request->ip();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = \Illuminate\Support\Facades\RateLimiter::availableIn($throttleKey);
            return back()->withErrors(['email' => "Too many login attempts. Please try again in {$seconds} seconds."])->withInput($request->only('email'));
        }

        $accountKey = 'login-account:'.hash('sha256', strtolower(trim($request->email)));
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($accountKey, 20)) {
            return back()->withErrors(['email'=>'Too many attempts. Try again in a few minutes.'])->withInput($request->only('email'));
        }
        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            \Illuminate\Support\Facades\RateLimiter::hit($throttleKey, 60);
            \Illuminate\Support\Facades\RateLimiter::hit($accountKey, 300);
            return back()->withErrors(['email' => 'Invalid credentials.'])->withInput($request->only('email'));
        }

        if (!$user->isActive() || $user->account_locked) {
            return back()->withErrors(['email' => 'Your account has been suspended. Contact admin.']);
        }

        \Illuminate\Support\Facades\RateLimiter::clear($throttleKey);
        \Illuminate\Support\Facades\RateLimiter::clear($accountKey);
        Auth::login($user, $request->boolean('remember'));
        // New session id on login — prevents session fixation.
        $request->session()->regenerate();

        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        AuditLog::log('login', $user);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        AuditLog::log('logout', auth()->user());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function profile()
    {
        return view('auth.profile', ['user' => auth()->user()]);
    }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();
        $request->validate([
            'name'   => 'required|string|max:100',
            'phone'  => 'nullable|string|max:20',
            'avatar' => 'nullable|image|max:2048',
        ]);

        // The users table stores these as `mobile` / `profile_photo` — the old
        // `phone` / `avatar` keys weren't fillable, so they were silently dropped.
        $data = ['name' => $request->name];
        if ($request->has('phone')) {
            $data['mobile'] = $request->phone;
        }
        if ($request->hasFile('avatar')) {
            $data['profile_photo'] = $request->file('avatar')->store('avatars', 'public');
        }
        $user->update($data);
        AuditLog::log('profile_updated', $user);
        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password'         => 'required|min:8|confirmed',
        ]);

        if (!Hash::check($request->current_password, auth()->user()->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        auth()->user()->forceFill([
            'password' => Hash::make($request->password),
            'remember_token' => \Illuminate\Support\Str::random(60),
            'force_password_change' => false,
        ])->save();
        $request->session()->regenerate();
        AuditLog::log('password_changed', auth()->user());
        return back()->with('success', 'Password changed successfully.');
    }
}
