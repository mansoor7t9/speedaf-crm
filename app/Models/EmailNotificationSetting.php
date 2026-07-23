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
            'customs'              => ['label' => 'Customs',                'enabled' => true,  'subject' => 'Your Shipment {order_number} — In Customs',               'intro' => 'Your shipment has arrived and is currently being cleared through customs.'],
            'khi_warehouse'        => ['label' => 'Arrived KHI Warehouse',   'enabled' => true,  'subject' => 'Your Shipment {order_number} Has Arrived in Karachi',     'intro' => 'Your shipment has arrived at our Karachi warehouse.'],
            'payment_received'     => ['label' => 'Payment Received',       'enabled' => false, 'subject' => 'Payment Received for {order_number}',                    'intro' => 'We have received your payment. Thank you!'],
            'departed_for_tcs'     => ['label' => 'Departed for Last Mile', 'enabled' => true,  'subject' => 'Your Shipment {order_number} Is Out for Delivery',       'intro' => 'Your shipment has left our warehouse and is on its way to you.'],
            'delivered'            => ['label' => 'Delivered',              'enabled' => true,  'subject' => 'Your Shipment {order_number} Has Been Delivered',        'intro' => 'Your shipment has been delivered. Thank you for choosing Speedaf!'],
        ],
        'sea' => [
            'inbound'          => ['label' => 'Inbound (Warehouse Summary)', 'enabled' => false, 'subject' => 'Your Shipment {order_number} Has Arrived — Summary Attached', 'intro' => 'Your sea shipment has arrived at our warehouse and been checked in.'],
            'loading'          => ['label' => 'Loading (ETD/ETA)',          'enabled' => false, 'subject' => 'Your Shipment {order_number} Has Been Loaded — ETD & ETA Inside', 'intro' => 'Your goods have been loaded onto the vessel and are on their way!'],
            'arrived'          => ['label' => 'Arrived (Pakistan Port)',    'enabled' => false, 'subject' => 'Your Shipment {order_number} Has Arrived in Pakistan',    'intro' => 'Your shipment has arrived at the Pakistan port.'],
            'customs'          => ['label' => 'Customs',                    'enabled' => false, 'subject' => 'Your Shipment {order_number} — In Customs',               'intro' => 'Your shipment is currently being cleared through customs.'],
            'khi_warehouse'    => ['label' => 'Arrived KHI Warehouse',      'enabled' => false, 'subject' => 'Your Shipment {order_number} Has Arrived in Karachi',     'intro' => 'Your shipment has arrived at our Karachi warehouse.'],
            'payment_received' => ['label' => 'Payment Received',           'enabled' => false, 'subject' => 'Payment Received for {order_number}',                    'intro' => 'We have received your payment. Thank you!'],
            'last_mile'        => ['label' => 'Last Mile (Out for Delivery)', 'enabled' => false, 'subject' => 'Your Shipment {order_number} Is Out for Delivery',       'intro' => 'Your shipment has left our warehouse and is on its way to you.'],
            'delivered'        => ['label' => 'Delivered',                  'enabled' => false, 'subject' => 'Your Shipment {order_number} Has Been Delivered',        'intro' => 'Your shipment has been delivered. Thank you for choosing Speedaf!'],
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
            if (!Schema::hasTable('email_notification_settings')) {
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

    public static function getFor(string $type, string $status): ?self
    {
        try {
            return self::where('shipment_type', $type)->where('status', $status)->first();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
