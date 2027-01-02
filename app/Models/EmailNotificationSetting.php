<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class EmailNotificationSetting extends Model
{
    protected $fillable = [
        'shipment_type', 'status', 'label', 'enabled', 'subject_template', 'intro_message',
    ];

    protected $casts = ['enabled' => 'boolean'];

    // Every status that CAN trigger an email, with a sensible default subject/intro and default enabled state.
    public static $catalog = [
        'air' => [
            'shipment_inbound'     => ['label' => 'Shipment Inbound (Warehouse)', 'enabled' => false, 'subject' => 'Your Shipment {order_number} Has Arrived at Our Warehouse', 'intro' => 'Your shipment has arrived at our warehouse and been checked in.'],
            'clearance_in_process' => ['label' => 'Clearance in Process',    'enabled' => false, 'subject' => 'Your Shipment {order_number} — Clearance in Process',    'intro' => 'Your shipment is now going through clearance.'],
            'delivery_to_airport'  => ['label' => 'Delivery to Airport',     'enabled' => false, 'subject' => 'Your Shipment {order_number} — Heading to the Airport',   'intro' => 'Your shipment is on its way to the airport for departure.'],
            'flight_departed'      => ['label' => 'Flight Departed',        'enabled' => true,  'subject' => 'Your Shipment {order_number} Has Departed',              'intro' => 'Good news! Your shipment has departed and is in the air.'],
            'flight_arrived'           => ['label' => 'Flight Arrived',        'enabled' => false,  'subject' => 'Your Shipment {order_number} Has Arrived in Pakistan',              'intro' => 'Good news! Your shipment has departed and is in the air.'],
            'customs'              => ['label' => 'Customs',                'enabled' => true,  'subject' => 'Your Shipment {order_number} — In Customs',               'intro' => 'Your shipment has arrived and is currently being cleared through customs.'],
            'khi_warehouse'        => ['label' => 'Arrived KHI Warehouse',   'enabled' => true,  'subject' => 'Your Shipment {order_number} Has Arrived in Karachi',     'intro' => 'Your shipment has arrived at our Karachi warehouse. Invoice amount: PKR {invoice_amount} (Outstanding: PKR {balance_due}).'],
            'payment_received'     => ['label' => 'Payment Received',       'enabled' => false, 'subject' => 'Payment Received for {order_number}',                    'intro' => 'We have received your payment. Thank you!'],
            'departed_for_tcs'     => ['label' => 'Departed for Last Mile', 'enabled' => true,  'subject' => 'Your Shipment {order_number} Is Out for Delivery',       'intro' => 'Your shipment has left our warehouse and is on its way to you.'],
            'delivered'            => ['label' => 'Delivered',              'enabled' => true,  'subject' => 'Your Shipment {order_number} Has Been Delivered',        'intro' => 'Your shipment has been delivered to {received_name} on {delivery_date}. Thank you for choosing Speedaf!'],
        ],
        'sea' => [
            'inbound'          => ['label' => 'Inbound (Warehouse Summary)', 'enabled' => false, 'subject' => 'Your Shipment {order_number} Has Arrived — Summary Attached', 'intro' => 'Your sea shipment has arrived at our warehouse and been checked in.'],
            'loading'          => ['label' => 'Departed (ETD/ETA)',          'enabled' => false, 'subject' => 'Your Shipment {order_number} Has Been Loaded — ETD & ETA Inside', 'intro' => 'Your goods have been loaded onto the vessel and are on their way!'],
            'customs'          => ['label' => 'PK Customs',                 'enabled' => false, 'subject' => 'Your Shipment {order_number} — In Customs',               'intro' => 'Your shipment is currently being cleared through customs.'],
            'khi_warehouse'    => ['label' => 'KHI WH',                     'enabled' => false, 'subject' => 'Your Shipment {order_number} Has Arrived in Karachi',     'intro' => 'Your shipment has arrived at our Karachi warehouse. Invoice amount: PKR {invoice_amount} (Outstanding: PKR {balance_due}).'],
            'payment_received' => ['label' => 'Payment',                    'enabled' => false, 'subject' => 'Payment Received for {order_number}',                    'intro' => 'We have received your payment. Thank you!'],
            'last_mile'        => ['label' => 'Last Mile (Out for Delivery)', 'enabled' => false, 'subject' => 'Your Shipment {order_number} Is Out for Delivery',       'intro' => 'Your shipment has left our warehouse and is on its way to you.'],
            'delivered'        => ['label' => 'Delivered',                  'enabled' => false, 'subject' => 'Your Shipment {order_number} Has Been Delivered',        'intro' => 'Your shipment has been delivered to {received_name} on {delivery_date}. Thank you for choosing Speedaf!'],
        ],
    ];

    // Display metadata for the redesigned UI — category label + color + icon per status
    public static $displayMeta = [
        'inbound'               => ['type' => 'General Info',        'color' => '#8b5cf6', 'icon' => 'bi-house-door-fill'],
        'shipment_inbound'      => ['type' => 'General Info',        'color' => '#8b5cf6', 'icon' => 'bi-house-door-fill'],
        'loading'               => ['type' => 'Shipment Update',     'color' => '#0ea5e9', 'icon' => 'bi-box-seam-fill'],
        'arrived'               => ['type' => 'Shipment Update',     'color' => '#0ea5e9', 'icon' => 'bi-geo-alt-fill'],
        'clearance_in_process'  => ['type' => 'Shipment Update',     'color' => '#0ea5e9', 'icon' => 'bi-file-earmark-check-fill'],
        'delivery_to_airport'   => ['type' => 'Shipment Update',     'color' => '#0ea5e9', 'icon' => 'bi-airplane-fill'],
        'flight_departed'       => ['type' => 'Shipment Update',     'color' => '#0ea5e9', 'icon' => 'bi-airplane-engines-fill'],
        'flight_arrived'        => ['type' => 'Shipment Update',     'color' => '#0ea5e9', 'icon' => 'bi-geo-alt-fill'],
        'customs'               => ['type' => 'Exception Alert',     'color' => '#ef4444', 'icon' => 'bi-shield-exclamation'],
        'khi_warehouse'         => ['type' => 'General Info',        'color' => '#8b5cf6', 'icon' => 'bi-building-fill'],
        'payment_received'      => ['type' => 'Payment Confirmation','color' => '#16a34a', 'icon' => 'bi-cash-coin'],
        'departed_for_tcs'      => ['type' => 'Delivery Update',     'color' => '#16a34a', 'icon' => 'bi-truck'],
        'last_mile'             => ['type' => 'Delivery Update',     'color' => '#16a34a', 'icon' => 'bi-truck'],
        'delivered'             => ['type' => 'Delivery Update',     'color' => '#16a34a', 'icon' => 'bi-check-circle-fill'],
    ];

    public static function ensureTable(): void
    {
        try {
            if (!\App\Support\SchemaGuard::hasTable('email_notification_settings')) {
                Schema::create('email_notification_settings', function ($t) {
                    $t->id();
                    $t->enum('shipment_type', ['air', 'sea']);
                    $t->string('status', 50);
                    $t->string('label');
                    $t->boolean('enabled')->default(false);
                    $t->string('subject_template')->nullable();
                    $t->text('intro_message')->nullable();
                    $t->timestamps();
                    $t->unique(['shipment_type', 'status']);
                });
            }
            // Seed any missing rows from the catalog (won't overwrite existing customizations)
            foreach (self::$catalog as $type => $statuses) {
                foreach ($statuses as $status => $def) {
                    self::firstOrCreate(
                        ['shipment_type' => $type, 'status' => $status],
                        ['label' => $def['label'], 'enabled' => $def['enabled'], 'subject_template' => $def['subject'], 'intro_message' => $def['intro']]
                    );
                    // Keep the display label in sync with the catalog even for already-seeded
                    // rows — it's purely cosmetic, unlike subject/intro which admins customize
                    // and which must never be silently overwritten here.
                    self::where('shipment_type', $type)->where('status', $status)
                        ->where('label', '!=', $def['label'])
                        ->update(['label' => $def['label']]);
                }
            }
        } catch (\Throwable $e) {}
    }

    public static function isEnabled(string $type, string $status): bool
    {
        try {
            return (bool) self::where('shipment_type', $type)->where('status', $status)->value('enabled');
        } catch (\Throwable $e) {
            return false;
        }
    }

    // Every variable available in subject/message templates, built from a live Order.
    // Single source of truth — used by ShipmentStatusMail, ShipmentInboundMail, and
    // ShipmentLoadingMail, and mirrored (for display + click-to-insert) in the settings UI.
    public static $variableDescriptions = [
        '{order_number}'          => 'Order Number',
        '{customer_name}'         => 'Customer Name',
        '{tracking_number}'       => 'Speedaf Tracking Number',
        '{speedaf_tracking_number}' => 'Speedaf Tracking Number',
        '{cn_tracking_number}'    => 'China (CN) Tracking Number',
        '{tcs_tracking_number}'   => 'TCS / Last-Mile Tracking Number',
        '{status}'                => 'Current Status',
        '{date}'                  => 'Current Date',
        '{time}'                  => 'Current Time',
        '{gross_weight}'          => 'Gross Weight (kg)',
        '{charge_weight}'         => 'Chargeable Weight (kg)',
        '{total_cbm}'             => 'Total CBM',
        '{rate}'                  => 'Rate (per kg or per CBM)',
        '{container_number}'      => 'Container Number (Sea)',
        '{vessel_name}'           => 'Shipping Line / Vessel (Sea)',
        '{flight_number}'         => 'Flight Number (Air)',
        '{etd_date}'              => 'ETD (Departure Date)',
        '{eta_date}'              => 'ETA (Arrival Date)',
        '{received_name}'         => 'Receiver Name (who received the shipment)',
        '{delivery_date}'         => 'Delivery Date',
        '{invoice_amount}'        => 'Total Invoice Amount (PKR)',
        '{balance_due}'           => 'Outstanding Balance Due (PKR)',
    ];

    public static function buildVars(\App\Models\Order $order, string $statusLabel = ''): array
    {
        $order->loadMissing(['customer', 'items', 'invoice']);
        $firstItem = $order->items->first();
        $invoice = $order->invoice;

        return [
            '{order_number}'            => $order->order_number,
            '{customer_name}'           => $order->customer?->name ?? 'Customer',
            '{tracking_number}'         => $order->speedaf_tracking_number ?? '',
            '{speedaf_tracking_number}' => $order->speedaf_tracking_number ?? '',
            '{cn_tracking_number}'      => $firstItem?->china_tracking_number ?? '',
            '{tcs_tracking_number}'     => $order->tcs_tracking_number ?? '',
            '{status}'                  => $statusLabel,
            '{date}'                    => now()->format('d M Y'),
            '{time}'                    => now()->format('h:i A'),
            '{gross_weight}'            => $order->total_weight_kg ? number_format($order->total_weight_kg, 2) : '',
            '{charge_weight}'           => $order->total_chargeable_weight ? number_format($order->total_chargeable_weight, 2) : '',
            '{total_cbm}'               => $order->total_cbm ? number_format($order->total_cbm, 3) : '',
            '{rate}'                    => $order->pendingAirRates() ? 'Pending' : ($order->rate_per_kg ? number_format($order->rate_per_kg, 2) : ($order->rate_per_cbm ? number_format($order->rate_per_cbm, 2) : '')),
            '{container_number}'        => $order->container_number ?? '',
            '{vessel_name}'             => $order->vessel_name ?? '',
            '{flight_number}'           => $order->flight_number ?? '',
            '{etd_date}'                => $order->etd_date ? \Carbon\Carbon::parse($order->etd_date)->format('d M Y') : '',
            '{eta_date}'                => $order->eta_date ? \Carbon\Carbon::parse($order->eta_date)->format('d M Y') : '',
            '{received_name}'           => $order->received_name ?? '',
            '{delivery_date}'           => $order->delivery_date ? \Carbon\Carbon::parse($order->delivery_date)->format('d M Y') : '',
            '{invoice_amount}'          => $order->pendingAirRates() ? 'Pending' : ($invoice ? number_format($invoice->total_amount, 2) : number_format($order->total_amount ?? 0, 2)),
            '{balance_due}'             => $order->pendingAirRates() ? 'Pending' : ($invoice ? number_format($invoice->balance_due, 2) : ''),
        ];
    }

    public static function getFor(string $type, string $status): ?self
    {
        try {
            return self::where('shipment_type', $type)->where('status', $status)->first();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
