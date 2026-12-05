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
        // 1. Super Admin M-Pesa Gateway Configurations (Encrypted at rest)
        Schema::create('mpesa_gateway_configs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('gateway_name')->default('Vodacom M-Pesa Tanzania');
            $table->enum('environment', ['sandbox', 'production'])->default('sandbox');
            $table->text('api_key')->nullable();
            $table->text('public_key')->nullable();
            $table->string('service_provider_code', 30)->default('000000');
            $table->string('api_base_url')->default('openapi.m-pesa.com');
            $table->unsignedInteger('api_port')->default(443);
            $table->unsignedInteger('session_lifetime')->default(3600);
            $table->string('haula_collection_account', 100)->default('HAULA-ENTERPRISES-COLLECTION');
            $table->enum('settlement_model', ['centralized', 'tenant_direct'])->default('centralized');
            $table->decimal('default_commission_percentage', 5, 2)->default(10.00);
            $table->boolean('is_active')->default(false);
            $table->timestamp('last_tested_at')->nullable();
            $table->string('last_test_status', 30)->nullable();
            $table->text('last_test_message')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 2. Tenant Merchant Payment Configurations (Receiving accounts, Lipa Namba, Bank details)
        Schema::create('tenant_merchant_payment_configs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('property_id')->nullable()->constrained('properties')->cascadeOnDelete();
            $table->string('payment_method', 30)->default('mpesa');
            $table->string('merchant_account_number', 50)->nullable(); // Lipa Namba / Till / Paybill
            $table->string('merchant_account_name', 150)->nullable();
            $table->enum('receiving_arrangement', ['centralized_haula', 'tenant_direct'])->default('centralized_haula');
            $table->string('tenant_payment_reference', 100)->nullable();
            $table->string('settlement_bank_name', 100)->nullable();
            $table->string('settlement_account_number', 50)->nullable();
            $table->string('settlement_account_name', 150)->nullable();
            $table->string('settlement_b2c_phone', 30)->nullable();
            $table->enum('verification_status', [
                'not_configured',
                'pending_verification',
                'verified',
                'rejected',
                'suspended',
            ])->default('not_configured');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'payment_method'], 'ten_pay_method_unique');
        });

        // 3. M-Pesa Transaction & API Audit Logs
        Schema::create('mpesa_transaction_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignUuid('reservation_id')->nullable()->constrained('reservations')->nullOnDelete();
            $table->foreignUuid('booking_hold_id')->nullable()->constrained('booking_holds')->nullOnDelete();
            $table->string('transaction_reference', 60)->index();
            $table->string('gateway_transaction_id', 60)->nullable()->index();
            $table->string('conversation_id', 100)->nullable();
            $table->string('third_party_conversation_id', 100)->nullable()->index();
            $table->string('customer_msisdn', 30);
            $table->bigInteger('amount_minor');
            $table->string('currency', 3)->default('TZS');
            $table->bigInteger('commission_amount_minor')->default(0);
            $table->bigInteger('tenant_share_minor')->default(0);
            $table->enum('action_type', [
                'session',
                'c2b_push',
                'query_status',
                'reversal',
                'webhook_callback',
            ]);
            $table->string('response_code', 20)->nullable();
            $table->text('response_description')->nullable();
            $table->enum('payment_status', [
                'pending',
                'processing',
                'successful',
                'failed',
                'expired',
                'reversed',
                'requires_reconciliation',
            ])->default('pending')->index();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mpesa_transaction_logs');
        Schema::dropIfExists('tenant_merchant_payment_configs');
        Schema::dropIfExists('mpesa_gateway_configs');
    }
};
