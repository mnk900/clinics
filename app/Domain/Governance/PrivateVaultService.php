<?php

namespace App\Domain\Governance;

use App\Models\Patient;
use App\Models\PatientDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateVaultService
{
    public const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
        'application/dicom' => 'dcm',
    ];

    public const APPROVED_CATEGORIES = [
        'opg_xray' => 'X-Rays (OPG / Dental / Medical)',
        'cbct' => 'CBCT / 3D Diagnostic Scan',
        'clinical_photo' => 'Clinical Photographs',
        'medical_report' => 'Medical Reports / Lab Results',
        'other_approved' => 'Other Approved Clinical Documents',
        'prescription' => 'Prescription',
        'treatment_plan' => 'Treatment Plan',
        'consent_form' => 'Signed Consent',
    ];

    public const MAX_BYTES = 10485760; // 10 MB per file

    public function store(
        UploadedFile $file,
        Patient $patient,
        string $category,
        ?string $attachableType = null,
        ?int $attachableId = null,
        ?int $uploadedBy = null,
        bool $visibleToPatient = false,
        int $retentionYears = 7
    ): PatientDocument {
        $mime = (string) $file->getMimeType();
        if (! isset(self::ALLOWED_MIMES[$mime])) {
            throw new InvalidArgumentException('Unsupported clinical document format. Allowed: JPEG, PNG, WEBP, PDF, DICOM.');
        }

        $rawBytes = (string) file_get_contents($file->getRealPath());
        $size = strlen($rawBytes);
        if ($size === 0 || $size > self::MAX_BYTES) {
            throw new InvalidArgumentException('Clinical document must be non-empty and under 10 MB.');
        }

        $scanStatus = $this->scanForMalware($file->getRealPath(), $rawBytes, $mime);
        if ($scanStatus === 'infected') {
            AuditLogger::record('document_malware_blocked', null, null, [
                'patient_id' => $patient->id,
                'mime_type' => $mime,
            ]);
            throw new InvalidArgumentException('File failed security malware inspection and was rejected.');
        }

        $ext = self::ALLOWED_MIMES[$mime];
        $path = sprintf('vault/patients/%d/%s.%s.enc', $patient->id, Str::uuid()->toString(), $ext);
        $checksum = hash('sha256', $rawBytes);

        // Encrypt medical file at rest inside private non-web storage (`storage/app/private/`)
        $encryptedPayload = Crypt::encrypt($rawBytes);
        Storage::disk('local')->put($path, $encryptedPayload);

        $doc = PatientDocument::create([
            'patient_id' => $patient->id,
            'attachable_type' => $attachableType,
            'attachable_id' => $attachableId,
            'category' => array_key_exists($category, self::APPROVED_CATEGORIES) ? $category : 'other_approved',
            'disk' => 'local',
            'storage_path' => $path,
            'original_filename_enc' => $file->getClientOriginalName(),
            'mime_type' => $mime,
            'size_bytes' => $size,
            'sha256_checksum' => $checksum,
            'is_encrypted' => true,
            'malware_scan_status' => $scanStatus,
            'retention_until' => now()->addYears($retentionYears),
            'uploaded_by' => $uploadedBy,
            'visible_to_patient' => $visibleToPatient,
        ]);

        AuditLogger::record('document_uploaded', $doc, null, [
            'patient_id' => $patient->id,
            'category' => $doc->category,
            'mime_type' => $mime,
            'malware_scan_status' => $scanStatus,
            'encrypted' => true,
        ]);

        return $doc;
    }

    public function temporarySignedDownloadUrl(PatientDocument $document, int $minutes = 10): string
    {
        return URL::temporarySignedRoute(
            'admin.documents.signed-download',
            now()->addMinutes(max(1, min(60, $minutes))),
            ['document' => $document->id]
        );
    }

    public function download(PatientDocument $document, ?User $actor = null): StreamedResponse
    {
        $resolvedActor = $actor ?? Auth::user();
        if ($resolvedActor instanceof User) {
            AccessControlGuard::requireDocumentAccess($resolvedActor, $document);
        }

        AuditLogger::record('document_downloaded', $document, null, [
            'patient_id' => $document->patient_id,
            'category' => $document->category,
        ], $resolvedActor?->id);

        $stored = Storage::disk($document->disk)->get($document->storage_path);
        if ($stored === null) {
            abort(404, 'Clinical document not found in private vault.');
        }

        $bytes = $document->is_encrypted ? Crypt::decrypt($stored) : $stored;

        if ($document->sha256_checksum && ! hash_equals($document->sha256_checksum, hash('sha256', (string) $bytes))) {
            AuditLogger::record('document_integrity_failure', $document, null, [
                'patient_id' => $document->patient_id,
            ], $resolvedActor?->id);
            abort(500, 'Clinical document integrity check failed.');
        }

        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($document->original_filename_enc ?: 'clinical_document'));

        return response()->streamDownload(function () use ($bytes) {
            echo $bytes;
        }, $safeName, [
            'Content-Type' => $document->mime_type,
            'Content-Length' => (string) strlen((string) $bytes),
            'Content-Disposition' => 'attachment; filename="' . $safeName . '"',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => DataClassification::AI_POLICY['private_robots_header'],
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
        ]);
    }

    public function purge(PatientDocument $document, string $reason = 'retention_policy'): void
    {
        if (Storage::disk($document->disk)->exists($document->storage_path)) {
            Storage::disk($document->disk)->delete($document->storage_path);
        }

        AuditLogger::record('document_purged', $document, null, [
            'patient_id' => $document->patient_id,
            'category' => $document->category,
            'reason' => $reason,
        ]);

        $document->delete();
    }

    /**
     * Malware inspection: uses ClamAV (`clamscan`) if available on host, plus magic-byte & embedded script signature checks.
     */
    private function scanForMalware(string $filePath, string $bytes, string $mime): string
    {
        // 1. Block PHP tags / HTML script payloads / Windows PE executables masquerading as clinical uploads
        if (str_starts_with($bytes, 'MZ') || preg_match('/<\?php|<\?=|<script\b/i', substr($bytes, 0, 4096))) {
            return 'infected';
        }

        // 2. Verify magic bytes match claimed MIME
        $magicOk = match ($mime) {
            'image/jpeg' => str_starts_with($bytes, "\xFF\xD8\xFF"),
            'image/png' => str_starts_with($bytes, "\x89PNG\r\n\x1A\n"),
            'image/webp' => substr($bytes, 0, 4) === 'RIFF' && substr($bytes, 8, 4) === 'WEBP',
            'application/pdf' => str_starts_with($bytes, '%PDF-'),
            'application/dicom' => strlen($bytes) > 132 && substr($bytes, 128, 4) === 'DICM',
            default => false,
        };
        if (! $magicOk) {
            return 'infected';
        }

        // 3. Invoke ClamAV if installed on the server environment
        if (function_exists('exec') && is_file('/usr/bin/clamscan')) {
            $output = [];
            $code = 0;
            @exec('/usr/bin/clamscan --no-summary ' . escapeshellarg($filePath), $output, $code);
            if ($code === 1) {
                return 'infected';
            }
            if ($code === 0) {
                return 'clean_clamav';
            }
        }

        return 'passed_heuristic';
    }
}
