<?php
namespace App\Http\Controllers;
use App\Models\AuditLog; use App\Models\User; use Illuminate\Http\Request;
class AuditLogController extends Controller {
    public function index(Request $request) {
        $logs = AuditLog::with('user')
            ->when($request->get('user_id'), fn($q,$v)=>$q->where('user_id',$v))
            ->when($request->get('action'),  fn($q,$v)=>$q->where('action','LIKE',"%$v%"))
            ->when($request->get('date'),    fn($q,$v)=>$q->whereDate('created_at',$v))
            ->latest()->paginate(30)->withQueryString();
        $users = User::all();
        return view('audit-logs.index', compact('logs','users'));
    }
}
