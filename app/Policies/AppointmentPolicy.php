<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('appointments.view');
    }

    public function view(User $user, Appointment $appointment): bool
    {
        if ($user->hasAnyRole(['Super Administrator', 'Super Admin', 'Receptionist', 'Clinic Staff / Receptionist', 'Appointment Coordinator'])) {
            return true;
        }

        if ($user->hasAnyRole(['Doctor/Clinician', 'Doctor'])) {
            return $user->specialist && $appointment->specialist_id === $user->specialist->id;
        }

        if ($user->hasRole('International Patient Coordinator')) {
            return $appointment->international_case_id !== null;
        }

        if ($user->hasRole('Patient')) {
            return $user->patient && $appointment->patient_id === $user->patient->id;
        }

        return false;
    }

    public function update(User $user, Appointment $appointment): bool
    {
        if (! $user->can('appointments.update_status')) {
            return false;
        }

        return $this->view($user, $appointment);
    }

    public function export(User $user): bool
    {
        return $user->can('appointments.export_pii');
    }
}
