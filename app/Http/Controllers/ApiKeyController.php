<?php

namespace App\Http\Controllers;

use App\Models\ApiKey;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Tier-3 user self-service for reseller API keys (Pricing & API page + API v2). */
class ApiKeyController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->tier_level >= 3, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['nullable', 'string', 'in:live,sandbox'],
        ]);

        $isSandbox = ($validated['type'] ?? 'live') === 'sandbox';

        [$key, $plaintext] = ApiKey::issue($request->user(), $validated['name'], $isSandbox);

        $typeLabel = $isSandbox ? 'SANDBOX (ss_test_…)' : 'LIVE (ss_live_…)';

        return back()->with('api.key.once',
            "Key created {$typeLabel} ({$key->key_prefix}) — copy it now, it will NOT be shown again: {$plaintext}");
    }

    public function revoke(Request $request, ApiKey $apiKey): RedirectResponse
    {
        abort_unless($apiKey->user_id === $request->user()->id, 404);

        $apiKey->forceFill(['revoked_at' => now()])->save();

        return back()->with('purchase.success', 'API key '.$apiKey->key_prefix.' revoked.');
    }
}
