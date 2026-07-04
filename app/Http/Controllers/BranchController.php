<?php
namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Country;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class BranchController extends Controller
{
    public function index()
    {
        $branches = Branch::with(['country','users'])
            ->withCount(['users','orders','customers'])
            ->latest()
            ->get();

        $countries = Country::where('status','active')->get();

        return view('branches.index', compact('branches','countries'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'country_id'    => 'required|exists:countries,id',
            'type'          => 'required|in:branch,finance,customer_service',
            'name'          => 'required|string|max:100',
            'city'          => 'nullable|string|max:100',
            'code'          => 'required|string|max:20|unique:branches,code',
            'admin_name'    => 'required|string|max:100',
            'admin_email'   => 'required|email|unique:users,email',
            'admin_password'=> 'required|string|min:6',
            'address'       => 'nullable|string',
            'ownership_type'=> 'nullable|in:company,franchise',
            'manager_name'  => 'nullable|string|max:150',
        ]);

        $branch = Branch::create([
            'country_id'     => $request->country_id,
            'type'           => $request->type,
            'name'           => $request->name,
            'city'           => $request->city ?: ($request->type === 'branch' ? null : ucwords(str_replace('_',' ',$request->type))),
            'code'           => strtoupper($request->code),
            'status'         => 'active',
            'created_by'     => auth()->id(),
            'address'        => $request->address,
            'ownership_type' => $request->ownership_type ?? 'company',
            'manager_name'   => $request->manager_name,
        ]);

        // Create branch admin account
        User::create([
            'name'       => $request->admin_name,
            'email'      => $request->admin_email,
            'password'   => \Hash::make($request->admin_password),
            'role'       => 'admin',
            'branch_id'  => $branch->id,
            'country_id' => $request->country_id,
            'status'     => 'active',
        ]);

        return redirect()->route('branches.index')->with('success','Branch created! Admin account ready to login.');
    }

    public function show(Branch $branch)
    {
        $branch->load(['country']);

        $airBase = \App\Models\Order::where('branch_id', $branch->id)->where('shipment_type','air');
        $seaBase = \App\Models\Order::where('branch_id', $branch->id)->where('shipment_type','sea');

        $stats = [
            'customers'    => \App\Models\Customer::where('branch_id', $branch->id)->count(),
            'employees'    => \App\Models\User::where('branch_id', $branch->id)->count(),
            'air_orders'   => (clone $airBase)->count(),
            'air_revenue'  => (clone $airBase)->sum('total_amount'),
            'sea_orders'   => (clone $seaBase)->count(),
            'sea_revenue'  => (clone $seaBase)->sum('total_amount'),
        ];
        $stats['total_orders']  = $stats['air_orders'] + $stats['sea_orders'];
        $stats['total_revenue'] = $stats['air_revenue'] + $stats['sea_revenue'];

        $recentAirOrders = \App\Models\Order::with(['customer','assignedTo'])
            ->where('branch_id', $branch->id)->where('shipment_type','air')
            ->latest()->limit(10)->get();

        $recentSeaOrders = \App\Models\Order::with(['customer','assignedTo'])
            ->where('branch_id', $branch->id)->where('shipment_type','sea')
            ->latest()->limit(10)->get();

        $employees = \App\Models\User::where('branch_id', $branch->id)
            ->whereNotIn('role', ['super_admin'])
            ->orderBy('name')->get();

        return view('branches.show', compact('branch', 'stats', 'recentAirOrders', 'recentSeaOrders', 'employees'));
    }

    public function edit(Branch $branch)
    {
        $countries = Country::where('status', 'active')->get();
        $primaryAdmin = \App\Models\User::where('branch_id', $branch->id)
            ->whereIn('role', ['admin', 'super_admin'])
            ->oldest()->first();

        return view('branches.edit', compact('branch', 'countries', 'primaryAdmin'));
    }

    public function update(Request $request, Branch $branch)
    {
        $request->validate([
            'name'          => 'required|string|max:100',
            'city'          => 'nullable|string|max:100',
            'address'       => 'nullable|string',
            'ownership_type'=> 'nullable|in:company,franchise',
            'manager_name'  => 'nullable|string|max:150',
        ]);

        $branch->update([
            'name'           => $request->name,
            'city'           => $request->city,
            'address'        => $request->address,
            'ownership_type' => $request->ownership_type ?? 'company',
            'manager_name'   => $request->manager_name,
        ]);

        // Update admin credentials if provided
        if ($request->filled('admin_id')) {
            $admin = \App\Models\User::find($request->admin_id);
            if ($admin) {
                $updateData = [];
                if ($request->filled('admin_email') && $request->admin_email !== $admin->email) {
                    $request->validate(['admin_email' => 'email|unique:users,email,' . $admin->id]);
                    $updateData['email'] = $request->admin_email;
                }
                if ($request->filled('admin_password')) {
                    $request->validate(['admin_password' => 'string|min:6']);
                    $updateData['password'] = \Hash::make($request->admin_password);
                }
                if (!empty($updateData)) {
                    $admin->update($updateData);
                }
            }
        }

        return redirect()->route('branches.index')->with('success', 'Branch updated successfully!');
    }

    public function toggleStatus(Branch $branch)
    {
        $branch->update(['status' => $branch->status === 'active' ? 'inactive' : 'active']);
        return response()->json(['success' => true]);
    }

    public function destroy(Branch $branch)
    {
        if ($branch->users()->count() > 0 || $branch->orders()->count() > 0) {
            return response()->json(['success'=>false,'message'=>'Cannot delete branch with existing users or orders!'], 422);
        }
        $branch->delete();
        return response()->json(['success' => true]);
    }
}
