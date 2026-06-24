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
        $query = Order::with(['customer','assignedTo','items']);
        if (!$user->isAdmin()) {
            $query->where(fn($q) => $q->where('assigned_to',$user->id)->orWhere('created_by',$user->id));
        }
        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q
                ->where('order_number','LIKE',"%$s%")
                ->orWhereHas('customer',fn($q2)=>$q2->where('name','LIKE',"%$s%"))
                ->orWhereHas('items',fn($q2)=>$q2->where('china_tracking_number','LIKE',"%$s%"))
                ->orWhere('tcs_tracking_number','LIKE',"%$s%")
            );
        }
        if ($f = $request->get('status'))        $query->where('status',$f);
        if ($f = $request->get('shipment_type')) $query->where('shipment_type',$f);

        $stats = [
            'total'            => Order::count(),
            'china_warehouse'  => Order::where('status','china_warehouse')->count(),
            'in_transit'       => Order::whereIn('status',['tracking_generated','in_transit'])->count(),
            'customs'          => Order::where('status','customs_clearance')->count(),
            'karachi_warehouse'=> Order::where('status','karachi_warehouse')->count(),
            'last_mile'        => Order::where('status','last_mile_delivery')->count(),
            'delivered'        => Order::where('status','delivered')->count(),
        ];

        $orders = $query->latest()->paginate(20)->withQueryString();
        return view('orders.index', compact('orders','stats'));
    }

    public function create()
    {
        $customers  = Customer::where('status','active')->get();
        $quotations = Quotation::with('customer')->where('status','accepted')->get();
        $employees  = User::where('status','active')->get();
        return view('orders.create', compact('customers','quotations','employees'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id'   => 'required|exists:customers,id',
            'shipment_type' => 'required|in:air,sea',
            'origin_city'   => 'required|string',
            'items'         => 'required|array|min:1',
            'items.*.product_name' => 'required|string',
        ]);

        $order = Order::create([
            'order_number'      => Order::generateNumber(),
            'customer_id'       => $request->customer_id,
            'quotation_id'      => $request->quotation_id,
            'shipment_type'     => $request->shipment_type,
            'origin_city'       => $request->origin_city,
            'destination_city'  => $request->destination_city ?? 'Karachi',
            'cargo_description' => $request->cargo_description,
            'special_instructions' => $request->special_instructions,
            'rate_per_kg'       => $request->rate_per_kg ?? 0,
            'rate_per_cbm'      => $request->rate_per_cbm ?? 0,
            'additional_charges'     => $request->additional_charges ?? 0,
            'additional_charges_note'=> $request->additional_charges_note,
            'customs_charges'   => $request->customs_charges ?? 0,
            'handling_charges'  => $request->handling_charges ?? 0,
            'delivery_charges'  => $request->delivery_charges ?? 0,
            'status'            => 'pending',
            'order_date'        => now()->toDateString(),
            'assigned_to'       => $request->assigned_to,
            'created_by'        => auth()->id(),
        ]);

        foreach ($request->items as $item) {
            if (empty($item['product_name'])) continue;
            $cbm = 0;
            if (!empty($item['length_cm']) && !empty($item['width_cm']) && !empty($item['height_cm'])) {
                $cbm = round(($item['length_cm']*$item['width_cm']*$item['height_cm'])/6000,3);
            }
            OrderItem::create([
                'order_id'              => $order->id,
                'china_tracking_number' => $item['china_tracking_number'] ?? null,
                'product_name'          => $item['product_name'],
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

        try {
            OrderHistory::create([
                'order_id'   => $order->id,
                'new_status' => 'pending',
                'notes'      => 'Order created',
                'changed_by' => auth()->id(),
            ]);
        } catch (\Exception $e) {
            // History log optional
        }

        $order->load('items');
        $order->recalculateTotals();
        AuditLog::log('order_created',$order);
        return redirect()->route('orders.show',$order)->with('success',"Order {$order->order_number} created!");
    }

    public function show(Order $order)
    {
        $order->load(['customer','quotation','items','history.changedBy','assignedTo','createdBy','invoice']);
        return view('orders.show', compact('order'));
    }

    public function edit(Order $order)
    {
        $order->load('items');
        $customers  = Customer::where('status','active')->get();
        $quotations = Quotation::with('customer')->get();
        $employees  = User::where('status','active')->get();
        return view('orders.edit', compact('order','customers','quotations','employees'));
    }

    public function update(Request $request, Order $order)
    {
        $order->update($request->only(['customer_id','shipment_type','origin_city','destination_city','cargo_description','special_instructions','rate_per_kg','rate_per_cbm','additional_charges','additional_charges_note','customs_charges','handling_charges','delivery_charges','assigned_to','departure_date','estimated_arrival','flight_number']));
        $order->load('items');
        $order->recalculateTotals();
        return redirect()->route('orders.show',$order)->with('success','Order updated.');
    }

    public function destroy(Order $order)
    {
        $order->delete();
        return redirect()->route('orders.index')->with('success','Order deleted.');
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status'              => 'required|string',
            'notes'               => 'nullable|string',
            'location'            => 'nullable|string|max:200',
            'tcs_tracking_number' => 'nullable|string|max:100',
            'local_courier'       => 'nullable|string|max:100',
            'flight_number'       => 'nullable|string|max:50',
        ]);

        $newStatus = $request->status;
        $old       = $order->status;

        // Validation
        if ($newStatus === 'last_mile_delivery' && !$order->payment_received) {
            return response()->json(['success'=>false,'error'=>'Payment must be received before Last Mile Delivery!'],422);
        }
        if ($newStatus === 'last_mile_delivery' && empty($request->tcs_tracking_number)) {
            return response()->json(['success'=>false,'error'=>'TCS/Courier tracking number is required!'],422);
        }

        $updateData = ['status' => $newStatus];

        match($newStatus) {
            'china_warehouse'   => $updateData['china_received_date']    = now()->toDateString(),
            'in_transit'        => $updateData['departure_date']          = now()->toDateString(),
            'customs_clearance' => $updateData['customs_clearance_date']  = now()->toDateString(),
            'karachi_warehouse' => $updateData['karachi_received_date']   = now()->toDateString(),
            'delivered'         => $updateData['delivery_date']           = now()->toDateString(),
            default             => null,
        };

        if ($request->tcs_tracking_number) {
            $updateData['tcs_tracking_number'] = $request->tcs_tracking_number;
            $updateData['local_courier']        = $request->local_courier ?? 'TCS';
        }
        if ($request->flight_number) $updateData['flight_number'] = $request->flight_number;

        $order->update($updateData);

        // Update items
        $itemStatus = match($newStatus) {
            'china_warehouse','tracking_generated' => 'china_warehouse',
            'in_transit','customs_clearance'       => 'in_transit',
            'karachi_warehouse','last_mile_delivery'=> 'karachi_warehouse',
            'delivered'                            => 'delivered',
            default                                => null,
        };
        if ($itemStatus) $order->items()->update(['status'=>$itemStatus]);

        OrderHistory::create([
            'order_id'        => $order->id,
            'old_status'      => $old,
            'new_status'      => $newStatus,
            'location'        => $request->location,
            'notes'           => $request->notes,
            'tracking_number' => $request->tcs_tracking_number,
            'courier_name'    => $request->local_courier,
            'changed_by'      => auth()->id(),
        ]);

        AuditLog::log('order_status_changed',$order,['status'=>$old],['status'=>$newStatus]);
        return response()->json(['success'=>true,'status'=>$order->fresh()->status_label]);
    }

    public function assignTracking(Request $request, Order $order, OrderItem $item)
    {
        $request->validate(['speedaf_tracking_number'=>'required|string|max:50']);
        $tracking = $request->speedaf_tracking_number === 'AUTO'
            ? Order::generateSpeedafTracking($order->shipment_type)
            : $request->speedaf_tracking_number;

        $item->update(['speedaf_tracking_number'=>$tracking,'status'=>'china_warehouse']);

        $allHaveTracking = $order->items()->whereNull('speedaf_tracking_number')->count() === 0;
        if ($allHaveTracking && $order->status === 'china_warehouse') {
            $old = $order->status;
            $order->update(['status'=>'tracking_generated']);
            OrderHistory::create(['order_id'=>$order->id,'old_status'=>$old,'new_status'=>'tracking_generated','notes'=>"All items have Speedaf tracking. Last tracking: $tracking",'tracking_number'=>$tracking,'changed_by'=>auth()->id()]);
        } else {
            OrderHistory::create(['order_id'=>$order->id,'old_status'=>$order->status,'new_status'=>$order->status,'notes'=>"Speedaf tracking assigned: {$item->product_name} → $tracking",'tracking_number'=>$tracking,'changed_by'=>auth()->id()]);
        }

        return response()->json(['success'=>true,'tracking'=>$tracking,'all_have_tracking'=>$allHaveTracking,'new_status'=>$order->fresh()->status_label]);
    }

    public function recordPayment(Request $request, Order $order)
    {
        $order->update(['payment_received'=>true,'payment_received_at'=>now()]);
        OrderHistory::create(['order_id'=>$order->id,'old_status'=>$order->status,'new_status'=>$order->status,'notes'=>'Payment received. Eligible for Last Mile Delivery. '.($request->payment_notes??''),'changed_by'=>auth()->id()]);
        AuditLog::log('order_payment_received',$order);
        return response()->json(['success'=>true,'message'=>'Payment recorded! You can now move to Last Mile Delivery.']);
    }

    public function addItem(Request $request, Order $order)
    {
        $request->validate(['product_name'=>'required|string']);
        $item = OrderItem::create(['order_id'=>$order->id,'china_tracking_number'=>$request->china_tracking_number,'product_name'=>$request->product_name,'quantity'=>$request->quantity??1,'weight_kg'=>$request->weight_kg??0,'notes'=>$request->notes,'status'=>'pending']);
        $order->load('items');
        $order->recalculateTotals();
        return response()->json(['success'=>true,'item'=>$item]);
    }

    public function removeItem(Order $order, OrderItem $item)
    {
        $item->delete();
        $order->load('items');
        $order->recalculateTotals();
        return response()->json(['success'=>true]);
    }

    public function generateInvoice(Order $order)
    {
        if ($order->invoice_id) return redirect()->route('invoices.show',$order->invoice_id)->with('info','Invoice already exists.');
        if (!$order->canGenerateInvoice()) return back()->with('error','Invoice only when order reaches Karachi Warehouse.');

        $order->load(['customer','items']);
        $settings = InvoiceSetting::getSettings();

        $notes = "Order: {$order->order_number}\n";
        if ($order->tcs_tracking_number) $notes .= "TCS/Courier Tracking: {$order->tcs_tracking_number}\n";
        if ($order->flight_number) $notes .= "Flight: {$order->flight_number}\n";
        $notes .= ($settings->default_notes ?? '');

        $invoice = Invoice::create(['invoice_number'=>Invoice::generateNumber(),'customer_id'=>$order->customer_id,'order_id'=>$order->id,'invoice_date'=>now()->toDateString(),'due_date'=>now()->addDays($settings->default_due_days??7)->toDateString(),'status'=>'draft','discount_type'=>'fixed','discount_value'=>0,'tax_percentage'=>$settings->tax_percentage??0,'currency'=>$settings->currency??'PKR','currency_symbol'=>$settings->currency_symbol??'Rs.','notes'=>$notes,'terms'=>$settings->default_terms??'','paid_amount'=>0,'created_by'=>auth()->id()]);

        $s = 0;
        InvoiceItem::create(['invoice_id'=>$invoice->id,'description'=>($order->shipment_type==='air'?'✈️ Air':'🚢 Sea')." Freight Charges — {$order->origin_city} to {$order->destination_city}".($order->flight_number?" (Flight: {$order->flight_number})":''),'quantity'=>$order->total_weight_kg,'unit'=>'kg','unit_price'=>$order->rate_per_kg,'total'=>$order->freight_amount,'sort_order'=>$s++]);

        foreach ($order->items as $item) {
            $d = "• {$item->product_name}";
            if ($item->china_tracking_number)   $d .= " | CN: {$item->china_tracking_number}";
            if ($item->speedaf_tracking_number) $d .= " | SPD: {$item->speedaf_tracking_number}";
            if ($item->weight_kg>0)             $d .= " | {$item->weight_kg} kg";
            InvoiceItem::create(['invoice_id'=>$invoice->id,'description'=>$d,'china_tracking'=>$item->china_tracking_number,'speedaf_tracking'=>$item->speedaf_tracking_number,'weight_kg'=>$item->weight_kg,'quantity'=>$item->quantity,'unit'=>'pcs','unit_price'=>0,'total'=>0,'sort_order'=>$s++]);
        }

        if ($order->tcs_tracking_number) InvoiceItem::create(['invoice_id'=>$invoice->id,'description'=>"🚚 Local Delivery ({$order->local_courier}) — Tracking: {$order->tcs_tracking_number}",'quantity'=>1,'unit'=>'pcs','unit_price'=>0,'total'=>0,'sort_order'=>$s++]);

        foreach ([['Customs & Clearance','customs_charges'],['Handling Charges','handling_charges'],['Delivery Charges','delivery_charges']] as [$l,$f]) {
            if ($order->$f>0) InvoiceItem::create(['invoice_id'=>$invoice->id,'description'=>$l,'quantity'=>1,'unit'=>'pcs','unit_price'=>$order->$f,'total'=>$order->$f,'sort_order'=>$s++]);
        }
        if ($order->additional_charges>0) InvoiceItem::create(['invoice_id'=>$invoice->id,'description'=>$order->additional_charges_note??'Additional Charges','quantity'=>1,'unit'=>'pcs','unit_price'=>$order->additional_charges,'total'=>$order->additional_charges,'sort_order'=>$s++]);

        $invoice->load('items');
        $invoice->recalculate();
        $order->update(['invoice_id'=>$invoice->id]);
        AuditLog::log('invoice_generated_from_order',$invoice);

        return redirect()->route('invoices.show',$invoice)->with('success',"Invoice {$invoice->invoice_number} generated from Order {$order->order_number}!");
    }
}
