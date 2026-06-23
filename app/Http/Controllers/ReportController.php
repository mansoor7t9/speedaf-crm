<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Quotation;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Setting;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    public function index()
    {
        return view('reports.index');
    }

    private function buildReport($from, $to): array
    {
        $toEnd = \Carbon\Carbon::parse($to)->endOfDay();
        return [
            'new_customers'  => Customer::whereBetween('created_at', [$from, $toEnd])->count(),
            'new_inquiries'  => Inquiry::whereBetween('created_at', [$from, $toEnd])->count(),
            'new_quotations' => Quotation::whereBetween('created_at', [$from, $toEnd])->count(),
            'new_shipments'  => Shipment::whereBetween('created_at', [$from, $toEnd])->count(),
            'confirmed'      => Inquiry::whereBetween('created_at', [$from, $toEnd])->where('status', 'confirmed')->count(),
            'lost'           => Inquiry::whereBetween('created_at', [$from, $toEnd])->where('status', 'lost')->count(),
            'air_shipments'  => Shipment::whereBetween('created_at', [$from, $toEnd])->where('shipment_type', 'air')->count(),
            'sea_shipments'  => Shipment::whereBetween('created_at', [$from, $toEnd])->where('shipment_type', 'sea')->count(),
            'delivered'      => Shipment::whereBetween('created_at', [$from, $toEnd])->where('status', 'delivered')->count(),
            'revenue'        => Shipment::whereBetween('created_at', [$from, $toEnd])->sum('total_cost'),
            'from'           => $from,
            'to'             => $to,
        ];
    }

    public function daily()
    {
        $data = $this->buildReport(today(), today());
        return view('reports.report', $data + ['title' => 'Daily Report', 'period' => 'daily']);
    }

    public function weekly()
    {
        $data = $this->buildReport(now()->startOfWeek(), now()->endOfWeek());
        return view('reports.report', $data + ['title' => 'Weekly Report', 'period' => 'weekly']);
    }

    public function monthly(Request $request)
    {
        $month = $request->get('month', now()->format('Y-m'));
        $from  = \Carbon\Carbon::parse($month . '-01')->startOfMonth();
        $to    = \Carbon\Carbon::parse($month . '-01')->endOfMonth();
        $data  = $this->buildReport($from, $to);
        return view('reports.report', $data + ['title' => 'Monthly Report', 'period' => 'monthly', 'month' => $month]);
    }

    public function employee()
    {
        $employees = User::where('role', 'employee')->get()->map(function ($emp) {
            $inq = $emp->inquiries;
            return [
                'name'       => $emp->name,
                'email'      => $emp->email,
                'customers'  => $emp->customers()->count(),
                'inquiries'  => $inq->count(),
                'confirmed'  => $inq->where('status', 'confirmed')->count(),
                'lost'       => $inq->where('status', 'lost')->count(),
                'shipments'  => Shipment::where('assigned_to', $emp->id)->count(),
                'conversion' => $inq->count() > 0 ? round($inq->where('status', 'confirmed')->count() / $inq->count() * 100, 1) : 0,
            ];
        });
        return view('reports.employee', compact('employees'));
    }

    public function exportPdf(Request $request)
    {
        $period = $request->get('period', 'monthly');
        $from   = match ($period) {
            'daily'  => today(),
            'weekly' => now()->startOfWeek(),
            default  => now()->startOfMonth(),
        };
        $to      = match ($period) {
            'daily'  => today(),
            'weekly' => now()->endOfWeek(),
            default  => now()->endOfMonth(),
        };
        $data    = $this->buildReport($from, $to);
        $company = Setting::pluck('value', 'key');
        $pdf     = Pdf::loadView('reports.pdf', compact('data', 'company', 'period'));
        return $pdf->download("Report-{$period}-" . now()->format('Y-m-d') . ".pdf");
    }
}
