<?php
namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Country;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class BranchController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // Non-HQ users only see their own branch - redirect straight to its detail page
        if (!$user->isHQ()) {
            if ($user->branch_id) {
                return redirect()->route('branches.show', $user->branch_id);
            }
            abort(403, 'No branch assigned to your account.');
        }

        $branches = Branch::with(['country','users'])
            ->withCount(['users','orders','customers'])
            ->latest()
            ->get();

        $countries = Country::where('status','active')->get();

        return view('branches.index', compact('branches','countries'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->isHQ(), 403, 'Only HQ can create new sites.');

        $request->validate([
            'country_id'    => 'required|exists:countries,id',
            'type'          => 'required|in:branch,finance,customer_service',
            'name'          => 'required|string|max:100',
            'city'          => 'nullable|string|max:100',
            'code'          => 'required|string|max:20|unique:branches,code',
            'admin_name'    => 'required|string|max:100',
            'admin_email'   => 'required|email|unique:users,email',
            'admin_password'=> 'required|string|min:6',
            'address'       => 'nullable|string',
            'ownership_type'=> 'nullable|in:company,franchise',
            'manager_name'  => 'nullable|string|max:150',
        ]);

        $branch = Branch::create([
            'country_id'     => $request->country_id,
            'type'           => $request->type,
            'name'           => $request->name,
            'city'           => $request->city ?: ($request->type === 'branch' ? null : ucwords(str_replace('_',' ',$request->type))),
            'code'           => strtoupper($request->code),
            'status'         => 'active',
            'created_by'     => auth()->id(),
            'address'        => $request->address,
            'ownership_type' => $request->ownership_type ?? 'company',
            'manager_name'   => $request->manager_name,
        ]);

        // Create branch admin account
        User::create([
            'name'       => $request->admin_name,
            'email'      => $request->admin_email,
            'password'   => \Hash::make($request->admin_password),
            'role'       => 'admin',
            'branch_id'  => $branch->id,
            'country_id' => $request->country_id,
            'status'     => 'active',
        ]);

        return redirect()->route('branches.index')->with('success','Branch created! Admin account ready to login.');
    }

    public function show(Request $request, Branch $branch)
    {
        $user = auth()->user();
        abort_unless($user->isHQ() || $user->branch_id === $branch->id, 403, 'You can only view your own site.');

        $branch->load(['country']);

        $dateFrom = $request->get('date_from');
        $dateTo   = $request->get('date_to');

        $airBase = \App\Models\Order::where('branch_id', $branch->id)->where('shipment_type','air')
            ->when($dateFrom, fn($q) => $q->whereDate('created_at','>=',$dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('created_at','<=',$dateTo));
        $seaBase = \App\Models\Order::where('branch_id', $branch->id)->where('shipment_type','sea')
            ->when($dateFrom, fn($q) => $q->whereDate('created_at','>=',$dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('created_at','<=',$dateTo));

        $totalExpenses = \App\Models\Expense::where('branch_id', $branch->id)->where('status','approved')
            ->when($dateFrom, fn($q) => $q->whereDate('expense_date','>=',$dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('expense_date','<=',$dateTo))
            ->sum('amount');

        $stats = [
            'customers'     => \App\Models\Customer::where('branch_id', $branch->id)->count(),
            'employees'     => \App\Models\User::where('branch_id', $branch->id)->count(),
            'air_orders'    => (clone $airBase)->count(),
            'air_revenue'   => (clone $airBase)->sum('total_amount'),
            'air_profit'    => (clone $airBase)->sum('profit_amount'),
            'air_loss'      => (clone $airBase)->sum('loss_amount'),
            'sea_orders'    => (clone $seaBase)->count(),
            'sea_revenue'   => (clone $seaBase)->sum('total_amount'),
            'sea_profit'    => (clone $seaBase)->sum('profit_amount'),
            'sea_loss'      => (clone $seaBase)->sum('loss_amount'),
            'total_expenses'=> $totalExpenses,
        ];
        $stats['total_orders']   = $stats['air_orders'] + $stats['sea_orders'];
        $stats['total_revenue']  = $stats['air_revenue'] + $stats['sea_revenue'];
        $stats['total_profit']   = ($stats['air_profit'] + $stats['sea_profit']) - ($stats['air_loss'] + $stats['sea_loss']);
        $stats['net_profit']     = $stats['total_profit'] - $totalExpenses;

        $recentAirOrders = \App\Models\Order::with(['customer','assignedTo','items'])
            ->where('branch_id', $branch->id)->where('shipment_type','air')
            ->latest()->limit(10)->get();

        $recentSeaOrders = \App\Models\Order::with(['customer','assignedTo','items'])
            ->where('branch_id', $branch->id)->where('shipment_type','sea')
            ->latest()->limit(10)->get();

        $employees = \App\Models\User::where('branch_id', $branch->id)
            ->whereNotIn('role', ['super_admin'])
            ->orderBy('role')->orderBy('name')->get()
            ->groupBy(function($e) {
                if (str_contains($e->role, 'sales')) return 'Sales';
                if (str_contains($e->role, 'operations')) return 'Operations';
                if ($e->role === 'costing_team') return 'Costing';
                if ($e->role === 'accounts') return 'Accounts';
                if ($e->role === 'customer_service') return 'Customer Service';
                if ($e->role === 'admin') return 'Admin';
                return 'Other';
            });

        $recentExpenses = \App\Models\Expense::with('createdBy')
            ->where('branch_id', $branch->id)
            ->when($dateFrom, fn($q) => $q->whereDate('expense_date','>=',$dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('expense_date','<=',$dateTo))
            ->latest()->limit(10)->get();

        // Customer Service site - show complaints data instead of orders
        $csStats = null;
        $recentComplaints = null;
        $csLeaderboard = collect();
        if ($branch->type === 'customer_service') {
            $complaintBase = \App\Models\Complaint::query()
                ->when($dateFrom, fn($q) => $q->whereDate('created_at','>=',$dateFrom))
                ->when($dateTo, fn($q) => $q->whereDate('created_at','<=',$dateTo));

            $csStats = ['total' => (clone $complaintBase)->count()];
            foreach (\App\Models\Complaint::$statuses as $k => $v) {
                $csStats[$k] = (clone $complaintBase)->where('status', $k)->count();
            }

            $recentComplaints = \App\Models\Complaint::with(['assignedTo','branch'])
                ->when($dateFrom, fn($q) => $q->whereDate('created_at','>=',$dateFrom))
                ->when($dateTo, fn($q) => $q->whereDate('created_at','<=',$dateTo))
                ->latest()->limit(10)->get();

            // Per-agent leaderboard
            $csAgents = \App\Models\User::where('branch_id', $branch->id)
                ->where('role', 'customer_service')->get();

            $csLeaderboard = $csAgents->map(function($agent) use ($dateFrom, $dateTo) {
                $base = \App\Models\Complaint::where('assigned_to', $agent->id)
                    ->when($dateFrom, fn($q) => $q->whereDate('created_at','>=',$dateFrom))
                    ->when($dateTo, fn($q) => $q->whereDate('created_at','<=',$dateTo));
                return [
                    'name'      => $agent->name,
                    'total'     => (clone $base)->count(),
                    'resolved'  => (clone $base)->where('status','resolved')->count(),
                    'pending'   => (clone $base)->whereIn('status',['assigned','in_conversation'])->count(),
                ];
            })->sortByDesc('total')->values();
        }

        return view('branches.show', compact('branch', 'stats', 'recentAirOrders', 'recentSeaOrders', 'employees', 'recentExpenses', 'dateFrom', 'dateTo', 'csStats', 'recentComplaints', 'csLeaderboard'));
    }

    public function exportPdf(Branch $branch)
    {
        $data = $this->getExportData($branch);
        $pdf  = app('dompdf.wrapper');
        $pdf->loadView('exports.branch-pdf', $data)->setPaper('a3','landscape');
        return $pdf->download('site-report-'.$branch->code.'-'.now()->format('Y-m-d').'.pdf');
    }

    public function exportExcel(Branch $branch)
    {
        $data     = $this->getExportData($branch);
        $filename = 'site-report-'.$branch->code.'-'.now()->format('Y-m-d').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = function() use ($data) {
            $file = fopen('php://output', 'w');
            fputs($file, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($file, ['SITE REPORT: '.$data['branch']->name]);
            fputcsv($file, ['Generated: '.now()->format('d M Y, H:i')]);
            fputcsv($file, []);

            fputcsv($file, ['SUMMARY']);
            fputcsv($file, ['Total Orders', $data['stats']['total_orders']]);
            fputcsv($file, ['Total Revenue', $data['stats']['total_revenue']]);
            fputcsv($file, ['Total Profit', $data['stats']['total_profit']]);
            fputcsv($file, ['Total Expenses', $data['stats']['total_expenses']]);
            fputcsv($file, ['Net Profit', $data['stats']['net_profit']]);
            fputcsv($file, []);

            fputcsv($file, ['AIR ORDERS']);
            fputcsv($file, ['Order #','Date','Customer','Sales Person','China Tracking','Rate/KG','Weight','Amount','Profit']);
            foreach ($data['allAirOrders'] as $o) {
                fputcsv($file, [
                    $o->order_number, $o->created_at->format('d M Y'),
                    $o->customer->name ?? 'Deleted', $o->assignedTo->name ?? '—',
                    $o->items->pluck('china_tracking_number')->filter()->implode(', '),
                    $o->rate_per_kg, $o->total_weight_kg ?? 0, $o->total_amount, $o->profit_amount ?? 0,
                ]);
            }
            fputcsv($file, []);

            fputcsv($file, ['SEA ORDERS']);
            fputcsv($file, ['Order #','Date','Customer','Sales Person','China Tracking','Rate/CBM','CBM','Amount','Profit']);
            foreach ($data['allSeaOrders'] as $o) {
                fputcsv($file, [
                    $o->order_number, $o->created_at->format('d M Y'),
                    $o->customer->name ?? 'Deleted', $o->assignedTo->name ?? '—',
                    $o->items->pluck('china_tracking_number')->filter()->implode(', '),
                    $o->rate_per_cbm, $o->total_cbm ?? 0, $o->total_amount, $o->profit_amount ?? 0,
                ]);
            }
            fputcsv($file, []);

            fputcsv($file, ['EMPLOYEES']);
            fputcsv($file, ['Name','Role','Email','Phone']);
            foreach ($data['employees'] as $e) {
                fputcsv($file, [$e->name, ucfirst(str_replace('_',' ',$e->role)), $e->email, $e->phone ?? '']);
            }
            fputcsv($file, []);

            fputcsv($file, ['EXPENSES']);
            fputcsv($file, ['Date','Category','Amount','Status','Submitted By']);
            foreach ($data['expenses'] as $ex) {
                fputcsv($file, [$ex->expense_date, $ex->category ?? $ex->type, $ex->amount, $ex->status, $ex->createdBy->name ?? '—']);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function getExportData(Branch $branch)
    {
        $airBase = \App\Models\Order::where('branch_id', $branch->id)->where('shipment_type','air');
        $seaBase = \App\Models\Order::where('branch_id', $branch->id)->where('shipment_type','sea');
        $totalExpenses = \App\Models\Expense::where('branch_id', $branch->id)->where('status','approved')->sum('amount');

        $stats = [
            'total_orders'   => (clone $airBase)->count() + (clone $seaBase)->count(),
            'total_revenue'  => (clone $airBase)->sum('total_amount') + (clone $seaBase)->sum('total_amount'),
            'total_profit'   => ((clone $airBase)->sum('profit_amount') + (clone $seaBase)->sum('profit_amount')) - ((clone $airBase)->sum('loss_amount') + (clone $seaBase)->sum('loss_amount')),
            'total_expenses' => $totalExpenses,
            'customers'      => \App\Models\Customer::where('branch_id', $branch->id)->count(),
            'employees_count'=> \App\Models\User::where('branch_id', $branch->id)->count(),
        ];
        $stats['net_profit'] = $stats['total_profit'] - $totalExpenses;

        return [
            'branch'       => $branch,
            'stats'        => $stats,
            'allAirOrders' => (clone $airBase)->with(['customer','assignedTo','items'])->latest()->get(),
            'allSeaOrders' => (clone $seaBase)->with(['customer','assignedTo','items'])->latest()->get(),
            'employees'    => \App\Models\User::where('branch_id', $branch->id)->whereNotIn('role',['super_admin'])->get(),
            'expenses'     => \App\Models\Expense::with('createdBy')->where('branch_id', $branch->id)->latest()->get(),
        ];
    }

    public function edit(Branch $branch)
    {
        abort_unless(auth()->user()->isHQ(), 403, 'Only HQ can edit sites.');

        $countries = Country::where('status', 'active')->get();
        $primaryAdmin = \App\Models\User::where('branch_id', $branch->id)
            ->whereIn('role', ['admin', 'super_admin'])
            ->oldest()->first();

        return view('branches.edit', compact('branch', 'countries', 'primaryAdmin'));
    }

    public function update(Request $request, Branch $branch)
    {
        abort_unless(auth()->user()->isHQ(), 403, 'Only HQ can edit sites.');

        $request->validate([
            'name'          => 'required|string|max:100',
            'city'          => 'nullable|string|max:100',
            'address'       => 'nullable|string',
            'ownership_type'=> 'nullable|in:company,franchise',
            'manager_name'  => 'nullable|string|max:150',
        ]);

        $branch->update([
            'name'           => $request->name,
            'city'           => $request->city,
            'address'        => $request->address,
            'ownership_type' => $request->ownership_type ?? 'company',
            'manager_name'   => $request->manager_name,
        ]);

        // Update admin credentials if provided
        if ($request->filled('admin_id')) {
            $admin = \App\Models\User::find($request->admin_id);
            if ($admin) {
                $updateData = [];
                if ($request->filled('admin_email') && $request->admin_email !== $admin->email) {
                    $request->validate(['admin_email' => 'email|unique:users,email,' . $admin->id]);
                    $updateData['email'] = $request->admin_email;
                }
                if ($request->filled('admin_password')) {
                    $request->validate(['admin_password' => 'string|min:6']);
                    $updateData['password'] = \Hash::make($request->admin_password);
                }
                if (!empty($updateData)) {
                    $admin->update($updateData);
                }
            }
        }

        return redirect()->route('branches.index')->with('success', 'Branch updated successfully!');
    }

    public function toggleStatus(Branch $branch)
    {
        abort_unless(auth()->user()->isHQ(), 403, 'Only HQ can activate/deactivate sites.');

        $branch->update(['status' => $branch->status === 'active' ? 'inactive' : 'active']);
        return response()->json(['success' => true]);
    }

    public function destroy(Branch $branch)
    {
        abort_unless(auth()->user()->isHQ(), 403, 'Only HQ can delete sites.');

        if ($branch->users()->count() > 0 || $branch->orders()->count() > 0) {
            return response()->json(['success'=>false,'message'=>'Cannot delete branch with existing users or orders!'], 422);
        }
        $branch->delete();
        return response()->json(['success' => true]);
    }
}
