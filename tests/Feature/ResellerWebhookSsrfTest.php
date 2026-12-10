<?php

namespace Tests\Feature;

use App\Jobs\SendWebhookJob;
use App\Models\ApiKey;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Services\ApiV2\WebhookDispatcher;
use App\Support\OutboundUrlGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * H4: reseller webhook URLs are an SSRF surface. Private/loopback/
 * link-local/metadata targets and non-HTTPS or credential-bearing URLs must
 * be rejected at registration AND immediately before dispatch, and delivery
 * must never follow redirects.
 */
class ResellerWebhookSsrfTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private string $apiKey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->user = User::where('email', 'demo@swiftsub.ng')->firstOrFail();
        $this->user->forceFill(['tier_level' => 3])->save();

        [, $plaintext] = ApiKey::issue($this->user, 'ssrf-test');
        $this->apiKey = $plaintext;
    }

    /** @return string[] */
    private function blockedUrls(): array
    {
        return [
            'http://example.com/hook',
            'https://user:secret@example.com/hook',
            'https://127.0.0.1/hook',
            'https://127.1.2.3/hook',
            'https://10.0.0.5/hook',
            'https://172.16.0.9/hook',
            'https://192.168.1.10/hook',
            'https://100.64.0.7/hook',          // CGNAT
            'https://169.254.169.254/latest/meta-data/', // cloud metadata
            'https://[::1]/hook',
            'https://[fd00::1]/hook',
        ];
    }

    public function test_registration_rejects_ssrf_and_credential_urls(): void
    {
        foreach ($this->blockedUrls() as $url) {
            $this->postJson('/api/v2/webhooks', ['url' => $url], [
                'Authorization' => 'Bearer '.$this->apiKey,
            ])->assertStatus(422);
        }

        $this->assertSame(0, WebhookEndpoint::count());
    }

    public function test_dispatch_revalidates_and_blocks_internal_targets_without_http(): void
    {
        Http::fake();

        foreach (['https://127.0.0.1/hook', 'https://10.0.0.5/hook', 'https://169.254.169.254/latest/meta-data/'] as $url) {
            $endpoint = WebhookEndpoint::create([
                'user_id' => $this->user->id,
                'url' => $url,
                'secret' => 'whsec_test_'.substr(md5($url), 0, 8),
                'is_active' => true,
            ]);

            $delivery = WebhookDelivery::create([
                'webhook_endpoint_id' => $endpoint->id,
                'event' => 'transaction.successful',
                'payload' => ['event' => 'transaction.successful', 'reference' => 'SSRF-TEST'],
                'attempts' => 0,
                'status' => WebhookDelivery::STATUS_PENDING,
            ]);

            (new SendWebhookJob($delivery->id))->handle(app(WebhookDispatcher::class));

            $this->assertSame(WebhookDelivery::STATUS_FAILED, $delivery->fresh()->status, $url);
        }

        Http::assertNothingSent();
    }

    public function test_guard_accepts_public_ip_literals_and_rejects_reserved_ranges(): void
    {
        $this->assertTrue(OutboundUrlGuard::isSafe('https://8.8.8.8/hook'));

        foreach ($this->blockedUrls() as $url) {
            $this->assertFalse(OutboundUrlGuard::isSafe($url), $url);
        }
    }
}
