<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Quotation;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $customerQ = $user->isAdmin() ? Customer::query() : Customer::where('assigned_to', $user->id);
        $inquiryQ  = $user->isAdmin() ? Inquiry::query()  : Inquiry::where('assigned_to', $user->id);
        $shipmentQ = $user->isAdmin() ? Shipment::query() : Shipment::where('assigned_to', $user->id);

        $stats = [
            'total_customers'  => (clone $customerQ)->count(),
            'total_inquiries'  => (clone $inquiryQ)->count(),
            'total_quotations' => Quotation::when(!$user->isAdmin(), fn($q) => $q->where('created_by', $user->id))->count(),
            'total_shipments'  => (clone $shipmentQ)->count(),
            'air_shipments'    => (clone $shipmentQ)->where('shipment_type', 'air')->count(),
            'sea_shipments'    => (clone $shipmentQ)->where('shipment_type', 'sea')->count(),
            'active_shipments' => (clone $shipmentQ)->whereNotIn('status', ['delivered', 'cancelled'])->count(),
            'new_leads'        => (clone $inquiryQ)->where('status', 'new_lead')->count(),
            'confirmed'        => (clone $inquiryQ)->where('status', 'confirmed')->count(),
            'lost'             => (clone $inquiryQ)->where('status', 'lost')->count(),
            'todays_followups' => (clone $inquiryQ)->where('follow_up_date', today())->whereNotIn('status', ['confirmed', 'lost'])->count(),
        ];

        $monthlyShipments = Shipment::select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('YEAR(created_at) as year'),
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN shipment_type='air' THEN 1 ELSE 0 END) as air"),
                DB::raw("SUM(CASE WHEN shipment_type='sea' THEN 1 ELSE 0 END) as sea")
            )
            ->where('created_at', '>=', now()->subMonths(6))
            ->groupBy('year', 'month')
            ->orderBy('year')->orderBy('month')
            ->get();

        $inquiryStats = Inquiry::select('status', DB::raw('COUNT(*) as count'))
            ->when(!$user->isAdmin(), fn($q) => $q->where('assigned_to', $user->id))
            ->groupBy('status')->get()->keyBy('status');

        $recentCustomers = Customer::with('createdBy')
            ->when(!$user->isAdmin(), fn($q) => $q->where('assigned_to', $user->id))
            ->latest()->limit(5)->get();

        $recentShipments = Shipment::with('customer')
            ->when(!$user->isAdmin(), fn($q) => $q->where('assigned_to', $user->id))
            ->latest()->limit(5)->get();

        $todayFollowUps = Inquiry::with('customer')
            ->when(!$user->isAdmin(), fn($q) => $q->where('assigned_to', $user->id))
            ->where('follow_up_date', today())
            ->whereNotIn('status', ['confirmed', 'lost'])
            ->limit(10)->get();

        $unreadNotifications = $user->unreadNotifications()->latest()->limit(5)->get();
        $unread = $user->unreadNotifications()->count();

        return view('dashboard.index', compact(
            'stats', 'monthlyShipments', 'inquiryStats',
            'recentCustomers', 'recentShipments', 'todayFollowUps',
            'unreadNotifications', 'unread'
        ));
    }
}
