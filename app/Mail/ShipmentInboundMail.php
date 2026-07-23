<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\EmailTemplate;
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

        $tpl  = EmailTemplate::forStatus('inbound');
        $vars = [
            '{customer_name}'    => $this->order->customer?->name ?? 'Customer',
            '{order_number}'     => $this->order->order_number,
            '{container_number}' => $this->order->container_number ?? '',
            '{total_weight}'     => number_format($this->order->total_weight_kg ?? $this->order->items->sum('weight_kg'), 2),
            '{total_cbm}'        => number_format($this->order->total_cbm ?? $this->order->items->sum('cbm'), 3),
            '{rate}'             => number_format($this->order->rate_per_kg ?? 0, 2),
            '{total_amount}'     => number_format($this->order->total_amount ?? $this->order->invoice?->total_amount ?? 0, 2),
        ];

        $this->introText   = EmailTemplate::render($tpl->intro_text ?: EmailTemplate::$defaults['inbound']['intro_text'], $vars);
        $this->subjectLine = EmailTemplate::render($tpl->subject ?: EmailTemplate::$defaults['inbound']['subject'], $vars);
    }

    public function build()
    {
        return $this
            ->subject($this->subjectLine)
            ->view('emails.shipment-inbound');
    }
}
