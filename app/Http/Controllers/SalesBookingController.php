<?php
namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesBookingController extends Controller
{
    private function activeForBranch($query, $user)
    {
        return $query->where('status', 'active')
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id));
    }

    public function airForm(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isAdmin(), 403);
        $customers = $this->activeForBranch(Customer::query(), $user)
            ->orderBy('name')->get(['id','name','mobile','company_name','customer_code']);
        $employees = $this->activeForBranch(\App\Models\User::query(), $user)
            ->orderBy('name')->get(['id','name']);
        return response()->view('mobile.air_booking', compact('customers','employees'))
            ->header('Cache-Control','private, no-store');
    }

    public function airStore(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isAdmin(), 403);
        $request->validate([
            'shipment_type'=>'required|in:air',
            'assigned_to'=>'required|integer|min:1',
            'is_new_customer'=>'required|boolean',
            'defer_client'=>'sometimes|boolean','defer_rates'=>'sometimes|boolean',
            'customer_id'=>'nullable|integer|min:1',
            'customer_reference'=>'nullable|string|max:100',
            'lines'=>'required|array|list|min:1|max:100',
            'order_date'=>'required|date_format:Y-m-d',
            'mark_inbound'=>'required|boolean',
            'additional_charges_note'=>'nullable|string|max:200',
        ]);
        abort_unless($this->activeForBranch(\App\Models\User::query(), $user)
            ->whereKey($request->integer('assigned_to'))->exists(), 403);
        if (!$request->boolean('defer_client') && !$request->boolean('is_new_customer')) {
            $request->validate(['customer_id'=>'required|integer|min:1']);
            abort_unless($this->activeForBranch(Customer::query(), $user)
                ->whereKey($request->integer('customer_id'))->exists(), 403);
        }
        if ($request->boolean('mark_inbound')) {
            $request->validate(['inbound_speedaf_tracking'=>'required|string']);
        }
        // Use the same pricing, customer creation and inbound workflow as the desktop form.
        return DB::transaction(fn() => app(OrderController::class)->store($request));
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->isSalesManager(), 403);
        $mode = $request->query('mode') === 'sea' ? 'sea' : 'air';
        $customers = Customer::orderBy('name')->get(['id','name','mobile']);
        return response()->view('mobile.booking', compact('mode','customers'))->header('Cache-Control','private, no-store');
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isSalesManager(), 403);
        $fields = $request->validate([
            'mode'=>'required|in:air,sea',
            'customer_id'=>'nullable|integer|min:1',
            'name'=>'nullable|required_without:customer_id|string|max:150',
            'mobile'=>'nullable|required_without:customer_id|string|max:20',
            'goods'=>'required|string|max:150',
            'cn'=>'nullable|string|max:100',
            'origin_city'=>'required|string|max:80',
            'destination_city'=>'required|string|max:80',
            'weight'=>'required|numeric|min:0|max:999999',
            'cartons'=>'required|integer|min:1|max:9999',
            'cbm'=>'nullable|numeric|min:0|max:99999',
            'rate'=>'required|numeric|min:0|max:99999999',
            'unit'=>'nullable|in:kg,cbm',
        ]);
        $mode = $fields['mode'];
        return DB::transaction(function () use ($fields, $mode, $request) {
            $customerId = $fields['customer_id'] ?? null;
            if ($customerId) {
                Customer::whereKey($customerId)->lockForUpdate()->firstOrFail();
            }
            // Rebuild input from validated values. Pricing costs, status and owner are server controlled.
            $booking = Request::create('/', 'POST', [
                'shipment_type'=>$mode, 'assigned_to'=>$request->user()->id,
                'customer_id'=>$customerId, 'is_new_customer'=>$customerId ? '0' : '1',
                'new_customer'=>['name'=>$fields['name'] ?? null,'mobile'=>$fields['mobile'] ?? null],
                'origin_city'=>$fields['origin_city'], 'destination_city'=>$fields['destination_city'],
                'cargo_description'=>$fields['goods'], 'gross_weight_kg'=>$fields['weight'],
                'num_cartons'=>$fields['cartons'], 'sell_rate'=>$fields['rate'],
                'charge_unit'=>$fields['unit'] ?? 'kg', 'charge_rate'=>$fields['rate'],
                'items'=>[['product_name'=>$fields['goods'],'china_tracking_number'=>$fields['cn'] ?? null,
                    'weight_kg'=>$fields['weight'],'weight_each'=>$fields['weight'],
                    'cartons'=>$fields['cartons'],'cbm_each'=>$fields['cbm'] ?? 0]],
            ]);
            $booking->setLaravelSession($request->session());
            $booking->setUserResolver($request->getUserResolver());
            $controller = $mode === 'air' ? OrderController::class : SeaOrderController::class;
            return app($controller)->store($booking);
        });
    }
}
