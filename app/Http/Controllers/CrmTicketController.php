<?php

namespace App\Http\Controllers;

use App\Models\CrmTicket;
use App\Models\CrmTicketReply;
use App\Models\User;
use App\Models\Order;
use App\Models\Customer;
use Illuminate\Http\Request;

class CrmTicketController extends Controller
{
    public function index(Request $request)
    {
        $user  = auth()->user();
        $query = CrmTicket::with(['createdBy', 'assignedTo', 'order']);

        // Role-based visibility
        if (!$user->canManageCrmTickets()) {
            $query->where('created_by', $user->id);
        }

        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q
                ->where('ticket_number', 'LIKE', "%$s%")
                ->orWhere('subject', 'LIKE', "%$s%")
            );
        }

        if ($f = $request->get('status'))   $query->where('status', $f);
        if ($f = $request->get('priority')) $query->where('priority', $f);
        if ($f = $request->get('category')) $query->where('category', $f);

        $stats = [
            'open'        => CrmTicket::when(!$user->canManageCrmTickets(), fn($q) => $q->where('created_by', $user->id))->where('status', 'open')->count(),
            'in_progress' => CrmTicket::when(!$user->canManageCrmTickets(), fn($q) => $q->where('created_by', $user->id))->where('status', 'in_progress')->count(),
            'pending'     => CrmTicket::when(!$user->canManageCrmTickets(), fn($q) => $q->where('created_by', $user->id))->where('status', 'pending')->count(),
            'resolved'    => CrmTicket::when(!$user->canManageCrmTickets(), fn($q) => $q->where('created_by', $user->id))->where('status', 'resolved')->count(),
        ];

        $tickets = $query->latest()->paginate(20)->withQueryString();
        return view('crm_tickets.index', compact('tickets', 'stats'));
    }

    public function create()
    {
        $orders    = Order::where('created_by', auth()->id())->orWhere('assigned_to', auth()->id())->latest()->get();
        $customers = Customer::where('created_by', auth()->id())->get();
        return view('crm_tickets.create', compact('orders', 'customers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'subject'     => 'required|string|max:300',
            'description' => 'required|string',
            'category'    => 'required|string',
            'priority'    => 'required|in:low,medium,high,urgent',
        ]);

        $ticket = CrmTicket::create([
            'ticket_number' => CrmTicket::generateNumber(),
            'subject'       => $request->subject,
            'description'   => $request->description,
            'category'      => $request->category,
            'priority'      => $request->priority,
            'status'        => 'open',
            'order_id'      => $request->order_id,
            'customer_id'   => $request->customer_id,
            'created_by'    => auth()->id(),
        ]);

        return redirect()->route('crm-tickets.show', $ticket)
            ->with('success', "Ticket {$ticket->ticket_number} submitted successfully!");
    }

    public function show(CrmTicket $crmTicket)
    {
        $user = auth()->user();

        // Check access
        if (!$user->canManageCrmTickets() && $crmTicket->created_by !== $user->id) {
            abort(403, 'You can only view your own tickets.');
        }

        $crmTicket->load(['createdBy', 'assignedTo', 'order', 'customer', 'replies.createdBy']);
        $admins = User::whereIn('role', ['super_admin', 'admin'])->orWhere('can_manage_crm_tickets', 1)->get();

        return view('crm_tickets.show', compact('crmTicket', 'admins'));
    }

    public function reply(Request $request, CrmTicket $crmTicket)
    {
        $request->validate([
            'message'    => 'required|string',
            'new_status' => 'nullable|string',
            'is_internal'=> 'nullable|boolean',
        ]);

        $user    = auth()->user();
        $oldStatus = $crmTicket->status;
        $newStatus = $request->new_status ?? $crmTicket->status;

        // Only admins can mark internal notes
        $isInternal = $user->canManageCrmTickets() && $request->is_internal;

        CrmTicketReply::create([
            'ticket_id'  => $crmTicket->id,
            'message'    => $request->message,
            'is_internal'=> $isInternal,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'created_by' => $user->id,
        ]);

        // Update status if changed
        if ($newStatus !== $oldStatus) {
            $updateData = ['status' => $newStatus];
            if ($newStatus === 'resolved') $updateData['resolved_at'] = now();
            if ($newStatus === 'closed')   $updateData['closed_at']   = now();
            $crmTicket->update($updateData);
        }

        // Assign to admin if not assigned
        if (!$crmTicket->assigned_to && $user->canManageCrmTickets()) {
            $crmTicket->update(['assigned_to' => $user->id]);
        }

        return back()->with('success', 'Reply added!');
    }

    public function assign(Request $request, CrmTicket $crmTicket)
    {
        $request->validate(['assigned_to' => 'required|exists:users,id']);
        $crmTicket->update(['assigned_to' => $request->assigned_to, 'status' => 'in_progress']);

        CrmTicketReply::create([
            'ticket_id'  => $crmTicket->id,
            'message'    => 'Ticket assigned to ' . User::find($request->assigned_to)?->name,
            'is_internal'=> 1,
            'old_status' => $crmTicket->status,
            'new_status' => 'in_progress',
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'Ticket assigned!');
    }
}
