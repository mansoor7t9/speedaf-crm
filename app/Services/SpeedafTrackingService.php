<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Talks to Speedaf's public tracking widget API (the same endpoint
 * https://speedaf.com/track uses). No API key / partner account needed —
 * it's the public consumer tracking lookup, discovered by inspecting the
 * network calls speedaf.com's own tracking page makes.
 *
 * NOTE: this is an undocumented public endpoint, not an official partner
 * API. It could change or start requiring auth without notice — the sync
 * command that uses this service is written to fail soft (skip and log)
 * rather than crash if that happens.
 */
class SpeedafTrackingService
{
    protected string $endpoint;
    protected int $batchSize;
    protected int $timeout;
    protected int $retries = 2;

    public function __construct()
    {
        $this->endpoint  = config('speedaf.endpoint', 'https://speedaf.com/publicservice/v1/api/express/track/listExpressTrack');
        $this->batchSize = (int) config('speedaf.batch_size', 40);
        $this->timeout   = (int) config('speedaf.timeout', 15);
    }

    /**
     * Look up the latest tracking event for each tracking number.
     *
     * @param  array<string> $mailNos
     * @return array<string, array{action:string,actionName:string,message:string,time:string}|null>
     *         keyed by the tracking number as given, null if Speedaf has no data for it
     */
    /** Shorter limits when a customer is waiting on the tracking page. */
    public function setTimeouts(int $timeout, int $retries): static
    {
        $this->timeout = $timeout;
        $this->retries = $retries;
        return $this;
    }

    public function track(array $mailNos): array
    {
        $mailNos = array_values(array_unique(array_filter($mailNos)));
        $results = [];

        foreach (array_chunk($mailNos, $this->batchSize) as $chunk) {
            $batchResults = $this->trackBatch($chunk);
            $results = $results + $batchResults;
        }

        return $results;
    }

    /**
     * @param  array<string> $mailNos  a single batch, already <= batchSize
     * @return array<string, array|null>
     */
    protected function trackBatch(array $mailNos): array
    {
        $out = array_fill_keys($mailNos, null);

        try {
            $response = \App\Support\CourierCircuit::request('speedaf', fn()=>Http::connectTimeout(min(4, max(1,$this->timeout)))->timeout($this->timeout)
                ->when($this->retries > 0, fn ($h) => $h->retry($this->retries, 500))
                ->acceptJson()
                ->post($this->endpoint, ['mailNoList' => $mailNos]));
            if ($response === null) return $out;

            if (!$response->successful()) {
                Log::warning('Speedaf tracking API returned a non-2xx response', [
                    'status' => $response->status(),
                    'count'  => count($mailNos),
                ]);
                return $out;
            }

            $json = $response->json();

            if (!($json['success'] ?? false) || !is_array($json['data'] ?? null)) {
                Log::warning('Speedaf tracking API returned success=false or no data', [
                    'error' => $json['error'] ?? null,
                ]);
                return $out;
            }

            foreach ($json['data'] as $entry) {
                $mailNo = $entry['mailNo'] ?? null;
                if (!$mailNo || !array_key_exists($mailNo, $out)) {
                    continue;
                }

                $tracks = $entry['tracks'] ?? [];
                if (empty($tracks)) {
                    continue; // no scan events yet for this number
                }

                // Defensively pick the most recent event by time rather than
                // trusting array order, in case Speedaf ever changes it.
                usort($tracks, fn ($a, $b) => strcmp($b['time'] ?? '', $a['time'] ?? ''));
                $latest = $tracks[0];

                // Full history, oldest first — used to rebuild real step dates.
                $events = array_reverse(array_map(fn ($t) => [
                    'action'  => (string) ($t['action'] ?? ''),
                    'actionName' => $t['actionName'] ?? '',
                    'raw'     => $t,   // everything Speedaf sent for this scan (place, org…) — kept for diagnosis
                    'message' => $t['msgEng'] ?? ($t['message'] ?? ''),
                    'time'    => $t['time'] ?? null,
                ], $tracks));

                $out[$mailNo] = [
                    'events'     => $events,
                    'action'     => (string) ($latest['action'] ?? ''),
                    'subAction'  => (string) ($latest['subAction'] ?? ''),
                    'actionName' => $latest['actionName'] ?? '',
                    'message'    => $latest['msgEng'] ?? ($latest['message'] ?? ''),
                    'time'       => $latest['time'] ?? null,
                ];
            }
        } catch (\Throwable $e) {
            Log::error('Speedaf tracking API call failed', [
                'error' => $e->getMessage(),
                'count' => count($mailNos),
            ]);
        }

        return $out;
    }
}
