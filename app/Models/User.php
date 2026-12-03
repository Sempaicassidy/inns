<?php

namespace App\Models;

use App\Notifications\TenantResetPasswordNotification;
use App\Notifications\TenantVerifyEmailNotification;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Role aliases that resolve to a canonical system role.
     *
     * @var array<string, string>
     */
    public const ROLE_ALIASES = [
        'md' => 'owner',
        'managing_director' => 'owner',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'property_id',
        'name',
        'username',
        'email',
        'phone',
        'password',
        'role',
        'roles',
        'can_manage_branches',
        'status',
        'pin_code',
        'locale',
        'email_verified_at',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'active_role',
        'roles_list',
        'hotel_name',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'pin_code',
    ];

    /**
     * Tenant and property must come from the stored assignment only.
     * Never silently fall back to the first tenant/property in the system —
     * that would leak data across tenant boundaries.
     */

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'roles' => 'array',
            'can_manage_branches' => 'boolean',
        ];
    }

    /**
     * Get the tenant that this user belongs to.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function dynamicRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_has_roles', 'user_id', 'role_id')
            ->withPivot('tenant_id');
    }

    /**
     * Get the property currently assigned to this user.
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * Get the full list of assigned roles.
     *
     * @return list<string>
     */
    public function getRolesListAttribute(): array
    {
        $assigned = [];
        if (! empty($this->roles) && is_array($this->roles)) {
            $assigned = array_values(array_unique(array_filter($this->roles)));
        } elseif (! empty($this->role)) {
            $assigned = [$this->role];
        } else {
            $assigned = ['general_manager'];
        }

        // Merge dynamic roles if relation is loaded or exists
        if ($this->exists) {
            $dynamicSlugs = DB::table('user_has_roles')
                ->join('roles', 'roles.id', '=', 'user_has_roles.role_id')
                ->where('user_has_roles.user_id', $this->id)
                ->where('roles.is_active', true)
                ->pluck('roles.slug')
                ->toArray();
            if (! empty($dynamicSlugs)) {
                $assigned = array_values(array_unique(array_merge($assigned, $dynamicSlugs)));
            }
        }

        return $assigned;
    }

    /**
     * Determine if the user has multiple roles assigned.
     */
    public function hasMultipleRoles(): bool
    {
        return count($this->roles_list) > 1;
    }

    /**
     * Determine if a role belongs to a module not enabled for this user's tenant.
     */
    public function isRoleDisabledByTenantFeatures(string $role): bool
    {
        if ($this->role === 'super_admin' || (is_array($this->roles) && in_array('super_admin', $this->roles, true))) {
            return false;
        }

        $tenant = $this->tenant;
        if (! $tenant) {
            return false;
        }

        if (! $tenant->hasFeature('restaurant_pos') && in_array($role, ['pos_cashier', 'cashier', 'waiter', 'bartender', 'chef', 'restaurant_cashier', 'restaurant_staff', 'restaurant_pos'], true)) {
            return true;
        }

        if (! $tenant->hasFeature('grocery_pos') && in_array($role, ['grocery_cashier', 'supermarket_cashier'], true)) {
            return true;
        }

        if (! $tenant->hasFeature('hr_payroll') && in_array($role, ['hr_manager', 'hr'], true)) {
            return true;
        }

        if (! $tenant->hasFeature('inventory') && in_array($role, ['storekeeper', 'procurement_manager'], true)) {
            return true;
        }

        if (! $tenant->hasFeature('accounting') && in_array($role, ['accountant', 'senior_accountant', 'finance_officer'], true)) {
            return true;
        }

        if (! $tenant->hasFeature('housekeeping') && in_array($role, ['housekeeper', 'housekeeping_supervisor'], true)) {
            return true;
        }

        return false;
    }

    /**
     * Get the currently active role in session or fallback to default.
     */
    public function getActiveRoleAttribute(): string
    {
        $sessionRole = session('active_role');
        if ($sessionRole && (in_array($sessionRole, $this->roles_list) || $this->role === 'super_admin')) {
            $canonical = self::canonicalRole($sessionRole);
            if (! $this->isRoleDisabledByTenantFeatures($canonical)) {
                return $canonical;
            }
        }

        foreach ($this->roles_list as $roleCandidate) {
            $canonical = self::canonicalRole($roleCandidate);
            if (! $this->isRoleDisabledByTenantFeatures($canonical)) {
                return $canonical;
            }
        }

        return self::canonicalRole($this->role ?? 'staff');
    }

    /**
     * Resolve a role slug (including aliases) to its canonical system role.
     */
    public static function canonicalRole(string $role): string
    {
        return self::ROLE_ALIASES[strtolower(trim($role))] ?? $role;
    }

    /**
     * Generate a guaranteed unique, human-friendly username from name and/or email.
     */
    public static function generateUniqueUsername(string $name, ?string $email = null): string
    {
        $firstPart = explode(' ', trim($name))[0] ?? '';
        $base = Str::lower(preg_replace('/[^a-zA-Z0-9_]/', '', $firstPart));
        if (empty($base) && $email) {
            $emailPrefix = explode('@', $email)[0] ?? '';
            $base = Str::lower(preg_replace('/[^a-zA-Z0-9_]/', '', $emailPrefix));
        }
        if (empty($base)) {
            $base = 'user';
        }

        $candidate = $base;
        $counter = 1;
        while (static::where('username', $candidate)->exists()) {
            $candidate = $base.'_'.$counter;
            $counter++;
        }

        return $candidate;
    }

    /**
     * Determine the dashboard route for a given role.
     */
    public static function getRoleDashboardRoute(string $role): string
    {
        $staticRoute = match (self::canonicalRole($role)) {
            'super_admin' => 'saas-admin.index',
            'owner' => 'owner.index',
            'housekeeper', 'housekeeping_supervisor' => 'housekeeping.index',
            'pos_cashier', 'cashier', 'waiter', 'bartender', 'chef',
            'restaurant_cashier', 'restaurant_staff' => 'pos.index',
            'grocery_cashier', 'supermarket_cashier' => 'grocery.dashboard',
            'storekeeper', 'procurement_manager' => 'inventory.index',
            'accountant' => 'accounting.index',
            'night_auditor' => 'night-audit.index',
            'hr_manager' => 'hr.index',
            'general_manager', 'manager' => 'dashboard',
            'receptionist', 'front_desk', 'front_office_manager' => 'dashboard',
            default => null,
        };

        if ($staticRoute !== null) {
            return $staticRoute;
        }

        // Dynamic RBAC fallback: infer workspace for custom roles from assigned permissions
        try {
            if (Schema::hasTable('roles') && Schema::hasTable('role_has_permissions') && Schema::hasTable('permissions')) {
                $modules = DB::table('role_has_permissions')
                    ->join('roles', 'roles.id', '=', 'role_has_permissions.role_id')
                    ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                    ->where('roles.slug', $role)
                    ->where('roles.is_active', true)
                    ->pluck('permissions.module')
                    ->unique()
                    ->values()
                    ->toArray();

                $hasFrontOffice = count(array_intersect(['frontoffice', 'reservations', 'dashboard'], $modules)) > 0;
                if (! $hasFrontOffice) {
                    if (in_array('grocery', $modules, true) && ! in_array('pos', $modules, true)) {
                        return 'grocery.dashboard';
                    }
                    if (in_array('pos', $modules, true) && ! in_array('grocery', $modules, true)) {
                        return 'pos.index';
                    }
                    if (in_array('housekeeping', $modules, true)) {
                        return 'housekeeping.index';
                    }
                    if (in_array('finance', $modules, true)) {
                        return 'accounting.index';
                    }
                }
            }
        } catch (\Throwable) {
            // Fall through safely to dashboard when DB schema is not yet migrated
        }

        return 'dashboard';
    }

    /**
     * Metadata for role selector UI.
     */
    public static function getRoleMetadata(string $role): array
    {
        return match ($role) {
            'md', 'managing_director' => [
                'role' => $role,
                'title' => 'Managing Director',
                'title_sw' => 'Managing Director',
                'description' => 'Executive oversight, financial governance, approvals & multi-branch management.',
                'description_sw' => 'Executive oversight, financial governance, approvals & multi-branch management.',
                'badge' => 'Director',
                'color' => 'amber',
                'route' => 'owner.index',
                'icon' => 'Crown',
            ],
            'owner' => [
                'role' => 'owner',
                'title' => 'Property Owner / Director',
                'title_sw' => 'Property Owner / Director',
                'description' => 'Multi-branch executive oversight, chain of command, financial governance & approvals.',
                'description_sw' => 'Multi-branch executive oversight, chain of command, financial governance & approvals.',
                'badge' => 'Owner',
                'color' => 'amber',
                'route' => 'owner.index',
                'icon' => 'Crown',
            ],
            'super_admin' => [
                'role' => 'super_admin',
                'title' => 'SaaS Platform Admin',
                'title_sw' => 'SaaS Platform Admin',
                'description' => 'Global tenant ecosystem, subscription billing, SMS gateways and system health.',
                'description_sw' => 'Global tenant ecosystem, subscription billing, SMS gateways and system health.',
                'badge' => 'SuperAdmin',
                'color' => 'rose',
                'route' => 'saas-admin.index',
                'icon' => 'Shield',
            ],
            'general_manager', 'manager' => [
                'role' => $role,
                'title' => 'General Manager',
                'title_sw' => 'General Manager',
                'description' => 'Executive overview, occupancy rates, daily revenue, ADR & RevPAR.',
                'description_sw' => 'Executive overview, occupancy rates, daily revenue, ADR & RevPAR.',
                'badge' => 'Executive',
                'color' => 'blue',
                'route' => 'dashboard',
                'icon' => 'Briefcase',
            ],
            'receptionist', 'front_desk', 'front_office_manager' => [
                'role' => $role,
                'title' => 'Front Desk / Reception',
                'title_sw' => 'Front Desk / Reception',
                'description' => 'Guest check-in & check-out, bookings, arrivals list, and guest folios.',
                'description_sw' => 'Guest check-in & check-out, bookings, arrivals list, and guest folios.',
                'badge' => 'Front Desk',
                'color' => 'emerald',
                'route' => 'dashboard',
                'icon' => 'KeyRound',
            ],
            'housekeeper', 'housekeeping_supervisor' => [
                'role' => $role,
                'title' => 'Housekeeping & Sanitation',
                'title_sw' => 'Housekeeping & Sanitation',
                'description' => 'Room clean/dirty status, housekeeping tasks, inspections and supplies.',
                'description_sw' => 'Room clean/dirty status, housekeeping tasks, inspections and supplies.',
                'badge' => 'Operations',
                'color' => 'amber',
                'route' => 'housekeeping.index',
                'icon' => 'CheckCircle',
            ],
            'pos_cashier', 'cashier' => [
                'role' => $role,
                'title' => 'Restaurant & POS Cashier',
                'title_sw' => 'Restaurant & POS Cashier',
                'description' => 'Food & beverage orders, table service, billing, and receipt printing.',
                'description_sw' => 'Food & beverage orders, table service, billing, and receipt printing.',
                'badge' => 'Sales',
                'color' => 'purple',
                'route' => 'pos.index',
                'icon' => 'Utensils',
            ],
            'grocery_cashier', 'supermarket_cashier' => [
                'role' => $role,
                'title' => 'Super / Mini Market Cashier',
                'title_sw' => 'Super / Mini Market Cashier',
                'description' => 'Retail supermarket & mini-market POS checkout, barcode scanning, stock & receipts.',
                'description_sw' => 'Mauzo ya Super / Mini Market POS, barcode scanner, stoo na risiti.',
                'badge' => 'Market POS',
                'color' => 'green',
                'route' => 'grocery.dashboard',
                'icon' => 'ShoppingBag',
            ],
            'accountant' => [
                'role' => $role,
                'title' => 'Accountant & Finance',
                'title_sw' => 'Accountant & Finance',
                'description' => 'Ledgers, guest folios, payment reconciliations, and expense records.',
                'description_sw' => 'Ledgers, guest folios, payment reconciliations, and expense records.',
                'badge' => 'Finance',
                'color' => 'indigo',
                'route' => 'accounting.index',
                'icon' => 'DollarSign',
            ],
            'night_auditor' => [
                'role' => $role,
                'title' => 'Night Auditor',
                'title_sw' => 'Night Auditor',
                'description' => 'End-of-day rollover, posting daily room charges, and closing business date.',
                'description_sw' => 'End-of-day rollover, posting daily room charges, and closing business date.',
                'badge' => 'Audit',
                'color' => 'slate',
                'route' => 'night-audit.index',
                'icon' => 'Moon',
            ],
            'hr_manager' => [
                'role' => $role,
                'title' => 'HR & Staff Management',
                'title_sw' => 'HR & Staff Management',
                'description' => 'Staff shifts, duty rosters, attendance logs, and staff directory.',
                'description_sw' => 'Staff shifts, duty rosters, attendance logs, and staff directory.',
                'badge' => 'HR',
                'color' => 'teal',
                'route' => 'hr.index',
                'icon' => 'UserCheck',
            ],
            default => [
                'role' => $role,
                'title' => ucwords(str_replace('_', ' ', $role)),
                'title_sw' => ucwords(str_replace('_', ' ', $role)),
                'description' => 'Hotel operations workspace.',
                'description_sw' => 'Kazi za mfumo wa hoteli.',
                'badge' => 'Staff',
                'color' => 'blue',
                'route' => self::getRoleDashboardRoute($role),
                'icon' => 'Home',
            ],
        };
    }

    /**
     * Determine if the user has verified their email address.
     * Super admins are always considered verified to avoid being locked out.
     */
    public function hasVerifiedEmail(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return ! is_null($this->email_verified_at);
    }

    /**
     * Role checking helpers (evaluates against active role and assigned roles).
     */
    public function isSuperAdmin(): bool
    {
        // When in an active support impersonation session, act as tenant manager and do not trigger superadmin redirects
        if (session()->has('impersonating_original_superadmin_id')) {
            return false;
        }

        return $this->role === 'super_admin'
            || (session('active_role') === 'super_admin')
            || (is_array($this->roles) && in_array('super_admin', $this->roles))
            || in_array('super_admin', $this->roles_list);
    }

    public function isOwner(): bool
    {
        $assignedRoles = array_map(
            fn (string $assignedRole): string => self::canonicalRole($assignedRole),
            $this->roles_list
        );

        return $this->active_role === 'owner'
            || in_array('owner', $assignedRoles, true);
    }

    public function isManager(): bool
    {
        // When active role is explicitly owner, do not treat as manager
        if ($this->active_role === 'owner') {
            return false;
        }

        return in_array($this->active_role, ['manager', 'general_manager', 'front_office_manager', 'super_admin'])
            || count(array_intersect(['manager', 'general_manager', 'super_admin'], $this->roles_list)) > 0;
    }

    public function isReceptionist(): bool
    {
        return in_array($this->active_role, ['receptionist', 'front_office_manager', 'manager', 'owner', 'super_admin'])
            || count(array_intersect(['receptionist', 'front_office_manager', 'manager'], $this->roles_list)) > 0;
    }

    public function isHousekeeper(): bool
    {
        return in_array($this->active_role, ['housekeeper', 'housekeeping_supervisor'])
            || count(array_intersect(['housekeeper', 'housekeeping_supervisor'], $this->roles_list)) > 0;
    }

    public function isPosStaff(): bool
    {
        $posRoles = [
            'pos_cashier', 'cashier', 'waiter', 'bartender', 'chef',
            'restaurant_cashier', 'restaurant_staff',
            'grocery_cashier', 'supermarket_cashier', 'storekeeper',
        ];

        return in_array($this->active_role, $posRoles)
            || in_array($this->role, $posRoles)
            || count(array_intersect($posRoles, $this->roles_list)) > 0;
    }

    public function canAccessHr(): bool
    {
        if ($this->isSuperAdmin() || $this->isOwner()) {
            return true;
        }

        // Pos cashiers, grocery, restaurant, reception, housekeeping & general staff are strictly denied
        $restrictedRoles = [
            'receptionist', 'front_desk', 'front_office', 'staff',
            'cashier', 'pos_cashier', 'waiter', 'bartender', 'chef',
            'restaurant_cashier', 'restaurant_staff',
            'grocery_cashier', 'supermarket_cashier', 'storekeeper',
            'housekeeper', 'housekeeping_supervisor',
        ];

        $currentRole = $this->active_role ?: $this->role;
        if (in_array($currentRole, $restrictedRoles)) {
            return false;
        }

        $allowedRoles = ['general_manager', 'manager', 'admin', 'hr_manager'];

        return in_array($currentRole, $allowedRoles)
            || in_array($this->role, $allowedRoles)
            || count(array_intersect($allowedRoles, $this->roles_list)) > 0;
    }

    public function hasRole(string|array $roles): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $roles = is_array($roles) ? $roles : [$roles];

        return in_array($this->active_role, $roles) || count(array_intersect($roles, $this->roles_list)) > 0;
    }

    public function canManageBranches(): bool
    {
        if ($this->isSuperAdmin() || $this->isOwner()) {
            return true;
        }

        if ($this->isManager() && $this->can_manage_branches) {
            return true;
        }

        return (bool) $this->can_manage_branches;
    }

    /**
     * Get the hotel / tenant name associated with this user.
     */
    public function getHotelNameAttribute(): string
    {
        $rawPropertyId = $this->getRawOriginal('property_id');
        $rawTenantId = $this->getRawOriginal('tenant_id');

        if ($rawPropertyId) {
            $property = Property::find($rawPropertyId);
            if ($property?->name) {
                return $property->name;
            }
        }

        if ($rawTenantId) {
            $tenant = Tenant::find($rawTenantId);
            if ($tenant?->name) {
                return $tenant->name;
            }
        }

        return config('app.name', 'THE INNS');
    }

    /**
     * Send the password reset notification with tenant/hotel branding.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new TenantResetPasswordNotification($token));
    }

    /**
     * Send the email verification notification with tenant/hotel branding.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new TenantVerifyEmailNotification);
    }

    /**
     * Check whether user has a specific permission slug.
     */
    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Check if permission exists and verify tenant subscription plan features
        $permission = Permission::where('slug', $permissionSlug)->first();
        if ($permission && $this->tenant_id) {
            $tenant = $this->tenant;
            if ($tenant && ! $this->isModuleEnabledForTenant($permission->module, $tenant)) {
                return false;
            }
        }

        // Active role candidate or all assigned roles
        $activeRoleSlug = $this->active_role ?: $this->role;
        $canonicalActive = self::canonicalRole($activeRoleSlug);
        $roleSlugs = array_values(array_unique(array_filter([
            $activeRoleSlug,
            $canonicalActive,
            ...$this->roles_list,
        ])));

        $tenantId = $this->tenant_id;

        return DB::table('role_has_permissions')
            ->join('roles', 'roles.id', '=', 'role_has_permissions.role_id')
            ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
            ->where('permissions.slug', $permissionSlug)
            ->where('roles.is_active', true)
            ->where(function ($q) use ($roleSlugs) {
                $q->whereIn('roles.slug', $roleSlugs)
                    ->orWhereIn('roles.id', function ($sub) {
                        $sub->select('role_id')->from('user_has_roles')->where('user_id', $this->id);
                    });
            })
            ->where(function ($q) use ($tenantId) {
                $q->whereNull('roles.tenant_id');
                if ($tenantId) {
                    $q->orWhere('roles.tenant_id', $tenantId);
                }
            })
            ->exists();
    }

    /**
     * Check whether user has at least one permission in an array of slugs.
     */
    public function hasAnyPermission(array $permissionSlugs): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        foreach ($permissionSlugs as $slug) {
            if ($this->hasPermission($slug)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get list of all permission slugs available to this user.
     */
    public function getPermissionsList(): array
    {
        if ($this->isSuperAdmin()) {
            return Permission::pluck('slug')->toArray();
        }

        $activeRoleSlug = $this->active_role ?: $this->role;
        $canonicalActive = self::canonicalRole($activeRoleSlug);
        $roleSlugs = array_values(array_unique(array_filter([
            $activeRoleSlug,
            $canonicalActive,
            ...$this->roles_list,
        ])));

        $tenantId = $this->tenant_id;

        $perms = DB::table('role_has_permissions')
            ->join('roles', 'roles.id', '=', 'role_has_permissions.role_id')
            ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
            ->where('roles.is_active', true)
            ->where(function ($q) use ($roleSlugs) {
                $q->whereIn('roles.slug', $roleSlugs)
                    ->orWhereIn('roles.id', function ($sub) {
                        $sub->select('role_id')->from('user_has_roles')->where('user_id', $this->id);
                    });
            })
            ->where(function ($q) use ($tenantId) {
                $q->whereNull('roles.tenant_id');
                if ($tenantId) {
                    $q->orWhere('roles.tenant_id', $tenantId);
                }
            })
            ->select('permissions.slug', 'permissions.module')
            ->distinct()
            ->get();

        $tenant = $this->tenant;

        return $perms->filter(function ($p) use ($tenant) {
            if (! $tenant) {
                return true;
            }
            return $this->isModuleEnabledForTenant($p->module, $tenant);
        })->pluck('slug')->values()->toArray();
    }

    /**
     * Check if a module is enabled according to the tenant subscription plan.
     */
    public function isModuleEnabledForTenant(string $module, Tenant $tenant): bool
    {
        $featureKey = match ($module) {
            'pos' => 'restaurant_pos',
            'grocery' => 'grocery_pos',
            'finance' => 'accounting',
            'staff' => 'hr_payroll',
            'housekeeping' => 'housekeeping',
            'maintenance' => 'maintenance',
            'reservations', 'rooms' => 'reservations',
            'frontoffice' => 'calendar',
            'reports' => 'hotel_reports',
            default => null,
        };

        if ($featureKey === null) {
            return true;
        }

        return $tenant->hasFeature($featureKey);
    }

    /**
     * Keep user_has_roles synchronized when a user's primary system role is changed.
     */
    public function syncPrimaryRole(string $roleSlug): void
    {
        if (! Schema::hasTable('user_has_roles') || ! Schema::hasTable('roles')) {
            return;
        }

        $staleSystemRoleIds = DB::table('user_has_roles')
            ->join('roles', 'roles.id', '=', 'user_has_roles.role_id')
            ->where('user_has_roles.user_id', $this->id)
            ->where('roles.is_system', true)
            ->where('roles.slug', '!=', $roleSlug)
            ->pluck('roles.id')
            ->toArray();

        if (! empty($staleSystemRoleIds)) {
            DB::table('user_has_roles')
                ->where('user_id', $this->id)
                ->whereIn('role_id', $staleSystemRoleIds)
                ->delete();
        }

        $matchingRoleId = DB::table('roles')
            ->where('slug', $roleSlug)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('tenant_id');
                if ($this->tenant_id) {
                    $q->orWhere('tenant_id', $this->tenant_id);
                }
            })
            ->orderByRaw('tenant_id IS NULL ASC')
            ->value('id');

        if ($matchingRoleId) {
            DB::table('user_has_roles')->updateOrInsert(
                ['user_id' => $this->id, 'role_id' => $matchingRoleId],
                ['tenant_id' => $this->tenant_id]
            );
        }
    }
}
