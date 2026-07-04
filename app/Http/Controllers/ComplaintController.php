<?php
namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\ComplaintHistory;
use App\Models\User;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    public static function nextStatus(string $current): ?string
    {
        $flow = [
            'pending'         => 'assigned',
            'assigned'        => 'in_conversation',
            'in_conversation' => 'resolved',
        ];
        return $flow[$current] ?? null;
    }

    public function index(Request $request)
    {
        $user = auth()->user();

        // Complaints are NOT branch-isolated - CS team sees all
        $query = Complaint::with(['assignedTo','createdBy','branch']);

        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q->where('customer_name','LIKE',"%$s%")
                ->orWhere('mobile','LIKE',"%$s%")
                ->orWhere('tracking_number','LIKE',"%$s%"));
        }
        if ($st = $request->get('status'))       $query->where('status', $st);
        if ($a = $request->get('assigned_to'))   $query->where('assigned_to', $a);
        if ($t = $request->get('complaint_type'))$query->where('complaint_type', $t);

        $complaints = $query->orderByDesc('is_priority')->latest()->paginate(20)->withQueryString();

        $baseStats = Complaint::query();
        $stats = [];
        foreach (Complaint::$statuses as $k => $v) {
            $stats[$k] = (clone $baseStats)->where('status', $k)->count();
        }
        $stats['total'] = (clone $baseStats)->count();

        $csAgents = User::where('status','active')->where('role','customer_service')->orderBy('name')->get();

        return view('complaints.index', compact('complaints','stats','csAgents'));
    }

    public function create()
    {
        $csAgents = User::where('status','active')->where('role','customer_service')->orderBy('name')->get();
        return view('complaints.create', compact('csAgents'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_name'     => 'required|string|max:150',
            'mobile'            => 'required|string|max:30',
            'complaint_type'    => 'required|in:china_pakistan,platform_order,branch_service,other',
            'issue_description' => 'required|string',
            'is_priority'       => 'nullable|boolean',
        ]);

        $status = $request->assigned_to ? 'assigned' : 'pending';

        $complaint = Complaint::create([
            'customer_name'      => $request->customer_name,
            'mobile'             => $request->mobile,
            'whatsapp'           => $request->whatsapp,
            'tracking_number'    => $request->tracking_number,
            'complaint_type'     => $request->complaint_type,
            'platform_name'      => $request->platform_name,
            'branch_id'          => $request->branch_id,
            'issue_description'  => $request->issue_description,
            'assigned_to'        => $request->assigned_to,
            'status'             => $status,
            'status_changed_at'  => now(),
            'assigned_at'        => $request->assigned_to ? now() : null,
            'created_by'         => auth()->id(),
            'is_priority'        => $request->boolean('is_priority'),
        ]);

        ComplaintHistory::create([
            'complaint_id' => $complaint->id,
            'old_status'   => null,
            'new_status'   => $status,
            'notes'        => 'Complaint registered',
            'changed_by'   => auth()->id(),
        ]);

        return redirect()->route('complaints.index')->with('success','Complaint registered successfully!');
    }

    public function show(Complaint $complaint)
    {
        $complaint->load(['assignedTo','createdBy','branch','history.changedBy']);
        $csAgents   = User::where('status','active')->where('role','customer_service')->orderBy('name')->get();
        $nextStatus = self::nextStatus($complaint->status);
        return view('complaints.show', compact('complaint','csAgents','nextStatus'));
    }

    public function updateStatus(Request $request, Complaint $complaint)
    {
        $old = $complaint->status;
        $new = $request->status;

        $data = ['status' => $new, 'status_changed_at' => now()];

        if ($request->has('assigned_to')) {
            $data['assigned_to'] = $request->assigned_to;
            if ($request->assigned_to && !$complaint->assigned_at) {
                $data['assigned_at'] = now();
            }
        }
        if ($new === 'assigned' && !$complaint->assigned_at) {
            $data['assigned_at'] = now();
        }
        if ($request->has('resolution_notes')) {
            $data['resolution_notes'] = $request->resolution_notes;
        }

        $complaint->update($data);

        ComplaintHistory::create([
            'complaint_id' => $complaint->id,
            'old_status'   => $old,
            'new_status'   => $new,
            'notes'        => $request->notes ?? 'Status updated',
            'changed_by'   => auth()->id(),
        ]);

        return response()->json(['success' => true]);
    }

    public function destroy(Complaint $complaint)
    {
        $complaint->delete();
        return response()->json(['success' => true]);
    }
}
