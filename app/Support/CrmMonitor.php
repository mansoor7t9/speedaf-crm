<?php
namespace App\Support;

final class CrmMonitor
{
    public const SLOW = 2000;
    private const LIMIT = 524288;

    public static function directory(): string
    {
        return storage_path('app/private/crm-monitor');
    }

    public static function ready(): bool
    {
        $dir = self::directory();
        return (is_dir($dir) || @mkdir($dir, 0700, true) || is_dir($dir)) && is_writable($dir);
    }

    public static function alertSeconds(): int
    {
        return max(0, min(900, (int)@filemtime(self::directory().'/error')+900-time()));
    }

    // One bounded file per clock hour. Only code-defined route names are accepted.
    public static function record(string $route, int $status, int $ms, int $now): void
    {
        if (!self::ready()) return;
        $dir = self::directory();
        if ($status >= 500) @touch("$dir/error");
        $hour = intdiv($now,3600);
        $file = @fopen("$dir/".($hour%24).'.log','c+');
        if (!$file) return;
        try {
            if (!flock($file, LOCK_EX|LOCK_NB)) return;
            if (trim((string)fgets($file)) !== (string)$hour) {
                ftruncate($file,0);
                rewind($file);
                fwrite($file,"$hour\n");
            }
            fseek($file,0,SEEK_END);
            if (ftell($file) >= self::LIMIT) return;
            if (!preg_match('/^[a-zA-Z0-9_.-]{1,100}$/D',$route)) $route='other';
            fwrite($file,"$now $route $status $ms\n");
        } finally {
            fclose($file);
        }
    }

    private static function stats(array $bins): array
    {
        $count = array_sum($bins);
        $sum = $seen = $p95 = 0;
        ksort($bins,SORT_NUMERIC);
        foreach ($bins as $ms=>$n) {
            $sum += $ms*$n;
            if ($seen < ceil(.95*$count)) $p95 = $ms;
            $seen += $n;
        }
        return ['count'=>$count,'avg'=>$count ? (int)round($sum/$count) : 0,'p95'=>$p95];
    }

    public static function report(int $now, int $hours): array
    {
        $end = intdiv($now,3600);
        $start = $end-min(24,max(1,$hours))+1;
        $samples = $browser = $bins = $pages = $events = $rates = [];
        $errors = $slow = 0;
        $limited = false;
        for ($hour=$start;$hour<=$end;$hour++) {
            $path = self::directory().'/'.($hour%24).'.log';
            if (!is_file($path) || !($file=@fopen($path,'r'))) continue;
            try {
                if (trim((string)fgets($file)) !== (string)$hour) continue;
                if (fstat($file)['size'] >= self::LIMIT) $limited=true;
                while (($line=fgets($file)) !== false) {
                    if (!preg_match('/^(\d+) ([a-zA-Z0-9_.-]+) (\d{3}) (\d+)\n$/D',$line,$m)) continue;
                    [, $at, $route, $status, $ms] = $m;
                    if (preg_match('/^client\.(load|ttfb)\.(.+)$/D', $route, $parts)) {
                        [, $metric, $page] = $parts;
                        $samples[$page][$metric][$ms] = ($samples[$page][$metric][$ms] ?? 0)+1;
                        continue;
                    }
                    $bins[$ms] = ($bins[$ms] ?? 0)+1;
                    $rates[$route][$ms] = ($rates[$route][$ms] ?? 0)+1;
                    $pages[$route] ??= ['slow'=>0,'errors'=>0];
                    if ($ms>=self::SLOW) { ++$slow; ++$pages[$route]['slow']; }
                    if ($status>=500) { ++$errors; ++$pages[$route]['errors']; }
                    if ($ms>=self::SLOW || $status>=500) {
                        $events[]=compact('at','route','status','ms');
                        if (count($events)>12) array_shift($events);
                    }
                }
            } finally { fclose($file); }
        }
        foreach ($samples as $page=>$metrics) {
            if (empty($metrics['load'])) continue;
            $browser[$page] = self::stats($metrics['load']) + ['first'=>self::stats($metrics['ttfb'] ?? [])['avg']];
        }
        uasort($browser,fn($a,$b)=>$b['p95']<=>$a['p95']);
        foreach ($rates as $route=>$data) $pages[$route]+=self::stats($data);
        uasort($pages,fn($a,$b)=>$b['p95']<=>$a['p95']);
        return self::stats($bins)+compact('browser','pages','slow','errors','limited')+
            ['events'=>array_reverse($events),'from'=>$start*3600];
    }
}
