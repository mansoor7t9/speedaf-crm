<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
class InvoiceSetting extends Model {
    protected $table = 'invoice_settings';
    public $timestamps = false;
    protected $fillable = ['company_name','company_tagline','company_address','company_city','company_country','company_phone','company_whatsapp','company_email','company_website','company_ntn','company_strn','logo_path','invoice_prefix','invoice_start_number','invoice_current_number','bank_name','account_title','account_number','iban','jazzcash_number','easypaisa_number','default_terms','default_notes','default_due_days','primary_color','secondary_color','accent_color','tax_enabled','tax_label','tax_percentage','currency','currency_symbol','invoice_footer','letterhead_enabled','letterhead_path','letterhead_margin_top','letterhead_margin_bottom','letterhead_margin_x'];
    public static function getSettings(): self {
        self::ensureLetterheadColumns();
        return self::firstOrCreate([],['company_name'=>'Speedaf Logistics','invoice_prefix'=>'INV','invoice_current_number'=>1001]);
    }
    public static function ensureLetterheadColumns(): void {
        try {
            if (!Schema::hasColumn('invoice_settings', 'letterhead_path')) {
                Schema::table('invoice_settings', function ($table) {
                    $table->boolean('letterhead_enabled')->default(false);
                    $table->string('letterhead_path')->nullable();
                    $table->unsignedSmallInteger('letterhead_margin_top')->default(45);
                    $table->unsignedSmallInteger('letterhead_margin_bottom')->default(25);
                    $table->unsignedSmallInteger('letterhead_margin_x')->default(12);
                });
            }
        } catch (\Throwable $e) {
            // silently ignore - table may not exist yet on fresh setups
        }
    }
}
