<?php
namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerLookupController extends Controller
{
    public function index()
    {
        return view('customer-lookup.index');
    }

    public function search(Request $request)
    {
        $request->validate(['query' => 'required|string|max:100']);
        $q = trim($request->query);

        $customers = Customer::with(['branch'])
            ->where('mobile', 'LIKE', "%$q%")
            ->orWhere('whatsapp', 'LIKE', "%$q%")
            ->orWhere('name', 'LIKE', "%$q%")
            ->orWhere('customer_code', 'LIKE', "%$q%")
            ->limit(10)->get();

        $selectedCustomer = null;
        $orders = collect();
        $complaints = collect();

        if ($request->has('customer_id')) {
            $selectedCustomer = Customer::with('branch')->find($request->customer_id);
            if ($selectedCustomer) {
                $orders = \App\Models\Order::with('assignedTo')
                    ->where('customer_id', $selectedCustomer->id)
                    ->latest()->get();

                $complaints = \App\Models\Complaint::with('assignedTo')
                    ->where('mobile', $selectedCustomer->mobile)
                    ->latest()->get();
            }
        }

        return view('customer-lookup.index', compact('customers', 'q', 'selectedCustomer', 'orders', 'complaints'));
    }
}
