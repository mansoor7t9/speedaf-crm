<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $user  = auth()->user();
        $query = Customer::with(['assignedTo', 'createdBy']);

        // Branch isolation - HQ sees all, others see only their branch
        if (!$user->seesAllBranches()) {
            $query->where('branch_id', $user->branch_id);
        }

        // Sales: only own customers
        // Operations, Finance, Admin: ALL customers
        if ($user->isSales()) {
            $query->where('created_by', $user->id);
        }

        if ($search = $request->get('search')) {
            $query->where(fn($q) => $q
                ->where('name', 'LIKE', "%$search%")
                ->orWhere('company_name', 'LIKE', "%$search%")
                ->orWhere('mobile', 'LIKE', "%$search%")
                ->orWhere('email', 'LIKE', "%$search%")
                ->orWhere('city', 'LIKE', "%$search%")
            );
        }

        if ($f = $request->get('service_type')) $query->where('service_type', $f);
        if ($f = $request->get('source'))       $query->where('source', $f);
        if ($f = $request->get('status'))       $query->where('status', $f);

        $customers = $query->latest()->paginate(20)->withQueryString();
        $employees = User::where('status', 'active')->get();

        return view('customers.index', compact('customers', 'employees'));
    }

    public function create()
    {
        $user = auth()->user();
        $employees = User::where('status', 'active')
            ->where('role', 'sales')
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->get();
        return view('customers.create', compact('employees'));
    }

    public function store(Request $request)
    {
        // An "Unassigned" selection submits an empty string, not null —
        // normalize it so 'nullable|exists:users,id' can't silently reject it
        $request->merge(['assigned_to' => $request->assigned_to ?: null]);

        $data = $request->validate([
            'name'         => 'required|string|max:100',
            'company_name' => 'nullable|string|max:150',
            'mobile'       => 'required|string|max:20',
            'whatsapp'     => 'nullable|string|max:20',
            'email'        => 'nullable|email|max:150',
            'city'         => 'nullable|string|max:100',
            'address'      => 'nullable|string',
            'service_type' => 'required|in:air_cargo,sea_cargo,both',
            'source'       => 'required|in:online,offline',
            'notes'        => 'nullable|string',
            'assigned_to'  => 'nullable|exists:users,id',
        ]);

        $data['customer_code'] = Customer::generateCode(auth()->user()->branch_id);
        $data['created_by']    = auth()->id();
        $data['branch_id']     = auth()->user()->branch_id;

        $customer = Customer::create($data);
        AuditLog::log('customer_created', $customer, [], $data);

        return redirect()->route('customers.show', $customer)
            ->with('success', "Customer {$customer->customer_code} created successfully.");
    }

    public function show(Customer $customer)
    {
        $customer->load(['inquiries.assignedTo', 'quotations', 'shipments', 'assignedTo', 'orders.items']);
        return view('customers.show', compact('customer'));
    }

    public function edit(Customer $customer)
    {
        $employees = User::where('status', 'active')->get();
        return view('customers.edit', compact('customer', 'employees'));
    }

    public function update(Request $request, Customer $customer)
    {
        // An "Unassigned" selection submits an empty string, not null —
        // normalize it so 'nullable|exists:users,id' can't silently reject it
        $request->merge(['assigned_to' => $request->assigned_to ?: null]);

        $data = $request->validate([
            'name'         => 'required|string|max:100',
            'company_name' => 'nullable|string|max:150',
            'mobile'       => 'required|string|max:20',
            'whatsapp'     => 'nullable|string|max:20',
            'email'        => 'nullable|email|max:150',
            'city'         => 'nullable|string|max:100',
            'address'      => 'nullable|string',
            'service_type' => 'required|in:air_cargo,sea_cargo,both',
            'source'       => 'required|in:online,offline',
            'notes'        => 'nullable|string',
            'assigned_to'  => 'nullable|exists:users,id',
            'status'       => 'required|in:active,inactive',
        ]);

        $old = $customer->toArray();
        $customer->update($data);
        AuditLog::log('customer_updated', $customer, $old, $data);

        return redirect()->route('customers.show', $customer)->with('success', 'Customer updated.');
    }

    public function destroy(Customer $customer)
    {
        AuditLog::log('customer_deleted', $customer, $customer->toArray());
        $customer->delete();
        return redirect()->route('customers.index')->with('success', 'Customer deleted.');
    }

    public function search(Request $request)
    {
        $q         = $request->get('q', '');
        $customers = Customer::where('name', 'LIKE', "%$q%")
            ->orWhere('mobile', 'LIKE', "%$q%")
            ->orWhere('company_name', 'LIKE', "%$q%")
            ->limit(10)->get(['id', 'name', 'company_name', 'mobile', 'service_type']);
        return response()->json($customers);
    }
}
