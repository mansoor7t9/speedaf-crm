<?php

namespace Tests\Unit;

use App\Support\SeaBilling;
use PHPUnit\Framework\TestCase;

final class SeaBillingTest extends TestCase
{
    private function shipment(array $fields = []): object
    {
        return (object) ($fields + [
            'charge_unit' => 'kg', 'charge_rate' => 900, 'cost_rate' => 630,
            'total_weight_kg' => 34, 'total_cbm' => 0.23, 'total_pieces' => 2,
            'total_amount' => 31280, 'sea_status' => 'khi_warehouse',
        ]);
    }

    public function test_gross_weight_is_already_the_total_and_old_amount_is_ignored(): void
    {
        $order = $this->shipment();
        $quote = SeaBilling::quote($order, 0);
        self::assertEquals(30600, $quote['freight_amount']);
        self::assertEquals(30600, $quote['total_amount']);
        self::assertEquals(9180, $quote['profit_amount']);
        self::assertEquals(31280, $order->total_amount);
        self::assertEquals($quote, SeaBilling::quote($order, 0, true));
    }

    public function test_fees_units_rounding_and_zero_edits(): void
    {
        $order = $this->shipment(['customs_charges'=>400,'handling_charges'=>100,
            'delivery_charges'=>150,'additional_charges'=>30]);
        self::assertEquals(31280, SeaBilling::quote($order, 0)['total_amount']);
        $order = $this->shipment(['charge_unit'=>'cbm','charge_rate'=>1200.50]);
        self::assertEquals(276.12, SeaBilling::quote($order, 0)['total_amount']);
        $order->charge_unit = 'all_in';
        self::assertEquals(1200.50, SeaBilling::quote($order, 200)['total_amount']);
        $order->charge_rate = 0;
        self::assertEquals(630, SeaBilling::quote($order, 0, true)['loss_amount']);
        self::assertEquals(0, SeaBilling::quote($order, 0, true)['total_amount']);
    }

    public function test_protected_bills_are_preserved(): void
    {
        foreach ([['invoice_id'=>10],['payment_received'=>true],['status'=>'delivered'],
                  ['charge_rate'=>0],['charge_unit'=>'piece'],['total_weight_kg'=>0]] as $fields) {
            self::assertNull(SeaBilling::quote($this->shipment($fields), 0));
        }
        self::assertNull(SeaBilling::quote($this->shipment(), 31280));
    }
}
