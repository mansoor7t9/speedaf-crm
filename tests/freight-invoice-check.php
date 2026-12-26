<?php

use App\Models\{Order,InvoiceSetting};
use App\Support\FreightInvoice;
use Dompdf\Dompdf;

token_get_all(file_get_contents(app_path('Http/Controllers/OrderInvoiceController.php')), TOKEN_PARSE);
if (FreightInvoice::words(116566) !== 'Rupees One Lakh Sixteen Thousand Five Hundred Sixty-Six Only'
    || FreightInvoice::words(106800) !== 'Rupees One Lakh Six Thousand Eight Hundred Only') {
    throw new RuntimeException('Freight amount wording failed');
}
$s = (new InvoiceSetting)->forceFill(['bank_name'=>'Sample Bank','account_title'=>'Sample company',
    'account_number'=>'000000','iban'=>'TEST00000000000000000000']);
foreach ([false,true] as $isSea) {
    $o = (new Order)->forceFill(['shipment_type'=>$isSea?'sea':'air','order_number'=>'PK100','container_code'=>'CON123']);
    $o->setRelation('assignedTo',(object)['name'=>'Sales rep']);
    $o->setRelation('items',collect());
    $amount = $isSea ? 116566.0 : 106800.0;
    $rate = $isSea ? 0 : 8000;
    $html = view('invoices.order_pdf',compact('s','o','isSea','amount','rate')+[
        'customer'=>(object)['name'=>'Example','company_name'=>'Demo','mobile'=>'000000'],
        'invoiceDate'=>now(),'paidAmount'=>$isSea?$amount:0,'due'=>$isSea?0:$amount,'paid'=>$isSea,
        'rows'=>FreightInvoice::rows($o,$amount,$rate),'invNo'=>'INV-PK100','logo'=>$s->logoUri(),'logoW'=>75,
        'headerLines'=>$s->headerLines(),'inbound'=>now(),'statusLabel'=>'In transit','mark'=>'TEST','pkTracking'=>'PK123',
        'trackings'=>collect([['type'=>'China','no'=>'YT1234567890123']]),'goods'=>'Test product',
        'gw'=>$isSea?223:13.35,'ctns'=>1,'cbm'=>1.18,'cw'=>13.35,'unitLabel'=>'All In','unit'=>$isSea?'all_in':'kg'
    ])->render();
    foreach ([$isSea?'SEA FREIGHT INVOICE':'AIR FREIGHT INVOICE',$isSea?'CON123':'PK123',
        $isSea?'>PAID<':'>UNPAID<',number_format($amount),'Sample Bank'] as $expected) {
        if (!str_contains($html,$expected)) throw new RuntimeException('Freight invoice field missing: '.$expected);
    }
    $pdf = new Dompdf();
    $pdf->loadHtml($html,'UTF-8');
    $pdf->setPaper('A4');
    $pdf->render();
    if ($pdf->getCanvas()->get_page_count() !== 1 || !str_starts_with($pdf->output(),'%PDF-')) {
        throw new RuntimeException('Expected one A4 invoice page');
    }
    echo ($isSea?'Sea':'Air')." freight invoice PDF passed\n";
}
