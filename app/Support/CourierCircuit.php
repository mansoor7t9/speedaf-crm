<?php
namespace App\Support;

use Illuminate\Http\Client\Response;

/** Shared by the scheduler and web processes on this instance. No shipment data. */
final class CourierCircuit
{
    private const NAMES = ['tcs','speedaf'];

    private static function state(string $name, callable $edit)
    {
        if (!in_array($name,self::NAMES,true)) throw new \InvalidArgumentException();
        $file = null;
        try {
            if (!CrmMonitor::ready()) return null;
            $file = @fopen(CrmMonitor::directory()."/$name.json",'c+');
            if (!$file || !flock($file,LOCK_EX)) return null;
            $data = json_decode(stream_get_contents($file),true);
            $state = (is_array($data) ? $data : []) + ['count'=>0,'last'=>0,'until'=>0,'generation'=>0];
            $before = $state;
            $result = $edit($state);
            if ($state !== $before) {
                rewind($file);
                ftruncate($file,0);
                fwrite($file,json_encode($state));
            }
            return $result;
        } catch (\Throwable) {
            return null;
        } finally {
            if (is_resource($file)) fclose($file);
        }
    }

    public static function request(string $name, callable $send): ?Response
    {
        $ticket = self::state($name, function (&$s) {
            $now = time();
            if ($s['until'] > $now) return false;
            if ($s['until']) {
                // Allow one recovery probe. Release the file lock before network I/O.
                $s['until']=$now+60;
                ++$s['generation'];
            }
            return $s['generation'];
        });
        if ($ticket === false) return null;
        $failed = true;
        try {
            $response = $send();
            $failed = $response->serverError() || in_array($response->status(),[408,429],true);
            if ($response->successful()) {
                $body=$response->json();
                $failed = !is_array($body) || ($name==='tcs'
                    ? !array_key_exists('responseData',$body)
                    : !is_array($body['data'] ?? null));
            }
            return $response;
        } catch (\Illuminate\Http\Client\RequestException $e) {
            $failed = $e->response->serverError() || in_array($e->response->status(),[408,429],true);
            throw $e;
        } finally {
            if (is_int($ticket)) self::state($name,function (&$s) use ($ticket,$failed) {
                if ($s['generation'] !== $ticket) return;
                if (!$failed) {
                    $s['count']=$s['until']=$s['last']=0;
                    return;
                }
                $now=time();
                $s['count']=($now-$s['last']<=120 ? $s['count'] : 0)+1;
                $s['last']=$now;
                if ($s['count']>=3 || $s['until']) {
                    $s['until']=$now+60;
                    ++$s['generation'];
                }
            });
        }
    }

    public static function paused(): array
    {
        $paused=[];
        foreach (self::NAMES as $name) {
            $seconds=self::state($name,fn($s)=>$s['until']-time());
            if ($seconds>0) $paused[strtoupper($name)]=$seconds;
        }
        return $paused;
    }
}
