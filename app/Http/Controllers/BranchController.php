<?php
namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Country;
use App\Models\User;
use Illuminate\Http\Request;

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
            'country_id' => 'required|exists:countries,id',
            'name'       => 'required|string|max:100',
            'city'       => 'required|string|max:100',
            'code'       => 'required|string|max:20|unique:branches,code',
        ]);

        Branch::create([
            'country_id' => $request->country_id,
            'name'       => $request->name,
            'city'       => $request->city,
            'code'       => strtoupper($request->code),
            'status'     => 'active',
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('branches.index')->with('success','Branch created successfully!');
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
