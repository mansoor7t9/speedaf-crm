<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\SchemaGuard;
use App\Support\SeaBilling;
use App\Support\SalesLeaderboard;
use App\Models\Customer;
use App\Models\User;
use App\Support\AttendanceIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobileController extends Controller
{
    public function switchView(Request $request)
    {
        $request->validate(['view' => 'required|in:full,status']);
        $full = $request->input('view') === 'full';
        $request->session()->put('phone.full', $full);
        return redirect()->route($full ? 'dashboard' : 'tracking.phone');
    }

    private function attendance(Request $request)
    {
        $viewer = $request->user();
        $team = $viewer->isSuperAdmin() || $viewer->isSalesHead();
        $request->validate([
            'day'=>['sometimes','required','date_format:Y-m-d','after_or_equal:2000-01-01','before_or_equal:2099-12-31'],
            'employee'=>['sometimes','required','integer','min:1'],
        ]);
        $selected = $request->has('employee') ? $request->integer('employee') : null;
        abort_if(!$team && $selected !== null && $selected !== (int)$viewer->getKey(), 403);
        $now = \Carbon\CarbonImmutable::now('Asia/Karachi');
        $date = \Carbon\CarbonImmutable::parse($request->query('day') ?? $now->toDateString(),'Asia/Karachi');
        $day = $date->toDateString();
        $mode = 'attendance';
        $person = $team ? ($selected ? User::select('id','name','status')->findOrFail($selected) : null) : $viewer;
        $ready = \Illuminate\Support\Facades\Schema::hasTable('attendance_punches')
            && \Illuminate\Support\Facades\Schema::hasTable('attendance_terminals');
        $legacy = $ready ? json_decode(DB::table('attendance_terminals')->where('id',1)->value('mapping') ?? '{}',true) : [];
        $mapping = AttendanceIdentity::numbers($legacy,$person?->id);
        $enrolled = $ready ? AttendanceIdentity::enrolled($legacy,$day,$person?->id) : [];
        $rows = collect();
        $cutoff = \App\Support\AttendanceArrival::CUTOFF;
        if ($person) {
            // Always scope the query to the authenticated account unless the viewer can see the team.
            $linked = isset($mapping[$person->id]);
            $logs = $ready ? DB::table('attendance_punches')->where('user_id',$person->id)
                ->whereBetween('punched_at',[$date->startOfMonth()->toDateTimeString(),$date->endOfMonth()->toDateTimeString()])
                ->orderBy('punched_at')->get(['punched_at','direction'])
                ->groupBy(fn($p)=>substr($p->punched_at,0,10)) : collect();
            $daily = \App\Support\AttendanceArrival::summary($logs->get($day,[]),$linked,isset($enrolled[$person->id]) && $person->status === 'active' && $now->gte($date->setTime(17,0)));
            foreach ($logs as $stamp=>$items) {
                $rows->push(\App\Support\AttendanceArrival::summary($items,true,false) + [
                    'label'=>\Carbon\CarbonImmutable::parse($stamp)->format('D, d M'),'day'=>$stamp,
                ]);
            }
            $rows = $rows->reverse()->values();
        } else {
            $logs = $ready ? DB::table('attendance_punches')
                ->whereBetween('punched_at',[$day.' 00:00:00',$day.' 23:59:59'])
                ->orderBy('punched_at')->get(['user_id','punched_at','direction'])->groupBy('user_id') : collect();
            foreach (User::orderBy('name')->get(['id','name','status']) as $staff) {
                $linked = isset($mapping[$staff->id]);
                $rows->push(\App\Support\AttendanceArrival::summary($logs->get($staff->id,[]),$linked,isset($enrolled[$staff->id]) && $staff->status === 'active' && $now->gte($date->setTime(17,0)))
                    + ['id'=>$staff->id,'label'=>$staff->name,'linked'=>$linked]);
            }
        }
        $counts = $rows->countBy('status');
        $onTime = $counts->get('On time',0);
        $late = $counts->get('Late',0);
        $stats = [($person ? 'Days in' : 'Checked in') => $onTime + $late, 'On time'=>$onTime, 'Late'=>$late];
        if (!$person) {
            $stats['Absent'] = $counts->get('Absent',0);
        }
        $partial = $request->header('X-CPLE-View') === 'shipments';
        $data = compact('mode','team','person','date','day','rows','stats','cutoff','ready','now');
        if ($person) {
            $data += compact('daily','linked') + ['employeeCode'=>$mapping[$person->id] ?? null];
        }
        return response()->view($partial ? 'mobile._attendance' : 'mobile.status',$data)
            ->header('X-CPLE-View',$partial ? 'shipments' : 'page')
            ->header('Cache-Control','private, no-store');
    }

    public function shipmentStatus(Request $request)
    {
        if ($request->query('mode') === 'attendance') {
            return $this->attendance($request);
        }
        $request->validate([
            'scans'=>'nullable|integer|min:1', 'q'=>'nullable|string|max:100', 'mode'=>'nullable|in:air,sea,leaderboard',
            'stage'=>'nullable|string|max:45','city'=>'nullable|string|max:80',
            'from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d',
        ]);
        $user = $request->user();
        if ($request->query('mode') === 'leaderboard') {
            $mode = 'leaderboard';
            $periods = SalesLeaderboard::PERIODS;
            $period = $request->query('period','month');
            abort_unless(is_string($period) && isset($periods[$period]), 422);
            $team = $user->isSuperAdmin() || $user->isSalesHead();
            $board = SalesLeaderboard::summarize(SalesLeaderboard::query($user,$period)->get());
            $partial = $request->header('X-CPLE-View') === 'shipments';
            return response()->view($partial ? 'mobile._leaderboard' : 'mobile.status',
                compact('mode','board','team','periods','period'))
                ->header('X-CPLE-View', $partial ? 'shipments' : 'page')
                ->header('Cache-Control','private, no-store');
        }
        if (($user->isSalesExecutive() || $user->isSalesManager()) && app()->environment('production')) {
            app()->terminating(static fn() => \App\Support\SalesParcelIndex::ensure());
        }
        $mode = $request->query('mode') === 'sea' ? 'sea' : 'air';
        $search = trim((string) $request->query('q'));
        // Cache only schema metadata locally. Assignments, cards and totals stay live.
        $schema = static fn() => [
            SchemaGuard::hasTable('order_cartons'),
            \Illuminate\Support\Facades\Schema::getColumnListing('orders'),
            \Illuminate\Support\Facades\Schema::getColumnListing('order_items'),
        ];
        if (app()->environment('production')) {
            try {
                [$cartons, $orderColumns, $itemColumns] = \Illuminate\Support\Facades\Cache::store('file')
                    ->remember('mobile-shipment-columns-v1', 120, $schema);
            } catch (\Throwable $error) {
                [$cartons, $orderColumns, $itemColumns] = $schema();
            }
        } else {
            [$cartons, $orderColumns, $itemColumns] = $schema();
        }
        // Keep branch and ownership filters outside the grouped tracking-number search.
        $query = Order::query()
            ->where('shipment_type', $mode)
            ->when(!$user->seesAllBranches() && !$user->isSalesManager(), fn($q)=>$q->where('branch_id',$user->branch_id))
            ->when($user->isSales(), fn($q)=>$q->where(fn($own)=>
                $own->where('assigned_to',$user->id)->orWhere('created_by',$user->id)));

        if ($request->filled('scans')) {
            abort_unless($cartons, 404);
            $order = $query->where('shipment_type','air')->select(['id','order_number'])
                ->findOrFail($request->integer('scans'));
            $boxes = $order->cartons()->get(['speedaf_tracking_number','status']);
            return response()->view('mobile.scans', compact('order','boxes'))
                ->header('Cache-Control','private, no-store');
        }

        $fields = ['order_number', 'speedaf_tracking_number', 'customer_reference', 'container_number'];
        foreach (['sheet_job_no','cple_tracking_number','tcs_tracking_number'] as $field) {
            if (in_array($field, $orderColumns, true)) $fields[] = $field;
        }
        $columns = array_merge($fields, ['id','shipment_type','status','sea_status','updated_at']);
        $columns = array_merge($columns, [
            'customer_id','assigned_to','destination_city','cargo_description','total_pieces','total_weight_kg','total_cbm',
            'total_chargeable_weight','total_amount','rate_per_kg','selling_price_per_kg',
            'invoice_id','payment_received',
        ]);
        foreach (array_merge(SeaBilling::FEES, ['inbound_date','local_courier','container_status','charge_unit','charge_rate',
            'carton_length_cm','carton_width_cm','carton_height_cm']) as $field) {
            if (in_array($field, $orderColumns, true)) $columns[] = $field;
        }
        if ($mode === 'sea') {
            $columns = array_merge($columns, array_intersect(
                ['origin_city','container_code','order_date','created_at','container_status_history','karachi_received_date'],
                $orderColumns
            ));
        }
        $itemFields = ['id','order_id','product_name','china_tracking_number','speedaf_tracking_number','quantity','freight_amount'];
        foreach (['cartons','cbm'] as $field) {
            if (in_array($field, $itemColumns, true)) $itemFields[] = $field;
        }

        $params = array_filter($request->only(['q','mode','city','from','to']), fn($value)=>filled($value));
        $stageFilter = (string) $request->query('stage');
        $airLabels = [
            'pending'=>'Booked','inbound'=>'Inbound','clearance_in_process'=>'Clearance',
            'delivery_to_airport'=>'To airport','flight_departed'=>'In flight','flight_arrived'=>'Landed',
            'customs'=>'Customs','khi_warehouse'=>'KHI WH','payment_received'=>'Payment',
            'last_mile'=>'Last mile','delivered'=>'Delivered','cancelled'=>'Cancelled',
        ];
        $seaLabels = [];
        foreach (TrackingApiController::SEA_STAFF_KEYS as $key) {
            $seaLabels[$key] = TrackingApiController::seaShortLabel($key);
        }
        $labels = $mode === 'sea' ? $seaLabels : $airLabels;
        $params['mode'] = $mode;
        if (!isset($labels[$stageFilter])) $stageFilter = '';

        $query->select($columns)
            ->when($search !== '', function ($query) use ($search,$fields,$cartons) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(function ($match) use ($like,$fields,$cartons) {
                    foreach ($fields as $field) $match->orWhere($field,'like',$like);
                    $match->orWhereHas('items',fn($items)=>$items->where('china_tracking_number','like',$like)
                        ->orWhere('speedaf_tracking_number','like',$like));
                    if ($cartons) $match->orWhereHas('cartons',fn($box)=>$box->where('speedaf_tracking_number','like',$like));
                });
            })
            ->when(isset($params['city']),fn($q)=>$q->where('destination_city','like','%'.addcslashes($params['city'],'%_\\').'%'));
        // Dates refer to the record update time displayed on each card (Pakistan time).
        foreach (['from','to'] as $bound) {
            if (!isset($params[$bound])) continue;
            $day = \Carbon\CarbonImmutable::parse($params[$bound], 'Asia/Karachi')->startOfDay();
            $query->where('updated_at', $bound==='from'?'>=':'<',
                ($bound==='from' ? $day : $day->addDay())->setTimezone(config('app.timezone')));
        }

        // Count distinct raw status combinations, not individual shipments. Reuse the
        // desktop resolver so Sea container milestones match the results exactly.
        $counts = [''=>0];
        $matching = [];
        $seaKeys = in_array('container_status',$columns,true) ? ['sea_status','container_status'] : ['sea_status'];
        $keys = $mode === 'sea' ? $seaKeys : ['status'];
        $groups = (clone $query)->select($keys)->selectRaw('COUNT(*) AS tally')->groupBy(...$keys)->get();
        foreach ($groups as $group) {
            $key = $mode === 'sea' ? TrackingApiController::resolveSeaStaffKey($group)
                : match ($group->status) {
                    'shipment_inbound'=>'inbound','departed_for_tcs'=>'last_mile',
                    default=>$group->status,
                };
            $counts[''] += (int) $group->tally;
            if (!$key) continue;
            $counts[$key] = ($counts[$key] ?? 0) + (int) $group->tally;
            if ($key === $stageFilter) {
                $matching[] = $group->only($keys);
            }
        }
        if ($stageFilter!=='') {
            if (!$matching) $query->whereRaw('1=0');
            else $query->where(function ($any) use ($matching) {
                foreach ($matching as $fields) $any->orWhere(fn($row)=>$row->where($fields));
            });
        }
        $orders = $query->with(['customer:id,name,mobile', 'assignedTo:id,name', 'items:'.implode(',', $itemFields)])
            ->when($cartons,fn($q)=>$q->withCount('cartons'))
            ->orderByDesc('updated_at')->orderByDesc('id')->simplePaginate(15)
            ->appends($params + ['stage'=>$stageFilter]);

        // Limit history to this page and prefer the first Karachi scan over later milestones.
        $arrived = ['khi_warehouse','payment_received','last_mile','delivered'];
        $arrivalDates = [];
        if ($mode === 'sea' && $orders->isNotEmpty() && SchemaGuard::hasTable('order_history')) {
            $arrivalDates = \App\Models\OrderHistory::whereIn('order_id',$orders->pluck('id'))
                ->whereIn('new_status',$arrived)->groupBy('order_id')
                ->selectRaw("order_id, COALESCE(MIN(CASE WHEN new_status = 'khi_warehouse' THEN created_at END), MIN(created_at)) AS arrived_at")
                ->pluck('arrived_at','order_id');
        }
        foreach ($orders as $order) {
            $sea = $order->shipment_type === 'sea';
            $items = $order->items;
            $count = (int) (($sea ? $items->sum('cartons') : 0) ?: $order->total_pieces
                ?: ($cartons ? $order->cartons_count : 0) ?: $items->sum('quantity'));
            $volume = (float) $order->total_cbm;
            if ($volume <= 0 && $items->isNotEmpty() && $items->every(fn($item)=>(float) $item->cbm > 0)) {
                $volume = (float) $items->sum('cbm');
            }
            if (!$sea && $volume <= 0 && (int) $order->total_pieces > 0) {
                $volume = (float) $order->carton_length_cm * (float) $order->carton_width_cm
                    * (float) $order->carton_height_cm * (int) $order->total_pieces / 1000000;
            }
            if ($sea) {
                $start = $order->inbound_date ?? $order->order_date ?? $order->created_at;
                $end = now()->startOfDay();
                if (in_array(TrackingApiController::resolveSeaStaffKey($order), $arrived, true)) {
                    $raw = $order->container_status_history['closed'] ?? $arrivalDates[$order->id] ?? $order->karachi_received_date;
                    $end = $raw ? \Carbon\Carbon::make($raw)?->startOfDay() : null;
                }
                $order->card_days = $start && $end ? max(0, (int)$start->copy()->startOfDay()->diffInDays($end, false)) : null;
                $quote = SeaBilling::quote($order, (float) $items->sum('freight_amount'));
                $bill = $quote['total_amount'] ?? $order->total_amount;
            } else {
                $weight = (float) $order->total_chargeable_weight ?: (float) $order->total_weight_kg;
                $rate = (float) $order->rate_per_kg ?: (float) $order->selling_price_per_kg;
                $bill = (float) $order->total_amount ?: round($weight * $rate, 2);
            }
            $order->setAttribute('card_cartons', $count);
            $order->setAttribute('card_volume', $volume);
            $order->setAttribute('card_bill', $bill);
        }

        $partial = $request->header('X-CPLE-View') === 'shipments';
        return response()->view($partial ? 'mobile._shipments' : 'mobile.status',compact('orders','mode','search','cartons','stageFilter','params','labels','counts'))
            ->header('X-CPLE-View', $partial ? 'shipments' : 'page')
            ->header('Cache-Control','private, no-store');
    }

    public function officeBoyDashboard()
    {
        $user = auth()->user();

        $myExpenses = \App\Models\Expense::where('created_by', $user->id);

        $myAdvances = \App\Models\CashAdvance::where('employee_id', $user->id)->sum('amount');
        $mySpent    = (clone $myExpenses)->where('status','approved')->sum('amount');
        $myPending  = (clone $myExpenses)->where('status','pending')->sum('amount');
        $myBalance  = $myAdvances - $mySpent;

        $stats = [
            'advances'    => $myAdvances,
            'spent'       => $mySpent,
            'pending'     => $myPending,
            'balance'     => $myBalance,
            'today'       => (clone $myExpenses)->where('status','approved')->whereDate('expense_date', today())->sum('amount'),
            'this_month'  => (clone $myExpenses)->where('status','approved')->whereMonth('expense_date', now()->month)->whereYear('expense_date', now()->year)->sum('amount'),
        ];

        $recentExpenses = (clone $myExpenses)->latest('expense_date')->limit(10)->get();

        return view('mobile.officeboy', compact('stats', 'recentExpenses', 'user'));
    }

    /** The Dashboard tab is the same desktop-style Air / Sea cards as the Volume page. */
    public function dashboard(Request $request)
    {
        if (auth()->user()->isOfficeBoy()) {
            return redirect()->route('mobile.officeboy');
        }
        if (!$request->session()->get('phone.full')) return redirect()->route('tracking.phone');
        return $this->volume($request);
    }

    /** Previous colourful dashboard, no longer routed. */
    public function legacyDashboard()
    {
        $user = auth()->user();

        $base = Order::when($user->isSales(), fn($q) =>
            $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id))
        );
        $baseAir = (clone $base)->where('shipment_type','air');
        $baseSea = (clone $base)->where('shipment_type','sea');
        $baseInv = \App\Models\Invoice::when($user->isSales(), fn($q) => $q->where('created_by',$user->id));

        // Air stats
        $airStats = [
            'pending'   => (clone $baseAir)->where('status','pending')->count(),
            'inbound'   => (clone $baseAir)->where('status','shipment_inbound')->count(),
            'transit'   => (clone $baseAir)->whereIn('status',['clearance_in_process','delivery_to_airport','flight_departed','flight_arrived'])->count(),
            'customs'   => (clone $baseAir)->where('status','customs')->count(),
            'khi'       => (clone $baseAir)->where('status','khi_warehouse')->count(),
            'payment'   => (clone $baseAir)->where('status','payment_received')->count(),
            'tcs'       => (clone $baseAir)->where('status','departed_for_tcs')->count(),
            'delivered' => (clone $baseAir)->where('status','delivered')->count(),
            'total'     => (clone $baseAir)->count(),
            'active'    => (clone $baseAir)->whereNotIn('status',['pending','delivered','cancelled'])->count(),
        ];

        // Sea stats
        $seaStats = [
            'pending'      => (clone $baseSea)->where('sea_status','pending')->count(),
            'inbound'      => (clone $baseSea)->where('sea_status','inbound')->count(),
            'loading'      => (clone $baseSea)->where('sea_status','loading')->count(),
            'arrived'      => (clone $baseSea)->where('sea_status','arrived')->count(),
            'customs'      => (clone $baseSea)->where('sea_status','customs')->count(),
            'khi_warehouse'=> (clone $baseSea)->where('sea_status','khi_warehouse')->count(),
            'last_mile'    => (clone $baseSea)->where('sea_status','last_mile')->count(),
            'delivered'    => (clone $baseSea)->where('sea_status','delivered')->count(),
            'total'        => (clone $baseSea)->count(),
            'active'       => (clone $baseSea)->whereNotIn('sea_status',['pending','delivered'])->count(),
        ];

        // KPIs
        $kpi = [
            'total_orders'   => (clone $base)->count(),
            'active_orders'  => (clone $base)->whereNotIn('status',['delivered','cancelled','pending'])->count(),
            'total_invoiced' => (clone $baseInv)->sum('total_amount'),
            'outstanding'    => (clone $baseInv)->whereIn('status',['created','unpaid'])->sum('balance_due'),
            'collected'      => (clone $baseInv)->where('status','paid')->sum('total_amount'),
            'air_invoiced'   => \App\Models\Invoice::whereHas('order',fn($q)=>$q->where('shipment_type','air'))->sum('total_amount'),
            'sea_invoiced'   => \App\Models\Invoice::whereHas('order',fn($q)=>$q->where('shipment_type','sea'))->sum('total_amount'),
        ];

        $recentOrders = (clone $base)->with('customer')->latest()->limit(5)->get();

        return view('mobile.dashboard', compact('airStats','seaStats','kpi','recentOrders','user'));
    }

    /**
     * "My volume": orders / kg / CBM / revenue / profit for a period, status-wise and customer-wise.
     * Sales see only their own shipments; admins and sales managers see everyone and can drill into one person.
     */
    public function volume(Request $request)
    {
        $user = auth()->user();
        $seeAll = $user->canSeeAllSales();

        $periods = ['today' => 'Today', 'week' => 'This Week', 'month' => 'This Month', 'all' => 'All Time'];
        $p = array_key_exists($request->get('p'), $periods) ? $request->get('p') : 'month';
        [$from, $to] = match ($p) {
            'today'      => [now()->startOfDay(), now()->endOfDay()],
            'week'       => [now()->startOfWeek(), now()->endOfWeek()],
            'month'      => [now()->startOfMonth(), now()->endOfMonth()],
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            default      => [null, null],
        };

        $staffId = $seeAll ? (int) $request->get('staff') : 0;

        $base = fn () => Order::query()
            ->whereIn('orders.shipment_type', ['air', 'sea'])
            ->where(fn ($q) => $q->whereNull('orders.status')->orWhere('orders.status', '!=', 'cancelled'))
            ->when(!$user->seesAllBranches(), fn ($q) => $q->where('orders.branch_id', $user->branch_id))
            ->when(!$seeAll, fn ($q) => $q->where(fn ($q2) => $q2->where('orders.created_by', $user->id)->orWhere('orders.assigned_to', $user->id)))
            ->when($staffId, fn ($q) => $q->where(fn ($q2) => $q2->where('orders.assigned_to', $staffId)->orWhere(fn ($q3) => $q3->whereNull('orders.assigned_to')->where('orders.created_by', $staffId))))
            ->when($from, fn ($q) => $q->whereRaw('COALESCE(orders.order_date, orders.created_at) >= ?', [$from->toDateTimeString()])
                                       ->whereRaw('COALESCE(orders.order_date, orders.created_at) <= ?', [$to->toDateTimeString()]));

        $sum = $base()->selectRaw('COUNT(*) c, COALESCE(SUM(total_weight_kg),0) kg, COALESCE(SUM(total_cbm),0) cbm, COALESCE(SUM(total_amount),0) rev, COALESCE(SUM(profit_amount),0) profit')->first();
        // Air / Sea cards, same four numbers as the desktop dashboard (+ profit, kg, CBM)
        $modes = [];
        foreach (['air' => 'status', 'sea' => 'sea_status'] as $type => $col) {
            $r = $base()->where('orders.shipment_type', $type)->selectRaw("COUNT(*) c, COALESCE(SUM(orders.total_weight_kg),0) kg, COALESCE(SUM(orders.total_cbm),0) cbm, COALESCE(SUM(orders.total_amount),0) rev, COALESCE(SUM(orders.profit_amount),0) profit, SUM(CASE WHEN orders.$col = 'delivered' THEN 1 ELSE 0 END) delivered")->first();
            $modes[$type] = ['total' => (int) $r->c, 'delivered' => (int) $r->delivered, 'in_transit' => (int) $r->c - (int) $r->delivered,
                'revenue' => (float) $r->rev, 'profit' => (float) $r->profit, 'kg' => (float) $r->kg, 'cbm' => (float) $r->cbm];
        }

        $byCustomer = $base()->leftJoin('customers', 'customers.id', '=', 'orders.customer_id')
            ->selectRaw('customers.name cname, COUNT(*) c, COALESCE(SUM(orders.total_weight_kg),0) kg, COALESCE(SUM(orders.total_cbm),0) cbm, COALESCE(SUM(orders.total_amount),0) rev')
            ->groupBy('orders.customer_id', 'customers.name')->orderByDesc('rev')->limit(10)->get();

        // admins: one line per sales person
        $byStaff = collect();
        $staffList = collect();
        if ($seeAll) {
            $byStaff = $base()->leftJoin('users', 'users.id', '=', DB::raw('COALESCE(orders.assigned_to, orders.created_by)'))
                ->selectRaw('users.id uid, users.name uname, COUNT(*) c, COALESCE(SUM(orders.total_weight_kg),0) kg, COALESCE(SUM(orders.total_cbm),0) cbm, COALESCE(SUM(orders.total_amount),0) rev, COALESCE(SUM(orders.profit_amount),0) profit')
                ->groupBy('users.id', 'users.name')->orderByDesc('rev')->get();
            $staffList = User::where('status', 'active')->orderBy('name')->get(['id', 'name']);
        }

        return view('mobile.volume', compact('user', 'seeAll', 'periods', 'p', 'sum', 'modes', 'byCustomer', 'byStaff', 'staffList', 'staffId'));
    }

    public function newOrder()
    {
        $user      = auth()->user();
        $customers = Customer::where('status','active')
            ->when($user->isSales(), fn($q) => $q->where('created_by',$user->id))
            ->get();
        $employees = User::where('status','active')->get();
        return view('mobile.new_order', compact('customers','employees','user'));
    }

    public function orders(Request $request)
    {
        $user  = auth()->user();
        $query = \App\Models\Order::with(['customer','items'])
            ->when($user->isSales(), fn($q) =>
                $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id))
            );

        if ($s = $request->get('search')) {
            $query->where(fn($q) =>
                $q->where('order_number','LIKE',"%$s%")
                  ->orWhereHas('customer', fn($q2) => $q2->where('name','LIKE',"%$s%"))
                  ->orWhere('speedaf_tracking_number','LIKE',"%$s%")
            );
        }
        if ($f = $request->get('status')) $query->where('status',$f);

        $orders = $query->latest()->paginate(10);

        $stats = [
            'total'           => $orders->total(),
            'pending'         => \App\Models\Order::when($user->isSales(), fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))->where('status','pending')->count(),
            'shipment_inbound'=> \App\Models\Order::when($user->isSales(), fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))->where('status','shipment_inbound')->count(),
            'khi_warehouse'   => \App\Models\Order::when($user->isSales(), fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))->where('status','khi_warehouse')->count(),
            'delivered'       => \App\Models\Order::when($user->isSales(), fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))->where('status','delivered')->count(),
        ];

        return view('mobile.orders', compact('orders','stats'));
    }

    public function track(Request $request)
    {
        $q     = trim($request->get('q',''));
        $order = null;

        if ($q) {
            $order = Order::with(['customer','items','history'])
                ->where(fn($query) =>
                    $query->where('order_number','LIKE',"%$q%")
                          ->orWhere('speedaf_tracking_number','LIKE',"%$q%")
                          ->orWhere('tcs_tracking_number','LIKE',"%$q%")
                )
                ->when(auth()->user()->isSales(), fn($q2) =>
                    $q2->where(fn($q3) => $q3->where('created_by',auth()->id())->orWhere('assigned_to',auth()->id()))
                )
                ->first();

            if (!$order) {
                $item = \App\Models\OrderItem::where('china_tracking_number','LIKE',"%$q%")
                    ->orWhere('speedaf_tracking_number','LIKE',"%$q%")
                    ->first();
                if ($item) {
                    $order = Order::with(['customer','items','history'])->find($item->order_id);
                }
            }
        }

        return view('mobile.track', compact('order','q'));
    }
}
