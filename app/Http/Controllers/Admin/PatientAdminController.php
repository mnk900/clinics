<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Domain\Governance\DataClassification;
use App\Domain\Governance\PatientPrivacyService;
use App\Domain\Governance\PrivateVaultService;
use App\Domain\Identity\PatientIdentityService;
use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\PatientDocument;
use Illuminate\Http\Request;

class PatientAdminController extends Controller
{
    public function __construct(
        private readonly PrivateVaultService $vault,
        private readonly PatientIdentityService $identity,
        private readonly PatientPrivacyService $privacy,
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Patient::class);

        $user = $request->user();
        $query = Patient::withCount(['appointments', 'inquiries', 'internationalCases', 'campRegistrations']);

        // Doctor scoped to assigned patients only
        if ($user->hasAnyRole(['Doctor/Clinician', 'Doctor']) && ! $user->hasAnyRole(['Super Administrator', 'Super Admin', 'Receptionist', 'Clinic Staff / Receptionist', 'Appointment Coordinator'])) {
            $specId = $user->specialist?->id ?? -1;
            $query->where(function ($q) use ($specId) {
                $q->whereHas('appointments', fn ($a) => $a->where('specialist_id', $specId))
                    ->orWhereHas('internationalCases', fn ($ic) => $ic->where('assigned_specialist_id', $specId));
            });
        }

        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('mrn', 'like', "%{$s}%")
                    ->orWhere('full_name', 'like', "%{$s}%")
                    ->orWhere('phone_e164', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%");
            });
        }

        if ($request->filled('patient_type')) {
            $query->where('patient_type', $request->input('patient_type'));
        }

        $patients = $query->latest()->paginate(20)->withQueryString();
        return view('admin.patients.index', compact('patients'));
    }

    public function show(Request $request, Patient $patient)
    {
        $this->authorize('view', $patient);

        $canViewPhi = $request->user()->can('viewClinicalPhi', $patient);
        $patient->load(['appointments.service', 'appointments.specialist', 'inquiries', 'internationalCases.quotations', 'campRegistrations.camp', 'consents', 'documents']);

        $signedDocumentUrls = [];
        $accessHistory = collect();

        if ($canViewPhi) {
            AuditLogger::record('phi_viewed', $patient, null, ['mrn' => $patient->mrn]);
            foreach ($patient->documents as $doc) {
                $signedDocumentUrls[$doc->id] = $this->vault->temporarySignedDownloadUrl($doc, 10);
            }
            $accessHistory = $this->privacy->accessHistory($patient, 30);
        }

        return view('admin.patients.show', compact('patient', 'canViewPhi', 'signedDocumentUrls', 'accessHistory'));
    }

    public function updateClinicalNotes(Request $request, Patient $patient)
    {
        $this->authorize('viewClinicalPhi', $patient);

        $validated = $request->validate([
            'medical_history' => 'nullable|string|max:5000',
            'allergies' => 'nullable|string|max:2000',
        ]);

        $patient->update([
            'medical_history_enc' => $validated['medical_history'] ?? null,
            'allergies_enc' => $validated['allergies'] ?? null,
            'updated_by' => $request->user()->id,
        ]);

        AuditLogger::record('phi_updated', $patient, null, ['mrn' => $patient->mrn]);

        return back()->with('success', 'Encrypted clinical notes updated securely.');
    }

    public function uploadDocument(Request $request, Patient $patient)
    {
        $this->authorize('viewClinicalPhi', $patient);

        $validated = $request->validate([
            'document' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
            'category' => 'required|in:opg_xray,cbct,clinical_photo,prescription,treatment_plan,quotation_pdf,consent_form,lab_report',
            'visible_to_patient' => 'nullable|boolean',
        ]);

        $this->vault->store(
            $request->file('document'),
            $patient,
            $validated['category'],
            Patient::class,
            $patient->id,
            $request->user()->id,
            $request->boolean('visible_to_patient')
        );

        return back()->with('success', 'Document encrypted and saved to Private Vault.');
    }

    public function downloadDocument(Request $request, PatientDocument $document)
    {
        $this->authorize('view', $document);

        return $this->vault->download($document, $request->user());
    }

    public function signedDownloadDocument(Request $request, PatientDocument $document)
    {
        $this->authorize('view', $document);

        return $this->vault->download($document, $request->user());
    }

    public function exportRecord(Request $request, Patient $patient)
    {
        $this->authorize('viewClinicalPhi', $patient);

        $payload = $this->privacy->exportPatientData($patient, $request->user());
        $filename = 'patient-export-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $patient->mrn) . '.json';

        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'X-Robots-Tag' => DataClassification::AI_POLICY['private_robots_header'],
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    public function anonymize(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:500',
        ]);

        $this->privacy->anonymizePatient($patient, $request->user(), $validated['reason']);

        return redirect()->route('admin.patients.index')
            ->with('success', "Patient record {$patient->mrn} has been anonymized and private clinical documents purged.");
    }

    public function merge(Request $request)
    {
        $this->authorize('merge', Patient::class);

        $validated = $request->validate([
            'source_patient_id' => 'required|exists:patients,id|different:target_patient_id',
            'target_patient_id' => 'required|exists:patients,id',
        ]);

        $source = Patient::findOrFail($validated['source_patient_id']);
        $target = Patient::findOrFail($validated['target_patient_id']);
        $this->identity->mergePatients($source, $target, $request->user()->id);

        return redirect()->route('admin.patients.show', $target)->with('success', "Merged {$source->mrn} into {$target->mrn} cleanly.");
    }
}
