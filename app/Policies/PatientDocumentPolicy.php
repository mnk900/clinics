<?php

namespace App\Policies;

use App\Models\PatientDocument;
use App\Models\User;

class PatientDocumentPolicy
{
    public function view(User $user, PatientDocument $document): bool
    {
        if ($user->hasAnyRole(['Super Administrator', 'Super Admin'])) {
            return true;
        }

        if ($user->hasRole('Patient')) {
            return $document->visible_to_patient
                && $user->patient
                && $document->patient_id === $user->patient->id;
        }

        if (! $user->can('patients.clinical_phi.view_edit')) {
            return false;
        }

        if ($user->hasAnyRole(['Doctor/Clinician', 'Doctor'])) {
            $specialistId = $user->specialist?->id;
            return $specialistId && (
                $document->patient->appointments()->where('specialist_id', $specialistId)->exists()
                || $document->patient->internationalCases()->where('assigned_specialist_id', $specialistId)->exists()
            );
        }

        if ($user->hasRole('International Patient Coordinator')) {
            return $document->patient->internationalCases()->exists();
        }

        return false;
    }
}
