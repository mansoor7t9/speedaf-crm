<?php
namespace App\Http\Controllers;
use App\Models\Setting; use App\Models\AuditLog; use Illuminate\Http\Request;
class SettingsController extends Controller {
    public function index() { $settings = Setting::pluck('value','key'); return view('settings.index', compact('settings')); }
    public function update(Request $request) {
        foreach ($request->except('_token','_method') as $key => $value) {
            Setting::where('key',$key)->update(['value'=>$value]);
        }
        AuditLog::log('settings_updated');
        return back()->with('success','Settings saved.');
    }
    public function backup() {
        $file = storage_path('backups/backup-'.now()->format('Y-m-d-H-i-s').'.sql');
        $cmd  = sprintf('mysqldump -u%s -p%s %s > %s', config('database.connections.mysql.username'), config('database.connections.mysql.password'), config('database.connections.mysql.database'), $file);
        exec($cmd); AuditLog::log('database_backup');
        return response()->download($file)->deleteFileAfterSend();
    }

    public function updateBranding(Request $request) {
        $request->validate([
            'app_logo'    => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'login_bg'    => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
            'login_headline' => 'nullable|string|max:60',
            'login_subtext'  => 'nullable|string|max:200',
        ]);

        if ($request->hasFile('app_logo')) {
            $old = Setting::get('app_logo_path');
            if ($old) @unlink(storage_path('app/public/'.$old));
            $path = $request->file('app_logo')->store('branding', 'public');
            Setting::updateOrCreate(['key' => 'app_logo_path'], ['value' => $path]);
        }
        if ($request->hasFile('login_bg')) {
            $old = Setting::get('login_bg_path');
            if ($old) @unlink(storage_path('app/public/'.$old));
            $path = $request->file('login_bg')->store('branding', 'public');
            Setting::updateOrCreate(['key' => 'login_bg_path'], ['value' => $path]);
        }
        if ($request->filled('login_headline')) {
            Setting::updateOrCreate(['key' => 'login_headline'], ['value' => $request->login_headline]);
        }
        if ($request->filled('login_subtext')) {
            Setting::updateOrCreate(['key' => 'login_subtext'], ['value' => $request->login_subtext]);
        }
        if ($request->boolean('remove_logo')) {
            $old = Setting::get('app_logo_path');
            if ($old) @unlink(storage_path('app/public/'.$old));
            Setting::where('key', 'app_logo_path')->delete();
        }
        if ($request->boolean('remove_login_bg')) {
            $old = Setting::get('login_bg_path');
            if ($old) @unlink(storage_path('app/public/'.$old));
            Setting::where('key', 'login_bg_path')->delete();
        }

        AuditLog::log('branding_updated');
        return back()->with('success', 'Branding updated successfully!');
    }
}
