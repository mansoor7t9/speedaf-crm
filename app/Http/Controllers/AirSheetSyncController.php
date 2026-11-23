<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Setting;
use App\Services\AirSheetSyncService;
use App\Services\AirExcelImport;
use Illuminate\Http\Request;

/** Air Orders → Sheet Sync (admin only). */
class AirSheetSyncController extends Controller
{
    public function index(?array $preview = null)
    {
        AirSheetSyncService::ensureColumns();
        return view('sheet-sync.index', [
            'url'      => Setting::get(AirSheetSyncService::SETTING_URL),
            'branchId' => Setting::get(AirSheetSyncService::SETTING_BRANCH),
            'enabled'  => Setting::get(AirSheetSyncService::SETTING_ENABLED, '1') === '1',
            'last'     => json_decode((string) Setting::get(AirSheetSyncService::SETTING_LAST), true),
            'branches' => Branch::orderBy('name')->get(),
            'users'    => \App\Models\User::where('status', 'active')->orderBy('name')->get(['id', 'name']),
            // only needed for the customer picker in the preview table
            'customers'=> $preview ? \App\Models\Customer::orderBy('name')->limit(5000)->get(['id', 'name', 'company_name', 'mobile', 'customer_code', 'assigned_to']) : collect(),
            'preview'  => $preview ?? session('sheet_preview'),
        ]);
    }

    /** Delete every air order except the kept parcels. Count first; real delete only with the typed word DELETE. */
    public function purgeAir(Request $request)
    {
        $request->validate(['keep' => 'required|string|max:500']);
        $keep = array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', (string) $request->keep))));
        $force = $request->input('confirm') === 'DELETE';
        \Illuminate\Support\Facades\Artisan::call('orders:purge-air', ['--keep' => $keep] + ($force ? ['--force' => true] : []));
        $out = trim(\Illuminate\Support\Facades\Artisan::output());
        if ($force) {
            // stop the sheet from bringing the old rows straight back
            Setting::updateOrCreate(['key' => AirSheetSyncService::SETTING_ENABLED], ['value' => '0']);
            return back()->with('success', $out . ' — Sheet sync band kar diya gaya hai (purani rows wapas na aayein). Sheet saaf karke dobara chalu karein.');
        }
        return back()->with('success', $out)->with('purge_keep', implode(', ', $keep));
    }

    public function saveSettings(Request $request)
    {
        $request->validate([
            'csv_url'   => ['required', 'url', function ($a, $v, $fail) {
                if (!AirSheetSyncService::normalizeUrl($v)) {
                    $fail('Only a Google Sheets link (https://docs.google.com/...) can be used.');
                }
            }],
            'branch_id' => 'nullable|exists:branches,id',
        ]);

        foreach ([
            AirSheetSyncService::SETTING_URL     => trim($request->csv_url),
            AirSheetSyncService::SETTING_BRANCH  => $request->branch_id,
            AirSheetSyncService::SETTING_ENABLED => $request->boolean('enabled') ? '1' : '0',
            // Imported orders/invoices are recorded as created by whoever set up the sync.
            AirSheetSyncService::SETTING_USER    => (string) auth()->id(),
        ] as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v]);
        }

        return back()->with('success', 'Sheet settings saved. Use "Preview" to check the columns before the first sync.');
    }

    // ── Excel upload ────────────────────────────────────────────────────────
    protected function uploadPath(): string
    {
        return storage_path('app/air_upload/user_' . auth()->id() . '.csv');
    }

    public function template()
    {
        return response(AirExcelImport::templateXlsx(), 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="air-orders-template.xlsx"',
        ]);
    }

    public function upload(Request $request, AirSheetSyncService $sync)
    {
        // Reload / reopened tab on the upload address: show the preview of the file uploaded last
        if ($request->isMethod('get')) {
            if (!is_file($this->uploadPath())) {
                return redirect()->route('sheet-sync.index')->with('error', 'Pehle Excel file upload karein.');
            }
            $request->merge(['source' => 'file']);
            return $this->preview($request, $sync);
        }
        $request->validate(['file' => 'required|file|max:5120']);
        $f = $request->file('file');
        $ext = strtolower($f->getClientOriginalExtension());
        if (!in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            return back()->with('error', 'Sirf .xlsx ya .csv file upload karein (template download karke).');
        }
        try {
            $conv = AirExcelImport::toSheetCsv(AirExcelImport::readRows($f->getRealPath(), $ext));
            @mkdir(dirname($this->uploadPath()), 0775, true);
            file_put_contents($this->uploadPath(), $conv['csv']);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
        $request->merge(['source' => 'file']);
        $request->attributes->set('upload_notes', $conv['notes']);
        return $this->preview($request, $sync);
    }

    /** CSV text of the uploaded file when the request says source=file, else null (= Google Sheet). */
    protected function fileCsv(Request $request): ?string
    {
        if ($request->input('source') !== 'file') {
            return null;
        }
        $p = $this->uploadPath();
        if (!is_file($p)) {
            throw new \RuntimeException('Upload ki hui file nahi mili — file dobara upload karein.');
        }
        return (string) file_get_contents($p);
    }

    public function preview(Request $request, AirSheetSyncService $sync)
    {
        try {
            $csv = $this->fileCsv($request);
            $result = $csv !== null ? $sync->runCsv($csv, true) : $sync->run(true);
            $result['source'] = $csv !== null ? 'file' : 'sheet';
            $result['upload_notes'] = (array) $request->attributes->get('upload_notes', []);
            if ($csv !== null) {
                $result['missing'] = array_values(array_diff($result['missing'], ['bill']));   // worked out from the per-KG rates
            }
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
        // Rows already fully in the CRM (nothing new / changed) are hidden unless asked for.
        $result['show_all'] = $request->boolean('show_all');
        $result['hidden_unchanged'] = 0;
        if (!$result['show_all']) {
            $before = count($result['preview']);
            $result['preview'] = array_values(array_filter($result['preview'], fn ($p) => ($p['action'] ?? '') !== 'unchanged'));
            $result['hidden_unchanged'] = $before - count($result['preview']);
        }
        // Render directly (not via a session flash) — the full sheet is too big for the session.
        return $this->index($result);
    }

    public function run(Request $request, AirSheetSyncService $sync)
    {
        @set_time_limit(300);
        // From the preview only the ticked rows go in; the plain "Sync Now" button syncs everything.
        $only = null;
        if ($request->boolean('selected')) {
            $only = array_values(array_filter(array_map('strval', (array) $request->input('jobs', []))));
            if (!$only) {
                return back()->with('error', 'Pehle preview mein se kam az kam ek row tick karein.');
            }
        }
        try {
            $csv = $this->fileCsv($request);
            $r = $csv !== null ? $sync->runCsv($csv, false, $only) : $sync->run(false, $only);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
        $msg = "Sync done: {$r['created']} new, {$r['updated']} updated, {$r['unchanged']} unchanged"
             . (count($r['errors']) ? ', ' . count($r['errors']) . ' errors (see below)' : '') . '.';
        return back()->with(count($r['errors']) ? 'error' : 'success', $msg)
            ->with('sync_errors', array_slice($r['errors'], 0, 20));
    }

    /** Autosave one edited cell from the Preview table. */
    public function saveOverride(Request $request)
    {
        $data = $request->validate([
            'job'   => 'required|string|max:50',
            'field' => ['required', \Illuminate\Validation\Rule::in(AirSheetSyncService::EDITABLE_FIELDS)],
            'value' => 'nullable|string|max:2000',
        ]);
        if ($data['field'] === 'sales_user_id' && !empty($data['value'])) {
            $request->validate(['value' => 'exists:users,id']);
        }
        if ($data['field'] === 'customer_id' && !empty($data['value'])) {
            $request->validate(['value' => 'exists:customers,id']);
        }
        AirSheetSyncService::saveOverride($data['job'], $data['field'], $data['value'] ?? null, auth()->id());
        return response()->json(['success' => true]);
    }
}
