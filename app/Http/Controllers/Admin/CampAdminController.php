<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Camp;
use App\Models\CampRegistration;
use App\Models\CampScreening;
use App\Models\CampStaffAssignment;
use App\Models\Inquiry;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CampAdminController extends Controller
{
    public function index()
    {
        $camps = Camp::withCount([
            'registrations',
            'registrations as checked_in_count' => fn ($q) => $q->whereNotNull('checked_in_at'),
            'registrations as referred_count' => fn ($q) => $q->whereNotNull('referral_enquiry_id'),
        ])->latest('start_date')->get();

        $managers = User::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('admin.camps.index', compact('camps', 'managers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:191',
            'camp_type' => 'required|in:dental,medical,aesthetic,combined',
            'partner_organization' => 'nullable|string|max:191',
            'description' => 'nullable|string|max:2000',
            'venue_name' => 'required|string|max:191',
            'venue_address' => 'required|string|max:500',
            'city' => 'required|string|max:80',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'max_capacity' => 'nullable|integer|min:1',
            'status' => 'required|in:draft,published,registration_open,active,completed,archived',
            'camp_manager_id' => 'nullable|exists:users,id',
        ]);

        $slug = Str::slug($validated['title']);
        $c = 2;
        while (Camp::withTrashed()->where('slug', $slug)->exists()) {
            $slug = Str::slug($validated['title']) . '-' . $c++;
        }

        $camp = Camp::create([
            'code' => 'CMP-' . now()->format('Y') . '-' . strtoupper(Str::random(4)),
            'slug' => $slug,
            'title' => $validated['title'],
            'camp_type' => $validated['camp_type'],
            'partner_organization' => $validated['partner_organization'] ?? null,
            'description' => $validated['description'] ?? null,
            'venue_name' => $validated['venue_name'],
            'venue_address' => $validated['venue_address'],
            'city' => $validated['city'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'start_time' => $validated['start_time'] . ':00',
            'end_time' => $validated['end_time'] . ':00',
            'max_capacity' => $validated['max_capacity'] ?? null,
            'public_qr_token' => Str::uuid()->toString(),
            'status' => $validated['status'],
            'camp_manager_id' => $validated['camp_manager_id'] ?? $request->user()->id,
            'created_by' => $request->user()->id,
        ]);

        AuditLogger::record('camp_created', $camp, null, ['code' => $camp->code, 'status' => $camp->status]);

        return back()->with('success', "Medical camp '{$camp->title}' created ({$camp->code}).");
    }

    public function show(Camp $camp)
    {
        $camp->load([
            'staffAssignments.user',
            'registrations' => fn ($q) => $q->with(['patient', 'screening.recommendedService', 'referralEnquiry'])->latest(),
        ]);
        $staffUsers = User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']);
        $services = Service::publicVisible()->orderBy('title')->get();

        return view('admin.camps.show', compact('camp', 'staffUsers', 'services'));
    }

    public function updateStatus(Request $request, Camp $camp)
    {
        $validated = $request->validate([
            'status' => 'required|in:draft,published,registration_open,active,completed,archived',
        ]);
        $camp->update(['status' => $validated['status'], 'updated_by' => $request->user()->id]);
        AuditLogger::record('camp_status_updated', $camp, null, $validated);

        return back()->with('success', "Camp status updated to {$validated['status']}.");
    }

    public function assignStaff(Request $request, Camp $camp)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'assignment_role' => 'required|in:manager,registration_staff,clinician,triage',
        ]);

        CampStaffAssignment::updateOrCreate(
            ['camp_id' => $camp->id, 'user_id' => $validated['user_id']],
            [
                'assignment_role' => $validated['assignment_role'],
                'assigned_by' => $request->user()->id,
                'assigned_at' => now(),
            ]
        );

        AuditLogger::record('camp_staff_assigned', $camp, null, $validated);

        return back()->with('success', 'Staff member assigned to camp.');
    }

    public function storeScreening(Request $request, CampRegistration $registration)
    {
        $validated = $request->validate([
            'screening_notes' => 'required|string|max:2000',
            'urgency_level' => 'required|in:routine,priority,urgent',
            'recommended_service_id' => 'nullable|exists:services,id',
            'clinic_referral_recommended' => 'nullable|boolean',
        ]);

        $screening = CampScreening::updateOrCreate(
            ['camp_registration_id' => $registration->id],
            [
                'clinician_id' => $request->user()->id,
                'screening_notes_enc' => $validated['screening_notes'],
                'urgency_level' => $validated['urgency_level'],
                'recommended_service_id' => $validated['recommended_service_id'] ?? null,
                'clinic_referral_recommended' => $request->boolean('clinic_referral_recommended'),
                'screened_at' => now(),
            ]
        );

        $registration->update(['status' => 'screened']);
        AuditLogger::record('screening_recorded', $screening, null, ['registration_no' => $registration->registration_no]);

        return back()->with('success', "Clinical screening saved for {$registration->registration_no}.");
    }

    public function referToClinic(Request $request, CampRegistration $registration)
    {
        if ($registration->referral_enquiry_id) {
            return back()->with('success', 'Visitor was already referred to the Main Clinic CRM.');
        }

        $registration->load(['camp', 'patient', 'screening']);

        $enquiry = Inquiry::create([
            'reference_no' => 'ENQ-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4)),
            'patient_id' => $registration->patient_id,
            'patient_name' => $registration->patient?->full_name ?? 'Camp Visitor',
            'patient_phone' => $registration->patient?->phone_e164 ?? '',
            'email' => $registration->patient?->email,
            'service_id' => $registration->screening?->recommended_service_id,
            'source_channel' => 'camp_referral',
            'enquiry_type' => 'clinical',
            'priority' => $registration->screening?->urgency_level === 'urgent' ? 'urgent' : 'high',
            'message_enc' => "Referred from camp: {$registration->camp->title} ({$registration->registration_no}).",
            'status' => 'new',
            'sla_due_at' => now()->addHours(2),
            'created_by' => $request->user()->id,
        ]);

        $registration->update([
            'referral_enquiry_id' => $enquiry->id,
            'status' => 'referred',
        ]);

        AuditLogger::record('camp_referred_to_clinic', $registration, null, ['enquiry_ref' => $enquiry->reference_no]);

        return back()->with('success', "Visitor referred to Main Clinic CRM ({$enquiry->reference_no}) using the same canonical patient record.");
    }
}
