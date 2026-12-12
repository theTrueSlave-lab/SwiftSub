<?php

namespace Tests\Feature;

use App\Models\PaymentGateway;
use App\Services\PaymentPointService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PaymentPoint webhook HMAC hardening:
 *  - the API secret_key and the dedicated webhook secret may both verify
 *  - empty / placeholder / URL-like secrets never verify
 */
class PaymentPointWebhookSignatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    private function gateway(): PaymentGateway
    {
        return PaymentGateway::where('slug', 'paymentpoint')->firstOrFail();
    }

    private function signature(string $body, string $secret): string
    {
        return 't='.now()->timestamp.',v1='.hash_hmac('sha512', $body, $secret);
    }

    public function test_placeholder_empty_and_url_like_webhook_secrets_are_rejected(): void
    {
        $body = '{"event":"transfer.received"}';
        $svc = app(PaymentPointService::class);

        foreach (['generate-32-plus-random-bytes', '', 'https://example.com/webhook-secret'] as $bad) {
            config(['paymentpoint.webhook_secret' => $bad, 'paymentpoint.secret_key' => $bad]);
            $this->assertFalse(
                $svc->verifyWebhookSignature($body, $this->signature($body, $bad)),
                "Secret '{$bad}' must never verify a webhook.",
            );
        }
    }

    public function test_api_secret_key_and_dedicated_webhook_secret_verify_webhooks(): void
    {
        $body = '{"event":"transfer.received"}';

        $this->gateway()->forceFill([
            'webhook_secret' => 'whsec_dedicated_123',
            'secret_key'     => 'sk_live_api_secret',
        ])->save();

        config(['paymentpoint.webhook_secret' => null, 'paymentpoint.secret_key' => null]);

        $svc = app(PaymentPointService::class);

        $this->assertTrue(
            $svc->verifyWebhookSignature($body, $this->signature($body, 'sk_live_api_secret')),
            'The API secret_key must verify live webhooks.',
        );

        $this->assertTrue(
            $svc->verifyWebhookSignature($body, $this->signature($body, 'whsec_dedicated_123')),
            'The dedicated webhook secret must verify.',
        );

        $this->assertFalse(
            $svc->verifyWebhookSignature($body, $this->signature($body, 'sk_forged_secret')),
            'A secret that is not configured must never verify.',
        );
    }
}
