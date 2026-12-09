<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * In-app broadcast notification, targeted by audience and time window.
 * Rendered on page load / dropdown only — no push, no websockets.
 */
class Notification extends Model
{
    public const TYPE_INFO = 'info';
    public const TYPE_SUCCESS = 'success';
    public const TYPE_WARNING = 'warning';
    public const TYPE_URGENT = 'urgent';

    public const TYPES = [
        self::TYPE_INFO,
        self::TYPE_SUCCESS,
        self::TYPE_WARNING,
        self::TYPE_URGENT,
    ];

    public const AUDIENCE_ALL = 'all';
    public const AUDIENCE_TIER_1 = 'tier_1';
    public const AUDIENCE_TIER_2 = 'tier_2';
    public const AUDIENCE_TIER_3 = 'tier_3';
    public const AUDIENCE_SPECIFIC_USER = 'specific_user';

    public const AUDIENCES = [
        self::AUDIENCE_ALL,
        self::AUDIENCE_TIER_1,
        self::AUDIENCE_TIER_2,
        self::AUDIENCE_TIER_3,
        self::AUDIENCE_SPECIFIC_USER,
    ];

    protected $fillable = [
        'title',
        'body',
        'type',
        'audience',
        'target_user_id',
        'is_active',
        'starts_at',
        'expires_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /* ── Relationships ─────────────────────────────────────────── */

    public function reads(): HasMany
    {
        return $this->hasMany(NotificationRead::class);
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /* ── Scopes ────────────────────────────────────────────────── */

    /** Live right now: active, started, not expired. */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where('starts_at', '<=', now())
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** Only notifications the given user is allowed to see. */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->where('audience', self::AUDIENCE_ALL)
                ->orWhere('audience', 'tier_' . $user->tier_level)
                ->orWhere(fn (Builder $w) => $w
                    ->where('audience', self::AUDIENCE_SPECIFIC_USER)
                    ->where('target_user_id', $user->id));
        });
    }
}
