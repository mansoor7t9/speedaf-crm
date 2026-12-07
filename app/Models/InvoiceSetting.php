<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
class InvoiceSetting extends Model {
    protected $table = 'invoice_settings';
    public $timestamps = false;
    protected $fillable = [
        'company_name','company_tagline','company_address','company_city','company_country',
        'company_phone','company_whatsapp','company_email','company_website','company_ntn','company_strn',
        'logo_path','invoice_prefix','invoice_start_number','invoice_current_number',
        'bank_name','account_title','account_number','iban','jazzcash_number','easypaisa_number',
        'default_terms','default_notes','default_due_days','primary_color','secondary_color','accent_color',
        'tax_enabled','tax_label','tax_percentage','currency','currency_symbol','invoice_footer',
        'letterhead_enabled','letterhead_path','letterhead_data','letterhead_data_mime','letterhead_margin_top','letterhead_margin_bottom','letterhead_margin_x',
        'logo_data','logo_data_mime','payment_notice','header_details',
        // Business details (new)
        'state_province','postal_code','business_type','incorporation_number','incorporation_date','fbr_registered',
        'contact_person','contact_phone','contact_email',
        // Template settings (new)
        'font_family','font_size',
        'show_company_logo','show_company_address','show_contact_information','show_terms_conditions',
        'show_payment_qr_code','show_authorized_signature','show_ntn_strn',
    ];
    protected $casts = ['fbr_registered'=>'boolean','incorporation_date'=>'date',
        'show_company_logo'=>'boolean','show_company_address'=>'boolean','show_contact_information'=>'boolean',
        'show_terms_conditions'=>'boolean','show_payment_qr_code'=>'boolean','show_authorized_signature'=>'boolean','show_ntn_strn'=>'boolean'];

    /** One-time fill of bank details + payment notice used by the Air / Sea order invoice. */
    public function seedOrderInvoiceDefaults(): void {
        if (trim($this->bank_name . $this->account_title . $this->account_number . $this->iban) === '') {
            $this->bank_name = 'Faysal Bank';
            $this->account_title = 'Hafiz Mansoor Ahmed';
            $this->account_number = '3592301000003047';
            $this->iban = 'PK45FAYS3592301000003047';
            $this->payment_notice = $this->payment_notice ?: 'Please share transaction proof / screenshot and address details on WhatsApp for immediate parcel dispatch from Karachi Warehouse.';
            $this->save();
        }
    }

    /** data: URI of the company logo (top-left of the order invoice). */
    /** [png bytes, width, height] of the logo with empty white/transparent margins trimmed, so it prints at full size. */
    protected function trimmedLogo(): ?array {
        $raw = $this->logo_data ? base64_decode($this->logo_data) : @file_get_contents(public_path('letterheads/cple-logo.png'));
        if (!$raw) return null;
        try {
            $im = @imagecreatefromstring($raw);
            if ($im) {
                imagealphablending($im, false); imagesavealpha($im, true);
                $c = @imagecropauto($im, IMG_CROP_TRANSPARENT);
                if ($c) { imagedestroy($im); $im = $c; }
                $c = @imagecropauto($im, IMG_CROP_THRESHOLD, 0.08, 16777215);
                if ($c) { imagedestroy($im); $im = $c; }
                $w = imagesx($im); $h = imagesy($im);
                if ($w > 20 && $h > 10) {
                    imagealphablending($im, false); imagesavealpha($im, true);
                    ob_start(); imagepng($im); $png = ob_get_clean(); imagedestroy($im);
                    return [$png, $w, $h];
                }
            }
        } catch (\Throwable $e) {}
        $i = @getimagesizefromstring($raw);
        return $i ? [$raw, $i[0], $i[1]] : null;
    }

    public function logoUri(): ?string {
        $t = $this->trimmedLogo();
        return $t ? 'data:image/png;base64,' . base64_encode($t[0]) : null;
    }

    /** Logo box in mm, aspect ratio kept: 75 mm wide, never taller than 30 mm. */
    public function logoSizeMm(): array {
        $w = 75.0; $h = 23.0;
        $t = $this->trimmedLogo();
        if ($t && $t[1] > 0) {
            $h = $w * $t[2] / $t[1];
            if ($h > 30) { $w = $w * 30 / $h; $h = 30.0; }
        }
        return [round($w, 1), round($h, 1)];
    }

    /** Lines printed top-right of the invoice: the typed details, else built from the company fields. */
    public function headerLines(): array {
        $raw = trim((string) $this->header_details);
        if ($raw === '') {
            $raw = implode("\n", array_filter([$this->company_name, $this->company_address, $this->company_phone, $this->company_email, $this->company_website]));
        }
        if ($raw === '') {
            $raw = "Kaixuan Supply Chain Pvt. LTD\nOffice: 1st Floor JMS Tower Railway Road Multan\nMail : info@kaixuansupplychain.com\nContact No : +92 312 8619011\nWebsite : cple.pk";
        }
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $raw))));
    }

    /** data: URI of the letter pad — the uploaded one, else the bundled CPLE pad. */
    public function letterheadUri(): ?string {
        if ($this->letterhead_data) {
            return 'data:' . ($this->letterhead_data_mime ?: 'image/jpeg') . ';base64,' . $this->letterhead_data;
        }
        $f = public_path('letterheads/cple-letterhead.jpg');
        return is_file($f) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($f)) : null;
    }

    public static function getSettings(): self {
        self::ensureColumns();
        return self::firstOrCreate([], [
            'company_name'=>'Speedaf Logistics (Pvt) Ltd.',
            'company_tagline'=>'Delivering Trust, On Time, Every Time!',
            'invoice_prefix'=>'INV', 'invoice_current_number'=>1001,
            'primary_color'=>'#FF6A00', 'secondary_color'=>'#0F172A',
            'font_family'=>'Inter', 'font_size'=>14,
            'show_company_logo'=>true, 'show_company_address'=>true, 'show_contact_information'=>true,
            'show_terms_conditions'=>true, 'show_payment_qr_code'=>false, 'show_authorized_signature'=>true, 'show_ntn_strn'=>false,
        ]);
    }

    public static function ensureColumns(): void {
        try {
            if (!\App\Support\SchemaGuard::hasColumn('invoice_settings', 'payment_notice')) {
                Schema::table('invoice_settings', function ($table) {
                    $table->text('payment_notice')->nullable();
                });
            }
            if (!\App\Support\SchemaGuard::hasColumn('invoice_settings', 'header_details')) {
                Schema::table('invoice_settings', function ($table) {
                    $table->text('header_details')->nullable();
                });
            }
            if (!\App\Support\SchemaGuard::hasColumn('invoice_settings', 'letterhead_path')) {
                Schema::table('invoice_settings', function ($table) {
                    $table->boolean('letterhead_enabled')->default(false);
                    $table->string('letterhead_path')->nullable();
                    $table->unsignedSmallInteger('letterhead_margin_top')->default(45);
                    $table->unsignedSmallInteger('letterhead_margin_bottom')->default(25);
                    $table->unsignedSmallInteger('letterhead_margin_x')->default(12);
                });
            }
            // Uploaded files (letterhead, logo) are stored on local disk under storage/app/public,
            // which on this host is NOT a persistent volume — it gets wiped on every deploy/restart,
            // silently losing anything the user uploaded. Storing the image as base64 directly in
            // the database instead means it survives exactly as reliably as the rest of the data.
            // The disk path columns are kept for backward compatibility / as a first try only.
            if (!\App\Support\SchemaGuard::hasColumn('invoice_settings', 'letterhead_data')) {
                Schema::table('invoice_settings', function ($table) {
                    $table->longText('letterhead_data')->nullable();
                    $table->string('letterhead_data_mime', 30)->nullable();
                });
            }
            if (!\App\Support\SchemaGuard::hasColumn('invoice_settings', 'logo_data')) {
                Schema::table('invoice_settings', function ($table) {
                    $table->longText('logo_data')->nullable();
                    $table->string('logo_data_mime', 30)->nullable();
                });
            }
            if (!\App\Support\SchemaGuard::hasColumn('invoice_settings', 'state_province')) {
                Schema::table('invoice_settings', function ($table) {
                    $table->string('state_province')->nullable();
                    $table->string('postal_code', 20)->nullable();
                    $table->string('business_type', 50)->nullable();
                    $table->string('incorporation_number')->nullable();
                    $table->date('incorporation_date')->nullable();
                    $table->boolean('fbr_registered')->default(false);
                    $table->string('contact_person')->nullable();
                    $table->string('contact_phone', 30)->nullable();
                    $table->string('contact_email')->nullable();
                    $table->string('font_family', 40)->default('Inter');
                    $table->unsignedTinyInteger('font_size')->default(14);
                    $table->boolean('show_company_logo')->default(true);
                    $table->boolean('show_company_address')->default(true);
                    $table->boolean('show_contact_information')->default(true);
                    $table->boolean('show_terms_conditions')->default(true);
                    $table->boolean('show_payment_qr_code')->default(false);
                    $table->boolean('show_authorized_signature')->default(true);
                    $table->boolean('show_ntn_strn')->default(false);
                });
            }
        } catch (\Throwable $e) {}
    }
}
