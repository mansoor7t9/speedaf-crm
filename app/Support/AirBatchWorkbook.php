<?php

namespace App\Support;

use DateTimeImmutable;
use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/** Bounded XLSX read/write for the dedicated Air inbound template; no formula evaluation. */
final class AirBatchWorkbook
{
    public const MAX_ROWS = 200;
    public const HEADERS = [
        "Inbound Date\n到仓日期", "CN Courier#\n国内运单号", "Shipping Mark\n唛头",
        "Packages\n收货件数", "G.W(KGS)\n毛重", "Size(cm)\n尺寸", "V.W\n体积重", "3PL Tracking\n尾程单号",
    ];
    public const KEYS = ['date','cn','mark','packages','gross','size','volume','tracking'];

    public static function template(string $path): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create template.');
        }
        $files = [
            '[Content_Types].xml' => '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Air inbound" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFF7900"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyAlignment="1"><alignment wrapText="1" vertical="center"/></xf></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
        ];
        $cells = '';
        foreach (self::HEADERS as $i => $header) {
            $cells .= '<c r="'.chr(65+$i).'1" s="2" t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars($header, ENT_XML1, 'UTF-8').'</t></is></c>';
        }
        $files['xl/worksheets/sheet1.xml'] = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols><col min="1" max="3" width="25" style="1" customWidth="1"/><col min="4" max="5" width="16" customWidth="1"/><col min="6" max="6" width="24" style="1" customWidth="1"/><col min="7" max="7" width="16" customWidth="1"/><col min="8" max="8" width="50" style="1" customWidth="1"/></cols><sheetData><row r="1" ht="32" customHeight="1">'.$cells.'</row></sheetData></worksheet>';
        foreach ($files as $name => $xml) $zip->addFromString($name, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'.$xml);
        if (!$zip->close()) throw new RuntimeException('Could not finish template.');
    }

    private static function xml(ZipArchive $zip, string $name, int $limit=4000000): DOMXPath
    {
        $stat = $zip->statName($name);
        if (!$stat || $stat['size'] > $limit) throw new RuntimeException('Missing or oversized Excel worksheet data.');
        $xml = $zip->getFromName($name, $limit + 1);
        if (!is_string($xml) || strlen($xml)>$limit || preg_match('/<!DOCTYPE|<!ENTITY/i',$xml)) throw new RuntimeException('Invalid Excel XML.');
        $doc = new DOMDocument();
        if (!@$doc->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT)) throw new RuntimeException('Invalid Excel XML.');
        return new DOMXPath($doc);
    }

    private static function text(DOMXPath $xp, DOMElement $node): string
    {
        $out='';
        foreach ($xp->query('.//*[local-name()="t" and not(ancestor::*[local-name()="rPh"])]',$node) as $t) $out.=$t->textContent;
        return $out;
    }

    public static function read(string $path): array
    {
        $zip=new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY)!==true) throw new RuntimeException('Choose a valid .xlsx workbook.');
        try {
            if ($zip->numFiles>1500) throw new RuntimeException('Excel file has too many parts.');
            $wb=self::xml($zip,'xl/workbook.xml',500000);
            $sheet=$wb->query('//*[local-name()="sheet"]')->item(0);
            if (!$sheet instanceof DOMElement) throw new RuntimeException('Workbook has no worksheet.');
            $rid=$sheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships','id');
            $rels=self::xml($zip,'xl/_rels/workbook.xml.rels',500000);
            $target=null;
            foreach ($rels->query('//*[local-name()="Relationship"]') as $rel) {
                if ($rel->getAttribute('Id')===$rid && $rel->getAttribute('TargetMode')!=='External') $target=$rel->getAttribute('Target');
            }
            $target=is_string($target)?(str_starts_with($target,'/')?ltrim($target,'/'):'xl/'.$target):'';
            if (!preg_match('~^xl/worksheets/[A-Za-z0-9_.-]+\.xml$~D',$target)) throw new RuntimeException('Unsupported Excel worksheet path.');
            $date1904=in_array($wb->query('//*[local-name()="workbookPr"]')->item(0)?->getAttribute('date1904'),['1','true'],true);
            $shared=[];
            if ($zip->locateName('xl/sharedStrings.xml')!==false) {
                $strings=self::xml($zip,'xl/sharedStrings.xml');
                foreach ($strings->query('//*[local-name()="si"]') as $si) $shared[]=self::text($strings,$si);
            }
            $xp=self::xml($zip,$target);
            $rows=[];$map=null;$rowCount=0;
            foreach ($xp->query('//*[local-name()="sheetData"]/*[local-name()="row"]') as $row) {
                $values=[];$types=[];
                foreach ($xp->query('./*[local-name()="c"]',$row) as $cell) {
                    if (!preg_match('/^([A-Z]{1,3})[1-9][0-9]*$/D',$cell->getAttribute('r'),$m)) continue;
                    $col=$m[1];$type=$cell->getAttribute('t');
                    $value=$xp->query('./*[local-name()="v"]',$cell)->item(0)?->textContent ?? '';
                    if ($xp->query('./*[local-name()="f"]',$cell)->length) throw new RuntimeException('Formula cells are not supported. Paste values only.');
                    if ($type==='s') {
                        if (!ctype_digit($value)||!array_key_exists((int)$value,$shared)) throw new RuntimeException('Invalid shared string in Excel.');
                        $value=$shared[(int)$value];
                    } elseif ($type==='inlineStr') $value=self::text($xp,$cell);
                    elseif ($type==='e') throw new RuntimeException('Excel contains an error cell. Fix it and upload again.');
                    $values[$col]=trim($value);$types[$col]=$type;
                }
                if (!array_filter($values,fn($v)=>$v!=='')) continue;
                if ($map===null) {
                    $map=[];
                    foreach ($values as $col=>$value) {
                        $header=strtolower(preg_replace('/[^A-Za-z0-9]/','',explode("\n",$value)[0]));
                        $aliases=['inbounddate'=>'date','cncourier'=>'cn','cncouriernumber'=>'cn','cntracking'=>'cn','shippingmark'=>'mark','packages'=>'packages','gwkgs'=>'gross','gwkg'=>'gross','sizecm'=>'size','vw'=>'volume','vwkg'=>'volume','3pltracking'=>'tracking','3pltrackingnumbers'=>'tracking'];
                        if (isset($aliases[$header])) {
                            if (in_array($aliases[$header],$map,true)) throw new RuntimeException('Duplicate template header.');
                            $map[$col]=$aliases[$header];
                        }
                    }
                    if (array_diff(self::KEYS,$map)) throw new RuntimeException('Headers do not match the Air template. Download the template first.');
                    continue;
                }
                if (++$rowCount>self::MAX_ROWS) throw new RuntimeException('Maximum '.self::MAX_ROWS.' parcels per workbook.');
                $data=array_fill_keys(self::KEYS,'');
                foreach ($map as $col=>$key) {
                    $v=$values[$col]??'';$type=$types[$col]??'';
                    if ($key==='date' && ($type===''||$type==='n') && preg_match('/^\d{1,6}(?:\.0+)?$/D',$v)) {
                        $serial=(int)$v;
                        if ($serial>0 && $serial<100000) $v=(new DateTimeImmutable($date1904?'1904-01-01':'1899-12-30'))->modify('+'.$serial.' days')->format('Y-m-d');
                    }
                    if (in_array($key,['cn','tracking'],true) && ($type===''||$type==='n') && $v!=='' && !preg_match('/^\d{1,15}$/D',$v)) {
                        throw new RuntimeException('Tracking numbers must be Text in Excel (no scientific notation or over-15-digit numeric cells). Row '.$row->getAttribute('r').'.');
                    }
                    if (strlen($v)>6000) throw new RuntimeException('A cell is too long.');
                    $data[$key]=$v;
                }
                if (!array_filter($data,fn($v)=>$v!=='')) continue;
                $data['row']=(int)$row->getAttribute('r');
                $rows[]=$data;
            }
            if (!$map) throw new RuntimeException('Excel header missing.');
            if (!$rows) throw new RuntimeException('No parcel rows found in the workbook.');
            return $rows;
        } finally {$zip->close();}
    }
}
