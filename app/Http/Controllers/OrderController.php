<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderHistory;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoiceSetting;
use App\Models\Customer;
use App\Models\Quotation;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $user  = auth()->user();
        $query = Order::with(['customer', 'assignedTo', 'items']);

        if (!$user->isAdmin()) {
            $query->where(fn($q) => $q->where('assigned_to', $user->id)->orWhere('created_by', $user->id));
        }

        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q
                ->where('order_number', 'LIKE', "%$s%")
                ->orWhereHas('customer', fn($q2) => $q2->where('name', 'LIKE', "%$s%"))
                ->orWhereHas('items', fn($q2) => $q2->where('china_tracking_number', 'LIKE', "%$s%"))
            );
        }

        if ($f = $request->get('status'))        $query->where('status', $f);
        if ($f = $request->get('shipment_type')) $query->where('shipment_type', $f);

        $orders = $query->latest()->paginate(20)->withQueryString();

        $stats = [
            'total'             => Order::count(),
            'pending'           => Order::where('status', 'pending')->count(),
            'china_warehouse'   => Order::where('status', 'china_warehouse')->count(),
            'in_transit'        => Order::where('status', 'in_transit')->count(),
            'karachi_warehouse' => Order::where('status', 'karachi_warehouse')->count(),
            'delivered'         => Order::where('status', 'delivered')->count(),
        ];

        return view('orders.index', compact('orders', 'stats'));
    }

    public function create()
    {
        $customers  = Customer::where('status', 'active')->get();
        $quotations = Quotation::with('customer')->where('status', 'accepted')->get();
        $employees  = User::where('status', 'active')->get();
        return view('orders.create', compact('customers', 'quotations', 'employees'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id'    => 'required|exists:customers,id',
            'shipment_type'  => 'required|in:air,sea',
            'origin_city'    => 'required|string',
            'destination_city' => 'required|string',
            'rate_per_kg'    => 'nullable|numeric|min:0',
            'rate_per_cbm'   => 'nullable|numeric|min:0',
            'items'          => 'required|array|min:1',
            'items.*.china_tracking_number' => 'nullable|string',
            'items.*.product_name'          => 'required|string',
        ]);

        $order = Order::create([
            'order_number'    => Order::generateNumber(),
            'customer_id'     => $request->customer_id,
            'quotation_id'    => $request->quotation_id,
            'shipment_type'   => $request->shipment_type,
            'origin_city'     => $request->origin_city,
            'destination_city'=> $request->destination_city ?? 'Karachi',
            'cargo_description'     => $request->cargo_description,
            'special_instructions'  => $request->special_instructions,
            'rate_per_kg'           => $request->rate_per_kg ?? 0,
            'rate_per_cbm'          => $request->rate_per_cbm ?? 0,
            'additional_charges'    => $request->additional_charges ?? 0,
            'additional_charges_note'=> $request->additional_charges_note,
            'customs_charges'       => $request->customs_charges ?? 0,
            'handling_charges'      => $request->handling_charges ?? 0,
            'delivery_charges'      => $request->delivery_charges ?? 0,
            'status'          => 'pending',
            'order_date'      => now()->toDateString(),
            'assigned_to'     => $request->assigned_to,
            'created_by'      => auth()->id(),
        ]);

        // Save items (China tracking numbers)
        foreach ($request->items as $item) {
            if (empty($item['product_name'])) continue;

            $cbm = 0;
            if (!empty($item['length_cm']) && !empty($item['width_cm']) && !empty($item['height_cm'])) {
                $cbm = round(($item['length_cm'] * $item['width_cm'] * $item['height_cm']) / 6000, 3);
            }

            OrderItem::create([
                'order_id'              => $order->id,
                'china_tracking_number' => $item['china_tracking_number'] ?? null,
                'product_name'          => $item['product_name'],
                'product_category'      => $item['product_category'] ?? null,
                'quantity'              => $item['quantity'] ?? 1,
                'weight_kg'             => $item['weight_kg'] ?? 0,
                'length_cm'             => $item['length_cm'] ?? null,
                'width_cm'              => $item['width_cm'] ?? null,
                'height_cm'             => $item['height_cm'] ?? null,
                'cbm'                   => $cbm,
                'notes'                 => $item['notes'] ?? null,
                'status'                => 'pending',
            ]);
        }

        // Log history
        OrderHistory::create([
            'order_id'   => $order->id,
            'new_status' => 'pending',
            'notes'      => 'Order created',
            'changed_by' => auth()->id(),
        ]);

        $order->load('items');
        $order->recalculateTotals();
        AuditLog::log('order_created', $order);

        return redirect()->route('orders.show', $order)
            ->with('success', "Order {$order->order_number} created successfully!");
    }

    public function show(Order $order)
    {
        $order->load(['customer', 'quotation', 'items', 'history.changedBy', 'assignedTo', 'createdBy', 'invoice']);
        return view('orders.show', compact('order'));
    }

    public function edit(Order $order)
    {
        $order->load('items');
        $customers  = Customer::where('status', 'active')->get();
        $quotations = Quotation::with('customer')->get();
        $employees  = User::where('status', 'active')->get();
        return view('orders.edit', compact('order', 'customers', 'quotations', 'employees'));
    }

    public function update(Request $request, Order $order)
    {
        $request->validate([
            'customer_id'   => 'required|exists:customers,id',
            'shipment_type' => 'required|in:air,sea',
            'origin_city'   => 'required|string',
        ]);

        $old = $order->toArray();
        $order->update($request->only([
            'customer_id','quotation_id','shipment_type','origin_city','destination_city',
            'cargo_description','special_instructions',
            'rate_per_kg','rate_per_cbm','additional_charges','additional_charges_note',
            'customs_charges','handling_charges','delivery_charges','assigned_to',
            'departure_date','estimated_arrival',
        ]));

        $order->load('items');
        $order->recalculateTotals();
        AuditLog::log('order_updated', $order, $old);

        return redirect()->route('orders.show', $order)->with('success', 'Order updated.');
    }

    public function destroy(Order $order)
    {
        $order->delete();
        return redirect()->route('orders.index')->with('success', 'Order deleted.');
    }

    // ── Update order status ────────────────────────────────
    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status'   => 'required|in:pending,china_warehouse,in_transit,customs,karachi_warehouse,out_for_delivery,delivered,cancelled',
            'location' => 'nullable|string|max:200',
            'notes'    => 'nullable|string',
        ]);

        $old = $order->status;
        $updateData = ['status' => $request->status];

        // Auto-set dates
        match($request->status) {
            'china_warehouse'   => $updateData['china_received_date']   = now()->toDateString(),
            'karachi_warehouse' => $updateData['karachi_received_date']  = now()->toDateString(),
            'delivered'         => $updateData['delivery_date']          = now()->toDateString(),
            default => null
        };

        $order->update($updateData);

        // Update all items status too
        $itemStatus = match($request->status) {
            'china_warehouse'   => 'china_warehouse',
            'in_transit','customs' => 'in_transit',
            'karachi_warehouse','out_for_delivery' => 'karachi_warehouse',
            'delivered'         => 'delivered',
            default             => null
        };

        if ($itemStatus) {
            $order->items()->where('status', '!=', 'delivered')->update(['status' => $itemStatus]);
            if ($request->status === 'china_warehouse') {
                $order->items()->whereNull('china_received_date')->update(['china_received_date' => now()->toDateString()]);
            }
            if ($request->status === 'karachi_warehouse') {
                $order->items()->whereNull('karachi_received_date')->update(['karachi_received_date' => now()->toDateString()]);
            }
        }

        OrderHistory::create([
            'order_id'   => $order->id,
            'old_status' => $old,
            'new_status' => $request->status,
            'location'   => $request->location,
            'notes'      => $request->notes,
            'changed_by' => auth()->id(),
        ]);

        AuditLog::log('order_status_changed', $order, ['status'=>$old], ['status'=>$request->status]);
        return response()->json(['success' => true, 'status' => $order->status_label]);
    }

    // ── Add / Update single item ───────────────────────────
    public function addItem(Request $request, Order $order)
    {
        $request->validate([
            'product_name'          => 'required|string',
            'china_tracking_number' => 'nullable|string',
            'weight_kg'             => 'nullable|numeric|min:0',
        ]);

        $cbm = 0;
        if ($request->length_cm && $request->width_cm && $request->height_cm) {
            $cbm = round(($request->length_cm * $request->width_cm * $request->height_cm) / 6000, 3);
        }

        $item = OrderItem::create([
            'order_id'              => $order->id,
            'china_tracking_number' => $request->china_tracking_number,
            'product_name'          => $request->product_name,
            'product_category'      => $request->product_category,
            'quantity'              => $request->quantity ?? 1,
            'weight_kg'             => $request->weight_kg ?? 0,
            'length_cm'             => $request->length_cm,
            'width_cm'              => $request->width_cm,
            'height_cm'             => $request->height_cm,
            'cbm'                   => $cbm,
            'notes'                 => $request->notes,
            'status'                => $order->status === 'pending' ? 'pending' : $order->status,
        ]);

        $order->load('items');
        $order->recalculateTotals();

        return response()->json(['success' => true, 'item' => $item, 'order_totals' => [
            'total_weight' => $order->total_weight_kg,
            'freight'      => $order->freight_amount,
            'total'        => $order->total_amount,
        ]]);
    }

    // ── Assign Speedaf tracking to item ───────────────────
    public function assignTracking(Request $request, Order $order, OrderItem $item)
    {
        $request->validate(['speedaf_tracking_number' => 'required|string|max:50']);

        $tracking = $request->speedaf_tracking_number === 'AUTO'
            ? Order::generateTracking($order->shipment_type)
            : $request->speedaf_tracking_number;

        $item->update(['speedaf_tracking_number' => $tracking]);

        return response()->json(['success' => true, 'tracking' => $tracking]);
    }

    // ── Update item status ────────────────────────────────
    public function updateItemStatus(Request $request, Order $order, OrderItem $item)
    {
        $request->validate(['status' => 'required|string']);
        $item->update(['status' => $request->status]);

        if ($request->status === 'china_warehouse') {
            $item->update(['china_received_date' => now()->toDateString()]);
        }
        if ($request->status === 'karachi_warehouse') {
            $item->update(['karachi_received_date' => now()->toDateString()]);
        }

        return response()->json(['success' => true]);
    }

    // ── Generate Invoice from Order (AUTO) ────────────────
    public function generateInvoice(Order $order)
    {
        if ($order->invoice_id) {
            return redirect()->route('invoices.show', $order->invoice_id)
                ->with('info', 'Invoice already exists for this order.');
        }

        if (!$order->canGenerateInvoice()) {
            return back()->with('error', 'Invoice can only be generated when order reaches Karachi Warehouse.');
        }

        $order->load(['customer', 'items']);
        $settings = InvoiceSetting::getSettings();

        // Create Invoice
        $invoice = Invoice::create([
            'invoice_number'   => Invoice::generateNumber(),
            'customer_id'      => $order->customer_id,
            'order_id'         => $order->id,
            'invoice_date'     => now()->toDateString(),
            'due_date'         => now()->addDays($settings->default_due_days)->toDateString(),
            'status'           => 'draft',
            'discount_type'    => 'fixed',
            'discount_value'   => 0,
            'tax_percentage'   => $settings->tax_percentage,
            'currency'         => $settings->currency,
            'currency_symbol'  => $settings->currency_symbol,
            'notes'            => $settings->default_notes,
            'terms'            => $settings->default_terms,
            'paid_amount'      => 0,
            'created_by'       => auth()->id(),
        ]);

        // AUTO-POPULATE items from order
        $sortOrder = 0;

        // Main freight charge
        InvoiceItem::create([
            'invoice_id'  => $invoice->id,
            'description' => ($order->shipment_type === 'air' ? '✈ Air' : '🚢 Sea') . ' Freight Charges — ' . $order->origin_city . ' to ' . $order->destination_city,
            'quantity'    => $order->total_weight_kg,
            'unit'        => 'kg',
            'unit_price'  => $order->rate_per_kg,
            'total'       => $order->freight_amount,
            'sort_order'  => $sortOrder++,
        ]);

        // Per item breakdown
        foreach ($order->items as $item) {
            if ($item->weight_kg > 0) {
                $desc = $item->product_name;
                if ($item->china_tracking_number) $desc .= ' (CN: ' . $item->china_tracking_number . ')';
                if ($item->speedaf_tracking_number) $desc .= ' | SPD: ' . $item->speedaf_tracking_number;

                InvoiceItem::create([
                    'invoice_id'       => $invoice->id,
                    'description'      => $desc,
                    'china_tracking'   => $item->china_tracking_number,
                    'speedaf_tracking' => $item->speedaf_tracking_number,
                    'weight_kg'        => $item->weight_kg,
                    'cbm'              => $item->cbm,
                    'quantity'         => $item->quantity,
                    'unit'             => 'pcs',
                    'unit_price'       => 0,
                    'total'            => 0,
                    'sort_order'       => $sortOrder++,
                ]);
            }
        }

        // Additional charges
        if ($order->customs_charges > 0) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'description'=> 'Customs & Clearance Charges',
                'quantity'   => 1, 'unit' => 'pcs',
                'unit_price' => $order->customs_charges,
                'total'      => $order->customs_charges,
                'sort_order' => $sortOrder++,
            ]);
        }

        if ($order->handling_charges > 0) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'description'=> 'Handling Charges',
                'quantity'   => 1, 'unit' => 'pcs',
                'unit_price' => $order->handling_charges,
                'total'      => $order->handling_charges,
                'sort_order' => $sortOrder++,
            ]);
        }

        if ($order->delivery_charges > 0) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'description'=> 'Delivery / Door Delivery Charges',
                'quantity'   => 1, 'unit' => 'pcs',
                'unit_price' => $order->delivery_charges,
                'total'      => $order->delivery_charges,
                'sort_order' => $sortOrder++,
            ]);
        }

        if ($order->additional_charges > 0) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'description'=> $order->additional_charges_note ?? 'Additional Charges',
                'quantity'   => 1, 'unit' => 'pcs',
                'unit_price' => $order->additional_charges,
                'total'      => $order->additional_charges,
                'sort_order' => $sortOrder++,
            ]);
        }

        // Recalculate invoice totals
        $invoice->load('items');
        $invoice->recalculate();

        // Link invoice to order
        $order->update(['invoice_id' => $invoice->id]);

        AuditLog::log('invoice_generated_from_order', $invoice);

        return redirect()->route('invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->invoice_number} generated automatically from Order {$order->order_number}!");
    }

    // ── Remove item ───────────────────────────────────────
    public function removeItem(Order $order, OrderItem $item)
    {
        $item->delete();
        $order->load('items');
        $order->recalculateTotals();
        return response()->json(['success' => true]);
    }
}
