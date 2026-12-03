<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\RoleAuditLog;
use App\Models\User;
use App\Services\RbacService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TenantRoleController extends Controller
{
    public function __construct(protected RbacService $rbacService)
    {
    }

    /**
     * Authorize that user can manage tenant roles and permissions.
     */
    protected function authorizeAccess(Request $request): void
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        if ($user->isSuperAdmin() || $user->isOwner() || in_array($user->active_role, ['general_manager', 'owner']) || $user->hasPermission('settings.manage_roles')) {
            return;
        }

        abort(403, 'Unauthorized: You do not have permission to manage roles and permissions.');
    }

    /**
     * Display role and permission management matrix.
     */
    public function index(Request $request): Response
    {
        $this->authorizeAccess($request);
        $user = $request->user();
        $tenant = $user->tenant;

        if (! $tenant && ! $user->isSuperAdmin()) {
            abort(403, 'No tenant workspace found.');
        }

        $tenantId = $tenant?->id;

        $roles = $this->rbacService->getTenantRoles($tenantId);
        $groupedPermissions = $this->rbacService->getGroupedPermissions($tenant);

        $staff = User::where('tenant_id', $tenantId)
            ->with(['dynamicRoles:id,name,slug'])
            ->select('id', 'name', 'email', 'role', 'roles', 'status', 'property_id')
            ->orderBy('name')
            ->get()
            ->map(function ($s) {
                return [
                    'id' => $s->id,
                    'name' => $s->name,
                    'email' => $s->email,
                    'role' => $s->role,
                    'is_active' => $s->status === 'active',
                    'assigned_role_ids' => $s->dynamicRoles->pluck('id')->toArray(),
                    'assigned_role_names' => $s->dynamicRoles->pluck('name')->toArray(),
                ];
            });

        $auditLogs = RoleAuditLog::where('tenant_id', $tenantId)
            ->with('actor:id,name,email')
            ->latest('created_at')
            ->take(50)
            ->get();

        return Inertia::render('Settings/Roles/Index', [
            'roles' => $roles,
            'groupedPermissions' => $groupedPermissions,
            'staff' => $staff,
            'auditLogs' => $auditLogs,
            'tenant' => $tenant,
            'canManageSystem' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Store newly created custom role.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAccess($request);
        $tenantId = $request->user()->tenant_id;

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string',
            'staff_ids' => 'nullable|array',
            'staff_ids.*' => 'integer',
        ]);

        try {
            $role = $this->rbacService->createRole($validated, $tenantId, $request->user());

            return back()->with('success', "Role '{$role->name}' created successfully.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Update an existing role.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $this->authorizeAccess($request);
        $tenantId = $request->user()->tenant_id;
        $role = Role::forTenant($tenantId)->findOrFail($id);

        // Security check: tenants cannot edit another tenant's custom role
        if ($role->tenant_id && $role->tenant_id !== $tenantId && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized access to role.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string',
        ]);

        try {
            $this->rbacService->updateRole($role, $validated, $request->user());

            return back()->with('success', "Role '{$role->name}' updated successfully.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Sync permissions for a specific role.
     */
    public function syncPermissions(Request $request, string $id): RedirectResponse
    {
        $this->authorizeAccess($request);
        $tenantId = $request->user()->tenant_id;
        $role = Role::forTenant($tenantId)->findOrFail($id);

        if ($role->tenant_id && $role->tenant_id !== $tenantId && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized access to role.');
        }

        $validated = $request->validate([
            'permissions' => 'present|array',
            'permissions.*' => 'string',
        ]);

        try {
            $this->rbacService->syncRolePermissions($role, $validated['permissions'], $request->user());

            return back()->with('success', "Permissions for '{$role->name}' updated successfully.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Duplicate a role with its full permissions.
     */
    public function duplicate(Request $request, string $id): RedirectResponse
    {
        $this->authorizeAccess($request);
        $tenantId = $request->user()->tenant_id;
        $role = Role::forTenant($tenantId)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        try {
            $cloned = $this->rbacService->duplicateRole($role, $validated['name'], $request->user());

            return back()->with('success', "Role successfully duplicated as '{$cloned->name}'.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Toggle active/inactive status.
     */
    public function toggle(Request $request, string $id): RedirectResponse
    {
        $this->authorizeAccess($request);
        $tenantId = $request->user()->tenant_id;
        $role = Role::where('tenant_id', $tenantId)->findOrFail($id);

        try {
            $updated = $this->rbacService->toggleRoleActive($role, $request->user());
            $state = $updated->is_active ? 'activated' : 'deactivated';

            return back()->with('success', "Role '{$role->name}' {$state}.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Assign or update staff assignments for a role.
     */
    public function assignStaff(Request $request, string $id): RedirectResponse
    {
        $this->authorizeAccess($request);
        $tenantId = $request->user()->tenant_id;
        $role = Role::forTenant($tenantId)->findOrFail($id);

        $validated = $request->validate([
            'staff_ids' => 'present|array',
            'staff_ids.*' => 'integer',
        ]);

        try {
            $currentAssigned = $role->users()->where('users.tenant_id', $tenantId)->pluck('users.id')->toArray();
            $newAssigned = $validated['staff_ids'];

            // Users to add
            $toAdd = array_diff($newAssigned, $currentAssigned);
            foreach ($toAdd as $uid) {
                $user = User::where('tenant_id', $tenantId)->find($uid);
                if ($user) {
                    $this->rbacService->assignRoleToUser($user, $role, $request->user());
                }
            }

            // Users to remove
            $toRemove = array_diff($currentAssigned, $newAssigned);
            foreach ($toRemove as $uid) {
                $user = User::where('tenant_id', $tenantId)->find($uid);
                if ($user) {
                    $this->rbacService->removeRoleFromUser($user, $role, $request->user());
                }
            }

            return back()->with('success', "Staff assignments for '{$role->name}' updated.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Safely delete custom role.
     */
    public function destroy(Request $request, string $id): RedirectResponse
    {
        $this->authorizeAccess($request);
        $tenantId = $request->user()->tenant_id;
        $role = Role::forTenant($tenantId)->findOrFail($id);

        $reassignRoleId = $request->input('reassign_role_id');

        try {
            $result = $this->rbacService->deleteRole($role, $reassignRoleId, $request->user());

            return back()->with('success', $result['message']);
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
