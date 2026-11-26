<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\InvoiceSetting;
use App\Models\Order;
use App\Models\OrderHistory;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Imports / updates Air orders from the "Air" tab of the KX Ships Google Sheet.
 *
 * - The sheet is the master: every sync makes the CRM order match its row.
 * - Rows are identified by JOB # (e.g. LF260003), stored in orders.sheet_job_no.
 * - Columns are found by header name, not position, so moving/adding/hiding
 *   columns in the sheet doesn't break anything.
 * - Status only moves forward, so a sheet status never undoes progress that
 *   the Speedaf auto-sync already recorded.
 * - Unchanged rows are skipped using a hash of the row.
 */
class AirSheetSyncService
{
    public const SETTING_URL     = 'air_sheet_csv_url';
    public const SETTING_BRANCH  = 'air_sheet_default_branch_id';
    public const SETTING_USER    = 'air_sheet_sync_user_id';
    public const SETTING_ENABLED = 'air_sheet_sync_enabled';
    public const SETTING_LAST    = 'air_sheet_last_result';

    /** Normalized header => field. First matching alias wins. */
    protected const HEADERS = [
        'sr_no'         => ['SRNO', 'SR', 'SNO', 'SERIAL', 'SERIALNO'],
        'job_no'        => ['JOB', 'JOBNO', 'JOBNUMBER'],
        'inbound_date'  => ['INBOUNDDATE', 'DATE'],
        'sales'         => ['SALES', 'SALESPERSON', 'SALESMAN'],
        'customer'      => ['CUSTOMER', 'CUSTOMERNAME'],
        'phone'         => ['MOBILE', 'PHONE', 'CONTACT', 'NUMBER', 'WHATSAPP', 'CUSTOMERNUMBER', 'MOBILENO', 'PHONENO'],
        'mark'          => ['MARK', 'SHIPPINGMARK'],
        'goods'         => ['GOODS', 'PRODUCT', 'ITEM', 'DESCRIPTION'],
        'cn_tracking'   => ['CNCHINATRACKING', 'CNTRACKING', 'CHINATRACKING', 'CN'],
        'pk_tracking'   => ['PKTRACKING', 'SPEEDAFTRACKING', 'PK'],
        'cartons'       => ['CTNS', 'CTN', 'CARTONS', 'CARTON'],
        'gross_weight'  => ['GWKG', 'GW', 'GROSSWEIGHT'],
        'size'          => ['CTNSIZECM', 'CTNSIZE', 'SIZE'],
        'vol_weight'    => ['VWKG', 'VW', 'VOLUMEWEIGHT'],
        'charge_weight' => ['CWKG', 'CW', 'CHARGEABLEWEIGHT'],
        'rate'          => ['RATEPERKG', 'RATE', 'RATEKG', 'SELLRATE'],
        'bill'          => ['BILL', 'BILLAMOUNT', 'TOTALBILL'],
        'last_mile'     => ['LASTMILE'],
        'cost_rate'     => ['COSTKG', 'COSTPERKG', 'COST'],
        'total_cost'    => ['TOTALCOST'],
        'profit'        => ['PROFIT'],
        'received'      => ['RECEIVED', 'RECEIVEDAMOUNT'],
        'balance'       => ['BALANCE'],
        'payment'       => ['PAYMENT', 'PAYMENTSTATUS'],
    ];

    /** Air status sequence (same as config/speedaf.php air_status_order + payment). */
    protected const STATUS_ORDER = [
        'pending', 'shipment_inbound', 'clearance_in_process', 'delivery_to_airport',
        'flight_departed', 'flight_arrived', 'customs', 'khi_warehouse', 'payment_received', 'departed_for_tcs', 'delivered',
    ];

    protected array $userCache = [];
    /** ids of orders created/updated in this run */
    protected array $touchedIds = [];
    protected array $customerCache = [];

    // ─────────────────────────────────────────────────────────────────────────
    // Schema (project rule: no migrations on Railway — ensure lazily)
    // ─────────────────────────────────────────────────────────────────────────
    public static function ensureColumns(): void
    {
        try {
            Order::ensureShipperColumns();
            Order::ensureCpleColumn();
            Order::ensureNewOrderColumns();
            if (!\App\Support\SchemaGuard::hasColumn('orders', 'sheet_job_no')) {
                Schema::table('orders', function ($t) {
                    $t->string('sheet_job_no', 50)->nullable()->index();
                    $t->string('sheet_row_hash', 40)->nullable();
                    $t->timestamp('sheet_synced_at')->nullable();
                });
            }
        } catch (\Throwable $e) {
            Log::warning('AirSheetSync ensureColumns failed: ' . $e->getMessage());
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // URL helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Accepts a "Publish to web" CSV link, or a normal sheet link
     * (…/spreadsheets/d/{id}/edit#gid=N) which is converted to its CSV export.
     * Only Google hosts are allowed (the server fetches this URL itself).
     */
    public static function normalizeUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        if (($parts['scheme'] ?? '') !== 'https' || !in_array($host, ['docs.google.com', 'sheets.googleusercontent.com'], true)) {
            return null;
        }
        // Published link: make sure it asks for CSV
        if (str_contains($url, '/pub')) {
            if (!str_contains($url, 'output=csv')) {
                $url .= (str_contains($url, '?') ? '&' : '?') . 'output=csv';
            }
            return $url;
        }
        // Normal link: /spreadsheets/d/{id}/edit#gid=123 → export CSV
        if (preg_match('#/spreadsheets/d/([a-zA-Z0-9_-]+)#', $url, $m)) {
            $gid = null;
            if (preg_match('/[#&?]gid=(\d+)/', $url, $g)) {
                $gid = $g[1];
            }
            return "https://docs.google.com/spreadsheets/d/{$m[1]}/export?format=csv" . ($gid !== null ? "&gid={$gid}" : '');
        }
        return $url;
    }

    /** Name of the tab to read when the whole document is published. */
    /** Calculated from the rates (or not shown at all) — never edited in the preview. */
    public const AUTO_FIELDS = ['bill', 'total_cost', 'profit', 'last_mile', 'received', 'balance'];
    /** Sheet columns left out of the preview table. */
    public const HIDDEN_PREVIEW_FIELDS = ['last_mile', 'received', 'balance'];

    public const TAB_NAME = 'Air';

    public static function fetchCsv(string $url): string
    {
        // When the whole document is published, '/pub?output=csv' without a gid exports the
        // FIRST tab (here 'Executive Dashboard'), which Google refuses with HTTP 400. Look up
        // the 'Air' tab's gid from the published HTML and ask for that tab only.
        if (str_contains($url, '/pub') && !preg_match('/[?&]gid=\d+/', $url)) {
            $gid = self::findTabGid($url, self::TAB_NAME);
            if ($gid !== null) {
                $url .= (str_contains($url, '?') ? '&' : '?') . "gid={$gid}&single=true";
            }
        }

        $response = Http::timeout(60)->withHeaders(['User-Agent' => 'CPLE-CRM/1.0'])->get($url);
        if (!$response->successful()) {
            throw new \RuntimeException("Google Sheet returned HTTP {$response->status()}. Make sure the sheet is published to the web (File → Share → Publish to web).");
        }
        $body = $response->body();
        if (stripos(ltrim($body), '<!DOCTYPE html') === 0 || stripos(ltrim($body), '<html') === 0) {
            throw new \RuntimeException('Google returned a web page instead of CSV — the sheet is not published/shared publicly.');
        }
        return $body;
    }

    /** Find a tab's gid in the published-to-web HTML of the spreadsheet. */
    public static function findTabGid(string $pubUrl, string $tabName): ?string
    {
        try {
            $htmlUrl = preg_replace('#/pub(html)?(\?.*)?$#', '/pubhtml', $pubUrl);
            $html = Http::timeout(30)->withHeaders(['User-Agent' => 'CPLE-CRM/1.0'])->get($htmlUrl)->body();
            return self::gidFromPubHtml($html, $tabName);
        } catch (\Throwable $e) {
            Log::warning('AirSheetSync: could not look up tab gid: ' . $e->getMessage());
            return null;
        }
    }

    public static function gidFromPubHtml(string $html, string $tabName): ?string
    {
        $name = preg_quote($tabName, '/');
        if (preg_match('/name:\s*"' . $name . '"[^}]*?gid:\s*"?(\d+)/', $html, $m)) {
            return $m[1];
        }
        // fallback: tab links in the sheet menu
        if (preg_match('/gid=(\d+)[^>]*>\s*' . $name . '\s*</', $html, $m)) {
            return $m[1];
        }
        return null;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Parsing
    // ─────────────────────────────────────────────────────────────────────────
    public static function normHeader(string $h): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($h));
    }

    /**
     * @return array{columns: array<string,string>, rows: array<int,array>, unmapped: array<int,string>, header_row: int}
     */
    public function parse(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv); // BOM
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $csv);
        rewind($fh);
        $lines = [];
        while (($r = fgetcsv($fh, 0, ',', '"', '')) !== false) {
            $lines[] = $r;
        }
        fclose($fh);

        // Header row = first row that has both a JOB and a CUSTOMER/MARK column
        $headerIdx = null;
        foreach ($lines as $i => $r) {
            $norm = array_map(fn ($c) => self::normHeader((string) $c), $r);
            if (array_intersect($norm, self::HEADERS['job_no']) && (array_intersect($norm, self::HEADERS['customer']) || array_intersect($norm, self::HEADERS['mark']))) {
                $headerIdx = $i;
                break;
            }
            if ($i > 20) break;
        }
        if ($headerIdx === null) {
            throw new \RuntimeException('Could not find the header row (needs a "JOB #" and a "CUSTOMER" or "MARK" column).');
        }

        $header = $lines[$headerIdx];
        $colIndex = [];  // field => column index
        $columns  = [];  // field => original header text
        $usedIdx  = [];
        foreach (self::HEADERS as $field => $aliases) {
            foreach ($aliases as $alias) {
                foreach ($header as $idx => $h) {
                    if (isset($usedIdx[$idx])) continue;
                    if (self::normHeader((string) $h) === $alias) {
                        $colIndex[$field] = $idx;
                        $columns[$field]  = trim(preg_replace('/\s+/', ' ', (string) $h));
                        $usedIdx[$idx] = true;
                        continue 3;
                    }
                }
            }
        }
        // keep the sheet's own column order (for showing the preview like the sheet)
        uksort($columns, fn ($a, $b) => $colIndex[$a] <=> $colIndex[$b]);

        $unmapped = [];
        foreach ($header as $idx => $h) {
            if (!isset($usedIdx[$idx]) && trim((string) $h) !== '') {
                $unmapped[] = trim(preg_replace('/\s+/', ' ', (string) $h));
            }
        }

        $rows = [];
        $skipped = 0;
        for ($i = $headerIdx + 1; $i < count($lines); $i++) {
            $r = $lines[$i];
            $row = ['_line' => $i + 1];
            foreach ($colIndex as $field => $idx) {
                $row[$field] = trim((string) ($r[$idx] ?? ''));
            }
            if (($row['job_no'] ?? '') === '') {
                // blank rows, totals, or PK-only rows not booked yet (no JOB #)
                if (count(array_filter($row, fn ($v, $k) => $k !== '_line' && $v !== '', ARRAY_FILTER_USE_BOTH)) > 0) {
                    $skipped++;
                }
                continue;
            }
            $rows[] = $row;
        }

        return ['columns' => $columns, 'rows' => $rows, 'unmapped' => $unmapped, 'header_row' => $headerIdx + 1, 'skipped_no_job' => $skipped];
    }

    public static function num($v): float
    {
        $v = str_replace([',', ' ', 'Rs.', 'Rs', 'PKR', '¥', '$'], '', (string) $v);
        return is_numeric($v) ? (float) $v : 0.0;
    }

    public static function date($v): ?string
    {
        $v = trim((string) $v);
        if ($v === '') return null;
        // Sheet shows 27-Aug-2026; Pakistani day-first formats before US month-first.
        foreach (['d-M-Y', 'j-M-Y', 'd-M-y', 'd/m/Y', 'd/m/y', 'Y-m-d', 'd.m.Y', 'm/d/Y'] as $fmt) {
            try {
                $d = Carbon::createFromFormat('!' . $fmt, $v);
                if ($d && $d->year >= 2000 && $d->year <= 2100) {
                    return $d->toDateString();
                }
            } catch (\Throwable $e) {
                // try next format
            }
        }
        try {
            return Carbon::parse($v)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** "05-Oct-2026 11:27" → Carbon (null if empty / unparseable) */
    public static function dateTime($v): ?Carbon
    {
        $v = trim((string) $v);
        if ($v === '') return null;
        foreach (['d-M-Y H:i', 'd-M-Y H:i:s', 'd/m/Y H:i', 'Y-m-d H:i:s', 'Y-m-d H:i'] as $fmt) {
            try {
                $d = Carbon::createFromFormat($fmt, $v);
                if ($d && $d->year >= 2000) return $d;
            } catch (\Throwable $e) {
            }
        }
        $d = self::date($v);
        return $d ? Carbon::parse($d)->setTime(12, 0) : null;
    }

    /** "58×23×46" / "47.5*70*40" → [L, W, H] */
    public static function dims($v): array
    {
        $parts = preg_split('/\s*[x×X*]\s*/u', trim((string) $v));
        if (count($parts) !== 3) return [null, null, null];
        $nums = array_map(fn ($p) => is_numeric(trim($p)) ? (float) trim($p) : null, $parts);
        return in_array(null, $nums, true) ? [null, null, null] : $nums;
    }

    /** Sheet STATUS text → CRM air status key (null = unknown text). */
    public static function mapStatus(string $s): ?string
    {
        $s = strtolower(trim($s));
        if ($s === '') return null;
        // Exact values used in the KX Ships sheet's STATUS dropdown
        $exact = [
            'arrived at cn w.h'  => 'shipment_inbound',
            'inbound in wh'      => 'shipment_inbound',
            'cn customs'         => 'clearance_in_process',
            'awaiting flight'    => 'delivery_to_airport',
            'waiting flight'     => 'delivery_to_airport',
            'flight departed'    => 'flight_departed',
            'pk customs'         => 'customs',
            'arrived at khi w.h' => 'khi_warehouse',
            'arrived in khi'     => 'khi_warehouse',
            'delivered'          => 'delivered',
        ];
        if (isset($exact[$s])) {
            return $exact[$s];
        }
        $rules = [
            'delivered'            => ['delivered', 'received by customer', 'complete'],
            'departed_for_tcs'     => ['tcs', 'courier', 'last mile', 'out for delivery', 'dispatch', 'leopard', 'trax', 'm&p', 'on the way'],
            'payment_received'     => ['payment received'],
            'khi_warehouse'        => ['karachi', 'khi', 'warehouse', 'arrived pk', 'pk warehouse', 'reached'],
            'clearance_in_process' => ['cn custom', 'china custom', 'export'],
            'customs'              => ['custom', 'clearance pk'],
            'delivery_to_airport'  => ['airport', 'awaiting flight', 'waiting flight'],
            'flight_departed'      => ['flight', 'depart', 'in transit', 'transit', 'shipped', 'on air'],
            'shipment_inbound'     => ['inbound', 'cn w.h', 'cn warehouse', 'received in china', 'china', 'received', 'loading', 'loaded'],
            'pending'              => ['pending', 'booked', 'booking', 'waiting'],
        ];
        foreach ($rules as $status => $words) {
            foreach ($words as $w) {
                if (str_contains($s, $w)) return $status;
            }
        }
        return null;
    }

    protected function forward(string $current, string $target): string
    {
        $a = array_search($current, self::STATUS_ORDER, true);
        $b = array_search($target, self::STATUS_ORDER, true);
        if ($a === false) return $target;
        if ($b === false) return $current;
        return $b > $a ? $target : $current;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Sync
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @return array summary: created, updated, unchanged, errors[], warnings[], preview[]
     */
    public function sync(string $csv, bool $dryRun = false, ?int $limitPreview = 50, ?array $only = null): array
    {
        self::ensureColumns();
        $parsed = $this->parse($csv);

        $summary = [
            'ran_at'      => now()->toDateTimeString(),
            'dry_run'     => $dryRun,
            'rows'        => count($parsed['rows']),
            'header_row'  => $parsed['header_row'],
            'skipped_no_job' => $parsed['skipped_no_job'],
            'columns'     => $parsed['columns'],
            'unmapped'    => $parsed['unmapped'],
            'missing'     => array_values(array_diff(['job_no', 'customer', 'cn_tracking', 'pk_tracking', 'charge_weight', 'rate', 'bill'], array_keys($parsed['columns']))),
            'created'     => 0,
            'updated'     => 0,
            'unchanged'   => 0,
            'errors'      => [],
            'warnings'    => [],
            'unknown_statuses' => [],   // kept for the view; STATUS column is no longer read
            'unknown_sales'    => [],
            'preview'     => [],
        ];

        $seenJobs = [];
        $onlyJobs = $only === null ? null : array_flip(array_map('strtoupper', array_map('trim', $only)));
        foreach ($parsed['rows'] as $row) {
            $job = strtoupper($row['job_no']);
            if ($onlyJobs !== null && !isset($onlyJobs[$job])) {
                continue;   // not ticked in the preview
            }
            if (isset($seenJobs[$job])) {
                $summary['warnings'][] = "JOB {$job} appears more than once (sheet line {$row['_line']}) — only the first row is used.";
                continue;
            }
            $seenJobs[$job] = true;

            try {
                $result = $this->syncRow($row, $dryRun, $summary);
                $summary[$result['action']]++;
                if ($limitPreview === null || count($summary['preview']) < $limitPreview) {
                    $summary['preview'][] = $result;
                }
            } catch (\Throwable $e) {
                $summary['errors'][] = "JOB {$job} (line {$row['_line']}): " . $e->getMessage();
                Log::warning('AirSheetSync row failed', ['job' => $job, 'error' => $e->getMessage()]);
            }
        }

        $summary['unknown_sales']    = array_values(array_unique($summary['unknown_sales']));
        return $summary;
    }

    protected function syncRow(array $row, bool $dryRun, array &$summary): array
    {
        $job      = strtoupper($row['job_no']);

        // Values typed into the Preview for cells that are blank in the sheet (or a SALES name
        // with no CRM user). The sheet stays master: an override only fills a blank cell.
        $edited = [];
        $salesOverrideId = null;
        $customerOverrideId = null;
        foreach ($this->overridesFor($job) as $field => $value) {
            if ($field === 'sales_user_id') {
                $salesOverrideId = (int) $value ?: null;
                $edited[] = 'sales';
            } elseif ($field === 'customer_id') {
                $customerOverrideId = (int) $value ?: null;
                $edited[] = 'customer';
            } elseif (in_array($field, self::AUTO_FIELDS, true)) {
                continue; // worked out from the per-kg rates, never typed in
            } elseif (trim((string) ($row[$field] ?? '')) === '' && $value !== '') {
                $row[$field] = $value;
                $edited[] = $field;
            }
        }

        $cnList   = array_values(array_filter(array_map('trim', preg_split('/[\r\n,;\/]+/', $row['cn_tracking'] ?? ''))));
        $pk       = strtoupper(preg_replace('/\s+/', '', $row['pk_tracking'] ?? ''));
        $pk       = $pk !== '' ? $pk : null;

        $order = $this->findOrder($job, $pk, $cnList);

        // ── resolve people ────────────────────────────────────────────────
        $sales = $this->resolveSales($row['sales'] ?? '');
        if (!$sales && $salesOverrideId) {
            $sales = User::find($salesOverrideId);
        }

        $branchForLookup = $sales?->branch_id ?? $order?->branch_id;
        $matchedCustomer = $order && !$customerOverrideId
            ? $order->customer
            : $this->findCustomer($row, $branchForLookup, $customerOverrideId);

        // The sales person already assigned to the customer in the CRM wins over
        // whatever name the sheet has; the sheet / a hand-picked name is only the fallback.
        $salesFromCustomer = false;
        if ($matchedCustomer && $matchedCustomer->assigned_to) {
            $custSales = User::find($matchedCustomer->assigned_to);
            if ($custSales) {
                $sales = $custSales;
                $salesFromCustomer = true;
            }
        }

        $hash = sha1(json_encode(array_diff_key($row, ['_line' => 1, 'sr_no' => 1]))
            . '|' . $salesOverrideId . '|' . $customerOverrideId . '|' . ($sales?->id ?? ''));

        $info = [
            'customer_id'     => $matchedCustomer?->id,
            'customer_name'   => $matchedCustomer?->name,
            'customer_mobile' => $matchedCustomer?->mobile,
            'customer_company' => $matchedCustomer?->company_name,
            'sales_from_customer' => $salesFromCustomer,
            'row'      => array_diff_key($row, ['_line' => 1]),
            'edited'   => $edited,
            'sales_user' => $sales?->name,
            'sales_user_id' => $sales?->id,
            'job'      => $job,
            'customer' => $row['customer'] ?: ($row['mark'] ?? ''),
            'pk'       => $pk,
            'bill'     => self::num($row['bill'] ?? 0),
            'status'   => $row['status'] ?? '',
            'money'    => self::money($row),
        ];

        if ($order && $order->sheet_row_hash === $hash && $order->sheet_job_no === $job) {
            return $info + ['action' => 'unchanged', 'order_id' => $order->id];
        }

        if (($row['sales'] ?? '') !== '' && !$sales) {
            $summary['unknown_sales'][] = $row['sales'];
        }
        $branchId = $sales?->branch_id
            ?? ($order?->branch_id)
            ?? (Setting::get(self::SETTING_BRANCH) ? (int) Setting::get(self::SETTING_BRANCH) : null);
        $syncUserId = Setting::get(self::SETTING_USER) ? (int) Setting::get(self::SETTING_USER) : null;

        // ── numbers ───────────────────────────────────────────────────────
        $gw       = self::num($row['gross_weight'] ?? 0);
        ['cw' => $cw, 'rate' => $rate, 'bill' => $bill, 'cost_rate' => $costRate,
         'total_cost' => $totalCost, 'profit' => $profit] = self::money($row);
        $received = self::num($row['received'] ?? 0);
        $ctns     = (int) self::num($row['cartons'] ?? 0);
        [$l, $w, $h] = self::dims($row['size'] ?? '');
        $inbound  = self::date($row['inbound_date'] ?? '');

        // ── status ────────────────────────────────────────────────────────
        // The sheet's STATUS column is ignored on purpose. A row in the sheet means the parcel
        // reached our China warehouse, so a new order starts at Inbound (on the sheet's inbound
        // date). Everything after that comes from Speedaf's own tracking, with Speedaf's dates,
        // right after this sync (and every 15 min by the cron). Existing orders keep their status.
        $current   = $order?->status ?? 'pending';
        $newStatus = $order ? $current : ($inbound || $pk ? 'shipment_inbound' : 'pending');

        $action = $order ? 'updated' : 'created';
        $info += ['action' => $action, 'order_id' => $order?->id, 'new_status' => $newStatus];

        if ($dryRun) {
            return $info;
        }

        DB::transaction(function () use (&$order, $row, $job, $hash, $cnList, $pk, $sales, $branchId, $syncUserId, $customerOverrideId,
            $gw, $cw, $rate, $bill, $costRate, $profit, $received, $ctns, $l, $w, $h, $inbound, $newStatus, $current, &$info) {

            $customer = $this->resolveCustomer($row, $branchId, $sales?->id, $syncUserId, $customerOverrideId);

            $data = [
                'sheet_job_no'            => $job,
                'sheet_row_hash'          => $hash,
                'sheet_synced_at'         => now(),
                'customer_id'             => $customer->id,
                'customer_reference'      => $row['mark'] ?? null,
                'cargo_description'       => $row['goods'] ?? null,
                'shipment_type'           => 'air',
                'origin_city'             => 'China',
                'destination_city'        => 'Pakistan',
                'speedaf_tracking_number' => $pk,
                // number cells come through as "779,421,787,538" — strip the thousands commas
                'tcs_tracking_number'     => ($row['last_mile'] ?? '') !== ''
                    ? (preg_match('/^[\d,]+$/', $row['last_mile']) ? str_replace(',', '', $row['last_mile']) : $row['last_mile'])
                    : ($order?->tcs_tracking_number),
                'rate_per_kg'             => $rate,
                'selling_price_per_kg'    => $rate,
                'cost_price_per_kg'       => $costRate,
                'profit_amount'           => max($profit, 0),
                'loss_amount'             => $profit < 0 ? abs($profit) : 0,
                'total_weight_kg'         => $gw,
                'total_chargeable_weight' => $cw,
                'total_pieces'            => $ctns,
                'carton_length_cm'        => $l,
                'carton_width_cm'         => $w,
                'carton_height_cm'        => $h,
                'freight_amount'          => $bill,
                'total_amount'            => $bill,
                'additional_charges'      => 0,
                'status'                  => $newStatus,   // unchanged for existing orders
                'assigned_to'             => $sales?->id ?? $order?->assigned_to,
                'branch_id'               => $branchId,
                'payment_received'        => $bill > 0 && $received >= $bill,
            ];
            if ($inbound) {
                $data['order_date']   = $inbound;
                $data['inbound_date'] = $inbound;
            }


            if (!$order) {
                // An order deleted in the CRM is only hidden (soft delete) and still holds its
                // order number: clear that leftover so the same JOB # can be added again.
                foreach (Order::onlyTrashed()->where(fn ($q) => $q->where('order_number', $job)->orWhere('sheet_job_no', $job))->get() as $gone) {
                    OrderItem::where('order_id', $gone->id)->delete();
                    \App\Models\OrderHistory::where('order_id', $gone->id)->delete();
                    $gone->forceDelete();
                }
                $cple = Order::generateCpleTracking('air');
                $order = new Order();
                $order->forceFill($this->onlyColumns('orders', $data + [
                    'order_number'         => $job,
                    'cple_tracking_number' => $cple,
                    'created_by'           => $syncUserId,
                ]));
                // Old parcels keep their real dates: the order "starts" on its inbound date.
                if ($inbound) {
                    $order->created_at = Carbon::parse($inbound)->setTimeFrom(now());
                }
                $order->save();

                $rows = [];
                if ($inbound && $newStatus !== 'pending') {
                    $rows[] = ['shipment_inbound', Carbon::parse($inbound)->setTime(12, 0), "Inbound (Google Sheet JOB {$job})"];
                }
                foreach ($rows as [$st, $at, $note]) {
                    OrderHistory::insert([
                        'order_id'   => $order->id,
                        'old_status' => null,
                        'new_status' => $st,
                        'notes'      => $note,
                        'changed_by' => null,
                        'created_at' => $at,
                    ]);
                }
            } else {
                $order->forceFill($this->onlyColumns('orders', $data))->save();
            }
            $info['order_id'] = $order->id;
            $this->touchedIds[] = $order->id;

            // ── one item per sheet row (CN numbers kept together) ─────────
            $itemData = [
                'product_name'          => ($row['goods'] ?? '') !== '' ? $row['goods'] : 'Shipment',
                'china_tracking_number' => $cnList ? implode(', ', $cnList) : null,
                'speedaf_tracking_number' => $pk,
                'quantity'              => $ctns ?: 1,
                'weight_kg'             => $cw,
                'actual_weight_kg'      => $gw,
                'chargeable_weight_kg'  => $cw,
                'rate_per_kg'           => $rate,
                'freight_amount'        => $bill,
                'length_cm'             => $l,
                'width_cm'              => $w,
                'height_cm'             => $h,
                'status'                => 'pending',
            ];
            $items = $order->items()->get();
            if ($items->count() === 1) {
                $items->first()->update($this->onlyItemColumns($itemData));
            } elseif ($items->isEmpty()) {
                OrderItem::create($this->onlyItemColumns($itemData + ['order_id' => $order->id]));
            }
            // (orders that were entered in the CRM with several items keep their items)

            $this->syncInvoice($order, $row, $bill, $received, $syncUserId);
        });

        return $info;
    }

    protected function onlyItemColumns(array $data): array
    {
        return $this->onlyColumns('order_items', $data);
    }

    /** Drop keys for columns this database doesn't have (schema grew lazily over time). */
    protected function onlyColumns(string $table, array $data): array
    {
        static $cols = [];
        if (!isset($cols[$table])) {
            try {
                $cols[$table] = array_flip(Schema::getColumnListing($table));
            } catch (\Throwable $e) {
                $cols[$table] = [];
            }
        }
        return $cols[$table] ? array_intersect_key($data, $cols[$table]) : $data;
    }

    protected function findOrder(string $job, ?string $pk, array $cnList): ?Order
    {
        $o = Order::where('sheet_job_no', $job)->first();
        if ($o) return $o;
        // same JOB # already used as the CRM order number (e.g. made earlier without the sync marker)
        $o = Order::where('order_number', $job)->first();
        if ($o) return $o;

        // Order entered by hand in the CRM before the sheet sync existed:
        // match by China tracking first, then by a PK number used by exactly one order.
        foreach ($cnList as $cn) {
            $ids = OrderItem::where('china_tracking_number', $cn)->pluck('order_id')->unique();
            $cands = Order::whereIn('id', $ids)->whereNull('sheet_job_no')->where('shipment_type', 'air')->get();
            if ($cands->count() === 1) return $cands->first();
        }
        if ($pk) {
            $cands = Order::where('speedaf_tracking_number', $pk)->whereNull('sheet_job_no')->where('shipment_type', 'air')->get();
            if ($cands->count() === 1) return $cands->first();
        }
        return null;
    }

    protected function resolveSales(string $name): ?User
    {
        $name = trim($name);
        if ($name === '') return null;
        $key = strtolower($name);
        if (array_key_exists($key, $this->userCache)) return $this->userCache[$key];

        $u = User::where('status', 'active')->whereRaw('LOWER(name) = ?', [$key])->first()
            ?? User::where('status', 'active')->whereRaw('LOWER(name) LIKE ?', [$key . ' %'])->orderBy('id')->first()
            ?? User::where('status', 'active')->whereRaw('LOWER(name) LIKE ?', ['%' . $key . '%'])->orderBy('id')->first();
        return $this->userCache[$key] = $u;
    }

    /**
     * Bill, total cost and profit follow from the per-kg rates:
     * bill = C.W × rate, total cost = C.W × cost/kg, profit = bill − total cost.
     * A value written in the sheet itself still wins.
     */
    public static function money(array $row): array
    {
        $cw        = self::num($row['charge_weight'] ?? 0) ?: self::num($row['gross_weight'] ?? 0);
        $rate      = self::num($row['rate'] ?? 0);
        $costRate  = self::num($row['cost_rate'] ?? 0);
        $bill      = self::num($row['bill'] ?? 0) ?: round($cw * $rate, 2);
        $totalCost = self::num($row['total_cost'] ?? 0) ?: round($cw * $costRate, 2);
        $profit    = trim((string) ($row['profit'] ?? '')) !== ''
            ? self::num($row['profit'])
            : ($bill > 0 && $totalCost > 0 ? round($bill - $totalCost, 2) : 0.0);

        return ['cw' => $cw, 'rate' => $rate, 'cost_rate' => $costRate,
                'bill' => $bill, 'total_cost' => $totalCost, 'profit' => $profit];
    }

    protected static function normPhone(?string $raw): string
    {
        $phone = preg_replace('/[^0-9+]/', '', (string) $raw);
        // Sheets drop the leading 0: 3175743047 → 03175743047
        return preg_match('/^3\d{9}$/', $phone) ? '0' . $phone : $phone;
    }

    /**
     * Existing CRM customer for this row, without creating anything:
     * 1) the customer picked in the Preview (saved by id), 2) same phone, 3) same name/mark.
     */
    public function findCustomer(array $row, ?int $branchId, ?int $pickedId = null): ?Customer
    {
        if ($pickedId) {
            $c = Customer::find($pickedId);
            if ($c) return $c;
        }
        $name  = trim($row['customer'] ?? '');
        $mark  = trim($row['mark'] ?? '');
        $phone = self::normPhone($row['phone'] ?? '');
        $display = $name !== '' ? $name : ($mark !== '' ? $mark : 'Unknown (sheet)');

        $c = null;
        if (strlen($phone) >= 10) {
            $c = Customer::where('mobile', 'LIKE', '%' . substr($phone, -10))->first();
        }
        return $c ?: Customer::whereRaw('LOWER(name) = ?', [strtolower($display)])
            ->when($branchId, fn ($q) => $q->orderByRaw('branch_id = ? DESC', [$branchId]))
            ->first();
    }

    protected function resolveCustomer(array $row, ?int $branchId, ?int $salesId, ?int $syncUserId, ?int $pickedId = null): Customer
    {
        $name  = trim($row['customer'] ?? '');
        $mark  = trim($row['mark'] ?? '');
        $phone = self::normPhone($row['phone'] ?? '');
        $display = $name !== '' ? $name : ($mark !== '' ? $mark : 'Unknown (sheet)');
        $key = ($pickedId ? "id:{$pickedId}" : strtolower($display)) . '|' . $phone;
        if (isset($this->customerCache[$key])) return $this->customerCache[$key];

        $c = $this->findCustomer($row, $branchId, $pickedId);
        if (!$c) {
            $c = Customer::create([
                'name'          => $display,
                'mobile'        => $phone,
                'whatsapp'      => $phone,
                'status'        => 'active',
                'source'        => 'offline',
                'service_type'  => 'air_cargo',
                'notes'         => $mark !== '' ? "Mark: {$mark} (imported from Google Sheet)" : 'Imported from Google Sheet',
                'assigned_to'   => $salesId,
                'created_by'    => $syncUserId,
                'branch_id'     => $branchId,
                'customer_code' => Customer::generateCode($branchId),
            ]);
        } elseif ($phone !== '' && empty($c->mobile)) {
            $c->update(['mobile' => $phone, 'whatsapp' => $c->whatsapp ?: $phone]);
        }
        return $this->customerCache[$key] = $c;
    }

    /**
     * Each sheet order gets one invoice (bill amount) and one payment row holding the
     * sheet's RECEIVED amount, kept in step on every sync. Invoices that already
     * existed in the CRM keep their own lines; only the sheet payment is synced.
     */
    protected function syncInvoice(Order $order, array $row, float $bill, float $received, ?int $syncUserId): void
    {
        if ($bill <= 0 && $received <= 0) return;

        $invoice = $order->invoice_id ? Invoice::find($order->invoice_id) : null;
        $ownedBySync = $invoice && str_contains((string) $invoice->notes, '[sheet-sync]');

        if (!$invoice) {
            $settings = InvoiceSetting::getSettings();
            $date = $order->inbound_date ? Carbon::parse($order->inbound_date)->toDateString() : now()->toDateString();
            $invoice = Invoice::create([
                'invoice_number'  => Invoice::generateNumber(),
                'customer_id'     => $order->customer_id,
                'order_id'        => $order->id,
                'invoice_date'    => $date,
                'due_date'        => Carbon::parse($date)->addDays($settings->default_due_days ?? 7)->toDateString(),
                'status'          => 'created',
                'discount_type'   => 'fixed',
                'discount_value'  => 0,
                'tax_percentage'  => 0,
                'currency'        => $settings->currency ?? 'PKR',
                'currency_symbol' => $settings->currency_symbol ?? 'Rs.',
                'notes'           => "Order: {$order->order_number} [sheet-sync]",
                'terms'           => $settings->default_terms ?? '',
                'paid_amount'     => 0,
                'created_by'      => $syncUserId,
                'branch_id'       => $order->branch_id,
            ]);
            $order->forceFill(['invoice_id' => $invoice->id])->save();
            $ownedBySync = true;
        }

        if ($ownedBySync) {
            $cw   = (float) $order->total_chargeable_weight;
            $rate = (float) $order->rate_per_kg;
            $invoice->items()->delete();
            InvoiceItem::create([
                'invoice_id'      => $invoice->id,
                'description'     => $order->cargo_description ?: 'Air Freight',
                'tracking_number' => $order->speedaf_tracking_number ?: $order->sheet_job_no,
                'quantity'        => $cw > 0 ? $cw : 1,
                'unit'            => 'kg',
                'unit_price'      => $cw > 0 ? $rate : $bill,
                'total'           => $bill,
                'pricing_basis'   => 'kg',
                'sort_order'      => 0,
            ]);
            $invoice->update([
                'customer_id' => $order->customer_id,
                'branch_id'   => $order->branch_id,
            ]);
        }

        // Sheet payment row (one per order, updated in place)
        $ref = 'SHEET-' . $order->sheet_job_no;
        $payment = InvoicePayment::where('invoice_id', $invoice->id)->where('reference_number', $ref)->first();
        if ($received > 0) {
            $payData = [
                'invoice_id'       => $invoice->id,
                'amount'           => $received,
                'payment_method'   => 'cash',
                'payment_date'     => $payment?->payment_date ?? now()->toDateString(),
                'reference_number' => $ref,
                'notes'            => 'Received amount from Google Sheet' . (($row['payment'] ?? '') !== '' ? " ({$row['payment']})" : ''),
                'created_by'       => $syncUserId,
            ];
            $payment ? $payment->update($payData) : InvoicePayment::create($payData);
        } elseif ($payment) {
            $payment->delete();
        }

        $paid = (float) InvoicePayment::where('invoice_id', $invoice->id)->sum('amount');
        $invoice->forceFill(['paid_amount' => $paid])->save();
        $invoice->load('items');
        $invoice->recalculate();
    }


    // ─────────────────────────────────────────────────────────────────────────
    // Preview edits (overrides)
    // ─────────────────────────────────────────────────────────────────────────
    public const EDITABLE_FIELDS = [
        'inbound_date', 'customer', 'phone', 'mark', 'goods', 'cn_tracking', 'pk_tracking', 'cartons',
        'gross_weight', 'size', 'vol_weight', 'charge_weight', 'rate', 'bill', 'last_mile',
        'cost_rate', 'total_cost', 'profit', 'received', 'balance', 'payment', 'sales_user_id', 'customer_id',
    ];

    protected ?array $overrideCache = null;

    public static function ensureOverridesTable(): void
    {
        try {
            if (!\App\Support\SchemaGuard::hasTable('sheet_overrides')) {
                Schema::create('sheet_overrides', function ($t) {
                    $t->id();
                    $t->string('job_no', 50);
                    $t->string('field', 40);
                    $t->text('value')->nullable();
                    $t->unsignedBigInteger('updated_by')->nullable();
                    $t->timestamps();
                    $t->unique(['job_no', 'field']);
                });
            }
        } catch (\Throwable $e) {
            Log::warning('AirSheetSync ensureOverridesTable failed: ' . $e->getMessage());
        }
    }

    public static function saveOverride(string $job, string $field, ?string $value, ?int $userId): void
    {
        self::ensureOverridesTable();
        $job = strtoupper(trim($job));
        $value = trim((string) $value);
        if ($value === '') {
            DB::table('sheet_overrides')->where('job_no', $job)->where('field', $field)->delete();
            return;
        }
        DB::table('sheet_overrides')->updateOrInsert(
            ['job_no' => $job, 'field' => $field],
            ['value' => $value, 'updated_by' => $userId, 'updated_at' => now(), 'created_at' => now()]
        );
    }

    protected function overridesFor(string $job): array
    {
        if ($this->overrideCache === null) {
            $this->overrideCache = [];
            try {
                self::ensureOverridesTable();
                foreach (DB::table('sheet_overrides')->get() as $o) {
                    $this->overrideCache[strtoupper($o->job_no)][$o->field] = (string) $o->value;
                }
            } catch (\Throwable $e) {
                // table unavailable — sync without edits
            }
        }
        return $this->overrideCache[$job] ?? [];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Entry point used by the command and the "Sync now" button
    // ─────────────────────────────────────────────────────────────────────────
    public function run(bool $dryRun = false, ?array $only = null): array
    {
        $url = self::normalizeUrl(Setting::get(self::SETTING_URL));
        if (!$url) {
            throw new \RuntimeException('No Google Sheet link saved yet (Air Orders → Sheet Sync).');
        }
        return $this->runCsv(self::fetchCsv($url), $dryRun, $only, true);
    }

    /** Same as run(), for CSV text that is already in hand (the Excel upload). */
    public function runCsv(string $csv, bool $dryRun = false, ?array $only = null, bool $recordLast = false): array
    {
        // Preview shows every row; the stored last-run log keeps only a few.
        $summary = $this->sync($csv, $dryRun, $dryRun ? null : 20, $only);
        if (!$dryRun) {
            // New/changed orders: read their full Speedaf history now, so every step gets
            // its real date (inbound, departed, customs, KHI, delivered) instead of today's.
            try {
                $ids = $this->touchedIds;
                if ($ids) {
                    $orders = Order::with('customer')->whereIn('id', $ids)
                        ->whereNotNull('speedaf_tracking_number')->where('speedaf_tracking_number', '!=', '')->get();
                    $r = app(SpeedafStatusUpdater::class)->refresh($orders);
                    $summary['speedaf_checked'] = $r['checked'];
                    $summary['speedaf_updated'] = $r['updated'];
                }
            } catch (\Throwable $e) {
                Log::warning('AirSheetSync: Speedaf history refresh failed: ' . $e->getMessage());
            }
            if ($recordLast) {
                $store = $summary;
                $store['preview'] = array_slice($store['preview'], 0, 20);
                $store['errors']  = array_slice($store['errors'], 0, 50);
                Setting::updateOrCreate(['key' => self::SETTING_LAST], ['value' => json_encode($store)]);
            }
        }
        return $summary;
    }
}
