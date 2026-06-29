<?php
namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

class ExportController extends Controller
{
    private function getAirOrders(Request $request)
    {
        $user  = auth()->user();
        $query = Order::with(['customer','items','assignedTo','createdBy'])
            ->where('shipment_type','air')
            ->when($user->isSales(), fn($q) =>
                $q->where(fn($q2) => $q2->where('assigned_to',$user->id)->orWhere('created_by',$user->id))
            );

        if ($s = $request->get('status'))      $query->where('status',$s);
        if ($s = $request->get('search'))      $query->where(fn($q) => $q->where('order_number','LIKE',"%$s%")->orWhereHas('customer',fn($q2)=>$q2->where('name','LIKE',"%$s%")));
        if ($s = $request->get('date_from'))   $query->whereDate('created_at','>=',$s);
        if ($s = $request->get('date_to'))     $query->whereDate('created_at','<=',$s);
        if ($s = $request->get('employee_id')) $query->where(fn($q)=>$q->where('assigned_to',$s)->orWhere('created_by',$s));

        return $query->latest()->get();
    }

    private function getSeaOrders(Request $request)
    {
        $user  = auth()->user();
        $query = Order::with(['customer','items','assignedTo','createdBy'])
            ->where('shipment_type','sea')
            ->when($user->isSales(), fn($q) =>
                $q->where(fn($q2) => $q2->where('assigned_to',$user->id)->orWhere('created_by',$user->id))
            );

        if ($s = $request->get('status'))           $query->where('sea_status',$s);
        if ($s = $request->get('container_number')) $query->where('container_number',$s);
        if ($s = $request->get('vessel_name'))      $query->where('vessel_name',$s);
        if ($s = $request->get('search'))           $query->where(fn($q) => $q->where('order_number','LIKE',"%$s%")->orWhereHas('customer',fn($q2)=>$q2->where('name','LIKE',"%$s%")));

        return $query->latest()->get();
    }

    // ── AIR PDF ──────────────────────────────────────
    public function airPdf(Request $request)
    {
        $orders  = $this->getAirOrders($request);
        $title   = 'By Air Orders Report';
        $status  = $request->get('status','All');
        $type    = 'air';
        $pdf     = app('dompdf.wrapper');
        $pdf->loadView('exports.orders-pdf', compact('orders','title','status','type'))
            ->setPaper('a3','landscape');
        return $pdf->download('air-orders-'.now()->format('Y-m-d').'.pdf');
    }

    // ── AIR EXCEL ────────────────────────────────────
    public function airExcel(Request $request)
    {
        $orders = $this->getAirOrders($request);
        return $this->makeExcel($orders, 'air', 'air-orders-'.now()->format('Y-m-d').'.xlsx');
    }

    // ── SEA PDF ──────────────────────────────────────
    public function seaPdf(Request $request)
    {
        $orders  = $this->getSeaOrders($request);
        $title   = 'By Sea Orders Report';
        $status  = $request->get('status','All');
        $type    = 'sea';
        $pdf     = app('dompdf.wrapper');
        $pdf->loadView('exports.orders-pdf', compact('orders','title','status','type'))
            ->setPaper('a3','landscape');
        return $pdf->download('sea-orders-'.now()->format('Y-m-d').'.pdf');
    }

    // ── SEA EXCEL ────────────────────────────────────
    public function seaExcel(Request $request)
    {
        $orders = $this->getSeaOrders($request);
        return $this->makeExcel($orders, 'sea', 'sea-orders-'.now()->format('Y-m-d').'.xlsx');
    }

    // ── EXCEL GENERATOR ──────────────────────────────
    private function makeExcel($orders, $type, $filename)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($type === 'air' ? 'Air Orders' : 'Sea Orders');

        // Headers
        if ($type === 'air') {
            $headers = ['#','Order #','Date','Customer','Company','Mobile','Sales Person','Status','Goods','CN Tracking','SPD Tracking','TCS Tracking','Weight (kg)','Sell/kg','Cost/kg','Freight (PKR)','Total (PKR)','Profit (PKR)','Inbound Date','Payment'];
        } else {
            $headers = ['#','Order #','Date','Customer','Company','Mobile','Sales Person','Status','Goods','CN Tracking','Container #','Vessel','CBM','Weight (kg)','Sell/kg','Cost/kg','Freight (PKR)','Total (PKR)','Profit (PKR)','Inbound Date','ETA','Payment'];
        }

        // Header style
        $headerStyle = [
            'font' => ['bold'=>true,'color'=>['argb'=>'FFFFFFFF'],'size'=>10],
            'fill' => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['argb'=>'FFFF8300']],
            'alignment' => ['horizontal'=>Alignment::HORIZONTAL_CENTER,'vertical'=>Alignment::VERTICAL_CENTER,'wrapText'=>true],
            'borders' => ['allBorders'=>['borderStyle'=>Border::BORDER_THIN,'color'=>['argb'=>'FFFFD09B']]],
        ];

        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col.'1', $header);
            $sheet->getStyle($col.'1')->applyFromArray($headerStyle);
            $sheet->getColumnDimension($col)->setAutoSize(true);
            $col++;
        }
        $sheet->getRowDimension(1)->setRowHeight(30);

        // Data rows
        $row = 2;
        foreach ($orders as $i => $order) {
            $goods    = $order->items->pluck('product_name')->implode(', ');
            $cn       = $order->items->pluck('china_tracking_number')->filter()->implode(', ');
            $status   = $type === 'air' ? $order->status_label : ucwords(str_replace('_',' ',$order->sea_status ?? 'pending'));
            $isPaid   = $order->payment_received ? 'Yes' : 'No';
            $inbound  = $order->inbound_date ? \Carbon\Carbon::parse($order->inbound_date)->format('d M Y') : '';

            if ($type === 'air') {
                $data = [
                    $i+1,
                    $order->order_number,
                    $order->created_at->format('d M Y'),
                    $order->customer->name ?? '',
                    $order->customer->company_name ?? '',
                    $order->customer->mobile ?? '',
                    $order->assignedTo?->name ?? '',
                    $status,
                    $goods,
                    $cn,
                    $order->speedaf_tracking_number ?? '',
                    $order->tcs_tracking_number ?? '',
                    $order->total_weight_kg ?? 0,
                    $order->selling_price_per_kg ?? $order->rate_per_kg ?? 0,
                    $order->cost_price_per_kg ?? 0,
                    $order->freight_amount ?? 0,
                    $order->total_amount ?? 0,
                    $order->profit_amount ?? 0,
                    $inbound,
                    $isPaid,
                ];
            } else {
                $eta = $order->eta_date ? \Carbon\Carbon::parse($order->eta_date)->format('d M Y') : '';
                $data = [
                    $i+1,
                    $order->order_number,
                    $order->created_at->format('d M Y'),
                    $order->customer->name ?? '',
                    $order->customer->company_name ?? '',
                    $order->customer->mobile ?? '',
                    $order->assignedTo?->name ?? '',
                    $status,
                    $goods,
                    $cn,
                    $order->container_number ?? '',
                    $order->vessel_name ?? '',
                    $order->total_cbm ?? 0,
                    $order->total_weight_kg ?? 0,
                    $order->selling_price_per_kg ?? $order->rate_per_kg ?? 0,
                    $order->cost_price_per_kg ?? 0,
                    $order->freight_amount ?? 0,
                    $order->total_amount ?? 0,
                    $order->profit_amount ?? 0,
                    $inbound,
                    $eta,
                    $isPaid,
                ];
            }

            $col = 'A';
            foreach ($data as $value) {
                $sheet->setCellValue($col.$row, $value);
                $col++;
            }

            // Alternate row color
            $bgColor = $row % 2 === 0 ? 'FFFFF7ED' : 'FFFFFFFF';
            $lastCol = chr(ord('A') + count($data) - 1);
            $sheet->getStyle('A'.$row.':'.$lastCol.$row)->applyFromArray([
                'fill' => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['argb'=>$bgColor]],
                'borders' => ['allBorders'=>['borderStyle'=>Border::BORDER_THIN,'color'=>['argb'=>'FFE2E8F0']]],
                'alignment' => ['vertical'=>Alignment::VERTICAL_CENTER],
            ]);

            $row++;
        }

        // Auto size all columns
        foreach (range('A', chr(ord('A') + count($headers) - 1)) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Total row
        $sheet->setCellValue('A'.$row, 'TOTAL');
        $sheet->getStyle('A'.$row)->applyFromArray([
            'font' => ['bold'=>true],
            'fill' => ['fillType'=>Fill::FILL_SOLID,'startColor'=>['argb'=>'FFFF8300']],
            'font' => ['bold'=>true,'color'=>['argb'=>'FFFFFFFF']],
        ]);

        $writer = new Xlsx($spreadsheet);
        $tmpFile = tempnam(sys_get_temp_dir(), 'export');
        $writer->save($tmpFile);

        return response()->download($tmpFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
