<?php
namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesBookingController extends Controller
{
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
