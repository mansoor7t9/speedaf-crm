<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class EmailTemplate extends Model
{
    protected $fillable = ['status_key', 'enabled', 'subject', 'intro_text'];
    protected $casts = ['enabled' => 'boolean'];

    // Every status that CAN trigger a customer email — extend this to add more statuses later
    public static $statusLabels = [
        'inbound' => 'Sea — Shipment Inbound',
        'loading' => 'Sea — Container Loading',
    ];

    public static $defaults = [
        'inbound' => [
            'subject'    => 'Your Shipment {order_number} Has Arrived — Summary Attached',
            'intro_text' => "Great news! Your sea shipment has arrived at our warehouse and been checked in. Here's a summary of your shipment:",
        ],
        'loading' => [
            'subject'    => 'Your Shipment {order_number} Has Been Loaded — ETD & ETA Inside',
            'intro_text' => 'Your goods have been loaded onto the vessel and are on their way! Here are the shipment details:',
        ],
    ];

    // Placeholders available for use inside subject/intro_text
    public static $placeholders = [
        '{customer_name}'   => "Customer's name",
        '{order_number}'    => 'Order number',
        '{container_number}'=> 'Container number',
        '{vessel_name}'     => 'Shipping line / vessel name',
        '{total_weight}'    => 'Total weight (kg)',
        '{total_cbm}'       => 'Total CBM',
        '{rate}'            => 'Rate per kg',
        '{total_amount}'    => 'Total amount (PKR)',
        '{etd_date}'        => 'ETD (departure date)',
        '{eta_date}'        => 'ETA (Pakistan customs)',
    ];

    public static function ensureTable(): void
    {
        try {
            if (!Schema::hasTable('email_templates')) {
                Schema::create('email_templates', function ($t) {
                    $t->id();
                    $t->string('status_key', 50)->unique();
                    $t->boolean('enabled')->default(true);
                    $t->string('subject')->nullable();
                    $t->text('intro_text')->nullable();
                    $t->timestamps();
                });
            }
        } catch (\Throwable $e) {}
    }

    public static function forStatus(string $statusKey): self
    {
        self::ensureTable();
        $tpl = self::firstOrCreate(
            ['status_key' => $statusKey],
            [
                'enabled'    => true,
                'subject'    => self::$defaults[$statusKey]['subject'] ?? '',
                'intro_text' => self::$defaults[$statusKey]['intro_text'] ?? '',
            ]
        );
        return $tpl;
    }

    public static function render(string $text, array $vars): string
    {
        return strtr($text, $vars);
    }
}
