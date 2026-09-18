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
        if ($st = $request->get('employee_status'))  $query->where('employee_status', $st);
        if ($status = $request->get('status'))       $query->where('status', $status);

        // ── Summary stats (reflect current filter scope) ──
        $statsBase = clone $query;
        $totalEmployees = (clone $statsBase)->count();
        $activeEmployees = (clone $statsBase)->where('status', 'active')->count();
        $onLeaveSuspended = (clone $statsBase)->whereIn('employee_status', ['on_leave', 'suspended'])->count();
        $salesTeam = (clone $statsBase)->whereIn('role', ['sales_manager', 'sales_executive', 'sales'])->count();

        $employees = $query->with(['branch', 'reportingManager'])->latest()->paginate(20)->withQueryString();

        $branches = Branch::when(!$user->isHQ(), fn($q) => $q->where('id', $user->branch_id))->orderBy('name')->get();

        return view('employees.index', compact(
            'employees', 'branches', 'totalEmployees', 'activeEmployees', 'onLeaveSuspended', 'salesTeam'
        ));
    }

    public function create()
    {
        return redirect()->route('employees.index');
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
            // Role
            'role' => 'required|string',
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

        return $request->validate($rules);
    }

    public function store(Request $request)
    {
        User::ensureColumns();
        $data = $this->validatedData($request, false);

        $creator = auth()->user();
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

        // Email the new employee their login credentials on their own dedicated email
        try {
            if ($employee->email) {
                \Illuminate\Support\Facades\Mail::to($employee->email)
                    ->send(new \App\Mail\EmployeeWelcomeMail($employee, $plainPassword));
            }
        } catch (\Throwable $e) {}

        return redirect()->route('employees.index')->with('success', 'Employee account created — Code: ' . $employee->employee_code . '. Login details emailed to ' . $employee->email);
    }

    public function show(User $employee)
    {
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
        return redirect()->route('employees.index');
    }

    public function update(Request $request, User $employee)
    {
        User::ensureColumns();
        $data = $this->validatedData($request, true);
        $data['lead_auto_assignment'] = $request->boolean('lead_auto_assignment');

        $old = $employee->toArray();
        $employee->update($data);
        AuditLog::log('employee_updated', $employee, $old, $data);

        return redirect()->route('employees.index')->with('success', 'Employee updated.');
    }

    public function destroy(User $employee)
    {
        $employee->update(['status' => 'inactive', 'employee_status' => 'resigned']);
        AuditLog::log('employee_deleted', $employee);
        return redirect()->route('employees.index')->with('success', 'Employee account removed.');
    }

    public function toggleStatus(User $employee)
    {
        $employee->update(['status' => $employee->status === 'active' ? 'inactive' : 'active']);
        AuditLog::log('employee_status_toggled', $employee);
        return redirect()->route('employees.index')->with('success', $employee->status === 'active' ? 'Employee resumed.' : 'Employee paused.');
    }

    public function resetPassword(Request $request, User $employee)
    {
        $request->validate(['password' => 'required|min:8|confirmed']);
        $employee->update([
            'password' => Hash::make($request->password),
            'force_password_change' => true,
        ]);
        AuditLog::log('employee_password_reset', $employee);
        return back()->with('success', 'Password reset successfully.');
    }
}
