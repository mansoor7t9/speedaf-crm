<?php
namespace App\Http\Controllers;
use App\Models\Notification; use Illuminate\Http\Request;
class NotificationController extends Controller {
    public function index() { $notifications = auth()->user()->notifications()->latest()->paginate(30); return view('notifications.index', compact('notifications')); }
    public function markRead(int $id) { auth()->user()->notifications()->where('id',$id)->update(['is_read'=>1,'read_at'=>now()]); return response()->json(['success'=>true]); }
    public function markAllRead() { auth()->user()->notifications()->where('is_read',0)->update(['is_read'=>1,'read_at'=>now()]); return back()->with('success','All marked as read.'); }
    public function count() { return response()->json(['count'=>auth()->user()->unreadNotifications()->count()]); }
}
