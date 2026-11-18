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

        $query = WhatsappConversation::with(['assignedAgent', 'customer', 'lastMessage', 'tags'])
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
        if ($tagId = $request->get('tag')) {
            $query->whereHas('tags', fn($q) => $q->where('whatsapp_tags.id', $tagId));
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
            $selected = WhatsappConversation::with(['messages.sender', 'assignedAgent', 'customer', 'tags', 'notes.createdBy'])->find($request->get('conversation'));
            if ($selected) {
                $selected->update(['unread_count' => 0]);
            }
        }

        $agents = User::where(fn($q) => $q->whereIn('role', ['super_admin', 'admin'])->orWhere('can_manage_crm_tickets', 1))->get();
        $allTags = \App\Models\WhatsappTag::orderBy('name')->get();
        $cannedReplies = \App\Models\WhatsappCannedReply::orderBy('title')->get();

        return view('whatsapp.index', compact('conversations', 'stats', 'selected', 'tab', 'agents', 'isAdmin', 'allTags', 'cannedReplies'));
    }

    public function send(Request $request, WhatsappConversation $conversation, WhatsAppService $whatsapp)
    {
        $this->authorizeRecord($conversation, false);
        $request->validate(['message' => 'required|string|max:4096']);

        $whatsapp->sendText($conversation, $request->message, auth()->id());

        if (!$conversation->assigned_to) {
            $conversation->update(['assigned_to' => auth()->id(), 'status' => 'open']);
        }

        return back()->with('success', 'Message sent!');
    }

    public function assign(Request $request, WhatsappConversation $conversation)
    {
        $this->authorizeRecord($conversation, false);
        $request->validate(['assigned_to' => 'required|exists:users,id']);
        $conversation->update(['assigned_to' => $request->assigned_to]);
        return back()->with('success', 'Conversation assigned!');
    }

    public function updateStatus(Request $request, WhatsappConversation $conversation)
    {
        $this->authorizeRecord($conversation, false);
        $request->validate(['status' => 'required|in:open,pending,closed']);
        $conversation->update(['status' => $request->status]);
        return back()->with('success', 'Conversation status updated!');
    }

    public function linkCustomer(Request $request, WhatsappConversation $conversation)
    {
        $this->authorizeRecord($conversation, false);
        $request->validate(['customer_id' => 'required|exists:customers,id']);
        $customer = \App\Models\Customer::find($request->customer_id);
        $conversation->update(['customer_id' => $customer->id, 'customer_name' => $conversation->customer_name ?: $customer->name]);
        return back()->with('success', 'Linked to customer profile!');
    }

    // ── Tags ─────────────────────────────────────────────
    public function toggleTag(Request $request, WhatsappConversation $conversation)
    {
        $this->authorizeRecord($conversation, false);
        $request->validate(['tag_id' => 'required|exists:whatsapp_tags,id']);
        if ($conversation->tags()->where('tag_id', $request->tag_id)->exists()) {
            $conversation->tags()->detach($request->tag_id);
        } else {
            $conversation->tags()->attach($request->tag_id);
        }
        return back()->with('success', 'Tags updated!');
    }

    public function storeTag(Request $request)
    {
        $request->validate(['name' => 'required|string|max:40', 'color' => 'nullable|string|max:20']);
        \App\Models\WhatsappTag::create(['name' => $request->name, 'color' => $request->color ?: '#ff8300']);
        return back()->with('success', 'Tag created!');
    }

    // ── Canned Replies ───────────────────────────────────
    public function cannedReplies()
    {
        $replies = \App\Models\WhatsappCannedReply::with('createdBy')->latest()->get();
        return view('whatsapp.canned-replies', compact('replies'));
    }

    public function storeCannedReply(Request $request)
    {
        $request->validate(['title' => 'required|string|max:100', 'message' => 'required|string|max:4096']);
        \App\Models\WhatsappCannedReply::create([
            'title' => $request->title, 'message' => $request->message, 'created_by' => auth()->id(),
        ]);
        return back()->with('success', 'Canned reply saved!');
    }

    public function deleteCannedReply(\App\Models\WhatsappCannedReply $cannedReply)
    {
        abort_unless(auth()->user()->isAdmin() || (int) $cannedReply->created_by === (int) auth()->id(), 403);
        $cannedReply->delete();
        return back()->with('success', 'Canned reply deleted!');
    }

    // ── Internal Notes ───────────────────────────────────
    public function addNote(Request $request, WhatsappConversation $conversation)
    {
        $this->authorizeRecord($conversation, false);
        $request->validate(['note' => 'required|string|max:2000']);
        \App\Models\WhatsappNote::create([
            'conversation_id' => $conversation->id, 'note' => $request->note, 'created_by' => auth()->id(),
        ]);
        return back()->with('success', 'Note added!');
    }

    // ── Settings (auto-assignment) ───────────────────────
    public function settings()
    {
        $autoAssign = \App\Models\Setting::get('whatsapp_auto_assign', '0') === '1';
        return view('whatsapp.settings', compact('autoAssign'));
    }

    public function updateSettings(Request $request)
    {
        \App\Models\Setting::updateOrCreate(
            ['key' => 'whatsapp_auto_assign'],
            ['value' => $request->boolean('auto_assign') ? '1' : '0']
        );
        return back()->with('success', 'Settings saved!');
    }

    // ── Analytics ─────────────────────────────────────────
    public function analytics(Request $request)
    {
        $from = $request->get('date_from') ? \Carbon\Carbon::parse($request->get('date_from')) : now()->subDays(29);
        $to   = $request->get('date_to') ? \Carbon\Carbon::parse($request->get('date_to'))->endOfDay() : now();

        $conversations = WhatsappConversation::whereBetween('created_at', [$from, $to])->get();
        $messages = \App\Models\WhatsappMessage::whereBetween('created_at', [$from, $to])->get();

        $stats = [
            'total_conversations' => $conversations->count(),
            'total_messages'      => $messages->count(),
            'inbound'             => $messages->where('direction', 'inbound')->count(),
            'outbound'            => $messages->where('direction', 'outbound')->count(),
            'closed'              => WhatsappConversation::where('status', 'closed')->whereBetween('updated_at', [$from, $to])->count(),
        ];

        // Daily volume for chart
        $daily = [];
        $cur = $from->copy();
        while ($cur <= $to) {
            $dayKey = $cur->format('Y-m-d');
            $daily[$cur->format('d M')] = [
                'inbound'  => $messages->where('direction', 'inbound')->filter(fn($m) => $m->created_at->format('Y-m-d') === $dayKey)->count(),
                'outbound' => $messages->where('direction', 'outbound')->filter(fn($m) => $m->created_at->format('Y-m-d') === $dayKey)->count(),
            ];
            $cur->addDay();
        }

        // Avg first-response time (minutes), computed per conversation with both an inbound and a later outbound
        $responseTimes = [];
        foreach ($conversations as $c) {
            $c->setRelation('messages', $messages->where('conversation_id', $c->id)->sortBy('created_at')->values());
            $t = $c->first_response_minutes;
            if ($t !== null) $responseTimes[] = $t;
        }
        $avgResponseMinutes = count($responseTimes) ? round(array_sum($responseTimes) / count($responseTimes)) : null;

        // Agent leaderboard by reply count
        $agentStats = $messages->where('direction', 'outbound')->whereNotNull('sent_by')
            ->groupBy('sent_by')
            ->map(fn($group, $userId) => ['user' => \App\Models\User::find($userId), 'count' => $group->count()])
            ->sortByDesc('count')->values();

        return view('whatsapp.analytics', compact('stats', 'daily', 'avgResponseMinutes', 'agentStats', 'from', 'to'));
    }
}
