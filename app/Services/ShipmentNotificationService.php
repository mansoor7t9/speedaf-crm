<?php

namespace App\Services;

use App\Models\Order;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Mail\ShipmentInboundMail;
use App\Mail\ShipmentLoadingMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class ShipmentNotificationService
{
    /**
     * Send the appropriate customer email for a sea shipment status change.
     * Safe to call unconditionally — silently skips if no customer email,
     * or if the template is disabled — and never throws (a failed email
     * must never block a status update). Every attempt is logged.
     */
    public static function notify(Order $order, string $newStatus): void
    {
        EmailLog::ensureTable();
        $order->loadMissing('customer');
        $email = $order->customer?->email;

        // No email on file — nothing to log, nothing to send
        if (!$email) return;

        $template = EmailTemplate::forStatus($newStatus);
        if (!$template->enabled) return;

        $mailableClass = match ($newStatus) {
            'inbound' => ShipmentInboundMail::class,
            'loading' => ShipmentLoadingMail::class,
            default   => null,
        };
        if (!$mailableClass) return;

        $subject = null;
        try {
            $mailable = new $mailableClass($order);
            $subject  = $mailable->subjectLine ?? null;
            Mail::to($email)->send($mailable);

            EmailLog::create([
                'status_key'   => $newStatus,
                'order_id'     => $order->id,
                'customer_id'  => $order->customer_id,
                'recipient'    => $email,
                'subject'      => $subject,
                'success'      => true,
                'sent_by'      => auth()->id(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Shipment notification email failed', [
                'order_id' => $order->id ?? null,
                'status'   => $newStatus,
                'error'    => $e->getMessage(),
            ]);
            try {
                EmailLog::create([
                    'status_key'    => $newStatus,
                    'order_id'      => $order->id,
                    'customer_id'   => $order->customer_id,
                    'recipient'     => $email,
                    'subject'       => $subject,
                    'success'       => false,
                    'error_message' => $e->getMessage(),
                    'sent_by'       => auth()->id(),
                ]);
            } catch (\Throwable $e2) {}
        }
    }
}
