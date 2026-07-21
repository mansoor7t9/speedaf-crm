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
        $q = trim($request->input('query'));

        $customers = Customer::with(['branch'])
            ->where('mobile', 'LIKE', "%$q%")
            ->orWhere('whatsapp', 'LIKE', "%$q%")
            ->orWhere('name', 'LIKE', "%$q%")
            ->orWhere('customer_code', 'LIKE', "%$q%")
            ->limit(10)->get();

        $selectedCustomer = null;
        $orders = collect();
        $complaints = collect();
        $invoices = collect();
        $stats = null;
        $spark = [];
        $tier = null;

        if ($request->has('customer_id')) {
            $selectedCustomer = Customer::with('branch')->find($request->customer_id);
            if ($selectedCustomer) {
                $orders = \App\Models\Order::with('assignedTo')
                    ->where('customer_id', $selectedCustomer->id)
                    ->latest()->get();

                $complaints = \App\Models\Complaint::with('assignedTo')
                    ->where('mobile', $selectedCustomer->mobile)
                    ->latest()->get();

                $invoices = \App\Models\Invoice::where('customer_id', $selectedCustomer->id)
                    ->latest('invoice_date')->get();

                // ── Profile analytics (derived) ────────
                $totalSpent   = (float) $invoices->where('status', 'paid')->sum('total_amount');
                $totalInvoiced= (float) $invoices->sum('total_amount');
                $outstanding  = (float) $invoices->whereIn('status', ['sent','partial','overdue'])->sum('balance_due');
                $orderCount   = $orders->count();
                $avgOrder     = $orderCount > 0 ? $totalInvoiced / $orderCount : 0;
                $airCount     = $orders->where('shipment_type','air')->count();
                $seaCount     = $orders->where('shipment_type','sea')->count();
                $deliveredCount = $orders->filter(fn($o) => ($o->shipment_type==='sea' ? $o->sea_status : $o->status) === 'delivered')->count();
                $onTimeRate   = $orderCount > 0 ? round($deliveredCount / $orderCount * 100, 1) : 0;
                $lastOrder    = $orders->first();
                $firstOrder   = $orders->last();
                $tenureDays   = $firstOrder ? $firstOrder->created_at->diffInDays(now()) : 0;
                $resolvedComplaints = $complaints->where('status','resolved')->count();
                $openComplaints     = $complaints->whereNotIn('status',['resolved'])->count();

                // Loyalty tier — derived from total spend (no existing feature, created here)
                if ($totalSpent >= 500000)      { $tier = ['Platinum', '#8b5cf6', 'bi-gem']; }
                elseif ($totalSpent >= 200000)  { $tier = ['Gold', '#f59e0b', 'bi-award-fill']; }
                elseif ($totalSpent >= 50000)   { $tier = ['Silver', '#94a3b8', 'bi-award']; }
                else                            { $tier = ['Bronze', '#c2703d', 'bi-award']; }

                $stats = [
                    'total_spent'    => $totalSpent,
                    'total_invoiced' => $totalInvoiced,
                    'outstanding'    => $outstanding,
                    'order_count'    => $orderCount,
                    'avg_order'      => $avgOrder,
                    'air_count'      => $airCount,
                    'sea_count'      => $seaCount,
                    'on_time_rate'   => $onTimeRate,
                    'tenure_days'    => $tenureDays,
                    'last_order_at'  => $lastOrder?->created_at,
                    'resolved_complaints' => $resolvedComplaints,
                    'open_complaints'     => $openComplaints,
                ];

                // Spend sparkline — last 6 months invoiced amount
                for ($i = 5; $i >= 0; $i--) {
                    $m = now()->subMonthsNoOverflow($i);
                    $spark[] = (float) $invoices->filter(fn($inv) => $inv->invoice_date && \Carbon\Carbon::parse($inv->invoice_date)->format('Y-m') === $m->format('Y-m'))->sum('total_amount');
                }
            }
        }

        return view('customer-lookup.index', compact('customers', 'q', 'selectedCustomer', 'orders', 'complaints', 'invoices', 'stats', 'spark', 'tier'));
    }
}
