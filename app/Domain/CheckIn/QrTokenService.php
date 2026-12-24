<?php

namespace App\Domain\CheckIn;

use App\Domain\Governance\AuditLogger;
use App\Models\Appointment;
use App\Models\Camp;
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
     * Issue a tamper-proof opaque HMAC-signed QR token (zero raw PII embedded in payload).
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
     * Verify a scanned QR payload, enforce camp/role authorization, detect duplicates, and check in atomically.
     */
    public function verifyAndCheckIn(string $payload, User $scanner, ?string $deviceFingerprint = null): array
    {
        $payload = trim($payload);
        $parts = explode('.', $payload);
        if (count($parts) !== 3 || $parts[0] !== 'v1') {
            return ['status' => 'invalid', 'http_code' => 400, 'message' => 'Malformed QR pass format.'];
        }

        $qrToken = QrToken::where('token_hash', hash('sha256', $payload))->first();
        if (! $qrToken) {
            return ['status' => 'invalid', 'http_code' => 400, 'message' => 'Unrecognized or forged QR token.'];
        }

        // Re-verify HMAC signature in constant time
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

        if ($qrToken->subject_type === 'camp_registration') {
            return $this->processCampCheckIn($qrToken, $scanner, $deviceFingerprint);
        }

        if ($qrToken->subject_type === 'appointment') {
            return $this->processAppointmentCheckIn($qrToken, $scanner, $deviceFingerprint);
        }

        return ['status' => 'invalid', 'http_code' => 400, 'message' => 'Unsupported QR token subject.'];
    }

    private function processCampCheckIn(QrToken $qrToken, User $scanner, ?string $deviceFingerprint): array
    {
        $reg = CampRegistration::with(['camp', 'patient'])->find($qrToken->subject_id);
        if (! $reg || ! $reg->camp) {
            return ['status' => 'invalid', 'http_code' => 404, 'message' => 'Camp registration not found.'];
        }

        // Enforce Camp Staff Assignment Scope (Super Admin & Camp Manager have broad camp access)
        $isPrivileged = $scanner->hasAnyRole(['Super Administrator', 'Super Admin', 'Camp Manager']);
        if (! $isPrivileged) {
            $assigned = CampStaffAssignment::where('camp_id', $reg->camp_id)
                ->where('user_id', $scanner->id)
                ->exists();
            if (! $assigned) {
                $this->logScan($qrToken, $scanner, 'unauthorized_camp', $deviceFingerprint);
                return [
                    'status' => 'unauthorized_camp',
                    'http_code' => 403,
                    'message' => 'You are not assigned to check in visitors for this camp.',
                ];
            }
        }

        if ($reg->checked_in_at !== null || $qrToken->scan_count > 0) {
            $this->logScan($qrToken, $scanner, 'duplicate', $deviceFingerprint);
            return [
                'status' => 'duplicate',
                'http_code' => 200,
                'message' => 'Visitor was already checked in at ' . $reg->checked_in_at?->format('h:i A'),
                'data' => [
                    'subject_type' => 'camp_registration',
                    'registration_no' => $reg->registration_no,
                    'visitor_name' => $reg->patient?->full_name,
                    'mrn' => $reg->patient?->mrn,
                    'camp_title' => $reg->camp->title,
                    'queue_number' => $reg->queue_number,
                    'checked_in_at' => $reg->checked_in_at?->toIso8601String(),
                ],
            ];
        }

        return DB::transaction(function () use ($qrToken, $reg, $scanner, $deviceFingerprint) {
            $nextQueue = ((int) CampRegistration::where('camp_id', $reg->camp_id)->lockForUpdate()->max('queue_number')) + 1;

            $reg->update([
                'status' => 'checked_in',
                'checked_in_at' => now(),
                'checked_in_by' => $scanner->id,
                'queue_number' => $nextQueue,
            ]);

            $qrToken->update([
                'status' => 'used',
                'scan_count' => $qrToken->scan_count + 1,
                'last_scanned_at' => now(),
            ]);

            $this->logScan($qrToken, $scanner, 'success', $deviceFingerprint);
            AuditLogger::record('qr_scanned', $reg, null, ['camp_id' => $reg->camp_id, 'queue_number' => $nextQueue], $scanner->id);

            return [
                'status' => 'success',
                'http_code' => 200,
                'message' => 'Visitor checked in successfully!',
                'data' => [
                    'subject_type' => 'camp_registration',
                    'registration_no' => $reg->registration_no,
                    'visitor_name' => $reg->patient?->full_name,
                    'mrn' => $reg->patient?->mrn,
                    'camp_title' => $reg->camp->title,
                    'queue_number' => $nextQueue,
                    'checked_in_at' => $reg->checked_in_at?->toIso8601String(),
                ],
            ];
        });
    }

    private function processAppointmentCheckIn(QrToken $qrToken, User $scanner, ?string $deviceFingerprint): array
    {
        $apt = Appointment::with(['patient', 'service', 'specialist'])->find($qrToken->subject_id);
        if (! $apt) {
            return ['status' => 'invalid', 'http_code' => 404, 'message' => 'Appointment not found.'];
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
