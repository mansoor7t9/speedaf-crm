<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class CustomerExportController extends Controller
{
    // ── Excel Export ───────────────────────────────
    public function exportExcel(Customer $customer, Request $request)
    {
        $this->authorizeRecord($customer);
        $type = $request->get('type', 'orders');
        $customer->load(['orders.items', 'inquiries', 'quotations']);

        $filename = $customer->name . '_' . $type . '_' . date('Y-m-d') . '.xls';

        $html = '<html><head><meta charset="UTF-8"></head><body>';
        $html .= '<h2>' . $customer->name . ' — ' . ucfirst($type) . ' Export</h2>';
        $html .= '<p>Exported: ' . now()->format('d M Y H:i') . '</p>';

        if ($type === 'orders') {
            $html .= '<table border="1" cellpadding="5" cellspacing="0" style="border-collapse:collapse;width:100%;">';
            $html .= '<tr style="background:#2563eb;color:#fff;">
                <th>Order #</th>
                <th>Date</th>
                <th>Type</th>
                <th>CN Tracking</th>
                <th>Speedaf Tracking</th>
                <th>Goods</th>
                <th>Weight (kg)</th>
                <th>Amount (PKR)</th>
                <th>Status</th>
            </tr>';
            foreach ($customer->orders as $order) {
                $firstItem = $order->items->first();
                $goods = $order->items->pluck('product_name')->implode(', ');
                $html .= '<tr>
                    <td>' . $order->order_number . '</td>
                    <td>' . $order->created_at->format('d M Y') . '</td>
                    <td>' . strtoupper($order->shipment_type) . '</td>
                    <td>' . ($firstItem?->china_tracking_number ?? '—') . '</td>
                    <td>' . ($firstItem?->speedaf_tracking_number ?? '—') . '</td>
                    <td>' . $goods . '</td>
                    <td>' . number_format($order->total_weight_kg, 2) . '</td>
                    <td>' . number_format($order->total_amount) . '</td>
                    <td>' . str_replace(['✈️','🏭','🛃','🏢','🚚','✅','⏳','🏷️','💰','❌'], '', $order->status_label) . '</td>
                </tr>';
            }
            $html .= '</table>';

        } elseif ($type === 'inquiries') {
            $html .= '<table border="1" cellpadding="5" cellspacing="0" style="border-collapse:collapse;width:100%;">';
            $html .= '<tr style="background:#2563eb;color:#fff;">
                <th>Inquiry #</th><th>Date</th><th>Service</th>
                <th>Origin</th><th>Destination</th><th>Status</th><th>Notes</th>
            </tr>';
            foreach ($customer->inquiries as $inq) {
                $html .= '<tr>
                    <td>' . $inq->inquiry_number . '</td>
                    <td>' . $inq->created_at->format('d M Y') . '</td>
                    <td>' . ($inq->service_type ?? '—') . '</td>
                    <td>' . ($inq->origin_city ?? '—') . '</td>
                    <td>' . ($inq->destination_city ?? '—') . '</td>
                    <td>' . ucfirst($inq->status) . '</td>
                    <td>' . ($inq->notes ?? '—') . '</td>
                </tr>';
            }
            $html .= '</table>';

        } elseif ($type === 'quotations') {
            $html .= '<table border="1" cellpadding="5" cellspacing="0" style="border-collapse:collapse;width:100%;">';
            $html .= '<tr style="background:#2563eb;color:#fff;">
                <th>Quotation #</th><th>Date</th><th>Valid Until</th>
                <th>Amount (PKR)</th><th>Status</th>
            </tr>';
            foreach ($customer->quotations as $qt) {
                $html .= '<tr>
                    <td>' . $qt->quotation_number . '</td>
                    <td>' . $qt->created_at->format('d M Y') . '</td>
                    <td>' . ($qt->valid_until?->format('d M Y') ?? '—') . '</td>
                    <td>' . number_format($qt->total_amount ?? 0) . '</td>
                    <td>' . ucfirst($qt->status) . '</td>
                </tr>';
            }
            $html .= '</table>';
        }

        $html .= '</body></html>';

        return response($html)
            ->header('Content-Type', 'application/vnd.ms-excel')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    // ── PDF Export ─────────────────────────────────
    public function exportPdf(Customer $customer, Request $request)
    {
        $this->authorizeRecord($customer);
        $type = $request->get('type', 'orders');
        $customer->load(['orders.items', 'inquiries', 'quotations']);

        $pdf = Pdf::loadView('customers.export_pdf', compact('customer', 'type'))
            ->setPaper('a4', 'landscape');

        $filename = $customer->name . '_' . $type . '_' . date('Y-m-d') . '.pdf';
        return $pdf->download($filename);
    }
}
