<?php

namespace App\Domain\Governance;

use App\Models\Patient;
use App\Models\PatientDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
    ];

    public function store(
        UploadedFile $file,
        Patient $patient,
        string $category,
        ?string $attachableType = null,
        ?int $attachableId = null,
        ?int $uploadedBy = null,
        bool $visibleToPatient = false
    ): PatientDocument {
        $mime = (string) $file->getMimeType();
        if (! isset(self::ALLOWED_MIMES[$mime])) {
            throw new InvalidArgumentException('Unsupported clinical document format. Allowed: JPEG, PNG, WEBP, PDF.');
        }

        $ext = self::ALLOWED_MIMES[$mime];
        $path = sprintf('vault/patients/%d/%s.%s', $patient->id, Str::uuid()->toString(), $ext);
        $contents = file_get_contents($file->getRealPath());
        $checksum = hash('sha256', (string) $contents);

        Storage::disk('local')->put($path, $contents);

        $doc = PatientDocument::create([
            'patient_id' => $patient->id,
            'attachable_type' => $attachableType,
            'attachable_id' => $attachableId,
            'category' => $category,
            'disk' => 'local',
            'storage_path' => $path,
            'original_filename_enc' => $file->getClientOriginalName(),
            'mime_type' => $mime,
            'size_bytes' => $file->getSize() ?: strlen((string) $contents),
            'sha256_checksum' => $checksum,
            'uploaded_by' => $uploadedBy,
            'visible_to_patient' => $visibleToPatient,
        ]);

        AuditLogger::record('document_uploaded', $doc, null, [
            'patient_id' => $patient->id,
            'category' => $category,
            'mime_type' => $mime,
        ]);

        return $doc;
    }

    public function download(PatientDocument $document): StreamedResponse
    {
        AuditLogger::record('document_downloaded', $document, null, [
            'patient_id' => $document->patient_id,
            'category' => $document->category,
        ]);

        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($document->original_filename_enc ?: 'clinical_document'));

        return Storage::disk($document->disk)->download($document->storage_path, $safeName, [
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
        ]);
    }
}
