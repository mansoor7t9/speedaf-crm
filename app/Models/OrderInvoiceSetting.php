<?php

namespace App\Models;

use App\Support\SchemaGuard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * One-row settings for the quick "Order Invoice" PDF (Air / Sea order pages):
 * bank account block, footer note and an optional uploaded letter pad.
 * Created lazily so no migration step is needed on deploy.
 */
class OrderInvoiceSetting extends Model
{
    protected $table = 'order_invoice_settings';
    protected $fillable = ['bank_name', 'account_title', 'account_number', 'iban', 'payment_notice', 'bank_details', 'footer_note', 'letterhead_data', 'letterhead_mime', 'margin_top', 'margin_bottom'];

    public static function ensureTable(): void
    {
        if (SchemaGuard::hasTable('order_invoice_settings')) {
            if (!SchemaGuard::hasColumn('order_invoice_settings', 'iban')) {
                Schema::table('order_invoice_settings', function ($t) {
                    $t->string('bank_name')->nullable();
                    $t->string('account_title')->nullable();
                    $t->string('account_number')->nullable();
                    $t->string('iban')->nullable();
                    $t->text('payment_notice')->nullable();
                });
            }
            return;
        }
        Schema::create('order_invoice_settings', function ($t) {
            $t->id();
            $t->text('bank_details')->nullable();
            $t->string('bank_name')->nullable();
            $t->string('account_title')->nullable();
            $t->string('account_number')->nullable();
            $t->string('iban')->nullable();
            $t->text('payment_notice')->nullable();
            $t->text('footer_note')->nullable();
            $t->longText('letterhead_data')->nullable();   // base64 — disk is not persistent on this host
            $t->string('letterhead_mime')->nullable();
            $t->unsignedSmallInteger('margin_top')->default(42);
            $t->unsignedSmallInteger('margin_bottom')->default(22);
            $t->timestamps();
        });
    }

    public static function current(): self
    {
        self::ensureTable();
        return self::first() ?? self::create([
            'bank_name' => 'Faysal Bank',
            'account_title' => 'Hafiz Mansoor Ahmed',
            'account_number' => '3592301000003047',
            'iban' => 'PK45FAYS3592301000003047',
            'payment_notice' => "Please share transaction proof / screenshot and address details on WhatsApp for immediate parcel dispatch from Karachi Warehouse.",
            'footer_note' => 'Thank you for your Business!',
        ]);
    }

    /** data: URI of the letter pad — the uploaded one, else the bundled CPLE pad. */
    public function letterheadUri(): ?string
    {
        if ($this->letterhead_data) {
            return 'data:' . ($this->letterhead_mime ?: 'image/jpeg') . ';base64,' . $this->letterhead_data;
        }
        $f = public_path('letterheads/cple-letterhead.jpg');
        return is_file($f) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($f)) : null;
    }
}
