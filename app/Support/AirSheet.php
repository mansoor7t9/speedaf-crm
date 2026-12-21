<?php

namespace App\Support;

use App\Models\{Customer,Order};
use Illuminate\Http\Request;

final class AirSheet
{
    public const WEIGHT = 'COALESCE(NULLIF(total_chargeable_weight,0),total_weight_kg,0)';
    public const BILL = 'COALESCE(NULLIF(total_amount,0),ROUND('.self::WEIGHT.' * COALESCE(NULLIF(rate_per_kg,0),selling_price_per_kg,0),2))';
    public const DATE = 'COALESCE(inbound_date,order_date,created_at)';
    private const CITY = "NULLIF(NULLIF(TRIM(destination_city),''),'Pakistan')";

    public static function visible()
    {
        $user = auth()->user();
        return Order::where('shipment_type','air')
            ->when(!$user->seesAllBranches(),fn($q)=>$q->where('branch_id',$user->branch_id))
            ->when($user->isSales(),fn($q)=>$q->where(fn($row)=>$row
                ->where('assigned_to',$user->id)->orWhere('created_by',$user->id)));
    }

    public static function options(): array
    {
        $customers=Customer::whereIn('id',self::visible()->select('customer_id'));
        $companies=(clone $customers)->whereNotNull('company_name')->where('company_name','!=','')
            ->distinct()->orderBy('company_name')->pluck('company_name');
        $cities=self::visible()->selectRaw(self::CITY.' as city')->distinct()->get()->pluck('city')
            ->merge(Customer::whereIn('id',self::visible()->whereRaw(self::CITY.' IS NULL')->select('customer_id'))
                ->distinct()->pluck('city'))->filter()->unique()->sort()->values();
        return compact('companies','cities');
    }

    public static function filtered(Request $r)
    {
        $query=self::visible();
        $terms=collect(preg_split('/\R/u',(string)$r->get('search','')) ?: [])
            ->map(fn($s)=>trim($s))->filter(fn($s)=>$s!=='')->unique();
        if ($terms->isNotEmpty()) {
            $job=SchemaGuard::hasColumn('orders','sheet_job_no');
            $query->where(function($q) use ($terms,$job) {
                foreach ($terms as $term) {
                    $like='%'.$term.'%';
                    $q->orWhere('order_number','like',$like)->orWhere('cple_tracking_number','like',$like)
                      ->orWhere('speedaf_tracking_number','like',$like)->orWhere('tcs_tracking_number','like',$like)
                      ->orWhere('customer_reference','like',$like)
                      ->when($job,fn($x)=>$x->orWhere('sheet_job_no','like',$like))
                      ->orWhereHas('customer',fn($x)=>$x->where('name','like',$like)->orWhere('mobile','like',$like)->orWhere('company_name','like',$like))
                      ->orWhereHas('items',fn($x)=>$x->where('china_tracking_number','like',$like)->orWhere('speedaf_tracking_number','like',$like));
                }
            });
        }
        if ($r->filled('date_from')) $query->whereRaw(self::DATE.' >= ?',[$r->date_from.' 00:00:00']);
        if ($r->filled('date_to')) $query->whereRaw(self::DATE.' <= ?',[$r->date_to.' 23:59:59']);
        if ($id=$r->get('employee_id')) $query->where(fn($x)=>$x->where('assigned_to',$id)->orWhere('created_by',$id));
        if ($r->filled('company')) $query->whereHas('customer',fn($x)=>$x->where('company_name',$r->company));
        if ($r->filled('destination')) {
            $query->where(fn($q)=>$q->whereRaw(self::CITY.' = ?',[$r->destination])
                ->orWhere(fn($x)=>$x->whereRaw(self::CITY.' IS NULL')->whereHas('customer',fn($c)=>$c->where('city',$r->destination))));
        }
        if ($r->filled('item')) {
            $like='%'.trim($r->item).'%';
            $query->where(fn($q)=>$q->where('cargo_description','like',$like)
                ->orWhereHas('items',fn($x)=>$x->where('product_name','like',$like)));
        }
        $state=$r->get('payment');
        if (in_array($state,['paid','partial','unpaid'],true)) {
            $query->whereRaw(self::BILL.' > 0')->where(function($q) use ($state) {
                $q->whereHas('invoice',function($inv) use ($state) {
                    if ($state==='paid') $inv->whereRaw('COALESCE(balance_due,0) <= 0.5');
                    else $inv->where('balance_due','>',0.5)->whereRaw('COALESCE(paid_amount,0) '.($state==='partial'?'>':'<=').' 0');
                });
                if ($state!=='partial') {
                    $q->orWhere(function($x) use ($state) {
                        $x->whereDoesntHave('invoice');
                        if ($state==='paid') $x->where(fn($s)=>$s->where('payment_received',true)->orWhereRaw(self::BILL.' <= 0.5'));
                        else $x->whereRaw('COALESCE(payment_received,0) = 0')->whereRaw(self::BILL.' > 0.5');
                    });
                }
            });
        }
        return $query;
    }
}
