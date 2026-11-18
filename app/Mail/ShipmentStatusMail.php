<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\EmailNotificationSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ShipmentStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;
    public string $statusKey;
    public string $statusLabel;
    public string $introMessage;

    public function __construct(Order $order, string $statusKey)
    {
        $this->order = $order->load('customer');
        $this->statusKey = $statusKey;

        $setting = EmailNotificationSetting::getFor($order->shipment_type, $statusKey);
        $this->statusLabel = $setting->label ?? ucwords(str_replace('_', ' ', $statusKey));
        $this->introMessage = $setting->intro_message ?? 'Your shipment status has been updated.';
    }

    public function build()
    {
        $setting = EmailNotificationSetting::getFor($this->order->shipment_type, $this->statusKey);
        $vars = EmailNotificationSetting::buildVars($this->order, $this->statusLabel);

        $subjectTemplate = $setting->subject_template ?? "Update on Your Shipment {order_number}";
        $introTemplate   = $setting->intro_message ?? 'Your shipment status has been updated.';

        $subject = strtr($subjectTemplate, $vars);
        // Intro is HTML (rich editor) — escape the data placed into it.
        $this->introMessage = strtr($introTemplate, array_map('e', $vars));

        return $this->subject($subject)->view('emails.shipment-status');
    }
}
