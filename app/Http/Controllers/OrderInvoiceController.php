<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderInvoiceSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class OrderInvoiceController extends Controller
{
    /** Direct-download invoice for one Air or Sea order. */
    public function download(Order $order)
    {
        $this->authorizeRecord($order);
        $order->load(['customer', 'items', 'assignedTo']);
        $s = OrderInvoiceSetting::current();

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
            $ctns   = (int) ($items->sum('cartons') ?: $order->total_pieces ?: $items->sum('quantity'));
            $pieces = (float) ($order->total_pieces ?: $items->sum('quantity'));
            $unit   = $order->charge_unit ?? 'kg';
            $rate   = (float) $order->charge_rate;
            $basis  = match ($unit) { 'cbm' => $cbm, 'piece' => $pieces, 'all_in' => 1.0, default => $gw };
            $cw     = null;
        } else {
            $ctns   = (int) ($order->total_pieces ?: $items->sum('quantity'));
            $cw     = (float) ($order->total_chargeable_weight ?: $gw);
            $unit   = ($order->charge_unit ?? 'kg') === 'piece' ? 'piece' : 'kg';
            $rate   = (float) ($order->rate_per_kg ?: $order->selling_price_per_kg ?: $order->charge_rate);
            $basis  = $unit === 'piece' ? (float) $ctns : $cw;
        }
        $amount = (float) $order->total_amount ?: round($basis * $rate, 2);

        $unitLabel = ['kg' => 'Per KG', 'piece' => 'Per Piece', 'cbm' => 'Per CBM', 'all_in' => 'All In'][$unit] ?? $unit;
        $basisLabel = ['kg' => 'KG', 'piece' => 'Pcs', 'cbm' => 'CBM', 'all_in' => ''][$unit] ?? '';

        $data = [
            'o' => $order, 's' => $s, 'isSea' => $isSea,
            'customer' => $order->customer,
            'inbound' => ($order->inbound_date ? \Carbon\Carbon::parse($order->inbound_date) : ($order->order_date ?? $order->created_at)),
            'trackings' => $trackings, 'cnCount' => $cn->count(),
            'ctns' => $ctns, 'gw' => $gw, 'cbm' => $cbm, 'cw' => $cw,
            'unit' => $unit, 'unitLabel' => $unitLabel, 'basis' => $basis, 'basisLabel' => $basisLabel,
            'rate' => $rate, 'amount' => $amount,
            'goods' => $order->cargo_description ?: $items->pluck('product_name')->filter()->unique()->join(', '),
            'mark' => $order->customer_reference,
            'statusLabel' => $isSea ? \App\Http\Controllers\TrackingApiController::seaStatusLabel(\App\Http\Controllers\TrackingApiController::resolveSeaStaffKey($order)) : ($order->status_label ?? ucfirst((string) $order->status)),
            'paid' => (bool) $order->payment_received,
            'invNo' => 'INV-' . ($order->sheet_job_no ?: $order->order_number),
            'lh' => $s->letterheadUri(),
        ];

        // dompdf needs a writable folder to register the bundled Comfortaa font.
        $fontDir = storage_path('fonts');
        if (!is_dir($fontDir)) { @mkdir($fontDir, 0775, true); }
        if (!is_dir($fontDir) || !is_writable($fontDir)) {
            $fontDir = sys_get_temp_dir() . '/dompdf-fonts';
            if (!is_dir($fontDir)) { @mkdir($fontDir, 0775, true); }
        }
        $pdf = Pdf::loadView('invoices.order_pdf', $data)->setOption(['font_dir' => $fontDir, 'font_cache' => $fontDir]);
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', $data['invNo']);
        return $pdf->download($name . '.pdf');
    }

    public function settings()
    {
        return view('invoices.order_settings', ['s' => OrderInvoiceSetting::current()]);
    }

    public function saveSettings(Request $request)
    {
        $request->validate([
            'bank_name' => 'nullable|string|max:120', 'account_title' => 'nullable|string|max:160',
            'account_number' => 'nullable|string|max:60', 'iban' => 'nullable|string|max:60',
            'payment_notice' => 'nullable|string|max:600',
            'footer_note'  => 'nullable|string|max:500',
            'letterhead'   => 'nullable|image|mimes:jpg,jpeg,png|max:6144',
            'margin_top'   => 'nullable|integer|min:10|max:90',
            'margin_bottom'=> 'nullable|integer|min:5|max:60',
        ]);
        $s = OrderInvoiceSetting::current();
        $d = [
            'bank_name' => $request->input('bank_name'), 'account_title' => $request->input('account_title'),
            'account_number' => $request->input('account_number'), 'iban' => $request->input('iban'),
            'payment_notice' => $request->input('payment_notice'),
            'footer_note'  => $request->input('footer_note'),
            'margin_top'   => $request->input('margin_top', 42),
            'margin_bottom'=> $request->input('margin_bottom', 22),
        ];
        if ($request->hasFile('letterhead')) {
            $f = $request->file('letterhead');
            $d['letterhead_data'] = base64_encode(file_get_contents($f->getRealPath()));
            $d['letterhead_mime'] = $f->getMimeType();
        }
        if ($request->has('reset_letterhead')) {
            $d['letterhead_data'] = null; $d['letterhead_mime'] = null;
        }
        $s->update($d);
        return back()->with('success', 'Invoice settings saved.');
    }
}
