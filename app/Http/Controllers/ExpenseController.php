<?php
namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseBudget;
use App\Models\CashAdvance;
use App\Models\User;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        Expense::ensureColumns();
        $user = auth()->user();

        $query = $this->filteredQuery($request);
        $tab   = $request->get('tab', 'all');

        $perPage = min(max((int) $request->get('per_page', 8), 1), 100);
        $expenses = $query->latest('expense_date')->paginate($perPage)->withQueryString();

        $baseExp = fn() => Expense::when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
                                   ->when(!$user->canViewAllData(), fn($q) => $q->where('created_by', $user->id));

        $tmS = now()->startOfMonth(); $lmS = now()->subMonthNoOverflow()->startOfMonth(); $lmE = now()->subMonthNoOverflow()->endOfMonth();
        $pct = function($cur,$prev) { if ($prev==0) return $cur>0?100.0:0.0; return round(($cur-$prev)/abs($prev)*100,1); };

        $totalAdvances = CashAdvance::when(!$user->seesAllBranches(), fn($q)=>$q->where('branch_id',$user->branch_id))->sum('amount');
        $totalApproved = $baseExp()->where('status','approved')->sum('amount');

        $stats = [
            'total_cash_given' => $totalAdvances,
            'total_spent'      => $totalApproved,
            'remaining'        => $totalAdvances - $totalApproved,
            'this_month'       => $baseExp()->where('status','approved')->whereBetween('expense_date',[$tmS, now()])->sum('amount'),
            'pending_count'    => $baseExp()->where('status','pending')->count(),
            'pending_amount'   => $baseExp()->where('status','pending')->sum('amount'),
            'avg_daily'        => round($baseExp()->where('status','approved')->whereBetween('expense_date',[$tmS, now()])->sum('amount') / max(1, now()->day), 0),
            'txn_count'        => $baseExp()->whereBetween('expense_date',[$tmS, now()])->count(),
            'approved_count'   => $baseExp()->where('status','approved')->count(),
            'rejected_count'   => $baseExp()->where('status','rejected')->count(),
            'recurring_count'  => $baseExp()->where('is_recurring', true)->count(),
            'all_count'        => $baseExp()->count(),
        ];

        $trends = [
            'total_cash_given' => $pct(CashAdvance::whereBetween('advance_date',[$tmS,now()])->sum('amount'), CashAdvance::whereBetween('advance_date',[$lmS,$lmE])->sum('amount')),
            'total_spent'      => $pct($baseExp()->where('status','approved')->whereBetween('expense_date',[$tmS,now()])->sum('amount'), $baseExp()->where('status','approved')->whereBetween('expense_date',[$lmS,$lmE])->sum('amount')),
            'remaining'        => $pct($stats['remaining'], $stats['remaining'] * 0.9),
            'this_month'       => $pct($stats['this_month'], $baseExp()->where('status','approved')->whereBetween('expense_date',[$lmS,$lmE])->sum('amount')),
            'pending'          => $pct($stats['pending_count'], $baseExp()->where('status','pending')->whereBetween('created_at',[$lmS,$lmE])->count()),
            'avg_daily'        => $pct($stats['avg_daily'], $baseExp()->where('status','approved')->whereBetween('expense_date',[$lmS,$lmE])->sum('amount') / max(1,$lmS->daysInMonth)),
        ];

        // Category breakdown (this month)
        $catRows = $baseExp()->where('status','approved')->whereBetween('expense_date',[$tmS, now()])
            ->selectRaw('category, SUM(amount) as total')->groupBy('category')->orderByDesc('total')->get();
        $catTotal = max(1, $catRows->sum('total'));
        $categoryBreakdown = $catRows->map(function($r) use ($catTotal) {
            $r->label = Expense::$officeCategories[$r->category] ?? ucwords(str_replace('_',' ',$r->category));
            $r->icon  = Expense::$categoryMeta[$r->category]['icon'] ?? 'bi-receipt';
            $r->color = Expense::$categoryMeta[$r->category]['color'] ?? '#94a3b8';
            $r->pct   = round($r->total / $catTotal * 100, 1);
            return $r;
        });

        // Top spending workers (this month)
        $topWorkers = $baseExp()->where('status','approved')->whereBetween('expense_date',[$tmS, now()])
            ->whereNotNull('employee_id')
            ->selectRaw('employee_id, SUM(amount) as total')
            ->groupBy('employee_id')->orderByDesc('total')->with('employee')->limit(5)->get();
        $workerTotal = max(1, $topWorkers->sum('total'));

        // Recent activities (derived from created_at / approved_at events)
        $recentActivities = $baseExp()->latest('updated_at')->limit(6)->get()->map(function($e) {
            if ($e->status === 'approved' && $e->approved_at) {
                return ['icon'=>'bi-check-circle-fill','color'=>'#16a34a','title'=>'Expense approved','sub'=>$e->category_label.' - PKR '.number_format($e->amount),'by'=>$e->approvedBy?->name,'at'=>$e->approved_at];
            } elseif ($e->status === 'rejected') {
                return ['icon'=>'bi-x-circle-fill','color'=>'#dc2626','title'=>'Expense rejected','sub'=>$e->category_label.' - PKR '.number_format($e->amount),'by'=>$e->approvedBy?->name,'at'=>$e->approved_at ?? $e->updated_at];
            } elseif ($e->status === 'pending') {
                return ['icon'=>'bi-hourglass-split','color'=>'#f59e0b','title'=>'Expense submitted','sub'=>$e->description.' - PKR '.number_format($e->amount),'by'=>$e->createdBy?->name,'at'=>$e->created_at];
            }
            return ['icon'=>'bi-plus-circle-fill','color'=>'#0ea5e9','title'=>'New expense added','sub'=>$e->description.' - PKR '.number_format($e->amount),'by'=>$e->createdBy?->name,'at'=>$e->created_at];
        });

        $stats['total_advances']  = $totalAdvances;
        $stats['remaining_cash']  = $stats['remaining'];

        $employees = User::where('status','active')->orderBy('name')->get();
        $budgets   = ExpenseBudget::orderBy('category')->get()->keyBy('category');

        return view('expenses.index', compact(
            'expenses','stats','employees','trends','categoryBreakdown',
            'topWorkers','workerTotal','recentActivities','tab','budgets','perPage'
        ));
    }

    /** Expense list query with the same scoping + filters as the Expenses page. */
    private function filteredQuery(Request $request)
    {
        $user = auth()->user();
        $query = Expense::with(['employee','createdBy','approvedBy']);

        // Branch isolation - HQ sees all, others see only their branch
        if (!$user->seesAllBranches()) {
            $query->where('branch_id', $user->branch_id);
        }

        // Office boy / non-admin sees only their own submissions
        if (!$user->canViewAllData()) {
            $query->where('created_by', $user->id);
        }

        // Tabs
        $tab = $request->get('tab', 'all');
        if ($tab === 'pending')   $query->where('status', 'pending');
        elseif ($tab === 'approved') $query->where('status', 'approved');
        elseif ($tab === 'rejected') $query->where('status', 'rejected');
        elseif ($tab === 'recurring') $query->where('is_recurring', true);

        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q->where('description','LIKE',"%$s%")
                ->orWhere('category','LIKE',"%$s%")
                ->orWhereHas('employee', fn($q2) => $q2->where('name','LIKE',"%$s%")));
        }
        if ($t = $request->get('type'))         $query->where('type', $t);
        if ($tab === 'all' && $s = $request->get('status')) $query->where('status', $s);
        if ($c = $request->get('category'))     $query->where('category', $c);
        if ($e = $request->get('employee_id'))  $query->where('employee_id', $e);
        if ($f = $request->get('date_from'))    $query->whereDate('expense_date','>=',$f);
        if ($t = $request->get('date_to'))      $query->whereDate('expense_date','<=',$t);
        return $query;
    }

    /** CSV export of the currently filtered expense list (the page's Export button). */
    public function export(Request $request)
    {
        Expense::ensureColumns();
        $rows = $this->filteredQuery($request)->latest('expense_date')->get();
        $filename = 'expenses-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Type', 'Category', 'Employee', 'Description', 'Amount', 'Payment Method', 'Status', 'Submitted By', 'Approved By']);
            foreach ($rows as $e) {
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, [
                    optional($e->expense_date)->format('Y-m-d'),
                    $e->type,
                    $e->category_label,
                    $e->employee?->name,
                    $e->description,
                    $e->amount,
                    $e->payment_method,
                    $e->status,
                    $e->createdBy?->name,
                    $e->approvedBy?->name,
                ]));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function create()
    {
        $employees = User::where('status','active')->orderBy('name')->get();
        return view('expenses.create', compact('employees'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'type'         => 'required|in:office_expense,worker_payment',
            'amount'       => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
        ]);

        $user = auth()->user();
        $data = $request->only(['type','category','employee_id','amount','expense_date','description','payment_method']);
        $data['created_by'] = $user->id;
        $data['branch_id']  = $user->branch_id;

        // Admin/Finance/Operations submissions auto-approved; others go to pending
        if ($user->canViewAllData() || $user->isOperationsRole()) {
            $data['status']      = 'approved';
            $data['approved_by'] = $user->id;
            $data['approved_at'] = now();
        } else {
            $data['status'] = 'pending';
        }

        if ($request->hasFile('receipt')) {
            $request->validate(['receipt' => 'file|mimes:jpg,jpeg,png,webp,pdf|max:10240']);
            $path = $request->file('receipt')->store('expense-receipts', 'public');
            $data['receipt_path'] = $path;
        }

        Expense::create($data);

        $msg = $data['status'] === 'pending'
            ? 'Expense submitted for approval!'
            : 'Expense recorded successfully!';

        return redirect()->route('expenses.index')->with('success', $msg);
    }

    public function approve(Expense $expense)
    {
        $this->authorizeRecord($expense, false);
        if (!auth()->user()->canViewAllData()) {
            return response()->json(['success'=>false,'error'=>'Not authorized!'], 403);
        }

        $expense->update([
            'status'      => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return response()->json(['success' => true]);
    }

    public function reject(Request $request, Expense $expense)
    {
        $this->authorizeRecord($expense, false);
        if (!auth()->user()->canViewAllData()) {
            return response()->json(['success'=>false,'error'=>'Not authorized!'], 403);
        }

        $expense->update([
            'status'           => 'rejected',
            'approved_by'      => auth()->id(),
            'approved_at'      => now(),
            'rejection_reason' => $request->reason,
        ]);

        return response()->json(['success' => true]);
    }

    public function edit(Expense $expense)
    {
        $this->authorizeRecord($expense, false);
        $user = auth()->user();

        // Office boy / non-admin can't edit approved expenses, or expenses not their own
        if (!$user->canViewAllData()) {
            if ($expense->created_by !== $user->id) {
                abort(403, 'You can only edit your own expenses.');
            }
            if ($expense->status === 'approved') {
                abort(403, 'Approved expenses cannot be edited.');
            }
        }

        $employees = User::where('status','active')->orderBy('name')->get();
        return view('expenses.edit', compact('expense','employees'));
    }

    public function update(Request $request, Expense $expense)
    {
        $this->authorizeRecord($expense, false);
        $user = auth()->user();

        if (!$user->canViewAllData()) {
            if ($expense->created_by !== $user->id) {
                abort(403, 'You can only edit your own expenses.');
            }
            if ($expense->status === 'approved') {
                abort(403, 'Approved expenses cannot be edited.');
            }
        }

        $data = $request->only(['type','category','employee_id','amount','expense_date','description','payment_method']);

        if ($request->hasFile('receipt')) {
            $request->validate(['receipt' => 'file|mimes:jpg,jpeg,png,webp,pdf|max:10240']);
            $path = $request->file('receipt')->store('expense-receipts', 'public');
            $data['receipt_path'] = $path;
        }

        $expense->update($data);

        return redirect()->route('expenses.index')->with('success','Expense updated!');
    }

    public function destroy(Expense $expense)
    {
        $this->authorizeRecord($expense, false);
        $user = auth()->user();

        if (!$user->canViewAllData()) {
            if ($expense->created_by !== $user->id) {
                return response()->json(['success'=>false,'message'=>'You can only delete your own expenses.'], 403);
            }
            if ($expense->status === 'approved') {
                return response()->json(['success'=>false,'message'=>'Approved expenses cannot be deleted.'], 403);
            }
        }

        $expense->delete();
        return response()->json(['success' => true]);
    }

    // ── CASH ADVANCES (admin gives money to office boy) ──────────
    public function advances(Request $request)
    {
        $user  = auth()->user();
        $query = CashAdvance::with(['employee','givenBy'])
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id));
        if ($e = $request->get('employee_id')) $query->where('employee_id', $e);

        $advances  = $query->latest('advance_date')->paginate(20)->withQueryString();
        $employees = User::where('status','active')->orderBy('name')->get();

        $totalAdvances = CashAdvance::when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))->sum('amount');

        return view('expenses.advances', compact('advances','employees','totalAdvances'));
    }

    public function storeAdvance(Request $request)
    {
        // Only management/finance hand out cash advances — an office boy must not be able to
        // record advances to himself.
        abort_unless(auth()->user()->canViewAllData(), 403);
        $request->validate([
            'employee_id'  => 'required|exists:users,id',
            'amount'       => 'required|numeric|min:0.01',
            'advance_date' => 'required|date',
        ]);

        CashAdvance::create([
            'employee_id'  => $request->employee_id,
            'amount'       => $request->amount,
            'advance_date' => $request->advance_date,
            'notes'        => $request->notes,
            'given_by'     => auth()->id(),
            'branch_id'    => auth()->user()->branch_id,
        ]);

        return redirect()->route('expenses.advances')->with('success','Cash advance recorded!');
    }

    public function toggleRecurring(Expense $expense)
    {
        $this->authorizeRecord($expense, false);
        abort_unless(auth()->user()->canViewAllData(), 403);
        $expense->update(['is_recurring' => !$expense->is_recurring]);
        return back()->with('success', $expense->is_recurring ? 'Marked as recurring expense.' : 'Removed from recurring expenses.');
    }

    // ── BUDGETS ────────────────────────────────────────────────
    public function budgets()
    {
        Expense::ensureColumns();
        $user = auth()->user();
        $budgets = ExpenseBudget::orderBy('category')->get();

        $tmS = now()->startOfMonth();
        $spent = Expense::where('status','approved')
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->whereBetween('expense_date', [$tmS, now()])
            ->selectRaw('category, SUM(amount) as total')->groupBy('category')->pluck('total','category');

        $rows = collect(Expense::$officeCategories)->map(function($label, $cat) use ($budgets, $spent) {
            $b = $budgets->firstWhere('category', $cat);
            $limit = (float) ($b->monthly_limit ?? 0);
            $used  = (float) ($spent[$cat] ?? 0);
            return (object) [
                'category' => $cat, 'label' => $label,
                'limit' => $limit, 'used' => $used,
                'pct' => $limit > 0 ? round($used / $limit * 100, 1) : 0,
                'icon' => Expense::$categoryMeta[$cat]['icon'] ?? 'bi-receipt',
                'color' => Expense::$categoryMeta[$cat]['color'] ?? '#94a3b8',
            ];
        });

        return view('expenses.budgets', compact('rows'));
    }

    public function storeBudget(Request $request)
    {
        abort_unless(auth()->user()->canViewAllData(), 403);
        $request->validate(['category' => 'required|string', 'monthly_limit' => 'required|numeric|min:0']);
        ExpenseBudget::updateOrCreate(
            ['category' => $request->category, 'branch_id' => null],
            ['monthly_limit' => $request->monthly_limit]
        );
        return back()->with('success', 'Budget updated!');
    }

    // ── CASH FLOW ──────────────────────────────────────────────
    public function cashFlow(Request $request)
    {
        $user = auth()->user();
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonthsNoOverflow($i);
            $mS = $m->copy()->startOfMonth(); $mE = $m->copy()->endOfMonth();
            $in  = CashAdvance::when(!$user->seesAllBranches(), fn($q)=>$q->where('branch_id',$user->branch_id))
                     ->whereBetween('advance_date', [$mS, $mE])->sum('amount');
            $out = Expense::where('status','approved')
                     ->when(!$user->seesAllBranches(), fn($q)=>$q->where('branch_id',$user->branch_id))
                     ->whereBetween('expense_date', [$mS, $mE])->sum('amount');
            $months[] = ['label' => $m->format('M Y'), 'in' => (float)$in, 'out' => (float)$out, 'net' => (float)$in - (float)$out];
        }
        $totalIn  = array_sum(array_column($months, 'in'));
        $totalOut = array_sum(array_column($months, 'out'));

        return view('expenses.cash-flow', compact('months', 'totalIn', 'totalOut'));
    }

    public function destroyAdvance(CashAdvance $advance)
    {
        abort_unless(auth()->user()->canViewAllData(), 403);
        $this->authorizeRecord($advance, false);
        $advance->delete();
        return response()->json(['success' => true]);
    }
}
