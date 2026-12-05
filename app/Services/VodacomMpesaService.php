<?php

namespace App\Services;

use App\Models\MpesaGatewayConfig;
use App\Models\MpesaTransactionLog;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class VodacomMpesaService
{
    protected ?MpesaGatewayConfig $config = null;

    public function __construct(?MpesaGatewayConfig $config = null)
    {
        $this->config = $config ?? MpesaGatewayConfig::getActiveConfig();
    }

    /**
     * Set a custom or runtime configuration.
     */
    public function setConfig(MpesaGatewayConfig $config): self
    {
        $this->config = $config;

        return $this;
    }

    /**
     * Get the active gateway config.
     */
    public function getConfig(): ?MpesaGatewayConfig
    {
        return $this->config;
    }

    /**
     * Format a public key string into a standard PEM format for OpenSSL.
     */
    public function formatPublicKey(string $publicKey): string
    {
        $cleaned = trim($publicKey);
        if (str_contains($cleaned, 'BEGIN PUBLIC KEY')) {
            return $cleaned;
        }

        // Strip any existing header/footer remnants or whitespace
        $cleaned = str_replace(["\r", "\n", ' '], '', $cleaned);
        $chunked = chunk_split($cleaned, 64, "\n");

        return "-----BEGIN PUBLIC KEY-----\n".$chunked."-----END PUBLIC KEY-----";
    }

    /**
     * Generate an encrypted RSA Bearer Token using the API Key (or Session ID) and Public Key.
     */
    public function createBearerToken(string $dataToEncrypt, ?string $rawPublicKey = null): string
    {
        $pubKeyStr = $rawPublicKey ?? $this->config?->public_key;
        if (! $pubKeyStr) {
            throw new Exception('Vodacom M-Pesa Public Key is not configured.');
        }

        $pem = $this->formatPublicKey($pubKeyStr);
        $publicKeyResource = openssl_pkey_get_public($pem);
        if (! $publicKeyResource) {
            $err = openssl_error_string();
            throw new Exception("Invalid RSA Public Key: {$err}");
        }

        $encrypted = '';
        $success = openssl_public_encrypt($dataToEncrypt, $encrypted, $publicKeyResource, OPENSSL_PKCS1_PADDING);
        if (! $success) {
            $err = openssl_error_string();
            throw new Exception("RSA Encryption failed: {$err}");
        }

        return base64_encode($encrypted);
    }

    /**
     * Build the full API URL based on active configuration and endpoint path.
     */
    public function getEndpointUrl(string $path): string
    {
        $baseUrl = trim($this->config?->api_base_url ?? 'openapi.m-pesa.com');
        $baseUrl = preg_replace('#^https?://#', '', $baseUrl);
        $baseUrl = rtrim($baseUrl, '/');

        $port = (int) ($this->config?->api_port ?? 443);
        $portSuffix = ($port === 443 || $port === 80) ? '' : ":{$port}";

        $cleanPath = '/'.ltrim($path, '/');

        return "https://{$baseUrl}{$portSuffix}{$cleanPath}";
    }

    /**
     * Resolve the base path prefix for the current environment (sandbox vs production).
     */
    public function getPathPrefix(): string
    {
        $env = strtolower($this->config?->environment ?? 'sandbox');

        return $env === 'production' ? '/openapi/ipg/v2/vodacomTZN' : '/sandbox/ipg/v2/vodacomTZN';
    }

    /**
     * Generate or retrieve a cached active Session ID from Vodacom M-Pesa.
     */
    public function getSessionId(bool $forceRefresh = false): string
    {
        if (! $this->config || ! $this->config->api_key || ! $this->config->public_key) {
            throw new Exception('Vodacom M-Pesa gateway credentials are not configured.');
        }

        $cacheKey = 'vodacom_mpesa_session_'.md5($this->config->api_key.$this->config->environment);

        if (! $forceRefresh && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $url = $this->getEndpointUrl($this->getPathPrefix().'/getSession/');
        $bearerToken = $this->createBearerToken($this->config->api_key);

        $hostHeader = preg_replace('#^https?://#', '', $this->config->api_base_url);
        $hostHeader = explode(':', explode('/', $hostHeader)[0])[0];

        $response = Http::withHeaders([
            'Authorization' => "Bearer {$bearerToken}",
            'Content-Type' => 'application/json',
            'Host' => $hostHeader,
            'Origin' => '*',
        ])
            ->timeout(20)
            ->connectTimeout(10)
            ->get($url);

        if (! $response->successful()) {
            $status = $response->status();
            $body = $response->body();
            Log::error("Vodacom M-Pesa getSession failed [HTTP {$status}]: {$body}");
            throw new Exception("M-Pesa Session failed [HTTP {$status}]: ".substr($body, 0, 200));
        }

        $json = $response->json();
        $code = $json['output_ResponseCode'] ?? null;
        $sessionId = $json['output_SessionID'] ?? null;

        if ($code !== 'INS-0' || ! $sessionId) {
            $desc = $json['output_ResponseDesc'] ?? 'Session creation rejected by gateway';
            throw new Exception("M-Pesa Session error ({$code}): {$desc}");
        }

        $ttl = max(60, ((int) ($this->config->session_lifetime ?? 3600)) - 120);
        Cache::put($cacheKey, $sessionId, now()->addSeconds($ttl));

        return $sessionId;
    }

    /**
     * Format a Tanzanian mobile phone number to standard international format (2557XXXXXXXX).
     */
    public static function formatMsisdn(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);

        // e.g. 0754123456 -> 255754123456
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return '255'.substr($digits, 1);
        }

        // e.g. 754123456 -> 255754123456
        if (strlen($digits) === 9 && (str_starts_with($digits, '7') || str_starts_with($digits, '6'))) {
            return '255'.$digits;
        }

        // e.g. 255754123456
        if (str_starts_with($digits, '255') && strlen($digits) === 12) {
            return $digits;
        }

        return $digits;
    }

    /**
     * Initiate C2B Single Stage Payment (USSD Push to customer device).
     */
    public function initiateC2bPayment(array $data): array
    {
        $amount = (float) $data['amount'];
        $customerMsisdn = self::formatMsisdn($data['phone']);
        $transactionRef = $data['transaction_ref'] ?? sprintf('TXN-%s-%06d', now()->format('YmdHis'), rand(100000, 999999));
        $thirdPartyConversationId = $data['third_party_conversation_id'] ?? ('TPC-'.Str::random(18));
        $desc = substr($data['description'] ?? 'Hotel Room Booking - The Inns', 0, 100);

        $spCode = $data['service_provider_code'] ?? $this->config?->service_provider_code ?? '000000';

        // Check for simulation mode (when no live API key or explicitly configured)
        if (! $this->config || ! $this->config->is_active || empty($this->config->api_key)) {
            return $this->simulateC2bPush($data, $transactionRef, $thirdPartyConversationId);
        }

        try {
            $sessionId = $this->getSessionId();
            $encryptedSession = $this->createBearerToken($sessionId);

            $payload = [
                'input_Amount' => (string) round($amount, 2),
                'input_Country' => 'TZN',
                'input_Currency' => 'TZS',
                'input_CustomerMSISDN' => $customerMsisdn,
                'input_ServiceProviderCode' => $spCode,
                'input_ThirdPartyConversationID' => $thirdPartyConversationId,
                'input_TransactionReference' => $transactionRef,
                'input_PurchasedItemsDesc' => $desc,
            ];

            $url = $this->getEndpointUrl($this->getPathPrefix().'/c2bPayment/singleStage/');
            $hostHeader = preg_replace('#^https?://#', '', $this->config->api_base_url);
            $hostHeader = explode(':', explode('/', $hostHeader)[0])[0];

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$encryptedSession}",
                'Content-Type' => 'application/json',
                'Host' => $hostHeader,
                'Origin' => '*',
            ])
                ->timeout(30)
                ->connectTimeout(10)
                ->post($url, $payload);

            $json = $response->json() ?? [];
            $responseCode = $json['output_ResponseCode'] ?? ('HTTP_'.$response->status());
            $responseDesc = $json['output_ResponseDesc'] ?? $response->body();
            $gatewayTxnId = $json['output_TransactionID'] ?? null;
            $conversationId = $json['output_ConversationID'] ?? null;

            $isSuccess = ($responseCode === 'INS-0');

            // Log transaction attempt for audit and reconciliation
            MpesaTransactionLog::create([
                'tenant_id' => $data['tenant_id'] ?? null,
                'reservation_id' => $data['reservation_id'] ?? null,
                'booking_hold_id' => $data['booking_hold_id'] ?? null,
                'transaction_reference' => $transactionRef,
                'gateway_transaction_id' => $gatewayTxnId,
                'conversation_id' => $conversationId,
                'third_party_conversation_id' => $thirdPartyConversationId,
                'customer_msisdn' => $customerMsisdn,
                'amount_minor' => (int) round($amount * 100),
                'currency' => 'TZS',
                'commission_amount_minor' => (int) round(($data['commission_amount'] ?? 0) * 100),
                'tenant_share_minor' => (int) round(($data['tenant_share'] ?? 0) * 100),
                'action_type' => 'c2b_push',
                'response_code' => $responseCode,
                'response_description' => $responseDesc,
                'payment_status' => $isSuccess ? 'processing' : 'failed',
                'request_payload' => [
                    'input_Amount' => $payload['input_Amount'],
                    'input_Currency' => $payload['input_Currency'],
                    'input_CustomerMSISDN' => substr($customerMsisdn, 0, 5).'•••••'.substr($customerMsisdn, -2),
                    'input_TransactionReference' => $transactionRef,
                    'first_name' => $data['first_name'] ?? null,
                    'last_name' => $data['last_name'] ?? null,
                    'email' => $data['email'] ?? null,
                    'adults' => $data['adults'] ?? 1,
                    'children' => $data['children'] ?? 0,
                    'notes' => $data['notes'] ?? null,
                ],
                'response_payload' => $json,
                'notes' => $isSuccess ? 'C2B Push accepted. Awaiting customer PIN verification.' : 'C2B Push request failed.',
            ]);

            return [
                'success' => $isSuccess,
                'message' => $isSuccess ? 'M-Pesa USSD payment prompt dispatched to phone. Enter PIN on your handset.' : "M-Pesa rejected request: {$responseDesc}",
                'response_code' => $responseCode,
                'response_desc' => $responseDesc,
                'transaction_ref' => $transactionRef,
                'third_party_conversation_id' => $thirdPartyConversationId,
                'gateway_transaction_id' => $gatewayTxnId,
                'conversation_id' => $conversationId,
                'customer_phone' => $customerMsisdn,
                'amount' => $amount,
            ];
        } catch (Exception $e) {
            Log::error("Vodacom M-Pesa C2B Exception: {$e->getMessage()}");

            MpesaTransactionLog::create([
                'tenant_id' => $data['tenant_id'] ?? null,
                'transaction_reference' => $transactionRef,
                'third_party_conversation_id' => $thirdPartyConversationId,
                'customer_msisdn' => $customerMsisdn,
                'amount_minor' => (int) round($amount * 100),
                'currency' => 'TZS',
                'action_type' => 'c2b_push',
                'response_code' => 'EXCEPTION',
                'response_description' => $e->getMessage(),
                'payment_status' => 'failed',
                'notes' => 'Exception during M-Pesa API communication: '.$e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Failed to connect to Vodacom M-Pesa gateway: '.$e->getMessage(),
                'response_code' => 'CONNECT_ERROR',
                'transaction_ref' => $transactionRef,
            ];
        }
    }

    /**
     * Query live transaction status from Vodacom OpenAPI.
     */
    public function queryTransactionStatus(string $queryReference, string $thirdPartyConversationId, ?string $spCode = null): array
    {
        if (! $this->config || ! $this->config->is_active || empty($this->config->api_key)) {
            return [
                'success' => true,
                'status' => 'completed',
                'message' => 'Simulated transaction verified.',
                'response_code' => 'INS-0',
                'query_reference' => $queryReference,
            ];
        }

        try {
            $sessionId = $this->getSessionId();
            $encryptedSession = $this->createBearerToken($sessionId);

            $spCode = $spCode ?? $this->config->service_provider_code;
            $url = $this->getEndpointUrl($this->getPathPrefix().'/queryTransactionStatus/');

            $params = [
                'input_QueryReference' => $queryReference,
                'input_ServiceProviderCode' => $spCode,
                'input_ThirdPartyConversationID' => $thirdPartyConversationId,
                'input_Country' => 'TZN',
            ];

            $hostHeader = preg_replace('#^https?://#', '', $this->config->api_base_url);
            $hostHeader = explode(':', explode('/', $hostHeader)[0])[0];

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$encryptedSession}",
                'Content-Type' => 'application/json',
                'Host' => $hostHeader,
                'Origin' => '*',
            ])
                ->timeout(20)
                ->connectTimeout(10)
                ->get($url, $params);

            $json = $response->json() ?? [];
            $responseCode = $json['output_ResponseCode'] ?? ('HTTP_'.$response->status());
            $responseDesc = $json['output_ResponseDesc'] ?? $response->body();

            return [
                'success' => ($responseCode === 'INS-0'),
                'response_code' => $responseCode,
                'response_desc' => $responseDesc,
                'raw' => $json,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'response_code' => 'QUERY_EXCEPTION',
                'response_desc' => $e->getMessage(),
            ];
        }
    }

    /**
     * Perform Reversal of an M-Pesa transaction.
     */
    public function reverseTransaction(string $transactionId, float $amount, string $thirdPartyConversationId, ?string $spCode = null): array
    {
        if (! $this->config || ! $this->config->is_active || empty($this->config->api_key)) {
            return [
                'success' => true,
                'message' => 'Simulated reversal processed.',
                'response_code' => 'INS-0',
            ];
        }

        try {
            $sessionId = $this->getSessionId();
            $encryptedSession = $this->createBearerToken($sessionId);

            $spCode = $spCode ?? $this->config->service_provider_code;
            $url = $this->getEndpointUrl($this->getPathPrefix().'/reversal/');

            $payload = [
                'input_ReversalAmount' => (string) round($amount, 2),
                'input_TransactionID' => $transactionId,
                'input_Country' => 'TZN',
                'input_ServiceProviderCode' => $spCode,
                'input_ThirdPartyConversationID' => $thirdPartyConversationId,
            ];

            $hostHeader = preg_replace('#^https?://#', '', $this->config->api_base_url);
            $hostHeader = explode(':', explode('/', $hostHeader)[0])[0];

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$encryptedSession}",
                'Content-Type' => 'application/json',
                'Host' => $hostHeader,
                'Origin' => '*',
            ])
                ->timeout(25)
                ->connectTimeout(10)
                ->put($url, $payload);

            $json = $response->json() ?? [];
            $responseCode = $json['output_ResponseCode'] ?? ('HTTP_'.$response->status());
            $responseDesc = $json['output_ResponseDesc'] ?? $response->body();

            return [
                'success' => ($responseCode === 'INS-0'),
                'response_code' => $responseCode,
                'response_desc' => $responseDesc,
                'raw' => $json,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'response_code' => 'REVERSAL_EXCEPTION',
                'response_desc' => $e->getMessage(),
            ];
        }
    }

    /**
     * Test gateway connection by generating a live session token with RSA encryption.
     */
    public function testConnection(?MpesaGatewayConfig $customConfig = null): array
    {
        $cfg = $customConfig ?? $this->config;
        if (! $cfg) {
            return [
                'success' => false,
                'message' => 'No M-Pesa gateway configuration found.',
            ];
        }

        if (empty($cfg->api_key) || empty($cfg->public_key)) {
            return [
                'success' => false,
                'message' => 'API Key and RSA Public Key are required to test connection.',
            ];
        }

        $service = new self($cfg);
        $startTime = microtime(true);

        try {
            // Force refresh to test fresh network roundtrip and RSA encryption
            $sessionId = $service->getSessionId(true);
            $durationMs = round((microtime(true) - $startTime) * 1000);

            $msg = "Connection successful! Gateway Session Token obtained in {$durationMs}ms ({$cfg->environment} mode).";

            $cfg->update([
                'last_tested_at' => now(),
                'last_test_status' => 'success',
                'last_test_message' => $msg,
            ]);

            return [
                'success' => true,
                'message' => $msg,
                'session_id' => substr($sessionId, 0, 10).'••••••••',
                'latency_ms' => $durationMs,
                'environment' => $cfg->environment,
            ];
        } catch (Exception $e) {
            $durationMs = round((microtime(true) - $startTime) * 1000);
            $msg = "Connection test failed ({$durationMs}ms): ".$e->getMessage();

            $cfg->update([
                'last_tested_at' => now(),
                'last_test_status' => 'failed',
                'last_test_message' => $msg,
            ]);

            return [
                'success' => false,
                'message' => $msg,
                'latency_ms' => $durationMs,
            ];
        }
    }

    /**
     * Development simulation fallback when running without active sandbox/production keys.
     */
    protected function simulateC2bPush(array $data, string $transactionRef, string $thirdPartyConversationId): array
    {
        $amount = (float) $data['amount'];
        $customerMsisdn = self::formatMsisdn($data['phone']);
        $simulatedTxnId = 'SIM-'.now()->format('YmdHis').'-'.rand(1000, 9999);
        $simulatedConvId = 'CONV-'.Str::random(12);

        MpesaTransactionLog::create([
            'tenant_id' => $data['tenant_id'] ?? null,
            'reservation_id' => $data['reservation_id'] ?? null,
            'booking_hold_id' => $data['booking_hold_id'] ?? null,
            'transaction_reference' => $transactionRef,
            'gateway_transaction_id' => $simulatedTxnId,
            'conversation_id' => $simulatedConvId,
            'third_party_conversation_id' => $thirdPartyConversationId,
            'customer_msisdn' => $customerMsisdn,
            'amount_minor' => (int) round($amount * 100),
            'currency' => 'TZS',
            'commission_amount_minor' => (int) round(($data['commission_amount'] ?? 0) * 100),
            'tenant_share_minor' => (int) round(($data['tenant_share'] ?? 0) * 100),
            'action_type' => 'c2b_push',
            'response_code' => 'INS-0',
            'response_description' => 'Simulated M-Pesa push prompt dispatched.',
            'payment_status' => 'processing',
            'request_payload' => [
                'amount' => $amount,
                'currency' => 'TZS',
                'phone' => substr($customerMsisdn, 0, 5).'•••••'.substr($customerMsisdn, -2),
                'first_name' => $data['first_name'] ?? null,
                'last_name' => $data['last_name'] ?? null,
                'email' => $data['email'] ?? null,
                'adults' => $data['adults'] ?? 1,
                'children' => $data['children'] ?? 0,
                'notes' => $data['notes'] ?? null,
                'mode' => 'sandbox_simulation',
            ],
            'response_payload' => [
                'output_ResponseCode' => 'INS-0',
                'output_ResponseDesc' => 'Request processed successfully (Simulated)',
                'output_TransactionID' => $simulatedTxnId,
                'output_ConversationID' => $simulatedConvId,
                'output_ThirdPartyConversationID' => $thirdPartyConversationId,
            ],
            'notes' => 'Sandbox simulation mode active. Ready for test PIN approval.',
        ]);

        return [
            'success' => true,
            'message' => 'M-Pesa USSD payment prompt dispatched to your phone (Simulation Mode). Confirm on your handset.',
            'response_code' => 'INS-0',
            'response_desc' => 'Request processed successfully (Simulated)',
            'transaction_ref' => $transactionRef,
            'third_party_conversation_id' => $thirdPartyConversationId,
            'gateway_transaction_id' => $simulatedTxnId,
            'conversation_id' => $simulatedConvId,
            'customer_phone' => $customerMsisdn,
            'amount' => $amount,
        ];
    }
}
