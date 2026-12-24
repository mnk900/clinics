<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Domain\International\QuotationService;
use App\Http\Controllers\Controller;
use App\Models\InternationalCase;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\Specialist;
use App\Models\User;
use Illuminate\Http\Request;

class InternationalAdminController extends Controller
{
    public function __construct(
        private readonly QuotationService $quotationService
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $query = InternationalCase::with(['patient', 'primaryService', 'specialist', 'coordinator', 'quotations']);

        if ($user->hasAnyRole(['Doctor/Clinician', 'Doctor']) && ! $user->hasAnyRole(['Super Administrator', 'Super Admin', 'International Patient Coordinator'])) {
            $query->where('assigned_specialist_id', $user->specialist?->id ?? -1);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $cases = $query->latest()->paginate(15)->withQueryString();
        $specialists = Specialist::where('is_active', true)->orderBy('name')->get();
        $coordinators = User::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('admin.international.index', compact('cases', 'specialists', 'coordinators'));
    }

    public function show(InternationalCase $internationalCase)
    {
        $internationalCase->load(['patient', 'primaryService', 'specialist', 'coordinator', 'quotations.items', 'quotations.clinicalVerifier', 'quotations.approver', 'documents']);
        $services = Service::publicVisible()->orderBy('title')->get();
        $specialists = Specialist::where('is_active', true)->orderBy('name')->get();

        AuditLogger::record('phi_viewed', $internationalCase, null, ['case_no' => $internationalCase->case_no]);

        return view('admin.international.show', compact('internationalCase', 'services', 'specialists'));
    }

    public function updateCase(Request $request, InternationalCase $internationalCase)
    {
        $validated = $request->validate([
            'assigned_specialist_id' => 'nullable|exists:specialists,id',
            'coordinator_id' => 'nullable|exists:users,id',
            'status' => 'required|in:intake,clinical_review,quotation_draft,quotation_sent,accepted,travel_scheduled,in_treatment,post_op_followup,closed',
            'estimated_stay_days' => 'nullable|integer|min:1|max:90',
        ]);

        $internationalCase->update(array_merge($validated, ['updated_by' => $request->user()->id]));
        AuditLogger::record('international_case_updated', $internationalCase, null, $validated);

        return back()->with('success', "Case {$internationalCase->case_no} updated.");
    }

    public function storeQuotation(Request $request, InternationalCase $internationalCase)
    {
        $validated = $request->validate([
            'currency_code' => 'required|in:USD,GBP,EUR,AED,SAR,PKR',
            'discount_amount' => 'nullable|numeric|min:0',
            'valid_until' => 'required|date|after:today',
            'clinical_assumptions' => 'nullable|string|max:2000',
            'inclusions_exclusions' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:255',
            'items.*.item_type' => 'nullable|in:procedure,diagnostic,medication,hotel,transfer,other',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.service_id' => 'nullable|exists:services,id',
        ]);

        $created = $this->quotationService->createDraft($internationalCase, $validated, $validated['items'], $request->user());

        return back()->with('success', "Quotation {$created['quotation']->quote_no} drafted (awaiting clinical verification & approval).");
    }

    public function verifyQuotation(Request $request, Quotation $quotation)
    {
        try {
            $this->quotationService->verifyClinically($quotation, $request->user());
            return back()->with('success', "Quotation {$quotation->quote_no} clinically verified by {$request->user()->name}. Ready for commercial approval.");
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['quotation' => $e->getMessage()]);
        }
    }

    public function approveAndSendQuotation(Request $request, Quotation $quotation)
    {
        try {
            $issued = $this->quotationService->approveAndIssue($quotation, $request->user());
            return back()->with('success', "Quotation {$quotation->quote_no} approved & sent! Shareable patient link: {$issued['url']}");
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['quotation' => $e->getMessage()]);
        }
    }
}
