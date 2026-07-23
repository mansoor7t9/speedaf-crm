<?php

namespace App\Http\Controllers;

use App\Models\EmailLog;
use App\Models\EmailNotificationSetting;
use Illuminate\Http\Request;

class EmailController extends Controller
{
    public function __construct()
    {
        EmailLog::ensureTable();
        EmailNotificationSetting::ensureTable();
    }

    public function index(Request $request)
    {
        $query = EmailLog::query()->latest('sent_at');

        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q->where('order_number', 'LIKE', "%$s%")
                ->orWhere('customer_name', 'LIKE', "%$s%")
                ->orWhere('customer_email', 'LIKE', "%$s%"));
        }
        if ($f = $request->get('status'))  $query->where('sent_status', $f);
        if ($f = $request->get('type'))    $query->where('shipment_type', $f);
        if ($f = $request->get('date_from')) $query->whereDate('sent_at', '>=', $f);
        if ($f = $request->get('date_to'))   $query->whereDate('sent_at', '<=', $f);

        $logs = $query->paginate(20)->withQueryString();

        $stats = [
            'total'  => EmailLog::count(),
            'sent'   => EmailLog::where('sent_status', 'sent')->count(),
            'failed' => EmailLog::where('sent_status', 'failed')->count(),
            'skipped'=> EmailLog::where('sent_status', 'skipped')->count(),
            'today'  => EmailLog::whereDate('sent_at', today())->count(),
        ];

        return view('emails.index', compact('logs', 'stats'));
    }

    public function settings()
    {
        $air = EmailNotificationSetting::where('shipment_type', 'air')->orderBy('id')->get();
        $sea = EmailNotificationSetting::where('shipment_type', 'sea')->orderBy('id')->get();

        return view('emails.settings', compact('air', 'sea'));
    }

    public function updateSettings(Request $request)
    {
        $request->validate(['settings' => 'required|array']);

        foreach ($request->settings as $id => $row) {
            EmailNotificationSetting::where('id', $id)->update([
                'enabled'          => isset($row['enabled']),
                'subject_template' => $row['subject_template'] ?? null,
                'intro_message'    => $row['intro_message'] ?? null,
            ]);
        }

        return back()->with('success', 'Email notification settings saved!');
    }
}
