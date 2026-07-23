<?php

namespace App\Http\Controllers;

use App\Models\EmailLog;
use App\Models\EmailTemplate;
use Illuminate\Http\Request;

class EmailSettingsController extends Controller
{
    public function __construct()
    {
        EmailLog::ensureTable();
        EmailTemplate::ensureTable();
    }

    public function index(Request $request)
    {
        $query = EmailLog::with(['order', 'customer'])->latest();

        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q->where('recipient', 'LIKE', "%$s%")
                ->orWhereHas('order', fn($q2) => $q2->where('order_number', 'LIKE', "%$s%")));
        }
        if ($f = $request->get('status_key')) $query->where('status_key', $f);
        if ($f = $request->get('result')) $query->where('success', $f === 'sent');
        if ($f = $request->get('date_from')) $query->whereDate('created_at', '>=', $f);
        if ($f = $request->get('date_to'))   $query->whereDate('created_at', '<=', $f);

        $logs = $query->paginate(25)->withQueryString();

        $stats = [
            'total'  => EmailLog::count(),
            'sent'   => EmailLog::where('success', true)->count(),
            'failed' => EmailLog::where('success', false)->count(),
            'today'  => EmailLog::whereDate('created_at', today())->count(),
        ];

        $templates = collect(EmailTemplate::$statusLabels)->map(function ($label, $key) {
            return EmailTemplate::forStatus($key);
        });

        return view('emails.index', compact('logs', 'stats', 'templates'));
    }

    public function updateTemplate(Request $request, string $statusKey)
    {
        if (!isset(EmailTemplate::$statusLabels[$statusKey])) {
            abort(404);
        }

        $request->validate([
            'subject'    => 'required|string|max:255',
            'intro_text' => 'required|string|max:2000',
        ]);

        $tpl = EmailTemplate::forStatus($statusKey);
        $tpl->update([
            'enabled'    => $request->boolean('enabled'),
            'subject'    => $request->subject,
            'intro_text' => $request->intro_text,
        ]);

        return back()->with('success', 'Email template updated!');
    }

    public function toggleTemplate(string $statusKey)
    {
        if (!isset(EmailTemplate::$statusLabels[$statusKey])) {
            abort(404);
        }
        $tpl = EmailTemplate::forStatus($statusKey);
        $tpl->update(['enabled' => !$tpl->enabled]);

        return back()->with('success', $tpl->enabled ? 'Emails enabled for this status.' : 'Emails disabled for this status.');
    }

    public function resetTemplate(string $statusKey)
    {
        if (!isset(EmailTemplate::$defaults[$statusKey])) {
            abort(404);
        }
        $tpl = EmailTemplate::forStatus($statusKey);
        $tpl->update([
            'subject'    => EmailTemplate::$defaults[$statusKey]['subject'],
            'intro_text' => EmailTemplate::$defaults[$statusKey]['intro_text'],
        ]);

        return back()->with('success', 'Template reset to default text.');
    }
}
