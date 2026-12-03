<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\RoleAuditLog;
use App\Models\Tenant;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RbacService
{
    /**
     * Create a new custom role.
     */
    public function createRole(array $data, ?string $tenantId, ?User $actor = null): Role
    {
        return DB::transaction(function () use ($data, $tenantId, $actor) {
            $name = trim($data['name']);
            $baseSlug = Str::slug($data['slug'] ?? $name, '_');

            // Prevent reserving protected system slugs
            if (in_array($baseSlug, ['super_admin', 'owner']) && (! $actor || ! $actor->isSuperAdmin())) {
                throw new Exception('The specified role identifier is reserved and cannot be created.');
            }

            // Ensure unique slug within tenant
            $existing = Role::where('slug', $baseSlug)
                ->where(function ($q) use ($tenantId) {
                    $q->where('tenant_id', $tenantId);
                    if ($tenantId === null) {
                        $q->orWhereNull('tenant_id');
                    }
                })->first();

            if ($existing) {
                throw new Exception("A role with the name or identifier '{$name}' already exists.");
            }

            $role = Role::create([
                'tenant_id' => $tenantId,
                'name' => $name,
                'slug' => $baseSlug,
                'description' => $data['description'] ?? null,
                'is_system' => false,
                'is_active' => $data['is_active'] ?? true,
                'created_by' => $actor?->id,
            ]);

            // Assign initial permissions if provided
            if (! empty($data['permissions']) && is_array($data['permissions'])) {
                $this->syncRolePermissions($role, $data['permissions'], $actor, false);
            }

            // Assign initial staff if provided
            if (! empty($data['staff_ids']) && is_array($data['staff_ids'])) {
                foreach ($data['staff_ids'] as $staffId) {
                    $staff = User::where('tenant_id', $tenantId)->find($staffId);
                    if ($staff) {
                        $this->assignRoleToUser($staff, $role, $actor, false);
                    }
                }
            }

            RoleAuditLog::record([
                'tenant_id' => $tenantId,
                'user_id' => $actor?->id,
                'action' => 'role_created',
                'role_id' => $role->id,
                'role_name' => $role->name,
                'new_values' => [
                    'name' => $role->name,
                    'slug' => $role->slug,
                    'description' => $role->description,
                ],
            ]);

            return $role->load(['permissions', 'users']);
        });
    }

    /**
     * Update/rename an existing role.
     */
    public function updateRole(Role $role, array $data, ?User $actor = null): Role
    {
        return DB::transaction(function () use ($role, $data, $actor) {
            // Protect system roles from being renamed by non-superadmins
            if ($role->is_system && (! $actor || ! $actor->isSuperAdmin())) {
                throw new Exception('Protected system roles cannot be modified.');
            }

            $oldValues = [
                'name' => $role->name,
                'description' => $role->description,
                'is_active' => $role->is_active,
            ];

            $updateData = [];
            if (! empty($data['name'])) {
                $updateData['name'] = trim($data['name']);
            }
            if (array_key_exists('description', $data)) {
                $updateData['description'] = $data['description'];
            }
            if (array_key_exists('is_active', $data)) {
                $updateData['is_active'] = (bool) $data['is_active'];
            }

            $role->update($updateData);

            if (isset($data['permissions']) && is_array($data['permissions'])) {
                $this->syncRolePermissions($role, $data['permissions'], $actor, false);
            }

            RoleAuditLog::record([
                'tenant_id' => $role->tenant_id,
                'user_id' => $actor?->id,
                'action' => 'role_updated',
                'role_id' => $role->id,
                'role_name' => $role->name,
                'old_values' => $oldValues,
                'new_values' => [
                    'name' => $role->name,
                    'description' => $role->description,
                    'is_active' => $role->is_active,
                ],
            ]);

            return $role->load(['permissions', 'users']);
        });
    }

    /**
     * Duplicate a role with its full permission matrix.
     */
    public function duplicateRole(Role $sourceRole, string $newName, ?User $actor = null): Role
    {
        return DB::transaction(function () use ($sourceRole, $newName, $actor) {
            $baseSlug = Str::slug($newName, '_');

            $existing = Role::where('slug', $baseSlug)
                ->where(function ($q) use ($sourceRole) {
                    $q->where('tenant_id', $sourceRole->tenant_id);
                    if ($sourceRole->tenant_id === null) {
                        $q->orWhereNull('tenant_id');
                    }
                })->first();

            if ($existing) {
                $baseSlug .= '_'.rand(100, 999);
            }

            $newRole = Role::create([
                'tenant_id' => $sourceRole->tenant_id,
                'name' => trim($newName),
                'slug' => $baseSlug,
                'description' => "Cloned from {$sourceRole->name}. ".($sourceRole->description ?? ''),
                'is_system' => false,
                'is_active' => true,
                'created_by' => $actor?->id,
            ]);

            $permissionIds = $sourceRole->permissions()->pluck('permissions.id')->toArray();
            $newRole->permissions()->sync($permissionIds);

            RoleAuditLog::record([
                'tenant_id' => $sourceRole->tenant_id,
                'user_id' => $actor?->id,
                'action' => 'role_duplicated',
                'role_id' => $newRole->id,
                'role_name' => $newRole->name,
                'old_values' => ['cloned_from_id' => $sourceRole->id, 'cloned_from_name' => $sourceRole->name],
                'new_values' => ['name' => $newRole->name, 'slug' => $newRole->slug],
            ]);

            return $newRole->load(['permissions', 'users']);
        });
    }

    /**
     * Toggle active status of a role.
     */
    public function toggleRoleActive(Role $role, ?User $actor = null): Role
    {
        if ($role->is_system) {
            throw new Exception('System roles cannot be deactivated.');
        }

        $newState = ! $role->is_active;
        $role->update(['is_active' => $newState]);

        RoleAuditLog::record([
            'tenant_id' => $role->tenant_id,
            'user_id' => $actor?->id,
            'action' => $newState ? 'role_activated' : 'role_deactivated',
            'role_id' => $role->id,
            'role_name' => $role->name,
            'new_values' => ['is_active' => $newState],
        ]);

        return $role;
    }

    /**
     * Safely delete a custom role with staff reassignment or removal.
     */
    public function deleteRole(Role $role, ?string $reassignRoleId = null, ?User $actor = null): array
    {
        return DB::transaction(function () use ($role, $reassignRoleId, $actor) {
            if ($role->is_system) {
                throw new Exception('Protected system roles cannot be deleted.');
            }

            if ($role->slug === 'owner') {
                throw new Exception('The primary Owner role cannot be deleted.');
            }

            // Check staff assignments
            $assignedStaffIds = DB::table('user_has_roles')
                ->where('role_id', $role->id)
                ->pluck('user_id')
                ->toArray();

            $reassignedTo = null;
            if (! empty($assignedStaffIds)) {
                if ($reassignRoleId) {
                    $targetRole = Role::forTenant($role->tenant_id)->findOrFail($reassignRoleId);

                    foreach ($assignedStaffIds as $uid) {
                        DB::table('user_has_roles')->updateOrInsert(
                            ['user_id' => $uid, 'role_id' => $targetRole->id],
                            ['tenant_id' => $role->tenant_id]
                        );
                    }
                    $reassignedTo = $targetRole->name;
                }

                // Remove assignments from the deleting role
                DB::table('user_has_roles')->where('role_id', $role->id)->delete();
            }

            // Detach permissions
            $role->permissions()->detach();

            RoleAuditLog::record([
                'tenant_id' => $role->tenant_id,
                'user_id' => $actor?->id,
                'action' => 'role_deleted',
                'role_id' => $role->id,
                'role_name' => $role->name,
                'old_values' => [
                    'name' => $role->name,
                    'slug' => $role->slug,
                    'affected_staff_count' => count($assignedStaffIds),
                    'reassigned_to' => $reassignedTo,
                ],
            ]);

            $role->delete();

            return [
                'success' => true,
                'message' => "Role '{$role->name}' was deleted successfully.",
                'affected_staff_count' => count($assignedStaffIds),
                'reassigned_to' => $reassignedTo,
            ];
        });
    }

    /**
     * Assign & revoke permissions for a role in real-time.
     */
    public function syncRolePermissions(Role $role, array $permissionSlugs, ?User $actor = null, bool $log = true): Role
    {
        return DB::transaction(function () use ($role, $permissionSlugs, $actor, $log) {
            // Protect system super_admin from losing rights
            if ($role->slug === 'super_admin' && (! $actor || ! $actor->isSuperAdmin())) {
                throw new Exception('Super Admin permissions cannot be modified.');
            }

            // Verify subscription features: Tenant cannot grant permissions for modules they do not have
            if ($role->tenant_id) {
                $tenant = Tenant::find($role->tenant_id);
                if ($tenant) {
                    $validSlugs = [];
                    foreach ($permissionSlugs as $slug) {
                        $p = Permission::where('slug', $slug)->first();
                        if ($p && (new User)->isModuleEnabledForTenant($p->module, $tenant)) {
                            $validSlugs[] = $slug;
                        }
                    }
                    $permissionSlugs = $validSlugs;
                }
            }

            $oldPermissions = $role->permissions()->pluck('permissions.slug')->toArray();

            $permissionIds = Permission::whereIn('slug', $permissionSlugs)->pluck('id')->toArray();
            $role->permissions()->sync($permissionIds);

            if ($log) {
                RoleAuditLog::record([
                    'tenant_id' => $role->tenant_id,
                    'user_id' => $actor?->id,
                    'action' => 'permissions_synced',
                    'role_id' => $role->id,
                    'role_name' => $role->name,
                    'old_values' => ['permissions' => $oldPermissions],
                    'new_values' => ['permissions' => $permissionSlugs],
                ]);
            }

            return $role->load('permissions');
        });
    }

    /**
     * Assign a role to a staff member.
     */
    public function assignRoleToUser(User $user, Role $role, ?User $actor = null, bool $log = true): void
    {
        DB::transaction(function () use ($user, $role, $actor, $log) {
            // Cross-tenant IDOR protection
            if ($role->tenant_id && $user->tenant_id && $role->tenant_id !== $user->tenant_id) {
                throw new Exception('Unauthorized: Role does not belong to the user tenant workspace.');
            }

            // Prevent non-superadmins from assigning super_admin
            if ($role->slug === 'super_admin' && (! $actor || ! $actor->isSuperAdmin())) {
                throw new Exception('Unauthorized: Cannot assign SaaS Super Admin privileges.');
            }

            DB::table('user_has_roles')->updateOrInsert(
                ['user_id' => $user->id, 'role_id' => $role->id],
                ['tenant_id' => $user->tenant_id]
            );

            // Sync legacy roles array on user model for seamless compatibility
            $roles = is_array($user->roles) ? $user->roles : ($user->role ? [$user->role] : []);
            $update = [];
            if (! in_array($role->slug, $roles, true)) {
                $roles[] = $role->slug;
                $update['roles'] = array_values(array_unique($roles));
            }
            if (empty($user->role) || $user->role === 'staff') {
                $update['role'] = $role->slug;
            }
            if (! empty($update)) {
                $user->update($update);
            }

            if ($log) {
                RoleAuditLog::record([
                    'tenant_id' => $user->tenant_id,
                    'user_id' => $actor?->id,
                    'action' => 'role_assigned_to_user',
                    'role_id' => $role->id,
                    'role_name' => $role->name,
                    'target_user_id' => $user->id,
                    'target_user_name' => $user->name,
                    'new_values' => ['role_slug' => $role->slug],
                ]);
            }
        });
    }

    /**
     * Remove a role from a staff member.
     */
    public function removeRoleFromUser(User $user, Role $role, ?User $actor = null, bool $log = true): void
    {
        DB::transaction(function () use ($user, $role, $actor, $log) {
            // Safety: Protect accidental removal of last Business Owner
            if (in_array($role->slug, ['owner', 'super_admin'])) {
                $ownersCount = User::where('tenant_id', $user->tenant_id)
                    ->where(function ($q) {
                        $q->where('role', 'owner')
                            ->orWhereJsonContains('roles', 'owner');
                    })
                    ->count();

                if ($ownersCount <= 1 && ($user->role === 'owner' || (is_array($user->roles) && in_array('owner', $user->roles)))) {
                    throw new Exception('Safety lock: Cannot remove the last Business Owner from this hotel workspace.');
                }
            }

            DB::table('user_has_roles')
                ->where('user_id', $user->id)
                ->where('role_id', $role->id)
                ->delete();

            // Update legacy roles array and primary role if removed
            $newRoles = is_array($user->roles) ? array_values(array_diff($user->roles, [$role->slug])) : [];
            $update = ['roles' => $newRoles];
            if ($user->role === $role->slug) {
                $update['role'] = $newRoles[0] ?? 'staff';
            }
            $user->update($update);

            if ($log) {
                RoleAuditLog::record([
                    'tenant_id' => $user->tenant_id,
                    'user_id' => $actor?->id,
                    'action' => 'role_removed_from_user',
                    'role_id' => $role->id,
                    'role_name' => $role->name,
                    'target_user_id' => $user->id,
                    'target_user_name' => $user->name,
                    'old_values' => ['role_slug' => $role->slug],
                ]);
            }
        });
    }

    /**
     * Retrieve all available roles for a tenant.
     */
    public function getTenantRoles(string $tenantId)
    {
        return Role::forTenant($tenantId)
            ->with(['permissions', 'users:id,name,email,role,status'])
            ->withCount(['permissions', 'users'])
            ->orderByRaw('is_system DESC, name ASC')
            ->get();
    }

    /**
     * Retrieve all permissions grouped by module.
     */
    public function getGroupedPermissions(?Tenant $tenant = null): array
    {
        $permissions = Permission::all();

        $grouped = [];
        foreach ($permissions as $p) {
            $isAllowedBySubscription = true;
            if ($tenant) {
                $isAllowedBySubscription = (new User)->isModuleEnabledForTenant($p->module, $tenant);
            }

            $grouped[$p->module][] = [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'description' => $p->description,
                'module' => $p->module,
                'is_allowed_by_subscription' => $isAllowedBySubscription,
            ];
        }

        return $grouped;
    }
}
