<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\InvoiceSetting;
use App\Models\Customer;
use App\Models\Shipment;
use App\Models\Quotation;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $user  = auth()->user();
        $query = Invoice::with(['customer', 'createdBy']);

        // Branch isolation - HQ sees all, others see only their branch
        if (!$user->seesAllBranches()) {
            $query->where('branch_id', $user->branch_id);
        }

        // Sales: only own invoices, Finance/Admin: all
        if ($user->isSales()) {
            $query->where('created_by', $user->id);
        }

        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q
                ->where('invoice_number', 'LIKE', "%$s%")
                ->orWhereHas('customer', fn($q2) => $q2->where('name', 'LIKE', "%$s%"))
            );
        }

        if ($f = $request->get('status'))      $query->where('status', $f);
        if ($f = $request->get('employee_id')) $query->where('created_by', $f);

        // Stats
        $statsBase = Invoice::when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->when(!$user->isAdmin(), fn($q) => $q->where('created_by', $user->id));

        $stats = [
            'total'    => (clone $statsBase)->sum('total_amount'),
            'paid'     => (clone $statsBase)->where('status', 'paid')->sum('total_amount'),
            'unpaid'   => (clone $statsBase)->whereIn('status', ['sent', 'partial', 'overdue'])->sum('balance_due'),
            'overdue'  => (clone $statsBase)->where('status', 'overdue')->count(),
        ];

        $invoices = $query->latest()->paginate(20)->withQueryString();
        return view('invoices.index', compact('invoices', 'stats'));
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
        $settings = InvoiceSetting::getSettings();
        return view('invoices.settings', compact('settings'));
    }

    public function settingsUpdate(Request $request)
    {
        $settings = InvoiceSetting::getSettings();

        $data = $request->except(['_token', '_method', 'logo', 'letterhead', 'remove_letterhead']);

        // Handle logo upload
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('invoice-logos', 'public');
            $data['logo_path'] = $path;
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

        $settings->update($data);
        AuditLog::log('invoice_settings_updated');

        return back()->with('success', 'Invoice settings saved successfully!');
    }
}
