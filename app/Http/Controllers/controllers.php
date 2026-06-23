<?php
// ============================================================
// SAVE EACH CLASS INTO ITS OWN FILE IN app/Http/Controllers/
// ============================================================

// ============================================================
// app/Http/Controllers/AuthController.php
// ============================================================
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin() { return view('auth.login'); }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return back()->withErrors(['email' => 'Invalid credentials.'])->withInput();
        }

        if (!$user->isActive()) {
            return back()->withErrors(['email' => 'Your account has been suspended. Contact admin.']);
        }

        Auth::login($user, $request->boolean('remember'));

        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        AuditLog::log('login', $user);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        AuditLog::log('logout', auth()->user());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function profile() { return view('auth.profile', ['user' => auth()->user()]); }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();
        $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'avatar' => 'nullable|image|max:2048',
        ]);

        $data = $request->only('name', 'phone');
        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }
        $user->update($data);
        AuditLog::log('profile_updated', $user);
        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|min:8|confirmed',
        ]);

        if (!Hash::check($request->current_password, auth()->user()->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        auth()->user()->update(['password' => Hash::make($request->password)]);
        AuditLog::log('password_changed', auth()->user());
        return back()->with('success', 'Password changed successfully.');
    }
}


// ============================================================
// app/Http/Controllers/DashboardController.php
// ============================================================
namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Quotation;
use App\Models\Shipment;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // Base queries (employees see only their assigned records)
        $customerQ = $user->isAdmin() ? Customer::query() : Customer::where('assigned_to', $user->id);
        $inquiryQ  = $user->isAdmin() ? Inquiry::query()  : Inquiry::where('assigned_to', $user->id);
        $shipmentQ = $user->isAdmin() ? Shipment::query() : Shipment::where('assigned_to', $user->id);

        $stats = [
            'total_customers'   => $customerQ->count(),
            'total_inquiries'   => $inquiryQ->count(),
            'total_quotations'  => Quotation::when(!$user->isAdmin(), fn($q) => $q->where('created_by', $user->id))->count(),
            'total_shipments'   => $shipmentQ->count(),
            'air_shipments'     => $shipmentQ->clone()->where('shipment_type', 'air')->count(),
            'sea_shipments'     => $shipmentQ->clone()->where('shipment_type', 'sea')->count(),
            'active_shipments'  => $shipmentQ->clone()->whereNotIn('status', ['delivered','cancelled'])->count(),
            'new_leads'         => $inquiryQ->clone()->where('status', 'new_lead')->count(),
            'confirmed'         => $inquiryQ->clone()->where('status', 'confirmed')->count(),
            'lost'              => $inquiryQ->clone()->where('status', 'lost')->count(),
            'todays_followups'  => $inquiryQ->clone()->where('follow_up_date', today())->whereNotIn('status', ['confirmed','lost'])->count(),
        ];

        // Monthly shipments for chart (last 6 months)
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

        // Inquiry status breakdown
        $inquiryStats = Inquiry::select('status', DB::raw('COUNT(*) as count'))
            ->when(!$user->isAdmin(), fn($q) => $q->where('assigned_to', $user->id))
            ->groupBy('status')->get()->keyBy('status');

        // Recent activity
        $recentCustomers = Customer::with('createdBy')
            ->when(!$user->isAdmin(), fn($q) => $q->where('assigned_to', $user->id))
            ->latest()->limit(5)->get();

        $recentShipments = Shipment::with('customer')
            ->when(!$user->isAdmin(), fn($q) => $q->where('assigned_to', $user->id))
            ->latest()->limit(5)->get();

        $todayFollowUps = Inquiry::with('customer')
            ->when(!$user->isAdmin(), fn($q) => $q->where('assigned_to', $user->id))
            ->where('follow_up_date', today())
            ->whereNotIn('status', ['confirmed','lost'])
            ->limit(10)->get();

        $unreadNotifications = $user->unreadNotifications()->latest()->limit(5)->get();

        return view('dashboard.index', compact(
            'stats','monthlyShipments','inquiryStats',
            'recentCustomers','recentShipments','todayFollowUps','unreadNotifications'
        ));
    }

    public function chartData()
    {
        $data = Shipment::select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('YEAR(created_at) as year'),
                DB::raw('COUNT(*) as total')
            )
            ->where('created_at', '>=', now()->subMonths(12))
            ->groupBy('year', 'month')
            ->get();

        return response()->json($data);
    }
}


// ============================================================
// app/Http/Controllers/CustomerController.php
// ============================================================
namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Customer::with(['assignedTo','createdBy']);

        if (!$user->isAdmin()) {
            $query->where(fn($q) => $q->where('assigned_to', $user->id)->orWhere('created_by', $user->id));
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

        if ($filter = $request->get('service_type')) $query->where('service_type', $filter);
        if ($filter = $request->get('source')) $query->where('source', $filter);
        if ($filter = $request->get('status')) $query->where('status', $filter);

        $customers = $query->latest()->paginate(20)->withQueryString();
        $employees = User::where('status', 'active')->get();

        return view('customers.index', compact('customers', 'employees'));
    }

    public function create()
    {
        $employees = User::where('status', 'active')->get();
        return view('customers.create', compact('employees'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:100',
            'company_name' => 'nullable|string|max:150',
            'mobile'       => 'required|string|max:20',
            'whatsapp'     => 'nullable|string|max:20',
            'email'        => 'nullable|email|max:150',
            'city'         => 'nullable|string|max:100',
            'address'      => 'nullable|string',
            'service_type' => 'required|in:air_cargo,sea_cargo,both',
            'source'       => 'required|in:facebook,website,whatsapp,referral,tiktok,other',
            'notes'        => 'nullable|string',
            'assigned_to'  => 'nullable|exists:users,id',
        ]);

        $data['customer_code'] = Customer::generateCode();
        $data['created_by'] = auth()->id();

        $customer = Customer::create($data);
        AuditLog::log('customer_created', $customer, [], $data);

        return redirect()->route('customers.show', $customer)
            ->with('success', "Customer {$customer->customer_code} created successfully.");
    }

    public function show(Customer $customer)
    {
        $customer->load(['inquiries.assignedTo','quotations','shipments','assignedTo']);
        return view('customers.show', compact('customer'));
    }

    public function edit(Customer $customer)
    {
        $employees = User::where('status', 'active')->get();
        return view('customers.edit', compact('customer', 'employees'));
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:100',
            'company_name' => 'nullable|string|max:150',
            'mobile'       => 'required|string|max:20',
            'whatsapp'     => 'nullable|string|max:20',
            'email'        => 'nullable|email|max:150',
            'city'         => 'nullable|string|max:100',
            'address'      => 'nullable|string',
            'service_type' => 'required|in:air_cargo,sea_cargo,both',
            'source'       => 'required|in:facebook,website,whatsapp,referral,tiktok,other',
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
        $q = $request->get('q', '');
        $customers = Customer::where('name', 'LIKE', "%$q%")
            ->orWhere('mobile', 'LIKE', "%$q%")
            ->orWhere('company_name', 'LIKE', "%$q%")
            ->limit(10)->get(['id','name','company_name','mobile','service_type']);
        return response()->json($customers);
    }
}


// ============================================================
// app/Http/Controllers/InquiryController.php
// ============================================================
namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\InquiryHistory;
use App\Models\Customer;
use App\Models\User;
use App\Models\Notification;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Inquiry::with(['customer','assignedTo']);

        if (!$user->isAdmin()) {
            $query->where('assigned_to', $user->id)->orWhere('created_by', $user->id);
        }

        if ($s = $request->get('search')) {
            $query->whereHas('customer', fn($q) => $q->where('name','LIKE',"%$s%")->orWhere('mobile','LIKE',"%$s%"))
                  ->orWhere('inquiry_number','LIKE',"%$s%");
        }

        if ($f = $request->get('status')) $query->where('status', $f);
        if ($f = $request->get('service_type')) $query->where('service_type', $f);
        if ($f = $request->get('priority')) $query->where('priority', $f);
        if ($f = $request->get('assigned_to')) $query->where('assigned_to', $f);

        $inquiries = $query->latest()->paginate(20)->withQueryString();
        $employees  = User::where('status','active')->get();
        $statusCounts = Inquiry::select('status', \DB::raw('count(*) as total'))
            ->when(!$user->isAdmin(), fn($q) => $q->where('assigned_to', $user->id))
            ->groupBy('status')->pluck('total','status');

        return view('inquiries.index', compact('inquiries','employees','statusCounts'));
    }

    public function create()
    {
        $customers = Customer::where('status','active')->get();
        $employees = User::where('status','active')->get();
        return view('inquiries.create', compact('customers','employees'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id'       => 'required|exists:customers,id',
            'service_type'      => 'required|in:air_cargo,sea_cargo',
            'origin_city'       => 'nullable|string|max:100',
            'destination_city'  => 'nullable|string|max:100',
            'cargo_description' => 'nullable|string',
            'estimated_weight'  => 'nullable|numeric|min:0',
            'estimated_cbm'     => 'nullable|numeric|min:0',
            'status'            => 'required|in:new_lead,follow_up,quotation_sent,negotiation,confirmed,lost',
            'assigned_to'       => 'nullable|exists:users,id',
            'follow_up_date'    => 'nullable|date',
            'follow_up_time'    => 'nullable',
            'follow_up_notes'   => 'nullable|string',
            'priority'          => 'required|in:low,medium,high',
        ]);

        $data['inquiry_number'] = Inquiry::generateNumber();
        $data['created_by'] = auth()->id();

        $inquiry = Inquiry::create($data);

        InquiryHistory::create([
            'inquiry_id' => $inquiry->id,
            'new_status' => $data['status'],
            'notes' => 'Inquiry created',
            'changed_by' => auth()->id(),
        ]);

        // Notify assigned employee
        if (!empty($data['assigned_to']) && $data['assigned_to'] != auth()->id()) {
            Notification::create([
                'user_id' => $data['assigned_to'],
                'type' => 'inquiry_alert',
                'title' => 'New Inquiry Assigned',
                'message' => "Inquiry {$inquiry->inquiry_number} has been assigned to you.",
                'related_type' => 'Inquiry',
                'related_id' => $inquiry->id,
            ]);
        }

        AuditLog::log('inquiry_created', $inquiry);
        return redirect()->route('inquiries.show', $inquiry)->with('success', 'Inquiry created successfully.');
    }

    public function show(Inquiry $inquiry)
    {
        $inquiry->load(['customer','assignedTo','createdBy','history.changedBy','quotations']);
        return view('inquiries.show', compact('inquiry'));
    }

    public function edit(Inquiry $inquiry)
    {
        $customers = Customer::where('status','active')->get();
        $employees = User::where('status','active')->get();
        return view('inquiries.edit', compact('inquiry','customers','employees'));
    }

    public function update(Request $request, Inquiry $inquiry)
    {
        $data = $request->validate([
            'customer_id'       => 'required|exists:customers,id',
            'service_type'      => 'required|in:air_cargo,sea_cargo',
            'origin_city'       => 'nullable|string|max:100',
            'destination_city'  => 'nullable|string|max:100',
            'cargo_description' => 'nullable|string',
            'estimated_weight'  => 'nullable|numeric|min:0',
            'assigned_to'       => 'nullable|exists:users,id',
            'follow_up_date'    => 'nullable|date',
            'follow_up_time'    => 'nullable',
            'follow_up_notes'   => 'nullable|string',
            'priority'          => 'required|in:low,medium,high',
            'lost_reason'       => 'nullable|string',
        ]);

        $old = $inquiry->toArray();
        $inquiry->update($data);
        AuditLog::log('inquiry_updated', $inquiry, $old, $data);
        return redirect()->route('inquiries.show', $inquiry)->with('success', 'Inquiry updated.');
    }

    public function destroy(Inquiry $inquiry)
    {
        AuditLog::log('inquiry_deleted', $inquiry, $inquiry->toArray());
        $inquiry->delete();
        return redirect()->route('inquiries.index')->with('success', 'Inquiry deleted.');
    }

    public function updateStatus(Request $request, Inquiry $inquiry)
    {
        $data = $request->validate([
            'status'      => 'required|in:new_lead,follow_up,quotation_sent,negotiation,confirmed,lost',
            'notes'       => 'nullable|string',
            'lost_reason' => 'nullable|string',
        ]);

        $oldStatus = $inquiry->status;

        $inquiry->update([
            'status' => $data['status'],
            'lost_reason' => $data['lost_reason'] ?? $inquiry->lost_reason,
        ]);

        InquiryHistory::create([
            'inquiry_id' => $inquiry->id,
            'old_status' => $oldStatus,
            'new_status' => $data['status'],
            'notes' => $data['notes'] ?? null,
            'changed_by' => auth()->id(),
        ]);

        AuditLog::log('inquiry_status_changed', $inquiry, ['status'=>$oldStatus], ['status'=>$data['status']]);
        return response()->json(['success' => true, 'status' => $inquiry->status_label]);
    }

    public function history(Inquiry $inquiry)
    {
        return response()->json($inquiry->history()->with('changedBy')->get());
    }

    public function todayFollowUps()
    {
        $user = auth()->user();
        $inquiries = Inquiry::with('customer')
            ->when(!$user->isAdmin(), fn($q) => $q->where('assigned_to', $user->id))
            ->where('follow_up_date', today())
            ->whereNotIn('status', ['confirmed','lost'])
            ->get();
        return view('inquiries.followups', compact('inquiries'));
    }
}


// ============================================================
// app/Http/Controllers/QuotationController.php
// ============================================================
namespace App\Http\Controllers;

use App\Models\Quotation;
use App\Models\Inquiry;
use App\Models\Customer;
use App\Models\Setting;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class QuotationController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Quotation::with(['customer','createdBy']);

        if (!$user->isAdmin()) {
            $query->where('created_by', $user->id);
        }

        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q
                ->where('quotation_number','LIKE',"%$s%")
                ->orWhereHas('customer', fn($q2) => $q2->where('name','LIKE',"%$s%"))
            );
        }

        if ($f = $request->get('status')) $query->where('status', $f);
        if ($f = $request->get('service_type')) $query->where('service_type', $f);

        $quotations = $query->latest()->paginate(20)->withQueryString();
        return view('quotations.index', compact('quotations'));
    }

    public function create()
    {
        $customers = Customer::where('status','active')->get();
        $inquiries = Inquiry::with('customer')->whereIn('status',['follow_up','negotiation'])->get();
        return view('quotations.create', compact('customers','inquiries'));
    }

    public function createFromInquiry(Inquiry $inquiry)
    {
        $customers = Customer::where('status','active')->get();
        $inquiries = Inquiry::with('customer')->whereIn('status',['follow_up','negotiation'])->get();
        return view('quotations.create', compact('customers','inquiries','inquiry'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id'       => 'required|exists:customers,id',
            'inquiry_id'        => 'nullable|exists:inquiries,id',
            'service_type'      => 'required|in:air_cargo,sea_cargo',
            'origin_city'       => 'required|string|max:100',
            'destination_city'  => 'required|string|max:100',
            'cargo_description' => 'nullable|string',
            'chargeable_weight' => 'nullable|numeric|min:0',
            'rate_per_kg'       => 'nullable|numeric|min:0',
            'cbm'               => 'nullable|numeric|min:0',
            'rate_per_cbm'      => 'nullable|numeric|min:0',
            'weight_kg'         => 'nullable|numeric|min:0',
            'transit_days'      => 'nullable|integer|min:0',
            'freight_charges'   => 'required|numeric|min:0',
            'customs_charges'   => 'required|numeric|min:0',
            'handling_charges'  => 'required|numeric|min:0',
            'delivery_charges'  => 'required|numeric|min:0',
            'other_charges'     => 'nullable|numeric|min:0',
            'discount'          => 'nullable|numeric|min:0',
            'validity_date'     => 'nullable|date',
            'terms_conditions'  => 'nullable|string',
            'notes'             => 'nullable|string',
            'status'            => 'required|in:draft,sent,accepted,rejected,expired',
        ]);

        $data['total_amount'] = (
            ($data['freight_charges'] ?? 0) +
            ($data['customs_charges'] ?? 0) +
            ($data['handling_charges'] ?? 0) +
            ($data['delivery_charges'] ?? 0) +
            ($data['other_charges'] ?? 0)
        ) - ($data['discount'] ?? 0);

        $data['quotation_number'] = Quotation::generateNumber();
        $data['created_by'] = auth()->id();

        $quotation = Quotation::create($data);
        AuditLog::log('quotation_created', $quotation);
        return redirect()->route('quotations.show', $quotation)->with('success', 'Quotation created.');
    }

    public function show(Quotation $quotation)
    {
        $quotation->load(['customer','inquiry','createdBy']);
        return view('quotations.show', compact('quotation'));
    }

    public function edit(Quotation $quotation)
    {
        $customers = Customer::where('status','active')->get();
        $inquiries = Inquiry::with('customer')->get();
        return view('quotations.edit', compact('quotation','customers','inquiries'));
    }

    public function update(Request $request, Quotation $quotation)
    {
        $data = $request->validate([
            'service_type'      => 'required|in:air_cargo,sea_cargo',
            'origin_city'       => 'required|string|max:100',
            'destination_city'  => 'required|string|max:100',
            'freight_charges'   => 'required|numeric|min:0',
            'customs_charges'   => 'required|numeric|min:0',
            'handling_charges'  => 'required|numeric|min:0',
            'delivery_charges'  => 'required|numeric|min:0',
            'other_charges'     => 'nullable|numeric|min:0',
            'discount'          => 'nullable|numeric|min:0',
            'validity_date'     => 'nullable|date',
            'terms_conditions'  => 'nullable|string',
            'notes'             => 'nullable|string',
            'status'            => 'required|in:draft,sent,accepted,rejected,expired',
        ]);

        $data['total_amount'] = (
            $data['freight_charges'] + $data['customs_charges'] +
            $data['handling_charges'] + $data['delivery_charges'] +
            ($data['other_charges'] ?? 0)
        ) - ($data['discount'] ?? 0);

        $old = $quotation->toArray();
        $quotation->update($data);
        AuditLog::log('quotation_updated', $quotation, $old, $data);
        return redirect()->route('quotations.show', $quotation)->with('success', 'Quotation updated.');
    }

    public function destroy(Quotation $quotation)
    {
        AuditLog::log('quotation_deleted', $quotation, $quotation->toArray());
        $quotation->delete();
        return redirect()->route('quotations.index')->with('success', 'Quotation deleted.');
    }

    public function updateStatus(Request $request, Quotation $quotation)
    {
        $data = $request->validate(['status' => 'required|in:draft,sent,accepted,rejected,expired']);
        $old = $quotation->status;
        $quotation->update($data);
        AuditLog::log('quotation_status_changed', $quotation, ['status'=>$old], $data);
        return response()->json(['success' => true]);
    }

    public function exportPdf(Quotation $quotation)
    {
        $quotation->load(['customer','createdBy']);
        $company = \App\Models\Setting::pluck('value','key');
        $pdf = Pdf::loadView('quotations.pdf', compact('quotation','company'));
        return $pdf->download("Quotation-{$quotation->quotation_number}.pdf");
    }
}


// ============================================================
// app/Http/Controllers/ShipmentController.php
// ============================================================
namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShipmentHistory;
use App\Models\Customer;
use App\Models\Quotation;
use App\Models\User;
use App\Models\Notification;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class ShipmentController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Shipment::with(['customer','assignedTo']);

        if (!$user->isAdmin()) {
            $query->where('assigned_to', $user->id)->orWhere('created_by', $user->id);
        }

        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q
                ->where('tracking_number','LIKE',"%$s%")
                ->orWhereHas('customer', fn($q2) => $q2->where('name','LIKE',"%$s%"))
            );
        }

        if ($f = $request->get('status')) $query->where('status', $f);
        if ($f = $request->get('shipment_type')) $query->where('shipment_type', $f);

        $shipments = $query->latest()->paginate(20)->withQueryString();
        $employees = User::where('status','active')->get();
        return view('shipments.index', compact('shipments','employees'));
    }

    public function create()
    {
        $customers  = Customer::where('status','active')->get();
        $quotations = Quotation::with('customer')->where('status','accepted')->get();
        $employees  = User::where('status','active')->get();
        return view('shipments.create', compact('customers','quotations','employees'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'shipment_type'     => 'required|in:air,sea',
            'customer_id'       => 'required|exists:customers,id',
            'quotation_id'      => 'nullable|exists:quotations,id',
            'origin_city'       => 'required|string|max:100',
            'destination_city'  => 'required|string|max:100',
            'cargo_description' => 'nullable|string',
            'weight_kg'         => 'nullable|numeric|min:0',
            'cbm'               => 'nullable|numeric|min:0',
            'pieces'            => 'nullable|integer|min:0',
            'freight_cost'      => 'required|numeric|min:0',
            'customs_cost'      => 'required|numeric|min:0',
            'handling_cost'     => 'nullable|numeric|min:0',
            'delivery_cost'     => 'nullable|numeric|min:0',
            'departure_date'    => 'nullable|date',
            'estimated_arrival' => 'nullable|date',
            'status'            => 'required|in:pending,in_warehouse,in_transit,customs_clearance,out_for_delivery,delivered,cancelled',
            'assigned_to'       => 'nullable|exists:users,id',
        ]);

        $data['total_cost'] = ($data['freight_cost'] ?? 0) + ($data['customs_cost'] ?? 0) +
                              ($data['handling_cost'] ?? 0) + ($data['delivery_cost'] ?? 0);
        $data['tracking_number'] = Shipment::generateTracking($data['shipment_type']);
        $data['created_by'] = auth()->id();

        $shipment = Shipment::create($data);

        ShipmentHistory::create([
            'shipment_id' => $shipment->id,
            'new_status'  => $data['status'],
            'notes'       => 'Shipment created',
            'changed_by'  => auth()->id(),
        ]);

        // Notify customer (via employee)
        if (!empty($data['assigned_to'])) {
            Notification::create([
                'user_id'      => $data['assigned_to'],
                'type'         => 'shipment_update',
                'title'        => 'New Shipment Assigned',
                'message'      => "Shipment {$shipment->tracking_number} assigned to you.",
                'related_type' => 'Shipment',
                'related_id'   => $shipment->id,
            ]);
        }

        AuditLog::log('shipment_created', $shipment);
        return redirect()->route('shipments.show', $shipment)->with('success', 'Shipment created. Tracking: '.$shipment->tracking_number);
    }

    public function show(Shipment $shipment)
    {
        $shipment->load(['customer','quotation','assignedTo','history.changedBy']);
        return view('shipments.show', compact('shipment'));
    }

    public function edit(Shipment $shipment)
    {
        $customers  = Customer::where('status','active')->get();
        $quotations = Quotation::with('customer')->get();
        $employees  = User::where('status','active')->get();
        return view('shipments.edit', compact('shipment','customers','quotations','employees'));
    }

    public function update(Request $request, Shipment $shipment)
    {
        $data = $request->validate([
            'origin_city'       => 'required|string|max:100',
            'destination_city'  => 'required|string|max:100',
            'cargo_description' => 'nullable|string',
            'weight_kg'         => 'nullable|numeric|min:0',
            'cbm'               => 'nullable|numeric|min:0',
            'pieces'            => 'nullable|integer|min:0',
            'freight_cost'      => 'required|numeric|min:0',
            'customs_cost'      => 'required|numeric|min:0',
            'handling_cost'     => 'nullable|numeric|min:0',
            'delivery_cost'     => 'nullable|numeric|min:0',
            'departure_date'    => 'nullable|date',
            'estimated_arrival' => 'nullable|date',
            'actual_arrival'    => 'nullable|date',
            'delivery_date'     => 'nullable|date',
            'assigned_to'       => 'nullable|exists:users,id',
        ]);

        $data['total_cost'] = ($data['freight_cost'] ?? 0) + ($data['customs_cost'] ?? 0) +
                              ($data['handling_cost'] ?? 0) + ($data['delivery_cost'] ?? 0);

        $old = $shipment->toArray();
        $shipment->update($data);
        AuditLog::log('shipment_updated', $shipment, $old, $data);
        return redirect()->route('shipments.show', $shipment)->with('success', 'Shipment updated.');
    }

    public function destroy(Shipment $shipment)
    {
        AuditLog::log('shipment_deleted', $shipment, $shipment->toArray());
        $shipment->delete();
        return redirect()->route('shipments.index')->with('success', 'Shipment deleted.');
    }

    public function updateStatus(Request $request, Shipment $shipment)
    {
        $data = $request->validate([
            'status'   => 'required|in:pending,in_warehouse,in_transit,customs_clearance,out_for_delivery,delivered,cancelled',
            'location' => 'nullable|string|max:200',
            'notes'    => 'nullable|string',
        ]);

        $old = $shipment->status;
        $shipment->update([
            'status' => $data['status'],
            'status_notes' => $data['notes'] ?? null,
            'actual_arrival' => $data['status'] === 'delivered' ? now() : $shipment->actual_arrival,
            'delivery_date' => $data['status'] === 'delivered' ? now()->toDateString() : $shipment->delivery_date,
        ]);

        ShipmentHistory::create([
            'shipment_id' => $shipment->id,
            'old_status'  => $old,
            'new_status'  => $data['status'],
            'location'    => $data['location'] ?? null,
            'notes'       => $data['notes'] ?? null,
            'changed_by'  => auth()->id(),
        ]);

        AuditLog::log('shipment_status_changed', $shipment, ['status'=>$old], ['status'=>$data['status']]);
        return response()->json(['success' => true, 'status' => $shipment->status_label]);
    }

    public function history(Shipment $shipment)
    {
        return response()->json($shipment->history()->with('changedBy')->get());
    }

    public function track(string $tracking)
    {
        $shipment = Shipment::where('tracking_number', $tracking)
            ->with(['customer','history.changedBy'])->firstOrFail();
        return view('shipments.track', compact('shipment'));
    }
}


// ============================================================
// app/Http/Controllers/EmployeeController.php
// ============================================================
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class EmployeeController extends Controller
{
    public function index()
    {
        $employees = User::where('role','employee')->latest()->paginate(20);
        return view('employees.index', compact('employees'));
    }

    public function create() { return view('employees.create'); }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users',
            'phone'    => 'nullable|string|max:20',
            'password' => 'required|min:8|confirmed',
        ]);

        $employee = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'phone'    => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role'     => 'employee',
            'status'   => 'active',
        ]);

        AuditLog::log('employee_created', $employee);
        return redirect()->route('employees.index')->with('success', 'Employee account created.');
    }

    public function show(User $employee)
    {
        $stats = [
            'customers'  => $employee->customers()->count(),
            'inquiries'  => $employee->inquiries()->count(),
            'confirmed'  => $employee->inquiries()->where('status','confirmed')->count(),
            'shipments'  => \App\Models\Shipment::where('assigned_to',$employee->id)->count(),
        ];
        return view('employees.show', compact('employee','stats'));
    }

    public function edit(User $employee) { return view('employees.edit', compact('employee')); }

    public function update(Request $request, User $employee)
    {
        $data = $request->validate([
            'name'   => 'required|string|max:100',
            'email'  => 'required|email|unique:users,email,'.$employee->id,
            'phone'  => 'nullable|string|max:20',
            'status' => 'required|in:active,inactive,suspended',
        ]);

        $old = $employee->toArray();
        $employee->update($data);
        AuditLog::log('employee_updated', $employee, $old, $data);
        return redirect()->route('employees.index')->with('success', 'Employee updated.');
    }

    public function destroy(User $employee)
    {
        $employee->update(['status' => 'inactive']);
        AuditLog::log('employee_disabled', $employee);
        return redirect()->route('employees.index')->with('success', 'Employee account disabled.');
    }

    public function toggleStatus(User $employee)
    {
        $employee->update(['status' => $employee->status === 'active' ? 'inactive' : 'active']);
        AuditLog::log('employee_status_toggled', $employee);
        return back()->with('success', 'Employee status updated.');
    }

    public function resetPassword(Request $request, User $employee)
    {
        $request->validate(['password' => 'required|min:8|confirmed']);
        $employee->update(['password' => Hash::make($request->password)]);
        AuditLog::log('employee_password_reset', $employee);
        return back()->with('success', 'Password reset successfully.');
    }
}


// ============================================================
// app/Http/Controllers/ReportController.php
// ============================================================
namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Quotation;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function index() { return view('reports.index'); }

    private function getDateRange(string $type, Request $request): array
    {
        return match($type) {
            'daily'   => [today(), today()],
            'weekly'  => [now()->startOfWeek(), now()->endOfWeek()],
            'monthly' => [now()->startOfMonth(), now()->endOfMonth()],
            'custom'  => [$request->get('from', today()), $request->get('to', today())],
            default   => [today(), today()],
        };
    }

    public function daily(Request $request)
    {
        [$from, $to] = $this->getDateRange('daily', $request);
        $data = $this->buildReport($from, $to);
        return view('reports.report', compact('data') + ['title' => 'Daily Report', 'period' => 'daily']);
    }

    public function weekly(Request $request)
    {
        [$from, $to] = $this->getDateRange('weekly', $request);
        $data = $this->buildReport($from, $to);
        return view('reports.report', compact('data') + ['title' => 'Weekly Report', 'period' => 'weekly']);
    }

    public function monthly(Request $request)
    {
        $month = $request->get('month', now()->format('Y-m'));
        $from = \Carbon\Carbon::parse($month.'-01')->startOfMonth();
        $to   = \Carbon\Carbon::parse($month.'-01')->endOfMonth();
        $data = $this->buildReport($from, $to);
        return view('reports.report', compact('data','month') + ['title' => 'Monthly Report', 'period' => 'monthly']);
    }

    private function buildReport($from, $to): array
    {
        return [
            'new_customers'   => Customer::whereBetween('created_at', [$from, $to->endOfDay()])->count(),
            'new_inquiries'   => Inquiry::whereBetween('created_at', [$from, $to->endOfDay()])->count(),
            'new_quotations'  => Quotation::whereBetween('created_at', [$from, $to->endOfDay()])->count(),
            'new_shipments'   => Shipment::whereBetween('created_at', [$from, $to->endOfDay()])->count(),
            'confirmed'       => Inquiry::whereBetween('created_at', [$from, $to->endOfDay()])->where('status','confirmed')->count(),
            'lost'            => Inquiry::whereBetween('created_at', [$from, $to->endOfDay()])->where('status','lost')->count(),
            'air_shipments'   => Shipment::whereBetween('created_at', [$from, $to->endOfDay()])->where('shipment_type','air')->count(),
            'sea_shipments'   => Shipment::whereBetween('created_at', [$from, $to->endOfDay()])->where('shipment_type','sea')->count(),
            'delivered'       => Shipment::whereBetween('created_at', [$from, $to->endOfDay()])->where('status','delivered')->count(),
            'revenue'         => Shipment::whereBetween('created_at', [$from, $to->endOfDay()])->sum('total_cost'),
            'from' => $from,
            'to'   => $to,
        ];
    }

    public function employee(Request $request)
    {
        $employees = User::where('role','employee')->with([
            'inquiries' => fn($q) => $q->select('id','assigned_to','status'),
            'customers' => fn($q) => $q->select('id','assigned_to'),
        ])->get()->map(function($emp) {
            return [
                'name'       => $emp->name,
                'email'      => $emp->email,
                'customers'  => $emp->customers->count(),
                'inquiries'  => $emp->inquiries->count(),
                'confirmed'  => $emp->inquiries->where('status','confirmed')->count(),
                'lost'       => $emp->inquiries->where('status','lost')->count(),
                'shipments'  => Shipment::where('assigned_to',$emp->id)->count(),
                'conversion' => $emp->inquiries->count() > 0
                    ? round($emp->inquiries->where('status','confirmed')->count() / $emp->inquiries->count() * 100, 1)
                    : 0,
            ];
        });

        return view('reports.employee', compact('employees'));
    }

    public function exportPdf(Request $request)
    {
        $period = $request->get('period', 'monthly');
        [$from, $to] = $this->getDateRange($period, $request);
        $data = $this->buildReport($from, $to);
        $company = \App\Models\Setting::pluck('value','key');
        $pdf = Pdf::loadView('reports.pdf', compact('data','company','period'));
        return $pdf->download("Report-{$period}-".now()->format('Y-m-d').".pdf");
    }
}


// ============================================================
// app/Http/Controllers/NotificationController.php
// ============================================================
namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = auth()->user()->notifications()->latest()->paginate(30);
        return view('notifications.index', compact('notifications'));
    }

    public function markRead(int $id)
    {
        auth()->user()->notifications()->where('id',$id)->update(['is_read'=>1,'read_at'=>now()]);
        return response()->json(['success'=>true]);
    }

    public function markAllRead()
    {
        auth()->user()->notifications()->where('is_read',0)->update(['is_read'=>1,'read_at'=>now()]);
        return back()->with('success','All notifications marked as read.');
    }

    public function count()
    {
        return response()->json(['count' => auth()->user()->unreadNotifications()->count()]);
    }
}


// ============================================================
// app/Http/Controllers/SettingsController.php
// ============================================================
namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    public function index()
    {
        $settings = \App\Models\Setting::pluck('value','key');
        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->except('_token','_method');
        foreach ($data as $key => $value) {
            \App\Models\Setting::where('key',$key)->update(['value' => $value]);
        }
        AuditLog::log('settings_updated');
        return back()->with('success','Settings saved successfully.');
    }

    public function backup()
    {
        // Trigger mysqldump via artisan or shell
        $file = storage_path('backups/backup-'.now()->format('Y-m-d-H-i-s').'.sql');
        $cmd  = sprintf(
            'mysqldump -u%s -p%s %s > %s',
            config('database.connections.mysql.username'),
            config('database.connections.mysql.password'),
            config('database.connections.mysql.database'),
            $file
        );
        exec($cmd);
        AuditLog::log('database_backup');
        return response()->download($file)->deleteFileAfterSend();
    }
}


// ============================================================
// app/Http/Controllers/AuditLogController.php
// ============================================================
namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->get('user_id'), fn($q,$v) => $q->where('user_id',$v))
            ->when($request->get('action'),  fn($q,$v) => $q->where('action','LIKE',"%$v%"))
            ->when($request->get('date'),    fn($q,$v) => $q->whereDate('created_at',$v))
            ->latest()->paginate(30)->withQueryString();

        $users = \App\Models\User::all();
        return view('audit-logs.index', compact('logs','users'));
    }
}
