<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class InvoiceSetting extends Model {
    protected $table = 'invoice_settings';
    public $timestamps = false;
    protected $fillable = ['company_name','company_tagline','company_address','company_city','company_country','company_phone','company_whatsapp','company_email','company_website','company_ntn','company_strn','logo_path','invoice_prefix','invoice_start_number','invoice_current_number','bank_name','account_title','account_number','iban','jazzcash_number','easypaisa_number','default_terms','default_notes','default_due_days','primary_color','secondary_color','accent_color','tax_enabled','tax_label','tax_percentage','currency','currency_symbol','invoice_footer'];
    public static function getSettings(): self {
        return self::firstOrCreate([],['company_name'=>'Speedaf Logistics','invoice_prefix'=>'INV','invoice_current_number'=>1001]);
    }
}
