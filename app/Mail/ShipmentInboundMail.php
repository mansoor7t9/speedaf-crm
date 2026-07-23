<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ShipmentInboundMail extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order->load(['customer', 'items', 'invoice']);
    }

    public function build()
    {
        return $this
            ->subject("Your Shipment {$this->order->order_number} Has Arrived — Summary Attached")
            ->view('emails.shipment-inbound');
    }
}
