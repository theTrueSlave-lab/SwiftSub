<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Inbound reseller API key.
 *
 * The full key (ss_live_… or ss_test_…) is shown ONCE at creation; only its
 * sha256 hash is stored. key_prefix is kept for "which key was this?" visibility.
 *
 * API v2: supports sandbox keys (ss_test_…) that trigger SandboxSimulator
 * instead of real VendorRouterService, so developers can test webhook handling
 * without spending real provider balance.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $key_hash
 * @property string $key_prefix
 * @property bool $is_sandbox
 * @property string|null $last_used_at
 * @property string|null $revoked_at
 */
class ApiKey extends Model
{
    protected $fillable = ['user_id', 'name', 'key_hash', 'key_prefix', 'is_sandbox', 'last_used_at', 'revoked_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_sandbox'   => 'boolean',
            'last_used_at' => 'datetime',
            'revoked_at'   => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function webhookEndpoints(): HasMany
    {
        return $this->hasMany(WebhookEndpoint::class, 'user_id', 'user_id');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isSandbox(): bool
    {
        return (bool) $this->is_sandbox;
    }

    /**
     * Create a key for a user. Returns [ApiKey, plaintext] — the plaintext
     * is never persisted and must be displayed exactly once.
     *
     * @param bool $sandbox When true, generates ss_test_… key for sandbox mode
     * @return array{0: self, 1: string}
     */
    public static function issue(User $user, string $name, bool $sandbox = false): array
    {
        $prefix = $sandbox ? 'ss_test_' : 'ss_live_';
        $plaintext = $prefix.Str::random(40);

        $key = self::create([
            'user_id'    => $user->id,
            'name'       => $name,
            'key_hash'   => hash('sha256', $plaintext),
            'key_prefix' => substr($plaintext, 0, 14).'…',
            'is_sandbox' => $sandbox,
        ]);

        return [$key, $plaintext];
    }

    /** Look up an active key by plaintext (supports both live and test). */
    public static function findActive(?string $plaintext): ?self
    {
        if (! $plaintext || (!str_starts_with($plaintext, 'ss_live_') && !str_starts_with($plaintext, 'ss_test_'))) {
            return null;
        }

        return self::where('key_hash', hash('sha256', $plaintext))
            ->whereNull('revoked_at')
            ->first();
    }

    /**
     * Scope for sandbox keys.
     */
    public function scopeSandbox($query)
    {
        return $query->where('is_sandbox', true);
    }

    public function scopeLive($query)
    {
        return $query->where('is_sandbox', false);
    }
}
