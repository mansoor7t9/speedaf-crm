<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\EmailTemplate;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ShipmentLoadingMail extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;
    public string $introText;
    public string $subjectLine;

    public function __construct(Order $order)
    {
        $this->order = $order->load('customer');

        $tpl  = EmailTemplate::forStatus('loading');
        $vars = [
            '{customer_name}'    => $this->order->customer?->name ?? 'Customer',
            '{order_number}'     => $this->order->order_number,
            '{container_number}' => $this->order->container_number ?? '',
            '{vessel_name}'      => $this->order->vessel_name ?? '',
            '{etd_date}'         => $this->order->etd_date ? \Carbon\Carbon::parse($this->order->etd_date)->format('d M Y') : 'TBC',
            '{eta_date}'         => $this->order->eta_date ? \Carbon\Carbon::parse($this->order->eta_date)->format('d M Y') : 'TBC',
        ];

        $this->introText   = EmailTemplate::render($tpl->intro_text ?: EmailTemplate::$defaults['loading']['intro_text'], $vars);
        $this->subjectLine = EmailTemplate::render($tpl->subject ?: EmailTemplate::$defaults['loading']['subject'], $vars);
    }

    public function build()
    {
        return $this
            ->subject($this->subjectLine)
            ->view('emails.shipment-loading');
    }
}
