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
        // 1. Marketplace Listings (Publishing Hotels)
        Schema::create('marketplace_listings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('headline')->nullable();
            $table->text('description')->nullable();
            $table->string('destination')->index('mkt_dest_idx');
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('country')->default('Tanzania');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('property_category')->default('hotel');
            $table->decimal('star_rating', 2, 1)->default(4.5);
            $table->unsignedInteger('review_count')->default(0);
            $table->json('photos')->nullable();
            $table->json('amenities')->nullable();
            $table->text('checkin_policy')->nullable();
            $table->text('checkout_policy')->nullable();
            $table->enum('cancellation_policy', ['flexible', 'moderate', 'strict', 'non_refundable'])->default('flexible');
            $table->boolean('instant_booking')->default(true);
            $table->boolean('online_booking_enabled')->default(true);
            $table->boolean('breakfast_included')->default(false);
            $table->decimal('custom_commission_rate', 5, 2)->nullable();
            $table->boolean('is_published')->default(false)->index('mkt_pub_idx');
            $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('pending')->index('mkt_appr_idx');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_published', 'approval_status', 'destination'], 'mkt_pub_appr_dest_idx');
        });

        // 2. Booking Holds (Centralized Inventory Lock & Hold)
        Schema::create('booking_holds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignUuid('room_type_id')->constrained('room_types')->cascadeOnDelete();
            $table->string('session_id')->index('bhold_sess_idx');
            $table->date('check_in')->index('bhold_cin_idx');
            $table->date('check_out')->index('bhold_cout_idx');
            $table->unsignedInteger('rooms_count')->default(1);
            $table->timestamp('expires_at')->index('bhold_exp_idx');
            $table->enum('status', ['active', 'expired', 'converted', 'released'])->default('active')->index('bhold_status_idx');
            $table->timestamps();

            $table->index(['room_type_id', 'status', 'expires_at'], 'bhold_rt_st_exp_idx');
        });

        // 3. Commission Rules (Configurable by Haula Super Admin)
        Schema::create('marketplace_commission_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->enum('scope', ['global', 'tenant', 'property'])->default('global');
            $table->foreignUuid('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('property_id')->nullable()->constrained('properties')->cascadeOnDelete();
            $table->enum('commission_type', ['percentage', 'fixed'])->default('percentage');
            $table->decimal('rate', 8, 2)->default(10.00);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('promo_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['scope', 'tenant_id', 'property_id', 'is_active'], 'mkt_comm_rules_idx');
        });

        // 4. Marketplace Commissions & Financial Records
        Schema::create('marketplace_commissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('reservation_id')->constrained('reservations')->cascadeOnDelete();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('booking_ref', 50)->index('mkt_comm_ref_idx');
            $table->bigInteger('gross_booking_value_minor');
            $table->decimal('commission_rate', 5, 2);
            $table->bigInteger('commission_amount_minor');
            $table->bigInteger('gateway_fee_minor')->default(0);
            $table->bigInteger('tax_minor')->default(0);
            $table->bigInteger('net_tenant_payable_minor');
            $table->enum('status', ['pending', 'earned', 'settled', 'refunded', 'disputed'])->default('pending')->index('mkt_comm_st_idx');
            $table->timestamp('settled_at')->nullable();
            $table->bigInteger('refund_amount_minor')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status', 'created_at'], 'mkt_comm_ten_st_idx');
        });

        // 5. Tenant Settlement Accounts & Balances
        Schema::create('tenant_settlements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->bigInteger('accumulated_gross_minor')->default(0);
            $table->bigInteger('accumulated_commission_minor')->default(0);
            $table->bigInteger('accumulated_payouts_minor')->default(0);
            $table->bigInteger('current_payable_minor')->default(0);
            $table->string('currency', 3)->default('TZS');
            $table->timestamps();

            $table->unique('tenant_id', 'ten_settle_uniq');
        });

        // 6. Tenant Payout Requests and Disbursements
        Schema::create('tenant_payouts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('payout_reference', 50)->unique();
            $table->bigInteger('amount_minor');
            $table->string('currency', 3)->default('TZS');
            $table->enum('payout_method', ['bank_transfer', 'mpesa', 'tigopesa', 'airtelmoney'])->default('bank_transfer');
            $table->json('recipient_details')->nullable();
            $table->enum('status', ['pending', 'approved', 'processed', 'rejected'])->default('pending')->index('ten_payout_st_idx');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 7. Payment Webhook Events (Idempotency and Audit)
        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('provider', 50);
            $table->string('event_id', 100)->unique();
            $table->json('payload');
            $table->string('signature')->nullable();
            $table->enum('status', ['processed', 'failed', 'duplicate'])->default('processed');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        // 8. Marketplace Customer Accounts (Public Portal Users)
        Schema::create('marketplace_customers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->boolean('is_active')->default(true);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // 9. Marketplace Reviews
        Schema::create('marketplace_reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignUuid('reservation_id')->nullable()->constrained('reservations')->nullOnDelete();
            $table->string('guest_name');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('comment')->nullable();
            $table->boolean('is_verified')->default(true);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        // 10. Update reservations table for marketplace tracking
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('payment_status', 30)->default('pending')->after('status')->index('res_pay_st_idx');
            $table->string('cancellation_reason')->nullable()->after('notes');
            $table->timestamp('cancelled_at')->nullable()->after('cancellation_reason');
            $table->foreignUuid('marketplace_listing_id')->nullable()->after('property_id')->constrained('marketplace_listings')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropForeign(['marketplace_listing_id']);
            $table->dropColumn(['marketplace_listing_id', 'cancelled_at', 'cancellation_reason', 'payment_status']);
        });

        Schema::dropIfExists('marketplace_reviews');
        Schema::dropIfExists('marketplace_customers');
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('tenant_payouts');
        Schema::dropIfExists('tenant_settlements');
        Schema::dropIfExists('marketplace_commissions');
        Schema::dropIfExists('marketplace_commission_rules');
        Schema::dropIfExists('booking_holds');
        Schema::dropIfExists('marketplace_listings');
    }
};
