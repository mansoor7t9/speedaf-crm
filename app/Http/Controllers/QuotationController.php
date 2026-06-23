<?php
// QuotationController.php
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
        $user  = auth()->user();
        $query = Quotation::with(['customer', 'createdBy']);
        if (!$user->isAdmin()) $query->where('created_by', $user->id);
        if ($s = $request->get('search')) {
            $query->where(fn($q) => $q->where('quotation_number', 'LIKE', "%$s%")
                ->orWhereHas('customer', fn($q2) => $q2->where('name', 'LIKE', "%$s%")));
        }
        if ($f = $request->get('status'))       $query->where('status', $f);
        if ($f = $request->get('service_type')) $query->where('service_type', $f);
        $quotations = $query->latest()->paginate(20)->withQueryString();
        return view('quotations.index', compact('quotations'));
    }

    public function create()
    {
        $customers = Customer::where('status', 'active')->get();
        $inquiries = Inquiry::with('customer')->whereIn('status', ['follow_up', 'negotiation'])->get();
        return view('quotations.create', compact('customers', 'inquiries'));
    }

    public function createFromInquiry(Inquiry $inquiry)
    {
        $customers = Customer::where('status', 'active')->get();
        $inquiries = Inquiry::with('customer')->whereIn('status', ['follow_up', 'negotiation'])->get();
        return view('quotations.create', compact('customers', 'inquiries', 'inquiry'));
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

        $data['total_amount']      = max(0, ($data['freight_charges'] + $data['customs_charges'] + $data['handling_charges'] + $data['delivery_charges'] + ($data['other_charges'] ?? 0)) - ($data['discount'] ?? 0));
        $data['quotation_number']  = Quotation::generateNumber();
        $data['created_by']        = auth()->id();

        $quotation = Quotation::create($data);
        AuditLog::log('quotation_created', $quotation);
        return redirect()->route('quotations.show', $quotation)->with('success', 'Quotation created.');
    }

    public function show(Quotation $quotation)
    {
        $quotation->load(['customer', 'inquiry', 'createdBy']);
        return view('quotations.show', compact('quotation'));
    }

    public function edit(Quotation $quotation)
    {
        $customers = Customer::where('status', 'active')->get();
        $inquiries = Inquiry::with('customer')->get();
        return view('quotations.edit', compact('quotation', 'customers', 'inquiries'));
    }

    public function update(Request $request, Quotation $quotation)
    {
        $data = $request->validate([
            'service_type'     => 'required|in:air_cargo,sea_cargo',
            'origin_city'      => 'required|string|max:100',
            'destination_city' => 'required|string|max:100',
            'freight_charges'  => 'required|numeric|min:0',
            'customs_charges'  => 'required|numeric|min:0',
            'handling_charges' => 'required|numeric|min:0',
            'delivery_charges' => 'required|numeric|min:0',
            'other_charges'    => 'nullable|numeric|min:0',
            'discount'         => 'nullable|numeric|min:0',
            'validity_date'    => 'nullable|date',
            'terms_conditions' => 'nullable|string',
            'notes'            => 'nullable|string',
            'status'           => 'required|in:draft,sent,accepted,rejected,expired',
        ]);
        $data['total_amount'] = max(0, ($data['freight_charges'] + $data['customs_charges'] + $data['handling_charges'] + $data['delivery_charges'] + ($data['other_charges'] ?? 0)) - ($data['discount'] ?? 0));
        $old = $quotation->toArray();
        $quotation->update($data);
        AuditLog::log('quotation_updated', $quotation, $old, $data);
        return redirect()->route('quotations.show', $quotation)->with('success', 'Quotation updated.');
    }

    public function destroy(Quotation $quotation)
    {
        $quotation->delete();
        return redirect()->route('quotations.index')->with('success', 'Quotation deleted.');
    }

    public function updateStatus(Request $request, Quotation $quotation)
    {
        $data = $request->validate(['status' => 'required|in:draft,sent,accepted,rejected,expired']);
        $quotation->update($data);
        return response()->json(['success' => true]);
    }

    public function exportPdf(Quotation $quotation)
    {
        $quotation->load(['customer', 'createdBy']);
        $company = Setting::pluck('value', 'key');
        $pdf     = Pdf::loadView('quotations.pdf', compact('quotation', 'company'));
        return $pdf->download("Quotation-{$quotation->quotation_number}.pdf");
    }
}
