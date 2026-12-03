<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('role_has_permissions')) {
            return;
        }

        // 1. Ensure the Super / Mini Market Cashier system role exists
        $role = DB::table('roles')
            ->whereNull('tenant_id')
            ->where('slug', 'grocery_cashier')
            ->first();

        $now = now();
        if (! $role) {
            $roleId = (string) Str::uuid();
            DB::table('roles')->insert([
                'id' => $roleId,
                'tenant_id' => null,
                'name' => 'Super / Mini Market Cashier',
                'slug' => 'grocery_cashier',
                'description' => 'Supermarket and mini-market retail cashier handling barcode POS sales, inventory, and receipts.',
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $roleId = $role->id;
        }

        $permIds = DB::table('permissions')
            ->whereIn('slug', ['grocery.view', 'grocery.sell', 'grocery.inventory'])
            ->pluck('id');

        foreach ($permIds as $pid) {
            DB::table('role_has_permissions')->updateOrInsert(
                ['role_id' => $roleId, 'permission_id' => $pid],
                []
            );
        }

        // 2. Repair any user whose primary role is grocery_cashier/supermarket_cashier
        //    but whose legacy JSON `roles` column or `user_has_roles` still holds stale POS/staff roles.
        if (Schema::hasTable('users')) {
            $users = DB::table('users')
                ->whereIn('role', ['grocery_cashier', 'supermarket_cashier'])
                ->get(['id', 'tenant_id', 'role', 'roles']);

            foreach ($users as $u) {
                $decoded = json_decode((string) $u->roles, true);
                if (! is_array($decoded) || ! in_array($u->role, $decoded, true)) {
                    DB::table('users')
                        ->where('id', $u->id)
                        ->update(['roles' => json_encode([$u->role])]);
                }

                if (Schema::hasTable('user_has_roles')) {
                    $staleIds = DB::table('user_has_roles')
                        ->join('roles', 'roles.id', '=', 'user_has_roles.role_id')
                        ->where('user_has_roles.user_id', $u->id)
                        ->where('roles.is_system', true)
                        ->whereNotIn('roles.slug', ['grocery_cashier', 'supermarket_cashier'])
                        ->pluck('roles.id')
                        ->toArray();

                    if (! empty($staleIds)) {
                        DB::table('user_has_roles')
                            ->where('user_id', $u->id)
                            ->whereIn('role_id', $staleIds)
                            ->delete();
                    }

                    DB::table('user_has_roles')->updateOrInsert(
                        ['user_id' => $u->id, 'role_id' => $roleId],
                        ['tenant_id' => $u->tenant_id]
                    );
                }
            }
        }
    }

    public function down(): void
    {
        // Keep seeded role and repaired user rows intact on rollback
    }
};
