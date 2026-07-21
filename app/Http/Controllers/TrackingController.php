<?php
namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function index()
    {
        return view('tracking.index');
    }

    public function search(Request $request)
    {
        $request->validate(['query' => 'required|string|max:100']);
        $q = trim($request->input('query'));

        $order = Order::with(['customer', 'items', 'assignedTo', 'branch', 'history'])
            ->where('order_number', $q)
            ->orWhere('speedaf_tracking_number', $q)
            ->orWhere('tcs_tracking_number', $q)
            ->orWhereHas('items', fn($qi) => $qi->where('china_tracking_number', $q))
            ->first();

        if (!$order) {
            return back()->with('error', 'No order found matching: ' . $q)->withInput();
        }

        return view('tracking.index', compact('order', 'q'));
    }
}
