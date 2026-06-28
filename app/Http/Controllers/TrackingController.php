<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function index()
    {
        return view('tracking.index');
    }

    public function search(Request $request)
    {
        $q = trim($request->get('q', ''));
        if (!$q) return back()->with('error', 'Please enter a tracking number or order number.');

        $user = auth()->user();

        // Search in orders
        $order = Order::with(['customer','items','history.changedBy','assignedTo','invoice'])
            ->when($user->isSales(), function($q) use ($user) {
                $q->where(function($q2) use ($user) {
                    $q2->where('created_by', $user->id)
                       ->orWhere('assigned_to', $user->id);
                });
            })
            ->where(function($query) use ($q) {
                $query->where('order_number', 'LIKE', "%$q%")
                      ->orWhere('speedaf_tracking_number', 'LIKE', "%$q%")
                      ->orWhere('tcs_tracking_number', 'LIKE', "%$q%");
            })
            ->first();

        // If not found in orders, search in items
        if (!$order) {
            $item = OrderItem::with('order.customer')
                ->where('china_tracking_number', 'LIKE', "%$q%")
                ->orWhere('speedaf_tracking_number', 'LIKE', "%$q%")
                ->orWhere('product_name', 'LIKE', "%$q%")
                ->first();

            if ($item) {
                $order = Order::with(['customer','items','history.changedBy','assignedTo','invoice'])
                    ->find($item->order_id);
            }
        }

        if (!$order) {
            return back()->withInput()->with('error', 'No shipment found for: ' . $q);
        }

        return view('tracking.result', compact('order', 'q'));
    }
}
