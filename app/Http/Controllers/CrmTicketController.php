<?php

namespace App\Http\Controllers;

use App\Models\CrmTicket;
use App\Models\CrmTicketReply;
use App\Models\CrmTicketTask;
use App\Models\CrmTicketAttachment;
use App\Models\User;
use App\Models\Order;
use App\Models\Customer;
use Illuminate\Http\Request;

class CrmTicketController extends Controller
{
    public function __construct()
    {
        CrmTicket::ensureColumns();
        User::ensureColumns();
    }

    public function index(Request $request)
    {
        $user  = auth()->user();
        $isAdmin = $user->isAdmin() || $user->canManageCrmTickets() || $user->isCustomerServiceDept();

        $query = CrmTicket::with(['createdBy', 'assignedTo', 'order', 'customer']);

        if (!$isAdmin && $user->isSales()) {
            $query->where('created_by', $user->id);
        }

        // Tabs: all / mine / unassigned / mentions(=assigned to me)
        $tab = $request->get('tab', 'all');
        if ($tab === 'mine')        $query->where('assigned_to', $user->id);
        elseif ($tab === 'unassigned') $query->whereNull('assigned_to');
        elseif ($tab === 'mentions')   $query->where('assigned_to', $user->id)->where('status', '!=', 'closed');

        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q
                ->where('ticket_number', 'LIKE', "%$s%")
                ->orWhere('subject', 'LIKE', "%$s%")
                ->orWhereHas('customer', fn($q2) => $q2->where('name','LIKE',"%$s%")->orWhere('mobile','LIKE',"%$s%"))
            );
        }

        if ($f = $request->get('status'))   $query->where('status', $f);
        if ($f = $request->get('priority')) $query->where('priority', $f);
        if ($f = $request->get('channel'))  $query->where('channel', $f);
        if ($f = $request->get('category')) $query->where('category', $f);
        if ($f = $request->get('assigned_to')) $query->where('assigned_to', $f);
        if ($from = $request->get('date_from')) $query->whereDate('created_at', '>=', $from);
        if ($to   = $request->get('date_to'))   $query->whereDate('created_at', '<=', $to);

        $tickets = $query->latest()->paginate(20)->withQueryString();

        $statBase = fn() => CrmTicket::when(!$isAdmin, fn($q) => $q->where('created_by', $user->id));
        $tmS = now()->startOfMonth(); $lmS = now()->subMonthNoOverflow()->startOfMonth(); $lmE = now()->subMonthNoOverflow()->endOfMonth();
        $pct = function($cur,$prev) { if ($prev==0) return $cur>0?100.0:0.0; return round(($cur-$prev)/abs($prev)*100,1); };

        $stats = [
            'total'       => $statBase()->count(),
            'open'        => $statBase()->where('status','open')->count(),
            'in_progress' => $statBase()->where('status','in_progress')->count(),
            'resolved'    => $statBase()->where('status','resolved')->count(),
            'closed'      => $statBase()->where('status','closed')->count(),
            'avg_rating'  => round($statBase()->whereNotNull('satisfaction_rating')->avg('satisfaction_rating') ?? 0, 1),
        ];
        $trends = [];
        foreach (['total'=>null,'open'=>'open','in_progress'=>'in_progress','resolved'=>'resolved','closed'=>'closed'] as $k => $st) {
            $curQ = $statBase()->whereBetween('created_at', [$tmS, now()]); if ($st) $curQ->where('status',$st);
            $prevQ = $statBase()->whereBetween('created_at', [$lmS, $lmE]); if ($st) $prevQ->where('status',$st);
            $trends[$k] = $pct($curQ->count(), $prevQ->count());
        }
        $ratingTrend = $pct(
            $statBase()->whereBetween('created_at',[$tmS, now()])->whereNotNull('satisfaction_rating')->avg('satisfaction_rating') ?? 0,
            $statBase()->whereBetween('created_at',[$lmS, $lmE])->whereNotNull('satisfaction_rating')->avg('satisfaction_rating') ?? 0
        );

        $agents = User::where(fn($q) => $q->whereIn('role', ['super_admin','admin'])->orWhere('can_manage_crm_tickets', 1))->get();

        // Selected ticket (right-hand full view like mockup)
        $selected = null;
        if ($request->filled('ticket')) {
            $selected = CrmTicket::with(['createdBy','assignedTo','order','order.customer','customer','replies.createdBy','tasks.assignedTo','attachments.uploadedBy'])
                ->find($request->get('ticket'));
            if ($selected && !$isAdmin && $selected->created_by !== $user->id) {
                $selected = null;
            }
        } elseif ($tickets->count() > 0 && $request->get('auto_select', '1') !== '0') {
            $first = $tickets->first();
            $selected = CrmTicket::with(['createdBy','assignedTo','order','order.customer','customer','replies.createdBy','tasks.assignedTo','attachments.uploadedBy'])->find($first->id);
        }

        return view('crm_tickets.index', compact('tickets', 'stats', 'trends', 'ratingTrend', 'agents', 'selected', 'tab', 'isAdmin'));
    }

    public function create()
    {
        $orders    = Order::where('created_by', auth()->id())->orWhere('assigned_to', auth()->id())->latest()->get();
        $customers = Customer::latest()->limit(200)->get();
        return view('crm_tickets.create', compact('orders', 'customers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'subject'     => 'required|string|max:300',
            'description' => 'required|string',
            'category'    => 'required|string',
            'priority'    => 'required|in:low,medium,high,urgent',
            'channel'     => 'nullable|in:whatsapp,email,phone,chat',
        ]);

        $ticket = CrmTicket::create([
            'ticket_number' => CrmTicket::generateNumber(),
            'subject'       => $request->subject,
            'description'   => $request->description,
            'category'      => $request->category,
            'priority'      => $request->priority,
            'channel'       => $request->channel ?? 'whatsapp',
            'status'        => 'open',
            'order_id'      => $request->order_id,
            'customer_id'   => $request->customer_id,
            'created_by'    => auth()->id(),
        ]);

        return redirect()->route('crm-tickets.index', ['ticket' => $ticket->id])
            ->with('success', "Ticket {$ticket->ticket_number} created successfully!");
    }

    public function show(CrmTicket $crmTicket)
    {
        return redirect()->route('crm-tickets.index', ['ticket' => $crmTicket->id]);
    }

    public function reply(Request $request, CrmTicket $crmTicket)
    {
        $request->validate([
            'message'     => 'required|string',
            'new_status'  => 'nullable|string',
            'is_internal' => 'nullable|boolean',
            'attachment'  => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,csv,txt|max:5120',
        ]);

        $user      = auth()->user();
        $oldStatus = $crmTicket->status;
        $newStatus = $request->new_status ?? $crmTicket->status;
        $isInternal = ($user->isAdmin() || $user->isCustomerServiceDept()) && $request->boolean('is_internal');

        $reply = CrmTicketReply::create([
            'ticket_id'  => $crmTicket->id,
            'message'    => $request->message,
            'is_internal'=> $isInternal,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'created_by' => $user->id,
        ]);

        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('crm-tickets', 'public');
            CrmTicketAttachment::create([
                'ticket_id'   => $crmTicket->id,
                'reply_id'    => $reply->id,
                'file_path'   => $path,
                'file_name'   => $request->file('attachment')->getClientOriginalName(),
                'uploaded_by' => $user->id,
            ]);
        }

        if ($newStatus !== $oldStatus) {
            $updateData = ['status' => $newStatus];
            if ($newStatus === 'resolved') $updateData['resolved_at'] = now();
            if ($newStatus === 'closed')   $updateData['closed_at']   = now();
            $crmTicket->update($updateData);
        }

        if (!$crmTicket->assigned_to && ($user->isAdmin() || $user->isCustomerServiceDept())) {
            $crmTicket->update(['assigned_to' => $user->id]);
        }

        return back()->with('success', 'Reply sent!');
    }

    public function assign(Request $request, CrmTicket $crmTicket)
    {
        $request->validate(['assigned_to' => 'required|exists:users,id']);
        $crmTicket->update(['assigned_to' => $request->assigned_to, 'status' => 'in_progress']);

        CrmTicketReply::create([
            'ticket_id'  => $crmTicket->id,
            'message'    => 'Ticket assigned to ' . User::find($request->assigned_to)?->name,
            'is_internal'=> 1,
            'old_status' => $crmTicket->getOriginal('status'),
            'new_status' => 'in_progress',
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'Ticket assigned!');
    }

    public function updateStatus(Request $request, CrmTicket $crmTicket)
    {
        $request->validate(['status' => 'required|in:open,in_progress,pending,resolved,closed']);
        $old = $crmTicket->status;
        $data = ['status' => $request->status];
        if ($request->status === 'resolved') $data['resolved_at'] = now();
        if ($request->status === 'closed')   $data['closed_at']   = now();
        $crmTicket->update($data);

        CrmTicketReply::create([
            'ticket_id'  => $crmTicket->id,
            'message'    => 'Status changed from ' . ucwords(str_replace('_',' ',$old)) . ' to ' . ucwords(str_replace('_',' ',$request->status)),
            'is_internal'=> 1,
            'old_status' => $old,
            'new_status' => $request->status,
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'Ticket status updated!');
    }

    public function escalate(Request $request, CrmTicket $crmTicket)
    {
        $crmTicket->update(['priority' => 'urgent']);
        CrmTicketReply::create([
            'ticket_id'  => $crmTicket->id,
            'message'    => 'Ticket escalated to Urgent priority' . ($request->filled('reason') ? ' — ' . $request->reason : ''),
            'is_internal'=> 1,
            'old_status' => $crmTicket->status,
            'new_status' => $crmTicket->status,
            'created_by' => auth()->id(),
        ]);
        return back()->with('success', 'Ticket escalated!');
    }

    public function merge(Request $request, CrmTicket $crmTicket)
    {
        $request->validate(['merge_into' => 'required|exists:crm_tickets,id|different:id']);
        $target = CrmTicket::find($request->merge_into);

        CrmTicketReply::where('ticket_id', $crmTicket->id)->update(['ticket_id' => $target->id]);
        CrmTicketAttachment::where('ticket_id', $crmTicket->id)->update(['ticket_id' => $target->id]);
        CrmTicketTask::where('ticket_id', $crmTicket->id)->update(['ticket_id' => $target->id]);

        CrmTicketReply::create([
            'ticket_id'  => $target->id,
            'message'    => "Ticket {$crmTicket->ticket_number} merged into this ticket",
            'is_internal'=> 1,
            'old_status' => $target->status,
            'new_status' => $target->status,
            'created_by' => auth()->id(),
        ]);

        $crmTicket->update(['status' => 'closed', 'closed_at' => now()]);

        return redirect()->route('crm-tickets.index', ['ticket' => $target->id])->with('success', "Merged into {$target->ticket_number}");
    }

    public function rate(Request $request, CrmTicket $crmTicket)
    {
        $request->validate(['rating' => 'required|integer|min:1|max:5']);
        $crmTicket->update(['satisfaction_rating' => $request->rating]);
        return back()->with('success', 'Thanks for the feedback!');
    }

    public function addTask(Request $request, CrmTicket $crmTicket)
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'due_date'    => 'nullable|date',
            'assigned_to' => 'nullable|exists:users,id',
        ]);
        CrmTicketTask::create([
            'ticket_id'   => $crmTicket->id,
            'title'       => $request->title,
            'due_date'    => $request->due_date,
            'assigned_to' => $request->assigned_to ?: auth()->id(),
            'created_by'  => auth()->id(),
        ]);
        return back()->with('success', 'Task added!');
    }

    public function toggleTask(CrmTicketTask $task)
    {
        $task->update(['is_completed' => !$task->is_completed]);
        return back()->with('success', 'Task updated!');
    }
}
