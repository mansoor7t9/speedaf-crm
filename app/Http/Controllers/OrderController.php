<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\SheetOptions;
use App\Support\AirSheet;
use App\Support\AirRates;
use Illuminate\Validation\ValidationException;
use App\Models\OrderItem;
use App\Models\OrderHistory;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoiceSetting;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    // Carrier network calls must never delay rendering a list or changing a filter.
    public function refreshCourier(Request $request)
    {
        return response()->json(\App\Support\SheetRefresh::request(false, $request->boolean('poll')));
    }

    public function index(Request $request)
    {
        Order::ensureCpleColumn();
        Order::ensureNewOrderColumns();
        \App\Models\Order::ensureIndexes();
        $user  = auth()->user();
        $query = AirSheet::filtered($request)->with(['customer','items','assignedTo','branch','invoice']);
        [$options, $staffOptions] = SheetOptions::remember($user, 'air', function () use ($user) {
            $options = AirSheet::options();
            $staffOptions = $user->canViewAllData() ? User::where('status','active')
                ->where('role','!=','super_admin')
                ->when(!$user->seesAllBranches(),fn($q)=>$q->where('branch_id',$user->branch_id))
                ->orderBy('name')->get(['id','name']) : collect();
            return [$options, $staffOptions];
        });
        // Each stage shares the same search, date, staff and visibility filters.
        $groups = (clone $query)->toBase()->select('status')->selectRaw(
            'COUNT(*) AS stage_count, SUM('.AirSheet::WEIGHT.') AS weight, SUM('.AirSheet::BILL.') AS amount,
             SUM(CASE WHEN COALESCE(total_amount,0)=0 THEN 1 ELSE 0 END) AS zero_bills'
        )->groupBy('status')->get();
        $stats = $groups->pluck('stage_count','status')->all();
        $selected = $request->query('status');
        if (!is_string($selected)) $selected = null;
        if ($selected) $query->where('status', $selected);
        $filtered = $selected ? $groups->whereStrict('status', $selected) : $groups;
        $count = $filtered->sum('stage_count');
        $totals = ['weight'=>$filtered->sum('weight'), 'amount'=>$filtered->sum('amount')];
        $sort = $request->get('sort') === 'asc' ? 'asc' : 'desc';
        $query->orderByRaw(AirSheet::DATE.' '.$sort)->orderBy('id', $sort);

        $perPage = (int) $request->get('per_page', 15);
        $perPage = in_array($perPage, [10,15,20,25,50,100], true) ? $perPage : 15;
        $orders = (clone $query)->paginate($perPage, total: (int) $count)->withQueryString();
        \App\Support\ShipmentTransit::attach($orders);
        // Include legacy zero bills across the entire selection so totals never
        // depend on which page was opened. Never save derived values on a GET.
        if ($filtered->sum('zero_bills')) {
            $legacy = (clone $query)->reorder()->withoutEagerLoads()
                ->where(fn($q) => $q->whereNull('total_amount')->orWhere('total_amount',0))
                ->withSum('items','weight_kg')->withCount('items');
            foreach ($legacy->cursor() as $o) {
                if (!$o->items_count) continue;
                $rate = (float) $o->rate_per_kg ?: (float) $o->selling_price_per_kg;
                $before = (float) $o->total_chargeable_weight ?: (float) $o->total_weight_kg;
                $o->previewTotals((float) $o->items_sum_weight_kg);
                $after = (float) $o->total_chargeable_weight ?: (float) $o->total_weight_kg;
                $totals['weight'] += $after - $before;
                $totals['amount'] += ((float) $o->total_amount ?: round($after * $rate, 2)) - round($before * $rate, 2);
            }
            foreach ($orders as $o) {
                if ((float) $o->total_amount === 0.0 && $o->items->isNotEmpty()) $o->previewTotals();
            }
        }
        // Orders shipped as several cartons: how many cartons sit at each step (for the PK Tracking cell)
        $cartonMix = [];
        if ($orders->isNotEmpty()) {
            \App\Models\OrderCarton::ensureTable();
            $cartons = !\App\Support\SchemaGuard::hasTable('order_cartons') ? collect()
                : \App\Models\OrderCarton::whereIn('order_id', $orders->pluck('id'))
                ->get(['order_id','speedaf_tracking_number','status'])->groupBy('order_id');
            foreach ($cartons as $oid => $rows) {
                if ($rows->count() < 2) continue;
                $cartonMix[$oid] = ['nums' => $rows->pluck('speedaf_tracking_number')->all(), 'total' => $rows->count(), 'mix' => $rows->groupBy(fn ($c) => $c->status ?: 'none')->map->count()->all()];
            }
        }
        if ($request->ajax()) {
            return view('orders._results', compact('orders', 'stats', 'staffOptions', 'options', 'totals', 'cartonMix'));
        }

        // Data for the "New Order" popup (kept lightweight — no items/relations loaded)
        $customers = collect(); // Directory is fetched only when a booking or edit needs it.
        $lazyDirectory = true;
        $employees = User::where('status', 'active')
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->get(['id','name']);

        return view('orders.index', compact('orders', 'stats', 'staffOptions', 'options', 'totals', 'customers', 'employees', 'cartonMix', 'lazyDirectory'));
    }

    public function create()
    {
        $user      = auth()->user();
        $customers = Customer::where('status', 'active')
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->when($user->isSales(), fn($q) => $q->where('created_by', $user->id))
            ->get();
        $employees = User::where('status', 'active')
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->get();
        return view('orders.create', compact('customers', 'employees'));
    }

    public function saveAirShipments(Request $request, Order $order)
    {
        $this->authorizeRecord($order);
        abort_unless($order->shipment_type==='air',404);
        $request->validate(['version'=>'required|string|size:64']);
        $rates=AirRates::validate($request->all());
        Order::ensureAirPricing();
        \DB::transaction(function() use ($order,$rates,$request) {
            $current=AirSheet::visible()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (!$current->canPriceAir() || Invoice::where('order_id',$current->id)->exists()) {
                throw ValidationException::withMessages(['lines'=>'This order is closed, paid or invoiced. Pricing cannot be changed.']);
            }
            if (!hash_equals($current->pricingVersion(),$request->input('version'))) {
                throw ValidationException::withMessages(['version'=>'Pricing changed. Refresh the order before saving.']);
            }
            if ($current->pendingAirClient()) $rates['pending_client']=true;
            $current->air_pricing=$rates;
            $current->fill(AirRates::fields($rates,$current->shipmentExtras()))->save();
        });
        return response()->json(['success'=>true]);
    }

    public function store(Request $request)
    {
        Order::ensureShipperColumns();
        Order::ensureCpleColumn();
        Order::ensureNewOrderColumns();
        $request->validate([
            'shipment_type' => 'required|in:air,sea',
            'origin_city'   => 'required|string',
            'items'         => 'nullable|array',
            'items.*.product_name' => 'required_with:items|string',
        ]);

        $request->validate(['defer_client'=>'sometimes|boolean','defer_rates'=>'sometimes|boolean']);
        $deferClient=$request->boolean('defer_client');
        $deferRates=$request->boolean('defer_rates');
        if ($deferClient || $deferRates) {
            $request->validate(['shipment_type'=>'in:air','lines'=>'required|array|min:1']);
        }
        if ($deferClient) {
            // No placeholder customer or schema modification during booking.
            $column=collect(\Illuminate\Support\Facades\Schema::getColumns('orders'))->firstWhere('name','customer_id');
            if (!($column['nullable'] ?? false)) {
                throw ValidationException::withMessages(['defer_client'=>'Client-later booking needs a nullable orders.customer_id column. Contact the administrator.']);
            }
        }
        $rates=null;
        if ($request->has('lines')) {
            $request->validate(['shipment_type'=>'in:air','additional_charges'=>'nullable|numeric|decimal:0,2|min:0']);
            $data=$request->all();
            if ($deferRates) {
                $data['lines']=array_map(static fn($line)=>is_array($line) ? array_replace($line,['sell'=>0,'cost'=>0]) : $line,$data['lines']);
            }
            $rates=AirRates::validate($data);
            if ($deferRates) $rates['pending_rates']=true;
            if ($deferClient) $rates['pending_client']=true;
            Order::ensureAirPricing();
        }

        $customerId  = null;
        $newCustomer = null;

        if ($deferClient) {
            // Keep the relationship genuinely unassigned until an authorized edit.
        } elseif ($request->is_new_customer == '1') {
            $request->validate([
                'new_customer.name'   => 'required|string|max:200',
                'new_customer.mobile' => 'required|string|max:20',
            ]);
            $newCustomer = Customer::create([
                'name'          => $request->input('new_customer.name'),
                'mobile'        => $request->input('new_customer.mobile'),
                'whatsapp'      => $request->input('new_customer.whatsapp') ?: $request->input('new_customer.mobile'),
                'company_name'  => $request->input('new_customer.company_name'),
                'city'          => $request->input('new_customer.city'),
                'email'         => $request->input('new_customer.email'),
                'status'        => 'active',
                'source'        => $request->input('new_customer.source', 'offline'),
                'assigned_to'   => $request->assigned_to,
                'created_by'    => auth()->id(),
                'branch_id'     => auth()->user()->branch_id,
                'customer_code' => \App\Models\Customer::generateCode(auth()->user()->branch_id),
            ]);
            $customerId = $newCustomer->id;
        } else {
            $request->validate(['customer_id' => 'required|exists:customers,id']);
            $customerId = $request->customer_id;
        }

        $grossWeight       = (float) ($request->input('gross_weight_kg', 0));
        $chargeableWeight  = (float) ($request->input('chargeable_weight_kg', 0)) ?: $grossWeight;
        $numCartons        = (int)   ($request->input('num_cartons', 0));
        $sellRate          = (float) ($request->input('sell_rate', 0));
        $costRate          = (float) ($request->input('cost_rate', 0));
        $additionalCharges = (float) ($request->input('additional_charges', 0));
        $totalAmount       = ($chargeableWeight * $sellRate) + $additionalCharges;

        // Air orders are identified by the CPLE tracking number (PK + year + 4 random
        // digits, e.g. PK20269675) instead of the old internal SPD-ORD-xxxx number —
        // same approach Sea orders already use with their C5xxxxxxxxxx number.
        $cpleTracking = Order::generateCpleTracking($request->shipment_type);

        $order = new Order([
            'order_number'           => $cpleTracking,
            'cple_tracking_number'   => $cpleTracking,
            'customer_id'            => $customerId,
            'customer_reference'     => $request->customer_reference,
            'shipment_type'          => $request->shipment_type,
            'origin_city'            => $request->origin_city,
            'destination_city'       => $request->destination_city ?? 'Karachi',
            'shipper_name'           => $request->shipper_name,
            'shipper_phone'          => $request->shipper_phone,
            'shipper_email'          => $request->shipper_email,
            'shipper_address'        => $request->shipper_address,
            'cargo_description'      => $request->cargo_description,
            'special_instructions'   => $request->special_instructions,
            'rate_per_kg'            => $sellRate,
            'cost_price_per_kg'      => $costRate,
            'rate_per_cbm'           => $request->rate_per_cbm ?? 0,
            'additional_charges'     => $additionalCharges,
            'additional_charges_note'=> $request->additional_charges_note,
            'customs_charges'        => $request->customs_charges ?? 0,
            'handling_charges'       => $request->handling_charges ?? 0,
            'delivery_charges'       => $request->delivery_charges ?? 0,
            'total_weight_kg'        => $grossWeight,
            'total_chargeable_weight'=> $chargeableWeight,
            'total_pieces'           => $numCartons,
            'carton_length_cm'       => $request->input('carton_length_cm') ?: null,
            'carton_width_cm'        => $request->input('carton_width_cm') ?: null,
            'carton_height_cm'       => $request->input('carton_height_cm') ?: null,
            'total_amount'           => $totalAmount,
            'status'                 => 'pending',
            'order_date'             => $request->input('order_date') ?: now()->toDateString(),
            'assigned_to'            => $request->assigned_to ?? auth()->id(),
            'created_by'             => auth()->id(),
            'branch_id'              => auth()->user()->branch_id,
        ]);

        if ($rates) {
            $order->air_pricing=$rates;
            $order->fill(AirRates::fields($rates,$order->shipmentExtras()));
            $grossWeight=$rates['gross'];
        }
        $order->save();
        $items = $request->items;
        if ($rates && $request->has('lines.0.mode')) {
            $items = array_map(static function ($line) {
                $cn = preg_split('/[\s,;|]+/', $line['cn'], -1, PREG_SPLIT_NO_EMPTY);
                return [
                    'product_name' => $line['name'],
                    'china_tracking_number' => $cn ? implode(',', array_unique($cn)) : null,
                    'quantity' => $line['cartons'],
                    'weight_kg' => $line['gross'],
                ];
            }, $rates['lines']);
        }
        $items = $items ?: [[
            'product_name' => 'Shipment',
            'quantity'     => $numCartons ?: 1,
            'weight_kg'    => $grossWeight,
        ]];
        foreach ($items as $item) {
            if (empty($item['product_name'])) continue;
            OrderItem::create([
                'order_id'              => $order->id,
                'china_tracking_number' => $item['china_tracking_number'] ?? null,
                'product_name'          => $item['product_name'],
                'quantity'              => $item['quantity'] ?? 1,
                'weight_kg'             => $item['weight_kg'] ?? 0,
                'notes'                 => $item['notes'] ?? null,
                'status'                => 'pending',
            ]);
        }

        // Fast-path: skip "Book Parcel" and go straight to "Shipment Inbound" when
        // the New Order popup's "Also mark as Inbound" checkbox was ticked. Reuses
        // the exact same status-update logic (invoice generation, history log,
        // customer email) as the normal Inbound popup on the listing table.
        if ($request->boolean('mark_inbound')) {
            $inboundRequest = new Request([
                'status'                  => 'shipment_inbound',
                'total_weight_kg'         => $request->input('inbound_total_weight_kg', 0),
                'selling_price_per_kg'    => $request->input('inbound_sell_rate', 0),
                'cost_price_per_kg'       => $request->input('inbound_cost_rate', 0),
                'additional_charges'      => $request->input('inbound_additional_charges', 0),
                'speedaf_tracking_number' => $request->input('inbound_speedaf_tracking'),
                'inbound_date'            => $order->order_date ? \Carbon\Carbon::parse($order->order_date)->toDateString() : now()->toDateString(),
                'notes'                   => 'Marked inbound at creation (New Order popup)',
            ]);
            $this->updateStatus($inboundRequest, $order);
        }

        $msg = $newCustomer
            ? "Order {$order->order_number} created! Customer '{$newCustomer->name}' also added."
            : "Order {$order->order_number} created successfully!";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'      => true,
                'message'      => $msg,
                'order_id'     => $order->id,
                'order_number' => $order->order_number,
            ]);
        }

        return redirect()->route('orders.index')->with('success', $msg);
    }

public function show(Order $order)
    {
        $this->authorizeRecord($order);
        $order->load(['customer', 'items', 'history.changedBy', 'assignedTo', 'createdBy', 'invoice']);
        if ($order->total_amount == 0 && $order->items->count() > 0) $order->previewTotals();
        \App\Models\OrderCarton::ensureTable();
        $cartons = $order->shipment_type === 'air' ? \App\Models\OrderCarton::where('order_id', $order->id)->orderBy('id')->get() : collect();
        return view('orders.show', compact('order', 'cartons'));
    }

    /** Background refresh used by the Air Orders page: pulls fresh Speedaf statuses, then the page reloads its rows. */
    public function refreshLive(Request $request)
    {
        return response()->json(\App\Support\SheetRefresh::request(true, $request->boolean('poll')));
    }

    /** Set the full list of Speedaf numbers (one per carton) of an Air order. */
    public function saveCartons(Request $request, Order $order)
    {
        $this->authorizeRecord($order);
        if ($order->shipment_type !== 'air') {
            return back()->with('error', 'Cartons sirf Air orders ke liye hain.');
        }
        $request->validate(['numbers' => 'required|string|max:20000']);
        $list = \App\Models\OrderCarton::parseList($request->numbers);
        if (!$list) {
            return back()->with('error', 'Koi Speedaf number nahi mila.');
        }
        \DB::table('orders')->where('id', $order->id)->update(['speedaf_tracking_number' => $list[0]]);
        \App\Models\OrderCarton::syncFor($order, $list);
        return back()->with('success', count($list) > 1
            ? count($list) . ' cartons save ho gaye. Status sab se peeche wale carton ke hisaab se chalega.'
            : 'Speedaf number save ho gaya (ek hi carton).');
    }

    public function edit(Order $order)
    {
        $this->authorizeRecord($order);
        $order->load('items');
        $customers = Customer::where('status', 'active')->get();
        $employees = User::where('status', 'active')->get();
        return view('orders.edit', compact('order', 'customers', 'employees'));
    }

    public function update(Request $request, Order $order)
    {
        $this->authorizeRecord($order);
        Order::ensureShipperColumns();
        Order::ensureNewOrderColumns();   // customer_reference ("Mark")
        $request->validate([
            'customer_id' => 'sometimes|required|exists:customers,id',
            'assigned_to' => 'nullable|exists:users,id',
            'complete_new_customer' => 'sometimes|boolean',
        ]);
        if ($order->pendingAirClient()) {
            if ($request->boolean('complete_new_customer')) {
                $request->validate(['new_customer.name'=>'required|string|max:200','new_customer.mobile'=>'required|string|max:20','new_customer.company_name'=>'nullable|string|max:200','new_customer.city'=>'nullable|string|max:100']);
                $customer=\DB::transaction(function() use ($order,$request) {
                    $current=Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                    if (!$current->pendingAirClient()) throw ValidationException::withMessages(['complete_new_customer'=>'Client already assigned. Reopen the order.']);
                    $customer=Customer::create([
                        'name'=>$request->input('new_customer.name'),'mobile'=>$request->input('new_customer.mobile'),
                        'whatsapp'=>$request->input('new_customer.mobile'),'company_name'=>$request->input('new_customer.company_name'),
                        'city'=>$request->input('new_customer.city'),'status'=>'active','source'=>'offline',
                        'assigned_to'=>$current->assigned_to ?: auth()->id(),'created_by'=>auth()->id(),
                        'branch_id'=>$current->branch_id,'customer_code'=>Customer::generateCode($current->branch_id),
                    ]);
                    $current->update(['customer_id'=>$customer->id]);
                    return $customer;
                });
                $request->merge(['customer_id'=>$customer->id]);
            } elseif ($request->filled('customer_id')) {
                $user=auth()->user();
                abort_unless(Customer::where('status','active')->where('branch_id',$order->branch_id)
                    ->when($user->isSales(),fn($q)=>$q->where('created_by',$user->id))
                    ->whereKey($request->input('customer_id'))->exists(),403);
            }
        } elseif ($request->boolean('complete_new_customer')) {
            throw ValidationException::withMessages(['complete_new_customer'=>'This order already has a customer.']);
        }
        if ($order->air_pricing) {
            // Only the shipment editor can change split freight.
            foreach (['rate_per_kg','total_weight_kg','shipment_type','additional_charges','customs_charges','handling_charges','delivery_charges'] as $field) {
                if ($request->has($field)) $request->merge([$field=>$order->$field]);
            }
        }
        $order->update(array_filter($request->only([
            'customer_id','shipment_type','origin_city','destination_city',
            'cargo_description','special_instructions',
            'rate_per_kg','rate_per_cbm',
            'additional_charges','additional_charges_note',
            'customs_charges','handling_charges','delivery_charges',
            'assigned_to','flight_number','inbound_date',
            'shipper_name','shipper_phone','shipper_email','shipper_address',
            'customer_reference','total_weight_kg','total_pieces',
        ]), fn ($v, $k) => $v !== null || !in_array($k, ['total_weight_kg', 'total_pieces'], true), ARRAY_FILTER_USE_BOTH));

        if ($request->items) {
            foreach ($request->items as $itemId => $data) {
                $item = OrderItem::find($itemId);
                if ($item && $item->order_id == $order->id) {
                    $freight = floatval($data['weight_kg'] ?? 0) * floatval($data['rate_per_kg'] ?? 0);
                    $item->update([
                        'product_name'          => $data['product_name'] ?? $item->product_name,
                        'china_tracking_number' => $data['china_tracking_number'] ?? null,
                        'quantity'              => $data['quantity'] ?? 1,
                        'weight_kg'             => $data['weight_kg'] ?? 0,
                        'rate_per_kg'           => $data['rate_per_kg'] ?? 0,
                        'freight_amount'        => $freight,
                        'notes'                 => $data['notes'] ?? null,
                    ]);
                }
            }
        }

        if ($request->new_items) {
            foreach ($request->new_items as $data) {
                if (empty($data['product_name'])) continue;
                $freight = floatval($data['weight_kg'] ?? 0) * floatval($data['rate_per_kg'] ?? 0);
                OrderItem::create([
                    'order_id'              => $order->id,
                    'product_name'          => $data['product_name'],
                    'china_tracking_number' => $data['china_tracking_number'] ?? null,
                    'quantity'              => $data['quantity'] ?? 1,
                    'weight_kg'             => $data['weight_kg'] ?? 0,
                    'rate_per_kg'           => $data['rate_per_kg'] ?? 0,
                    'freight_amount'        => $freight,
                    'notes'                 => $data['notes'] ?? null,
                    'status'                => 'pending',
                ]);
            }
        }

        // Chinese (customer) tracking numbers from the quick-edit popup (one per line)
        if ($request->has('china_numbers')) {
            $order->load('items');
            $order->setChinaTrackings(preg_split('/[\s,;|]+/', (string) $request->input('china_numbers'), -1, PREG_SPLIT_NO_EMPTY) ?: []);
        }

        // Speedaf tracking number(s) from the quick-edit popup (one per line; several = cartons)
        if ($request->filled('speedaf_numbers')) {
            $spd = \App\Models\OrderCarton::parseList($request->input('speedaf_numbers'));
            if ($spd) {
                \DB::table('orders')->where('id', $order->id)->update(['speedaf_tracking_number' => $spd[0]]);
                if ($order->shipment_type === 'air') {
                    \App\Models\OrderCarton::syncFor($order, $spd);
                }
            }
        }

        // Rate & profit per KG: bill, total cost and profit are worked out, never typed
        if (!$order->air_pricing && is_array($request->input('pricing'))) {
            $p    = $request->input('pricing');
            $cw   = max(0, (float) ($p['cw'] ?? 0));
            $sell = max(0, (float) ($p['sell'] ?? 0));
            $cost = max(0, (float) ($p['cost'] ?? 0));
            if ($cw > 0 || $sell > 0 || $cost > 0) {
                $order->refresh();
                $bill   = round($cw * $sell, 2);
                $profit = $cost > 0 ? round($bill - $cw * $cost, 2) : 0;
                $extra  = (float) $order->customs_charges + (float) $order->handling_charges
                        + (float) $order->delivery_charges + (float) $order->additional_charges;
                $order->update([
                    'total_chargeable_weight' => $cw,
                    'rate_per_kg'             => $sell,
                    'selling_price_per_kg'    => $sell,
                    'cost_price_per_kg'       => $cost,
                    'freight_amount'          => $bill,
                    'total_amount'            => $bill + $extra,
                    'profit_amount'           => max($profit, 0),
                    'loss_amount'             => $profit < 0 ? abs($profit) : 0,
                ]);
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }
        return redirect()->route('orders.show', $order)->with('success', 'Order updated!');
    }

    public function destroy(Order $order)
    {
        $this->authorizeRecord($order);
        $blocked = null;
        try {
            \DB::transaction(function () use ($order, &$blocked) {
                $blocked = $order->releaseInvoiceForDeletion();
                if ($blocked) {
                    return;
                }
                $order->items()->delete();
                $order->history()->delete();
                $order->delete();
            });
        } catch (\Exception $e) {
            report($e);
            $blocked = 'Could not delete this order. Please try again.';
        }

        if ($blocked) {
            if (request()->ajax()) {
                return response()->json(['success' => false, 'message' => $blocked], 422);
            }
            return back()->with('error', $blocked);
        }

        if (request()->ajax()) {
            return response()->json(['success' => true]);
        }
        return redirect()->route('orders.index')->with('success', 'Order deleted successfully!');
    }

    /** Admin: delete many ticked orders at once (same rules as a single delete). */
    public function bulkDestroy(Request $request)
    {
        $data = $request->validate(['ids' => 'required|array|min:1|max:500', 'ids.*' => 'integer']);
        $done = 0;
        $skipped = [];
        foreach (Order::whereIn('id', $data['ids'])->get() as $order) {
            $this->authorizeRecord($order);
            $blocked = null;
            try {
                \DB::transaction(function () use ($order, &$blocked) {
                    $blocked = $order->releaseInvoiceForDeletion();
                    if ($blocked) {
                        return;
                    }
                    $order->items()->delete();
                    $order->history()->delete();
                    $order->delete();
                });
            } catch (\Exception $e) {
                report($e);
                $blocked = 'delete nahi ho saka';
            }
            $blocked ? $skipped[] = ($order->sheet_job_no ?: $order->order_number) . ': ' . $blocked : $done++;
        }
        $msg = "{$done} orders delete ho gaye.";
        if ($skipped) {
            return back()->with('success', $msg)->with('error', count($skipped) . ' skip hue — ' . implode(' | ', array_slice($skipped, 0, 5)));
        }
        return back()->with('success', $msg);
    }

    public function undoStatus(Request $request, Order $order)
    {
        $this->authorizeRecord($order);
        // Get last 2 history entries
        $history = \App\Models\OrderHistory::where('order_id', $order->id)
            ->latest()->limit(2)->get();

        if ($history->count() < 1) {
            return response()->json(['success'=>false,'error'=>'No previous status to revert to!'], 422);
        }

        // Get previous status
        $lastHistory  = $history->first();
        $prevStatus   = $lastHistory->old_status;

        if (!$prevStatus) {
            return response()->json(['success'=>false,'error'=>'Cannot undo - no previous status found!'], 422);
        }

        // Revert order status
        $order->update(['status' => $prevStatus]);

        // Delete last history entry
        $lastHistory->delete();

        // Log undo
        try {
            \App\Models\OrderHistory::create([
                'order_id'   => $order->id,
                'old_status' => $lastHistory->new_status,
                'new_status' => $prevStatus,
                'notes'      => 'Status reverted (Undo)',
                'changed_by' => auth()->id(),
            ]);
        } catch (\Exception $e) {}

        return response()->json([
            'success'    => true,
            'new_status' => $prevStatus,
        ]);
    }

    /** Admin correction: set any status, also backwards. Logged in the timeline. */
    public function forceStatus(Request $request, Order $order)
    {
        $this->authorizeRecord($order);
        Order::ensureStatusColumn();
        $request->validate(['status' => ['required', 'string', \Illuminate\Validation\Rule::in([
            'pending', 'shipment_inbound', 'clearance_in_process', 'delivery_to_airport', 'flight_departed', 'flight_arrived',
            'customs', 'khi_warehouse', 'payment_received', 'departed_for_tcs', 'delivered', 'cancelled',
        ])]]);

        $old = $order->status;
        $new = $request->status;
        if ($order->pendingAirDetails() && in_array($new,['payment_received','departed_for_tcs','delivered'],true)) {
            return back()->with('error','Complete client details and rates before payment or final delivery.');
        }
        if ($old === $new) {
            return back()->with('success', 'Status pehle se ' . $order->status_label . ' hi hai.');
        }

        $data = ['status' => $new];
        if ($old === 'delivered' && $new !== 'delivered') {
            $data['delivery_date'] = null;          // it was not delivered after all
        }
        if ($new === 'customs' && empty($order->customs_clearance_date)) {
            $data['customs_clearance_date'] = now()->toDateString();
        }
        \DB::table('orders')->where('id', $order->id)->update($data);

        \App\Models\OrderHistory::create([
            'order_id'        => $order->id,
            'old_status'      => $old,
            'new_status'      => $new,
            'tracking_number' => $order->speedaf_tracking_number,
            'notes'           => 'Status manually corrected by ' . (auth()->user()->name ?? 'admin'),
            'changed_by'      => auth()->id(),
        ]);

        return back()->with('success', 'Status badal kar ' . ucwords(str_replace('_', ' ', $new)) . ' kar diya gaya.');
    }

    public function updateStatus(Request $request, Order $order)
    {
        $this->authorizeRecord($order);
        Order::ensureStatusColumn();
        $request->validate(['status' => ['required', 'string', \Illuminate\Validation\Rule::in([
            'pending', 'shipment_inbound', 'clearance_in_process', 'delivery_to_airport', 'flight_departed', 'flight_arrived',
            'customs', 'khi_warehouse', 'payment_received', 'departed_for_tcs', 'delivered', 'cancelled',
        ])]]);

        $newStatus = $request->status;
        $old       = $order->status;
        if ($order->pendingAirDetails() && in_array($newStatus,['payment_received','departed_for_tcs','delivered'],true)) {
            return response()->json(['success'=>false,'error'=>'Complete client details and rates before payment or final delivery.'],422);
        }

        // Delivered always requires who received it. Self pickup (customer collected it from our
        // Karachi warehouse, no courier) also needs the receiver's phone number.
        $selfPickup = $newStatus === 'delivered' && filter_var($request->input('self_received'), FILTER_VALIDATE_BOOLEAN);
        if ($newStatus === 'delivered') {
            $request->validate([
                'received_name'   => 'required|string|max:120',
                'received_number' => ($selfPickup ? 'required' : 'nullable') . '|string|max:40',
            ], [
                'received_name.required'   => 'Jis ne shipment receive ki uska naam likhna zaroori hai.',
                'received_number.required' => 'Self pickup mein receive karne wale ka number likhna zaroori hai.',
            ]);
            \App\Models\Order::ensureSelfReceiveColumns();
        }

        $updateData = ['status' => $newStatus];

        if ($newStatus === 'delivered') {
            $updateData['received_name']   = trim($request->received_name);
            $updateData['received_number'] = $request->filled('received_number') ? trim($request->received_number) : null;
            $updateData['self_received']   = $selfPickup;
            if ($selfPickup) {
                $updateData['local_courier'] = null;
                $updateData['tcs_tracking_number'] = null;
            }
        }

        // Save inbound_date from request
        if ($request->inbound_date) {
            $updateData['inbound_date'] = $request->inbound_date;
        }

        // Date tracking per status
        $dateMap = [
            'shipment_inbound'      => 'china_received_date',
            'delivery_to_airport'   => 'departure_date',
            'customs'               => 'customs_clearance_date',
            'khi_warehouse'         => 'karachi_received_date',
            'delivered'             => 'delivery_date',
        ];
        if (isset($dateMap[$newStatus])) {
            $updateData[$dateMap[$newStatus]] = $request->delivery_date ?: now()->toDateString();
        }

        // Inbound - weight, rate, speedaf tracking
        if ($newStatus === 'shipment_inbound') {
            $tw      = floatval($request->total_weight_kg ?? 0);
            $sellKg  = floatval($request->selling_price_per_kg ?? $request->rate_per_kg ?? 0);
            $costKg  = floatval($request->cost_price_per_kg ?? 0);
            $charge = (float)$order->total_chargeable_weight ?: $tw;
            $freight = round($charge * $sellKg,2);
            $extra   = floatval($request->additional_charges ?? 0);
            $profit  = ($sellKg - $costKg) * $charge;

            $updateData['total_weight_kg']      = $tw;
            $updateData['rate_per_kg']          = $sellKg;
            $updateData['selling_price_per_kg'] = $sellKg;
            $updateData['cost_price_per_kg']    = $costKg;
            $updateData['freight_amount']       = $freight;
            $updateData['additional_charges']   = $extra;
            $updateData['total_amount']         = round($freight + $extra + (float)$order->customs_charges + (float)$order->handling_charges + (float)$order->delivery_charges,2);
            $updateData['profit_amount']        = $profit > 0 ? $profit : 0;
            $updateData['loss_amount']          = $profit < 0 ? abs($profit) : 0;
            if ($order->air_pricing) {
                $updateData=array_replace($updateData,AirRates::fields($order->air_pricing,$order->shipmentExtras()));
                $updateData['additional_charges']=$order->additional_charges;
            }
            $updateData['inbound_date']         = $request->inbound_date ?? now()->toDateString();
            $updateData['china_received_date']  = now()->toDateString();

            if ($request->speedaf_tracking_number) {
                // one Chinese tracking can ship as 10-200 cartons, each with its own Speedaf number:
                // the first goes on the order, the whole list is kept as cartons (air only)
                $spdList = \App\Models\OrderCarton::parseList($request->speedaf_tracking_number);
                $updateData['speedaf_tracking_number'] = $spdList[0] ?? $request->speedaf_tracking_number;
                if ($order->shipment_type === 'air' && count($spdList) > 1) {
                    \App\Models\OrderCarton::syncFor($order, $spdList);
                }
            }

            // Update items weight equally (fallback if no per-item data sent)
            if (!$order->air_pricing && $tw > 0 && !$request->item_data) {
                $itemCount = $order->items()->count();
                if ($itemCount > 0) {
                    $wPerItem = round($tw / $itemCount, 3);
                    $order->items()->update(['weight_kg' => $wPerItem]);
                }
            }
        }

        // Last Mile is TCS only. The CRM follows the consignment on TCS's site and marks it Delivered.
        if ($newStatus === 'departed_for_tcs') {
            $cn = trim((string) $request->tcs_tracking_number);
            if ($cn === '') {
                return response()->json(['success' => false, 'error' => 'TCS consignment number required!'], 422);
            }
            \App\Services\TcsTrackingService::ensureColumns();
            $updateData['tcs_tracking_number'] = $cn;
            $updateData['local_courier']        = 'TCS';
            $updateData['self_received']        = false;
            $updateData['payment_received']     = true;
            $updateData['payment_received_at']  = $order->payment_received_at ?: now();
        }

        // Payment received - also mark invoice as paid
        if ($newStatus === 'payment_received') {
            $updateData['payment_received']    = true;
            $updateData['payment_received_at'] = now();

            // Mark invoice as paid
            if ($order->invoice_id) {
                try {
                    $invoice = \App\Models\Invoice::find($order->invoice_id);
                    if ($invoice) {
                        $invoice->update([
                            'status'     => 'paid',
                            'paid_amount'=> $invoice->total_amount,
                            'balance_due'=> 0,
                            'paid_at'    => now(),
                        ]);
                    }
                } catch (\Exception $e) {}
            }
        }

        $order->update($updateData);

        // Save per-item data (weight/qty/basis/rate) if provided
        if ($request->item_data && !$order->air_pricing) {
            try {
                $rows = json_decode($request->item_data, true);
                if ($rows) {
                    $existingItems = $order->items()->orderBy('id')->get();
                    foreach ($rows as $i => $row) {
                        if (isset($existingItems[$i])) {
                            $basis = $row['basis'] ?? 'kg';
                            \DB::table('order_items')->where('id', $existingItems[$i]->id)->update([
                                'weight_kg'      => floatval($row['weight'] ?? 0),
                                'quantity'       => intval($row['qty'] ?? 0) ?: 1,
                                'pricing_basis'  => $basis,
                                'rate_per_kg'    => $basis === 'kg' ? floatval($row['sell'] ?? 0) : 0,
                                'rate_per_piece' => $basis === 'piece' ? floatval($row['sell'] ?? 0) : 0,
                                'freight_amount' => floatval($row['freight'] ?? 0),
                            ]);
                        }
                    }
                }
            } catch (\Exception $e) {}
        }

        // Auto invoice on shipment_inbound — DISABLED per request (2026-09-27): invoices are now
        // created manually only, once a tracking reaches Karachi Warehouse.
        if (false && $newStatus === 'shipment_inbound' && !$order->invoice_id) {
            try {
                $order->load(['customer', 'items']);
                $settings = \App\Models\InvoiceSetting::getSettings();
                $freightAmt = floatval($order->freight_amount ?? 0);
                $extraAmt   = floatval($order->additional_charges ?? 0);
                $totalAmt   = $freightAmt + $extraAmt;

                $invoice = \App\Models\Invoice::create([
                    'invoice_number'  => \App\Models\Invoice::generateNumber(),
                    'customer_id'     => $order->customer_id,
                    'order_id'        => $order->id,
                    'invoice_date'    => now()->toDateString(),
                    'due_date'        => now()->addDays(12)->toDateString(),
                    'status'          => 'created',
                    'discount_type'   => 'fixed',
                    'discount_value'  => 0,
                    'tax_percentage'  => 0,
                    'currency'        => 'PKR',
                    'currency_symbol' => 'Rs.',
                    'subtotal'        => $totalAmt,
                    'total_amount'    => $totalAmt,
                    'balance_due'     => $totalAmt,
                    'notes'           => "Order: {$order->order_number}",
                    'terms'           => '',
                    'paid_amount'     => 0,
                    'created_by'      => auth()->id(),
                    'branch_id'       => $order->branch_id,
                ]);
                // One line per tracking item, each with its own rate/qty/total
                $s = 0;
                foreach ($order->items as $item) {
                    $basis = $item->pricing_basis ?? 'kg';
                    $qty   = $basis === 'piece' ? ($item->quantity ?: 1) : ($item->weight_kg ?: 0);
                    $rate  = $basis === 'piece' ? ($item->rate_per_piece ?? 0) : ($item->rate_per_kg ?? 0);
                    $lineTotal = $item->freight_amount > 0 ? $item->freight_amount : ($qty * $rate);

                    \App\Models\InvoiceItem::create([
                        'invoice_id'      => $invoice->id,
                        'description'     => $item->product_name,
                        'tracking_number' => $item->china_tracking_number ?: $item->speedaf_tracking_number,
                        'quantity'        => $qty,
                        'unit'            => $basis === 'piece' ? 'pcs' : 'kg',
                        'unit_price'      => $rate,
                        'total'           => $lineTotal,
                        'pricing_basis'   => $basis,
                        'sort_order'      => $s++,
                    ]);
                }
                // Add additional charges if any
                if ($order->additional_charges > 0) {
                    \App\Models\InvoiceItem::create([
                        'invoice_id'  => $invoice->id,
                        'description' => 'Additional Charges',
                        'quantity'    => 1,
                        'unit'        => 'pcs',
                        'unit_price'  => $order->additional_charges,
                        'total'       => $order->additional_charges,
                        'sort_order'  => 99,
                    ]);
                }
                $invoice->load('items');
                $invoice->recalculate();
                $order->update(['invoice_id' => $invoice->id]);
            } catch (\Exception $e) {}
        }

        // Log history
        try {
            \App\Models\OrderHistory::create([
                'order_id'        => $order->id,
                'old_status'      => $old,
                'new_status'      => $newStatus,
                'notes'           => $selfPickup
                    ? 'Self pickup — received by ' . trim($request->received_name) . ' (' . trim((string) $request->received_number) . ')'
                    : ($request->notes ?? 'Status updated'),
                'tracking_number' => $request->tcs_tracking_number ?? $request->speedaf_tracking_number ?? null,
                'changed_by'      => auth()->id(),
            ]);
        } catch (\Exception $e) {}

        // Email the customer if this status is enabled in Email Notification Settings
        if ($newStatus !== $old) {
            \App\Services\ShipmentNotificationService::notify($order->fresh(), $newStatus);
        }

        return response()->json([
            'success' => true,
            'status'  => $order->fresh()->status_label,
        ]);
    }


    public function assignTracking(Request $request, Order $order, OrderItem $item)
    {
        $this->authorizeRecord($order);
        abort_unless((int) $item->order_id === (int) $order->id, 404);
        $request->validate(['speedaf_tracking_number' => 'required|string|max:50']);

        $tracking = $request->speedaf_tracking_number === 'AUTO'
            ? Order::generateSpeedafTracking($order->shipment_type)
            : $request->speedaf_tracking_number;

        $item->update(['speedaf_tracking_number' => $tracking, 'status' => 'china_warehouse']);

        $allHaveTracking = $order->items()->whereNull('speedaf_tracking_number')->count() === 0;

        if ($allHaveTracking && $order->status === 'china_warehouse') {
            $order->update(['status' => 'tracking_generated']);
            try {
                OrderHistory::create([
                    'order_id'        => $order->id,
                    'old_status'      => 'china_warehouse',
                    'new_status'      => 'tracking_generated',
                    'notes'           => "All items tracked. Last: $tracking",
                    'tracking_number' => $tracking,
                    'changed_by'      => auth()->id(),
                ]);
            } catch (\Exception $e) {}
        }

        return response()->json([
            'success'           => true,
            'tracking'          => $tracking,
            'all_have_tracking' => $allHaveTracking,
            'new_status'        => $order->fresh()->status_label,
        ]);
    }

    public function recordPayment(Request $request, Order $order)
    {
        $this->authorizeRecord($order);
        Order::whereKey($order->id)
            ->where(fn($q) => $q->whereNull('payment_received')->orWhere('payment_received', false))
            ->update(['payment_received' => true, 'payment_received_at' => now()]);
        return response()->json(['success' => true, 'message' => 'Payment recorded!']);
    }

    public function addItem(Request $request, Order $order)
    {
        $this->authorizeRecord($order);
        $request->validate(['product_name' => 'required|string']);
        $item = OrderItem::create([
            'order_id'              => $order->id,
            'china_tracking_number' => $request->china_tracking_number,
            'product_name'          => $request->product_name,
            'quantity'              => $request->quantity ?? 1,
            'weight_kg'             => $request->weight_kg ?? 0,
            'notes'                 => $request->notes,
            'status'                => 'pending',
        ]);
        return response()->json(['success' => true, 'item' => $item]);
    }

    public function removeItem(Order $order, OrderItem $item)
    {
        $this->authorizeRecord($order);
        abort_unless((int) $item->order_id === (int) $order->id, 404);
        $item->delete();
        return response()->json(['success' => true]);
    }

    public function chinaReceiveForm(Order $order)
    {
        $this->authorizeRecord($order);
        $order->load(['customer', 'items']);
        return view('orders.china_receive', compact('order'));
    }

    public function chinaReceiveConfirm(Request $request, Order $order)
    {
        $this->authorizeRecord($order);
        if ($order->air_pricing) return back()->with('error','Use the Air Orders inbound action for split shipments.');
        $order->load('items');
        $totalActual = 0; $totalChargeable = 0; $totalCbm = 0; $totalFreight = 0;

        foreach ((array) $request->items as $itemId => $data) {
            $item = $order->items->find($itemId);
            if (!$item) continue;
            $l = $data['length_cm'] ?? 0; $w = $data['width_cm'] ?? 0; $h = $data['height_cm'] ?? 0;
            $cbm        = ($l && $w && $h) ? round(($l * $w * $h) / 1000000, 3) : 0;
            $chargeable = $data['chargeable_weight_kg'] ?? $data['actual_weight_kg'] ?? 0;
            $rate       = $data['rate_per_kg'] ?? 0;
            $freight    = round($chargeable * $rate, 2);
            $item->update([
                'actual_weight_kg'     => $data['actual_weight_kg'] ?? 0,
                'chargeable_weight_kg' => $chargeable,
                'weight_kg'            => $data['actual_weight_kg'] ?? 0,
                'rate_per_kg'          => $rate,
                'freight_amount'       => $freight,
                'length_cm'            => $l ?: null,
                'width_cm'             => $w ?: null,
                'height_cm'            => $h ?: null,
                'cbm'                  => $cbm,
                'china_received_date'  => now()->toDateString(),
                'received_at_china'    => now(),
                'status'               => 'china_warehouse',
            ]);
            $totalActual += floatval($data['actual_weight_kg'] ?? 0);
            $totalChargeable += floatval($chargeable);
            $totalCbm    += $cbm;
            $totalFreight += $freight;
        }

        $order->update([
            'status'                  => 'china_warehouse',
            'china_received_date'     => now()->toDateString(),
            'total_weight_kg'         => $totalActual,
            'total_chargeable_weight' => $totalChargeable,
            'total_cbm'               => $totalCbm,
            'freight_amount'          => $totalFreight,
            'total_amount'            => $totalFreight + floatval($order->customs_charges ?? 0) + floatval($order->handling_charges ?? 0) + floatval($order->delivery_charges ?? 0) + floatval($order->additional_charges ?? 0),
        ]);

        // Auto-generate invoice when China Warehouse — DISABLED per request (2026-09-27): invoices
        // are now created manually only, once a tracking reaches Karachi Warehouse.
        if (false && $newStatus === 'china_warehouse' && !$order->invoice_id) {
            try {
                $order->load(['customer', 'items']);
                $settings = InvoiceSetting::getSettings();
                $invoice = Invoice::create([
                    'invoice_number'  => Invoice::generateNumber(),
                    'customer_id'     => $order->customer_id,
                    'order_id'        => $order->id,
                    'invoice_date'    => now()->toDateString(),
                    'due_date'        => now()->addDays($settings->default_due_days ?? 7)->toDateString(),
                    'status'          => 'created',
                    'discount_type'   => 'fixed',
                    'discount_value'  => 0,
                    'tax_percentage'  => $settings->tax_percentage ?? 0,
                    'currency'        => $settings->currency ?? 'PKR',
                    'currency_symbol' => $settings->currency_symbol ?? 'Rs.',
                    'notes'           => "Order: {$order->order_number}",
                    'terms'           => $settings->default_terms ?? '',
                    'paid_amount'     => 0,
                    'created_by'      => auth()->id(),
                    'branch_id'       => $order->branch_id,
                ]);
                $s2 = 0;
                foreach ($order->items as $item) {
                    $basis = $item->pricing_basis ?? 'kg';
                    $qty   = $basis === 'piece' ? ($item->quantity ?: 1) : ($item->weight_kg ?: 0);
                    $rate  = $basis === 'piece' ? ($item->rate_per_piece ?? 0) : ($item->rate_per_kg ?? 0);
                    $lineTotal = $item->freight_amount > 0 ? $item->freight_amount : ($qty * $rate);
                    InvoiceItem::create([
                        'invoice_id'      => $invoice->id,
                        'description'     => $item->product_name,
                        'tracking_number' => $item->china_tracking_number ?: $item->speedaf_tracking_number,
                        'quantity'        => $qty,
                        'unit'            => $basis === 'piece' ? 'pcs' : 'kg',
                        'unit_price'      => $rate,
                        'total'           => $lineTotal,
                        'pricing_basis'   => $basis,
                        'sort_order'      => $s2++,
                    ]);
                }
                $invoice->load('items');
                $invoice->recalculate();
                $order->update(['invoice_id' => $invoice->id]);
            } catch (\Exception $e) {}
        }

        try {
            OrderHistory::create([
                'order_id'   => $order->id,
                'old_status' => 'pending',
                'new_status' => 'china_warehouse',
                'location'   => 'China Warehouse',
                'notes'      => "Received: {$totalActual}kg actual, {$totalChargeable}kg chargeable, PKR " . number_format($totalFreight),
                'changed_by' => auth()->id(),
            ]);
        } catch (\Exception $e) {}

        return redirect()->route('orders.show', $order)
            ->with('success', "Received at China Warehouse! {$totalChargeable}kg chargeable, PKR " . number_format($totalFreight));
    }

    public function generateInvoice(Order $order)
    {
        $this->authorizeRecord($order);
        if ($order->invoice_id) {
            return redirect()->route('invoices.show', $order->invoice_id)->with('info', 'Invoice already exists.');
        }
        if ($order->pendingAirDetails()) return back()->with('error','Complete client details and rates before invoicing.');
        if (!$order->canGenerateInvoice()) {
            return back()->with('error', 'Invoice only from Karachi Warehouse stage.');
        }

        $order->load(['customer', 'items']);
        $settings = InvoiceSetting::getSettings();

        $invoice = Invoice::create([
            'invoice_number'  => Invoice::generateNumber(),
            'customer_id'     => $order->customer_id,
            'order_id'        => $order->id,
            'invoice_date'    => now()->toDateString(),
            'due_date'        => now()->addDays($settings->default_due_days ?? 7)->toDateString(),
            'status'          => 'created',
            'discount_type'   => 'fixed',
            'discount_value'  => 0,
            'tax_percentage'  => $settings->tax_percentage ?? 0,
            'currency'        => $settings->currency ?? 'PKR',
            'currency_symbol' => $settings->currency_symbol ?? 'Rs.',
            'notes'           => "Order: {$order->order_number}" . ($order->tcs_tracking_number ? "\nTCS: {$order->tcs_tracking_number}" : ''),
            'terms'           => $settings->default_terms ?? '',
            'paid_amount'     => 0,
            'created_by'      => auth()->id(),
            'branch_id'       => $order->branch_id,
        ]);

        $s = 0;
        $quote=\App\Support\FreightInvoice::airQuote($order);
        if ($quote) {
            InvoiceItem::create([
                'invoice_id'=>$invoice->id,'description'=>$order->cargo_description ?: ($order->items->pluck('product_name')->filter()->unique()->join(', ') ?: 'Air freight'),
                'tracking_number'=>$order->items->first()?->china_tracking_number,
                'quantity'=>$quote['charge'],'unit'=>'kg','unit_price'=>$quote['rate'],
                'total'=>$quote['freight'],'pricing_basis'=>'kg','sort_order'=>$s++,
            ]);
        } elseif ($order->air_pricing) {
            foreach ($order->air_pricing['lines'] as $line) {
                $mode = $line['mode'] ?? 'kg';
                $quantity = match ($mode) {
                    'piece' => $line['pieces'],
                    'all_in' => 1,
                    default => $line['kg'],
                };
                InvoiceItem::create([
                    'invoice_id'=>$invoice->id, 'description'=>$line['name'], 'quantity'=>$quantity,
                    'unit'=>$mode === 'kg' ? 'kg' : 'pcs', 'unit_price'=>$line['sell'], 'total'=>$line['bill'],
                    'pricing_basis'=>$mode === 'kg' ? 'kg' : 'piece', 'sort_order'=>$s++,
                ]);
            }
        } else {
            foreach ($order->items as $item) {
                $basis = $item->pricing_basis ?? 'kg';
                $qty   = $basis === 'piece' ? ($item->quantity ?: 1) : ($order->shipment_type==='air' ? ((float)$item->chargeable_weight_kg ?: (float)$item->weight_kg) : (float)$item->weight_kg);
                $rate  = $basis === 'piece' ? ($item->rate_per_piece ?? 0) : ($item->rate_per_kg ?? 0);
                $lineTotal = $order->shipment_type==='air' && $basis==='kg' && $rate>0 ? round($qty*$rate,2) : ($item->freight_amount > 0 ? $item->freight_amount : ($qty * $rate));
                InvoiceItem::create([
                    'invoice_id'      => $invoice->id,
                    'description'     => $item->product_name,
                    'tracking_number' => $item->china_tracking_number ?: $item->speedaf_tracking_number,
                    'quantity'        => $qty,
                    'unit'            => $basis === 'piece' ? 'pcs' : 'kg',
                    'unit_price'      => $rate,
                    'total'           => $lineTotal,
                    'pricing_basis'   => $basis,
                    'sort_order'      => $s++,
                ]);
            }
        }

        foreach ([['Additional charges','additional_charges'],['Customs', 'customs_charges'], ['Handling', 'handling_charges'], ['Delivery', 'delivery_charges']] as [$l, $f]) {
            if ($order->$f > 0) InvoiceItem::create(['invoice_id' => $invoice->id, 'description' => $l, 'quantity' => 1, 'unit' => 'pcs', 'unit_price' => $order->$f, 'total' => $order->$f, 'sort_order' => $s++]);
        }

        $invoice->load('items');
        $invoice->recalculate();
        $order->update(['invoice_id' => $invoice->id]);

        return redirect()->route('invoices.show', $invoice)->with('success', "Invoice {$invoice->invoice_number} generated!");
    }
}
