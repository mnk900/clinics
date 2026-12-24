<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class SecurityAdminController extends Controller
{
    public function users()
    {
        $users = User::with('roles')->latest()->get();
        $roles = Role::orderBy('name')->get();

        return view('admin.security.users', compact('users', 'roles'));
    }

    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'phone_e164' => 'nullable|string|max:25',
            'password' => 'required|string|min:12',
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
