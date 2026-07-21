<?php

namespace App\Http\Controllers;

use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

class WhatsAppInboxController extends Controller
{
    public function __construct()
    {
        WhatsappConversation::ensureTables();
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $isAdmin = $user->isAdmin() || $user->isCustomerServiceDept() || $user->canManageCrmTickets();

        $query = WhatsappConversation::with(['assignedAgent', 'customer', 'lastMessage'])
            ->when(!$user->seesAllBranches(), fn($q) => $q->where(function ($q2) use ($user) {
                $q2->where('branch_id', $user->branch_id)->orWhereNull('branch_id');
            }));

        $tab = $request->get('tab', 'all');
        if ($tab === 'mine')      $query->where('assigned_to', $user->id);
        elseif ($tab === 'unassigned') $query->whereNull('assigned_to');
        elseif ($tab === 'open')  $query->where('status', 'open');
        elseif ($tab === 'closed') $query->where('status', 'closed');

        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q->where('customer_name', 'LIKE', "%$s%")
                ->orWhere('wa_id', 'LIKE', "%$s%"));
        }

        $conversations = $query->orderByDesc('last_message_at')->orderByDesc('id')->paginate(25)->withQueryString();

        $stats = [
            'total'      => WhatsappConversation::count(),
            'open'       => WhatsappConversation::where('status', 'open')->count(),
            'unassigned' => WhatsappConversation::whereNull('assigned_to')->count(),
            'unread'     => (int) WhatsappConversation::sum('unread_count'),
        ];

        $selected = null;
        if ($request->filled('conversation')) {
            $selected = WhatsappConversation::with(['messages.sender', 'assignedAgent', 'customer'])->find($request->get('conversation'));
            if ($selected) {
                $selected->update(['unread_count' => 0]);
            }
        }

        $agents = User::where(fn($q) => $q->whereIn('role', ['super_admin', 'admin'])->orWhere('can_manage_crm_tickets', 1))->get();

        return view('whatsapp.index', compact('conversations', 'stats', 'selected', 'tab', 'agents', 'isAdmin'));
    }

    public function send(Request $request, WhatsappConversation $conversation, WhatsAppService $whatsapp)
    {
        $request->validate(['message' => 'required|string|max:4096']);

        $whatsapp->sendText($conversation, $request->message, auth()->id());

        if (!$conversation->assigned_to) {
            $conversation->update(['assigned_to' => auth()->id(), 'status' => 'open']);
        }

        return back()->with('success', 'Message sent!');
    }

    public function assign(Request $request, WhatsappConversation $conversation)
    {
        $request->validate(['assigned_to' => 'required|exists:users,id']);
        $conversation->update(['assigned_to' => $request->assigned_to]);
        return back()->with('success', 'Conversation assigned!');
    }

    public function updateStatus(Request $request, WhatsappConversation $conversation)
    {
        $request->validate(['status' => 'required|in:open,pending,closed']);
        $conversation->update(['status' => $request->status]);
        return back()->with('success', 'Conversation status updated!');
    }

    public function linkCustomer(Request $request, WhatsappConversation $conversation)
    {
        $request->validate(['customer_id' => 'required|exists:customers,id']);
        $customer = \App\Models\Customer::find($request->customer_id);
        $conversation->update(['customer_id' => $customer->id, 'customer_name' => $conversation->customer_name ?: $customer->name]);
        return back()->with('success', 'Linked to customer profile!');
    }
}
