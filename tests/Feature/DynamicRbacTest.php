<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Property;
use App\Models\Role;
use App\Models\RoleAuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RbacService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicRbacTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected Property $propertyA;
    protected User $ownerA;
    protected User $ownerB;
    protected User $staffA;
    protected RbacService $rbacService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rbacService = app(RbacService::class);

        // Run migrations and seeders so permissions and system roles are populated
        $this->artisan('migrate');

        // Create Tenant A
        $this->tenantA = Tenant::create([
            'name' => 'Pearl Beach Resort',
            'slug' => 'pearl-beach',
            'plan' => 'enterprise',
            'features' => [
                'calendar' => true,
                'reservations' => true,
                'housekeeping' => true,
                'accounting' => true,
                'restaurant_pos' => true,
                'grocery_pos' => false, // explicitly disabled
            ],
        ]);

        $this->propertyA = Property::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Pearl Beach Main Wing',
            'currency' => 'TZS',
            'check_in_time' => '14:00',
            'check_out_time' => '10:00',
        ]);

        $this->ownerA = User::factory()->create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'name' => 'John Owner',
            'role' => 'owner',
            'roles' => ['owner'],
        ]);

        $this->staffA = User::factory()->create([
            'tenant_id' => $this->tenantA->id,
            'property_id' => $this->propertyA->id,
            'name' => 'Alice Staff',
            'role' => 'staff',
            'roles' => ['staff'],
        ]);

        // Create Tenant B (for multi-tenant isolation testing)
        $this->tenantB = Tenant::create([
            'name' => 'Zanzibar Retreats',
            'slug' => 'zanzibar-retreats',
            'plan' => 'starter',
        ]);

        $this->ownerB = User::factory()->create([
            'tenant_id' => $this->tenantB->id,
            'name' => 'Bob OwnerB',
            'role' => 'owner',
            'roles' => ['owner'],
        ]);
    }

    /**
     * 1. Business Owner can view roles matrix.
     */
    public function test_01_owner_can_view_roles_index(): void
    {
        $response = $this->actingAs($this->ownerA)->get('/settings/roles');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->component('Settings/Roles/Index')
            ->has('roles')
            ->has('groupedPermissions')
            ->has('staff')
        );
    }

    /**
     * 2. Business Owner can create custom roles.
     */
    public function test_02_owner_can_create_custom_role(): void
    {
        $response = $this->actingAs($this->ownerA)->post('/settings/roles', [
            'name' => 'Front Office Night Auditor',
            'description' => 'Handles overnight arrivals and closes cashiers',
            'is_active' => true,
            'permissions' => ['reservations.view', 'frontoffice.view', 'frontoffice.checkin'],
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('roles', [
            'tenant_id' => $this->tenantA->id,
            'name' => 'Front Office Night Auditor',
            'slug' => 'front_office_night_auditor',
            'is_system' => 0,
        ]);

        $role = Role::where('tenant_id', $this->tenantA->id)->where('slug', 'front_office_night_auditor')->first();
        $this->assertTrue($role->hasPermission('reservations.view'));
        $this->assertTrue($role->hasPermission('frontoffice.checkin'));
        $this->assertFalse($role->hasPermission('rooms.delete'));
    }

    /**
     * 3. Business Owner can rename and update roles.
     */
    public function test_03_owner_can_rename_custom_role(): void
    {
        $role = $this->rbacService->createRole([
            'name' => 'Senior Barman',
            'description' => 'Serves drinks',
        ], $this->tenantA->id, $this->ownerA);

        $response = $this->actingAs($this->ownerA)->put("/settings/roles/{$role->id}", [
            'name' => 'Lead Mixologist',
            'description' => 'Oversees cocktail lounge and inventory',
            'is_active' => true,
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name' => 'Lead Mixologist',
        ]);
    }

    /**
     * 4. Business Owner can assign and revoke permissions in real-time.
     */
    public function test_04_owner_can_assign_and_revoke_permissions(): void
    {
        $role = $this->rbacService->createRole([
            'name' => 'Junior Receptionist',
        ], $this->tenantA->id, $this->ownerA);

        // Step 1: Assign reservations.view and frontoffice.checkin
        $this->actingAs($this->ownerA)->post("/settings/roles/{$role->id}/permissions", [
            'permissions' => ['reservations.view', 'frontoffice.checkin'],
        ])->assertSessionHas('success');

        $this->assertTrue($role->fresh()->hasPermission('reservations.view'));
        $this->assertTrue($role->fresh()->hasPermission('frontoffice.checkin'));
        $this->assertFalse($role->fresh()->hasPermission('reservations.cancel'));

        // Step 2: Revoke frontoffice.checkin and grant reservations.cancel
        $this->actingAs($this->ownerA)->post("/settings/roles/{$role->id}/permissions", [
            'permissions' => ['reservations.view', 'reservations.cancel'],
        ])->assertSessionHas('success');

        $this->assertTrue($role->fresh()->hasPermission('reservations.view'));
        $this->assertFalse($role->fresh()->hasPermission('frontoffice.checkin')); // revoked!
        $this->assertTrue($role->fresh()->hasPermission('reservations.cancel'));
    }

    /**
     * 5. Staff access changes immediately after permission assignment or revocation.
     */
    public function test_05_staff_access_updates_immediately_upon_revocation(): void
    {
        $role = $this->rbacService->createRole([
            'name' => 'Booking Agent',
        ], $this->tenantA->id, $this->ownerA);

        $this->rbacService->syncRolePermissions($role, ['reservations.create'], $this->ownerA);
        $this->rbacService->assignRoleToUser($this->staffA, $role, $this->ownerA);

        // Staff now has permission
        $this->assertTrue($this->staffA->fresh()->hasPermission('reservations.create'));

        // Revoke permission from the role
        $this->rbacService->syncRolePermissions($role, [], $this->ownerA);

        // Staff immediately loses permission without cache delay or code deploy
        $this->assertFalse($this->staffA->fresh()->hasPermission('reservations.create'));
    }

    /**
     * 6. Unauthorized staff receive HTTP 403 on permission-gated routes.
     */
    public function test_06_unauthorized_staff_receives_403_on_protected_endpoints(): void
    {
        // Staff member without settings.manage_roles attempts to create a role
        $response = $this->actingAs($this->staffA)->post('/settings/roles', [
            'name' => 'Unauthorized Role',
        ]);

        $response->assertStatus(403);
    }

    /**
     * 7. Multi-Tenant Isolation: Tenant A cannot access or view Tenant B custom roles.
     */
    public function test_07_tenant_isolation_prevents_accessing_other_tenant_roles(): void
    {
        $roleB = $this->rbacService->createRole([
            'name' => 'Role for Tenant B',
        ], $this->tenantB->id, $this->ownerB);

        // Owner A attempts to edit Tenant B's role
        $response = $this->actingAs($this->ownerA)->put("/settings/roles/{$roleB->id}", [
            'name' => 'Hacked Role Name',
        ]);

        $response->assertStatus(404); // Scoped for tenant returns not found
        $this->assertEquals('Role for Tenant B', $roleB->fresh()->name);
    }

    /**
     * 8. Multi-Tenant Isolation: Tenant A cannot modify Tenant B permissions.
     */
    public function test_08_tenant_isolation_prevents_modifying_other_tenant_permissions(): void
    {
        $roleB = $this->rbacService->createRole([
            'name' => 'Chef B',
            'permissions' => ['pos.sell'],
        ], $this->tenantB->id, $this->ownerB);

        $response = $this->actingAs($this->ownerA)->post("/settings/roles/{$roleB->id}/permissions", [
            'permissions' => ['finance.manage_payments'],
        ]);

        $response->assertStatus(404);
        $this->assertFalse($roleB->fresh()->hasPermission('finance.manage_payments'));
    }

    /**
     * 9. Subscription restrictions: Cannot grant permissions for disabled modules.
     */
    public function test_09_subscription_restrictions_prevent_granting_unsubscribed_modules(): void
    {
        // Tenant A has grocery_pos set to FALSE
        $role = $this->rbacService->createRole([
            'name' => 'Store Clerk',
        ], $this->tenantA->id, $this->ownerA);

        $this->actingAs($this->ownerA)->post("/settings/roles/{$role->id}/permissions", [
            'permissions' => ['reservations.view', 'grocery.sell'], // grocery.sell is not in plan
        ]);

        // grocery.sell is stripped by subscription filter
        $this->assertTrue($role->fresh()->hasPermission('reservations.view'));
        $this->assertFalse($role->fresh()->hasPermission('grocery.sell'));
    }

    /**
     * 10. Protected system roles cannot be deleted.
     */
    public function test_10_protected_system_roles_cannot_be_deleted(): void
    {
        $systemRole = Role::where('slug', 'general_manager')->first();
        $this->assertNotNull($systemRole);
        $this->assertTrue($systemRole->is_system);

        // Attempt to delete system role
        $response = $this->actingAs($this->ownerA)->delete("/settings/roles/{$systemRole->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('roles', ['id' => $systemRole->id]);
    }

    /**
     * 11. Last Business Owner cannot be accidentally removed.
     */
    public function test_11_last_business_owner_cannot_be_removed(): void
    {
        $ownerRole = Role::where('slug', 'owner')->first();
        $this->assertNotNull($ownerRole);

        // Expect exception when trying to remove the sole owner
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Safety lock: Cannot remove the last Business Owner');

        $this->rbacService->removeRoleFromUser($this->ownerA, $ownerRole, $this->ownerA);
    }

    /**
     * 12. Safe role deletion with staff reassignment.
     */
    public function test_12_role_deletion_reassigns_staff_safely(): void
    {
        $oldRole = $this->rbacService->createRole(['name' => 'Temporary Trainee'], $this->tenantA->id, $this->ownerA);
        $newRole = $this->rbacService->createRole(['name' => 'Permanent Staff'], $this->tenantA->id, $this->ownerA);

        // Assign staff to old role
        $this->rbacService->assignRoleToUser($this->staffA, $oldRole, $this->ownerA);
        $this->assertContains($this->staffA->id, $oldRole->users()->pluck('users.id')->toArray());

        // Delete old role with reassignment to new role
        $response = $this->actingAs($this->ownerA)->delete("/settings/roles/{$oldRole->id}", [
            'reassign_role_id' => $newRole->id,
        ]);

        $response->assertSessionHas('success');

        // Old role is deleted
        $this->assertSoftDeleted('roles', ['id' => $oldRole->id]);

        // Staff member was safely reassigned to new role
        $this->assertContains($this->staffA->id, $newRole->users()->pluck('users.id')->toArray());
    }

    /**
     * 13. Audit logs record all role and permission changes.
     */
    public function test_13_audit_trail_records_changes(): void
    {
        $role = $this->rbacService->createRole(['name' => 'Security Guard'], $this->tenantA->id, $this->ownerA);

        $this->assertDatabaseHas('role_audit_logs', [
            'tenant_id' => $this->tenantA->id,
            'user_id' => $this->ownerA->id,
            'action' => 'role_created',
            'role_name' => 'Security Guard',
        ]);
    }

    /**
     * 14. Role duplication clones the full permission matrix.
     */
    public function test_14_role_duplication_clones_permissions(): void
    {
        $source = $this->rbacService->createRole([
            'name' => 'Head Waiter',
            'permissions' => ['pos.view', 'pos.sell'],
        ], $this->tenantA->id, $this->ownerA);

        $response = $this->actingAs($this->ownerA)->post("/settings/roles/{$source->id}/duplicate", [
            'name' => 'Assistant Head Waiter',
        ]);

        $response->assertSessionHas('success');

        $clone = Role::where('tenant_id', $this->tenantA->id)->where('name', 'Assistant Head Waiter')->first();
        $this->assertNotNull($clone);
        $this->assertTrue($clone->hasPermission('pos.view'));
        $this->assertTrue($clone->hasPermission('pos.sell'));
    }

    /**
     * 15. Inertia shared props include active user permissions.
     */
    public function test_15_inertia_shared_props_include_permissions(): void
    {
        $response = $this->actingAs($this->ownerA)->get('/settings/roles');
        $response->assertStatus(200);

        $sharedAuth = $response->viewData('page')['props']['auth'] ?? [];
        $this->assertArrayHasKey('permissions', $sharedAuth);
        $this->assertNotEmpty($sharedAuth['permissions']);
    }
}
