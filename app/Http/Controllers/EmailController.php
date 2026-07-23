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
                ->orWhere('customer_email', 'LIKE', "%$s%")
                ->orWhere('subject', 'LIKE', "%$s%"));
        }
        if ($f = $request->get('status'))    $query->where('sent_status', $f);
        if ($f = $request->get('type'))      $query->where('shipment_type', $f);
        if ($f = $request->get('date_from')) $query->whereDate('sent_at', '>=', $f);
        if ($f = $request->get('date_to'))   $query->whereDate('sent_at', '<=', $f);

        $logs = $query->paginate(8)->withQueryString();

        $totalAll = EmailLog::count();
        $stats = [
            'total'   => $totalAll,
            'sent'    => $sent = EmailLog::where('sent_status', 'sent')->count(),
            'sent_pct'=> $totalAll ? round($sent / $totalAll * 100, 1) : 0,
            'failed'  => $failed = EmailLog::where('sent_status', 'failed')->count(),
            'failed_pct' => $totalAll ? round($failed / $totalAll * 100, 1) : 0,
            'skipped' => $skipped = EmailLog::where('sent_status', 'skipped')->count(),
            'skipped_pct' => $totalAll ? round($skipped / $totalAll * 100, 1) : 0,
            'today'   => EmailLog::whereDate('sent_at', today())->count(),
        ];

        return view('emails.index', compact('logs', 'stats'));
    }

    public function export(Request $request)
    {
        $logs = EmailLog::query()->latest('sent_at')->limit(5000)->get();

        $filename = 'email-activity-' . now()->format('Y-m-d') . '.csv';
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($logs) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order #', 'Customer', 'Email', 'Type', 'Status Trigger', 'Subject', 'Sent At', 'Result']);
            foreach ($logs as $log) {
                fputcsv($out, [
                    $log->order_number, $log->customer_name, $log->customer_email,
                    $log->display_type,
                    $log->status_trigger, $log->subject,
                    $log->sent_at?->format('d M Y, h:i A'), ucfirst($log->sent_status),
                ]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function settings(Request $request)
    {
        $air = EmailNotificationSetting::where('shipment_type', 'air')->orderBy('id')->get();
        $sea = EmailNotificationSetting::where('shipment_type', 'sea')->orderBy('id')->get();

        $selectedId = $request->get('id');
        $selected = $selectedId
            ? EmailNotificationSetting::find($selectedId)
            : $air->first();

        $emailLogo = \App\Models\Setting::get('email_logo_path');

        return view('emails.settings', compact('air', 'sea', 'selected', 'emailLogo'));
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'id'                => 'required|exists:email_notification_settings,id',
            'enabled'           => 'nullable',
            'subject_template'  => 'required|string|max:255',
            'intro_message'     => 'required|string',
        ]);

        EmailNotificationSetting::where('id', $request->id)->update([
            'enabled'          => $request->boolean('enabled'),
            'subject_template' => $request->subject_template,
            'intro_message'    => $request->intro_message,
        ]);

        return back()->with('success', 'Email template saved!');
    }

    public function toggleSetting(EmailNotificationSetting $setting)
    {
        $setting->update(['enabled' => !$setting->enabled]);
        return back()->with('success', $setting->enabled ? 'Enabled.' : 'Disabled.');
    }

    public function resetSetting(EmailNotificationSetting $setting)
    {
        $def = EmailNotificationSetting::$catalog[$setting->shipment_type][$setting->status] ?? null;
        if ($def) {
            $setting->update([
                'subject_template' => $def['subject'],
                'intro_message'    => $def['intro'],
            ]);
        }
        return back()->with('success', 'Reset to default text.');
    }

    public function updateLogo(Request $request)
    {
        $request->validate([
            'email_logo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($request->boolean('remove_logo')) {
            $old = \App\Models\Setting::get('email_logo_path');
            if ($old) @unlink(storage_path('app/public/' . $old));
            \App\Models\Setting::where('key', 'email_logo_path')->delete();
            return back()->with('success', 'Email logo removed — emails will show the text header again.');
        }

        if ($request->hasFile('email_logo')) {
            $old = \App\Models\Setting::get('email_logo_path');
            if ($old) @unlink(storage_path('app/public/' . $old));
            $path = $request->file('email_logo')->store('branding', 'public');
            \App\Models\Setting::updateOrCreate(['key' => 'email_logo_path'], ['value' => $path]);
        }

        return back()->with('success', 'Email logo updated!');
    }
}
