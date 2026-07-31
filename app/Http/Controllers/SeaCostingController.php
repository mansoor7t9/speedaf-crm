<?php

namespace App\Http\Controllers;

use App\Models\SeaCostingQuery;
use App\Models\SeaCostingItem;
use App\Models\SeaCostingActivity;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class SeaCostingController extends Controller
{
    public function __construct()
    {
        SeaCostingQuery::ensureTables();
        SeaCostingItem::ensureTable();
        SeaCostingActivity::ensureTable();
    }

    protected function scopedQuery()
    {
        $user = auth()->user();
        $q = SeaCostingQuery::with(['customer', 'salesPerson', 'costingUser', 'branch']);

        // Site-wise isolation: everyone sees only their own branch's queries,
        // unless they have cross-branch visibility (HQ / Finance dept — same
        // pattern used for Customers/Orders/Invoices elsewhere in the app)
        if (!$user->seesAllBranches()) {
            $q->where('branch_id', $user->branch_id);
        }
        return $q;
    }

    public function index(Request $request)
    {
        $base = $this->scopedQuery();

        $stats = [
            'pending'   => (clone $base)->whereIn('status', ['draft', 'submitted'])->count(),
            'under_review' => (clone $base)->where('status', 'under_review')->count(),
            'completed' => (clone $base)->whereIn('status', ['costing_completed', 'approved', 'quotation_sent', 'accepted'])->count(),
            'converted' => (clone $base)->where('status', 'converted')->count(),
            'revenue'   => (clone $base)->where('status', 'converted')->sum('quotation_ddp_price'),
            'profit'    => (clone $base)->where('status', 'converted')->get()->sum(fn($q) => ($q->quotation_ddp_price ?? 0) - ($q->company_cost ?? 0)),
        ];

        $query = $this->scopedQuery();
        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q->where('query_id', 'LIKE', "%$s%")
                ->orWhere('customer_name', 'LIKE', "%$s%")
                ->orWhere('hs_code', 'LIKE', "%$s%"));
        }
        if ($f = $request->get('status')) $query->where('status', $f);

        $queries = $query->latest()->paginate(15)->withQueryString();

        // Last 14 days volume for the dashboard chart
        $daily = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $daily[$day->format('d M')] = (clone $base)->whereDate('created_at', $day->toDateString())->count();
        }

        $customers = Customer::orderBy('name')->get();

        return view('sea-costing.index', compact('stats', 'queries', 'daily', 'customers'));
    }

    public function create()
    {
        // The old dedicated page has been replaced by a modal on the dashboard
        return redirect()->route('sea-costing.index');
    }

    // ── Sea Query Lookup — search past queries for reference pricing ──
    public function lookup(Request $request)
    {
        $results = collect();
        $searched = false;

        if ($s = $request->get('search')) {
            $searched = true;
            $query = $this->scopedQuery()->with('items');

            // Split into individual keywords so searching "SCQ-2026 Cotton" (query ID
            // AND goods name together) finds a match on EITHER — broader OR-matching
            // means more relevant results show up, not fewer.
            $terms = array_filter(preg_split('/\s+/', trim($s)));

            $query->where(function ($outer) use ($terms) {
                foreach ($terms as $term) {
                    $outer->orWhere('query_id', 'LIKE', "%$term%")
                          ->orWhere('customer_name', 'LIKE', "%$term%")
                          ->orWhereHas('customer', fn($c) => $c->where('company_name', 'LIKE', "%$term%"))
                          ->orWhereHas('items', fn($i) => $i->where('goods_name', 'LIKE', "%$term%"));
                }
            });

            $results = $query->latest()->limit(50)->get();
        }

        return view('sea-costing.lookup', compact('results', 'searched'));
    }

    // ── Sea Costing Workspace — dedicated filtered view for the Costing Team ──
    public function workspace(Request $request)
    {
        $user = auth()->user();
        abort_unless($user->isCostingTeam() || $user->isAdmin(), 403);

        // Grouped status buckets for the filter pills
        $statusGroups = [
            'pending'   => ['submitted', 'under_review'],
            'completed' => ['costing_completed', 'approved', 'quotation_sent', 'accepted', 'converted'],
            'incomplete'=> ['draft'],
        ];

        // Costing is a centralized function — Costing Team sees queries from
        // every site by default (with an optional site filter), unlike Sales
        // Team's strict per-branch isolation on the main Sea Costing page.
        $base = SeaCostingQuery::query();
        if ($b = $request->get('branch_id'))   $base->where('branch_id', $b);
        if ($f = $request->get('date_from'))   $base->whereDate('created_at', '>=', $f);
        if ($t = $request->get('date_to'))     $base->whereDate('created_at', '<=', $t);
        if ($s = $request->get('search')) {
            $base->where(fn($q) => $q->where('query_id', 'LIKE', "%$s%")->orWhereHas('salesPerson', fn($sp) => $sp->where('name', 'LIKE', "%$s%")));
        }

        $counts = [
            'all'        => (clone $base)->count(),
            'pending'    => (clone $base)->whereIn('status', $statusGroups['pending'])->count(),
            'completed'  => (clone $base)->whereIn('status', $statusGroups['completed'])->count(),
            'incomplete' => (clone $base)->whereIn('status', $statusGroups['incomplete'])->count(),
        ];

        $view = $request->get('view', 'pending'); // default tab
        $query = (clone $base)->with(['salesPerson', 'costingCompletedBy', 'branch', 'items']);
        if (isset($statusGroups[$view])) {
            $query->whereIn('status', $statusGroups[$view]);
        }
        // 'all' -> no extra status filter

        $queries = $query->latest()->paginate(20)->withQueryString();
        $branches = \App\Models\Branch::orderBy('name')->get();

        $myQueue = SeaCostingQuery::where('costing_user_id', $user->id)->whereIn('status', ['under_review'])->count();

        return view('sea-costing.workspace', compact('queries', 'branches', 'myQueue', 'counts', 'view'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id'     => 'nullable|exists:customers,id',
            'customer_name'   => 'required|string|max:150',
            'customer_mobile' => 'required|string|max:20',
            'customer_email'  => 'nullable|email|max:150',
            'origin_city'     => 'nullable|string|max:100',
            'items'           => 'required|array|min:1',
            'items.*.goods_name'      => 'required|string|max:150',
            'items.*.quantity'        => 'nullable|integer|min:0',
            'items.*.gross_weight'    => 'nullable|numeric|min:0',
            'items.*.cbm'             => 'nullable|numeric|min:0',
            'items.*.value'           => 'nullable|numeric|min:0',
            'items.*.purpose_of_use'  => 'nullable|string|max:150',
            'items.*.material'        => 'nullable|string|max:150',
            'items.*.packing_list'    => 'nullable|file|mimes:pdf,xlsx,xls,jpg,jpeg,png|max:10240',
            'items.*.product_picture' => 'nullable|image|max:5120',
        ]);

        $totalQuantity = collect($request->items)->sum('quantity');
        $totalWeight   = collect($request->items)->sum('gross_weight');
        $totalCbm      = collect($request->items)->sum('cbm');
        // Standard sea freight W/M rule: chargeable = greater of (weight in tons) or CBM, at 1000kg = 1 revenue ton
        $chargeable    = max($totalWeight / 1000, $totalCbm);

        $sq = SeaCostingQuery::create([
            'query_id'          => SeaCostingQuery::generateQueryId(),
            'customer_id'       => $request->customer_id,
            'customer_name'     => $request->customer_name,
            'customer_mobile'   => $request->customer_mobile,
            'customer_email'    => $request->customer_email,
            'origin_city'       => $request->origin_city,
            'destination_city'  => $request->destination_city ?: 'Karachi',
            'status'            => 'draft',
            'branch_id'         => auth()->user()->branch_id,
            'sales_person_id'   => auth()->id(),
            'total_pieces'      => $totalQuantity,
            'total_gross_weight'=> $totalWeight,
            'total_cbm'         => $totalCbm,
            'chargeable_weight' => $chargeable,
            'notes'             => $request->notes,
        ]);

        foreach ($request->items as $i => $item) {
            if (empty($item['goods_name'])) continue;

            $packingListPath = null;
            if ($request->hasFile("items.$i.packing_list")) {
                $packingListPath = $request->file("items.$i.packing_list")->store('sea-costing/packing-lists', 'public');
            }
            $picturePath = null;
            if ($request->hasFile("items.$i.product_picture")) {
                $picturePath = $request->file("items.$i.product_picture")->store('sea-costing/product-pictures', 'public');
            }

            SeaCostingItem::create([
                'query_id'              => $sq->id,
                'goods_name'            => $item['goods_name'],
                'quantity'              => $item['quantity'] ?? 0,
                'gross_weight'          => $item['gross_weight'] ?? 0,
                'cbm'                   => $item['cbm'] ?? 0,
                'value'                 => $item['value'] ?? 0,
                'purpose_of_use'        => $item['purpose_of_use'] ?? null,
                'material'              => $item['material'] ?? null,
                'packing_list_path'     => $packingListPath,
                'product_picture_path'  => $picturePath,
            ]);
        }

        SeaCostingActivity::log($sq->id, 'created', 'Query created by ' . auth()->user()->name);

        return redirect()->route('sea-costing.show', $sq)->with('success', "Sea Costing Query {$sq->query_id} created!");
    }

    public function show(SeaCostingQuery $seaCosting)
    {
        $seaCosting->load(['items', 'customer', 'salesPerson', 'costingUser', 'approvedBy', 'activities.user', 'convertedOrder']);
        $costingTeam = User::where('role', 'costing_team')->where('status', 'active')->get();
        return view('sea-costing.show', ['q' => $seaCosting, 'costingTeam' => $costingTeam]);
    }

    // Draft -> Submitted
    public function submit(SeaCostingQuery $seaCosting)
    {
        abort_unless($seaCosting->status === 'draft', 403);
        $seaCosting->update(['status' => 'submitted']);
        SeaCostingActivity::log($seaCosting->id, 'submitted', 'Sent for costing review');
        return back()->with('success', 'Query submitted for costing review.');
    }

    // Submitted -> Under Review (a costing team member claims it)
    public function claim(SeaCostingQuery $seaCosting)
    {
        abort_unless(in_array($seaCosting->status, ['submitted']), 403);
        $seaCosting->update(['status' => 'under_review', 'costing_user_id' => auth()->id()]);
        SeaCostingActivity::log($seaCosting->id, 'claimed', auth()->user()->name . ' started reviewing this query');
        return back()->with('success', 'You are now reviewing this query.');
    }

    // Under Review -> Costing Completed (fills customs + freight + cost + quotation options)
    public function saveCosting(Request $request, SeaCostingQuery $seaCosting)
    {
        abort_unless(in_array($seaCosting->status, ['under_review', 'costing_completed']), 403);

        $request->validate([
            'hs_code'              => 'nullable|string|max:30',
            'valuation_ruling'     => 'nullable|string|max:100',
            'duty_percent'         => 'nullable|numeric|min:0',
            'sales_tax_percent'    => 'nullable|numeric|min:0',
            'other_taxes_amount'   => 'nullable|numeric|min:0',
            'freight_rate_per_cbm' => 'nullable|numeric|min:0',
            'freight_rate_per_kg'  => 'nullable|numeric|min:0',
            'min_margin_percent'   => 'nullable|numeric|min:0',
            'quotation_ddp_price'         => 'nullable|numeric|min:0',
            'quotation_warehouse_price'   => 'nullable|numeric|min:0',
            'quotation_freight_only_price'=> 'nullable|numeric|min:0',
        ]);

        $totalItemValue = $seaCosting->items->sum('value');
        $dutyAmount     = $totalItemValue * ((float) $request->duty_percent / 100);
        $salesTaxAmount = ($totalItemValue + $dutyAmount) * ((float) $request->sales_tax_percent / 100);

        $freightCost = max(
            $seaCosting->total_cbm * (float) $request->freight_rate_per_cbm,
            $seaCosting->total_gross_weight * (float) $request->freight_rate_per_kg
        );

        $companyCost = $freightCost + $dutyAmount + $salesTaxAmount + (float) $request->other_taxes_amount;

        $seaCosting->update([
            'hs_code'              => $request->hs_code,
            'valuation_ruling'     => $request->valuation_ruling,
            'duty_percent'         => $request->duty_percent,
            'duty_amount'          => round($dutyAmount, 2),
            'sales_tax_percent'    => $request->sales_tax_percent,
            'sales_tax_amount'     => round($salesTaxAmount, 2),
            'other_taxes_amount'   => $request->other_taxes_amount,
            'freight_rate_per_cbm' => $request->freight_rate_per_cbm,
            'freight_rate_per_kg'  => $request->freight_rate_per_kg,
            'company_cost'         => round($companyCost, 2),
            'min_margin_percent'   => $request->min_margin_percent ?: 10,
            'quotation_ddp_price'         => $request->quotation_ddp_price,
            'quotation_warehouse_price'   => $request->quotation_warehouse_price,
            'quotation_freight_only_price'=> $request->quotation_freight_only_price,
            'status'               => 'costing_completed',
            'costing_completed_by' => auth()->id(),
            'costing_completed_at' => now(),
        ]);

        SeaCostingActivity::log($seaCosting->id, 'costing_completed', 'Cost breakdown & pricing saved — sent for manager approval');
        return back()->with('success', 'Costing saved and sent for approval!');
    }

    // Costing Completed -> Approved / back to Under Review with reason
    public function approve(SeaCostingQuery $seaCosting)
    {
        abort_unless($seaCosting->status === 'costing_completed', 403);
        $seaCosting->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);
        SeaCostingActivity::log($seaCosting->id, 'approved', auth()->user()->name . ' approved the costing & quotation');
        return back()->with('success', 'Costing approved!');
    }

    public function reject(Request $request, SeaCostingQuery $seaCosting)
    {
        abort_unless($seaCosting->status === 'costing_completed', 403);
        $request->validate(['rejected_reason' => 'required|string|max:500']);
        $seaCosting->update(['status' => 'under_review', 'rejected_reason' => $request->rejected_reason]);
        SeaCostingActivity::log($seaCosting->id, 'rejected', auth()->user()->name . ' sent back: ' . $request->rejected_reason);
        return back()->with('success', 'Sent back to costing team for revision.');
    }

    // Approved -> Quotation Sent
    public function sendQuotation(Request $request, SeaCostingQuery $seaCosting)
    {
        abort_unless($seaCosting->status === 'approved', 403);
        $request->validate(['selected_quotation_type' => 'required|in:ddp,warehouse,freight_only']);
        $seaCosting->update([
            'status' => 'quotation_sent',
            'selected_quotation_type' => $request->selected_quotation_type,
            'quotation_sent_at' => now(),
        ]);
        SeaCostingActivity::log($seaCosting->id, 'quotation_sent', 'Quotation (' . $request->selected_quotation_type . ') sent to customer');
        return back()->with('success', 'Quotation sent to customer!');
    }

    // Quotation Sent -> Accepted
    public function markAccepted(SeaCostingQuery $seaCosting)
    {
        abort_unless($seaCosting->status === 'quotation_sent', 403);
        $seaCosting->update(['status' => 'accepted', 'accepted_at' => now()]);
        SeaCostingActivity::log($seaCosting->id, 'accepted', 'Customer accepted the quotation');
        return back()->with('success', 'Marked as accepted by customer!');
    }

    // Accepted -> Converted (creates a real Sea Order, no duplicate data entry)
    public function convert(SeaCostingQuery $seaCosting)
    {
        abort_unless($seaCosting->status === 'accepted', 403);

        $customer = $seaCosting->customer_id
            ? Customer::find($seaCosting->customer_id)
            : Customer::create([
                'customer_code' => Customer::generateCode(auth()->user()->branch_id),
                'name'          => $seaCosting->customer_name,
                'mobile'        => $seaCosting->customer_mobile,
                'email'         => $seaCosting->customer_email,
                'service_type'  => 'sea_cargo',
                'source'        => 'offline',
                'status'        => 'active',
                'created_by'    => auth()->id(),
                'branch_id'     => auth()->user()->branch_id,
            ]);

        $order = Order::create([
            'order_number'      => 'SPD-' . now()->format('ym') . '-' . str_pad(Order::count() + 1, 4, '0', STR_PAD_LEFT),
            'customer_id'       => $customer->id,
            'shipment_type'     => 'sea',
            'sea_status'        => 'pending',
            'status'            => 'pending',
            'origin_city'       => $seaCosting->origin_city,
            'destination_city'  => $seaCosting->destination_city,
            'total_weight_kg'   => $seaCosting->total_gross_weight,
            'total_cbm'         => $seaCosting->total_cbm,
            'assigned_to'       => $seaCosting->sales_person_id,
            'created_by'        => auth()->id(),
            'branch_id'         => auth()->user()->branch_id,
            'cargo_description' => $seaCosting->items->pluck('goods_name')->implode(', '),
        ]);

        foreach ($seaCosting->items as $item) {
            $order->items()->create([
                'product_name' => $item->goods_name,
                'weight_kg'    => $item->gross_weight,
                'cbm'          => $item->cbm,
            ]);
        }

        $seaCosting->update(['status' => 'converted', 'converted_order_id' => $order->id]);
        SeaCostingActivity::log($seaCosting->id, 'converted', 'Converted to Sea Shipment ' . $order->order_number);

        return redirect()->route('sea.show', $order)->with('success', "Converted to shipment {$order->order_number}!");
    }

    public function close(SeaCostingQuery $seaCosting)
    {
        $seaCosting->update(['status' => 'closed']);
        SeaCostingActivity::log($seaCosting->id, 'closed', 'Query closed by ' . auth()->user()->name);
        return back()->with('success', 'Query closed.');
    }

    public function pdf(SeaCostingQuery $seaCosting)
    {
        $seaCosting->load(['items']);
        $s = \App\Models\InvoiceSetting::getSettings();
        $pdf = Pdf::loadView('sea-costing.pdf', ['q' => $seaCosting, 's' => $s])->setPaper('a4', 'portrait');
        return $pdf->download($seaCosting->query_id . '-quotation.pdf');
    }
}
