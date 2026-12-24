<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('patients.identity.view');
    }

    public function view(User $user, Patient $patient): bool
    {
        if ($user->hasAnyRole(['Super Administrator', 'Super Admin', 'Receptionist', 'Clinic Staff / Receptionist', 'Appointment Coordinator'])) {
            return true;
        }

        if ($user->hasAnyRole(['Doctor/Clinician', 'Doctor'])) {
            $specialistId = $user->specialist?->id;
            if (! $specialistId) {
                return false;
            }
            return $patient->appointments()->where('specialist_id', $specialistId)->exists()
                || $patient->internationalCases()->where('assigned_specialist_id', $specialistId)->exists();
        }

        if ($user->hasRole('International Patient Coordinator')) {
            return $patient->internationalCases()->exists() || $patient->patient_type === 'international';
        }

        if ($user->hasRole('Camp Manager')) {
            return $patient->campRegistrations()->exists();
        }

        if ($user->hasRole('Patient')) {
            return $patient->user_id === $user->id;
        }

        return false;
    }

    /**
     * Clinical PHI (medical history, allergies, clinical notes, private documents)
     * STRICTLY DENIED to Marketing Manager, Website Administrator, Reporting Officer, and Camp Registration Staff.
     */
    public function viewClinicalPhi(User $user, Patient $patient): bool
    {
        if (! $user->can('patients.clinical_phi.view_edit')) {
            return false;
        }

        return $this->view($user, $patient);
    }

    public function merge(User $user): bool
    {
        return $user->can('patients.merge_duplicates');
    }
}
