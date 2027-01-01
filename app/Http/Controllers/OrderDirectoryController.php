<?php
namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

final class OrderDirectoryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        // Match the existing Air and Sea page's directory visibility exactly.
        $rows = Customer::where('status', 'active')
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->when($user->isSales(), fn($q) => $q->where('created_by', $user->id))
            ->get(['id','name','mobile','company_name','customer_code'])
            ->map(fn($c) => ['id'=>$c->id,'name'=>$c->name,'mobile'=>$c->mobile,'company'=>$c->company_name,'code'=>$c->customer_code]);
        return response()->json($rows)->header('Cache-Control', 'private, no-store');
    }
}
