<?php
namespace App\Http\Controllers;

use App\Support\SeaBilling;
use App\Models\Order;
use App\Support\SheetOptions;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoiceSetting;

class SeaOrderController extends Controller
{
    // Labels here are kept in sync with the customer-facing tracking labels
    // in TrackingApiController::SEA_STEPS, so staff see the same wording the
    // customer sees on the public tracking website (avoids confusion between
    // internal vs customer status names).
    public static $seaStatuses = [
        'inbound'          => ['label'=>'Inbound at China Warehouse',        'color'=>'warning',   'step'=>1],
        'loading'          => ['label'=>'Loading Completed',                 'color'=>'info',      'step'=>2],
        'customs'          => ['label'=>'Customs Clearance Started',         'color'=>'warning',   'step'=>3],
        'khi_warehouse'    => ['label'=>'Arrived at Karachi Warehouse',      'color'=>'success',   'step'=>4],
        'payment_received' => ['label'=>'Payment Received',                  'color'=>'success',   'step'=>5],
        'last_mile'        => ['label'=>'Dispatched for Last-Mile Delivery', 'color'=>'purple',    'step'=>6],
        'delivered'        => ['label'=>'Delivered',                        'color'=>'success',   'step'=>7],
    ];

    // sea_status → unified orders.status (used by invoicing, dashboards, bulk scan)
    public static $statusMap = [
        'pending'          => 'pending',
        'inbound'          => 'shipment_inbound',
        'loading'          => 'clearance_in_process',
        'arrived'          => 'customs',
        'customs'          => 'customs',
        'khi_warehouse'    => 'khi_warehouse',
        'payment_received' => 'payment_received',
        'last_mile'        => 'departed_for_tcs',
        'delivered'        => 'delivered',
    ];

    public static function nextSeaStatus(string $current): ?string
    {
        $flow = [
            'pending'          => 'inbound',
            'inbound'          => 'loading',
            'loading'          => 'customs',
            'arrived'          => 'customs', // safety valve only — retired status, no order can reach it anymore
            'customs'          => 'khi_warehouse',
            'khi_warehouse'    => 'payment_received',
            'payment_received' => 'last_mile',
            'last_mile'        => 'delivered',
        ];
        return $flow[$current] ?? null;
    }

    public function index(Request $request)
    {
        $request->validate([
            'date_from'=>'nullable|date_format:Y-m-d', 'date_to'=>'nullable|date_format:Y-m-d',
            'status'=>'nullable|string|max:60',
        ]);
        Order::ensureChargeUnitColumn();
        Order::ensureContainerDispatchColumns();
        Order::ensureIndexes();
        $user  = auth()->user();
        $query = Order::with(['customer','items','assignedTo','branch','invoice'])
            ->where('shipment_type','sea')
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->when($user->isSales(), fn($q) =>
                $q->where(fn($q2) => $q2->where('assigned_to',$user->id)->orWhere('created_by',$user->id))
            );

        Order::ensureCpleColumn();
        if ($s = $request->get('search')) {
            $terms = array_unique(array_filter(array_map('trim',preg_split('/\R/u', (string) $s)), 'strlen'));
            $query->where(function ($group) use ($terms) {
                foreach ($terms as $s) {
                    $group->orWhere(fn($q) =>
                $q->where('order_number','LIKE',"%$s%")
                  ->orWhereHas('customer', fn($q2) =>
                      $q2->where('name','LIKE',"%$s%")
                        ->orWhere('company_name','LIKE',"%$s%")
                        ->orWhere('mobile','LIKE',"%$s%")
                  )
                  ->orWhere('cple_tracking_number','LIKE',"%$s%")
                  ->orWhere('speedaf_tracking_number','LIKE',"%$s%")
                  ->orWhere('container_number','LIKE',"%$s%")
                  ->orWhere('bl_number','LIKE',"%$s%")
                  ->orWhereHas('items', fn($q2) =>
                      $q2->where('product_name','LIKE',"%$s%")
                        ->orWhere('china_tracking_number','LIKE',"%$s%")
                  )
                    );
                }
            });
        }
        if ($f = $request->get('date_from')) $query->where('created_at', '>=', $f.' 00:00:00');
        if ($f = $request->get('date_to'))   $query->where('created_at', '<', \Carbon\CarbonImmutable::parse($f)->addDay());
        if ($f = $request->get('container_number')) $query->where('container_number', $f);
        if ($f = $request->get('vessel_name'))     $query->where('vessel_name', $f);
        if ($f = $request->get('employee_id')) {
            $query->where(fn($q) => $q->where('assigned_to',$f)->orWhere('created_by',$f));
        }

        if ($city = $request->get('destination')) $query->where('destination_city','like',"%$city%");
        // Count filtered stages and resolve container-specific statuses in one pass.
        $selected = $request->get('status');
        $stats = ['total'=>0];
        $matching = [];
        // Group raw milestones first so the resolver sees each combination just once.
        $groups = (clone $query)->withoutEagerLoads()->select('sea_status','container_status')
            ->selectRaw('COUNT(*) AS tally')->groupBy('sea_status','container_status')->get();
        foreach ($groups as $row) {
            $key = TrackingApiController::resolveSeaStaffKey($row);
            $stats[$key] = ($stats[$key] ?? 0) + (int) $row->tally;
            $stats['total'] += (int) $row->tally;
            if ($selected && $key === $selected) {
                $matching[] = $row->only(['sea_status','container_status']);
            }
        }
        $count = $stats['total'];
        if ($selected) {
            $count = $matching ? $stats[$selected] : 0;
            if (!$matching) $query->whereRaw('1=0');
            else $query->where(function ($any) use ($matching) {
                foreach ($matching as $pair) $any->orWhere(fn($q) => $q->where($pair));
            });
        }

        $perPage = (int) $request->get('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 25, 50, 100], true) ? $perPage : 20;
        $orders = (clone $query)->latest()->orderByDesc('id')->paginate($perPage, total: $count)->withQueryString();

        // When each shipment reached Karachi (or anything after it): the "Transit days" counter stops there.
        $arrivedStatuses = ['khi_warehouse', 'payment_received', 'last_mile', 'delivered'];
        $khiDates = [];
        try {
            $rows = \App\Models\OrderHistory::whereIn('order_id', $orders->pluck('id'))
                ->whereIn('new_status', $arrivedStatuses)->select('order_id','new_status')
                ->selectRaw('MIN(created_at) as created_at')
                ->groupBy('order_id','new_status')->orderBy('created_at')->get();
            foreach ($rows as $r) {
                $isKhi = $r->new_status === 'khi_warehouse';
                if (!isset($khiDates[$r->order_id]) || ($isKhi && empty($khiDates[$r->order_id]['khi']))) {
                    $khiDates[$r->order_id] = ['at' => $r->created_at, 'khi' => $isKhi];
                }
            }
        } catch (\Throwable $e) {}

        // Stream just the billing columns across all filtered pages, without item N+1 queries.
        $columns = ['id','invoice_id','payment_received','status','sea_status','total_weight_kg',
            'total_cbm','charge_unit','charge_rate','total_amount'];
        foreach (SeaBilling::FEES as $fee) {
            if (\App\Support\SchemaGuard::hasColumn('orders', $fee)) $columns[] = $fee;
        }
        $totals = ['cbm' => 0, 'weight' => 0, 'amount' => 0, 'count' => $orders->total()];
        $billingRows = (clone $query)->select($columns)->withSum('items', 'freight_amount')->toBase()->cursor();
        foreach ($billingRows as $row) {
            $totals['cbm'] += (float) $row->total_cbm;
            $totals['weight'] += (float) $row->total_weight_kg;
            $quote = SeaBilling::quote($row, (float) $row->items_sum_freight_amount);
            $totals['amount'] += $quote['total_amount'] ?? (float) $row->total_amount;
        }

        [$containerNumbers, $vesselNames] = SheetOptions::remember($user, 'sea', function () use ($user) {
            // Distinct container numbers
            $containerNumbers = Order::where('shipment_type','sea')
                ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id',$user->branch_id))
                ->whereNotNull('container_number')
                ->where('container_number','!=','')
                ->when($user->isSales(), fn($q) =>
                    $q->where(fn($q2) => $q2->where('assigned_to',$user->id)->orWhere('created_by',$user->id))
                )
                ->orderBy('container_number')->distinct()->pluck('container_number');

            // Distinct vessel/shipping line names
            $vesselNames = Order::where('shipment_type','sea')
                ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id',$user->branch_id))
                ->whereNotNull('vessel_name')
                ->where('vessel_name','!=','')
                ->when($user->isSales(), fn($q) =>
                    $q->where(fn($q2) => $q2->where('assigned_to',$user->id)->orWhere('created_by',$user->id))
                )
                ->orderBy('vessel_name')->distinct()->pluck('vessel_name');
            return [$containerNumbers, $vesselNames];
        });
        $statuses   = self::$seaStatuses;
        $employees  = User::where('status','active')->whereNotIn('role',['super_admin'])->get(['id','name']);
        $customers  = $request->ajax() ? collect() : Customer::where('status','active')
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->when($user->isSales(), fn($q) => $q->where('created_by',$user->id))
            ->get(['id','name','mobile','company_name','customer_code']);
        $costingTeams = Order::$seaCostingTeams;

        if ($request->ajax()) {
            // Partial reload — used by the sea orders page's tabs/pagination/filters
            // and after status updates, so only the results table refreshes instead
            // of the whole page (matches the By Air / general Orders page behaviour).
            return view('sea._results', compact('orders','stats','statuses','employees','customers','costingTeams','totals','containerNumbers','vesselNames','khiDates'));
        }

        return view('sea.index', compact('orders','stats','statuses','employees','customers','costingTeams','totals','containerNumbers','vesselNames','khiDates'));
    }

    public function create()
    {
        $user      = auth()->user();
        $customers = Customer::where('status','active')
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->when($user->isSales(), fn($q) => $q->where('created_by',$user->id))
            ->get();
        $employees = User::where('status','active')
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->get();
        return view('sea.create', compact('customers','employees'));
    }

    public function store(Request $request)
    {
        Order::ensureShipperColumns();
        Order::ensureCpleColumn();
        Order::ensureChargeUnitColumn();
        Order::ensureCostingTeamColumn();
        \App\Models\OrderItem::ensureMarkColumn();
        Order::ensureNewOrderColumns();   // customer_reference ("Mark") may not exist yet on an older database
        $request->validate([
            'customer_id'  => 'required_unless:is_new_customer,1|nullable|integer|exists:customers,id',
            'new_customer.name' => 'required_if:is_new_customer,1|nullable|string|max:150',
            'new_customer.mobile' => 'required_if:is_new_customer,1|nullable|string|max:50',
            'charge_unit' => 'nullable|in:kg,cbm,piece,all_in',
            'cost_rate' => 'nullable|numeric|min:0',
            'charge_rate' => 'nullable|numeric|min:0',
            'inbound_date' => 'nullable|date',
            'assigned_to'  => 'required',
        ]);

        // Handle new customer
        $customerId = $request->customer_id;
        if ($request->is_new_customer == '1' && $request->new_customer) {
            $nc = $request->new_customer;
            $customer = Customer::create([
                'name'         => $nc['name'],
                'mobile'       => $nc['mobile'],
                'whatsapp'     => $nc['whatsapp'] ?? $nc['mobile'],
                'city'         => $nc['city'] ?? null,
                'address'      => $nc['address'] ?? null,
                'company_name' => $nc['company_name'] ?? null,
                'email'        => $nc['email'] ?? null,
                'status'       => 'active',
                'source'       => $request->input('new_customer.source', 'offline'),
                'assigned_to'  => $request->assigned_to,
                'customer_code'=> Customer::generateCode(auth()->user()->branch_id),
                'created_by'   => auth()->id(),
                'branch_id'    => auth()->user()->branch_id,
            ]);
            $customerId = $customer->id;
        }

        // Cost/Sell rate (charge-unit-wise) so profit & loss can be worked out later.
        // For quantity-based units (piece / all_in) we already have enough info at
        // quick-create time to compute a total + profit; kg/cbm units need the
        // weight/CBM entered on the full edit form before a total can be known.
        $chargeUnit = $request->charge_unit ?? 'kg';
        $sellRate   = floatval($request->charge_rate ?? 0);
        $costRate   = floatval($request->cost_rate ?? 0);
        // blank rows (no goods name and no tracking number) are ignored everywhere
        $realRows   = collect($request->input('items', []))->filter(fn ($i) => trim((string) ($i['product_name'] ?? '')) !== '' || trim((string) ($i['china_tracking_number'] ?? '')) !== '');
        $qty        = $realRows->sum(fn ($i) => (float) ($i['quantity'] ?? 0)) ?: 1;
        $cartons    = (int) $realRows->sum(fn ($i) => (int) ($i['cartons'] ?? 0));
        // Gross weight and CBM are typed as the TOTAL for that tracking row (not per carton); the order total is the sum of the rows.
        $rowTotals = fn (string $k) => round($realRows->sum(fn ($i) => (float) ($i[$k] ?? 0)), 3);
        $totalWeight = $rowTotals('weight_each');
        $totalCbm    = $rowTotals('cbm_each');
        $totalWeight = $totalWeight ?: (float) $request->total_weight_kg;
        $totalCbm = $totalCbm ?: (float) $request->total_cbm;
        $basis      = match ($chargeUnit) { 'all_in' => 1, 'kg' => $totalWeight, 'cbm' => $totalCbm, default => $qty };
        // Sea orders are identified by the CPLE tracking number (the same number
        // the customer uses on cple.pk) instead of an internal SPD-ORD-xxxx number.
        $cpleTracking = Order::generateCpleTracking('sea');

        $order = Order::create([
            'order_number'   => $cpleTracking,
            'cple_tracking_number' => $cpleTracking,
            'customer_id'    => $customerId,
            'shipment_type'  => 'sea',
            'sea_status'     => 'inbound',
            'status'         => 'shipment_inbound',
            'origin_city'    => $request->origin_city ?? 'China',
            'destination_city'=> $request->destination_city ?? 'Karachi',
            'shipper_name'    => $request->shipper_name,
            'shipper_phone'   => $request->shipper_phone,
            'shipper_email'   => $request->shipper_email,
            'shipper_address' => $request->shipper_address,
            'cargo_description'=> $request->cargo_description,
            'vessel_name'    => $request->vessel_name,
            'etd_date'       => $request->etd_date,
            'eta_date'       => $request->eta_date,
            'total_cbm'      => $totalCbm ?: ($request->total_cbm ?? 0),
            'total_weight_kg'=> $totalWeight ?: ($request->total_weight_kg ?? 0),
            'rate_per_cbm'   => $request->rate_per_cbm ?? 0,
            'charge_unit'    => $chargeUnit,
            'charge_rate'    => $sellRate,
            'cost_rate'      => $costRate,
            ...SeaBilling::amounts($basis, $sellRate, $costRate),
            'costing_team'   => $request->costing_team ?: null,
            'assigned_to'    => $request->assigned_to ?? auth()->id(),
            'created_by'     => auth()->id(),
            'total_pieces'   => $cartons ?: null,
            'order_date'     => $request->filled('inbound_date') ? \Carbon\Carbon::parse($request->input('inbound_date'))->toDateString() : now()->toDateString(),
            'branch_id'      => auth()->user()->branch_id,
        ]);

        // Add items. A row with only a tracking number takes the goods name of the first named row
        // (or the cargo description), so every tracking number typed in the popup is kept.
        if ($request->items) {
            $fallbackName = collect($request->items)->pluck('product_name')->filter()->first()
                ?: ($request->cargo_description ?: 'Shipment');
            foreach ($request->items as $item) {
                $name = trim((string) ($item['product_name'] ?? '')) ?: (!empty($item['china_tracking_number']) ? $fallbackName : '');
                if ($name !== '') {
                    $order->items()->create([
                        'product_name'         => $name,
                        'mark'                 => trim((string) ($item['mark'] ?? '')) ?: null,
                        'china_tracking_number'=> $item['china_tracking_number'] ?? null,
                        'quantity'             => $item['quantity'] ?? 1,
                        'weight_kg'            => isset($item['weight_each']) ? round((float) $item['weight_each'], 3) : ($item['weight_kg'] ?? 0),
                        'cbm'                  => isset($item['cbm_each']) ? round((float) $item['cbm_each'], 3) : ($item['cbm'] ?? 0),
                    ]);
                }
            }
        }

        // The order's Mark column lists every distinct mark typed on the rows (e.g. "ABC, XYZ").
        $marks = $order->items()->pluck('mark')->map(fn ($m) => trim((string) $m))->filter()->unique()->values();
        if ($marks->isNotEmpty() && !$order->customer_reference) {
            $order->forceFill(['customer_reference' => $marks->join(', ')])->save();
        }

        // "Mark as Inbound Now": same status update the Inbound button does, with the chosen date.
        if (true) {   // Pickup stage retired: every new Sea order is inbound on its inbound date
            $this->updateStatus(new Request([
                'status'       => 'inbound',
                'inbound_date' => $order->order_date ? \Carbon\Carbon::parse($order->order_date)->toDateString() : now()->toDateString(),
            ]), $order);
        }

        if ($request->expectsJson()) {
            $request->session()->flash('success','Sea order '.$order->order_number.' created!');
            return response()->json(['created'=>true,'redirect'=>route('sea.index')],201);
        }
        return redirect()->route('sea.index')->with('success','Sea order '.$order->order_number.' created!');
    }

    public function show(Order $sea)
    {
        $this->authorizeRecord($sea);
        Order::ensureSelfReceiveColumns();
        try {
            $sea->load(['customer','items','history.changedBy','assignedTo']);
        } catch (\Exception $e) {
            $sea->load(['customer','items','history','assignedTo']);
        }
        $statuses    = self::$seaStatuses;
        $nextStatus  = self::nextSeaStatus($sea->sea_status ?? 'pending');
        $currentStep = self::$seaStatuses[$sea->sea_status ?? 'pending']['step'] ?? 1;
        $sea = SeaBilling::display($sea);
        return view('sea.show', compact('sea','statuses','nextStatus','currentStep'));
    }

    public function undoStatus(Order $sea)
    {
        $this->authorizeRecord($sea);
        $last = DB::table('order_history')
            ->where('order_id', $sea->id)
            ->orderByDesc('id')
            ->first();

        if (!$last) {
            return response()->json(['success'=>false,'error'=>'No history to undo!'], 422);
        }

        $prevStatus = $last->old_status;
        if (!$prevStatus) {
            return response()->json(['success'=>false,'error'=>'Cannot undo - no previous status found!'], 422);
        }
        // Keep the unified `status` column in step with sea_status — invoicing, dashboards
        // and the 'unbilled trackings' list all read `status`. Undo used to leave it on the
        // newer value (e.g. still billable as khi_warehouse after reverting to customs).
        DB::table('orders')->where('id', $sea->id)->update([
            'sea_status' => $prevStatus,
            'status'     => self::$statusMap[$prevStatus] ?? 'pending',
        ]);
        DB::table('order_history')->where('id', $last->id)->delete();

        DB::table('order_history')->insert([
            'order_id'   => $sea->id,
            'old_status' => $last->new_status,
            'new_status' => $prevStatus,
            'notes'      => 'Status reverted (Undo)',
            'changed_by' => auth()->id(),
            'created_at' => now(),
        ]);

        return response()->json(['success' => true]);
    }

    public function destroy(Order $sea)
    {
        $this->authorizeRecord($sea);
        $blocked = null;
        try {
            DB::transaction(function () use ($sea, &$blocked) {
                $blocked = $sea->releaseInvoiceForDeletion();
                if ($blocked) {
                    return;
                }
                $sea->items()->delete();
                DB::table('order_history')->where('order_id', $sea->id)->delete();
                $sea->delete();
            });
        } catch (\Exception $e) {
            report($e);
            return response()->json(['success'=>false,'message'=>'Could not delete this order. Please try again.'], 500);
        }
        if ($blocked) {
            return response()->json(['success'=>false,'message'=>$blocked], 422);
        }
        return response()->json(['success' => true]);
    }

    public function edit(Order $sea)
    {
        $this->authorizeRecord($sea);
        $customers = Customer::where('status','active')->get();
        $employees = User::where('status','active')->get();
        return view('sea.edit', compact('sea','customers','employees'));
    }

    public function update(Request $request, Order $sea)
    {
        $this->authorizeRecord($sea);
        Order::ensureShipperColumns();
        Order::ensureChargeUnitColumn();
        Order::ensureNewOrderColumns();

        $request->validate(['customer_id' => 'sometimes|nullable|exists:customers,id']);
        $updateData = [];
        foreach (['customer_id','customer_reference','cargo_description','origin_city','destination_city','eta_date','assigned_to',
                  'shipper_name','shipper_phone','shipper_email','shipper_address',
                  'charge_unit','charge_rate','cost_rate',
                  'total_weight_kg','total_cbm','total_pieces'] as $f) {
            if ($request->has($f)) $updateData[$f] = $request->input($f);
        }

        $request->validate([
            'charge_unit' => 'sometimes|in:kg,cbm,piece,all_in',
            'charge_rate' => 'nullable|numeric|min:0|decimal:0,2',
            'cost_rate' => 'nullable|numeric|min:0|decimal:0,2',
            'total_weight_kg' => 'nullable|numeric|min:0',
            'total_cbm' => 'nullable|numeric|min:0',
            'total_pieces' => 'nullable|integer|min:0',
        ]);
        if ($updateData) {
            $pricing = ['charge_unit','charge_rate','cost_rate','total_weight_kg','total_cbm','total_pieces'];
            $before = (float) $sea->charge_rate;
            foreach ($pricing as $field) {
                if (array_key_exists($field, $updateData) && $updateData[$field] === null) {
                    $updateData[$field] = 0;
                }
            }
            $sea->fill($updateData);
            $changed = collect($pricing)->contains(fn ($key) => $key === 'charge_unit'
                ? ($sea->getOriginal($key) ?? 'kg') !== $sea->$key
                : (float) $sea->getOriginal($key) !== (float) $sea->$key);
            if ($changed && SeaBilling::locked($sea)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['charge_rate' => 'Billing is locked for invoiced or closed orders.']);
            }
            if ($request->hasAny($pricing) && ($before > 0 || (float) $sea->charge_rate > 0)) {
                $itemFreight = (float) $sea->items()->sum('freight_amount');
                $reprice = $changed && ($sea->charge_unit !== 'piece'
                    || $sea->getOriginal('charge_unit') !== 'piece'
                    || (float) $sea->getOriginal('charge_rate') !== (float) $sea->charge_rate
                    || (float) $sea->getOriginal('total_pieces') !== (float) $sea->total_pieces);
                $quote = SeaBilling::quote($sea, $itemFreight, $reprice);
                if ($reprice && $quote === null) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['charge_rate' => 'This shipment uses item rates. Edit the item pricing instead.']);
                }
                if ($quote !== null) $sea->fill($quote);
            }
            $sea->save();
        }

        // Chinese (customer) tracking numbers from the quick-edit popup (one per line)
        if ($request->has('china_numbers')) {
            $sea->load('items');
            $sea->setChinaTrackings(preg_split('/[\\s,;|]+/', (string) $request->input('china_numbers'), -1, PREG_SPLIT_NO_EMPTY) ?: []);
        }

        // Update items (sent only by the full edit form)
        if ($request->items) {
            // The edit form only carries product name + CN tracking. Update existing rows in
            // place (matched by id) so their weight/CBM/rates/freight/Speedaf tracking survive;
            // previously every save deleted all items and recreated them with weight 0.
            $keepIds = [];
            foreach ($request->items as $item) {
                if (empty($item['product_name'])) continue;
                $existing = !empty($item['id']) ? $sea->items()->whereKey($item['id'])->first() : null;
                if ($existing) {
                    $existing->update([
                        'product_name'          => $item['product_name'],
                        'china_tracking_number' => $item['china_tracking_number'] ?? null,
                    ]);
                    $keepIds[] = $existing->id;
                } else {
                    $keepIds[] = $sea->items()->create([
                        'product_name'          => $item['product_name'],
                        'china_tracking_number' => $item['china_tracking_number'] ?? null,
                        'quantity'              => 1,
                        'weight_kg'             => 0,
                    ])->id;
                }
            }
            $sea->items()->whereNotIn('id', $keepIds)->delete();
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'redirect' => route('sea.show', $sea)]);
        }

        return redirect()->route('sea.show', $sea)->with('success','Order updated!');
    }

    public function recalcTotals(Order $sea)
    {
        $this->authorizeRecord($sea);
        if (SeaBilling::locked($sea)) return back()->with('error', 'Billing is locked for invoiced or closed orders.');
        $items = $sea->items()->get();
        $itemFreight = (float) $items->sum('freight_amount');
        $quote = SeaBilling::quote($sea, $itemFreight);
        if ($quote !== null) {
            $sea->update($quote);
        } elseif ($itemFreight > 0 || ((float) $sea->rate_per_kg > 0 && (float) $sea->charge_rate <= 0)) {
            $tw = $items->sum('weight_kg') ?: $sea->total_weight_kg;
            $freight = $itemFreight ?: round($tw * (float) $sea->rate_per_kg, 2);
            $sea->update([
                'total_weight_kg' => $tw,
                'freight_amount' => $freight,
                'total_amount' => round($freight + SeaBilling::fees($sea), 2),
            ]);
        } else {
            return back()->with('error', 'Check the charge unit, quantity and rate in Quick Edit.');
        }
        return redirect()->route('sea.show', $sea)->with('success','Totals recalculated.');
    }

    public function updateStatus(Request $request, Order $sea)
    {
        $this->authorizeRecord($sea);
        $request->validate([
            'status'              => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys(self::$seaStatuses))],
            'tcs_tracking_number' => 'nullable|string|max:60',
            'local_courier'       => 'nullable|string|max:40',
        ]);
        $newStatus = $request->status;
        $old       = \DB::table('orders')->where('id', $sea->id)->value('sea_status') ?? 'pending';

        // NOTE: packing list is no longer required per-order at Inbound — it is now
        // uploaded once per container at dispatch time (Containers page / BulkScanController).

        // Delivery branch: courier (Last Mile as usual) vs customer self-pickup (skip straight to Delivered)
        $selfReceiveData = [];
        if ($newStatus === 'last_mile' && $request->get('delivery_method') === 'self') {
            $request->validate([
                'received_name'   => 'required|string|max:120',
                'received_number' => 'required|string|max:30',
                'delivery_date'   => 'required|date',
            ], [
                'received_name.required'   => 'Jis ne shipment receive ki uska naam likhna zaroori hai.',
                'received_number.required' => 'Receiver ka phone number likhna zaroori hai.',
                'delivery_date.required'   => 'Delivery ki date likhna zaroori hai.',
            ]);
            Order::ensureSelfReceiveColumns();
            $newStatus = 'delivered';
            $selfReceiveData = [
                'self_received'    => true,
                'received_name'    => $request->received_name,
                'received_number'  => $request->received_number,
                'delivery_date'    => $request->delivery_date,
            ];
        }

        // Courier-confirmed delivery (not self-pickup) still requires who received it + the actual delivery date
        if ($newStatus === 'delivered' && empty($selfReceiveData)) {
            $request->validate([
                'received_name' => 'required|string|max:120',
                'delivery_date' => 'required|date',
            ], [
                'received_name.required' => 'Jis ne shipment receive ki uska naam likhna zaroori hai.',
                'delivery_date.required' => 'Delivery ki date likhna zaroori hai.',
            ]);
            Order::ensureSelfReceiveColumns();
            $selfReceiveData = [
                'received_name' => $request->received_name,
                'delivery_date' => $request->delivery_date,
            ];
        }

        // Force update sea_status directly first
        \DB::table('orders')->where('id', $sea->id)->update(['sea_status' => $newStatus]);

        $updateData = array_merge(['sea_status' => $newStatus], $selfReceiveData);

        if ($request->hasFile('packing_list')) {
            $request->validate(['packing_list' => 'file|mimes:pdf,xlsx,xls,csv,jpg,jpeg,png|max:10240']);
            $path = $request->file('packing_list')->store('packing-lists', 'public');
            $updateData['packing_list_path'] = $path;
        }

        // Also update main status for compatibility
        $updateData['status'] = self::$statusMap[$newStatus] ?? 'pending';

        // Last mile via cargo: keep the TCS consignment so the CRM can track it and auto-deliver
        if ($newStatus === 'last_mile' && trim((string) $request->tcs_tracking_number) !== '') {
            \App\Services\TcsTrackingService::ensureColumns();
            $updateData['tcs_tracking_number'] = trim((string) $request->tcs_tracking_number);
            $updateData['local_courier']       = $request->local_courier ?: 'TCS';
        }

        // Payment
        if ($newStatus === 'payment_received') {
            $updateData['payment_received']    = true;
            $updateData['payment_received_at'] = now();
        }

        // Save all financial fields if provided
        if ($request->total_weight_kg) $updateData['total_weight_kg']      = $request->total_weight_kg;
        if ($request->total_cbm)       $updateData['total_cbm']            = $request->total_cbm;
        if ($request->rate_per_kg)     $updateData['rate_per_kg']          = $request->rate_per_kg;
        if ($request->selling_price_per_kg) $updateData['selling_price_per_kg'] = $request->selling_price_per_kg;
        if ($request->cost_price_per_kg)    $updateData['cost_price_per_kg']    = $request->cost_price_per_kg;
        if ($request->freight_amount)  $updateData['freight_amount']       = $request->freight_amount;
        if ($request->total_amount)    $updateData['total_amount']         = $request->total_amount;
        if ($request->profit_amount)   $updateData['profit_amount']        = $request->profit_amount;
        if ($request->loss_amount)     $updateData['loss_amount']          = $request->loss_amount;
        if ($request->inbound_date)    $updateData['inbound_date']         = $request->inbound_date;
        if ($request->container_number)$updateData['container_number']     = $request->container_number;
        if ($request->bl_number)       $updateData['bl_number']            = $request->bl_number;
        if ($request->vessel_name)     $updateData['vessel_name']          = $request->vessel_name;
        if ($request->eta_date)        $updateData['eta_date']             = $request->eta_date;

        try {
        // Save per-item data
        if ($request->item_data) {
            try {
                $rows = json_decode($request->item_data, true);
                if ($rows) {
                    $existing = $sea->items()->orderBy('id')->get();
                    foreach ($rows as $i => $row) {
                        if (isset($existing[$i])) {
                            $basis = $row['basis'] ?? 'kg';
                            DB::table('order_items')->where('id', $existing[$i]->id)->update([
                                'weight_kg'      => floatval($row['weight'] ?? 0),
                                'quantity'       => intval($row['qty'] ?? 0) ?: 1,
                                'cbm'            => floatval($row['cbm'] ?? 0),
                                'cartons'        => intval($row['cartons'] ?? 0),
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

            // Force direct DB update for sea_status
            \DB::table('orders')->where('id', $sea->id)->update($updateData);
            $sea->refresh();
        } catch (\Exception $e) {
            return response()->json(['success'=>false,'error'=>$e->getMessage()], 500);
        }

        // Auto invoice on inbound — DISABLED per request (2026-09-27): invoices are now created
        // manually only, once a tracking reaches Karachi Warehouse.
        if (false && $newStatus === 'inbound' && !$sea->invoice_id) {
            try {
                $sea->load(['customer','items']);
                $freightAmt = floatval($sea->freight_amount ?? 0);
                $totalAmt   = $freightAmt;

                $invoice = Invoice::create([
                    'invoice_number'  => Invoice::generateNumber(),
                    'customer_id'     => $sea->customer_id,
                    'order_id'        => $sea->id,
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
                    'notes'           => "Order: {$sea->order_number}",
                    'terms'           => '',
                    'paid_amount'     => 0,
                    'created_by'      => auth()->id(),
                    'branch_id'       => $sea->branch_id,
                ]);

                // One line per tracking item, each with its own rate/qty/total
                $s = 0;
                foreach ($sea->items as $item) {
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
                        'sort_order'      => $s++,
                    ]);
                }

                // Link invoice to order
                DB::table('orders')->where('id', $sea->id)->update(['invoice_id' => $invoice->id]);

            } catch (\Exception $e) {
                \Log::error('Sea invoice error: '.$e->getMessage().' '.$e->getTraceAsString());
                return response()->json(['success'=>false,'error'=>'Invoice error: '.$e->getMessage()], 500);
            }
        }

        // Payment received - mark invoice paid
        if ($newStatus === 'payment_received' && $sea->invoice_id) {
            try {
                // Use the invoice's own total — one invoice can bill several orders, so this
                // order's amount was understating paid_amount for multi-order invoices.
                $invoice = Invoice::find($sea->invoice_id);
                if ($invoice) {
                    $invoice->update([
                        'status'      => 'paid',
                        'paid_amount' => $invoice->total_amount,
                        'balance_due' => 0,
                        'paid_at'     => now(),
                    ]);
                }
            } catch (\Exception $e) {
                report($e);
            }
        }

        // Log history
        \DB::table('order_history')->insert([
            'order_id'   => $sea->id,
            'old_status' => $old,
            'new_status' => $newStatus,
            'notes'      => $request->notes ?? ('Sea: '.ucwords(str_replace('_',' ',$old)).' to '.ucwords(str_replace('_',' ',$newStatus))),
            'changed_by' => auth()->id(),
            'created_at' => now(),
        ]);

        // Email the customer if this status is enabled in Email Notification Settings
        if ($newStatus !== $old) {
            \App\Services\ShipmentNotificationService::notify($sea->fresh(), $newStatus);
        }

        return response()->json(['success' => true]);
    }
}
