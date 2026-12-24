<?php

namespace App\Domain\Governance;

use App\Models\AuditLog;
use App\Models\BeforeAfterCase;
use App\Models\Patient;
use App\Models\PatientDocument;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Privacy Governance Service: Access History, Authorized Data Export, Erasure/Anonymization, and Retention Enforcement.
 */
class PatientPrivacyService
{
    public function __construct(
        private readonly PrivateVaultService $vault,
        private readonly MediaUploadService $media,
    ) {}

    /**
     * Retrieve immutable patient-data access history (views, updates, downloads, exports, erasures).
     */
    public function accessHistory(Patient $patient, int $limit = 50): Collection
    {
        $docIds = $patient->documents()->withTrashed()->pluck('id')->all();

        return AuditLog::with('actor:id,name,email')
            ->where(function ($q) use ($patient, $docIds) {
                $q->where(fn ($sub) => $sub->where('subject_type', Patient::class)->where('subject_id', $patient->id));
                if (! empty($docIds)) {
                    $q->orWhere(fn ($sub) => $sub->where('subject_type', PatientDocument::class)->whereIn('subject_id', $docIds));
                }
            })
            ->latest('created_at')
            ->take($limit)
            ->get();
    }

    /**
     * Authorized structured export of a patient's record (enforces backend RBAC + audits export).
     *
     * @return array<string, mixed>
     */
    public function exportPatientData(Patient $patient, User $actor): array
    {
        AccessControlGuard::requirePatientAccess($actor, $patient, true);

        $patient->load([
            'consents',
            'appointments.service:id,title',
            'appointments.specialist:id,name',
            'inquiries',
            'internationalCases',
            'campRegistrations.camp:id,title,city,start_date',
            'documents',
        ]);

        AuditLogger::record('patient_data_exported', $patient, null, [
            'mrn' => $patient->mrn,
            'exported_by' => $actor->email,
        ], $actor->id);

        return [
            'export_metadata' => [
                'clinic' => 'Maxcare Clinics',
                'exported_at' => now()->toIso8601String(),
                'data_classification' => DataClassification::TIER_MEDICAL,
                'ai_restriction_notice' => 'Strictly confidential healthcare record. Prohibited for AI training, advertising, or unauthorized redistribution.',
            ],
            'identity_and_contact' => [
                'mrn' => $patient->mrn,
                'full_name' => $patient->full_name,
                'phone_e164' => $patient->phone_e164,
                'whatsapp_e164' => $patient->whatsapp_e164,
                'email' => $patient->email,
                'date_of_birth' => $patient->date_of_birth?->toDateString(),
                'gender' => $patient->gender,
                'city' => $patient->city,
                'country_code' => $patient->country_code,
                'patient_type' => $patient->patient_type,
            ],
            'clinical_summary' => [
                'medical_history' => $patient->medical_history_enc,
                'allergies' => $patient->allergies_enc,
            ],
            'consents' => $patient->consents->map(fn ($c) => [
                'consent_type' => $c->consent_type,
                'policy_version' => $c->policy_version,
                'accepted_at' => $c->accepted_at?->toIso8601String(),
                'revoked_at' => $c->revoked_at?->toIso8601String(),
            ])->values()->all(),
            'appointments' => $patient->appointments->map(fn ($a) => [
                'reference_no' => $a->reference_no,
                'date' => $a->appointment_date,
                'slot' => $a->appointment_time_slot,
                'service' => $a->service?->title,
                'specialist' => $a->specialist?->name,
                'status' => $a->status,
            ])->values()->all(),
            'camp_registrations' => $patient->campRegistrations->map(fn ($r) => [
                'registration_no' => $r->registration_no,
                'camp' => $r->camp?->title,
                'city' => $r->camp?->city,
                'status' => $r->status,
                'checked_in_at' => $r->checked_in_at?->toIso8601String(),
            ])->values()->all(),
            'documents_inventory' => $patient->documents->map(fn ($d) => [
                'id' => $d->id,
                'category' => $d->category,
                'filename' => $d->original_filename_enc,
                'mime_type' => $d->mime_type,
                'size_bytes' => $d->size_bytes,
                'encrypted_at_rest' => (bool) $d->is_encrypted,
                'retention_until' => $d->retention_until?->toDateString(),
            ])->values()->all(),
        ];
    }

    /**
     * Privacy Erasure / Anonymization Workflow:
     * Purges private documents, revokes gallery consents, scrubs PII/PHI, preserves referential audit integrity.
     */
    public function anonymizePatient(Patient $patient, User $actor, string $reason): void
    {
        AccessControlGuard::requireSuperAdmin($actor);

        DB::transaction(function () use ($patient, $actor, $reason) {
            // 1. Purge all private encrypted medical documents from storage
            foreach ($patient->documents()->get() as $doc) {
                $this->vault->purge($doc, 'patient_privacy_erasure');
            }

            // 2. Withdraw any consent-based before/after transformations & remove public copies
            $cases = BeforeAfterCase::where('patient_id', $patient->id)->get();
            foreach ($cases as $case) {
                $this->media->deletePublicImage($case->before_image_path);
                $this->media->deletePublicImage($case->after_image_path);
                $case->update([
                    'is_active' => false,
                    'publish_status' => 'withdrawn',
                    'consent_withdrawn_at' => now(),
                ]);
            }

            // 3. Revoke active consents
            $patient->consents()->whereNull('revoked_at')->update(['revoked_at' => now()]);

            // 4. Scrub PII & encrypted PHI while keeping non-identifying MRN reference for financial/audit integrity
            $anonTag = 'ANON-' . strtoupper(Str::random(10));
            $patient->forceFill([
                'full_name' => 'Anonymized Patient (' . $patient->mrn . ')',
                'phone_e164' => $anonTag,
                'whatsapp_e164' => null,
                'email' => null,
                'date_of_birth' => null,
                'gender' => null,
                'city' => null,
                'medical_history_enc' => null,
                'allergies_enc' => null,
                'erasure_requested_at' => $patient->erasure_requested_at ?? now(),
                'anonymized_at' => now(),
                'updated_by' => $actor->id,
            ])->save();

            // Scrub mirrored legacy PII fields on appointments and enquiries
            $patient->appointments()->update([
                'patient_name' => 'Anonymized Patient',
                'patient_phone' => $anonTag,
                'patient_email' => 'anonymized@redacted.invalid',
                'patient_notes' => null,
                'patient_notes_enc' => null,
            ]);
            $patient->inquiries()->update([
                'patient_name' => 'Anonymized Patient',
                'patient_phone' => $anonTag,
                'email' => null,
                'message' => null,
                'message_enc' => null,
            ]);

            $patient->delete(); // Soft-delete after anonymization

            AuditLogger::record('patient_privacy_erasure', $patient, null, [
                'mrn' => $patient->mrn,
                'reason' => $reason,
                'anonymized_at' => now()->toIso8601String(),
            ], $actor->id);
        });
    }

    /**
     * Automated Data Retention Enforcement (purges expired clinical documents & stale password reset tokens).
     *
     * @return array{expired_documents: int, expired_reset_tokens: int, dry_run: bool}
     */
    public function enforceRetentionPolicies(bool $dryRun = false): array
    {
        $expiredDocs = PatientDocument::whereNotNull('retention_until')
            ->where('retention_until', '<=', now())
            ->get();

        $expiredTokensQuery = DB::table('password_reset_tokens')
            ->where('created_at', '<=', now()->subMinutes(30));
        $expiredTokenCount = $expiredTokensQuery->count();

        if (! $dryRun) {
            foreach ($expiredDocs as $doc) {
                $this->vault->purge($doc, 'automated_retention_expiry');
            }
            $expiredTokensQuery->delete();

            AuditLogger::record('retention_policy_executed', null, null, [
                'purged_documents' => $expiredDocs->count(),
                'purged_reset_tokens' => $expiredTokenCount,
            ]);
        }

        return [
            'expired_documents' => $expiredDocs->count(),
            'expired_reset_tokens' => $expiredTokenCount,
            'dry_run' => $dryRun,
        ];
    }
}
