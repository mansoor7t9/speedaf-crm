<?php
namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $query = Expense::with(['employee','createdBy']);

        if ($t = $request->get('type'))         $query->where('type', $t);
        if ($c = $request->get('category'))     $query->where('category', $c);
        if ($e = $request->get('employee_id'))  $query->where('employee_id', $e);
        if ($f = $request->get('date_from'))    $query->whereDate('expense_date','>=',$f);
        if ($t = $request->get('date_to'))      $query->whereDate('expense_date','<=',$t);

        $expenses = $query->latest('expense_date')->paginate(20)->withQueryString();

        $stats = [
            'total_office'  => Expense::where('type','office_expense')->sum('amount'),
            'total_worker'  => Expense::where('type','worker_payment')->sum('amount'),
            'this_month'    => Expense::whereMonth('expense_date', now()->month)->whereYear('expense_date', now()->year)->sum('amount'),
            'today'         => Expense::whereDate('expense_date', today())->sum('amount'),
        ];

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

        $data = $request->only(['type','category','employee_id','amount','expense_date','description','payment_method']);
        $data['created_by'] = auth()->id();

        if ($request->hasFile('receipt')) {
            $path = $request->file('receipt')->store('expense-receipts', 'public');
            $data['receipt_path'] = $path;
        }

        Expense::create($data);

        return redirect()->route('expenses.index')->with('success','Expense recorded successfully!');
    }

    public function edit(Expense $expense)
    {
        $employees = User::where('status','active')->orderBy('name')->get();
        return view('expenses.edit', compact('expense','employees'));
    }

    public function update(Request $request, Expense $expense)
    {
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
        $expense->delete();
        return response()->json(['success' => true]);
    }
}
