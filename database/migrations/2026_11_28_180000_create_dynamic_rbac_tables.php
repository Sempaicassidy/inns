<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Roles table
        Schema::create('roles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('slug', 100);
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'slug'], 'roles_tenant_slug_idx');
            $table->index(['tenant_id', 'is_active'], 'roles_tenant_active_idx');
        });

        // 2. Permissions table
        Schema::create('permissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('module', 50)->index();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(true);
            $table->timestamps();
        });

        // 3. Role has permissions pivot
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->foreignUuid('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignUuid('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id'], 'role_perm_primary');
        });

        // 4. User has roles pivot
        Schema::create('user_has_roles', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignUuid('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->primary(['user_id', 'role_id'], 'user_role_primary');
            $table->index(['tenant_id', 'user_id'], 'user_has_roles_tenant_idx');
        });

        // 5. Role audit logs table
        Schema::create('role_audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50)->index();
            $table->uuid('role_id')->nullable()->index();
            $table->string('role_name', 100);
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('target_user_name', 150)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // 6. Seed System Standard Permissions
        $permissions = [
            // Dashboard
            ['module' => 'dashboard', 'name' => 'View Dashboard', 'slug' => 'dashboard.view', 'description' => 'Access operational dashboard and metrics'],
            ['module' => 'dashboard', 'name' => 'View Analytics', 'slug' => 'dashboard.analytics', 'description' => 'View performance and executive business analytics'],
            ['module' => 'dashboard', 'name' => 'Export Dashboard Data', 'slug' => 'dashboard.export', 'description' => 'Export dashboard summary reports'],

            // Reservations
            ['module' => 'reservations', 'name' => 'View Reservations', 'slug' => 'reservations.view', 'description' => 'View hotel reservation list and guest booking records'],
            ['module' => 'reservations', 'name' => 'Create Reservation', 'slug' => 'reservations.create', 'description' => 'Create new reservations and book rooms'],
            ['module' => 'reservations', 'name' => 'Edit Reservation', 'slug' => 'reservations.edit', 'description' => 'Modify reservation dates, room assignments, and guest details'],
            ['module' => 'reservations', 'name' => 'Cancel Reservation', 'slug' => 'reservations.cancel', 'description' => 'Cancel reservations and immediately release room inventory'],
            ['module' => 'reservations', 'name' => 'Confirm Reservation', 'slug' => 'reservations.confirm', 'description' => 'Confirm tentative bookings and mark deposit payments'],
            ['module' => 'reservations', 'name' => 'Refund Reservation', 'slug' => 'reservations.refund', 'description' => 'Process reservation deposits and cancellation refunds'],

            // Front Office
            ['module' => 'frontoffice', 'name' => 'View Front Office', 'slug' => 'frontoffice.view', 'description' => 'Access front desk timeline, room grid, and arrivals'],
            ['module' => 'frontoffice', 'name' => 'Guest Check-in', 'slug' => 'frontoffice.checkin', 'description' => 'Perform guest check-in, key card issue, and identity verification'],
            ['module' => 'frontoffice', 'name' => 'Guest Check-out', 'slug' => 'frontoffice.checkout', 'description' => 'Perform guest check-out, folio settlement, and invoice printing'],
            ['module' => 'frontoffice', 'name' => 'Assign Room', 'slug' => 'frontoffice.assign_room', 'description' => 'Assign specific physical rooms to reservations and walk-ins'],

            // Room Management
            ['module' => 'rooms', 'name' => 'View Rooms & Inventory', 'slug' => 'rooms.view', 'description' => 'View physical room inventory, types, and arrangement grid'],
            ['module' => 'rooms', 'name' => 'Create Rooms', 'slug' => 'rooms.create', 'description' => 'Add new physical rooms and define room numbers'],
            ['module' => 'rooms', 'name' => 'Edit Rooms', 'slug' => 'rooms.edit', 'description' => 'Update room descriptions, amenities, and floor allocations'],
            ['module' => 'rooms', 'name' => 'Delete Rooms', 'slug' => 'rooms.delete', 'description' => 'Remove physical rooms from inventory'],
            ['module' => 'rooms', 'name' => 'Update Rates & Pricing', 'slug' => 'rooms.update_rates', 'description' => 'Manage rate plans, seasonal pricing, and meal additions'],
            ['module' => 'rooms', 'name' => 'Manage Room Availability', 'slug' => 'rooms.manage_availability', 'description' => 'Block rooms for maintenance or hold inventory'],

            // Restaurant & POS
            ['module' => 'pos', 'name' => 'View Restaurant POS', 'slug' => 'pos.view', 'description' => 'Access Restaurant & Bar POS cash register and menus'],
            ['module' => 'pos', 'name' => 'Sell Items & Orders', 'slug' => 'pos.sell', 'description' => 'Take food and beverage orders and process cash/mobile sales'],
            ['module' => 'pos', 'name' => 'Refund POS Orders', 'slug' => 'pos.refund', 'description' => 'Process POS bill reversals and customer refunds'],
            ['module' => 'pos', 'name' => 'Apply Discounts', 'slug' => 'pos.discount', 'description' => 'Apply bill discounts and promotions at POS'],
            ['module' => 'pos', 'name' => 'Manage Tables & Orders', 'slug' => 'pos.manage_orders', 'description' => 'Manage restaurant tables, kitchen tickets, and transfers'],

            // Grocery POS
            ['module' => 'grocery', 'name' => 'View Supermarket POS', 'slug' => 'grocery.view', 'description' => 'Access Grocery & Supermarket POS register'],
            ['module' => 'grocery', 'name' => 'Sell Grocery Items', 'slug' => 'grocery.sell', 'description' => 'Scan barcodes, process cart checkout, and print receipts'],
            ['module' => 'grocery', 'name' => 'Manage Grocery Inventory', 'slug' => 'grocery.inventory', 'description' => 'Manage supermarket stock levels, pricing, and reorder points'],

            // Housekeeping
            ['module' => 'housekeeping', 'name' => 'View Housekeeping', 'slug' => 'housekeeping.view', 'description' => 'View housekeeping dashboard and room cleaning statuses'],
            ['module' => 'housekeeping', 'name' => 'Assign Housekeeping Tasks', 'slug' => 'housekeeping.assign_tasks', 'description' => 'Assign daily cleaning tasks to housekeepers'],
            ['module' => 'housekeeping', 'name' => 'Update Room Status', 'slug' => 'housekeeping.update_status', 'description' => 'Change room status between Clean, Dirty, and In-Progress'],
            ['module' => 'housekeeping', 'name' => 'Verify & Inspect Rooms', 'slug' => 'housekeeping.verify_rooms', 'description' => 'Inspect cleaned rooms and certify them as Ready for Check-in'],

            // Maintenance
            ['module' => 'maintenance', 'name' => 'View Maintenance', 'slug' => 'maintenance.view', 'description' => 'View work orders and maintenance tickets'],
            ['module' => 'maintenance', 'name' => 'Create Maintenance Ticket', 'slug' => 'maintenance.create_ticket', 'description' => 'Report broken equipment or room maintenance issues'],
            ['module' => 'maintenance', 'name' => 'Update Maintenance Ticket', 'slug' => 'maintenance.update_ticket', 'description' => 'Resolve repair tickets and mark rooms back in service'],

            // Finance & Accounting
            ['module' => 'finance', 'name' => 'View Finance & Folios', 'slug' => 'finance.view', 'description' => 'Access guest folios, cashier ledgers, and accounts'],
            ['module' => 'finance', 'name' => 'Record Transactions', 'slug' => 'finance.transactions', 'description' => 'Post room charges, incidentals, and manual adjustments'],
            ['module' => 'finance', 'name' => 'Record Expenses', 'slug' => 'finance.expenses', 'description' => 'Log hotel petty cash expenses and operational costs'],
            ['module' => 'finance', 'name' => 'View Financial Reports', 'slug' => 'finance.reports', 'description' => 'Inspect profit/loss, daily revenues, and cashier closures'],
            ['module' => 'finance', 'name' => 'Export Financial Data', 'slug' => 'finance.export', 'description' => 'Export tax receipts, VFD records, and accounting ledgers'],
            ['module' => 'finance', 'name' => 'Manage Payments', 'slug' => 'finance.manage_payments', 'description' => 'Accept guest payments, deposits, and bill settlements'],

            // Reports
            ['module' => 'reports', 'name' => 'View Reports Center', 'slug' => 'reports.view', 'description' => 'Access business and operational reports'],
            ['module' => 'reports', 'name' => 'Export Reports', 'slug' => 'reports.export', 'description' => 'Export reports to PDF and Excel format'],
            ['module' => 'reports', 'name' => 'Financial Reports', 'slug' => 'reports.financial', 'description' => 'Generate revenue summaries, ADR, and RevPAR reports'],
            ['module' => 'reports', 'name' => 'Occupancy Reports', 'slug' => 'reports.occupancy', 'description' => 'Generate daily occupancy percentage and room night statistics'],
            ['module' => 'reports', 'name' => 'Revenue Reports', 'slug' => 'reports.revenue', 'description' => 'Track departmental revenue breakdown'],

            // Staff Management
            ['module' => 'staff', 'name' => 'View Staff & HR', 'slug' => 'staff.view', 'description' => 'View staff list, shifts, and attendance'],
            ['module' => 'staff', 'name' => 'Create Staff Member', 'slug' => 'staff.create', 'description' => 'Add new employees and create system accounts'],
            ['module' => 'staff', 'name' => 'Edit Staff Member', 'slug' => 'staff.edit', 'description' => 'Update staff details, shifts, and contact information'],
            ['module' => 'staff', 'name' => 'Delete Staff Member', 'slug' => 'staff.delete', 'description' => 'Deactivate or delete employee system access'],
            ['module' => 'staff', 'name' => 'Assign Staff Roles', 'slug' => 'staff.assign_roles', 'description' => 'Grant or revoke roles and access levels to staff'],

            // Settings
            ['module' => 'settings', 'name' => 'View Settings', 'slug' => 'settings.view', 'description' => 'Access hotel branding, receipt configuration, and profile'],
            ['module' => 'settings', 'name' => 'Edit Settings', 'slug' => 'settings.edit', 'description' => 'Update hotel policies, check-in times, and logos'],
            ['module' => 'settings', 'name' => 'Manage Integrations', 'slug' => 'settings.manage_integrations', 'description' => 'Configure VFD TRA, WhatsApp API, and SMS gateways'],
            ['module' => 'settings', 'name' => 'Manage Dynamic Roles & Permissions', 'slug' => 'settings.manage_roles', 'description' => 'Create, edit, duplicate, and delete custom staff roles and permissions'],

            // Marketplace
            ['module' => 'marketplace', 'name' => 'View Marketplace Hub', 'slug' => 'marketplace.view', 'description' => 'View published hotel listing and public room status'],
            ['module' => 'marketplace', 'name' => 'Manage Marketplace Listing', 'slug' => 'marketplace.manage_listing', 'description' => 'Edit marketplace title, descriptions, amenities, and photos'],
            ['module' => 'marketplace', 'name' => 'View Marketplace Payouts', 'slug' => 'marketplace.view_payouts', 'description' => 'Inspect settlement balance, Haula commission, and request payouts'],
        ];

        $now = now();
        $permMap = [];
        foreach ($permissions as $p) {
            $id = (string) Str::uuid();
            DB::table('permissions')->insert([
                'id' => $id,
                'module' => $p['module'],
                'name' => $p['name'],
                'slug' => $p['slug'],
                'description' => $p['description'],
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $permMap[$p['slug']] = $id;
        }

        // 7. Seed Canonical System Roles
        $systemRoles = [
            [
                'name' => 'SaaS Super Administrator',
                'slug' => 'super_admin',
                'description' => 'Global Haula platform administrator with unrestricted access across all tenants and modules.',
                'is_system' => true,
                'permissions' => array_keys($permMap),
            ],
            [
                'name' => 'Property Owner / Director',
                'slug' => 'owner',
                'description' => 'Executive business owner with full administrative authority over the hotel property.',
                'is_system' => true,
                'permissions' => array_keys($permMap),
            ],
            [
                'name' => 'General Manager',
                'slug' => 'general_manager',
                'description' => 'Senior executive overseeing daily property operations, staff, and financial performance.',
                'is_system' => true,
                'permissions' => array_keys($permMap),
            ],
            [
                'name' => 'Hotel Manager',
                'slug' => 'manager',
                'description' => 'Operations manager responsible for daily front office, rooms, and guest service delivery.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'dashboard.analytics', 'dashboard.export',
                    'reservations.view', 'reservations.create', 'reservations.edit', 'reservations.cancel', 'reservations.confirm',
                    'frontoffice.view', 'frontoffice.checkin', 'frontoffice.checkout', 'frontoffice.assign_room',
                    'rooms.view', 'rooms.update_rates', 'rooms.manage_availability',
                    'pos.view', 'pos.sell', 'pos.manage_orders',
                    'housekeeping.view', 'housekeeping.assign_tasks', 'housekeeping.verify_rooms',
                    'maintenance.view', 'maintenance.create_ticket', 'maintenance.update_ticket',
                    'finance.view', 'finance.transactions', 'finance.reports', 'finance.manage_payments',
                    'reports.view', 'reports.export', 'reports.occupancy', 'reports.revenue',
                    'staff.view', 'staff.create', 'staff.edit',
                    'settings.view', 'marketplace.view', 'marketplace.manage_listing',
                ],
            ],
            [
                'name' => 'Front Desk Receptionist',
                'slug' => 'receptionist',
                'description' => 'Front office staff handling guest inquiries, check-ins, check-outs, and room allocations.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view',
                    'reservations.view', 'reservations.create', 'reservations.edit', 'reservations.confirm',
                    'frontoffice.view', 'frontoffice.checkin', 'frontoffice.checkout', 'frontoffice.assign_room',
                    'rooms.view', 'finance.view', 'finance.transactions', 'finance.manage_payments',
                    'housekeeping.view',
                ],
            ],
            [
                'name' => 'Accountant / Financial Officer',
                'slug' => 'accountant',
                'description' => 'Finance specialist managing guest folios, cashier closures, invoices, and accounting ledgers.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view', 'dashboard.analytics', 'dashboard.export',
                    'reservations.view', 'frontoffice.view', 'frontoffice.checkout',
                    'finance.view', 'finance.transactions', 'finance.expenses', 'finance.reports', 'finance.export', 'finance.manage_payments',
                    'reports.view', 'reports.export', 'reports.financial', 'reports.revenue',
                    'settings.view',
                ],
            ],
            [
                'name' => 'Housekeeping Supervisor',
                'slug' => 'housekeeper',
                'description' => 'Housekeeping staff managing room cleanliness, turnover, and task assignments.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view',
                    'frontoffice.view',
                    'rooms.view',
                    'housekeeping.view', 'housekeeping.assign_tasks', 'housekeeping.update_status', 'housekeeping.verify_rooms',
                    'maintenance.view', 'maintenance.create_ticket',
                ],
            ],
            [
                'name' => 'POS & Restaurant Cashier',
                'slug' => 'pos_cashier',
                'description' => 'Restaurant and bar cashier processing food and beverage orders and payments.',
                'is_system' => true,
                'permissions' => [
                    'pos.view', 'pos.sell', 'pos.discount', 'pos.manage_orders',
                ],
            ],
            [
                'name' => 'Super / Mini Market Cashier',
                'slug' => 'grocery_cashier',
                'description' => 'Supermarket and mini-market retail cashier handling barcode POS sales, inventory, and receipts.',
                'is_system' => true,
                'permissions' => [
                    'grocery.view', 'grocery.sell', 'grocery.inventory',
                ],
            ],
            [
                'name' => 'Storekeeper & Procurement',
                'slug' => 'storekeeper',
                'description' => 'Inventory and warehouse specialist managing hotel consumables, stock, and reorders.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view',
                    'grocery.view', 'grocery.sell', 'grocery.inventory',
                    'reports.view',
                ],
            ],
            [
                'name' => 'HR & Payroll Manager',
                'slug' => 'hr_manager',
                'description' => 'Human resources manager handling staff rosters, attendance, leaves, and payroll.',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view',
                    'staff.view', 'staff.create', 'staff.edit', 'staff.delete', 'staff.assign_roles',
                    'reports.view',
                ],
            ],
        ];

        foreach ($systemRoles as $sr) {
            $roleId = (string) Str::uuid();
            DB::table('roles')->insert([
                'id' => $roleId,
                'tenant_id' => null, // Global System Template
                'name' => $sr['name'],
                'slug' => $sr['slug'],
                'description' => $sr['description'],
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($sr['permissions'] as $pSlug) {
                if (isset($permMap[$pSlug])) {
                    DB::table('role_has_permissions')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $permMap[$pSlug],
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_audit_logs');
        Schema::dropIfExists('user_has_roles');
        Schema::dropIfExists('role_has_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
