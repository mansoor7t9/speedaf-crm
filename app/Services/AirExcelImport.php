<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * Excel / CSV upload for Air orders.
 *
 * The staff fill the template, upload it, and the rows go through the very same
 * preview + sync as the Google Sheet. This class only turns the file into the CSV the
 * sheet sync already understands (JOB #, CN TRACKING, PK TRACKING, CTNS, GW KG, CTN SIZE CM,
 * VW KG, CW KG, RATE PER KG, COST/KG …). No library and no PHP zip extension needed: .xlsx is read/written by a small built-in zip routine.
 */
class AirExcelImport
{
    public const TEMPLATE_HEADERS = [
        'Chinese Tracking', 'Job Number', 'Sales', 'Speedaf Tracking', 'Customer', 'Goods', 'Cartons',
        'Weight (KG)', 'Carton Size (cm)', 'Cost per KG', 'Sell per KG', 'Inbound Date',
    ];

    /** normalized header → internal key (first match wins) */
    protected const ALIASES = [
        'cn'     => ['CHINESETRACKING', 'CHINATRACKING', 'CNTRACKING', 'CNCHINATRACKING', 'CN'],
        'job'    => ['JOBNUMBER', 'JOB', 'JOBNO'],
        'sales'  => ['SALES', 'SALESPERSON', 'SALESMAN'],
        'pk'     => ['SPEEDAFTRACKING', 'PKTRACKING', 'PK'],
        'cust'   => ['CUSTOMER', 'CUSTOMERNAME'],
        'goods'  => ['GOODS', 'GOODSNAME', 'PRODUCT', 'ITEM', 'DESCRIPTION'],
        'size'   => ['CARTONSIZECM', 'CARTONSIZE', 'CTNSIZECM', 'CTNSIZE', 'SIZE'],
        'ctns'   => ['CARTONS', 'CARTON', 'CTNS', 'CTN'],
        'gw'     => ['WEIGHTKG', 'WEIGHT', 'GWKG', 'GROSSWEIGHT'],
        'l'      => ['LENGTHCM', 'LENGTH', 'L'],
        'w'      => ['WIDTHCM', 'WIDTH', 'W'],
        'h'      => ['HEIGHTCM', 'HEIGHT', 'H'],
        'cost'   => ['COSTPERKG', 'COSTKG', 'COST'],
        'sell'   => ['SELLPERKG', 'SELLKG', 'SELL', 'RATEPERKG', 'RATE'],
        'inb'    => ['INBOUNDDATE', 'DATE'],
    ];

    // ───────────────────────── template ─────────────────────────

    /** A small .xlsx (headers + one example row + a notes line). */
    public static function templateXlsx(): string
    {
        $rows = [
            self::TEMPLATE_HEADERS,
            ['(example) YT7612345678901', '', 'Hammad', 'PK120146590355', 'Ali Raza', 'Power supply', 3, 48.6, '58*23*46', 5800, 7000, date('d-M-Y')],
            ['(example) Upar wali example row delete kar dein. Job Number khali chhor sakte hain. Carton Size L*W*H cm mein ek hi column mein likhein (jaise 58*23*46). Volume weight = Cartons × L × W × H ÷ 6000; gross se zyada ho to wahi charge hota hai.'],
        ];
        return self::buildXlsx($rows);
    }

    public static function buildXlsx(array $rows): string
    {
        $col = fn (int $i) => ($i >= 26 ? chr(64 + intdiv($i, 26)) : '') . chr(65 + $i % 26);
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols><col min="1" max="13" width="20" customWidth="1"/></cols><sheetData>';
        foreach ($rows as $r => $cells) {
            $xml .= '<row r="' . ($r + 1) . '">';
            foreach ($cells as $c => $v) {
                $ref = $col($c) . ($r + 1);
                if ($v === '' || $v === null) continue;
                if (is_int($v) || is_float($v)) {
                    $xml .= "<c r=\"{$ref}\"><v>{$v}</v></c>";
                } else {
                    $xml .= "<c r=\"{$ref}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">" . htmlspecialchars((string) $v, ENT_XML1) . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData></worksheet>';

        return self::zip([
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Air Orders" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>',
            'xl/worksheets/sheet1.xml' => $xml,
        ]);
    }

    // ── zip without the PHP zip extension (the live server does not have it) ──

    /** @param array<string,string> $files name => content; written uncompressed */
    public static function zip(array $files): string
    {
        $out = '';
        $central = '';
        $n = 0;
        foreach ($files as $name => $data) {
            $crc = crc32($data);
            $len = strlen($data);
            $off = strlen($out);
            $out .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, 0, 0x21, $crc, $len, $len, strlen($name), 0) . $name . $data;
            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, 0, 0x21, $crc, $len, $len, strlen($name), 0, 0, 0, 0, 0, $off) . $name;
            $n++;
        }
        return $out . $central . pack('VvvvvVVv', 0x06054b50, 0, 0, $n, $n, strlen($central), strlen($out), 0);
    }

    /** @return array<string,string> name => content (stored or deflated entries) */
    public static function unzip(string $bin): array
    {
        $eocd = strrpos($bin, "PK\x05\x06");
        if ($eocd === false) {
            throw new \RuntimeException('Ye Excel (.xlsx) file nahi lagti — template mein save karke dobara upload karein.');
        }
        $h = unpack('vdisk/vcdisk/vthis/vtotal/Vsize/Voffset', substr($bin, $eocd + 4, 18));
        $files = [];
        $p = $h['offset'];
        for ($i = 0; $i < $h['total']; $i++) {
            if (substr($bin, $p, 4) !== "PK\x01\x02") break;
            $c = unpack('vver/vneed/vflag/vmethod/vtime/vdate/Vcrc/Vcsize/Vsize/vnlen/velen/vclen/vdisk/vint/Vext/Vloc', substr($bin, $p + 4, 42));
            $name = substr($bin, $p + 46, $c['nlen']);
            $l = unpack('vnlen/velen', substr($bin, $c['loc'] + 26, 4));
            $raw = substr($bin, $c['loc'] + 30 + $l['nlen'] + $l['elen'], $c['csize']);
            if ($c['method'] === 0) {
                $files[$name] = $raw;
            } elseif ($c['method'] === 8) {
                $d = @gzinflate($raw);
                if ($d !== false) $files[$name] = $d;
            }
            $p += 46 + $c['nlen'] + $c['elen'] + $c['clen'];
        }
        return $files;
    }

    // ───────────────────────── reading ─────────────────────────

    /** @return array<int, array<int, string>> rows of cell text */
    public static function readRows(string $path, string $ext): array
    {
        $ext = strtolower($ext);
        if ($ext === 'xlsx') {
            return self::readXlsx($path);
        }
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($path));
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $csv);
        rewind($fh);
        $rows = [];
        while (($r = fgetcsv($fh, 0, ',', '"', '')) !== false) {
            $rows[] = array_map('strval', $r);
        }
        fclose($fh);
        return $rows;
    }

    protected static function readXlsx(string $path): array
    {
        $files = self::unzip((string) file_get_contents($path));
        $shared = [];
        if (isset($files['xl/sharedStrings.xml'])) {
            $x = @simplexml_load_string($files['xl/sharedStrings.xml']);
            if ($x) {
                foreach ($x->si as $si) {
                    $t = '';
                    if (isset($si->t)) {
                        $t = (string) $si->t;
                    } else {
                        foreach ($si->r as $r) $t .= (string) $r->t;
                    }
                    $shared[] = $t;
                }
            }
        }
        $sheetXml = $files['xl/worksheets/sheet1.xml'] ?? null;
        if ($sheetXml === null) {
            foreach ($files as $n => $data) {
                if (preg_match('#^xl/worksheets/[^/]+\.xml$#', $n)) { $sheetXml = $data; break; }
            }
        }
        if ($sheetXml === null || !($x = @simplexml_load_string($sheetXml))) {
            throw new \RuntimeException('Excel file mein sheet nahi mili.');
        }
        $rows = [];
        foreach ($x->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                if (!preg_match('/^([A-Z]+)/', (string) $c['r'], $m)) continue;
                $idx = 0;
                foreach (str_split($m[1]) as $ch) $idx = $idx * 26 + (ord($ch) - 64);
                $idx--;
                $type = (string) $c['t'];
                if ($type === 's') $val = $shared[(int) $c->v] ?? '';
                elseif ($type === 'inlineStr') $val = (string) ($c->is->t ?? '');
                else $val = (string) $c->v;
                $cells[$idx] = trim($val);
            }
            if ($cells) {
                $max = max(array_keys($cells));
                $line = [];
                for ($i = 0; $i <= $max; $i++) $line[] = $cells[$i] ?? '';
                $rows[] = $line;
            } else {
                $rows[] = [];
            }
        }
        return $rows;
    }

    // ───────────────────────── conversion ─────────────────────────

    /**
     * File rows → CSV text for AirSheetSyncService::sync().
     *
     * @return array{csv:string, rows:int, notes:array<int,string>}
     */
    public static function toSheetCsv(array $lines): array
    {
        // header row = the first row that names a tracking column
        $hIdx = null;
        $map = [];
        foreach ($lines as $i => $r) {
            $norm = array_map(fn ($c) => AirSheetSyncService::normHeader((string) $c), $r);
            $m = [];
            foreach (self::ALIASES as $key => $aliases) {
                foreach ($norm as $ci => $n) {
                    if ($n !== '' && in_array($n, $aliases, true) && !in_array($ci, $m, true)) { $m[$key] = $ci; break; }
                }
            }
            if (isset($m['pk']) || isset($m['cn']) || isset($m['job'])) { $hIdx = $i; $map = $m; break; }
            if ($i > 15) break;
        }
        if ($hIdx === null) {
            throw new \RuntimeException('Header row nahi mili. Template download karke usi ke columns use karein (Speedaf Tracking / Chinese Tracking / Job Number).');
        }

        $out = [['JOB #', 'INBOUND DATE', 'SALES', 'CUSTOMER', 'GOODS', 'CN TRACKING', 'PK TRACKING', 'CTNS', 'GW KG', 'CTN SIZE CM', 'VW KG', 'CW KG', 'RATE PER KG', 'COST/KG']];
        $notes = [];
        $seen = [];
        for ($i = $hIdx + 1; $i < count($lines); $i++) {
            $r = $lines[$i];
            $g = fn (string $k) => isset($map[$k]) ? trim((string) ($r[$map[$k]] ?? '')) : '';
            if (!array_filter($r, fn ($v) => trim((string) $v) !== '')) continue;
            if (str_starts_with($g('cn') ?: $g('job') ?: $g('pk'), '(example')) continue;   // the template's example/notes line
            $pk  = strtoupper(preg_replace('/\s+/', '', $g('pk')));
            $cn  = $g('cn');
            $job = strtoupper(trim($g('job')));
            if ($job === '') {
                // no job number given: a stable one from the tracking, so uploading the same file again updates, never duplicates
                $base = $pk !== '' ? $pk : strtoupper(preg_replace('/\s+/', '', explode(',', str_replace(["\n", ';'], ',', $cn))[0]));
                if ($base === '') {
                    $notes[] = 'Line ' . ($i + 1) . ': Job Number, Speedaf Tracking aur Chinese Tracking teeno khali — row chhor di.';
                    continue;
                }
                $job = 'XL-' . $base;
            }
            if (isset($seen[$job])) { $notes[] = "Line " . ($i + 1) . ": {$job} dobara aaya — pehli row hi use hogi."; continue; }
            $seen[$job] = true;

            $ctns = AirSheetSyncService::num($g('ctns'));
            $gw   = AirSheetSyncService::num($g('gw'));
            // one column "10*1*13" (L*W*H); the old separate Length / Width / Height columns still work
            [$L, $W, $H] = array_map(fn ($v) => (float) $v, AirSheetSyncService::dims($g('size')));
            if (!($L > 0 && $W > 0 && $H > 0)) {
                $L = AirSheetSyncService::num($g('l')); $W = AirSheetSyncService::num($g('w')); $H = AirSheetSyncService::num($g('h'));
                if ($g('size') !== '' && !($L > 0)) {
                    $notes[] = 'Line ' . ($i + 1) . ": Carton Size \"{$g('size')}\" samajh nahi aaya — L*W*H likhein (jaise 58*23*46).";
                }
            }
            $vw = ($L > 0 && $W > 0 && $H > 0) ? round(max($ctns, 1) * $L * $W * $H / 6000, 2) : 0.0;
            $cw = max($gw, $vw);
            $size = ($L > 0 && $W > 0 && $H > 0) ? self::fmt($L) . '×' . self::fmt($W) . '×' . self::fmt($H) : '';

            $out[] = [
                $job, self::dateText($g('inb')), $g('sales'), $g('cust'), $g('goods'), $cn, $pk,
                $ctns > 0 ? self::fmt($ctns) : '', $gw > 0 ? self::fmt($gw) : '', $size,
                $vw > 0 ? self::fmt($vw) : '', $cw > 0 ? self::fmt($cw) : '',
                self::cleanNum($g('sell')), self::cleanNum($g('cost')),
            ];
        }
        if (count($out) === 1) {
            throw new \RuntimeException('File mein koi order row nahi mili.');
        }

        $fh = fopen('php://temp', 'r+');
        foreach ($out as $row) fputcsv($fh, $row, ',', '"', '');
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);
        return ['csv' => $csv, 'rows' => count($out) - 1, 'notes' => $notes];
    }

    protected static function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
    }

    protected static function cleanNum(string $v): string
    {
        $n = AirSheetSyncService::num($v);
        return $n > 0 ? self::fmt($n) : '';
    }

    /** Excel stores dates as day numbers (46000 ≈ 2026); text dates go through the sync's own parser. */
    protected static function dateText(string $v): string
    {
        $v = trim($v);
        if ($v === '') return '';
        if (preg_match('/^\d{5}(\.\d+)?$/', $v) && (float) $v > 20000 && (float) $v < 80000) {
            return Carbon::create(1899, 12, 30)->addDays((int) floor((float) $v))->format('d-M-Y');
        }
        return $v;
    }
}
