<?php

namespace App\Domain\CheckIn;

use App\Domain\Governance\AuditLogger;
use App\Models\Appointment;
use App\Models\CampRegistration;
use App\Models\CampStaffAssignment;
use App\Models\QrCheckin;
use App\Models\QrToken;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QrTokenService
{
    private function signingKey(): string
    {
        return hash('sha256', (string) config('app.key') . '|maxcare_qr_v1');
    }

    /**
     * Issue a tamper-proof opaque HMAC-signed QR token (zero internal DB IDs or PII embedded).
     */
    public function issue(string $subjectType, int $subjectId, Carbon $expiresAt): array
    {
        $tokenId = Str::uuid()->toString();
        $signature = hash_hmac(
            'sha256',
            "{$tokenId}|{$subjectType}|{$subjectId}|{$expiresAt->timestamp}",
            $this->signingKey()
        );
        $payload = 'v1.' . $tokenId . '.' . substr($signature, 0, 32);

        $qrToken = QrToken::create([
            'token_id' => $tokenId,
            'token_hash' => hash('sha256', $payload),
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'status' => 'active',
            'expires_at' => $expiresAt,
            'scan_count' => 0,
        ]);

        return [
            'model' => $qrToken,
            'payload' => $payload,
        ];
    }

    /**
     * Inspect a QR token without mutating attendance so camp staff can verify visitor details before confirming check-in.
     */
    public function inspectToken(string $payload, User $scanner, ?int $expectedCampId = null): array
    {
        $validated = $this->validateTokenFormatAndSignature($payload, $scanner);
        if (! isset($validated['qrToken'])) {
            return $validated;
        }

        /** @var QrToken $qrToken */
        $qrToken = $validated['qrToken'];

        if ($qrToken->subject_type !== 'camp_registration') {
            return [
                'status' => 'ready',
                'http_code' => 200,
                'message' => 'Appointment QR pass validated. Confirm check-in below.',
                'data' => ['subject_type' => $qrToken->subject_type, 'qr_payload' => trim($payload)],
            ];
        }

        $reg = CampRegistration::with(['camp', 'patient', 'serviceCategory', 'service'])->find($qrToken->subject_id);
        if (! $reg || ! $reg->camp) {
            return ['status' => 'not_found', 'http_code' => 404, 'message' => 'Registration not found.'];
        }

        if (! $this->canStaffAccessCamp($scanner, $reg->camp_id)) {
            $this->logScan($qrToken, $scanner, 'unauthorized_camp', null);

            return ['status' => 'unauthorized_camp', 'http_code' => 403, 'message' => 'You are not assigned to check in visitors for this camp.'];
        }

        if ($expectedCampId !== null && $reg->camp_id !== $expectedCampId) {
            $this->logScan($qrToken, $scanner, 'wrong_camp', null);

            return [
                'status' => 'wrong_camp',
                'http_code' => 422,
                'message' => "Wrong camp: This pass belongs to '{$reg->camp->title}' ({$reg->camp->city}), not your active camp.",
                'data' => $this->formatRegistrationData($reg, trim($payload)),
            ];
        }

        if ($reg->status === 'cancelled') {
            $this->logScan($qrToken, $scanner, 'cancelled', null);

            return [
                'status' => 'cancelled',
                'http_code' => 409,
                'message' => 'This camp registration was cancelled and cannot be checked in.',
                'data' => $this->formatRegistrationData($reg, trim($payload)),
            ];
        }

        if ($reg->checked_in_at !== null || $qrToken->scan_count > 0) {
            return [
                'status' => 'duplicate',
                'http_code' => 200,
                'message' => 'Visitor already checked in at ' . $reg->checked_in_at?->format('M d, Y h:i A'),
                'data' => $this->formatRegistrationData($reg, trim($payload)),
            ];
        }

        return [
            'status' => 'ready',
            'http_code' => 200,
            'message' => 'Valid registration pass. Review visitor details and confirm check-in.',
            'data' => $this->formatRegistrationData($reg, trim($payload)),
        ];
    }

    /**
     * Verify a scanned QR payload, enforce camp/role authorization, detect duplicates/cancelled/wrong camp, and check in atomically.
     */
    public function verifyAndCheckIn(
        string $payload,
        User $scanner,
        ?string $deviceFingerprint = null,
        ?int $expectedCampId = null,
        ?string $idempotencyKey = null
    ): array {
        $validated = $this->validateTokenFormatAndSignature($payload, $scanner, $deviceFingerprint);
        if (! isset($validated['qrToken'])) {
            return $validated;
        }

        /** @var QrToken $qrToken */
        $qrToken = $validated['qrToken'];

        if ($qrToken->subject_type === 'camp_registration') {
            return $this->processCampCheckIn($qrToken, $scanner, $deviceFingerprint, $expectedCampId, $idempotencyKey);
        }

        if ($qrToken->subject_type === 'appointment') {
            return $this->processAppointmentCheckIn($qrToken, $scanner, $deviceFingerprint);
        }

        return ['status' => 'invalid', 'http_code' => 400, 'message' => 'Unsupported QR token subject.'];
    }

    /**
     * Confirm check-in directly for a CampRegistration (used by 2-step Confirm button, manual search, and offline sync).
     */
    public function confirmRegistrationCheckIn(
        CampRegistration $reg,
        User $scanner,
        ?string $deviceFingerprint = null,
        ?int $expectedCampId = null,
        ?string $idempotencyKey = null,
        ?QrToken $qrToken = null
    ): array {
        $reg->loadMissing(['camp', 'patient', 'serviceCategory', 'service']);

        if (! $reg->camp) {
            return ['status' => 'not_found', 'http_code' => 404, 'message' => 'Camp registration not found.'];
        }

        if (! $this->canStaffAccessCamp($scanner, $reg->camp_id)) {
            if ($qrToken) {
                $this->logScan($qrToken, $scanner, 'unauthorized_camp', $deviceFingerprint);
            }

            return ['status' => 'unauthorized_camp', 'http_code' => 403, 'message' => 'You are not assigned to check in visitors for this camp.'];
        }

        if ($expectedCampId !== null && $reg->camp_id !== $expectedCampId) {
            if ($qrToken) {
                $this->logScan($qrToken, $scanner, 'wrong_camp', $deviceFingerprint);
            }

            return [
                'status' => 'wrong_camp',
                'http_code' => 422,
                'message' => "Wrong camp: Pass belongs to '{$reg->camp->title}'.",
                'data' => $this->formatRegistrationData($reg),
            ];
        }

        if ($reg->status === 'cancelled') {
            if ($qrToken) {
                $this->logScan($qrToken, $scanner, 'cancelled', $deviceFingerprint);
            }

            return [
                'status' => 'cancelled',
                'http_code' => 409,
                'message' => 'Cancelled registration cannot be checked in.',
                'data' => $this->formatRegistrationData($reg),
            ];
        }

        // Idempotent replay check (offline queue retry returns clean duplicate/already-synced state without double-counting)
        if ($idempotencyKey && $reg->idempotency_key === $idempotencyKey && $reg->checked_in_at !== null) {
            return [
                'status' => 'already_synced',
                'http_code' => 200,
                'message' => 'Offline check-in was already synchronized.',
                'data' => $this->formatRegistrationData($reg),
            ];
        }

        if ($reg->checked_in_at !== null) {
            if ($qrToken) {
                $this->logScan($qrToken, $scanner, 'duplicate', $deviceFingerprint);
            }

            return [
                'status' => 'duplicate',
                'http_code' => 200,
                'message' => 'Visitor was already checked in at ' . $reg->checked_in_at?->format('h:i A'),
                'data' => $this->formatRegistrationData($reg),
            ];
        }

        return DB::transaction(function () use ($reg, $scanner, $deviceFingerprint, $idempotencyKey, $qrToken) {
            $locked = CampRegistration::where('id', $reg->id)->lockForUpdate()->firstOrFail();
            if ($locked->checked_in_at !== null) {
                return [
                    'status' => 'duplicate',
                    'http_code' => 200,
                    'message' => 'Visitor was already checked in at ' . $locked->checked_in_at?->format('h:i A'),
                    'data' => $this->formatRegistrationData($locked->load(['camp', 'patient', 'serviceCategory', 'service'])),
                ];
            }

            $nextQueue = ((int) CampRegistration::where('camp_id', $locked->camp_id)->lockForUpdate()->max('queue_number')) + 1;

            $locked->update([
                'status' => 'checked_in',
                'checked_in_at' => now(),
                'checked_in_by' => $scanner->id,
                'queue_number' => $nextQueue,
                'idempotency_key' => $idempotencyKey ?: $locked->idempotency_key,
            ]);

            if ($qrToken) {
                $qrToken->update([
                    'status' => 'used',
                    'scan_count' => $qrToken->scan_count + 1,
                    'last_scanned_at' => now(),
                ]);
                $this->logScan($qrToken, $scanner, 'success', $deviceFingerprint);
            }

            AuditLogger::record('qr_scanned', $locked, null, [
                'camp_id' => $locked->camp_id,
                'queue_number' => $nextQueue,
                'idempotency_key' => $idempotencyKey,
            ], $scanner->id);

            return [
                'status' => 'success',
                'http_code' => 200,
                'message' => 'Visitor checked in successfully!',
                'data' => $this->formatRegistrationData($locked->load(['camp', 'patient', 'serviceCategory', 'service'])),
            ];
        });
    }

    private function validateTokenFormatAndSignature(string $payload, User $scanner, ?string $deviceFingerprint = null): array
    {
        $payload = trim($payload);
        $parts = explode('.', $payload);
        if (count($parts) !== 3 || $parts[0] !== 'v1') {
            return ['status' => 'invalid', 'http_code' => 400, 'message' => 'Invalid QR code format.'];
        }

        $qrToken = QrToken::where('token_hash', hash('sha256', $payload))->first();
        if (! $qrToken) {
            return ['status' => 'invalid', 'http_code' => 400, 'message' => 'Invalid or unrecognized QR token.'];
        }

        $expectedSig = substr(hash_hmac(
            'sha256',
            "{$qrToken->token_id}|{$qrToken->subject_type}|{$qrToken->subject_id}|{$qrToken->expires_at->timestamp}",
            $this->signingKey()
        ), 0, 32);

        if (! hash_equals($expectedSig, $parts[2])) {
            return ['status' => 'invalid', 'http_code' => 400, 'message' => 'QR signature verification failed.'];
        }

        if ($qrToken->status === 'revoked') {
            $this->logScan($qrToken, $scanner, 'revoked', $deviceFingerprint);

            return ['status' => 'revoked', 'http_code' => 410, 'message' => 'This QR pass has been revoked.'];
        }

        if ($qrToken->isExpired()) {
            $qrToken->update(['status' => 'expired']);
            $this->logScan($qrToken, $scanner, 'expired', $deviceFingerprint);

            return ['status' => 'expired', 'http_code' => 410, 'message' => 'This QR pass has expired.'];
        }

        return ['qrToken' => $qrToken];
    }

    private function processCampCheckIn(
        QrToken $qrToken,
        User $scanner,
        ?string $deviceFingerprint,
        ?int $expectedCampId,
        ?string $idempotencyKey
    ): array {
        $reg = CampRegistration::with(['camp', 'patient', 'serviceCategory', 'service'])->find($qrToken->subject_id);
        if (! $reg || ! $reg->camp) {
            return ['status' => 'not_found', 'http_code' => 404, 'message' => 'Camp registration not found.'];
        }

        return $this->confirmRegistrationCheckIn($reg, $scanner, $deviceFingerprint, $expectedCampId, $idempotencyKey, $qrToken);
    }

    private function processAppointmentCheckIn(QrToken $qrToken, User $scanner, ?string $deviceFingerprint): array
    {
        $apt = Appointment::with(['patient', 'service', 'specialist'])->find($qrToken->subject_id);
        if (! $apt) {
            return ['status' => 'not_found', 'http_code' => 404, 'message' => 'Appointment not found.'];
        }

        if (! $scanner->hasAnyRole(['Super Administrator', 'Super Admin', 'Receptionist', 'Clinic Staff / Receptionist', 'Appointment Coordinator'])) {
            $this->logScan($qrToken, $scanner, 'unauthorized_camp', $deviceFingerprint);

            return ['status' => 'unauthorized', 'http_code' => 403, 'message' => 'Only clinic reception/coordinators can check in clinic appointments.'];
        }

        if ($apt->status === 'checked_in' || $qrToken->scan_count > 0) {
            $this->logScan($qrToken, $scanner, 'duplicate', $deviceFingerprint);

            return [
                'status' => 'duplicate',
                'http_code' => 200,
                'message' => 'Patient appointment was already checked in.',
                'data' => [
                    'subject_type' => 'appointment',
                    'reference_no' => $apt->reference_no,
                    'visitor_name' => $apt->displayPatientName(),
                    'mrn' => $apt->patient?->mrn,
                    'service' => $apt->service?->title,
                    'specialist' => $apt->specialist?->name ?? 'Next Available',
                    'time_slot' => $apt->appointment_time_slot,
                ],
            ];
        }

        $apt->update(['status' => 'checked_in', 'updated_by' => $scanner->id]);
        $qrToken->update(['status' => 'used', 'scan_count' => $qrToken->scan_count + 1, 'last_scanned_at' => now()]);
        $this->logScan($qrToken, $scanner, 'success', $deviceFingerprint);
        AuditLogger::record('qr_scanned', $apt, null, ['reference_no' => $apt->reference_no], $scanner->id);

        return [
            'status' => 'success',
            'http_code' => 200,
            'message' => 'Appointment checked in successfully!',
            'data' => [
                'subject_type' => 'appointment',
                'reference_no' => $apt->reference_no,
                'visitor_name' => $apt->displayPatientName(),
                'mrn' => $apt->patient?->mrn,
                'service' => $apt->service?->title,
                'specialist' => $apt->specialist?->name ?? 'Next Available',
                'time_slot' => $apt->appointment_time_slot,
            ],
        ];
    }

    private function canStaffAccessCamp(User $scanner, int $campId): bool
    {
        if ($scanner->hasAnyRole(['Super Administrator', 'Super Admin', 'Camp Manager'])) {
            return true;
        }

        return CampStaffAssignment::where('camp_id', $campId)
            ->where('user_id', $scanner->id)
            ->exists();
    }

    private function formatRegistrationData(CampRegistration $reg, ?string $qrPayload = null): array
    {
        return [
            'subject_type' => 'camp_registration',
            'registration_id' => $reg->id,
            'registration_no' => $reg->registration_no,
            'visitor_name' => $reg->patient?->full_name,
            'phone' => $reg->patient?->phone_e164,
            'mrn' => $reg->patient?->mrn,
            'camp_id' => $reg->camp_id,
            'camp_title' => $reg->camp?->title,
            'camp_city' => $reg->camp?->city,
            'specialty' => $reg->serviceCategory?->title,
            'service' => $reg->service?->title,
            'status' => $reg->status,
            'registration_source' => $reg->registration_source,
            'queue_number' => $reg->queue_number,
            'checked_in_at' => $reg->checked_in_at?->toIso8601String(),
            'qr_payload' => $qrPayload,
        ];
    }

    private function logScan(QrToken $qrToken, User $scanner, string $result, ?string $deviceFingerprint): void
    {
        QrCheckin::create([
            'qr_token_id' => $qrToken->id,
            'scanned_by' => $scanner->id,
            'scan_result' => $result,
            'device_fingerprint' => $deviceFingerprint,
            'ip_address' => request()?->ip(),
            'scanned_at' => now(),
        ]);
    }
}
