<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShipmentHistory;
use App\Models\Customer;
use App\Models\Quotation;
use App\Models\User;
use App\Models\Notification;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class ShipmentController extends Controller
{
    public function index(Request $request)
    {
        $user  = auth()->user();
        $query = Shipment::with(['customer', 'assignedTo']);
        if (!$user->isAdmin()) {
            $query->where(fn($q) => $q->where('assigned_to', $user->id)->orWhere('created_by', $user->id));
        }
        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q->where('tracking_number', 'LIKE', "%$s%")
                ->orWhereHas('customer', fn($q2) => $q2->where('name', 'LIKE', "%$s%")));
        }
        if ($f = $request->get('status'))        $query->where('status', $f);
        if ($f = $request->get('shipment_type')) $query->where('shipment_type', $f);

        $shipments = $query->latest()->paginate(20)->withQueryString();
        $employees = User::where('status', 'active')->get();
        return view('shipments.index', compact('shipments', 'employees'));
    }

    public function create()
    {
        $customers  = Customer::where('status', 'active')->get();
        $quotations = Quotation::with('customer')->where('status', 'accepted')->get();
        $employees  = User::where('status', 'active')->get();
        return view('shipments.create', compact('customers', 'quotations', 'employees'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'shipment_type'     => 'required|in:air,sea',
            'customer_id'       => 'required|exists:customers,id',
            'quotation_id'      => 'nullable|exists:quotations,id',
            'origin_city'       => 'required|string|max:100',
            'destination_city'  => 'required|string|max:100',
            'cargo_description' => 'nullable|string',
            'weight_kg'         => 'nullable|numeric|min:0',
            'cbm'               => 'nullable|numeric|min:0',
            'pieces'            => 'nullable|integer|min:0',
            'freight_cost'      => 'required|numeric|min:0',
            'customs_cost'      => 'required|numeric|min:0',
            'handling_cost'     => 'nullable|numeric|min:0',
            'delivery_cost'     => 'nullable|numeric|min:0',
            'departure_date'    => 'nullable|date',
            'estimated_arrival' => 'nullable|date',
            'status'            => 'required|in:pending,in_warehouse,in_transit,customs_clearance,out_for_delivery,delivered,cancelled',
            'assigned_to'       => 'nullable|exists:users,id',
        ]);

        $data['total_cost']       = ($data['freight_cost'] ?? 0) + ($data['customs_cost'] ?? 0) + ($data['handling_cost'] ?? 0) + ($data['delivery_cost'] ?? 0);
        $data['tracking_number']  = Shipment::generateTracking($data['shipment_type']);
        $data['created_by']       = auth()->id();

        $shipment = Shipment::create($data);

        ShipmentHistory::create([
            'shipment_id' => $shipment->id,
            'new_status'  => $data['status'],
            'notes'       => 'Shipment created',
            'changed_by'  => auth()->id(),
        ]);

        if (!empty($data['assigned_to'])) {
            Notification::create([
                'user_id'      => $data['assigned_to'],
                'type'         => 'shipment_update',
                'title'        => 'New Shipment Assigned',
                'message'      => "Shipment {$shipment->tracking_number} assigned to you.",
                'related_type' => 'Shipment',
                'related_id'   => $shipment->id,
            ]);
        }

        AuditLog::log('shipment_created', $shipment);
        return redirect()->route('shipments.show', $shipment)->with('success', 'Shipment created. Tracking: ' . $shipment->tracking_number);
    }

    public function show(Shipment $shipment)
    {
        $shipment->load(['customer', 'quotation', 'assignedTo', 'history.changedBy']);
        return view('shipments.show', compact('shipment'));
    }

    public function edit(Shipment $shipment)
    {
        $customers  = Customer::where('status', 'active')->get();
        $quotations = Quotation::with('customer')->get();
        $employees  = User::where('status', 'active')->get();
        return view('shipments.edit', compact('shipment', 'customers', 'quotations', 'employees'));
    }

    public function update(Request $request, Shipment $shipment)
    {
        $data = $request->validate([
            'origin_city'       => 'required|string|max:100',
            'destination_city'  => 'required|string|max:100',
            'cargo_description' => 'nullable|string',
            'weight_kg'         => 'nullable|numeric|min:0',
            'cbm'               => 'nullable|numeric|min:0',
            'pieces'            => 'nullable|integer|min:0',
            'freight_cost'      => 'required|numeric|min:0',
            'customs_cost'      => 'required|numeric|min:0',
            'handling_cost'     => 'nullable|numeric|min:0',
            'delivery_cost'     => 'nullable|numeric|min:0',
            'departure_date'    => 'nullable|date',
            'estimated_arrival' => 'nullable|date',
            'actual_arrival'    => 'nullable|date',
            'delivery_date'     => 'nullable|date',
            'assigned_to'       => 'nullable|exists:users,id',
        ]);
        $data['total_cost'] = ($data['freight_cost'] ?? 0) + ($data['customs_cost'] ?? 0) + ($data['handling_cost'] ?? 0) + ($data['delivery_cost'] ?? 0);
        $old = $shipment->toArray();
        $shipment->update($data);
        AuditLog::log('shipment_updated', $shipment, $old, $data);
        return redirect()->route('shipments.show', $shipment)->with('success', 'Shipment updated.');
    }

    public function destroy(Shipment $shipment)
    {
        $shipment->delete();
        return redirect()->route('shipments.index')->with('success', 'Shipment deleted.');
    }

    public function updateStatus(Request $request, Shipment $shipment)
    {
        $data = $request->validate([
            'status'   => 'required|in:pending,in_warehouse,in_transit,customs_clearance,out_for_delivery,delivered,cancelled',
            'location' => 'nullable|string|max:200',
            'notes'    => 'nullable|string',
        ]);

        $old = $shipment->status;
        $shipment->update([
            'status'        => $data['status'],
            'status_notes'  => $data['notes'] ?? null,
            'delivery_date' => $data['status'] === 'delivered' ? now()->toDateString() : $shipment->delivery_date,
        ]);

        ShipmentHistory::create([
            'shipment_id' => $shipment->id,
            'old_status'  => $old,
            'new_status'  => $data['status'],
            'location'    => $data['location'] ?? null,
            'notes'       => $data['notes'] ?? null,
            'changed_by'  => auth()->id(),
        ]);

        AuditLog::log('shipment_status_changed', $shipment, ['status' => $old], ['status' => $data['status']]);
        return response()->json(['success' => true, 'status' => $shipment->status_label]);
    }

    public function history(Shipment $shipment)
    {
        return response()->json($shipment->history()->with('changedBy')->get());
    }

    public function track(string $tracking)
    {
        $shipment = Shipment::where('tracking_number', $tracking)->with(['customer', 'history.changedBy'])->firstOrFail();
        return view('shipments.show', compact('shipment'));
    }
}
