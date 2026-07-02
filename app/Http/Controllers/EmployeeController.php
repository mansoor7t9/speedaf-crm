<?php
namespace App\Http\Controllers;
use App\Models\User; use App\Models\AuditLog; use App\Models\Shipment;
use Illuminate\Http\Request; use Illuminate\Support\Facades\Hash;

class EmployeeController extends Controller
{
    public function index() {
        $user = auth()->user();
        $employees = User::whereNotIn('role',['super_admin'])
            ->when(!$user->isHQ(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->latest()->paginate(20);
        return view('employees.index', compact('employees'));
    }
    public function create() { return view('employees.create'); }
    public function store(Request $request) {
        $data = $request->validate(['name'=>'required|string|max:100','email'=>'required|email|unique:users','phone'=>'nullable|string|max:20','password'=>'required|min:8|confirmed']);
        $creator = auth()->user();
        $employee = User::create(['name'=>$data['name'],'email'=>$data['email'],'phone'=>$data['phone']??null,'password'=>Hash::make($data['password']),'role'=>$data['role']??'sales','status'=>'active','branch_id'=>$creator->branch_id,'country_id'=>$creator->country_id]);
        AuditLog::log('employee_created',$employee);
        return redirect()->route('employees.index')->with('success','Employee account created.');
    }
    public function show(User $employee) {
        $stats = ['customers'=>$employee->customers()->count(),'inquiries'=>$employee->inquiries()->count(),'confirmed'=>$employee->inquiries()->where('status','confirmed')->count(),'shipments'=>Shipment::where('assigned_to',$employee->id)->count()];
        return view('employees.show', compact('employee','stats'));
    }
    public function edit(User $employee) { return view('employees.edit', compact('employee')); }
    public function update(Request $request, User $employee) {
        $data = $request->validate(['name'=>'required|string|max:100','email'=>'required|email|unique:users,email,'.$employee->id,'phone'=>'nullable|string|max:20','role'=>'nullable|string','status'=>'required|in:active,inactive,suspended']);
        $old = $employee->toArray(); $employee->update($data); AuditLog::log('employee_updated',$employee,$old,$data);
        return redirect()->route('employees.index')->with('success','Employee updated.');
    }
    public function destroy(User $employee) { $employee->update(['status'=>'inactive']); return redirect()->route('employees.index')->with('success','Employee disabled.'); }
    public function toggleStatus(User $employee) { $employee->update(['status'=>$employee->status==='active'?'inactive':'active']); return back()->with('success','Status updated.'); }
    public function resetPassword(Request $request, User $employee) {
        $request->validate(['password'=>'required|min:8|confirmed']);
        $employee->update(['password'=>Hash::make($request->password)]);
        AuditLog::log('employee_password_reset',$employee);
        return back()->with('success','Password reset successfully.');
    }
}
