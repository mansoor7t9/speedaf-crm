<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\AuditLog;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = User::whereNotIn('role', ['super_admin'])
            ->when(!$user->isHQ(), fn($q) => $q->where('branch_id', $user->branch_id));

        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q->where('name', 'LIKE', "%$s%")
                ->orWhere('email', 'LIKE', "%$s%")
                ->orWhere('employee_code', 'LIKE', "%$s%"));
        }
        if ($d = $request->get('department')) $query->where('department', $d);
        if ($r = $request->get('role'))       $query->where('role', $r);
        if ($st = $request->get('employee_status')) $query->where('employee_status', $st);

        $employees = $query->with(['branch', 'reportingManager'])->latest()->paginate(20)->withQueryString();
        return view('employees.index', compact('employees'));
    }

    public function create()
    {
        $user = auth()->user();
        $managers = User::whereNotIn('role', ['super_admin'])
            ->when(!$user->isHQ(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->orderBy('name')->get();
        $nextCode = User::generateEmployeeCode();
        return view('employees.create', compact('managers', 'nextCode'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            // Basic
            'name'          => 'required|string|max:100',
            'profile_photo' => 'nullable|image|max:2048',
            'father_name'   => 'nullable|string|max:100',
            'cnic'          => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender'        => 'nullable|in:male,female,other',
            'blood_group'   => 'nullable|string|max:5',
            // Contact
            'phone'                    => 'nullable|string|max:20',
            'whatsapp_number'          => 'nullable|string|max:20',
            'email'                    => 'required|email|unique:users',
            'personal_email'           => 'nullable|email',
            'current_address'          => 'nullable|string',
            'permanent_address'        => 'nullable|string',
            'emergency_contact_name'   => 'nullable|string|max:100',
            'emergency_contact_number' => 'nullable|string|max:20',
            // Job
            'department'          => 'nullable|in:sales,operations,costing,accounts,customer_support,management',
            'designation'         => 'nullable|string|max:100',
            'reporting_manager_id'=> 'nullable|exists:users,id',
            'employment_type'     => 'nullable|in:full_time,part_time,contract,intern',
            'joining_date'        => 'nullable|date',
            'probation_end_date'  => 'nullable|date',
            'employee_status'     => 'nullable|in:active,on_leave,suspended,resigned,terminated',
            // Login
            'username' => 'nullable|string|max:50',
            'password' => 'required|min:8|confirmed',
            'force_password_change' => 'nullable|boolean',
            // Role
            'role' => 'required|string',
            // Sales assignment
            'sales_team'           => 'nullable|string|max:100',
            'sales_manager_id'     => 'nullable|exists:users,id',
            'monthly_target'       => 'nullable|numeric',
            'commission_percent'   => 'nullable|numeric|max:100',
            'lead_auto_assignment' => 'nullable|boolean',
            'sales_visibility'     => 'nullable|in:own,team,all',
        ]);

        $creator = auth()->user();

        $photoPath = null;
        if ($request->hasFile('profile_photo')) {
            $photoPath = $request->file('profile_photo')->store('employee-photos', 'public');
        }

        $plainPassword = $data['password'];

        $employee = User::create(array_merge($data, [
            'employee_code' => User::generateEmployeeCode(),
            'profile_photo' => $photoPath,
            'password'      => Hash::make($data['password']),
            'status'        => 'active',
            'branch_id'     => $creator->branch_id,
            'country_id'    => $creator->country_id,
            'force_password_change' => $request->boolean('force_password_change'),
            'lead_auto_assignment'  => $request->boolean('lead_auto_assignment'),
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
        $user = auth()->user();
        $managers = User::whereNotIn('role', ['super_admin'])
            ->where('id', '!=', $employee->id)
            ->when(!$user->isHQ(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->orderBy('name')->get();
        return view('employees.edit', compact('employee', 'managers'));
    }

    public function update(Request $request, User $employee)
    {
        $data = $request->validate([
            'name'          => 'required|string|max:100',
            'profile_photo' => 'nullable|image|max:2048',
            'father_name'   => 'nullable|string|max:100',
            'cnic'          => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender'        => 'nullable|in:male,female,other',
            'blood_group'   => 'nullable|string|max:5',
            'phone'                    => 'nullable|string|max:20',
            'whatsapp_number'          => 'nullable|string|max:20',
            'email'                    => 'required|email|unique:users,email,' . $employee->id,
            'personal_email'           => 'nullable|email',
            'current_address'          => 'nullable|string',
            'permanent_address'        => 'nullable|string',
            'emergency_contact_name'   => 'nullable|string|max:100',
            'emergency_contact_number' => 'nullable|string|max:20',
            'department'          => 'nullable|in:sales,operations,costing,accounts,customer_support,management',
            'designation'         => 'nullable|string|max:100',
            'reporting_manager_id'=> 'nullable|exists:users,id',
            'employment_type'     => 'nullable|in:full_time,part_time,contract,intern',
            'joining_date'        => 'nullable|date',
            'probation_end_date'  => 'nullable|date',
            'employee_status'     => 'nullable|in:active,on_leave,suspended,resigned,terminated',
            'username' => 'nullable|string|max:50',
            'role'     => 'nullable|string',
            'status'   => 'required|in:active,inactive,suspended',
            'sales_team'           => 'nullable|string|max:100',
            'sales_manager_id'     => 'nullable|exists:users,id',
            'monthly_target'       => 'nullable|numeric',
            'commission_percent'   => 'nullable|numeric|max:100',
            'lead_auto_assignment' => 'nullable|boolean',
            'sales_visibility'     => 'nullable|in:own,team,all',
        ]);

        if ($request->hasFile('profile_photo')) {
            $data['profile_photo'] = $request->file('profile_photo')->store('employee-photos', 'public');
        }
        $data['lead_auto_assignment'] = $request->boolean('lead_auto_assignment');

        $old = $employee->toArray();
        $employee->update($data);
        AuditLog::log('employee_updated', $employee, $old, $data);

        return redirect()->route('employees.index')->with('success', 'Employee updated.');
    }

    public function destroy(User $employee)
    {
        $employee->update(['status' => 'inactive', 'employee_status' => 'resigned']);
        return redirect()->route('employees.index')->with('success', 'Employee disabled.');
    }

    public function toggleStatus(User $employee)
    {
        $employee->update(['status' => $employee->status === 'active' ? 'inactive' : 'active']);
        return back()->with('success', 'Status updated.');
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
