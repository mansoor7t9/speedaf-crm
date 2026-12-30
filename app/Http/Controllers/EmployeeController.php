<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Branch;
use App\Models\AuditLog;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class EmployeeController extends Controller
{
    public function __construct()
    {
        User::ensureColumns();
    }

    /** Roles the current user is allowed to hand out. */
    protected function assignableRoles(): array
    {
        return auth()->user()?->isSuperAdmin() ? ['sales_manager','sales_head','super_admin'] : [];
    }

    public function applySalesRoles(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $data = $request->validate([
            'heads'=>'required|array|size:2',
            'heads.*'=>'required|integer|distinct|min:1',
        ]);
        $ids = array_map('intval', array_values($data['heads']));
        $count = \Illuminate\Support\Facades\DB::transaction(function () use ($ids) {
            $staff = User::where('role', '!=', 'super_admin')->orderBy('id')->lockForUpdate()->get();
            if ($staff->whereIn('id', $ids)->where('status','active')->count() !== 2) {
                throw \Illuminate\Validation\ValidationException::withMessages(['heads'=>'Choose two different active employees.']);
            }
            foreach ($staff as $person) {
                $head = in_array((int)$person->id, $ids, true);
                $values = ['role'=>$head ? 'sales_head' : 'sales_manager', 'sales_visibility'=>$head ? 'all' : 'own'];
                $before = $person->only(array_keys($values));
                if ($before === $values) continue;
                $person->forceFill($values)->saveOrFail();
                if ($person->refresh()->role !== $values['role']) {
                    throw new \RuntimeException('Role storage verification failed');
                }
                AuditLog::log('sales_role_changed', $person, $before, $values);
            }
            return $staff->count()-2;
        });
        return redirect()->route('employees.index')->with('success', "Verified 2 Sales Heads and $count Sales Managers. Super Admin accounts unchanged.");
    }

    /**
     * A branch admin may only manage employees of their own branch, and nobody except a
     * super admin may modify a super admin account (otherwise a branch admin could reset the
     * HQ password and take over the whole system).
     */
    protected function authorizeEmployee(User $employee): void
    {
        $me = auth()->user();
        if ($employee->isSuperAdmin() && !$me->isSuperAdmin()) {
            abort(403, 'Only a super admin can manage this account.');
        }
        if (!$me->isHQ() && (int) $employee->branch_id !== (int) $me->branch_id) {
            abort(403, 'This employee belongs to another branch.');
        }
    }

    /** Non-HQ admins can only create/move employees inside their own branch. */
    protected function scopeBranch(array $data): array
    {
        $me = auth()->user();
        if (!$me->isHQ()) {
            $data['branch_id'] = $me->branch_id;
        }
        return $data;
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $query = User::whereNotIn('role', ['super_admin'])
            ->when(!$user->isHQ(), fn($q) => $q->where('branch_id', $user->branch_id));

        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q->where('name', 'LIKE', "%$s%")
                ->orWhere('email', 'LIKE', "%$s%")
                ->orWhere('employee_code', 'LIKE', "%$s%")
                ->orWhere('mobile', 'LIKE', "%$s%"));
        }
        if ($d = $request->get('department'))       $query->where('department', $d);
        if ($r = $request->get('role'))              $query->where('role', $r);
        if ($b = $request->get('branch_id'))         $query->where('branch_id', $b);
        if ($type = $request->get('employment_type')) $query->where('employment_type', $type);

        // HR milestones take priority over the account pause flag.
        $stage = "CASE WHEN employee_status IN ('resigned','terminated') THEN 'resigned'
            WHEN employee_status='suspended' OR status='suspended' THEN 'suspended'
            WHEN status='inactive' THEN 'inactive'
            WHEN employee_status='on_leave' THEN 'on_leave' ELSE 'active' END";
        $counts = (clone $query)->selectRaw("$stage as stage_key, COUNT(*) as tally")
            ->groupBy('stage_key')->pluck('tally','stage_key')->all();
        $counts['all'] = array_sum($counts);
        $salesTeam = (clone $query)->whereIn('role',['sales_manager','sales_head'])->count();
        $tab = $request->query('tab','all');
        if (!in_array($tab,['active','on_leave','suspended','resigned','inactive'],true)) $tab='all';
        if ($tab!=='all') $query->whereRaw("($stage) = ?",[$tab]);
        if ($st=$request->query('employee_status')) $query->where('employee_status',$st);
        if ($status=$request->query('status')) $query->where('status',$status);
        $query->select('users.*')->selectRaw("$stage as stage_key")->with('branch')->latest()->orderByDesc('id');
        if ($request->query('export')==='csv') {
            return response()->streamDownload(function () use ($query) {
                $out=fopen('php://output','w');
                fwrite($out,"\xEF\xBB\xBF");
                fputcsv($out,['Code','Employee','Site','Department','Type','Role','Telephone','Email','Status','Last login'],',','"','');
                foreach ($query->lazy(200) as $e) {
                    $row=[$e->employee_code,$e->name,$e->branch?->code ?: $e->branch?->name,$e->department,
                        $e->employment_type,$e->role,$e->mobile,$e->email,$e->stage_key,$e->last_login_at?->toDateTimeString()];
                    fputcsv($out,array_map(fn($v)=>preg_match('/^\s*[=+@-]/u',(string)$v) ? "'".$v : $v,$row),',','"','');
                }
                fclose($out);
            },'CPLE-employees.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
        }
        $employees=$query->paginate(20)->withQueryString();
        $branches=Branch::when(!$user->isHQ(),fn($q)=>$q->where('id',$user->branch_id))->orderBy('name')->get();
        $managers=User::when(!$user->isHQ(),fn($q)=>$q->where('branch_id',$user->branch_id))
            ->orderBy('name')->get(['id','name','role','status','employee_code']);
        $nextCode=User::generateEmployeeCode();
        return view('employees.index',compact('employees','branches','counts','salesTeam','tab','managers','nextCode'));
    }

    public function create()
    {
        return redirect()->route('employees.index',['add'=>1]);
    }

    protected function validatedData(Request $request, bool $isUpdate = false): array
    {
        $rules = [
            // Basic
            'name'          => 'required|string|max:100',
            'father_name'   => 'nullable|string|max:100',
            'cnic'          => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender'        => 'nullable|in:male,female,other',
            'blood_group'   => 'nullable|string|max:5',
            // Contact
            'mobile'                   => 'nullable|string|max:20',
            'whatsapp_number'          => 'nullable|string|max:20',
            'personal_email'           => 'nullable|email',
            'current_address'          => 'nullable|string',
            'permanent_address'        => 'nullable|string',
            'emergency_contact_name'   => 'nullable|string|max:100',
            'emergency_contact_number' => 'nullable|string|max:20',
            // Job
            'branch_id'            => 'nullable|exists:branches,id',
            'department'           => 'nullable|in:sales,operations,costing,accounts,customer_support,management',
            'designation'          => 'nullable|string|max:100',
            'reporting_manager_id' => 'nullable|exists:users,id',
            'employment_type'      => 'nullable|in:full_time,part_time,contract,intern',
            'joining_date'         => 'nullable|date',
            'probation_end_date'   => 'nullable|date',
            'employee_status'      => 'nullable|in:active,on_leave,suspended,resigned,terminated',
            // Login
            'username' => 'nullable|string|max:50',
            // Role — must be one of the known roles; only HQ super admins may create other super admins
            'role' => ['required', 'string', \Illuminate\Validation\Rule::in($this->assignableRoles())],
            // Sales assignment
            'sales_team'           => 'nullable|string|max:100',
            'sales_manager_id'     => 'nullable|exists:users,id',
            'monthly_target'       => 'nullable|numeric',
            'commission_percent'   => 'nullable|numeric|max:100',
            'lead_auto_assignment' => 'nullable|boolean',
            'sales_visibility'     => 'nullable|in:own,team,all',
        ];

        if ($isUpdate) {
            $rules['email']  = 'required|email|unique:users,email,' . $request->route('employee')->id;
            $rules['status'] = 'required|in:active,inactive,suspended';
        } else {
            $rules['email']    = 'required|email|unique:users';
            $rules['password'] = 'required|min:8|confirmed';
        }

        if ($isUpdate) $rules['reporting_manager_id'].='|not_in:'.$request->route('employee')->id;
        $data = $request->validate($rules);
        $data['sales_visibility'] = $data['role'] === 'sales_manager' ? 'own' : 'all';
        return $data;
    }

    public function store(Request $request)
    {
        User::ensureColumns();
        $data = $this->scopeBranch($this->validatedData($request, false));

        $creator = auth()->user();
        if (empty($data['username'])) {
            $data['username']=substr(\Illuminate\Support\Str::slug($data['name'],'.') ?: strstr($data['email'],'@',true),0,50);
        }
        $plainPassword = $data['password'];
        unset($data['password']);

        $employee = User::create(array_merge($data, [
            'employee_code' => User::generateEmployeeCode(),
            'password'      => Hash::make($plainPassword),
            'status'        => 'active',
            'branch_id'     => $data['branch_id'] ?? $creator->branch_id,
            'country_id'    => $creator->country_id,
            'lead_auto_assignment' => $request->boolean('lead_auto_assignment'),
        ]));

        AuditLog::log('employee_created', $employee);

        $message='Employee created · Employee code and Hikvision ID: '.$employee->employee_code;
        if ($request->boolean('send_login')) {
            try {
                $body="Welcome to CPLE, {$employee->name}.\n\nSign in at ".url('/login')." using {$employee->email}. Please obtain your password directly from your administrator.";
                $sent=\Illuminate\Support\Facades\Mail::raw($body,fn($mail)=>$mail->to($employee->email)->subject('Your CPLE CRM account'));
                $message.=$sent ? '. Sign-in instructions sent.' : '. Sign-in email was not sent.';
            } catch (\Throwable $e) {
                $message.='. Sign-in email failed. The account is already saved.';
            }
        }
        return redirect()->route('employees.index')->with('success',$message);
    }

    public function show(User $employee)
    {
        $this->authorizeEmployee($employee);
        $stats = [
            'customers'  => $employee->customers()->count(),
            'inquiries'  => $employee->inquiries()->count(),
            'confirmed'  => $employee->inquiries()->where('status', 'confirmed')->count(),
            'shipments'  => Shipment::where('assigned_to', $employee->id)->count(),
        ];
        return view('employees.show', compact('employee', 'stats'));
    }

    public function edit(User $employee)
    {
        $this->authorizeEmployee($employee);
        return redirect()->route('employees.index',['edit'=>$employee->id,'search'=>$employee->email]);
    }

    public function update(Request $request, User $employee)
    {
        $this->authorizeEmployee($employee);
        User::ensureColumns();
        $data = $this->scopeBranch($this->validatedData($request, true));
        if ($request->has('lead_auto_assignment')) $data['lead_auto_assignment'] = $request->boolean('lead_auto_assignment');
        // An admin can't change their own role or deactivate themselves by accident.
        if ((int) $employee->id === (int) auth()->id()) {
            unset($data['role'], $data['status']);
        }

        $old = $employee->toArray();
        $employee->update($data);
        AuditLog::log('employee_updated', $employee, $old, $data);

        return redirect()->route('employees.index')->with('success', 'Employee updated.');
    }

    public function destroy(User $employee)
    {
        $this->authorizeEmployee($employee);
        $employee->update(['status' => 'inactive', 'employee_status' => 'resigned']);
        AuditLog::log('employee_deleted', $employee);
        return redirect()->route('employees.index')->with('success', 'Employee account removed.');
    }

    public function toggleStatus(User $employee)
    {
        $this->authorizeEmployee($employee);
        $employee->update(['status' => $employee->status === 'active' ? 'inactive' : 'active']);
        AuditLog::log('employee_status_toggled', $employee);
        return redirect()->route('employees.index')->with('success', $employee->status === 'active' ? 'Employee resumed.' : 'Employee paused.');
    }

    public function resetPassword(Request $request, User $employee)
    {
        $this->authorizeEmployee($employee);
        $request->validate(['password' => 'required|min:8|confirmed']);
        $employee->forceFill([
            'password' => Hash::make($request->password),
            'remember_token' => \Illuminate\Support\Str::random(60),
            'force_password_change' => true,
        ])->save();
        AuditLog::log('employee_password_reset', $employee);
        return back()->with('success', 'Password reset successfully.');
    }
}
