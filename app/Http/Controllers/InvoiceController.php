<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Support\SubmissionGuard;
use Illuminate\Validation\ValidationException;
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

        $buildBaseQuery = function () use ($request, $user) {
            $q = Invoice::with(['customer', 'createdBy', 'order', 'branch'])->withCount('items');
            if (!$user->seesAllBranches()) $q->where('branch_id', $user->branch_id);
            if ($user->isSales())          $q->where('created_by', $user->id);

            if ($s = $request->get('search')) {
                $q->where(fn($q2) => $q2
                    ->where('invoice_number', 'LIKE', "%$s%")
                    ->orWhereHas('customer', fn($q3) => $q3->where('name', 'LIKE', "%$s%")->orWhere('mobile','LIKE',"%$s%"))
                );
            }
            if ($f = $request->get('employee_id')) $q->where('created_by', $f);
            if ($f = $request->get('branch_id'))    $q->where('branch_id', $f);
            if ($f = $request->get('service'))      $q->whereHas('order', fn($q2) => $q2->where('shipment_type', $f));
            if ($f = $request->get('date_from'))    $q->whereDate('invoice_date','>=',$f);
            if ($f = $request->get('date_to'))      $q->whereDate('invoice_date','<=',$f);
            return $q;
        };

        // Tabs — status-based, plus two special ones: this_month (date window, no status
        // filter) and archived (a separate bucket, excluded from every other tab by default).
        $tab = $request->get('tab', 'all');
        $tabStatusMap = ['draft'=>'draft','unpaid'=>'sent','partially_paid'=>'partial','paid'=>'paid','overdue'=>'overdue','void'=>'cancelled'];

        $query = $buildBaseQuery()->with('orders:id,invoice_id,speedaf_tracking_number,order_number');
        if ($tab === 'archived') {
            $query->where('archived', true);
            if ($request->filled('status')) $query->where('status', $request->query('status'));
        } else {
            $query->where('archived', false);
            if ($tab === 'this_month') {
                $query->whereBetween('invoice_date', [now()->startOfMonth(), now()->endOfMonth()]);
            } elseif ($tab === 'unpaid') {
                // Invoices generated from an order start as 'created' — they're unpaid too.
                $query->whereIn('status', ['sent', 'created']);
            } elseif (isset($tabStatusMap[$tab])) {
                $query->where('status', $tabStatusMap[$tab]);
            } elseif ($tab === 'all' && $f = $request->get('status')) {
                $query->where('status', $f);
            }
        }

        if ($request->query('export') === 'csv') {
            abort_unless($user->isAdmin() || $user->isFinance(), 403);
            // Reuse the list's exact visibility and filters. Keep exports bounded in memory.
            return response()->streamDownload(static function () use ($query) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                $write = static function (array $cells) use ($out) {
                    foreach ($cells as &$cell) {
                        if (is_string($cell) && preg_match('/^[\s\x00-\x1f]*[=+@-]/u', $cell)) {
                            $cell = "'".$cell;
                        }
                    }
                    fputcsv($out, $cells, ',', '"', '');
                };
                $write(['Invoice','Customer','Status','Order ref','Account','Issued','Due','Subtotal',
                    'Tax','Discount','Items','Paid','Total','Created by']);
                foreach ($query->latest()->orderByDesc('id')->lazy(200) as $invoice) {
                    $order = $invoice->order ?? $invoice->orders->first();
                    $write([$invoice->invoice_number, $invoice->customer?->name, $invoice->status_label,
                        $order?->speedaf_tracking_number ?: $order?->order_number, $invoice->customer?->customer_code,
                        $invoice->invoice_date?->toDateString(), $invoice->due_date?->toDateString(),
                        (float) $invoice->subtotal, (float) $invoice->tax_amount, (float) $invoice->discount_amount,
                        $invoice->items_count, (float) $invoice->paid_amount, (float) $invoice->total_amount,
                        $invoice->createdBy?->name]);
                }
                fclose($out);
            }, 'CPLE-invoices-'.today()->toDateString().'.csv', [
                'Content-Type'=>'text/csv; charset=UTF-8', 'Cache-Control'=>'private, no-store',
            ]);
        }

        $perPage = (int) $request->get('per_page', 25);
        $perPage = in_array($perPage, [10, 20, 25, 50, 100], true) ? $perPage : 25;

        // Totals reflect the current filter scope (search/date/etc.) but not the tab itself,
        // matching the Orders page's compact summary convention.
        // Reuse one snapshot for all badges and both money totals.
        $summary = $buildBaseQuery()->select('archived','status')
            ->whereIn('archived',[0,1])
            ->selectRaw('COUNT(*) AS tally, SUM(paid_amount) AS collected, SUM(balance_due) AS remaining,
                SUM(CASE WHEN invoice_date BETWEEN ? AND ? THEN 1 ELSE 0 END) AS month_count',
                [now()->startOfMonth(), now()->endOfMonth()])
            ->groupBy('archived','status')->toBase()->get();
        $totals = ['count'=>0,'outstanding'=>0,'collected'=>0];
        $tabCounts = array_fill_keys(['all', ...array_keys($tabStatusMap), 'this_month', 'archived'], 0);
        $byStatus = array_flip($tabStatusMap);
        $byStatus['created'] = 'unpaid';
        foreach ($summary as $row) {
            $archived = (bool) $row->archived;
            $n = (int) $row->tally;
            if ($archived) {
                $tabCounts['archived'] += $n;
            } else {
                $tabCounts['all'] += $n;
                $tabCounts['this_month'] += (int) $row->month_count;
                if (isset($byStatus[$row->status])) $tabCounts[$byStatus[$row->status]] += $n;
            }
            if ($archived !== ($tab === 'archived')) continue;
            $totals['count'] += $n;
            $totals['collected'] += (float) $row->collected;
            if (in_array($row->status, ['created','sent','partial','overdue'], true)) {
                $totals['outstanding'] += (float) $row->remaining;
            }
        }

        $invoices = $query->latest()->orderByDesc('id')->paginate($perPage)->withQueryString();
        $employees = $user->isAdmin() || $user->isFinance()
            ? User::where('status', 'active')
                ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
                ->orderBy('name')->get(['id','name'])
            : collect();
        if ($request->ajax()) {
            return view('invoices._results', compact('invoices', 'tab', 'tabCounts', 'totals', 'employees'));
        }

        $customers = Customer::where('status', 'active')
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->when($user->isSales(), fn($q) => $q->where('created_by', $user->id))
            ->get(['id','name','customer_code','city']);

        return view('invoices.index', compact('invoices', 'tab', 'tabCounts', 'totals', 'customers', 'employees'));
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
        Invoice::ensureColumns();

        $request->validate([
            'customer_id'   => 'required|exists:customers,id',
            'invoice_date'  => 'required|date',
            'due_date'      => 'nullable|date',
            'items'         => 'required|array|min:1',
            'items.*.description' => 'required|string',
            'items.*.quantity'    => 'required|numeric|min:0',
            'items.*.unit_price'  => 'required|numeric|min:0',
            'order_ids'     => 'nullable|array',
            'order_ids.*'   => 'exists:orders,id',
        ]);

        if ($request->filled('order_ids') && \App\Models\Order::whereIn('id',$request->order_ids)->get()->contains(fn($o)=>$o->pendingAirDetails())) {
            throw ValidationException::withMessages(['order_ids'=>'Complete client details and rates before invoicing.']);
        }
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
            // Without a branch the invoice was invisible to everyone except HQ, including
            // the person who created it. Use the billed orders' branch, else the creator's.
            'branch_id'        => ($request->filled('order_ids')
                                    ? \App\Models\Order::whereIn('id', $request->order_ids)->value('branch_id')
                                    : null) ?? auth()->user()->branch_id,
        ]);

        // Save line items
        foreach ($request->items as $i => $item) {
            if (empty($item['description'])) continue;
            $total = ($item['quantity'] ?? 1) * ($item['unit_price'] ?? 0);
            InvoiceItem::create([
                'invoice_id'      => $invoice->id,
                'description'     => $item['description'],
                'quantity'        => $item['quantity'] ?? 1,
                'unit'            => $item['unit'] ?? 'pcs',
                'unit_price'      => $item['unit_price'] ?? 0,
                'total'           => $total,
                'sort_order'      => $i,
                'tracking_number' => $item['tracking_number'] ?? null,
                'pricing_basis'   => $item['pricing_basis'] ?? null,
            ]);
        }

        // Link the selected orders/trackings to this invoice (New Invoice — "by customer" popup)
        if ($request->filled('order_ids')) {
            \App\Models\Order::whereIn('id', $request->order_ids)
                ->where('customer_id', $request->customer_id)
                ->update(['invoice_id' => $invoice->id]);
        }

        $invoice->load('items');
        $invoice->recalculate();
        AuditLog::log('invoice_created', $invoice);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'        => true,
                'message'        => "Invoice {$invoice->invoice_number} created successfully!",
                'invoice_id'     => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
            ]);
        }

        return redirect()->route('invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->invoice_number} created successfully!");
    }

    /**
     * AJAX: unbilled trackings (Orders with no invoice yet) for the New Invoice popup.
     * Either scoped to one customer_id, or a global tracking-number search (q) when no
     * customer is picked yet — used by the "By tracking number" tab.
     */
    public function unbilledTrackings(Request $request)
    {
        $user = auth()->user();
        $query = \App\Models\Order::with('items')
            ->whereNull('invoice_id')
            // Only trackings that have reached the Karachi warehouse are billable here —
            // covers both air and sea orders since both use the same unified 'status' field.
            ->where('status', 'khi_warehouse')
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id));

        if ($customerId = $request->get('customer_id')) {
            $query->where('customer_id', $customerId);
        } elseif ($q = $request->get('q')) {
            $query->where(fn($qq) => $qq
                ->where('speedaf_tracking_number', 'LIKE', "%$q%")
                ->orWhere('cple_tracking_number', 'LIKE', "%$q%")
                ->orWhere('order_number', 'LIKE', "%$q%"));
        } else {
            return response()->json([]);
        }

        if ($service = $request->get('service')) $query->where('shipment_type', $service);
        if ($from = $request->get('date_from'))  $query->whereDate('china_received_date', '>=', $from);
        if ($to = $request->get('date_to'))      $query->whereDate('china_received_date', '<=', $to);

        $orders = $query->latest()->limit(200)->get();

        $rows = $orders->reject(fn($o)=>$o->pendingAirDetails())->map(function ($o) {
            $o = \App\Support\SeaBilling::display($o);
            $tracking = $o->speedaf_tracking_number ?: ($o->cple_tracking_number ?: $o->order_number);
            $goods    = $o->items->pluck('product_name')->filter()->unique()->implode(', ') ?: '—';
            $isAir    = $o->shipment_type === 'air';
            $weightCbm = $isAir
                ? number_format($o->total_weight_kg ?? 0, 2) . ' kg'
                : number_format($o->total_cbm ?? 0, 2) . ' CBM';
            $arrival = $o->china_received_date ? $o->china_received_date->format('d M Y') : '—';
            return [
                'id'             => $o->id,
                'customer_id'    => $o->customer_id,
                'tracking'       => $tracking,
                'service'        => $isAir ? 'Air' : 'Sea',
                'goods'          => $goods,
                'weight_cbm'     => $weightCbm,
                'arrival'        => $arrival,
                'amount'         => round($o->total_amount ?? 0, 2),
            ];
        });

        return response()->json($rows->values());
    }

    public function show(Invoice $invoice)
    {
        $this->authorizeRecord($invoice);
        $invoice->load(['customer', 'items', 'payments.createdBy', 'createdBy']);
        $settings = InvoiceSetting::getSettings();
        return view('invoices.show', compact('invoice', 'settings'));
    }

    public function edit(Invoice $invoice)
    {
        $this->authorizeRecord($invoice);
        $invoice->load(['items', 'customer']);
        $customers  = Customer::where('status', 'active')->get();
        $shipments  = Shipment::with('customer')->get();
        $quotations = Quotation::with('customer')->get();
        $settings   = InvoiceSetting::getSettings();
        return view('invoices.edit', compact('invoice', 'customers', 'shipments', 'quotations', 'settings'));
    }

    public function update(Request $request, Invoice $invoice)
    {
        $this->authorizeRecord($invoice);
        $request->validate([
            'customer_id'  => 'required|exists:customers,id',
            'invoice_date' => 'required|date',
            'due_date'     => 'nullable|date',
            'status'       => 'nullable|in:draft,created,sent,partial,paid,overdue,cancelled',
            // The edit page only edits the header; line items are optional here and are
            // only replaced when they're actually submitted.
            'items'                 => 'nullable|array|min:1',
            'items.*.description'   => 'required_with:items|string',
            'items.*.quantity'      => 'nullable|numeric|min:0',
            'items.*.unit_price'    => 'nullable|numeric|min:0',
        ]);

        \DB::transaction(function () use ($request, $invoice) {
            $data = [
                'customer_id'  => $request->customer_id,
                'invoice_date' => $request->invoice_date,
                'due_date'     => $request->due_date,
                'status'       => $request->status ?: $invoice->status,
            ];
            // Only touch optional money/text fields that were actually submitted — the edit
            // form doesn't send them, and resetting them to 0/null silently changed totals.
            foreach (['shipment_id', 'discount_type', 'discount_value', 'tax_percentage', 'notes', 'terms'] as $f) {
                if ($request->has($f)) {
                    $data[$f] = $request->input($f);
                }
            }
            $invoice->update($data);

            if (is_array($request->items)) {
                $invoice->items()->delete();
                foreach ($request->items as $i => $item) {
                    if (empty($item['description'])) continue;
                    $qty  = (float) ($item['quantity'] ?? 1);
                    $rate = (float) ($item['unit_price'] ?? 0);
                    InvoiceItem::create([
                        'invoice_id'      => $invoice->id,
                        'description'     => $item['description'],
                        'quantity'        => $qty,
                        'unit'            => $item['unit'] ?? 'pcs',
                        'unit_price'      => $rate,
                        'total'           => $qty * $rate,
                        'sort_order'      => $i,
                        // keep these — they were dropped on every edit before
                        'tracking_number' => $item['tracking_number'] ?? null,
                        'pricing_basis'   => $item['pricing_basis'] ?? null,
                    ]);
                }
            }

            if ($request->status === 'paid' && $invoice->wasChanged('status')) {
                $invoice->update(['paid_amount' => $invoice->total_amount, 'paid_at' => now()]);
            }

            $invoice->load('items');
            $invoice->recalculate();
        });

        AuditLog::log('invoice_updated', $invoice);

        return redirect()->route('invoices.show', $invoice)->with('success', 'Invoice updated.');
    }

    public function destroy(Invoice $invoice)
    {
        $this->authorizeRecord($invoice);
        AuditLog::log('invoice_deleted', $invoice, $invoice->toArray());
        // Unlink any orders/trackings that pointed at this invoice so they become
        // billable again, and clean up child rows before removing the invoice itself.
        \App\Models\Order::where('invoice_id', $invoice->id)->update(['invoice_id' => null]);
        $invoice->items()->delete();
        $invoice->payments()->delete();
        $invoice->delete();
        return redirect()->route('invoices.index')->with('success', 'Invoice deleted.');
    }

    /**
     * Bulk delete invoices selected via checkboxes on the Invoices list.
     * Unlinks their orders (so those trackings become billable again) and removes
     * child items/payments before deleting each invoice. Scoped to what the user
     * is allowed to see, same as the index listing.
     */
    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer|exists:invoices,id',
        ]);

        $user = auth()->user();
        $query = Invoice::whereIn('id', $request->ids);
        if (!$user->seesAllBranches()) $query->where('branch_id', $user->branch_id);
        if ($user->isSales())          $query->where('created_by', $user->id);

        $invoices = $query->get();
        $deleted = 0;
        foreach ($invoices as $invoice) {
            AuditLog::log('invoice_deleted', $invoice, $invoice->toArray());
            \App\Models\Order::where('invoice_id', $invoice->id)->update(['invoice_id' => null]);
            $invoice->items()->delete();
            $invoice->payments()->delete();
            $invoice->delete();
            $deleted++;
        }

        return response()->json([
            'success' => true,
            'deleted' => $deleted,
            'message' => $deleted . ' invoice' . ($deleted === 1 ? '' : 's') . ' deleted.',
        ]);
    }

    public function exportPdf(Invoice $invoice)
    {
        $this->authorizeRecord($invoice);
        $invoice->load(['customer', 'items', 'payments', 'createdBy', 'order.branch', 'order.assignedTo']);
        $settings = InvoiceSetting::getSettings();
        $siteCode = $invoice->order?->branch?->code ?? \App\Models\Branch::find($invoice->branch_id)?->code ?? 'HQ';
        $pdf = Pdf::loadView('invoices.pdf', compact('invoice', 'settings', 'siteCode'))
            ->setPaper('a4', 'portrait');
        return $pdf->download("Invoice-{$invoice->invoice_number}.pdf");
    }

    public function addPayment(Request $request, Invoice $invoice)
    {
        $this->authorizeRecord($invoice);
        $data = $request->validate([
            'amount'=>'required|numeric|decimal:0,2|min:0.01',
            'payment_method'=>'required|in:cash,bank_transfer,jazzcash,easypaisa,cheque,other',
            'payment_date'=>'required|date',
            'reference_number'=>'nullable|string|max:100',
            'notes'=>'nullable|string',
            'payment_token'=>'nullable|uuid',
        ]);
        $token = $data['payment_token'] ?? null;
        unset($data['payment_token']);
        $scope = 'invoice:'.$invoice->id;
        $save = function () use ($invoice, $data) {
            \Illuminate\Support\Facades\DB::transaction(function () use ($invoice, $data) {
                $locked = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
                $this->authorizeRecord($locked);
                $ref = trim((string)($data['reference_number'] ?? ''));
                if ($ref !== '' && $locked->payments()->where('reference_number',$ref)->exists()) {
                    throw ValidationException::withMessages(['reference_number'=>'This reference has already been recorded for this invoice.']);
                }
                $recorded = (float)$locked->payments()->sum('amount');
                $paid = max($recorded,(float)$locked->paid_amount);
                if (!SubmissionGuard::paymentAllowed((string)$locked->status,(float)$locked->total_amount,$paid,(float)$data['amount'])) {
                    throw ValidationException::withMessages(['amount'=>'This invoice is closed or the payment exceeds its remaining balance. Refresh the invoice.']);
                }
                if (round($paid-$recorded,2)>0) {
                    throw ValidationException::withMessages(['amount'=>'The invoice and payment records differ. Reconcile them before adding a payment.']);
                }
                InvoicePayment::create($data + ['invoice_id'=>$locked->id,'created_by'=>auth()->id()]);
                $locked->update(['paid_amount'=>$locked->payments()->sum('amount')]);
                $locked->load('items');
                $locked->recalculate();
                AuditLog::log('invoice_payment_added',$locked);
            });
        };
        $fingerprint = [number_format((float)$data['amount'],2,'.',''),$data['payment_method'],
            $data['payment_date'],$data['reference_number'] ?? ''];
        $submit = fn()=> SubmissionGuard::run($scope,$fingerprint,60,$save);
        if ($token) {
            SubmissionGuard::run($scope.':token',[$token],86400,$submit);
        } else {
            $submit();
        }
        return back()->with('success', 'Payment of ' . number_format($request->amount) . ' ' . $invoice->currency . ' recorded!');
    }

    public function updateStatus(Request $request, Invoice $invoice)
    {
        $this->authorizeRecord($invoice);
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
            $request->validate(['logo' => 'image|mimes:jpg,jpeg,png,webp|max:2048']);
            $file = $request->file('logo');
            $path = $file->store('invoice-logos', 'public');
            $data['logo_path'] = $path;
            // Also store as base64 in the DB — storage/app/public isn't a persistent volume on
            // this host, so the disk copy alone can vanish on the next deploy/restart. The DB
            // copy is what survives and is what actually gets used to render.
            $data['logo_data']      = base64_encode(file_get_contents($file->getRealPath()));
            $data['logo_data_mime'] = $file->getMimeType();
        }
        if ($request->has('remove_logo')) {
            if ($settings->logo_path) @unlink(storage_path('app/public/' . $settings->logo_path));
            $data['logo_path'] = null;
            $data['logo_data'] = null;
            $data['logo_data_mime'] = null;
        }

        // Letterhead: checkbox (unchecked = not present in request)
        $data['letterhead_enabled'] = $request->has('letterhead_enabled') ? 1 : 0;

        // Handle letterhead upload (image only, max 5MB validated below)
        if ($request->hasFile('letterhead')) {
            $request->validate(['letterhead' => 'image|mimes:jpg,jpeg,png|max:5120']);
            $file = $request->file('letterhead');
            $path = $file->store('invoice-letterheads', 'public');
            $data['letterhead_path'] = $path;
            // Same reasoning as the logo above — DB copy is the reliable one.
            $data['letterhead_data']      = base64_encode(file_get_contents($file->getRealPath()));
            $data['letterhead_data_mime'] = $file->getMimeType();
        }

        // Remove letterhead if requested
        if ($request->has('remove_letterhead')) {
            if ($settings->letterhead_path) {
                @unlink(storage_path('app/public/' . $settings->letterhead_path));
            }
            $data['letterhead_path'] = null;
            $data['letterhead_data'] = null;
            $data['letterhead_data_mime'] = null;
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
        $this->authorizeRecord($invoice);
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
