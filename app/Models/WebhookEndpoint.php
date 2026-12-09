<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Reseller webhook endpoint — receives transaction status pushes.
 *
 * @property int $id
 * @property int $user_id
 * @property string $url
 * @property string $secret
 * @property bool $is_active
 * @property int $consecutive_failures
 * @property string|null $last_failure_at
 * @property string|null $last_success_at
 * @property array|null $events
 */
class WebhookEndpoint extends Model
{
    protected $fillable = [
        'user_id',
        'url',
        'secret',
        'is_active',
        'consecutive_failures',
        'last_failure_at',
        'last_success_at',
        'events',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'consecutive_failures' => 'integer',
            'last_failure_at' => 'datetime',
            'last_success_at' => 'datetime',
            'events' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    public function isFailing(): bool
    {
        return $this->consecutive_failures >= config('swiftsub.webhooks.max_consecutive_failures', 3);
    }

    public function markSuccess(): void
    {
        $this->forceFill([
            'consecutive_failures' => 0,
            'last_success_at' => now(),
        ])->save();
    }

    public function markFailure(): void
    {
        $this->forceFill([
            'consecutive_failures' => $this->consecutive_failures + 1,
            'last_failure_at' => now(),
        ])->save();
    }
}
