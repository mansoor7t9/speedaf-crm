<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\InquiryHistory;
use App\Models\Customer;
use App\Models\User;
use App\Models\Notification;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InquiryController extends Controller
{
    public function index(Request $request)
    {
        $user  = auth()->user();
        $query = Inquiry::with(['customer', 'assignedTo']);

        if (!$user->isAdmin()) {
            $query->where(fn($q) => $q->where('assigned_to', $user->id)->orWhere('created_by', $user->id));
        }

        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q
                ->whereHas('customer', fn($q2) => $q2->where('name', 'LIKE', "%$s%")->orWhere('mobile', 'LIKE', "%$s%"))
                ->orWhere('inquiry_number', 'LIKE', "%$s%")
            );
        }

        if ($f = $request->get('status'))       $query->where('status', $f);
        if ($f = $request->get('service_type')) $query->where('service_type', $f);
        if ($f = $request->get('priority'))     $query->where('priority', $f);
        if ($f = $request->get('assigned_to'))  $query->where('assigned_to', $f);

        $inquiries    = $query->latest()->paginate(20)->withQueryString();
        $employees    = User::where('status', 'active')->get();
        $statusCounts = Inquiry::select('status', DB::raw('count(*) as total'))
            ->when(!$user->isAdmin(), fn($q) => $q->where('assigned_to', $user->id))
            ->groupBy('status')->pluck('total', 'status');

        return view('inquiries.index', compact('inquiries', 'employees', 'statusCounts'));
    }

    public function create()
    {
        $customers = Customer::where('status', 'active')->get();
        $employees = User::where('status', 'active')->get();
        return view('inquiries.create', compact('customers', 'employees'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id'       => 'required|exists:customers,id',
            'service_type'      => 'required|in:air_cargo,sea_cargo',
            'origin_city'       => 'nullable|string|max:100',
            'destination_city'  => 'nullable|string|max:100',
            'cargo_description' => 'nullable|string',
            'estimated_weight'  => 'nullable|numeric|min:0',
            'estimated_cbm'     => 'nullable|numeric|min:0',
            'status'            => 'required|in:new_lead,follow_up,quotation_sent,negotiation,confirmed,lost',
            'assigned_to'       => 'nullable|exists:users,id',
            'follow_up_date'    => 'nullable|date',
            'follow_up_time'    => 'nullable',
            'follow_up_notes'   => 'nullable|string',
            'priority'          => 'required|in:low,medium,high',
        ]);

        $data['inquiry_number'] = Inquiry::generateNumber();
        $data['created_by']     = auth()->id();

        $inquiry = Inquiry::create($data);

        InquiryHistory::create([
            'inquiry_id' => $inquiry->id,
            'new_status' => $data['status'],
            'notes'      => 'Inquiry created',
            'changed_by' => auth()->id(),
        ]);

        if (!empty($data['assigned_to']) && $data['assigned_to'] != auth()->id()) {
            Notification::create([
                'user_id'      => $data['assigned_to'],
                'type'         => 'inquiry_alert',
                'title'        => 'New Inquiry Assigned',
                'message'      => "Inquiry {$inquiry->inquiry_number} has been assigned to you.",
                'related_type' => 'Inquiry',
                'related_id'   => $inquiry->id,
            ]);
        }

        AuditLog::log('inquiry_created', $inquiry);
        return redirect()->route('inquiries.show', $inquiry)->with('success', 'Inquiry created successfully.');
    }

    public function show(Inquiry $inquiry)
    {
        $inquiry->load(['customer', 'assignedTo', 'createdBy', 'history.changedBy', 'quotations']);
        return view('inquiries.show', compact('inquiry'));
    }

    public function edit(Inquiry $inquiry)
    {
        $customers = Customer::where('status', 'active')->get();
        $employees = User::where('status', 'active')->get();
        return view('inquiries.edit', compact('inquiry', 'customers', 'employees'));
    }

    public function update(Request $request, Inquiry $inquiry)
    {
        $data = $request->validate([
            'customer_id'       => 'required|exists:customers,id',
            'service_type'      => 'required|in:air_cargo,sea_cargo',
            'origin_city'       => 'nullable|string|max:100',
            'destination_city'  => 'nullable|string|max:100',
            'cargo_description' => 'nullable|string',
            'estimated_weight'  => 'nullable|numeric|min:0',
            'assigned_to'       => 'nullable|exists:users,id',
            'follow_up_date'    => 'nullable|date',
            'follow_up_time'    => 'nullable',
            'follow_up_notes'   => 'nullable|string',
            'priority'          => 'required|in:low,medium,high',
            'lost_reason'       => 'nullable|string',
        ]);

        $old = $inquiry->toArray();
        $inquiry->update($data);
        AuditLog::log('inquiry_updated', $inquiry, $old, $data);
        return redirect()->route('inquiries.show', $inquiry)->with('success', 'Inquiry updated.');
    }

    public function destroy(Inquiry $inquiry)
    {
        AuditLog::log('inquiry_deleted', $inquiry, $inquiry->toArray());
        $inquiry->delete();
        return redirect()->route('inquiries.index')->with('success', 'Inquiry deleted.');
    }

    public function updateStatus(Request $request, Inquiry $inquiry)
    {
        $data = $request->validate([
            'status'      => 'required|in:new_lead,follow_up,quotation_sent,negotiation,confirmed,lost',
            'notes'       => 'nullable|string',
            'lost_reason' => 'nullable|string',
        ]);

        $oldStatus = $inquiry->status;
        $inquiry->update([
            'status'      => $data['status'],
            'lost_reason' => $data['lost_reason'] ?? $inquiry->lost_reason,
        ]);

        InquiryHistory::create([
            'inquiry_id' => $inquiry->id,
            'old_status' => $oldStatus,
            'new_status' => $data['status'],
            'notes'      => $data['notes'] ?? null,
            'changed_by' => auth()->id(),
        ]);

        AuditLog::log('inquiry_status_changed', $inquiry, ['status' => $oldStatus], ['status' => $data['status']]);
        return response()->json(['success' => true, 'status' => $inquiry->status_label]);
    }

    public function history(Inquiry $inquiry)
    {
        return response()->json($inquiry->history()->with('changedBy')->get());
    }

    public function todayFollowUps()
    {
        $user      = auth()->user();
        $inquiries = Inquiry::with('customer')
            ->when(!$user->isAdmin(), fn($q) => $q->where('assigned_to', $user->id))
            ->where('follow_up_date', today())
            ->whereNotIn('status', ['confirmed', 'lost'])
            ->get();
        return view('inquiries.followups', compact('inquiries'));
    }
}
