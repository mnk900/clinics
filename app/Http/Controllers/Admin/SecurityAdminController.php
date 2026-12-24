<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SecurityAdminController extends Controller
{
    public function users()
    {
        $users = User::with('roles')->latest()->get();
        $roles = Role::orderBy('name')->get();

        return view('admin.security.users', compact('users', 'roles'));
    }

    public function roles()
    {
        $roles = Role::with('permissions')->orderBy('name')->get();
        $permissions = Permission::orderBy('name')->get();

        return view('admin.security.roles', compact('roles', 'permissions'));
    }

    public function updateRolePermissions(Request $request, Role $role)
    {
        if (in_array($role->name, ['Super Administrator', 'Super Admin'], true)) {
            return back()->withErrors(['role' => 'Super Administrator retains full system governance permissions.']);
        }

        $validated = $request->validate([
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $perms = $validated['permissions'] ?? [];
        $role->syncPermissions($perms);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        AuditLogger::record('role_permissions_updated', null, null, ['role' => $role->name, 'permission_count' => count($perms)]);

        return back()->with('success', "Updated permissions for role '{$role->name}'.");
    }

    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'phone_e164' => 'nullable|string|max:25',
            'password' => ['required', 'string', Password::min(12)->mixedCase()->numbers()->symbols()],
            'role' => 'required|exists:roles,name',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone_e164' => $validated['phone_e164'] ?? null,
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);
        $user->syncRoles([$validated['role']]);

        AuditLogger::record('user_created', $user, null, ['email' => $user->email, 'role' => $validated['role']]);

        return back()->with('success', "Staff account '{$user->name}' created with role '{$validated['role']}'.");
    }

    public function updateUserRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role' => 'required|exists:roles,name',
            'is_active' => 'nullable|boolean',
        ]);

        $oldRoles = $user->getRoleNames()->all();
        $user->syncRoles([$validated['role']]);
        $user->update(['is_active' => $request->boolean('is_active')]);

        AuditLogger::record('role_assigned', $user, ['roles' => $oldRoles], ['role' => $validated['role'], 'is_active' => $user->is_active]);

        return back()->with('success', "Updated access policy for {$user->name}.");
    }

    public function unlockUser(User $user)
    {
        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();

        AuditLogger::record('account_unlocked', $user, null, ['email' => $user->email]);

        return back()->with('success', "Unlocked account for {$user->name}.");
    }

    public function auditLogs(Request $request)
    {
        $query = AuditLog::with('actor:id,name,email')->latest('created_at');

        if ($request->filled('action')) {
            $query->where('action', $request->input('action'));
        }

        $logs = $query->paginate(30)->withQueryString();
        $actions = AuditLog::select('action')->distinct()->orderBy('action')->pluck('action');

        return view('admin.security.audit_logs', compact('logs', 'actions'));
    }
}
