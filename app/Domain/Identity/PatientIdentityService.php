<?php

namespace App\Domain\Identity;

use App\Domain\Governance\AuditLogger;
use App\Models\Patient;
use App\Models\PatientConsent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PatientIdentityService
{
    /**
     * Normalize phone numbers to E.164 format (defaults to Pakistan +92 for 03xx local numbers).
     */
    public function normalizePhone(?string $raw, string $defaultCountryCode = 'PK'): ?string
    {
        if (! $raw) {
            return null;
        }

        $trimmed = trim($raw);
        $hasPlus = str_starts_with($trimmed, '+');
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            return '+' . substr($digits, 2);
        }

        if ($hasPlus) {
            return '+' . $digits;
        }

        if ($defaultCountryCode === 'PK') {
            if (str_starts_with($digits, '0') && strlen($digits) === 11) {
                return '+92' . substr($digits, 1);
            }
            if (str_starts_with($digits, '3') && strlen($digits) === 10) {
                return '+92' . $digits;
            }
            if (str_starts_with($digits, '92') && strlen($digits) === 12) {
                return '+' . $digits;
            }
        }

        return '+' . $digits;
    }

    /**
     * Resolve an existing canonical Patient by normalized E.164 phone or email,
     * or create a new Patient with a unique MRN (prevents duplicate personal records).
     */
    public function resolveOrCreate(array $attributes, ?int $actorId = null): Patient
    {
        $countryCode = strtoupper((string) ($attributes['country_code'] ?? 'PK'));
        $phoneE164 = $this->normalizePhone($attributes['phone'] ?? $attributes['phone_e164'] ?? null, $countryCode);
        $whatsappE164 = $this->normalizePhone($attributes['whatsapp'] ?? $attributes['whatsapp_e164'] ?? null, $countryCode) ?? $phoneE164;
        $email = isset($attributes['email']) && trim((string) $attributes['email']) !== ''
            ? strtolower(trim((string) $attributes['email']))
            : null;

        $patient = null;
        if ($phoneE164) {
            $patient = Patient::where('phone_e164', $phoneE164)->first();
        }
        if (! $patient && $email) {
            $patient = Patient::where('email', $email)->first();
        }

        if ($patient) {
            $updates = [];
            if (empty($patient->email) && $email) {
                $updates['email'] = $email;
            }
            if (empty($patient->phone_e164) && $phoneE164) {
                $updates['phone_e164'] = $phoneE164;
            }
            if (empty($patient->city) && ! empty($attributes['city'])) {
                $updates['city'] = $attributes['city'];
            }
            if (empty($patient->date_of_birth) && ! empty($attributes['date_of_birth'])) {
                $updates['date_of_birth'] = $attributes['date_of_birth'];
            }
            if (empty($patient->gender) && ! empty($attributes['gender'])) {
                $updates['gender'] = $attributes['gender'];
            }
            if (! empty($attributes['patient_type']) && $attributes['patient_type'] === 'international') {
                $updates['patient_type'] = 'international';
                $updates['country_code'] = $countryCode;
            }
            if (! empty($updates)) {
                $updates['updated_by'] = $actorId;
                $patient->update($updates);
            }
            return $patient;
        }

        $patient = Patient::create([
            'mrn' => $this->generateMrn(),
            'full_name' => trim((string) ($attributes['full_name'] ?? $attributes['name'] ?? 'Patient')),
            'phone_e164' => $phoneE164,
            'whatsapp_e164' => $whatsappE164,
            'email' => $email,
            'date_of_birth' => $attributes['date_of_birth'] ?? null,
            'gender' => $attributes['gender'] ?? null,
            'country_code' => $countryCode,
            'city' => $attributes['city'] ?? null,
            'preferred_language' => $attributes['preferred_language'] ?? 'en',
            'patient_type' => $attributes['patient_type'] ?? ($countryCode !== 'PK' ? 'international' : 'local'),
            'medical_history_enc' => $attributes['medical_history'] ?? null,
            'allergies_enc' => $attributes['allergies'] ?? null,
            'created_by' => $actorId,
        ]);

        AuditLogger::record('patient_created', $patient, null, [
            'mrn' => $patient->mrn,
            'patient_type' => $patient->patient_type,
        ], $actorId);

        return $patient;
    }

    public function recordConsent(
        Patient $patient,
        string $consentType,
        string $policyVersion = '2026.1',
        ?string $contextType = null,
        ?int $contextId = null
    ): PatientConsent {
        $req = request();

        return PatientConsent::create([
            'patient_id' => $patient->id,
            'consent_type' => $consentType,
            'policy_version' => $policyVersion,
            'context_type' => $contextType,
            'context_id' => $contextId,
            'ip_address' => $req?->ip(),
            'user_agent' => $req ? substr((string) $req->userAgent(), 0, 500) : null,
            'accepted_at' => now(),
        ]);
    }

    public function mergePatients(Patient $source, Patient $target, int $actorId): Patient
    {
        if ($source->id === $target->id) {
            return $target;
        }

        return DB::transaction(function () use ($source, $target, $actorId) {
            $source->appointments()->update(['patient_id' => $target->id]);
            $source->inquiries()->update(['patient_id' => $target->id]);
            $source->internationalCases()->update(['patient_id' => $target->id]);
            $source->consents()->update(['patient_id' => $target->id]);
            $source->documents()->update(['patient_id' => $target->id]);

            // Avoid unique(camp_id, patient_id) collisions during merge
            $existingCampIds = $target->campRegistrations()->pluck('camp_id')->all();
            $source->campRegistrations()->whereNotIn('camp_id', $existingCampIds)->update(['patient_id' => $target->id]);

            AuditLogger::record('patient_merged', $target, ['merged_source_id' => $source->id, 'merged_source_mrn' => $source->mrn], ['target_mrn' => $target->mrn], $actorId);

            $source->update(['phone_e164' => null, 'updated_by' => $actorId]);
            $source->delete();

            return $target->fresh();
        });
    }

    public function generateMrn(): string
    {
        $year = now()->format('Y');
        do {
            $mrn = 'MRN-' . $year . '-' . strtoupper(Str::random(6));
        } while (Patient::withTrashed()->where('mrn', $mrn)->exists());

        return $mrn;
    }
}
