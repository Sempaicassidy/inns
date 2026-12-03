<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantInspectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaasAdminUserStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_toggle_user_status_using_status_column(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'roles' => ['super_admin'],
            'status' => 'active',
        ]);

        $tenant = Tenant::create([
            'name' => 'Safari Lodge',
            'slug' => 'safari-lodge',
            'plan' => 'pro',
            'is_active' => true,
        ]);

        $targetUser = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'receptionist',
            'roles' => ['receptionist'],
            'status' => 'active',
        ]);

        // 1. Deactivate active user
        $deactivateResponse = $this->actingAs($superAdmin)
            ->post(route('saas-admin.users.toggle', $targetUser->id));

        $deactivateResponse->assertRedirect();
        $deactivateResponse->assertSessionHas('success');
        $this->assertEquals('inactive', $targetUser->fresh()->status);

        // 2. Reactivate inactive user
        $reactivateResponse = $this->actingAs($superAdmin)
            ->post(route('saas-admin.users.toggle', $targetUser->id));

        $reactivateResponse->assertRedirect();
        $reactivateResponse->assertSessionHas('success');
        $this->assertEquals('active', $targetUser->fresh()->status);
    }

    public function test_saas_admin_global_users_and_inspection_service_reflect_user_status(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'roles' => ['super_admin'],
            'status' => 'active',
        ]);

        $tenant = Tenant::create([
            'name' => 'Coastal Inn',
            'slug' => 'coastal-inn',
            'plan' => 'enterprise',
            'is_active' => true,
        ]);

        $property = Property::create([
            'tenant_id' => $tenant->id,
            'name' => 'Coastal Main',
            'code' => 'CST01',
            'is_main' => true,
            'is_active' => true,
        ]);

        $activeStaff = User::factory()->create([
            'tenant_id' => $tenant->id,
            'property_id' => $property->id,
            'role' => 'cashier',
            'roles' => ['cashier'],
            'status' => 'active',
        ]);

        $inactiveStaff = User::factory()->create([
            'tenant_id' => $tenant->id,
            'property_id' => $property->id,
            'role' => 'waiter',
            'roles' => ['waiter'],
            'status' => 'inactive',
        ]);

        // Verify SaasAdmin index maps active/inactive correctly
        $indexResponse = $this->actingAs($superAdmin)->get(route('saas-admin.index'));
        $indexResponse->assertOk();
        $indexResponse->assertInertia(function ($page) use ($activeStaff, $inactiveStaff) {
            $users = collect($page->toArray()['props']['global_users']);
            $this->assertTrue($users->firstWhere('id', $activeStaff->id)['is_active']);
            $this->assertFalse($users->firstWhere('id', $inactiveStaff->id)['is_active']);
        });

        // Verify TenantInspectionService metrics and user section
        $service = app(TenantInspectionService::class);
        $metrics = $service->getCrossTenantMetrics();
        $this->assertEquals(3, $metrics['total_users']);
        $this->assertEquals(2, $metrics['active_users']);

        $inspectionUsers = $service->getTenantInspectionData($tenant, 'users')['users'];
        $this->assertEquals(2, $inspectionUsers['total_users']);
        $this->assertEquals(1, $inspectionUsers['active_users']);
    }
}
