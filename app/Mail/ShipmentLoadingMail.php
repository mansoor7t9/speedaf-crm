<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ShipmentLoadingMail extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order->load('customer');
    }

    public function build()
    {
        return $this
            ->subject("Your Shipment {$this->order->order_number} Has Been Loaded — ETD & ETA Inside")
            ->view('emails.shipment-loading');
    }
}
