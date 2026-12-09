<?php

namespace App\Console\Commands;

use App\Models\ApiProvider;
use App\Models\ProviderServiceCode;
use App\Models\Service;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * ═══════════════════════════════════════════════════════════════
 * OPENDATASUB EXAM-PIN TOKEN — set / verify / status
 *
 *   php artisan opendatasub:epin-key                → status report
 *   php artisan opendatasub:epin-key <TOKEN>        → verify + save
 *   php artisan opendatasub:epin-key <TOKEN> --force→ save even if the
 *                                                     probe is inconclusive
 *
 * WHY THIS EXISTS (see VendorRouterService::dispatchAlrahuzEpin):
 *   Education pins ride the Alrahuz epin driver, but the driver routes
 *   per exam board:
 *     WAEC   → https://alrahuzdata.com.ng  (main Alrahuz token — already set)
 *     NECO   → https://opendatasub.com     (NEEDS ITS OWN TOKEN — the
 *     NABTEB → https://opendatasub.com      Alrahuz key is rejected there,
 *                                            verified HTTP 401 2026-09-01)
 *   The OpenDataSub token lives on the OpenDataSub provider row's encrypted
 *   api_key — until it is set, NECO/NABTEB pin purchases fail fast with a
 *   clear error (auto-refunded), never silently mis-sent.
 *
 * TOKEN VERIFICATION (live probe against opendatasub.com, never charges):
 *   ① GET  /api/user/  with `Authorization: Token {key}` — the shared
 *      Token-VTU contract's profile/balance endpoint. 200 = valid (+ wallet
 *      balance shown when present); 401 = rejected.
 *   ② Fallback when /user/ is unavailable: POST /api/epin/ with an INVALID
 *      exam_name ("PROBE"). A VALID token reaches exam-name validation →
 *      HTTP 400 ({"exam_name":["\"PROBE\" is not a valid choice"]}); an
 *      INVALID token → HTTP 401. The request can never purchase anything.
 *
 *   Network failure / unexpected shape → the key is NOT saved unless --force.
 * ═══════════════════════════════════════════════════════════════
 */
class OpendatasubEpinKey extends Command
{
    private const HOST = 'https://opendatasub.com';

    protected $signature = 'opendatasub:epin-key
                            {key? : OpenDataSub API token (omit to just show status)}
                            {--force : Save the token even if the live probe is inconclusive}';

    protected $description = 'Set/verify the OpenDataSub token for NECO/NABTEB exam pins (stored on the OpenDataSub provider API key)';

    public function handle(): int
    {
        $provider = ApiProvider::where('slug', 'alrahuz')->first()
            ?? ApiProvider::where('driver', ApiProvider::DRIVER_ALRAHUZ)->orderByDesc('priority')->first();

        if (! $provider) {
            $this->error('No Alrahuz provider found (looked for slug "alrahuz", then any alrahuz-driver row).');
            $this->line('  Run <info>php artisan alrahuz:import-pricelist</info> first — education pins ride the Alrahuz provider row.');

            return self::FAILURE;
        }

        $key = trim((string) $this->argument('key'));

        if ($key !== '') {
            if (! $this->storeKey($provider, $key)) {
                return self::FAILURE;
            }
        }

        $this->statusReport($provider);

        return self::SUCCESS;
    }

    /**
     * Probe the token live, then merge it into the provider meta — existing
     * meta keys (network_ids, …) are always preserved, never overwritten.
     */
    private function storeKey(ApiProvider $provider, string $key): bool
    {
        if (strlen($key) < 20) {
            $this->error('That token looks too short to be real ('.strlen($key).' chars) — OpenDataSub API tokens are long strings. Copy the FULL token from your OpenDataSub dashboard → API settings.');

            return false;
        }

        $probe = $this->probe($key);

        if ($probe['verdict'] === 'rejected') {
            $this->error('OpenDataSub REJECTED this token — HTTP '.$probe['status'].' ('.$probe['detail'].').');
            $this->line('  Nothing was saved. Double-check you copied the token from the <info>opendatasub.com</info> dashboard (NOT the alrahuzdata one — they are separate accounts).');

            return false;
        }

        if ($probe['verdict'] === 'valid') {
            $this->info('  ✓ Token accepted by opendatasub.com'.$probe['note']);
        } elseif ($probe['verdict'] === 'inconclusive') {
            $this->warn('  ⚠ Probe inconclusive ('.$probe['detail'].') — token validity could not be confirmed.');
            if (! $this->option('force')) {
                $this->line('  Nothing was saved. Re-run with <info>--force</info> to store it anyway.');

                return false;
            }
            $this->line('  Storing anyway (<info>--force</info>) — the first real NECO purchase will be the live test.');
        }

        // Save on the OpenDataSub provider itself, encrypted by ApiProvider's
        // api_key mutator. No Alrahuz metadata is involved.
        $provider->api_key = $key;
        $provider->save();

        $this->info('  ✓ Token saved on provider "'.$provider->name.'" (encrypted API key) — masked: '.$this->mask($key));

        return true;
    }

    /**
     * Live probe of a token against opendatasub.com.
     *
     * @return array{verdict: string, status: int|null, detail: string, note: string}
     */
    private function probe(string $key): array
    {
        try {
            // ① /api/user/ — profile/balance endpoint of the shared contract.
            $res = Http::baseUrl(self::HOST)->timeout(20)->acceptJson()
                ->withToken($key, 'Token')
                ->get('/api/user/');

            if ($res->status() === 401 || $res->status() === 403) {
                return ['verdict' => 'rejected', 'status' => $res->status(),
                    'detail' => (string) (((array) $res->json())['detail'] ?? 'Unauthorized'), 'note' => ''];
            }

            if ($res->successful()) {
                $body  = (array) $res->json();
                $bal   = $body['data']['balance'] ?? $body['balance'] ?? null;
                $name  = $body['data']['name'] ?? $body['data']['username'] ?? $body['name'] ?? null;

                return ['verdict' => 'valid', 'status' => 200, 'detail' => '',
                    'note' => ($name !== null ? ' — account: '.(is_string($name) ? $name : json_encode($name)) : '')
                        .($bal !== null ? ' · vendor wallet balance: '.(is_string($bal) || is_numeric($bal) ? $bal : json_encode($bal)) : '')];
            }

            // /user/ unreachable (404/405/…) → ② epin validation probe.
            $res = Http::baseUrl(self::HOST)->timeout(20)->acceptJson()
                ->withToken($key, 'Token')
                ->post('/api/epin/', ['exam_name' => 'PROBE', 'quantity' => 1]);
            $body = (array) $res->json();

            if ($res->status() === 401 || $res->status() === 403) {
                return ['verdict' => 'rejected', 'status' => $res->status(),
                    'detail' => (string) ($body['detail'] ?? 'Unauthorized'), 'note' => ''];
            }

            // 400 = exam-name validation error → auth PASSED (never charges).
            if ($res->status() === 400 || isset($body['exam_name'])) {
                return ['verdict' => 'valid', 'status' => $res->status(), 'detail' => '', 'note' => ' — auth confirmed via epin validation probe'];
            }

            return ['verdict' => 'inconclusive', 'status' => $res->status(),
                'detail' => 'HTTP '.$res->status().' — unexpected response shape', 'note' => ''];
        } catch (Throwable $e) {
            return ['verdict' => 'inconclusive', 'status' => null,
                'detail' => 'connection failed: '.$e->getMessage(), 'note' => ''];
        }
    }

    /**
     * Full education-pin routing status: per exam board, who wins routing,
     * margin, and the single thing (if any) still blocking live pins.
     */
    private function statusReport(ApiProvider $provider): void
    {
        $this->newLine();
        $this->line('═══ OpenDataSub education-pin status ═══');

        // Provider mode
        if ($provider->is_sandbox) {
            $this->warn('  ⚠ Provider "'.$provider->name.'" is in SANDBOX mode — ALL its fulfilment (incl. WAEC pins) is simulated. Untick sandbox in Admin → API Providers → '.$provider->name.' to go live.');
        } elseif (! $provider->is_active) {
            $this->warn('  ⚠ Provider "'.$provider->name.'" is DEACTIVATED — none of its mappings route.');
        } else {
            $this->info('  ✓ Provider "'.$provider->name.'" is LIVE (is_active, not sandbox).');
        }

        // Stored token
        $stored = trim((string) ($provider->meta['epin_keys']['opendatasub'] ?? ''));
        if ($stored === '') {
            $this->warn('  ⚠ OpenDataSub token NOT set — NECO/NABTEB pins fail fast (auto-refunded) with a clear error. Add it: <info>php artisan opendatasub:epin-key <TOKEN></info>');
        } else {
            $this->info('  ✓ OpenDataSub token set (masked: '.$this->mask($stored).')');

            $probe = $this->probe($stored);
            if ($probe['verdict'] === 'valid') {
                $this->info('  ✓ Live check: token currently accepted by opendatasub.com'.$probe['note']);
            } elseif ($probe['verdict'] === 'rejected') {
                $this->warn('  ⚠ Live check: token REJECTED (HTTP '.$probe['status'].' '.$probe['detail'].') — replace it: <info>php artisan opendatasub:epin-key <NEW-TOKEN></info>');
            } else {
                $this->line('  • Live check inconclusive ('.$probe['detail'].').');
            }
        }

        // Per-board routing truth (mirrors VendorRouterService::execute priority rules)
        $this->newLine();
        $boards = Service::where('category', Service::CATEGORY_EDUCATION)
            ->orderBy('network_or_provider')
            ->get();

        if ($boards->isEmpty()) {
            $this->warn('  No education services in the catalogue — run <info>php artisan alrahuz:setup-epin</info> after importing a price list.');

            return;
        }

        foreach ($boards as $service) {
            $board = strtoupper((string) $service->network_or_provider);
            $host  = $board === 'WAEC' ? 'alrahuzdata.com.ng' : 'opendatasub.com';

            $winner = ProviderServiceCode::query()
                ->where('provider_service_codes.service_id', $service->id)
                ->where('provider_service_codes.is_active', true)
                ->join('api_providers', 'api_providers.id', '=', 'provider_service_codes.api_provider_id')
                ->where('api_providers.is_active', true)
                ->orderByDesc('api_providers.priority')
                ->select('provider_service_codes.*')
                ->with('apiProvider')
                ->first();

            if ($winner?->apiProvider === null) {
                $this->warn("  ✗ {$board} (sell ₦".number_format((float) $service->selling_price, 2)."): NO active mapping — purchase fails + auto-refunds. Run <info>php artisan alrahuz:setup-epin</info>.");
                continue;
            }

            $margin = (float) $service->selling_price - (float) ($winner->vendor_cost ?? 0);
            $driver = $winner->apiProvider->name.' ('.$winner->apiProvider->driver.' driver)';
            $mode   = $winner->apiProvider->is_sandbox ? 'sandbox-simulated' : 'LIVE';

            $this->line("  • {$board} (sell ₦".number_format((float) $service->selling_price, 2)
                .', cost ₦'.number_format((float) ($winner->vendor_cost ?? 0), 2)
                .', margin ₦'.number_format($margin, 2).") → routed to <info>{$driver}</info> · {$host} · {$mode}");

            if ($host === 'opendatasub.com' && $stored === '' && ! $winner->apiProvider->is_sandbox) {
                $this->warn("      ↳ needs the OpenDataSub token above before {$board} pins can deliver.");
            }
            if ($margin <= 0 && $winner->apiProvider->is_active && ! $winner->apiProvider->is_sandbox) {
                $this->warn('      ↳ zero/negative margin — adjust the sell price in Admin → Services.');
            }
        }

        $this->newLine();
        $this->line('  Reminder: WAEC pins use the main Alrahuz token; only NECO/NABTEB go through OpenDataSub.');
    }

    private function mask(string $key): string
    {
        return strlen($key) <= 10
            ? str_repeat('•', strlen($key))
            : substr($key, 0, 6).str_repeat('•', 6).substr($key, -4).' ('.strlen($key).' chars)';
    }
}
