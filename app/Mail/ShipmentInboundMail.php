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

        $vars = EmailNotificationSetting::buildVars($this->order, 'Inbound');

        $this->subjectLine = strtr($setting->subject_template ?: $default['subject'], $vars);
        // Intro is HTML (rich editor) — escape the data placed into it.
        $this->introText   = strtr($setting->intro_message ?: $default['intro'], array_map('e', $vars));
    }

    public function build()
    {
        return $this
            ->subject($this->subjectLine)
            ->view('emails.shipment-inbound');
    }
}
