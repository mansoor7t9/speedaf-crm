<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\InvoiceSetting;
use App\Models\Customer;
use App\Models\User;
use App\Models\Shipment;
use App\Models\Quotation;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        Invoice::ensureColumns();
        $user  = auth()->user();
        $query = Invoice::with(['customer', 'createdBy', 'order', 'branch']);

        // Branch isolation - HQ sees all, others see only their branch
        if (!$user->seesAllBranches()) {
            $query->where('branch_id', $user->branch_id);
        }

        // Sales: only own invoices, Finance/Admin: all
        if ($user->isSales()) {
            $query->where('created_by', $user->id);
        }

        // Tabs
        $tab = $request->get('tab', 'all');
        $tabStatusMap = ['draft'=>'draft','unpaid'=>'sent','partially_paid'=>'partial','paid'=>'paid','overdue'=>'overdue','cancelled'=>'cancelled'];
        if (isset($tabStatusMap[$tab])) $query->where('status', $tabStatusMap[$tab]);

        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q
                ->where('invoice_number', 'LIKE', "%$s%")
                ->orWhereHas('customer', fn($q2) => $q2->where('name', 'LIKE', "%$s%")->orWhere('mobile','LIKE',"%$s%"))
            );
        }

        if ($tab === 'all' && $f = $request->get('status')) $query->where('status', $f);
        if ($f = $request->get('employee_id')) $query->where('created_by', $f);
        if ($f = $request->get('branch_id'))    $query->where('branch_id', $f);
        if ($f = $request->get('service')) $query->whereHas('order', fn($q) => $q->where('shipment_type', $f));
        if ($f = $request->get('date_from'))    $query->whereDate('invoice_date','>=',$f);
        if ($f = $request->get('date_to'))      $query->whereDate('invoice_date','<=',$f);

        $perPage = (int) $request->get('per_page', 10);
        $invoices = $query->latest()->paginate($perPage)->withQueryString();

        // ── Stats base (unfiltered by tab, for KPIs) ────────────
        $statsBase = fn() => Invoice::when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->when(!$user->isAdmin(), fn($q) => $q->where('created_by', $user->id));

        $tmS = now()->startOfMonth(); $lmS = now()->subMonthNoOverflow()->startOfMonth(); $lmE = now()->subMonthNoOverflow()->endOfMonth();
        $pct = function($cur,$prev) { if ($prev==0) return $cur>0?100.0:0.0; return round(($cur-$prev)/abs($prev)*100,1); };

        $stats = [
            'total'         => $statsBase()->sum('total_amount'),
            'paid'          => $statsBase()->where('status', 'paid')->sum('total_amount'),
            'outstanding'   => $statsBase()->whereIn('status', ['sent', 'partial', 'overdue'])->sum('balance_due'),
            'overdue_count' => $statsBase()->where('status', 'overdue')->count(),
            'overdue_amt'   => $statsBase()->where('status', 'overdue')->sum('balance_due'),
            'this_month'    => $statsBase()->whereBetween('invoice_date',[$tmS, now()])->sum('total_amount'),
            'this_month_paid'=> $statsBase()->whereBetween('paid_at',[$tmS, now()])->sum('paid_amount'),
        ];
        $trends = [
            'total'       => $pct($statsBase()->whereBetween('invoice_date',[$tmS,now()])->sum('total_amount'), $statsBase()->whereBetween('invoice_date',[$lmS,$lmE])->sum('total_amount')),
            'paid'        => $pct($statsBase()->where('status','paid')->whereBetween('paid_at',[$tmS,now()])->sum('total_amount'), $statsBase()->where('status','paid')->whereBetween('paid_at',[$lmS,$lmE])->sum('total_amount')),
            'outstanding' => $pct($stats['outstanding'], $stats['outstanding']*1.1),
            'overdue'     => $pct($stats['overdue_amt'], $stats['overdue_amt']*1.1),
            'this_month'  => $pct($stats['this_month'], $statsBase()->whereBetween('invoice_date',[$lmS,$lmE])->sum('total_amount')),
            'this_month_paid' => $pct($stats['this_month_paid'], $statsBase()->whereBetween('paid_at',[$lmS,$lmE])->sum('paid_amount')),
        ];

        // Tab counts
        $tabCounts = [
            'all'             => $statsBase()->count(),
            'draft'           => $statsBase()->where('status','draft')->count(),
            'unpaid'          => $statsBase()->where('status','sent')->count(),
            'partially_paid'  => $statsBase()->where('status','partial')->count(),
            'paid'            => $statsBase()->where('status','paid')->count(),
            'overdue'         => $statsBase()->where('status','overdue')->count(),
            'cancelled'       => $statsBase()->where('status','cancelled')->count(),
        ];

        // Invoice overview donut
        $overview = [
            'paid'           => $tabCounts['paid'],
            'partial'        => $tabCounts['partially_paid'],
            'unpaid'         => $tabCounts['unpaid'] + $tabCounts['draft'],
            'overdue'        => $tabCounts['overdue'],
        ];

        // Top customers by outstanding
        $topCustomers = $statsBase()->whereIn('status',['sent','partial','overdue'])
            ->selectRaw('customer_id, SUM(balance_due) as total')
            ->whereNotNull('customer_id')->groupBy('customer_id')
            ->orderByDesc('total')->with('customer')->limit(5)->get();
        $topCustMax = max(1, $topCustomers->max('total') ?? 1);

        // Recent activities (created / sent / paid derived)
        $recentActivities = collect();
        $statsBase()->latest('updated_at')->limit(10)->get()->each(function($inv) use (&$recentActivities) {
            if ($inv->status === 'paid' && $inv->paid_at) {
                $recentActivities->push(['icon'=>'bi-cash-coin','color'=>'#16a34a','title'=>'Payment received for '.$inv->invoice_number,'sub'=>'PKR '.number_format($inv->paid_amount).' by '.($inv->createdBy?->name ?? 'System'),'at'=>$inv->paid_at]);
            } elseif ($inv->status === 'overdue') {
                $recentActivities->push(['icon'=>'bi-exclamation-triangle-fill','color'=>'#ef4444','title'=>'Invoice overdue '.$inv->invoice_number,'sub'=>abs($inv->due_date?->diffInDays(now()) ?? 0).' days overdue','at'=>$inv->updated_at]);
            } elseif ($inv->sent_at) {
                $recentActivities->push(['icon'=>'bi-send-fill','color'=>'#0ea5e9','title'=>'Invoice sent to '.($inv->customer?->name ?? 'customer'),'sub'=>$inv->invoice_number.' via email','at'=>$inv->sent_at]);
            } else {
                $recentActivities->push(['icon'=>'bi-plus-circle-fill','color'=>'#ff8300','title'=>'New invoice created','sub'=>$inv->invoice_number.' for '.($inv->customer?->name ?? 'customer'),'at'=>$inv->created_at]);
            }
        });
        $recentActivities = $recentActivities->sortByDesc('at')->take(6)->values();

        // Aging summary
        $aging = ['0-30'=>0,'31-60'=>0,'61-90'=>0,'90+'=>0];
        $statsBase()->whereIn('status',['sent','partial','overdue'])->get()->each(function($inv) use (&$aging) {
            $days = $inv->due_date ? now()->diffInDays($inv->due_date, false) * -1 : 0;
            $days = max(0, $days);
            if ($days <= 30) $aging['0-30'] += $inv->balance_due;
            elseif ($days <= 60) $aging['31-60'] += $inv->balance_due;
            elseif ($days <= 90) $aging['61-90'] += $inv->balance_due;
            else $aging['90+'] += $inv->balance_due;
        });

        // Payment methods breakdown
        $pmRows = \App\Models\InvoicePayment::whereHas('invoice', fn($q) => $q->when(!$user->seesAllBranches(), fn($q2)=>$q2->where('branch_id',$user->branch_id)))
            ->selectRaw('payment_method, SUM(amount) as total')->groupBy('payment_method')->orderByDesc('total')->get();
        $pmTotal = max(1, $pmRows->sum('total'));

        // Invoices by service
        $svcRows = $statsBase()->with('order')->get()->groupBy(fn($i) => $i->order?->shipment_type ?? 'general')
            ->map(fn($grp, $key) => ['label' => $key==='air' ? 'Air Freight' : ($key==='sea' ? 'Sea Freight' : 'General'), 'count' => $grp->count()])
            ->sortByDesc('count')->values();
        $svcTotal = max(1, $svcRows->sum('count'));

        $employees = User::where('status','active')->orderBy('name')->get();
        $branches  = \App\Models\Branch::orderBy('name')->get();

        return view('invoices.index', compact(
            'invoices','stats','trends','tab','tabCounts','overview','topCustomers','topCustMax',
            'recentActivities','aging','pmRows','pmTotal','svcRows','svcTotal','employees','branches','perPage'
        ));
    }

    public function create(Request $request)
    {
        $customers  = Customer::where('status', 'active')->get();
        $shipments  = Shipment::with('customer')->whereNotIn('status', ['cancelled'])->get();
        $quotations = Quotation::with('customer')->where('status', 'accepted')->get();
        $settings   = InvoiceSetting::getSettings();

        $selectedCustomer = null;
        $selectedShipment = null;
        $prefillItems     = [];

        // Pre-fill from shipment
        if ($shipmentId = $request->get('shipment_id')) {
            $selectedShipment = Shipment::with('customer')->find($shipmentId);
            if ($selectedShipment) {
                $selectedCustomer = $selectedShipment->customer;
                $prefillItems = [
                    ['description' => 'Freight Charges - ' . $selectedShipment->origin_city . ' to ' . $selectedShipment->destination_city, 'quantity' => 1, 'unit_price' => $selectedShipment->freight_cost],
                    ['description' => 'Customs Clearance Charges', 'quantity' => 1, 'unit_price' => $selectedShipment->customs_cost],
                    ['description' => 'Handling Charges', 'quantity' => 1, 'unit_price' => $selectedShipment->handling_cost],
                    ['description' => 'Delivery Charges', 'quantity' => 1, 'unit_price' => $selectedShipment->delivery_cost],
                ];
                $prefillItems = array_filter($prefillItems, fn($i) => $i['unit_price'] > 0);
            }
        }

        // Pre-fill from quotation
        if ($quotationId = $request->get('quotation_id')) {
            $quotation = Quotation::with('customer')->find($quotationId);
            if ($quotation) {
                $selectedCustomer = $quotation->customer;
                $prefillItems = [
                    ['description' => 'Freight Charges', 'quantity' => 1, 'unit_price' => $quotation->freight_charges],
                    ['description' => 'Customs Clearance Charges', 'quantity' => 1, 'unit_price' => $quotation->customs_charges],
                    ['description' => 'Handling Charges', 'quantity' => 1, 'unit_price' => $quotation->handling_charges],
                    ['description' => 'Delivery Charges', 'quantity' => 1, 'unit_price' => $quotation->delivery_charges],
                ];
                $prefillItems = array_filter($prefillItems, fn($i) => $i['unit_price'] > 0);
            }
        }

        return view('invoices.create', compact(
            'customers', 'shipments', 'quotations', 'settings',
            'selectedCustomer', 'selectedShipment', 'prefillItems'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id'   => 'required|exists:customers,id',
            'invoice_date'  => 'required|date',
            'due_date'      => 'nullable|date',
            'items'         => 'required|array|min:1',
            'items.*.description' => 'required|string',
            'items.*.quantity'    => 'required|numeric|min:0',
            'items.*.unit_price'  => 'required|numeric|min:0',
        ]);

        $settings = InvoiceSetting::getSettings();

        $invoice = Invoice::create([
            'invoice_number'   => Invoice::generateNumber(),
            'customer_id'      => $request->customer_id,
            'shipment_id'      => $request->shipment_id,
            'quotation_id'     => $request->quotation_id,
            'invoice_date'     => $request->invoice_date,
            'due_date'         => $request->due_date ?? now()->addDays($settings->default_due_days)->toDateString(),
            'status'           => $request->status ?? 'draft',
            'discount_type'    => $request->discount_type ?? 'fixed',
            'discount_value'   => $request->discount_value ?? 0,
            'tax_percentage'   => $request->tax_percentage ?? $settings->tax_percentage,
            'currency'         => $settings->currency,
            'currency_symbol'  => $settings->currency_symbol,
            'notes'            => $request->notes ?? $settings->default_notes,
            'terms'            => $request->terms ?? $settings->default_terms,
            'paid_amount'      => 0,
            'created_by'       => auth()->id(),
        ]);

        // Save line items
        foreach ($request->items as $i => $item) {
            if (empty($item['description'])) continue;
            $total = ($item['quantity'] ?? 1) * ($item['unit_price'] ?? 0);
            InvoiceItem::create([
                'invoice_id'  => $invoice->id,
                'description' => $item['description'],
                'quantity'    => $item['quantity'] ?? 1,
                'unit'        => $item['unit'] ?? 'pcs',
                'unit_price'  => $item['unit_price'] ?? 0,
                'total'       => $total,
                'sort_order'  => $i,
            ]);
        }

        $invoice->load('items');
        $invoice->recalculate();
        AuditLog::log('invoice_created', $invoice);

        return redirect()->route('invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->invoice_number} created successfully!");
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['customer', 'items', 'payments.createdBy', 'createdBy']);
        $settings = InvoiceSetting::getSettings();
        return view('invoices.show', compact('invoice', 'settings'));
    }

    public function edit(Invoice $invoice)
    {
        $invoice->load(['items', 'customer']);
        $customers  = Customer::where('status', 'active')->get();
        $shipments  = Shipment::with('customer')->get();
        $quotations = Quotation::with('customer')->get();
        $settings   = InvoiceSetting::getSettings();
        return view('invoices.edit', compact('invoice', 'customers', 'shipments', 'quotations', 'settings'));
    }

    public function update(Request $request, Invoice $invoice)
    {
        $request->validate([
            'customer_id'  => 'required|exists:customers,id',
            'invoice_date' => 'required|date',
            'items'        => 'required|array|min:1',
        ]);

        $invoice->update([
            'customer_id'   => $request->customer_id,
            'shipment_id'   => $request->shipment_id,
            'invoice_date'  => $request->invoice_date,
            'due_date'      => $request->due_date,
            'status'        => $request->status,
            'discount_type' => $request->discount_type ?? 'fixed',
            'discount_value'=> $request->discount_value ?? 0,
            'tax_percentage'=> $request->tax_percentage ?? 0,
            'notes'         => $request->notes,
            'terms'         => $request->terms,
        ]);

        // Delete old items and recreate
        $invoice->items()->delete();
        foreach ($request->items as $i => $item) {
            if (empty($item['description'])) continue;
            $total = ($item['quantity'] ?? 1) * ($item['unit_price'] ?? 0);
            InvoiceItem::create([
                'invoice_id'  => $invoice->id,
                'description' => $item['description'],
                'quantity'    => $item['quantity'] ?? 1,
                'unit'        => $item['unit'] ?? 'pcs',
                'unit_price'  => $item['unit_price'] ?? 0,
                'total'       => $total,
                'sort_order'  => $i,
            ]);
        }

        $invoice->load('items');
        $invoice->recalculate();
        AuditLog::log('invoice_updated', $invoice);

        return redirect()->route('invoices.show', $invoice)->with('success', 'Invoice updated.');
    }

    public function destroy(Invoice $invoice)
    {
        AuditLog::log('invoice_deleted', $invoice, $invoice->toArray());
        $invoice->delete();
        return redirect()->route('invoices.index')->with('success', 'Invoice deleted.');
    }

    public function exportPdf(Invoice $invoice)
    {
        $invoice->load(['customer', 'items', 'payments', 'createdBy', 'order.branch', 'order.assignedTo']);
        $settings = InvoiceSetting::getSettings();
        $siteCode = $invoice->order?->branch?->code ?? \App\Models\Branch::find($invoice->branch_id)?->code ?? 'HQ';
        $pdf = Pdf::loadView('invoices.pdf', compact('invoice', 'settings', 'siteCode'))
            ->setPaper('a4', 'portrait');
        return $pdf->download("Invoice-{$invoice->invoice_number}.pdf");
    }

    public function addPayment(Request $request, Invoice $invoice)
    {
        $request->validate([
            'amount'         => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,bank_transfer,jazzcash,easypaisa,cheque,other',
            'payment_date'   => 'required|date',
            'reference_number' => 'nullable|string|max:100',
            'notes'          => 'nullable|string',
        ]);

        InvoicePayment::create([
            'invoice_id'       => $invoice->id,
            'amount'           => $request->amount,
            'payment_method'   => $request->payment_method,
            'payment_date'     => $request->payment_date,
            'reference_number' => $request->reference_number,
            'notes'            => $request->notes,
            'created_by'       => auth()->id(),
        ]);

        // Update paid amount
        $invoice->update([
            'paid_amount' => $invoice->payments()->sum('amount'),
        ]);
        $invoice->load('items');
        $invoice->recalculate();

        AuditLog::log('invoice_payment_added', $invoice);
        return back()->with('success', 'Payment of ' . number_format($request->amount) . ' ' . $invoice->currency . ' recorded!');
    }

    public function updateStatus(Request $request, Invoice $invoice)
    {
        $request->validate(['status' => 'required|in:draft,sent,paid,partial,overdue,cancelled']);
        $old = $invoice->status;
        $invoice->update(['status' => $request->status]);
        if ($request->status === 'sent') $invoice->update(['sent_at' => now()]);
        if ($request->status === 'paid')  $invoice->update(['paid_at' => now(), 'paid_amount' => $invoice->total_amount, 'balance_due' => 0]);
        AuditLog::log('invoice_status_changed', $invoice, ['status' => $old], ['status' => $request->status]);
        return response()->json(['success' => true]);
    }

    // Invoice Settings
    public function settingsIndex()
    {
        InvoiceSetting::ensureColumns();
        $settings = InvoiceSetting::getSettings();
        return view('invoices.settings', compact('settings'));
    }

    public function settingsDownloadSample()
    {
        InvoiceSetting::ensureColumns();
        $settings = InvoiceSetting::getSettings();

        // Build a throwaway in-memory sample invoice + items (not persisted)
        $invoice = new Invoice([
            'invoice_number' => ($settings->invoice_prefix ?: 'INV').'-'.($settings->invoice_current_number ?: 1001),
            'invoice_date'   => now(),
            'due_date'       => now()->addDays((int) ($settings->default_due_days ?: 15)),
            'subtotal'       => 93000,
            'tax_percentage' => $settings->tax_percentage ?: 18,
            'tax_amount'     => $settings->tax_enabled ? round(93000 * ($settings->tax_percentage ?: 18) / 100) : 0,
            'total_amount'   => 93000 + ($settings->tax_enabled ? round(93000 * ($settings->tax_percentage ?: 18) / 100) : 0),
            'paid_amount'    => 0,
            'currency'       => $settings->currency ?: 'PKR',
            'currency_symbol'=> $settings->currency_symbol ?: 'PKR',
            'notes'          => $settings->default_notes,
        ]);
        $invoice->balance_due = $invoice->total_amount;
        $invoice->setRelation('customer', new Customer(['name' => 'Sample Customer', 'mobile' => '0300 1234567', 'address' => 'House # 123, Street 5', 'city' => 'Lahore']));
        $invoice->setRelation('items', collect([
            new InvoiceItem(['description'=>'Freight Charges (Air)','tracking_number'=>'SPD-DRD-2026-041','quantity'=>1,'unit_price'=>85000,'total'=>85000]),
            new InvoiceItem(['description'=>'Customs Clearance','quantity'=>1,'unit_price'=>5000,'total'=>5000]),
            new InvoiceItem(['description'=>'Handling Charges','quantity'=>1,'unit_price'=>2000,'total'=>2000]),
            new InvoiceItem(['description'=>'Delivery Charges','quantity'=>1,'unit_price'=>1000,'total'=>1000]),
        ]));

        $pdf = Pdf::loadView('invoices.pdf', ['invoice' => $invoice, 'settings' => $settings, 'siteCode' => 'SAMPLE']);
        $pdf->setPaper('a4', 'portrait');
        return $pdf->download('Invoice-Sample-Preview.pdf');
    }

    public function settingsUpdate(Request $request)
    {
        InvoiceSetting::ensureColumns();
        $settings = InvoiceSetting::getSettings();

        $data = $request->except(['_token', '_method', 'logo', 'letterhead', 'remove_letterhead', 'remove_logo']);

        // Handle logo upload
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('invoice-logos', 'public');
            $data['logo_path'] = $path;
        }
        if ($request->has('remove_logo')) {
            if ($settings->logo_path) @unlink(storage_path('app/public/' . $settings->logo_path));
            $data['logo_path'] = null;
        }

        // Letterhead: checkbox (unchecked = not present in request)
        $data['letterhead_enabled'] = $request->has('letterhead_enabled') ? 1 : 0;

        // Handle letterhead upload (image only, max 5MB validated below)
        if ($request->hasFile('letterhead')) {
            $request->validate(['letterhead' => 'image|mimes:jpg,jpeg,png|max:5120']);
            $path = $request->file('letterhead')->store('invoice-letterheads', 'public');
            $data['letterhead_path'] = $path;
        }

        // Remove letterhead if requested
        if ($request->has('remove_letterhead')) {
            if ($settings->letterhead_path) {
                @unlink(storage_path('app/public/' . $settings->letterhead_path));
            }
            $data['letterhead_path'] = null;
            $data['letterhead_enabled'] = 0;
        }

        // Checkbox toggles — unchecked means absent from request, so default to 0
        foreach (['fbr_registered','show_company_logo','show_company_address','show_contact_information','show_terms_conditions','show_payment_qr_code','show_authorized_signature','show_ntn_strn'] as $flag) {
            $data[$flag] = $request->has($flag) ? 1 : 0;
        }

        $settings->update($data);
        AuditLog::log('invoice_settings_updated');

        return back()->with('success', 'Invoice settings saved successfully!');
    }

    public function toggleRecurring(Invoice $invoice)
    {
        $invoice->update(['is_recurring' => !$invoice->is_recurring]);
        return back()->with('success', $invoice->is_recurring ? 'Marked as recurring invoice.' : 'Removed from recurring invoices.');
    }

    public function recurringIndex(Request $request)
    {
        Invoice::ensureColumns();
        $user = auth()->user();
        $invoices = Invoice::with(['customer','order'])
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->where('is_recurring', true)->latest()->paginate(20);
        return view('invoices.recurring', compact('invoices'));
    }

    public function creditNotesIndex(Request $request)
    {
        \App\Models\Invoice::ensureColumns();
        $user = auth()->user();
        $notes = \App\Models\CreditNote::with(['invoice','customer','createdBy'])
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->latest()->paginate(20);
        $customers = Customer::orderBy('name')->limit(300)->get();
        $invoices  = Invoice::orderByDesc('id')->limit(300)->get();
        $totalCredited = \App\Models\CreditNote::when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))->sum('amount');
        return view('invoices.credit-notes', compact('notes','customers','invoices','totalCredited'));
    }

    public function creditNotesStore(Request $request)
    {
        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'invoice_id'  => 'nullable|exists:invoices,id',
            'amount'      => 'required|numeric|min:0.01',
            'reason'      => 'nullable|string',
        ]);

        \App\Models\CreditNote::create([
            'credit_note_number' => \App\Models\CreditNote::generateNumber(),
            'invoice_id'  => $request->invoice_id,
            'customer_id' => $request->customer_id,
            'amount'      => $request->amount,
            'reason'      => $request->reason,
            'branch_id'   => auth()->user()->branch_id,
            'created_by'  => auth()->id(),
        ]);

        return back()->with('success', 'Credit note issued!');
    }
}
