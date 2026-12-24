<?php

namespace App\Domain\Governance;

use App\Models\Patient;
use App\Models\PatientDocument;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * Backend Service-Level RBAC & IDOR Authorization Guard.
 *
 * Ensures access control is enforced inside domain services independently of
 * frontend navigation visibility or route middleware.
 */
final class AccessControlGuard
{
    public static function requireActiveStaff(?User $user): User
    {
        if (! $user || $user->is_active === false) {
            throw new AuthorizationException('An active authenticated staff account is required.');
        }

        return $user;
    }

    public static function requirePermission(?User $user, string $permission): User
    {
        $actor = self::requireActiveStaff($user);
        if (! $actor->can($permission)) {
            AuditLogger::record('unauthorized_service_access', null, null, [
                'required_permission' => $permission,
            ], $actor->id);
            throw new AuthorizationException("Missing required permission: {$permission}");
        }

        return $actor;
    }

    public static function requireSuperAdmin(?User $user): User
    {
        $actor = self::requireActiveStaff($user);
        if (! $actor->hasAnyRole(['Super Administrator', 'Super Admin'])) {
            AuditLogger::record('unauthorized_super_admin_action', null, null, null, $actor->id);
            throw new AuthorizationException('Super Administrator privileges are required for this operation.');
        }

        return $actor;
    }

    public static function requirePatientAccess(?User $user, Patient $patient, bool $requireClinicalPhi = false): User
    {
        $actor = self::requireActiveStaff($user);
        $ability = $requireClinicalPhi ? 'viewClinicalPhi' : 'view';

        if (Gate::forUser($actor)->denies($ability, $patient)) {
            AuditLogger::record('unauthorized_patient_access', $patient, null, [
                'ability' => $ability,
                'mrn' => $patient->mrn,
            ], $actor->id);
            throw new AuthorizationException("Unauthorized access to patient record ({$ability}).");
        }

        return $actor;
    }

    public static function requireDocumentAccess(?User $user, PatientDocument $document): User
    {
        $actor = self::requireActiveStaff($user);

        if (Gate::forUser($actor)->denies('view', $document)) {
            AuditLogger::record('unauthorized_document_access', $document, null, [
                'patient_id' => $document->patient_id,
                'category' => $document->category,
            ], $actor->id);
            throw new AuthorizationException('Unauthorized access to clinical document.');
        }

        return $actor;
    }
}
