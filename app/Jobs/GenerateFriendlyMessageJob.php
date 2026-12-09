<?php

namespace App\Jobs;

use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Optional LLM enhancement for customer messages — friendly tone.
 * 
 * Queued/async, falls back to static template if LLM fails or times out.
 * Does NOT decide classification — only rewrites wording.
 * 
 * Requires: OPENAI_API_KEY or LLM_API_KEY in .env + WHATSAPP_LLM_ENABLED=true
 */
class GenerateFriendlyMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 20;

    public function __construct(
        public readonly string $phone,
        public readonly string $originalMessage,
        public readonly ?int $transactionId = null,
        public readonly ?string $outcome = null,
    ) {}

    public function handle(WhatsAppNotifier $notifier): void
    {
        if (!config('swiftsub.whatsapp.llm_enabled')) {
            return;
        }

        $apiKey = config('swiftsub.whatsapp.llm_api_key');
        if (!$apiKey) {
            Log::info('LLM enhancement skipped — no API key');
            return;
        }

        try {
            $model = config('swiftsub.whatsapp.llm_model', 'gpt-4o-mini');

            $prompt = "Rewrite this VTU transaction notification in a friendly, concise, Nigerian tone. Keep all facts (amount, reference, service). Keep it under 300 characters. Keep emojis. Do not add false info. Original: \"{$this->originalMessage}\"";

            $response = Http::timeout(10)
                ->withToken($apiKey)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => 'You are a friendly Nigerian VTU assistant. Rewrite notifications to be warm but concise.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'max_tokens' => 200,
                    'temperature' => 0.7,
                ]);

            if (!$response->successful()) {
                Log::warning('LLM friendly rewrite failed', ['status' => $response->status(), 'body' => $response->body()]);
                return; // fallback to original already sent
            }

            $rewritten = $response->json('choices.0.message.content');
            if (!$rewritten || strlen($rewritten) < 20) {
                return;
            }

            // Send rewritten version (second message) — or could replace?
            // For MVP, we send as follow-up only if original was success
            if ($this->outcome === 'successful') {
                $notifier->sendToCustomer($this->phone, trim($rewritten));
                Log::info('LLM friendly message sent', ['tx' => $this->transactionId]);
            }

        } catch (\Throwable $e) {
            Log::warning('GenerateFriendlyMessageJob failed, using static fallback: '.$e->getMessage());
            // Static fallback already sent by SendCustomerWhatsAppJob, so nothing to do
        }
    }
}
