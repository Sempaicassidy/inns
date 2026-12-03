<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\PosCategory;
use App\Models\PosItem;
use App\Models\Property;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RbacService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GroceryCashierRoleAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected Property $property;

    protected User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Lavede Homeland',
            'slug' => 'lavede-homeland',
            'plan' => 'enterprise',
            'features' => [
                'restaurant_pos' => true,
                'grocery_pos' => true,
                'hr_payroll' => true,
            ],
        ]);

        $this->property = Property::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Lavede Main',
            'code' => 'LAV01',
            'is_main' => true,
            'is_active' => true,
        ]);

        $this->manager = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'property_id' => $this->property->id,
            'role' => 'general_manager',
            'roles' => ['general_manager'],
            'status' => 'active',
        ]);
    }

    public function test_changing_employee_from_pos_cashier_to_grocery_cashier_routes_to_grocery_pos_with_items(): void
    {
        $cashier = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'property_id' => $this->property->id,
            'name' => 'Winfrida Jackson',
            'email' => 'winfrida@lavede.test',
            'role' => 'pos_cashier',
            'roles' => ['pos_cashier'],
            'status' => 'active',
        ]);

        $posRole = Role::whereNull('tenant_id')->where('slug', 'pos_cashier')->first();
        if ($posRole) {
            DB::table('user_has_roles')->insert([
                'user_id' => $cashier->id,
                'role_id' => $posRole->id,
                'tenant_id' => $this->tenant->id,
            ]);
        }

        $employee = Employee::create([
            'tenant_id' => $this->tenant->id,
            'property_id' => $this->property->id,
            'user_id' => $cashier->id,
            'employee_code' => 'EMP-WINF',
            'full_name' => 'Winfrida Jackson',
            'department' => 'Food & Beverage',
            'position' => 'Cashier',
            'salary_minor' => 45000000,
            'employment_type' => 'full_time',
            'hire_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        // Seed grocery items in DB (while restaurant has 0 items)
        $cat = PosCategory::create([
            'tenant_id' => $this->tenant->id,
            'property_id' => $this->property->id,
            'department' => 'grocery',
            'name' => 'Bottled Drinks',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        PosItem::create([
            'tenant_id' => $this->tenant->id,
            'property_id' => $this->property->id,
            'pos_category_id' => $cat->id,
            'department' => 'grocery',
            'name' => 'Kilimanjaro Water 1.5L',
            'code' => 'SKU-WATER-15',
            'price_minor' => 150000,
            'cost_price_minor' => 90000,
            'stock_quantity' => 50,
            'reorder_level' => 10,
            'unit' => 'btl',
            'is_available' => true,
        ]);

        // Manager reassigns Winfrida in HR to grocery_cashier
        $this->actingAs($this->manager)
            ->put(route('hr.employees.update', $employee->id), [
                'full_name' => 'Winfrida Jackson',
                'department' => 'Super / Mini Market',
                'position' => 'Supermarket Cashier',
                'salary_minor' => 45000000,
                'employment_type' => 'full_time',
                'hire_date' => now()->toDateString(),
                'status' => 'active',
                'system_role' => 'grocery_cashier',
            ])
            ->assertRedirect();

        $cashier->refresh();
        $this->assertEquals('grocery_cashier', $cashier->role);
        $this->assertEquals(['grocery_cashier'], $cashier->roles);
        $this->assertEquals(['grocery_cashier'], $cashier->roles_list);
        $this->assertEquals('grocery_cashier', $cashier->active_role);

        // Visiting /dashboard routes her straight to Super / Mini Market dashboard (not Restaurant /pos)
        $this->actingAs($cashier)
            ->get('/dashboard')
            ->assertRedirect(route('grocery.dashboard'));

        // Visiting /grocery/pos renders DB grocery items cleanly
        $this->actingAs($cashier)
            ->get(route('grocery.pos'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Grocery/POS')
                ->has('items', 1)
                ->where('items.0.name', 'Kilimanjaro Water 1.5L')
            );
    }

    public function test_custom_dynamic_grocery_role_routes_to_grocery_dashboard(): void
    {
        $rbac = app(RbacService::class);
        $customRole = $rbac->createRole([
            'name' => 'Mini Market Cashier',
            'permissions' => ['grocery.view', 'grocery.sell'],
        ], $this->tenant->id, $this->manager);

        $staff = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'property_id' => $this->property->id,
            'role' => 'mini_market_cashier',
            'roles' => ['mini_market_cashier'],
            'status' => 'active',
        ]);

        $rbac->assignRoleToUser($staff, $customRole, $this->manager);

        $this->assertEquals('grocery.dashboard', User::getRoleDashboardRoute($staff->active_role));
        $this->assertTrue(\App\Http\Middleware\EnsureModuleAccess::roleCanAccessModule('grocery_pos', $staff->active_role, $staff));

        $this->actingAs($staff)
            ->get('/dashboard')
            ->assertRedirect(route('grocery.dashboard'));

        $this->actingAs($staff)
            ->get(route('grocery.pos'))
            ->assertOk();
    }
}
