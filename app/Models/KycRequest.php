<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $requested_tier
 * @property string $identity_type  BVN|NIN
 * @property string $provider
 * @property string|null $provider_reference
 * @property string $status pending|approved|rejected
 * @property string|null $rejection_reason
 * @property int|null $reviewed_by
 * @property string|null $reviewed_at
 */
class KycRequest extends Model
{
    public const STATUS_PENDING   = 'pending';
    public const STATUS_APPROVED  = 'approved';
    public const STATUS_REJECTED  = 'rejected';

    protected $fillable = [
        'user_id', 'requested_tier', 'identity_type', 'provider',
        'provider_reference', 'status', 'rejection_reason', 'reviewed_by', 'reviewed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
