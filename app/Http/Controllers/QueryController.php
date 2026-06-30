<?php
namespace App\Http\Controllers;

use App\Models\Query;
use App\Models\QueryHistory;
use App\Models\User;
use Illuminate\Http\Request;

class QueryController extends Controller
{
    public function index(Request $request, $type)
    {
        $user  = auth()->user();
        $query = Query::with(['assignedTo','createdBy'])->where('type', $type);

        if ($user->isSales()) {
            $query->where('assigned_to', $user->id);
        }

        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q->where('customer_name','LIKE',"%$s%")->orWhere('mobile','LIKE',"%$s%"));
        }
        if ($s = $request->get('status'))      $query->where('status', $s);
        if ($s = $request->get('assigned_to')) $query->where('assigned_to', $s);

        $queries = $query->latest()->paginate(20)->withQueryString();

        $baseStats = Query::where('type', $type)->when($user->isSales(), fn($q) => $q->where('assigned_to', $user->id));

        $stats = [];
        foreach (Query::$statuses as $k => $v) {
            $stats[$k] = (clone $baseStats)->where('status', $k)->count();
        }
        $stats['total'] = (clone $baseStats)->count();

        $employees = User::where('status','active')->whereNotIn('role',['super_admin','office_boy'])->orderBy('name')->get();

        return view('queries.index', compact('queries','stats','employees','type'));
    }

    public function create($type)
    {
        $employees = User::where('status','active')->whereNotIn('role',['super_admin','office_boy'])->orderBy('name')->get();
        return view('queries.create', compact('employees','type'));
    }

    public function store(Request $request, $type)
    {
        $request->validate([
            'customer_name' => 'required|string|max:150',
            'mobile'        => 'required|string|max:30',
        ]);

        $query = Query::create([
            'type'             => $type,
            'customer_name'    => $request->customer_name,
            'mobile'           => $request->mobile,
            'whatsapp'         => $request->whatsapp,
            'city'             => $request->city,
            'source'           => $request->source,
            'message'          => $request->message,
            'expected_cbm'     => $request->expected_cbm,
            'expected_weight'  => $request->expected_weight,
            'assigned_to'      => $request->assigned_to,
            'status'           => $request->assigned_to ? 'assigned' : 'pending',
            'created_by'       => auth()->id(),
        ]);

        QueryHistory::create([
            'query_id'   => $query->id,
            'old_status' => null,
            'new_status' => $query->status,
            'notes'      => 'Query created',
            'changed_by' => auth()->id(),
        ]);

        return redirect()->route('queries.index', $type)->with('success','Query added successfully!');
    }

    public function show(Query $query)
    {
        $query->load(['assignedTo','createdBy','history.changedBy']);
        $employees = User::where('status','active')->whereNotIn('role',['super_admin','office_boy'])->orderBy('name')->get();
        return view('queries.show', compact('query','employees'));
    }

    public function updateStatus(Request $request, Query $query)
    {
        $old = $query->status;
        $new = $request->status;

        $data = ['status' => $new];
        if ($request->has('assigned_to')) {
            $data['assigned_to'] = $request->assigned_to;
        }
        if ($request->has('final_response')) {
            $data['final_response'] = $request->final_response;
        }
        if ($request->has('received_rate')) {
            $data['received_rate'] = $request->received_rate;
        }

        $query->update($data);

        QueryHistory::create([
            'query_id'   => $query->id,
            'old_status' => $old,
            'new_status' => $new,
            'notes'      => $request->notes ?? 'Status updated',
            'changed_by' => auth()->id(),
        ]);

        return response()->json(['success' => true]);
    }

    public function destroy(Query $query)
    {
        $query->delete();
        return response()->json(['success' => true]);
    }
}
