<?php
namespace App\Support;

final class PublicAssets
{
    // Only static, non-customer assets. Never include storage, uploads or generated documents.
    private const FILES = [
        'css/cple.css','css/workspace.css','css/air-orders.css','css/air-ledger.css','css/air-rates.css',
        'js/cple.js','js/cple-tables.js','js/crm-health.js','js/air-ledger.js','js/air-rates.js','js/sea-create.js',
        'fonts/Comfortaa-Regular.ttf','fonts/Comfortaa-Bold.ttf','images/branding/cple-logo.png',
    ];

    public static function version(): string
    {
        static $version;
        if ($version === null) {
            $parts = [];
            foreach (self::FILES as $file) {
                $path = public_path($file);
                $parts[] = is_file($path) ? hash_file('sha256', $path) : 'missing';
            }
            $version = substr(hash('sha256', implode(':', $parts)),0,24);
        }
        return $version;
    }

    public static function url(string $file): string
    {
        if (!in_array($file,self::FILES,true) || !is_file(public_path($file))) return asset($file);
        return url('/_crm-static/'.self::version().'/'.$file);
    }

    public static function serve(string $version,string $file)
    {
        abort_unless(in_array($file,self::FILES,true) && is_file(public_path($file)),404);
        if ($version !== self::version()) {
            return redirect(self::url($file))->header('Cache-Control','no-store');
        }
        $type = match(pathinfo($file, PATHINFO_EXTENSION)) {
            'css'=>'text/css; charset=UTF-8',
            'js'=>'application/javascript; charset=UTF-8',
            'ttf'=>'font/ttf',
            'png'=>'image/png',
        };
        return response()->file(public_path($file),[
            'Content-Type'=>$type,'Cache-Control'=>'public, max-age=31536000, immutable',
            'X-Content-Type-Options'=>'nosniff',
        ]);
    }
}
