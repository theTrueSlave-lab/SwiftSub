<?php
namespace App\Console\Commands;

use App\Models\ApiProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TestEducationPins extends Command
{
    protected $signature = 'education:test-pins {board? : WAEC, NECO, or NABTEB} {--provider= : alrahuz or opendatasub}';
    protected $description = 'Test education pin purchase for Alrahuz and Opendatasub individually to see why one declines';

    public function handle(): int
    {
        $board = strtoupper($this->argument('board') ?? 'NECO');
        $providerFilter = $this->option('provider');

        if (!in_array($board, ['WAEC','NECO','NABTEB'])) {
            $this->error("Board must be WAEC, NECO, or NABTEB");
            return self::FAILURE;
        }

        $providers = ApiProvider::where('is_active', true)
            ->where(function($q) {
                $q->where('slug', 'alrahuz')
                  ->orWhere('slug', 'opendatasub')
                  ->orWhere('driver', 'opendatasub')
                  ->orWhere('driver', 'alrahuz');
            })->get();

        if ($providerFilter) {
            $providers = $providers->filter(fn($p) => $p->slug === $providerFilter || $p->driver === $providerFilter);
        }

        if ($providers->isEmpty()) {
            $this->error("No active Alrahuz/Opendatasub providers found");
            return self::FAILURE;
        }

        foreach ($providers as $provider) {
            $this->info("=== Testing {$provider->name} ({$provider->slug}) for {$board} ===");
            $this->line("Base URL: {$provider->base_url}");
            $this->line("API Key: ".substr($provider->api_key,0,15)."... Live: ".(!$provider->is_sandbox?'YES':'NO'));

            // Test balance first
            try {
                $this->line("Checking balance via GET /user/ or /api/user/ ...");
                $balRes = Http::baseUrl(rtrim($provider->base_url, '/'))
                    ->timeout(15)
                    ->withHeaders(['Authorization' => 'Token '.$provider->api_key, 'Accept' => 'application/json'])
                    ->get($provider->driver === 'afrisub' ? '/api/user/' : '/user/');
                $this->line("Balance check HTTP {$balRes->status()}: ".substr($balRes->body(),0,300));
            } catch (\Throwable $e) {
                $this->warn("Balance check failed: ".$e->getMessage());
            }

            // Test epin purchase (quantity 1)
            try {
                $host = $provider->base_url;
                if (str_contains($host, 'alrahuz') || $provider->slug === 'alrahuz') {
                    $host = 'https://alrahuzdata.com.ng';
                }

                $this->line("Testing POST {$host}/api/epin/ with exam_name={$board}, quantity=1");

                $response = Http::baseUrl($host)->timeout(25)->acceptJson()
                    ->withToken($provider->api_key, 'Token')
                    ->post('/api/epin/', ['exam_name' => $board, 'quantity' => 1]);

                $this->line("HTTP Status: {$response->status()}");
                $body = $response->body();
                $this->line("Raw Body: ".substr($body,0,1000));

                $json = [];
                try {
                    $json = $response->json();
                    $this->line("Parsed JSON: ".json_encode($json, JSON_PRETTY_PRINT));
                } catch (\Throwable $je) {
                    $this->warn("JSON parse failed: ".$je->getMessage());
                }

                // Check success
                $success = false;
                if (isset($json['success']) && is_bool($json['success'])) {
                    $success = $json['success'];
                } elseif (isset($json['status'])) {
                    $success = strtolower($json['status']) === 'success' || strtolower($json['status']) === 'successful';
                }

                if ($success) {
                    $this->info("✓ {$provider->name} {$board} SUCCESS - would have pins");
                    if (isset($json['pin'])) $this->info("Pin: ".$json['pin']);
                    if (isset($json['pins'])) $this->info("Pins: ".json_encode($json['pins']));
                } else {
                    $this->error("✗ {$provider->name} {$board} FAILED/DECLINED");
                    $msg = $json['message'] ?? $json['error'] ?? 'Unknown - check raw body above';
                    if (is_array($msg)) $msg = implode(', ', array_map(fn($v)=>is_array($v)?json_encode($v):$v, $msg));
                    $this->error("Reason: ".$msg);
                    // Always confirm connection OK if we got 400 with insufficient balance
                    if ($response->status() >= 400 && $response->status() < 500) {
                        $this->line("→ HTTP {$response->status()} means API reachable, key valid");
                    }
                    // Common reasons
                    $lower = strtolower($body);
                    if (str_contains($lower, 'insufficient') || str_contains($lower, 'balance')) {
                        $this->error("→ INSUFFICIENT BALANCE in vendor wallet - fund {$provider->name} wallet");
                    }
                    if (str_contains($lower, 'invalid') && str_contains($lower, 'plan')) {
                        $this->error("→ INVALID PLAN - check provider_plan_code mapping");
                    }
                    if (str_contains($lower, 'unauthorized') || str_contains($lower, 'invalid') && str_contains($lower, 'token')) {
                        $this->error("→ INVALID API KEY/TOKEN");
                    }
                }

            } catch (\Throwable $e) {
                $this->error("Exception: ".$e->getMessage());
            }

            $this->newLine();
        }

        return self::SUCCESS;
    }
}
