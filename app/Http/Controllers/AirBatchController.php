<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderCarton;
use App\Models\OrderHistory;
use App\Models\OrderItem;
use App\Support\AirBatchWorkbook;
use App\Support\AirRates;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class AirBatchController extends Controller
{
    private function authorizeBatch(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(),403);
    }

    public function template(Request $request)
    {
        $this->authorizeBatch($request);
        abort_unless(class_exists(\ZipArchive::class) && class_exists(\DOMDocument::class),503,'Excel support is unavailable.');
        $path=tempnam(sys_get_temp_dir(),'cple-air-');
        if (!$path) abort(503,'Could not prepare template.');
        try { AirBatchWorkbook::template($path); }
        catch (\Throwable $e) { @unlink($path); throw $e; }
        return response()->download($path,'CPLE-Air-Inbound-Template.xlsx',['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend(true);
    }

    public function preview(Request $request)
    {
        $this->authorizeBatch($request);
        if ($request->hasFile('file')) {
            $request->validate(['file'=>'required|file|max:5120|extensions:xlsx']);
            try { $rows=AirBatchWorkbook::read($request->file('file')->getRealPath()); }
            catch (RuntimeException $e) { throw ValidationException::withMessages(['file'=>$e->getMessage()]); }
        } else $rows=$this->validatedRows($request);
        return response()->json(['rows'=>$this->inspect($rows,$request->user())]);
    }

    private function validatedRows(Request $request): array
    {
        $rules=['rows'=>'required|array|list|min:1|max:'.AirBatchWorkbook::MAX_ROWS,'rows.*.row'=>'required|integer|min:2|max:1048576|distinct','rows.*.customer'=>'nullable|string|max:20'];
        foreach (AirBatchWorkbook::KEYS as $key) $rules['rows.*.'.$key]='present|nullable|string|max:'.($key==='tracking'?6000:($key==='cn'?1000:200));
        return $request->validate($rules)['rows'];
    }

    /** Split codes without truncation, deduplication or silent coercion. */
    private static function codes(?string $s): array
    {
        return preg_split('/[\s,;|]+/',strtoupper(trim((string)$s)),-1,PREG_SPLIT_NO_EMPTY) ?: [];
    }

    private static function date(string $raw): ?string
    {
        foreach (['Y-m-d','d/m/Y','j/n/Y','d-m-Y','j-n-Y','d M Y','j M Y','d-M-Y','j-M-Y'] as $format) {
            $date=DateTimeImmutable::createFromFormat('!'.$format,$raw);
            $errors=DateTimeImmutable::getLastErrors();
            if ($date && (!$errors || (!$errors['warning_count'] && !$errors['error_count'])) && $date->format($format)===$raw) {
                $iso=$date->format('Y-m-d');
                return $iso>='2000-01-01' && $iso<=now()->toDateString()?$iso:null;
            }
        }
        return null;
    }

    /** Match exact normalized shipping marks only within the importer's branch. */
    private function candidates(array $marks,$user): array
    {
        if (!$marks) return [];
        return DB::table('orders as o')->join('customers as c','c.id','=','o.customer_id')
            ->whereNull('o.deleted_at')->whereNull('c.deleted_at')->where('o.shipment_type','air')
            ->where('o.branch_id',$user->branch_id)->where('c.branch_id',$user->branch_id)->where('c.status','active')
            ->whereIn(DB::raw('UPPER(TRIM(o.customer_reference))'),$marks)
            ->selectRaw('UPPER(TRIM(o.customer_reference)) AS mark, c.id, c.name, c.company_name')
            ->distinct()->get()->groupBy('mark')->map(fn($group)=>$group->map(fn($c)=>['id'=>(string)$c->id,'name'=>$c->company_name ?: $c->name])->values()->all())->all();
    }

    /** Check all active orders, without revealing any other branch's identities. */
    private function existingCodes(array $cn,array $pk): array
    {
        $foundCn=[];$foundPk=[];
        foreach (array_chunk(array_unique($cn),80) as $chunk) {
            $query=DB::table('order_items as i')->join('orders as o','o.id','=','i.order_id')->whereNull('o.deleted_at');
            $query->where(function($q) use ($chunk) {
                foreach ($chunk as $code) $q->orWhereRaw('UPPER(i.china_tracking_number) LIKE ?', ['%'.$code.'%']);
            });
            foreach ($query->pluck('i.china_tracking_number') as $raw) foreach(self::codes($raw) as $code) $foundCn[$code]=true;
        }
        foreach (array_chunk(array_unique($pk),150) as $chunk) {
            $tables=[['orders as o','o.speedaf_tracking_number',null],['order_items as i','i.speedaf_tracking_number','i.order_id']];
            if (Schema::hasTable('order_cartons')) $tables[]=['order_cartons as c','c.speedaf_tracking_number','c.order_id'];
            foreach ($tables as [$table,$column,$join]) {
                $query=DB::table($table);
                if($join) $query->join('orders as o','o.id','=',$join);
                foreach ($query->whereNull('o.deleted_at')->whereIn(DB::raw('UPPER('.$column.')'),$chunk)->pluck($column) as $code) $foundPk[strtoupper($code)]=true;
            }
        }
        return [$foundCn,$foundPk];
    }

    private function inspect(array $rows,$user): array
    {
        $prepared=[];$allCn=[];$allPk=[];$marks=[];
        foreach ($rows as $input) {
            $data=['row'=>(int)$input['row']];
            foreach(AirBatchWorkbook::KEYS as $key) $data[$key]=trim((string)($input[$key]??''));
            $data['customer']=isset($input['customer'])?(string)$input['customer']:null;
            $cn=self::codes($data['cn']);$pk=self::codes($data['tracking']);
            $errors=[];$warnings=[];
            $date=self::date($data['date']);
            if (!$date) $errors[]='Use a valid inbound date (YYYY-MM-DD, not in the future).';
            if (!$cn || strlen(implode(',',$cn))>200 || count($cn)!==count(array_unique($cn)) || array_filter($cn,fn($n)=>!preg_match('/^[A-Z0-9-]{1,50}$/D',$n))) $errors[]='Enter unique CN tracking codes (letters, numbers, hyphens).';
            if (count($pk)>25 || count($pk)!==count(array_unique($pk)) || array_filter($pk,fn($n)=>!preg_match('/^[A-Z0-9-]{1,50}$/D',$n))) $errors[]='Enter up to 25 unique 3PL tracking codes.';
            $mark=strtoupper($data['mark']);
            if (mb_strlen($mark)>100) $errors[]='Shipping mark exceeds 100 characters.';
            elseif ($mark==='') $warnings[]='Missing mark; customer can be assigned later.';
            else $marks[]=$mark;
            $packages=filter_var($data['packages'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>9999]]);
            if ($packages===false) $errors[]='Packages must be a whole number from 1 to 9999.';
            $gross=preg_match('/^\d{1,6}(?:\.\d{1,2})?$/D',$data['gross'])?(float)$data['gross']:0;
            if ($gross<=0 || $gross>999999.99) $errors[]='Gross weight must be positive, max two decimals.';
            $dims=preg_split('/\s*[xX×*,]\s*|\s+/u',$data['size']);
            $sizeOk=count($dims)===3 && !array_filter($dims,fn($n)=>!preg_match('/^\d{1,4}(?:\.\d{1,2})?$/D',$n)||(float)$n<=0||(float)$n>9999);
            if (!$sizeOk) $errors[]='Enter carton size L × W × H in cm.';
            $volume=$sizeOk && $packages!==false?round(array_product($dims)*$packages/6000,2):null;
            if ($volume!==null && $volume>999999.99) $errors[]='Calculated volume is too large.';
            if ($data['volume']!=='' && (!is_numeric($data['volume']) || (float)$data['volume']<0)) $errors[]='Volume weight must be numeric or blank.';
            elseif ($data['volume']!=='' && $volume!==null && abs((float)$data['volume']-$volume)>0.02) $warnings[]='Excel V.W differs; using calculated volume weight.';
            if ($pk && $packages!==false && count($pk)!==$packages) $warnings[]='3PL count differs from package count; confirm before upload.';
            if (!$errors) { $allCn=array_merge($allCn,$cn);$allPk=array_merge($allPk,$pk); }
            $prepared[]=['input'=>$data,'errors'=>$errors,'warnings'=>$warnings,'date'=>$date,'gross'=>$gross,'packages'=>$packages,'size'=>$sizeOk?implode(' × ',$dims):'','volume'=>$volume,'charge'=>max($gross,$volume??0),'cn'=>$cn,'pk'=>$pk,'mark'=>$mark];
        }
        $columns=collect(Schema::getColumns('orders'))->keyBy('name');
        $schemaReady=($columns->get('assigned_to')['nullable']??false) && $columns->has('air_pricing') && Schema::hasTable('order_cartons');
        $matches=$this->candidates(array_values(array_unique($marks)),$user);
        [$existingCn,$existingPk]=$this->existingCodes($allCn,$allPk);
        $seenCn=[];$seenPk=[];$result=[];
        foreach ($prepared as $p) {
            $data=$p['input'];$errors=$p['errors'];$warnings=$p['warnings'];
            if (!$errors) {
                foreach ($p['cn'] as $code) {
                    if(isset($existingCn[$code])) $errors[]='CN tracking is already in the CRM.';
                    elseif(isset($seenCn[$code])) $errors[]='Duplicate CN tracking (row '.$seenCn[$code].').';
                }
                foreach ($p['pk'] as $code) {
                    if(isset($existingPk[$code])) $errors[]='3PL tracking is already in the CRM.';
                    elseif(isset($seenPk[$code])) $errors[]='Duplicate 3PL tracking (row '.$seenPk[$code].').';
                }
                if (!$errors) {
                    foreach ($p['cn'] as $code) $seenCn[$code]=$data['row'];
                    foreach ($p['pk'] as $code) $seenPk[$code]=$data['row'];
                }
            }
            $options=$matches[$p['mark']]??[];
            $ids=array_column($options,'id');
            $choice=$data['customer'];
            if ($choice===null) $choice=count($options)===1?$ids[0]:'later';
            if ($choice!=='later' && !in_array($choice,$ids,true)) {
                $choice='later';$errors[]='Customer no longer matches this shipping mark. Recheck and choose again.';
            }
            if ($choice==='later' && $p['mark']!=='') $warnings[]=count($options)>1?'More than one customer uses this mark; choose one or leave pending.':'Customer pending; assign after booking.';
            if (!$schemaReady) $errors[]='CRM schema is not ready for pending sales or batch tracking.';
            if ($choice==='later' && !($columns->get('customer_id')['nullable']??false)) $errors[]='CRM database requires a customer. Select a matched customer or contact admin.';
            $data['customer']=$choice;
            $result[]=array_merge($p,['input'=>$data,'options'=>$options,'customer_id'=>$choice==='later'?null:(int)$choice,'errors'=>array_values(array_unique($errors)),'warnings'=>array_values(array_unique($warnings)),'state'=>$errors?'fix':($warnings?'check':'ready')]);
        }
        return $result;
    }

    public function commit(Request $request)
    {
        $this->authorizeBatch($request);
        $rows=$this->validatedRows($request);
        $user=$request->user();
        // No schema mutation during import. Do not create fake customers or assign sales credit.
        $columns=collect(Schema::getColumns('orders'))->keyBy('name');
        if (!($columns->get('assigned_to')['nullable']??false) || !$columns->has('air_pricing') || !Schema::hasTable('order_cartons')) {
            throw ValidationException::withMessages(['rows'=>'Production schema does not support pending Air batch orders. Contact the administrator.']);
        }
        $mysql=DB::getDriverName()==='mysql';
        if ($mysql && (int)(DB::selectOne('SELECT GET_LOCK(?, 10) AS locked',['cple_air_batch_v1'])->locked??0)!==1) abort(409,'Another batch is uploading. Try again.');
        try {
            $created=DB::transaction(function() use($rows,$user,$columns) {
                $checked=$this->inspect($rows,$user);
                foreach($checked as $p) {
                    if($p['errors']) throw ValidationException::withMessages(['rows'=>'Row '.$p['input']['row'].': '.implode(' ',$p['errors'])]);
                    if(!$p['customer_id'] && !($columns->get('customer_id')['nullable']??false)) throw ValidationException::withMessages(['rows'=>'Database does not yet support orders without a customer. No parcels were uploaded.']);
                }
                $result=[];
                foreach($checked as $p) {
                    $rates=AirRates::validate(['lines'=>[['name'=>'Shipment 1','cn'=>implode(',',$p['cn']),'carrier'=>'','cartons'=>$p['packages'],'size'=>$p['size'],'gross'=>number_format($p['gross'],2,'.',''),'kg'=>number_format($p['charge'],2,'.',''),'sell'=>0,'cost'=>0,'mode'=>'kg']]]);
                    $rates['pending_rates']=true;
                    if(!$p['customer_id']) $rates['pending_client']=true;
                    $job=Order::generateCpleTracking('air');
                    $order=new Order(['order_number'=>$job,'cple_tracking_number'=>$job,'customer_id'=>$p['customer_id'],'customer_reference'=>$p['input']['mark']?:null,'shipment_type'=>'air','origin_city'=>'China','destination_city'=>'Pakistan','cargo_description'=>'Shipment 1','total_pieces'=>$p['packages'],'additional_charges'=>0,'status'=>'shipment_inbound','order_date'=>$p['date'],'inbound_date'=>$p['date'],'china_received_date'=>$p['date'],'speedaf_tracking_number'=>$p['pk'][0]??null,'payment_received'=>false,'assigned_to'=>null,'created_by'=>$user->id,'branch_id'=>$user->branch_id]);
                    $order->air_pricing=$rates;
                    $order->fill(AirRates::fields($rates,0));
                    $order->save();
                    OrderItem::create(['order_id'=>$order->id,'product_name'=>'Shipment 1','china_tracking_number'=>implode(',',$p['cn']),'quantity'=>$p['packages'],'weight_kg'=>$p['gross'],'status'=>'pending']);
                    if(count($p['pk'])>1) foreach($p['pk'] as $code) OrderCarton::create(['order_id'=>$order->id,'speedaf_tracking_number'=>$code]);
                    OrderHistory::create(['order_id'=>$order->id,'old_status'=>'pending','new_status'=>'shipment_inbound','notes'=>'Air batch inbound from Excel; rates and sales assignment pending.','tracking_number'=>$p['pk'][0]??null,'changed_by'=>$user->id]);
                    $result[]=['row'=>$p['input']['row'],'job'=>$job];
                }
                return $result;
            });
        } finally {
            if($mysql) DB::selectOne('SELECT RELEASE_LOCK(?)',['cple_air_batch_v1']);
        }
        return response()->json(['created'=>$created]);
    }
}
