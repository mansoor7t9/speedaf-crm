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

        $vars = EmailNotificationSetting::buildVars($this->order, 'Picked up');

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
