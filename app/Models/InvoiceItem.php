<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class InvoiceItem extends Model {
    public $timestamps = false;
    protected $fillable = ['invoice_id','description','quantity','unit','unit_price','total','sort_order','tracking_number','pricing_basis'];
    public function invoice() { return $this->belongsTo(Invoice::class); }
}
