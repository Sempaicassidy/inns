<?php

namespace Tests\Feature;

use App\Models\SmsProviderAccount;
use App\Models\User;
use App\Services\DarSmsService;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class SmsProviderDecryptionFallbackTest extends TestCase
{
    use RefreshDatabase;

    protected function createSuperAdmin(): User
    {
        return User::factory()->create([
            'role' => 'super_admin',
            'roles' => ['super_admin'],
            'status' => 'active',
        ]);
    }

    protected function seedAccountEncryptedWithForeignKey(): SmsProviderAccount
    {
        $foreignEncrypter = new Encrypter(random_bytes(32), config('app.cipher', 'AES-256-CBC'));
        $id = (string) Str::uuid();

        DB::table('sms_provider_accounts')->insert([
            'id' => $id,
            'provider_name' => 'DarSMS',
            'sender_id' => 'DARSMS',
            'base_url' => 'https://dev.darsms.co.tz/api/v1',
            'username' => 'DarSMS Portal',
            'password' => $foreignEncrypter->encryptString('old_key_from_other_server'),
            'api_token' => $foreignEncrypter->encryptString('old_key_from_other_server'),
            'environment' => 'live',
            'balance_credits_cached' => 100,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return SmsProviderAccount::findOrFail($id);
    }

    public function test_sms_test_falls_back_to_env_api_key_when_db_credential_mac_is_invalid(): void
    {
        $this->seedAccountEncryptedWithForeignKey();
        config(['darsms.api_key' => 'darsms_fallback_env_key']);

        Http::fake([
            'https://dev.darsms.co.tz/api/v1/integrations/sms/send' => Http::response([
                'success' => true,
                'data' => [
                    'message_ids' => ['DAR-TEST-001'],
                    'metrics' => ['credits' => 1],
                ],
            ], 200),
        ]);

        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->post('/saas-admin/sms/test', [
            'phone' => '+255688172822',
            'message' => 'Test SMS fallback message.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        Http::assertSent(function ($request) {
            return $request->url() === 'https://dev.darsms.co.tz/api/v1/integrations/sms/send'
                && $request->header('X-API-Key')[0] === 'darsms_fallback_env_key';
        });
    }

    public function test_sms_test_returns_clean_error_without_crashing_when_key_is_undecryptable_and_env_empty(): void
    {
        $this->seedAccountEncryptedWithForeignKey();
        config(['darsms.api_key' => null]);

        Http::fake();

        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->post('/saas-admin/sms/test', [
            'phone' => '+255688172822',
            'message' => 'Test SMS missing key.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        Http::assertNothingSent();
    }

    public function test_updating_sms_provider_re_encrypts_credentials_even_if_previous_mac_was_invalid(): void
    {
        $account = $this->seedAccountEncryptedWithForeignKey();

        Http::fake([
            'https://dev.darsms.co.tz/api/v1/integrations/balance' => Http::response([
                'success' => true,
                'data' => ['sms_balance' => 2500],
            ], 200),
        ]);

        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->post('/saas-admin/sms/provider', [
            'sender_id' => 'DARSMS',
            'base_url' => 'https://dev.darsms.co.tz/api/v1',
            'username' => 'DarSMS Portal',
            'api_token' => 'darsms_fresh_live_key_123',
            'is_active' => true,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $fresh = $account->fresh();
        $this->assertSame('darsms_fresh_live_key_123', $fresh->api_token);
        $this->assertSame('darsms_fresh_live_key_123', $fresh->password);
        $this->assertSame(2500, $fresh->balance_credits_cached);
    }

    public function test_plaintext_api_token_in_database_is_accepted_without_decrypt_exception(): void
    {
        $id = (string) Str::uuid();

        DB::table('sms_provider_accounts')->insert([
            'id' => $id,
            'provider_name' => 'DarSMS',
            'sender_id' => 'DARSMS',
            'base_url' => 'https://dev.darsms.co.tz/api/v1',
            'username' => 'DarSMS Portal',
            'password' => null,
            'api_token' => 'darsms_plaintext_legacy_key',
            'environment' => 'live',
            'balance_credits_cached' => 50,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $creds = app(DarSmsService::class)->getCredentials();

        $this->assertSame('darsms_plaintext_legacy_key', $creds['api_key']);
    }

    public function test_updating_sms_provider_creates_record_when_none_exists(): void
    {
        $this->assertSame(0, SmsProviderAccount::count());

        Http::fake([
            'https://dev.darsms.co.tz/api/v1/integrations/balance' => Http::response([
                'success' => true,
                'data' => ['sms_balance' => 136],
            ], 200),
        ]);

        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->post('/saas-admin/sms/provider', [
            'sender_id' => 'DARSMS',
            'base_url' => 'https://dev.darsms.co.tz/api/v1',
            'username' => 'DarSMS Portal',
            'password' => 'darsms_newly_created_key',
            'is_active' => true,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $account = SmsProviderAccount::first();
        $this->assertNotNull($account);
        $this->assertSame('DarSMS', $account->provider_name);
        $this->assertSame('darsms_newly_created_key', $account->api_token);
        $this->assertSame(136, $account->balance_credits_cached);
    }

    public function test_updating_sms_provider_flashes_error_when_darsms_rejects_api_key(): void
    {
        $this->seedAccountEncryptedWithForeignKey();

        Http::fake([
            'https://dev.darsms.co.tz/api/v1/integrations/balance' => Http::response([
                'success' => false,
                'message' => 'Invalid API key',
                'code' => 'APP_ERROR',
            ], 401),
        ]);

        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->post('/saas-admin/sms/provider', [
            'sender_id' => 'DARSMS',
            'base_url' => 'https://dev.darsms.co.tz/api/v1',
            'username' => 'DarSMS Portal',
            'password' => 'darsms_bad_key',
            'is_active' => true,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }
}
