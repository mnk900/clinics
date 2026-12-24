<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientDocument extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_id', 'attachable_type', 'attachable_id', 'category',
        'disk', 'storage_path', 'original_filename_enc', 'mime_type',
        'size_bytes', 'sha256_checksum', 'is_encrypted', 'malware_scan_status',
        'retention_until', 'uploaded_by', 'visible_to_patient',
    ];

    protected $casts = [
        'original_filename_enc' => 'encrypted',
        'visible_to_patient' => 'boolean',
        'is_encrypted' => 'boolean',
        'size_bytes' => 'integer',
        'retention_until' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
