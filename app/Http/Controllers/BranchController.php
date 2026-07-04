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
        ]);

        $branch = Branch::create([
            'country_id' => $request->country_id,
            'type'       => $request->type,
            'name'       => $request->name,
            'city'       => $request->city ?: ($request->type === 'branch' ? null : ucwords(str_replace('_',' ',$request->type))),
            'code'       => strtoupper($request->code),
            'status'     => 'active',
            'created_by' => auth()->id(),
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
