<?php

namespace App\Http\Controllers;

use App\Models\{Expense,PayrollRun,User};
use App\Support\Payroll;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollController extends Controller
{
    private function period(Request $r): string
    {
        abort_unless(auth()->user()?->isSuperAdmin(),403);
        $r->validate(['month'=>['sometimes','required','string','regex:/^20[0-9]{2}-(0[1-9]|1[0-2])$/D']]);
        PayrollRun::ensureTable();
        return $r->input('month', now('Asia/Karachi')->format('Y-m'));
    }

    private function scoped($query)
    {
        $me=auth()->user();
        return ($me->isHQ()) ? $query : $query->where('branch_id',$me->branch_id);
    }

    private function staff()
    {
        return $this->scoped(User::query())->where('role','!=','super_admin');
    }

    private function runs(string $month)
    {
        return $this->scoped(PayrollRun::query())->where('period',$month);
    }

    private function costs(string $month)
    {
        return $this->scoped(Expense::query())->whereBetween('expense_date',[$month.'-01',date('Y-m-t',strtotime($month.'-01'))]);
    }

    private function page(string $name,array $data)
    {
        return response()->view('hr.'.$name,$data)->header('Cache-Control','private, no-store');
    }

    private function profits(string $month)
    {
        $start=\Carbon\CarbonImmutable::parse($month.'-01 00:00:00','Asia/Karachi');
        $orders=$this->scoped(\App\Models\Order::query())
            ->whereIn('shipment_type',['air','sea'])->whereNotNull('assigned_to')
            ->where('payment_received',true)
            ->where('payment_received_at','>=',$start->setTimezone(config('app.timezone')))
            ->where('payment_received_at','<',$start->addMonth()->setTimezone(config('app.timezone')))
            ->where(fn($q)=>$q->whereNull('status')->orWhere('status','!=','cancelled'))
            ->where(fn($q)=>$q->whereNull('sea_status')->orWhere('sea_status','!=','cancelled'))
            ->selectRaw('assigned_to, shipment_type, ROUND(SUM(COALESCE(profit_amount,0)-COALESCE(loss_amount,0))*100) as margin')
            ->groupBy('assigned_to','shipment_type')->toBase()->get();
        $personal=[];
        $sales=$this->staff()->whereIn('role',['sales_manager','sales_executive','sales','sales_head'])->pluck('id')->flip();
        $team=0;
        foreach ($orders as $o) {
            $personal[$o->assigned_to][$o->shipment_type]=(int)$o->margin;
            if ($sales->has($o->assigned_to)) $team+=(int)$o->margin;
        }
        return static function(User $user) use($personal,$team) {
            $p=($personal[$user->id]??[])+['air'=>0,'sea'=>0];
            $p['team']=$user->isSalesHead() ? max(0,$team-$p['air']-$p['sea']) : 0;
            return $p;
        };
    }

    private function estimate($employee,$run,$prior,$profits): array
    {
        if ($run && ($run->state!=='draft' || empty($run->pay['auto']))) return $run->pay;
        $values=[];
        foreach (['basic','allowance','rate','team_rate','bonus','refund','advance','deduction'] as $key) {
            $carry=in_array($key,['basic','allowance']) || (in_array($key,['rate','team_rate']) && !empty($prior->pay['auto']));
            $values[$key]=Payroll::money($run?->pay[$key] ?? ($carry ? ($prior?->pay[$key]??0) : 0),'');
        }
        if (!$employee->isSalesHead()) $values['team_rate']='0';
        return Payroll::calculate($values,$profits($employee),true);
    }

    public function index(Request $r)
    {
        $month=$this->period($r);
        $runs=$this->runs($month)->orderBy('employee_name')->get();
        $staff=$this->staff()->orderBy('name')->get(['id','name','employee_code','status','role']);
        $costs=$this->costs($month);
        $approved=(clone $costs)->where('status','approved')->sum('amount');
        $pending=(clone $costs)->where('status','pending')->sum('amount');
        $byStaff=(clone $costs)->where('status','approved')->whereNotNull('employee_id')
            ->selectRaw('employee_id, SUM(amount) AS total')->groupBy('employee_id')->pluck('total','employee_id');
        $tab=$r->query('tab','pay');
        abort_unless(in_array($tab,['pay','reports','expenses','advances'],true),404);
        $info=compact('month','runs','staff','approved','pending','byStaff');
        if ($tab==='reports') return $this->page('reports',$info);
        $expenses=$tab==='expenses' ? $costs->with('employee:id,name')->latest('expense_date')->paginate(50)->withQueryString() : null;
        $rows=collect();
        if (!$expenses) {
            $existing=$runs->keyBy('employee_id');
            $prior=$this->scoped(PayrollRun::query())->where('period','<',$month)
                ->whereIn('state',['approved','paid'])->latest('period')
                ->get(['employee_id','pay'])->unique('employee_id')->keyBy('employee_id');
            $profits=$this->profits($month);
            foreach ($staff as $person) {
                $run=$existing->get($person->id);
                if (!$run && $person->status!=='active') continue;
                $p=$this->estimate($person,$run,$prior->get($person->id),$profits);
                if ($tab==='advances' && !$p['advance']) continue;
                $rows->push(compact('person','run','p'));
            }
        }
        return $this->page('index',$info+compact('rows','expenses','tab'));
    }

    public function show(Request $r,int $id)
    {
        $month=$this->period($r);
        $run=$this->runs($month)->where('employee_id',$id)->first();
        $employee=$this->staff()->find($id);
        abort_unless($run || $employee,404);
        $previous=$run ? null : $this->scoped(PayrollRun::query())->where('employee_id',$id)
            ->where('period','<',$month)->whereIn('state',['approved','paid'])->latest('period')->first();
        $expenses=$this->costs($month)->where('employee_id',$id)->latest('expense_date')->get();
        $inputs=Payroll::INPUTS;
        $pay=$employee ? $this->estimate($employee,$run,$previous,$this->profits($month)) : $run->pay;
        $stale=$run && $run->state==='draft' && $pay!=$run->pay;
        return $this->page('show',compact('pay','stale','month','run','employee','id','previous','expenses','inputs'));
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['payroll'=>$message]);
    }

    public function save(Request $r,int $id)
    {
        abort_unless(auth()->user()?->isSuperAdmin(),403);
        $r->validate(['month'=>'required|string','version'=>'required|integer|min:0','action'=>'required|in:save,approve,reopen,paid']);
        $month=$this->period($r);
        $action=$r->input('action');
        $data=[];
        if ($action==='save') {
            $rules=['notes'=>'nullable|string|max:500'];
            foreach(Payroll::INPUTS as $k=>$label) $rules[$k]='required|regex:/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/D';
            $data=$r->validate($rules);
            $data+=$r->validate(['team_rate'=>'sometimes|required|regex:/^[0-9]{1,3}(?:\.[0-9]{1,2})?$/D']);
        } elseif ($action==='paid') {
            $data=$r->validate(['paid_on'=>'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Karachi')->toDateString(),
                'reference'=>'required|string|max:120','confirm'=>'accepted']);
        }
        DB::transaction(function () use($r,$id,$month,$action,$data) {
            $employee=$this->staff()->lockForUpdate()->findOrFail($id);
            $run=PayrollRun::where('employee_id',$id)->where('period',$month)->lockForUpdate()->first();
            if ($run) abort_unless(auth()->user()->isHQ() || (string)$run->branch_id===(string)auth()->user()->branch_id,403);
            if (($run?->version ?? 0)!==(int)$r->input('version')) $this->invalid('This record changed. Reload it before continuing.');
            $state=$run?->state ?? 'new';
            $allowed=['new'=>['save'],'draft'=>['save','approve'],'approved'=>['reopen','paid'],'paid'=>[]];
            if (!in_array($action,$allowed[$state]??[],true)) $this->invalid('This action is unavailable for the current payroll status.');
            if (!$run) {
                $run=new PayrollRun();
                $run->branch_id=$employee->branch_id;
                $run->employee_id=$id;
                $run->employee_name=$employee->name;
                $run->employee_code=$employee->employee_code;
                $run->period=$month;
            }
            if ($action==='save') {
                $auto=!$run->exists || !empty($run->pay['auto']) || $r->boolean('convert');
                if (!$employee->isSalesHead()) $data['team_rate']='0';
                if ($auto) $data['basis']='0';
                try {
                    $run->pay=Payroll::calculate($data,$auto ? ($this->profits($month))($employee) : null);
                } catch (\DomainException $e) { $this->invalid($e->getMessage()); }
                if (!$r->boolean('inline')) $run->notes=$data['notes']??null;
            }
            if ($action==='approve' && !empty($run->pay['auto']) &&
                $run->pay!=$this->estimate($employee,$run,null,$this->profits($month))) {
                $this->invalid('Paid order profit changed. Refresh and save the updated estimate before approval.');
            }
            if ($action==='paid') {
                $run->paid_on=$data['paid_on'];
                $run->reference=$data['reference'];
            }
            $run->state=match($action){'approve'=>'approved','paid'=>'paid',default=>'draft'};
            $events=$run->history??[];
            $events[]=['by'=>auth()->user()->name,'user_id'=>auth()->id(),'at'=>now('Asia/Karachi')->format('Y-m-d H:i:s'),
                'action'=>$action,'pay'=>$run->pay,'notes'=>$run->notes];
            $run->history=$events;
            $run->version=($run->version??0)+1;
            $run->save();
        },3);
        if ($r->expectsJson() && $action==='save') return response()->json(['saved'=>true]);
        if ($r->boolean('inline')) return redirect()->route('hr.index',compact('month'))->with('success','Draft saved.');
        return redirect()->route('hr.show',compact('month','id'))->with('success',match($action){
            'approve'=>'Payroll approved. No funds transferred.', 'paid'=>'Payment recorded and payslip locked.',
            'reopen'=>'Returned to draft.', default=>'Draft saved. Review before approval.'});
    }

    public function slip(Request $r,int $id)
    {
        $month=$this->period($r);
        $run=$this->runs($month)->where('employee_id',$id)->whereIn('state',['approved','paid'])->firstOrFail();
        return Pdf::loadView('hr.slip',compact('run'))->download("CPLE-pay-{$month}-{$id}.pdf")->header('Cache-Control','private, no-store');
    }

    public function export(Request $r)
    {
        $month=$this->period($r);
        $runs=$this->runs($month)->orderBy('employee_name')->get();
        return response()->streamDownload(function() use($runs,$month){
            $out=fopen('php://output','w');
            $cols=Payroll::INPUTS+['air'=>'Air margin','sea'=>'Sea margin','team'=>'Other team profit','team_rate'=>'Team %','team_pay'=>'Team incentive','commission'=>'Combined commission','incentive'=>'Total incentive','gross'=>'Gross','net'=>'Net PKR'];
            fputcsv($out,['Month','Employee ID','Name','Status',...array_values($cols),'Payment date','Reference'],',','"','');
            foreach($runs as $run){
                $row=[$month,$run->employee_code?:$run->employee_id,$run->employee_name,$run->state];
                foreach($cols as $k=>$label) $row[]=Payroll::money($run->pay[$k]??0,'');
                $row[]=$run->paid_on;$row[]=$run->reference;
                fputcsv($out,array_map(fn($v)=>preg_match('/^\s*[=+@-]/u',(string)$v)?"'".$v:$v,$row),',','"','');
            }
            fclose($out);
        },"CPLE-payroll-{$month}.csv",['Content-Type'=>'text/csv','Cache-Control'=>'private, no-store']);
    }
}
