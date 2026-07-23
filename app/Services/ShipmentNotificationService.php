<?php

namespace App\Services;

use App\Models\Order;
use App\Models\EmailLog;
use App\Models\EmailNotificationSetting;
use App\Mail\ShipmentInboundMail;
use App\Mail\ShipmentLoadingMail;
use App\Mail\ShipmentStatusMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class ShipmentNotificationService
{
    /**
     * Send the appropriate customer email for a shipment status change, IF that
     * status is enabled in Email Notification Settings. Every attempt (sent,
     * failed, or skipped) is recorded to the Emails log. Never throws — a
     * failed/disabled email must never block a status update.
     */
    public static function notify(Order $order, string $newStatus): void
    {
        EmailNotificationSetting::ensureTable();
        EmailLog::ensureTable();

        $type = $order->shipment_type;
        $order->loadMissing('customer');
        $email = $order->customer?->email;

        $logBase = [
            'order_id'       => $order->id,
            'order_number'   => $order->order_number,
            'shipment_type'  => $type,
            'status_trigger' => $newStatus,
            'customer_name'  => $order->customer?->name,
            'customer_email' => $email,
        ];

        if (!EmailNotificationSetting::isEnabled($type, $newStatus)) {
            return; // status not enabled for email — silently do nothing, no log noise
        }

        if (!$email) {
            try { EmailLog::create($logBase + ['subject' => null, 'sent_status' => 'skipped', 'error_message' => 'Customer has no email on file.', 'sent_at' => now()]); } catch (\Throwable $e) {}
            return;
        }

        try {
            $mailable = match (true) {
                $type === 'sea' && $newStatus === 'inbound' => new ShipmentInboundMail($order),
                $type === 'sea' && $newStatus === 'loading' => new ShipmentLoadingMail($order),
                default => new ShipmentStatusMail($order, $newStatus),
            };

            if (property_exists($mailable, 'subjectLine') && $mailable->subjectLine) {
                $subjectForLog = $mailable->subjectLine;
            } else {
                $setting = EmailNotificationSetting::getFor($type, $newStatus);
                $subjectForLog = $setting
                    ? str_replace('{order_number}', $order->order_number, $setting->subject_template ?? '')
                    : "Update on Shipment {$order->order_number}";
            }

            Mail::to($email)->send($mailable);

            EmailLog::create($logBase + [
                'subject'    => $subjectForLog,
                'sent_status'=> 'sent',
                'sent_at'    => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Shipment notification email failed', [
                'order_id' => $order->id ?? null,
                'status'   => $newStatus,
                'error'    => $e->getMessage(),
            ]);
            try {
                EmailLog::create($logBase + [
                    'subject'       => null,
                    'sent_status'   => 'failed',
                    'error_message' => $e->getMessage(),
                    'sent_at'       => now(),
                ]);
            } catch (\Throwable $e2) {}
        }
    }
}
