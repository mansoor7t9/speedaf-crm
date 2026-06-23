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
}
