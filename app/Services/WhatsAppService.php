<?php

namespace App\Services;

use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    protected string $baseUrl;
    protected ?string $token;
    protected ?string $phoneNumberId;

    public function __construct()
    {
        // env() reads live process env vars, bypassing a potentially stale config cache
        $this->token = env('WHATSAPP_TOKEN') ?: config('services.whatsapp.token');
        $this->phoneNumberId = env('WHATSAPP_PHONE_NUMBER_ID') ?: config('services.whatsapp.phone_number_id');
        $this->baseUrl = "https://graph.facebook.com/v20.0/{$this->phoneNumberId}";
    }

    public function isConfigured(): bool
    {
        return !empty($this->token) && !empty($this->phoneNumberId);
    }

    /**
     * Send a plain text message to a customer and log it.
     */
    public function sendText(WhatsappConversation $conversation, string $body, ?int $sentByUserId = null): WhatsappMessage
    {
        $message = WhatsappMessage::create([
            'conversation_id' => $conversation->id,
            'sent_by'         => $sentByUserId,
            'direction'       => 'outbound',
            'type'            => 'text',
            'body'            => $body,
            'status'          => 'queued',
        ]);

        if (!$this->isConfigured()) {
            $message->update(['status' => 'failed', 'failure_reason' => 'WhatsApp is not configured yet (missing WHATSAPP_TOKEN / WHATSAPP_PHONE_NUMBER_ID).']);
            return $message;
        }

        $response = Http::withToken($this->token)->post("{$this->baseUrl}/messages", [
            'messaging_product' => 'whatsapp',
            'to'                => $conversation->wa_id,
            'type'              => 'text',
            'text'              => ['body' => $body],
        ]);

        if ($response->successful()) {
            $message->update([
                'wa_message_id' => $response->json('messages.0.id'),
                'status'        => 'sent',
            ]);
        } else {
            Log::error('WhatsApp send failed', ['response' => $response->body()]);
            $message->update([
                'status'         => 'failed',
                'failure_reason' => $response->body(),
            ]);
        }

        $conversation->update(['last_message_at' => now()]);

        return $message;
    }

    /**
     * Send a pre-approved template message (needed for first contact / 24hr-window-expired cases).
     */
    public function sendTemplate(WhatsappConversation $conversation, string $templateName, string $languageCode = 'en_US', array $components = [], ?int $sentByUserId = null): WhatsappMessage
    {
        $message = WhatsappMessage::create([
            'conversation_id' => $conversation->id,
            'sent_by'         => $sentByUserId,
            'direction'       => 'outbound',
            'type'            => 'template',
            'body'            => $templateName,
            'status'          => 'queued',
        ]);

        if (!$this->isConfigured()) {
            $message->update(['status' => 'failed', 'failure_reason' => 'WhatsApp is not configured yet.']);
            return $message;
        }

        $response = Http::withToken($this->token)->post("{$this->baseUrl}/messages", [
            'messaging_product' => 'whatsapp',
            'to'                => $conversation->wa_id,
            'type'              => 'template',
            'template'          => [
                'name'       => $templateName,
                'language'   => ['code' => $languageCode],
                'components' => $components,
            ],
        ]);

        if ($response->successful()) {
            $message->update([
                'wa_message_id' => $response->json('messages.0.id'),
                'status'        => 'sent',
            ]);
        } else {
            Log::error('WhatsApp template send failed', ['response' => $response->body()]);
            $message->update([
                'status'         => 'failed',
                'failure_reason' => $response->body(),
            ]);
        }

        $conversation->update(['last_message_at' => now()]);

        return $message;
    }

    /**
     * Find or create a conversation thread for an incoming/outgoing WhatsApp number.
     */
    public function findOrCreateConversation(string $waId, ?string $customerName = null, ?int $customerId = null, ?int $branchId = null): WhatsappConversation
    {
        $conversation = WhatsappConversation::firstOrCreate(
            ['wa_id' => $waId],
            ['customer_name' => $customerName, 'customer_id' => $customerId, 'branch_id' => $branchId, 'status' => 'open']
        );

        if ($customerId && !$conversation->customer_id) {
            $conversation->update(['customer_id' => $customerId]);
        }
        if ($customerName && !$conversation->customer_name) {
            $conversation->update(['customer_name' => $customerName]);
        }

        if ($conversation->wasRecentlyCreated) {
            $this->autoAssign($conversation);
        }

        return $conversation;
    }

    /**
     * Round-robin auto-assignment for brand-new conversations.
     * Only runs if enabled in Settings (whatsapp_auto_assign = 1).
     * Cycles through active agents (admins + anyone with can_manage_crm_tickets),
     * remembering the last-assigned agent so the next new chat goes to the next one.
     */
    protected function autoAssign(WhatsappConversation $conversation): void
    {
        try {
            if (\App\Models\Setting::get('whatsapp_auto_assign', '0') !== '1') return;

            $agents = \App\Models\User::where('status', 'active')
                ->where(fn($q) => $q->whereIn('role', ['super_admin', 'admin'])->orWhere('can_manage_crm_tickets', 1))
                ->orderBy('id')->get();
            if ($agents->isEmpty()) return;

            $lastId = (int) \App\Models\Setting::get('whatsapp_last_assigned_agent_id', 0);
            $next = $agents->first(fn($a) => $a->id > $lastId) ?? $agents->first();

            $conversation->update(['assigned_to' => $next->id]);
            \App\Models\Setting::updateOrCreate(['key' => 'whatsapp_last_assigned_agent_id'], ['value' => $next->id]);
        } catch (\Throwable $e) {}
    }
}
