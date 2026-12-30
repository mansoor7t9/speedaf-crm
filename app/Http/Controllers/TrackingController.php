<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\SchemaGuard;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class TrackingController extends Controller
{
    private function visible()
    {
        $user=auth()->user();
        $query=Order::query();
        if (!$user->seesAllBranches() && !$user->isCustomerServiceDept()) {
            $query->where(fn($b)=>$b->whereNull('branch_id')->orWhere('branch_id',$user->branch_id));
            if ($user->isSales()) {
                $query->where(fn($b)=>$b->where('assigned_to',$user->id)->orWhere('created_by',$user->id));
            }
        }
        return $query;
    }

    private function page(array $data)
    {
        return response()->view('tracking.index',$data)->header('Cache-Control','private, no-store');
    }

    public function index()
    {
        return $this->page(['recent'=>$this->visible()->latest('updated_at')->limit(6)->get()]);
    }

    public function search(Request $request)
    {
        $request->validate(['query'=>'required|string|max:120','kind'=>'sometimes|in:any,cn,pk,third,container,job']);
        Order::ensureShipperColumns();
        Order::ensureCpleColumn();
        $q=trim($request->input('query'));
        $kind=$request->input('kind','any');
        $search=$this->visible()->where(function($b) use($q,$kind) {
            if (in_array($kind,['any','job'])) {
                $b->where('order_number',$q)->orWhere('cple_tracking_number',$q);
                if (SchemaGuard::hasColumn('orders','sheet_job_no')) $b->orWhere('sheet_job_no',$q);
            }
            if (in_array($kind,['any','third'])) $b->orWhere('tcs_tracking_number',$q);
            if (in_array($kind,['any','container'])) $b->orWhere('container_number',$q);
            if (in_array($kind,['any','pk'])) {
                $b->orWhere('speedaf_tracking_number',$q)
                  ->orWhereHas('items',fn($i)=>$i->where('speedaf_tracking_number',$q));
            }
            if (in_array($kind,['any','cn'])) {
                $b->orWhereHas('items',function($i) use($q) {
                    $i->where('china_tracking_number',$q);
                    if (in_array($i->getConnection()->getDriverName(),['mysql','mariadb'],true)) {
                        $i->orWhereRaw("FIND_IN_SET(?, REPLACE(china_tracking_number, ', ', ',')) > 0",[$q]);
                    }
                });
            }
        });
        $matches=$search->latest('updated_at')->orderByDesc('id')->simplePaginate(20);
        if ($matches->count()!==1 || $matches->hasMorePages() || $matches->currentPage()>1) {
            return $this->page(compact('q','kind','matches'));
        }
        $order=$matches->first();
        $this->authorizeRecord($order);
        $order->load(['customer','items','assignedTo','branch','history.changedBy','invoice']);
        return $this->page(compact('order','q','kind')+$this->journey($order));
    }

    private function journey(Order $order): array
    {
        $sea=$order->shipment_type==='sea';
        $stage=$sea ? TrackingApiController::resolveSeaStaffKey($order) : $order->status;
        if ($order->status==='cancelled') $stage='cancelled';
        $labels=$sea ? ['Booked','Inbound','Loading','At sea','PK customs','Karachi WH','Last mile','Delivered']
                     : ['Booked','Inbound','Clearance','In flight','PK customs','Karachi WH','Last mile','Delivered'];
        $icons=['box-seam','house-door',$sea?'boxes':'check2',$sea?'water':'send','shield','buildings','truck','house-check'];
        $slots=['pending'=>0,'inbound'=>1,'shipment_inbound'=>1,'china_warehouse'=>1,'loading'=>2,
            'clearance_in_process'=>2,'delivery_to_airport'=>2,'dispatched'=>2,'at_sea'=>3,'flight_departed'=>3,
            'flight_arrived'=>3,'arrived'=>3,'customs'=>4,'clearance_completed'=>4,'khi_warehouse'=>5,
            'payment_received'=>5,'closed'=>5,'last_mile'=>6,'departed_for_tcs'=>6,'delivered'=>7];
        $step=$slots[$stage]??-1;
        $status=$stage==='cancelled' ? 'Cancelled' : ($sea ? TrackingApiController::seaStatusLabel($stage) : $order->status_label);
        $zone='Asia/Karachi';
        $times=[];
        $record=static function($key,$date) use(&$times,$slots,$zone) {
            if (!isset($slots[$key]) || !$date) return;
            try { $d=\Carbon\CarbonImmutable::parse($date)->setTimezone($zone); }
            catch (\Exception $ignored) { return; }
            $slot=$slots[$key];
            if (!isset($times[$slot]) || $d->lt($times[$slot])) $times[$slot]=$d;
        };
        $record('pending',$order->created_at);
        foreach ($order->history as $event) $record($event->new_status,$event->created_at);
        if ($sea) foreach ((array)($order->container_status_history??[]) as $key=>$at) $record($key,$at);
        $inbound=$order->inbound_date??$order->china_received_date??$times[1]??null;
        $stamps=[];
        foreach ($times as $i=>$at) $stamps[$i]=$at->format('d M, H:i');
        foreach ([1=>$inbound,5=>$order->karachi_received_date,7=>$order->delivery_date] as $i=>$date) {
            if ($date && (!isset($times[$i]) || $times[$i]->toDateString()!==$date->toDateString())) $stamps[$i]=$date->format('d M');
        }
        $day=null;
        $end=$step===7 ? ($order->delivery_date??$times[7]??null) : now($zone);
        if ($step>=1 && $inbound && $end && $end->toDateString()>=$inbound->toDateString()) {
            $day=1+(int)\Carbon\CarbonImmutable::parse($inbound->toDateString(),$zone)->diffInDays(\Carbon\CarbonImmutable::parse($end->toDateString(),$zone));
        }
        return compact('sea','stage','labels','icons','step','status','inbound','stamps','day');
    }

    public function exportPdf(Order $order)
    {
        $this->authorizeRecord($order);
        $order->load(['customer','items','branch','history.changedBy']);
        $waybillNo=$order->speedaf_tracking_number ?: $order->cple_tracking_number ?: $order->order_number;
        $data=compact('order','waybillNo');
        if (request()->boolean('print')) {
            return response()->view('tracking.pdf',$data+['print'=>true])->header('Cache-Control','private, no-store');
        }
        $pdf=Pdf::loadView('tracking.pdf',$data)->setPaper('a4','portrait');
        return $pdf->download('Waybill-'.preg_replace('/[^A-Za-z0-9._-]+/','-',$waybillNo).'.pdf')->header('Cache-Control','private, no-store');
    }
}
