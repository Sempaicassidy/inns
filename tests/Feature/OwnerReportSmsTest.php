<?php

namespace Tests\Feature;

use App\Models\ManagerNotificationSetting;
use App\Models\PosOrder;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\SmsMessage;
use App\Models\SmsProviderAccount;
use App\Models\SmsWallet;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OwnerReportSmsTest extends TestCase
{
    use RefreshDatabase;

    protected function seedDarSmsProvider(): SmsProviderAccount
    {
        return SmsProviderAccount::create([
            'provider_name' => 'DarSMS Master',
            'sender_id' => 'DARSMS',
            'base_url' => 'https://dev.darsms.co.tz/api/v1',
            'api_token' => 'test-darsms-token',
            'environment' => 'production',
            'balance_credits_cached' => 5000,
            'is_active' => true,
        ]);
    }

    protected function createSuperAdmin(): User
    {
        return User::factory()->create([
            'role' => 'super_admin',
            'roles' => ['super_admin'],
            'status' => 'active',
        ]);
    }

    public function test_super_admin_can_preview_owner_report_sms_with_daily_revenue_and_occupancy(): void
    {
        $this->seedDarSmsProvider();
        $superAdmin = $this->createSuperAdmin();

        $tenant = Tenant::create([
            'name' => 'Serengeti Crown Hotel',
            'slug' => 'serengeti-crown',
            'plan' => 'enterprise',
            'is_active' => true,
        ]);

        $property = Property::create([
            'tenant_id' => $tenant->id,
            'name' => 'Serengeti Main',
            'code' => 'SRG01',
            'is_main' => true,
            'is_active' => true,
        ]);

        $owner = User::factory()->create([
            'tenant_id' => $tenant->id,
            'property_id' => $property->id,
            'name' => 'Amina Owner',
            'phone' => '+255754111222',
            'role' => 'owner',
            'roles' => ['owner'],
            'status' => 'active',
        ]);

        $roomType = RoomType::create([
            'tenant_id' => $tenant->id,
            'property_id' => $property->id,
            'name' => 'Deluxe Suite',
            'code' => 'DLX',
            'base_rate_minor' => 15000000,
            'max_occupancy' => 2,
            'is_active' => true,
        ]);

        Room::create([
            'tenant_id' => $tenant->id,
            'property_id' => $property->id,
            'room_type_id' => $roomType->id,
            'room_number' => '101',
            'status_occupancy' => 'occupied',
            'status_hk' => 'clean',
            'is_active' => true,
        ]);

        Room::create([
            'tenant_id' => $tenant->id,
            'property_id' => $property->id,
            'room_type_id' => $roomType->id,
            'room_number' => '102',
            'status_occupancy' => 'vacant',
            'status_hk' => 'clean',
            'is_active' => true,
        ]);

        // Report date in Africa/Dar_es_Salaam (UTC+3)
        $reportDateEat = Carbon::create(2026, 12, 4, 14, 0, 0, 'Africa/Dar_es_Salaam');

        $restaurantOrder = PosOrder::create([
            'tenant_id' => $tenant->id,
            'property_id' => $property->id,
            'user_id' => $owner->id,
            'order_number' => 'POS-RST-001',
            'outlet_type' => 'restaurant',
            'order_type' => 'dine_in',
            'subtotal_minor' => 2500000,
            'tax_minor' => 0,
            'total_minor' => 2500000, // TZS 25,000
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);
        $restaurantOrder->created_at = $reportDateEat->copy()->utc();
        $restaurantOrder->save();

        $groceryOrder = PosOrder::create([
            'tenant_id' => $tenant->id,
            'property_id' => $property->id,
            'user_id' => $owner->id,
            'order_number' => 'POS-GRC-001',
            'outlet_type' => 'grocery',
            'order_type' => 'takeaway',
            'subtotal_minor' => 1500000,
            'tax_minor' => 0,
            'total_minor' => 1500000, // TZS 15,000
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);
        $groceryOrder->created_at = $reportDateEat->copy()->utc();
        $groceryOrder->save();

        $response = $this->actingAs($superAdmin)->postJson(route('saas-admin.sms.owner-report.preview'), [
            'tenant_id' => $tenant->id,
            'report_date' => '2026-12-04',
        ]);

        $response->assertOk()
            ->assertJsonPath('tenant_id', $tenant->id)
            ->assertJsonPath('report_date', '2026-12-04')
            ->assertJsonPath('owner.owner_name', 'Amina Owner')
            ->assertJsonPath('owner.phones.0', '+255754111222')
            ->assertJsonPath('metrics.rooms.total', 2)
            ->assertJsonPath('metrics.rooms.occupied', 1)
            ->assertJsonPath('metrics.rooms.occupancyRate', 50)
            ->assertJsonPath('metrics.revenue.restaurantFormatted', '25,000')
            ->assertJsonPath('metrics.revenue.groceryFormatted', '15,000')
            ->assertJsonPath('metrics.revenue.totalGrossFormatted', '40,000');

        $this->assertStringContainsString('Total Rev: TZS 40,000', $response->json('sms_text'));
    }

    public function test_super_admin_sends_owner_report_sms_via_wallet_and_master_fallback(): void
    {
        $this->seedDarSmsProvider();
        $superAdmin = $this->createSuperAdmin();

        Http::fake([
            '*/integrations/sms/send' => Http::response([
                'success' => true,
                'message' => 'Queued',
                'data' => [
                    'message_ids' => ['DAR-MSG-999'],
                    'metrics' => ['credits' => 1],
                ],
            ], 200),
        ]);

        // Tenant A: Funded active SMS Wallet
        $tenantFunded = Tenant::create([
            'name' => 'Funded Resort',
            'slug' => 'funded-resort',
            'plan' => 'pro',
            'is_active' => true,
        ]);
        Property::create([
            'tenant_id' => $tenantFunded->id,
            'name' => 'Funded Main',
            'code' => 'FND01',
            'is_main' => true,
            'is_active' => true,
        ]);
        User::factory()->create([
            'tenant_id' => $tenantFunded->id,
            'name' => 'Funded Owner',
            'phone' => '0754222333',
            'role' => 'owner',
            'roles' => ['owner'],
            'status' => 'active',
        ]);
        $wallet = SmsWallet::create([
            'tenant_id' => $tenantFunded->id,
            'balance_credits' => 20,
            'total_credits_purchased' => 20,
            'total_credits_used' => 0,
            'status' => 'active',
        ]);

        $resFunded = $this->actingAs($superAdmin)->post(route('saas-admin.sms.owner-report.send'), [
            'send_to_all' => false,
            'tenant_id' => $tenantFunded->id,
            'report_date' => '2026-12-04',
            'phone' => '0754222333',
            'custom_message' => 'Funded Resort Report (04/12/2026): Total Rev: TZS 120,000',
            'billing_mode' => 'wallet_with_master_fallback',
        ]);

        $resFunded->assertRedirect();
        $resFunded->assertSessionHas('success');

        $this->assertDatabaseHas('sms_messages', [
            'tenant_id' => $tenantFunded->id,
            'recipient_phone' => '+255754222333',
            'provider' => 'darsms',
            'status' => 'sent',
            'context_type' => 'owner_daily_report',
            'context_id' => '2026-12-04',
        ]);
        $this->assertEquals(19, $wallet->fresh()->balance_credits);

        // Tenant B: No SMS wallet -> falls back to darsms_master with nullable sms_wallet_id
        $tenantNoWallet = Tenant::create([
            'name' => 'Starter Inn',
            'slug' => 'starter-inn',
            'plan' => 'starter',
            'is_active' => true,
        ]);
        Property::create([
            'tenant_id' => $tenantNoWallet->id,
            'name' => 'Starter Main',
            'code' => 'STR01',
            'is_main' => true,
            'is_active' => true,
        ]);
        User::factory()->create([
            'tenant_id' => $tenantNoWallet->id,
            'name' => 'Starter Owner',
            'phone' => '+255712333444',
            'role' => 'owner',
            'roles' => ['owner'],
            'status' => 'active',
        ]);

        $resFallback = $this->actingAs($superAdmin)->post(route('saas-admin.sms.owner-report.send'), [
            'send_to_all' => false,
            'tenant_id' => $tenantNoWallet->id,
            'report_date' => '2026-12-04',
            'billing_mode' => 'wallet_with_master_fallback',
        ]);

        $resFallback->assertRedirect();
        $resFallback->assertSessionHas('success');

        $fallbackMsg = SmsMessage::where('tenant_id', $tenantNoWallet->id)->first();
        $this->assertNotNull($fallbackMsg);
        $this->assertNull($fallbackMsg->sms_wallet_id);
        $this->assertSame('darsms_master', $fallbackMsg->provider);
        $this->assertSame('sent', $fallbackMsg->status);
        $this->assertSame('+255712333444', $fallbackMsg->recipient_phone);
    }

    public function test_super_admin_can_broadcast_owner_reports_to_all_active_tenants(): void
    {
        $this->seedDarSmsProvider();
        $superAdmin = $this->createSuperAdmin();

        Http::fake([
            '*/integrations/sms/send' => Http::response([
                'success' => true,
                'data' => ['message_ids' => ['DAR-BATCH-1']],
            ], 200),
        ]);

        $activeWithOwner = Tenant::create([
            'name' => 'Hotel One',
            'slug' => 'hotel-one',
            'plan' => 'pro',
            'is_active' => true,
        ]);
        Property::create([
            'tenant_id' => $activeWithOwner->id,
            'name' => 'Hotel One Main',
            'code' => 'H101',
            'is_main' => true,
            'is_active' => true,
        ]);
        User::factory()->create([
            'tenant_id' => $activeWithOwner->id,
            'phone' => '+255754000111',
            'role' => 'owner',
            'roles' => ['owner'],
            'status' => 'active',
        ]);

        // Active tenant using ManagerNotificationSetting fallback phone
        $activeWithManagerSetting = Tenant::create([
            'name' => 'Hotel Two',
            'slug' => 'hotel-two',
            'plan' => 'pro',
            'is_active' => true,
        ]);
        Property::create([
            'tenant_id' => $activeWithManagerSetting->id,
            'name' => 'Hotel Two Main',
            'code' => 'H201',
            'is_main' => true,
            'is_active' => true,
        ]);
        ManagerNotificationSetting::create([
            'tenant_id' => $activeWithManagerSetting->id,
            'manager_name' => 'Boss Two',
            'phone_number' => '+255754000222',
            'is_active' => true,
            'notify_daily_report' => true,
        ]);

        // Inactive tenant should be ignored
        $inactiveTenant = Tenant::create([
            'name' => 'Closed Hotel',
            'slug' => 'closed-hotel',
            'plan' => 'starter',
            'is_active' => false,
        ]);
        User::factory()->create([
            'tenant_id' => $inactiveTenant->id,
            'phone' => '+255754000999',
            'role' => 'owner',
            'roles' => ['owner'],
            'status' => 'active',
        ]);

        $response = $this->actingAs($superAdmin)->post(route('saas-admin.sms.owner-report.send'), [
            'send_to_all' => true,
            'report_date' => '2026-12-04',
            'billing_mode' => 'master_only',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('sms_messages', [
            'tenant_id' => $activeWithOwner->id,
            'recipient_phone' => '+255754000111',
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('sms_messages', [
            'tenant_id' => $activeWithManagerSetting->id,
            'recipient_phone' => '+255754000222',
            'status' => 'sent',
        ]);
        $this->assertDatabaseMissing('sms_messages', [
            'tenant_id' => $inactiveTenant->id,
        ]);
    }

    public function test_automated_command_runs_only_at_8am_eat_and_prevents_same_day_duplicates(): void
    {
        $this->seedDarSmsProvider();

        Http::fake([
            '*/integrations/sms/send' => Http::response([
                'success' => true,
                'data' => ['message_ids' => ['DAR-AUTO-1']],
            ], 200),
        ]);

        $tenant = Tenant::create([
            'name' => 'Morning Auto Lodge',
            'slug' => 'morning-auto-lodge',
            'plan' => 'pro',
            'is_active' => true,
        ]);
        Property::create([
            'tenant_id' => $tenant->id,
            'name' => 'Morning Lodge Main',
            'code' => 'MLG01',
            'is_main' => true,
            'is_active' => true,
        ]);
        User::factory()->create([
            'tenant_id' => $tenant->id,
            'phone' => '+255755888999',
            'role' => 'owner',
            'roles' => ['owner'],
            'status' => 'active',
        ]);

        // 1. At 07:30 EAT (04:30 UTC) -> Outside 08:00-08:15 EAT window -> should NOT send
        Carbon::setTestNow(Carbon::create(2026, 12, 5, 4, 30, 0, 'UTC'));
        $this->artisan('inns:send-owner-daily-reports')->assertExitCode(0);
        $this->assertEquals(0, SmsMessage::count());

        // 2. At 08:02 EAT (05:02 UTC) -> Inside window -> sends yesterday (2026-12-04) report
        Carbon::setTestNow(Carbon::create(2026, 12, 5, 5, 2, 0, 'UTC'));
        $this->artisan('inns:send-owner-daily-reports')->assertExitCode(0);

        $this->assertEquals(1, SmsMessage::count());
        $this->assertDatabaseHas('sms_messages', [
            'tenant_id' => $tenant->id,
            'context_type' => 'owner_daily_report',
            'context_id' => '2026-12-04',
            'status' => 'sent',
        ]);

        // 3. Re-running at 08:05 EAT -> Idempotency guard skips duplicate send
        Carbon::setTestNow(Carbon::create(2026, 12, 5, 5, 5, 0, 'UTC'));
        $this->artisan('inns:send-owner-daily-reports')->assertExitCode(0);
        $this->assertEquals(1, SmsMessage::count());

        // 4. --force overrides schedule window and allows immediate test dispatch
        Carbon::setTestNow(Carbon::create(2026, 12, 5, 11, 0, 0, 'UTC'));
        $this->artisan('inns:send-owner-daily-reports --force')->assertExitCode(0);
        $this->assertEquals(2, SmsMessage::count());

        Carbon::setTestNow();
    }

    public function test_non_super_admin_cannot_access_owner_report_sms_endpoints(): void
    {
        $tenant = Tenant::create([
            'name' => 'Blocked Inn',
            'slug' => 'blocked-inn',
            'plan' => 'pro',
            'is_active' => true,
        ]);

        $owner = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'owner',
            'roles' => ['owner'],
            'status' => 'active',
        ]);

        $this->actingAs($owner)
            ->postJson(route('saas-admin.sms.owner-report.preview'), ['tenant_id' => $tenant->id])
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('saas-admin.sms.owner-report.send'), ['tenant_id' => $tenant->id])
            ->assertForbidden();
    }
}
