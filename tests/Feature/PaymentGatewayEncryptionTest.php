<?php

namespace Tests\Feature;

use App\Models\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Tampered/undecryptable gateway credentials must be treated as UNSET
 * (null) - never handed back as raw ciphertext that could be sent to a
 * provider as if it were an API key.
 */
class PaymentGatewayEncryptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_tampered_ciphertext_decrypts_to_null(): void
    {
        DB::table('payment_gateways')->insert([
            'name' => 'Tampered Gateway',
            'slug' => 'tampered-gw',
            'base_url' => 'https://tampered.example',
            'api_key' => 'this-is-not-valid-ciphertext',
            'secret_key' => 'neither-is-this',
            'webhook_secret' => 'nor-this',
            'priority' => 0,
            'is_active' => true,
            'is_sandbox' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $gateway = PaymentGateway::where('slug', 'tampered-gw')->firstOrFail();

        $this->assertNull($gateway->api_key);
        $this->assertNull($gateway->secret_key);
        $this->assertNull($gateway->webhook_secret);
        $this->assertFalse($gateway->isLive());
    }

    public function test_properly_encrypted_credentials_round_trip(): void
    {
        $gateway = PaymentGateway::create([
            'name' => 'Round Trip',
            'slug' => 'round-trip-gw',
            'base_url' => 'https://roundtrip.example',
            'api_key' => 'real-api-key',
            'secret_key' => 'real-secret-key',
            'webhook_secret' => 'real-webhook-secret',
            'priority' => 0,
            'is_active' => true,
            'is_sandbox' => false,
        ]);

        $fresh = $gateway->fresh();

        $this->assertSame('real-api-key', $fresh->api_key);
        $this->assertSame('real-secret-key', $fresh->secret_key);
        $this->assertSame('real-webhook-secret', $fresh->webhook_secret);
        $this->assertTrue($fresh->isLive());
    }
}
