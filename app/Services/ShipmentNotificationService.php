<?php

namespace App\Services;

use App\Models\Order;
use App\Mail\ShipmentInboundMail;
use App\Mail\ShipmentLoadingMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class ShipmentNotificationService
{
    /**
     * Send the appropriate customer email for a sea shipment status change.
     * Safe to call unconditionally — silently skips if no customer email,
     * and never throws (a failed email must never block a status update).
     */
    public static function notify(Order $order, string $newStatus): void
    {
        try {
            $order->loadMissing('customer');
            $email = $order->customer?->email;
            if (!$email) return;

            match ($newStatus) {
                'inbound' => Mail::to($email)->send(new ShipmentInboundMail($order)),
                'loading' => Mail::to($email)->send(new ShipmentLoadingMail($order)),
                default   => null,
            };
        } catch (\Throwable $e) {
            Log::error('Shipment notification email failed', [
                'order_id' => $order->id ?? null,
                'status'   => $newStatus,
                'error'    => $e->getMessage(),
            ]);
        }
    }
}
