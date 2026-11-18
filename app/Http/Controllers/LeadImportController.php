<?php
namespace App\Http\Controllers;

use App\Models\Query;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class LeadImportController extends Controller
{
    private function getMySettings()
    {
        $branchId = auth()->user()->branch_id;
        return DB::table('lead_import_settings')
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->when(!$branchId, fn($q) => $q->whereNull('branch_id'))
            ->first();
    }

    /**
     * The server fetches this URL itself, so it must never point at internal addresses
     * (cloud metadata, Railway private network, localhost) — only Google Sheets.
     */
    private static function isAllowedSheetUrl(?string $url): bool
    {
        $parts = parse_url((string) $url);
        $host  = strtolower($parts['host'] ?? '');
        return ($parts['scheme'] ?? '') === 'https'
            && in_array($host, ['docs.google.com', 'sheets.googleusercontent.com'], true);
    }

    public function index()
    {
        $settings = $this->getMySettings();
        return view('lead-import.index', compact('settings'));
    }

    public function saveSettings(Request $request)
    {
        $request->validate(['csv_url' => ['required', 'url', function ($attr, $value, $fail) {
            if (!self::isAllowedSheetUrl($value)) {
                $fail('Only a published Google Sheets link (https://docs.google.com/...) can be used.');
            }
        }]]);
        $branchId = auth()->user()->branch_id;

        $existing = $this->getMySettings();
        if ($existing) {
            DB::table('lead_import_settings')->where('id', $existing->id)->update([
                'csv_url'    => $request->csv_url,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('lead_import_settings')->insert([
                'csv_url'    => $request->csv_url,
                'branch_id'  => $branchId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->route('lead-import.index')->with('success', 'Google Sheet link saved for your site!');
    }

    public function sync()
    {
        $settings = $this->getMySettings();
        if (!$settings || !$settings->csv_url) {
            return redirect()->route('lead-import.index')->with('error', 'Please save your Google Sheet CSV link first.');
        }

        $myBranchId = auth()->user()->branch_id;

        if (!self::isAllowedSheetUrl($settings->csv_url)) {
            return redirect()->route('lead-import.index')->with('error', 'Saved link is not a Google Sheets link. Please save a published Google Sheet CSV link.');
        }

        try {
            $response = Http::timeout(30)->get($settings->csv_url);
        } catch (\Exception $e) {
            return redirect()->route('lead-import.index')->with('error', 'Could not fetch the sheet. Check the link.');
        }

        if (!$response->successful()) {
            return redirect()->route('lead-import.index')->with('error', 'Failed to fetch sheet (HTTP ' . $response->status() . ').');
        }

        $csvContent = $response->body();
        $lines = str_getcsv($csvContent, "\n");
        if (count($lines) < 2) {
            return redirect()->route('lead-import.index')->with('error', 'Sheet appears empty.');
        }

        $header = array_map('trim', str_getcsv($lines[0]));
        $imported = 0;
        $skipped = 0;

        for ($i = 1; $i < count($lines); $i++) {
            $row = str_getcsv($lines[$i]);
            if (count($row) < 2) continue;

            $row = array_slice(array_pad($row, count($header), null), 0, count($header));
            $data = @array_combine($header, $row);
            if (!$data) continue;

            $externalId = trim($data['id'] ?? '');
            $name       = trim($data['Full name'] ?? '');
            $rawMobile  = trim($data['Phone number'] ?? '');

            if (!$externalId || !$name || !$rawMobile) { $skipped++; continue; }

            // Already imported anywhere in the system?
            if (Query::where('external_lead_id', $externalId)->exists()) { $skipped++; continue; }

            $mobile = preg_replace('/[^0-9+]/', '', str_replace('p:', '', $rawMobile));
            $shippingMethod = trim($data['Preferred shipping method?'] ?? '');
            $type = str_contains(strtolower($shippingMethod), 'sea') ? 'sea' : 'air';

            $isFirstTime = str_contains(strtolower($data['Are you importing for the first time?'] ?? ''), 'yes');

            $weightRange = trim($data['What is your estimated shipment weight (If by Air Cargo)?'] ?? '')
                        ?: trim($data['What is your estimated shipment weight (If by Sea Cargo)?'] ?? '');

            $message     = trim($data['What do you want to import?'] ?? '');
            $city        = trim($data['City'] ?? '');
            $companyName = trim($data['Company name'] ?? '');
            $email       = trim($data['Email'] ?? '');

            $leadDate = null;
            $rawDate  = trim($data['created_time'] ?? '');
            if ($rawDate) {
                try { $leadDate = \Carbon\Carbon::parse($rawDate); } catch (\Exception $e) { $leadDate = null; }
            }

            Query::create([
                'type'              => $type,
                'customer_name'     => $name,
                'mobile'            => $mobile,
                'whatsapp'          => $mobile,
                'city'              => $city,
                'source'            => 'social_media',
                'message'           => $message,
                'expected_weight_range' => $weightRange ?: null,
                'is_first_time'     => $isFirstTime,
                'status'            => 'query_received',
                'status_changed_at' => now(),
                'created_by'        => auth()->id(),
                'external_lead_id'  => $externalId,
                'branch_id'         => $myBranchId,
                'company_name'      => $companyName ?: null,
                'email'             => $email ?: null,
                'lead_date'         => $leadDate,
            ]);

            $imported++;
        }

        DB::table('lead_import_settings')->where('id', $settings->id)->update([
            'last_synced_at'    => now(),
            'last_import_count' => $imported,
        ]);

        return redirect()->route('lead-import.index')->with('success', "Import complete! {$imported} new leads added, {$skipped} skipped (duplicates or incomplete).");
    }

    // One-time backfill: update weight_range (and company/email) on already-imported leads
    public function backfillWeights()
    {
        $settings = $this->getMySettings();
        if (!$settings || !$settings->csv_url) {
            return redirect()->route('lead-import.index')->with('error', 'Please save your Google Sheet CSV link first.');
        }

        if (!self::isAllowedSheetUrl($settings->csv_url)) {
            return redirect()->route('lead-import.index')->with('error', 'Saved link is not a Google Sheets link. Please save a published Google Sheet CSV link.');
        }

        try {
            $response = Http::timeout(30)->get($settings->csv_url);
        } catch (\Exception $e) {
            return redirect()->route('lead-import.index')->with('error', 'Could not fetch the sheet.');
        }

        $csvContent = $response->body();
        $lines = str_getcsv($csvContent, "\n");
        if (count($lines) < 2) {
            return redirect()->route('lead-import.index')->with('error', 'Sheet appears empty.');
        }

        $header = array_map('trim', str_getcsv($lines[0]));
        $updated = 0;

        for ($i = 1; $i < count($lines); $i++) {
            $row = str_getcsv($lines[$i]);
            if (count($row) < 2) continue;

            $row = array_slice(array_pad($row, count($header), null), 0, count($header));
            $data = @array_combine($header, $row);
            if (!$data) continue;

            $externalId = trim($data['id'] ?? '');
            if (!$externalId) continue;

            $existing = Query::where('external_lead_id', $externalId)->first();
            if (!$existing) continue;

            $weightRange = trim($data['What is your estimated shipment weight (If by Air Cargo)?'] ?? '')
                        ?: trim($data['What is your estimated shipment weight (If by Sea Cargo)?'] ?? '');
            $companyName = trim($data['Company name'] ?? '');
            $email       = trim($data['Email'] ?? '');

            $updateData = [];
            if ($weightRange && !$existing->expected_weight_range) $updateData['expected_weight_range'] = $weightRange;
            if ($companyName && !$existing->company_name) $updateData['company_name'] = $companyName;
            if ($email && !$existing->email) $updateData['email'] = $email;

            if (!empty($updateData)) {
                $existing->update($updateData);
                $updated++;
            }
        }

        return redirect()->route('lead-import.index')->with('success', "Backfill complete! {$updated} existing leads updated with weight/company/email data.");
    }
}
