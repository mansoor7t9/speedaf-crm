<?php
namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;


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
        if ($s = $request->get('customer_id')) $query->where('customer_id',$s);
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
        if ($s = $request->get('customer_id'))      $query->where('customer_id',$s);
        if ($s = $request->get('container_number')) $query->where('container_number',$s);
        if ($s = $request->get('vessel_name'))      $query->where('vessel_name',$s);
        if ($s = $request->get('employee_id'))      $query->where(fn($q)=>$q->where('assigned_to',$s)->orWhere('created_by',$s));

        return $query->latest()->get();
    }

    // ── AIR PDF ──────────────────────────────────────
    // ── COMPLAINTS EXPORT ────────────────────────────
    private function getComplaints(Request $request)
    {
        $query = \App\Models\Complaint::with(['assignedTo','createdBy','branch']);

        if ($s = $request->get('status'))          $query->where('status', $s);
        if ($t = $request->get('complaint_type'))  $query->where('complaint_type', $t);
        if ($a = $request->get('assigned_to'))     $query->where('assigned_to', $a);
        if ($f = $request->get('date_from'))       $query->whereDate('created_at','>=',$f);
        if ($t = $request->get('date_to'))         $query->whereDate('created_at','<=',$t);

        return $query->latest()->get();
    }

    public function complaintsPdf(Request $request)
    {
        $complaints = $this->getComplaints($request);
        $status     = $request->get('status','All');
        $pdf        = app('dompdf.wrapper');
        $pdf->loadView('exports.complaints-pdf', compact('complaints','status'))
            ->setPaper('a3','landscape');
        return $pdf->download('complaints-'.now()->format('Y-m-d').'.pdf');
    }

    public function complaintsExcel(Request $request)
    {
        $complaints = $this->getComplaints($request);
        $filename   = 'complaints-'.now()->format('Y-m-d').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = function() use ($complaints) {
            $file = fopen('php://output', 'w');
            fputs($file, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($file, ['#','Date','Customer','Mobile','WhatsApp','Tracking #','Type','Platform','Branch','Issue','Assigned To','Status','Resolution Notes','Days Open']);

            foreach ($complaints as $i => $c) {
                fputcsv($file, [
                    $i+1,
                    $c->created_at->format('d M Y'),
                    $c->customer_name,
                    $c->mobile,
                    $c->whatsapp ?? '',
                    $c->tracking_number ?? '',
                    $c->complaint_type_label,
                    $c->platform_name ?? '',
                    $c->branch->name ?? '',
                    $c->issue_description,
                    $c->assignedTo->name ?? 'Unassigned',
                    $c->status_label,
                    $c->resolution_notes ?? '',
                    $c->days_received,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ── QUERIES EXPORT ────────────────────────────
    private function getQueries(Request $request, $type)
    {
        $user  = auth()->user();
        $query = \App\Models\Query::with(['assignedTo','createdBy'])->where('type', $type);

        if (!$user->seesAllBranches()) $query->where('branch_id', $user->branch_id);
        if ($user->isSales()) $query->where('assigned_to', $user->id);

        if ($s = $request->get('status'))       $query->where('status', $s);
        if ($a = $request->get('assigned_to'))  $query->where('assigned_to', $a);
        if ($f = $request->get('date_from'))    $query->whereDate('created_at','>=',$f);
        if ($t = $request->get('date_to'))      $query->whereDate('created_at','<=',$t);

        return $query->latest()->get();
    }

    public function queriesPdf(Request $request, $type)
    {
        $queries = $this->getQueries($request, $type);
        $status  = $request->get('status','All');
        $pdf     = app('dompdf.wrapper');
        $pdf->loadView('exports.queries-pdf', compact('queries','status','type'))
            ->setPaper('a3','landscape');
        return $pdf->download('queries-'.$type.'-'.now()->format('Y-m-d').'.pdf');
    }

    public function queriesExcel(Request $request, $type)
    {
        $queries  = $this->getQueries($request, $type);
        $filename = 'queries-'.$type.'-'.now()->format('Y-m-d').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = function() use ($queries) {
            $file = fopen('php://output', 'w');
            fputs($file, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($file, ['#','Date','Customer','Mobile','City','Company','Email','Source','Message','Expected Weight','Expected CBM','First Time','Assigned To','Status','Costing Rate','Given Rate','Days Received']);

            foreach ($queries as $i => $q) {
                fputcsv($file, [
                    $i+1,
                    $q->created_at->format('d M Y'),
                    $q->customer_name,
                    $q->mobile,
                    $q->city ?? '',
                    $q->company_name ?? '',
                    $q->email ?? '',
                    $q->source_label,
                    $q->message ?? '',
                    $q->expected_weight_range ?: ($q->expected_weight ?? ''),
                    $q->expected_cbm ?? '',
                    $q->is_first_time ? 'Yes' : 'No',
                    $q->assignedTo->name ?? 'Unassigned',
                    $q->status_label,
                    $q->costing_rate ?? '',
                    $q->given_rate ?? '',
                    $q->days_received,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function airPdf(Request $request)
    {
        $orders          = $this->getAirOrders($request);
        $title           = 'By Air Orders Report';
        $status          = $request->get('status','All');
        $type            = 'air';
        $includeCost     = $request->get('include_cost','1') === '1';
        $includeProfit   = $request->get('include_profit','1') === '1';
        $customerName    = $request->get('customer_id') ? \App\Models\Customer::find($request->get('customer_id'))?->name : null;
        $employeeName    = $request->get('employee_id') ? \App\Models\User::find($request->get('employee_id'))?->name : null;
        $containerNumber = null;
        $pdf             = app('dompdf.wrapper');
        $pdf->loadView('exports.orders-pdf', compact('orders','title','status','type','includeCost','includeProfit','customerName','employeeName','containerNumber'))
            ->setPaper('a3','landscape');
        return $pdf->download('air-orders-'.now()->format('Y-m-d').'.pdf');
    }

    // ── AIR EXCEL ────────────────────────────────────
    public function airExcel(Request $request)
    {
        $orders = $this->getAirOrders($request);
        $includeCost   = $request->get('include_cost','1') === '1';
        $includeProfit = $request->get('include_profit','1') === '1';
        return $this->makeExcel($orders, 'air', 'air-orders-'.now()->format('Y-m-d').'.xlsx', $includeCost, $includeProfit);
    }

    public function seaPdf(Request $request)
    {
        $orders          = $this->getSeaOrders($request);
        $title           = 'By Sea Orders Report';
        $status          = $request->get('status','All');
        $type            = 'sea';
        $includeCost     = $request->get('include_cost','1') === '1';
        $includeProfit   = $request->get('include_profit','1') === '1';
        $customerName    = $request->get('customer_id') ? \App\Models\Customer::find($request->get('customer_id'))?->name : null;
        $employeeName    = $request->get('employee_id') ? \App\Models\User::find($request->get('employee_id'))?->name : null;
        $containerNumber = $request->get('container_number');
        $pdf             = app('dompdf.wrapper');
        $pdf->loadView('exports.orders-pdf', compact('orders','title','status','type','includeCost','includeProfit','customerName','employeeName','containerNumber'))
            ->setPaper('a3','landscape');
        return $pdf->download('sea-orders-'.now()->format('Y-m-d').'.pdf');
    }

    // ── SEA EXCEL ────────────────────────────────────
    public function seaExcel(Request $request)
    {
        $orders = $this->getSeaOrders($request);
        $includeCost   = $request->get('include_cost','1') === '1';
        $includeProfit = $request->get('include_profit','1') === '1';
        return $this->makeExcel($orders, 'sea', 'sea-orders-'.now()->format('Y-m-d').'.xlsx', $includeCost, $includeProfit);
    }

    // ── CONTAINERS EXPORT (one or more selected containers) ──
    private function getContainerOrders(array $containerNumbers)
    {
        $user = auth()->user();
        return Order::with(['customer','items','assignedTo','createdBy'])
            ->where('shipment_type','sea')
            ->whereIn('container_number', $containerNumbers)
            ->when($user->isSales(), fn($q) =>
                $q->where(fn($q2) => $q2->where('assigned_to',$user->id)->orWhere('created_by',$user->id))
            )
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->latest()->get();
    }

    public function containersPdf(Request $request)
    {
        $numbers = array_filter((array) $request->get('container_numbers', []));
        if (empty($numbers)) abort(400, 'No containers selected.');

        $orders          = $this->getContainerOrders($numbers);
        $title           = 'Containers Export Report';
        $status          = 'All';
        $type            = 'sea';
        $includeCost     = true;
        $includeProfit   = true;
        $customerName    = null;
        $employeeName    = null;
        $containerNumber = count($numbers) === 1 ? $numbers[0] : (count($numbers).' containers selected');
        $pdf             = app('dompdf.wrapper');
        $pdf->loadView('exports.orders-pdf', compact('orders','title','status','type','includeCost','includeProfit','customerName','employeeName','containerNumber'))
            ->setPaper('a3','landscape');
        return $pdf->download('containers-export-'.now()->format('Y-m-d').'.pdf');
    }

    public function containersExcel(Request $request)
    {
        $numbers = array_filter((array) $request->get('container_numbers', []));
        if (empty($numbers)) abort(400, 'No containers selected.');

        $orders = $this->getContainerOrders($numbers);
        return $this->makeExcel($orders, 'sea', 'containers-export-'.now()->format('Y-m-d').'.xlsx');
    }

    // ── CSV GENERATOR ──────────────────────────────────────
    private function makeExcel($orders, $type, $filename, $includeCost = true, $includeProfit = true)
    {
        $filename = str_replace('.xlsx', '.csv', $filename);
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = function() use ($orders, $type, $includeCost, $includeProfit) {
            $file = fopen('php://output', 'w');
            // BOM for Excel UTF-8
            fputs($file, chr(0xEF).chr(0xBB).chr(0xBF));

            if ($type === 'air') {
                $headers = ['#','Order #','Date','Customer','Company','Mobile','City','Sales Person','Status','Goods','CN Tracking','SPD Tracking','TCS Tracking','Weight (kg)'];
                if ($includeCost) $headers = array_merge($headers, ['Sell/kg','Cost/kg']);
                $headers[] = 'Freight (PKR)';
                $headers[] = 'Total (PKR)';
                if ($includeProfit) $headers[] = 'Profit (PKR)';
                $headers[] = 'Inbound Date';
                $headers[] = 'Paid';
                fputcsv($file, $headers);

                foreach ($orders as $i => $order) {
                    $row = [
                        $i+1,
                        $order->order_number,
                        $order->created_at->format('d M Y'),
                        $order->customer->name ?? '',
                        $order->customer->company_name ?? '',
                        $order->customer->mobile ?? '',
                        $order->customer->city ?? '',
                        $order->assignedTo?->name ?? '',
                        $order->status_label,
                        $order->items->pluck('product_name')->implode(', '),
                        $order->items->pluck('china_tracking_number')->filter()->implode(', '),
                        $order->speedaf_tracking_number ?? '',
                        $order->tcs_tracking_number ?? '',
                        $order->total_weight_kg ?? 0,
                    ];
                    if ($includeCost) {
                        $row[] = $order->selling_price_per_kg ?? $order->rate_per_kg ?? 0;
                        $row[] = $order->cost_price_per_kg ?? 0;
                    }
                    $row[] = $order->freight_amount ?? 0;
                    $row[] = $order->total_amount ?? 0;
                    if ($includeProfit) $row[] = $order->profit_amount ?? 0;
                    $row[] = $order->inbound_date ? \Carbon\Carbon::parse($order->inbound_date)->format('d M Y') : '';
                    $row[] = $order->payment_received ? 'Yes' : 'No';
                    fputcsv($file, $row);
                }
            } else {
                $headers = ['#','Order #','Date','Customer','Company','Mobile','City','Sales Person','Status','Goods','CN Tracking','Container #','Vessel','CBM','Weight (kg)'];
                if ($includeCost) $headers = array_merge($headers, ['Sell/kg','Cost/kg']);
                $headers[] = 'Freight (PKR)';
                $headers[] = 'Total (PKR)';
                if ($includeProfit) $headers[] = 'Profit (PKR)';
                $headers[] = 'Inbound Date';
                $headers[] = 'ETA';
                $headers[] = 'Paid';
                fputcsv($file, $headers);

                foreach ($orders as $i => $order) {
                    $row = [
                        $i+1,
                        $order->order_number,
                        $order->created_at->format('d M Y'),
                        $order->customer->name ?? '',
                        $order->customer->company_name ?? '',
                        $order->customer->mobile ?? '',
                        $order->customer->city ?? '',
                        $order->assignedTo?->name ?? '',
                        ucwords(str_replace('_',' ',$order->sea_status ?? 'pending')),
                        $order->items->pluck('product_name')->implode(', '),
                        $order->items->pluck('china_tracking_number')->filter()->implode(', '),
                        $order->container_number ?? '',
                        $order->vessel_name ?? '',
                        $order->total_cbm ?? 0,
                        $order->total_weight_kg ?? 0,
                    ];
                    if ($includeCost) {
                        $row[] = $order->selling_price_per_kg ?? $order->rate_per_kg ?? 0;
                        $row[] = $order->cost_price_per_kg ?? 0;
                    }
                    $row[] = $order->freight_amount ?? 0;
                    $row[] = $order->total_amount ?? 0;
                    if ($includeProfit) $row[] = $order->profit_amount ?? 0;
                    $row[] = $order->inbound_date ? \Carbon\Carbon::parse($order->inbound_date)->format('d M Y') : '';
                    $row[] = $order->eta_date ? \Carbon\Carbon::parse($order->eta_date)->format('d M Y') : '';
                    $row[] = $order->payment_received ? 'Yes' : 'No';
                    fputcsv($file, $row);
                }
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}