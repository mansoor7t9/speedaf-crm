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
        $subject = str_replace('{order_number}', $this->order->order_number, $setting->subject_template ?? "Update on Your Shipment {$this->order->order_number}");

        return $this->subject($subject)->view('emails.shipment-status');
    }
}
