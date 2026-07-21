<?php

namespace App\Http\Controllers;

use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    public function __construct(protected WhatsAppService $whatsapp)
    {
        WhatsappConversation::ensureTables();
    }

    /**
     * GET: Meta calls this once when you set up the webhook, to verify ownership.
     */
    public function verify(Request $request)
    {
        // env() reads the live process env var directly, bypassing Laravel's
        // config cache — so this still works even if config:cache ran before
        // WHATSAPP_VERIFY_TOKEN was set on Railway.
        $verifyToken = trim((string) (env('WHATSAPP_VERIFY_TOKEN') ?: config('services.whatsapp.verify_token')));
        $sentMode    = trim((string) $request->get('hub_mode'));
        $sentToken   = trim((string) $request->get('hub_verify_token'));

        Log::info('WhatsApp webhook verify attempt', [
            'mode_received'       => $sentMode,
            'token_received_len'  => strlen($sentToken),
            'token_configured_len'=> strlen($verifyToken),
            'match'               => $sentMode === 'subscribe' && $sentToken === $verifyToken,
        ]);

        if ($verifyToken === '') {
            return response('Verification failed — WHATSAPP_VERIFY_TOKEN is not set on the server.', 403);
        }

        if ($sentMode === 'subscribe' && $sentToken === $verifyToken) {
            return response($request->get('hub_challenge'), 200);
        }

        return response('Verification failed', 403);
    }

    /**
     * POST: Meta calls this for every incoming message / status update.
     */
    public function handle(Request $request)
    {
        $data = $request->all();
        Log::info('WhatsApp webhook payload', $data);

        $entry = $data['entry'][0] ?? null;
        $change = $entry['changes'][0]['value'] ?? null;

        if (!$change) {
            return response()->json(['status' => 'ignored']);
        }

        // Incoming customer messages
        if (!empty($change['messages'])) {
            foreach ($change['messages'] as $incoming) {
                $waId = $incoming['from'];
                $contactName = $change['contacts'][0]['profile']['name'] ?? null;

                // Try to auto-link to an existing customer by mobile number
                $normalized = preg_replace('/[^0-9]/', '', $waId);
                $customer = \App\Models\Customer::where('mobile', 'LIKE', '%' . substr($normalized, -10))->first();

                $conversation = $this->whatsapp->findOrCreateConversation(
                    $waId, $contactName, $customer?->id, $customer?->branch_id
                );

                $body = $incoming['text']['body'] ?? null;
                $type = $incoming['type'] ?? 'text';

                WhatsappMessage::create([
                    'conversation_id' => $conversation->id,
                    'sent_by'         => null,
                    'direction'       => 'inbound',
                    'wa_message_id'   => $incoming['id'] ?? null,
                    'type'            => in_array($type, ['text', 'image', 'document', 'audio', 'video', 'location']) ? $type : 'other',
                    'body'            => $body,
                    'status'          => 'delivered',
                ]);

                $conversation->increment('unread_count');
                $conversation->update(['last_message_at' => now(), 'status' => $conversation->status === 'closed' ? 'open' : $conversation->status]);
            }
        }

        // Status updates for messages you sent (sent/delivered/read/failed)
        if (!empty($change['statuses'])) {
            foreach ($change['statuses'] as $statusUpdate) {
                WhatsappMessage::where('wa_message_id', $statusUpdate['id'])
                    ->update(['status' => $statusUpdate['status']]);
            }
        }

        return response()->json(['status' => 'ok']);
    }
}
