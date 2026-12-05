<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('region')->nullable()->after('city');
            $table->string('street_neighbourhood')->nullable()->after('address');
            $table->decimal('latitude', 10, 7)->nullable()->after('country');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('place_id')->nullable()->after('longitude');
        });

        Schema::table('marketplace_listings', function (Blueprint $table) {
            $table->string('region')->nullable()->after('city');
            $table->string('street_neighbourhood')->nullable()->after('address');
            $table->string('place_id')->nullable()->after('longitude');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn(['region', 'street_neighbourhood', 'latitude', 'longitude', 'place_id']);
        });

        Schema::table('marketplace_listings', function (Blueprint $table) {
            $table->dropColumn(['region', 'street_neighbourhood', 'place_id']);
        });
    }
};
