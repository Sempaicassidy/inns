<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Platform-level notifications (e.g. SaaS payment verification alerts to
     * super admins) are not owned by a tenant. Super admin users have
     * tenant_id = NULL, so notifications addressed to them must allow NULL.
     */
    public function up(): void
    {
        Schema::table('system_notifications', function (Blueprint $table) {
            $table->uuid('tenant_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('system_notifications', function (Blueprint $table) {
            $table->uuid('tenant_id')->nullable(false)->change();
        });
    }
};
