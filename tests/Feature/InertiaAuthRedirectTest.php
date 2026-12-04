<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InertiaAuthRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_inertia_put_returns_inertia_location_instead_of_302_to_login(): void
    {
        $response = $this->withHeaders([
            'X-Inertia' => 'true',
        ])->put('/hr/employees/01a1c1bc-9d17-7157-ad46-33e6653ea9d9', [
            'full_name' => 'Test Staff',
        ]);

        $response->assertStatus(409);
        $response->assertHeader('X-Inertia-Location', route('login'));
    }

    public function test_authenticated_inertia_put_validation_error_uses_303_redirect(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test Hotel',
            'slug' => 'test-hotel',
            'plan' => 'enterprise',
            'features' => ['hr_payroll' => true],
        ]);

        $property = Property::create([
            'tenant_id' => $tenant->id,
            'name' => 'Main Branch',
            'code' => 'MB01',
            'is_main' => true,
            'is_active' => true,
        ]);

        $manager = User::factory()->create([
            'tenant_id' => $tenant->id,
            'property_id' => $property->id,
            'role' => 'general_manager',
            'roles' => ['general_manager'],
            'status' => 'active',
        ]);

        $employee = Employee::create([
            'tenant_id' => $tenant->id,
            'property_id' => $property->id,
            'employee_code' => 'EMP-001',
            'full_name' => 'Test Staff',
            'department' => 'Front Office',
            'position' => 'Receptionist',
            'salary_minor' => 10000000,
            'employment_type' => 'full_time',
            'hire_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        $response = $this->actingAs($manager)
            ->from('/hr')
            ->withHeaders(['X-Inertia' => 'true'])
            ->put(route('hr.employees.update', $employee->id), [
                'full_name' => '',
            ]);

        $response->assertStatus(303);
    }
}
