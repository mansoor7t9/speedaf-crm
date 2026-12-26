<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct()
    {
        Customer::ensureExtraColumns();
    }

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
                ->orWhere('name_chinese', 'LIKE', "%$search%")
                ->orWhere('mobile', 'LIKE', "%$search%")
                ->orWhere('email', 'LIKE', "%$search%")
                ->orWhere('city', 'LIKE', "%$search%")
            );
        }

        if ($f = $request->get('service_type')) $query->where('service_type', $f);
        if ($f = $request->get('source'))       $query->where('source', $f);
        if ($f = $request->get('status'))       $query->where('status', $f);
        if ($f = $request->get('customer_label')) $query->where('customer_label', $f);
        if ($f = $request->get('city'))         $query->where('city', 'LIKE', "%$f%");
        if ($f = $request->get('assigned_to'))  $query->where('assigned_to', $f);

        // ── Summary stats (reflect current filter scope, same pattern as Orders) ──
        $summary = (clone $query)->toBase()
            ->selectRaw("COUNT(*) AS tally, COUNT(CASE WHEN status='active' THEN 1 END) AS active_total")->first();
        $totalCustomers = (int) $summary->tally;
        $activeCustomers = (int) $summary->active_total;
        $totalRevenue = \App\Models\Order::whereIn('customer_id', (clone $query)->select('id'))->sum('total_amount');

        $customers = $query->withCount('orders')->latest()->orderByDesc('id')
            ->paginate(20, total: $totalCustomers)->withQueryString();
        $employees = User::where('status', 'active')->get();

        return view('customers.index', compact(
            'customers', 'employees', 'totalCustomers', 'activeCustomers', 'totalRevenue'
        ));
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

    protected function validatedData(Request $request, bool $isUpdate = false): array
    {
        // An "Unassigned" selection submits an empty string, not null —
        // normalize it so 'nullable|exists:users,id' can't silently reject it
        $request->merge(['assigned_to' => $request->assigned_to ?: null]);

        return $request->validate([
            'name'                 => 'required|string|max:100',
            'name_chinese'         => 'nullable|string|max:150',
            'company_name'         => 'nullable|string|max:150',
            'mobile'               => 'required|string|max:20',
            'whatsapp'             => 'nullable|string|max:20',
            'email'                => 'nullable|email|max:150',
            'city'                 => 'nullable|string|max:100',
            'address'              => 'nullable|string|max:500',
            'service_type'         => 'required|in:air_cargo,sea_cargo,both',
            // online/offline is what the form offers; the rest are values older records
            // already carry (lead import = social_media, legacy form = facebook/website/...).
            // Rejecting them made "Update Customer" fail for those customers.
            'source'               => 'required|in:online,offline,social_media,facebook,website,whatsapp,referral,tiktok,other',
            'notes'                => 'nullable|string|max:2000',
            'assigned_to'          => 'nullable|exists:users,id',
            'contract_start_date'  => 'nullable|date',
            'contract_end_date'    => 'nullable|date|after_or_equal:contract_start_date',
            'customer_label'       => 'nullable|string|max:50',
            'customer_category'    => 'nullable|string|max:50',
            'status'               => 'required|in:active,inactive',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);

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
        $this->authorizeRecord($customer);
        $customer->load(['inquiries.assignedTo', 'quotations', 'shipments', 'assignedTo', 'orders.items']);
        $employees = User::where('status', 'active')->get();
        return view('customers.show', compact('customer', 'employees'));
    }

    public function edit(Customer $customer)
    {
        $this->authorizeRecord($customer);
        $employees = User::where('status', 'active')->get();
        return view('customers.edit', compact('customer', 'employees'));
    }

    public function update(Request $request, Customer $customer)
    {
        $this->authorizeRecord($customer);
        $data = $this->validatedData($request);

        $old = $customer->toArray();
        $customer->update($data);
        AuditLog::log('customer_updated', $customer, $old, $data);

        return redirect()->back()->with('success', 'Customer updated.');
    }

    public function destroy(Customer $customer)
    {
        $this->authorizeRecord($customer);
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
