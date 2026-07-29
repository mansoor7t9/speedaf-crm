<?php
namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class TrackingController extends Controller
{
    public function index()
    {
        return view('tracking.index');
    }

    public function search(Request $request)
    {
        Order::ensureShipperColumns();
        $request->validate(['query' => 'required|string|max:100']);
        $q = trim($request->input('query'));

        $order = Order::with(['customer', 'items', 'assignedTo', 'branch', 'history.changedBy'])
            ->where('order_number', $q)
            ->orWhere('speedaf_tracking_number', $q)
            ->orWhere('tcs_tracking_number', $q)
            ->orWhere('container_number', $q)
            ->orWhereHas('items', fn($qi) => $qi->where('china_tracking_number', $q))
            ->first();

        if (!$order) {
            return back()->with('error', 'No order found matching: ' . $q)->withInput();
        }

        return view('tracking.index', compact('order', 'q'));
    }

    public function exportPdf(Order $order)
    {
        $order->load(['customer', 'items', 'branch', 'history.changedBy']);
        $waybillNo = $order->speedaf_tracking_number ?: $order->order_number;
        $pdf = Pdf::loadView('tracking.pdf', compact('order', 'waybillNo'))->setPaper('a4', 'portrait');
        return $pdf->download("Waybill-{$waybillNo}.pdf");
    }
}
