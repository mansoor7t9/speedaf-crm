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
            'password' => 'required|min:6',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return back()->withErrors(['email' => 'Invalid credentials.'])->withInput();
        }

        if (!$user->isActive()) {
            return back()->withErrors(['email' => 'Your account has been suspended. Contact admin.']);
        }

        Auth::login($user, $request->boolean('remember'));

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

        $data = $request->only('name', 'phone');
        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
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

        auth()->user()->update(['password' => Hash::make($request->password)]);
        AuditLog::log('password_changed', auth()->user());
        return back()->with('success', 'Password changed successfully.');
    }
}
