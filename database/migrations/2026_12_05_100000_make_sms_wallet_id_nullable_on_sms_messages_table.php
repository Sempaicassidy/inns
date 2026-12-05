<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sms_messages')) {
            return;
        }

        Schema::table('sms_messages', function (Blueprint $table) {
            $table->uuid('sms_wallet_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Keep nullable to preserve master-dispatched audit logs
    }
};
