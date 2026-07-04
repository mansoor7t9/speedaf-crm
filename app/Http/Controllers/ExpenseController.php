<?php
namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\CashAdvance;
use App\Models\User;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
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

        if ($t = $request->get('type'))         $query->where('type', $t);
        if ($s = $request->get('status'))       $query->where('status', $s);
        if ($e = $request->get('employee_id'))  $query->where('employee_id', $e);
        if ($f = $request->get('date_from'))    $query->whereDate('expense_date','>=',$f);
        if ($t = $request->get('date_to'))      $query->whereDate('expense_date','<=',$t);

        $expenses = $query->latest('expense_date')->paginate(20)->withQueryString();

        $baseExp = Expense::when(!$user->canViewAllData(), fn($q) => $q->where('created_by', $user->id));

        $stats = [
            'total_office'   => (clone $baseExp)->where('type','office_expense')->where('status','approved')->sum('amount'),
            'total_worker'   => (clone $baseExp)->where('type','worker_payment')->where('status','approved')->sum('amount'),
            'pending_count'  => (clone $baseExp)->where('status','pending')->count(),
            'pending_amount' => (clone $baseExp)->where('status','pending')->sum('amount'),
            'this_month'     => (clone $baseExp)->where('status','approved')->whereMonth('expense_date', now()->month)->whereYear('expense_date', now()->year)->sum('amount'),
            'today'          => (clone $baseExp)->where('status','approved')->whereDate('expense_date', today())->sum('amount'),
        ];

        // Cash advance balance
        $totalAdvances = CashAdvance::sum('amount');
        $totalApprovedExpenses = Expense::where('status','approved')->sum('amount');
        $stats['total_advances']  = $totalAdvances;
        $stats['remaining_cash']  = $totalAdvances - $totalApprovedExpenses;

        $employees = User::where('status','active')->orderBy('name')->get();

        return view('expenses.index', compact('expenses','stats','employees'));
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
            $path = $request->file('receipt')->store('expense-receipts', 'public');
            $data['receipt_path'] = $path;
        }

        $expense->update($data);

        return redirect()->route('expenses.index')->with('success','Expense updated!');
    }

    public function destroy(Expense $expense)
    {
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
        $query = CashAdvance::with(['employee','givenBy']);
        if ($e = $request->get('employee_id')) $query->where('employee_id', $e);

        $advances  = $query->latest('advance_date')->paginate(20)->withQueryString();
        $employees = User::where('status','active')->orderBy('name')->get();

        $totalAdvances = CashAdvance::sum('amount');

        return view('expenses.advances', compact('advances','employees','totalAdvances'));
    }

    public function storeAdvance(Request $request)
    {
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

    public function destroyAdvance(CashAdvance $advance)
    {
        $advance->delete();
        return response()->json(['success' => true]);
    }
}
