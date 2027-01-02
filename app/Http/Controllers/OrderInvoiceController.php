<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\InvoiceSetting;
use Barryvdh\DomPDF\Facade\Pdf;

class OrderInvoiceController extends Controller
{
    /** Direct-download invoice for one Air or Sea order. */
    public function download(Order $order)
    {
        $user = request()->user();
        if ($user->isSalesManager()) {
            abort_unless(in_array($order->shipment_type, ['air','sea'], true) && (int)$order->assigned_to === (int)$user->id, 404);
        } else {
            $this->authorizeRecord($order);
        }
        $order->load(['customer', 'items', 'assignedTo']);
        if (request()->query('document')==='arrival') {
            abort_unless($order->customer || $order->pendingAirClient(),404,'Customer unavailable for this arrival slip.');
        } else {
            abort_if($order->pendingAirDetails(),422,'Complete client details and rates before invoicing.');
            abort_unless($order->customer,404,'Customer unavailable for this invoice.');
        }
        InvoiceSetting::ensureColumns();
        $s = InvoiceSetting::getSettings();
        $s->seedOrderInvoiceDefaults();

        if (request()->query('document')==='arrival') {
            abort_unless(in_array($order->shipment_type,['air','sea'],true),404);
            return $this->arrival($order,$s);
        }

        $isSea = $order->shipment_type === 'sea';
        $items = $order->items;

        // Chinese (supplier) trackings + the CPLE tracking — never the Speedaf ones.
        $cn = $items->pluck('china_tracking_number')->filter()
            ->flatMap(fn($c) => preg_split('/\s*,\s*/', $c))->map('trim')->filter()->unique()->values();
        $cple = collect([$order->cple_tracking_number])->filter()->unique()->values();
        $trackings = $cn->map(fn($t) => ['type' => 'China', 'no' => $t])
            ->merge($cple->map(fn($t) => ['type' => 'CPLE', 'no' => $t]));

        $gw  = (float) $order->total_weight_kg;
        $cbm = (float) $order->total_cbm;
        if ($isSea) {
            $order = \App\Support\SeaBilling::display($order);
            $ctns   = (int) ($items->sum('cartons') ?: $order->total_pieces ?: $items->sum('quantity'));
            $pieces = (float) ($order->total_pieces ?: $items->sum('quantity'));
            $unit   = $order->charge_unit ?? 'kg';
            $rate   = (float) $order->charge_rate;
            $basis  = match ($unit) { 'cbm' => $cbm, 'piece' => $pieces, 'all_in' => 1.0, default => $gw };
            $cw     = null;
        } else {
            $ctns   = (int) ($order->total_pieces ?: $items->sum('quantity'));
            $cw     = (float)$order->total_chargeable_weight ?: $gw;
            $unit   = in_array($order->charge_unit,['piece','all_in'],true) ? $order->charge_unit : 'kg';
            $rate   = (float)$order->rate_per_kg ?: (float)$order->selling_price_per_kg ?: (float)$order->charge_rate;
            $basis  = $unit === 'piece' ? (float) $ctns : ($unit==='all_in' ? 1 : $cw);
            if ($order->air_pricing) {
                $ctns=(int)collect($order->air_pricing['lines'])->sum('cartons') ?: $ctns;
            }
        }
        $amount = (float) $order->total_amount;
        if (!$isSea) {
            $quote=\App\Support\FreightInvoice::airQuote($order);
            if ($quote) {
                $cw=$basis=$quote['charge'];
                $rate=$quote['rate'];
                if (!$amount || (!$order->invoice_id && !$order->payment_received && !in_array($order->status,['payment_received','departed_for_tcs','delivered'],true))) {
                    $amount=round($quote['freight']+$order->shipmentExtras(),2);
                }
            } elseif (!$amount) {
                $amount=round(($order->air_pricing['bill'] ?? ($basis*$rate))+$order->shipmentExtras(),2);
            }
        }

        $unitLabel = ['kg' => 'Per KG', 'piece' => 'Per Piece', 'cbm' => 'Per CBM', 'all_in' => 'All In'][$unit] ?? $unit;
        $basisLabel = ['kg' => 'KG', 'piece' => 'Pcs', 'cbm' => 'CBM', 'all_in' => ''][$unit] ?? '';

        $invoice = $order->invoice_id ? $order->invoice : null;
        $paidAmount = $order->payment_received || $invoice?->status === 'paid'
            ? $amount : max(0, (float)$invoice?->paid_amount);
        $data = [
            'invoiceDate' => $invoice?->invoice_date ?? now('Asia/Karachi'),
            'paidAmount' => $paidAmount,
            'due' => max(0,round($amount-$paidAmount,2)),
            'rows' => \App\Support\FreightInvoice::rows($order,$amount,$rate),
            'pkTracking' => $items->pluck('speedaf_tracking_number')->prepend($order->speedaf_tracking_number)
                ->filter()->unique()->join(', '),
            'o' => $order, 's' => $s, 'isSea' => $isSea,
            'customer' => $order->customer,
            'inbound' => ($order->inbound_date ? \Carbon\Carbon::parse($order->inbound_date) : ($order->order_date ?? $order->created_at)),
            'trackings' => $trackings, 'cnCount' => $cn->count(),
            'ctns' => $ctns, 'gw' => $gw, 'cbm' => $cbm, 'cw' => $cw,
            'unit' => $unit, 'unitLabel' => $unitLabel, 'basis' => $basis, 'basisLabel' => $basisLabel,
            'rate' => $rate, 'amount' => $amount,
            'goods' => $order->cargo_description ?: $items->pluck('product_name')->filter()->unique()->join(', '),
            'mark' => $order->customer_reference ?: $items->pluck('mark')->filter()->unique()->join(', '),
            'statusLabel' => $isSea ? \App\Http\Controllers\TrackingApiController::seaStatusLabel(\App\Http\Controllers\TrackingApiController::resolveSeaStaffKey($order)) : ($order->status_label ?? ucfirst((string) $order->status)),
            'paid' => $paidAmount > 0 && round($paidAmount,2) >= round($amount,2),
            'invNo' => 'INV-' . ($order->sheet_job_no ?: $order->order_number),
            'logo' => $s->logoUri(), 'logoW' => $s->logoSizeMm()[0], 'logoH' => $s->logoSizeMm()[1], 'headerLines' => $s->headerLines(),
        ];

        // dompdf needs a writable folder to register the bundled Comfortaa font.
        $fontDir = storage_path('fonts');
        if (!is_dir($fontDir)) { @mkdir($fontDir, 0775, true); }
        if (!is_dir($fontDir) || !is_writable($fontDir)) {
            $fontDir = sys_get_temp_dir() . '/dompdf-fonts';
            if (!is_dir($fontDir)) { @mkdir($fontDir, 0775, true); }
        }
        // Recheck permissions and render current data before looking up a PDF.
        $html = view('invoices.order_pdf', $data)->render();
        $hash = hash('sha256', $html);
        $slot = 'invoice-pdf-v1-'.((int)$order->getKey() % 128);
        $bytes = null;
        try {
            $entry = \Illuminate\Support\Facades\Cache::store('file')->get($slot);
            if (($entry['hash'] ?? '') === $hash) {
                $bytes = \Illuminate\Support\Facades\Crypt::decryptString($entry['pdf']);
            }
        } catch (\Throwable) {
            // A missing cache or rotated key must not prevent downloads.
        }
        if ($bytes === null) {
            $bytes = Pdf::loadHTML($html)->setOption(['font_dir'=>$fontDir, 'font_cache'=>$fontDir])->output();
            if (strlen($bytes) <= 1048576) {
                try {
                    \Illuminate\Support\Facades\Cache::store('file')->put($slot, [
                        'hash'=>$hash, 'pdf'=>\Illuminate\Support\Facades\Crypt::encryptString($bytes),
                    ], 600);
                } catch (\Throwable) {
                    // Return the freshly rendered PDF even if the cache is unavailable.
                }
            }
        }
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', $data['invNo']);
        return response($bytes, 200, [
            'Content-Type'=>'application/pdf',
            'Content-Disposition'=>'attachment; filename="'.$name.'.pdf"',
            'Cache-Control'=>'private, no-store',
        ]);
    }

    private function arrival(Order $order, InvoiceSetting $settings)
    {
        $sea=$order->shipment_type==='sea';
        $items=$order->items->sortBy('id')->values();
        $lines=$sea ? [] : ($order->air_pricing['lines'] ?? []);
        $rows=[];
        $size=static fn($x,$y,$z)=>$x && $y && $z ? implode(' × ',[(float)$x,(float)$y,(float)$z]) : null;
        $dims=$size($order->carton_length_cm,$order->carton_width_cm,$order->carton_height_cm);
        foreach ($lines as $i=>$line) {
            $item=count($lines)===$items->count() ? $items->get($i) : null;
            $rows[]=[
                $line['name']??$order->cargo_description, ($line['cn']??'') ?: $item?->china_tracking_number,
                $line['cartons']??$item?->quantity, ($line['size']??'') ?: $dims,
                $line['gross']??null, $line['kg']??null,
            ];
        }
        if (!$lines) {
            foreach ($items as $item) {
                $rows[]=[
                    $item->product_name ?: $order->cargo_description, $item->china_tracking_number,
                    $item->cartons ?: ($sea ? null : $item->quantity),
                    $size($item->length_cm,$item->width_cm,$item->height_cm) ?: $dims,
                    (float)$item->actual_weight_kg ?: (float)$item->weight_kg,
                    $sea ? $item->cbm : $item->chargeable_weight_kg,
                ];
            }
        }
        $gross=(float)$order->total_weight_kg ?: array_sum(array_column($rows,4));
        $measure=($sea ? (float)$order->total_cbm : (float)$order->total_chargeable_weight)
            ?: array_sum(array_column($rows,5)) ?: ($sea ? null : $gross);
        $ctns=($lines ? array_sum(array_column($rows,2)) : $items->sum('cartons'))
            ?: $order->total_pieces ?: $items->sum('quantity');
        if (!$rows) $rows[]=[$order->cargo_description,null,$ctns,$dims,$gross,$measure];
        if (count($rows)===1) {
            $rows[0][2]=$ctns;
            $rows[0][4]=$gross;
            $rows[0][5]=$measure;
        }
        $job=$order->sheet_job_no ?: $order->order_number;
        $inbound=$order->inbound_date??$order->china_received_date;
        $customer=$order->customer;
        $billing=['Customer'=>$customer?->name ?? 'Client details pending','Company'=>$customer?->company_name,
            'Contact'=>$customer?->mobile,'Sales person'=>$order->assignedTo?->name];
        $shipment=['Job no.'=>$job,'Shipping mark'=>$order->customer_reference ?: $items->pluck('mark')->filter()->unique()->join(', '),
            'Warehouse'=>$order->origin_city,'Free storage'=>$inbound ? 'Till '.$inbound->copy()->addDays(5)->format('d M Y') : null];
        $tracking=$items->pluck('china_tracking_number')->filter()->unique()->join(', ');
        $data=compact('rows','sea','gross','measure','ctns','inbound','billing','shipment','tracking')+[
            'invNo'=>'WAS-'.$job,'logo'=>$settings->logoUri(),'logoW'=>$settings->logoSizeMm()[0],
            'headerLines'=>$settings->headerLines(),
        ];
        $filename=preg_replace('/[^A-Za-z0-9._-]+/','-',$data['invNo']).'.pdf';
        return Pdf::loadView('invoices.arrival',$data)->download($filename)->header('Cache-Control','private, no-store');
    }

    public function settings()
    {
        return redirect()->route('invoices.settings');
    }
}
