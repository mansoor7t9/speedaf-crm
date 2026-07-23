<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\EmailNotificationSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ShipmentInboundMail extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;
    public string $introText;
    public string $subjectLine;

    public function __construct(Order $order)
    {
        $this->order = $order->load(['customer', 'items', 'invoice']);

        $setting = EmailNotificationSetting::getFor('sea', 'inbound');
        $default = EmailNotificationSetting::$catalog['sea']['inbound'];

        $vars = [
            '{order_number}'  => $this->order->order_number,
            '{customer_name}' => $this->order->customer?->name ?? 'Customer',
            '{tracking_number}' => $this->order->speedaf_tracking_number ?? '',
            '{status}'        => 'Inbound',
            '{date}'          => now()->format('d M Y'),
            '{time}'          => now()->format('h:i A'),
        ];

        $this->subjectLine = strtr($setting->subject_template ?: $default['subject'], $vars);
        $this->introText   = strtr($setting->intro_message ?: $default['intro'], $vars);
    }

    public function build()
    {
        return $this
            ->subject($this->subjectLine)
            ->view('emails.shipment-inbound');
    }
}
