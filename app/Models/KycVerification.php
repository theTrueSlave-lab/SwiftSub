<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $requested_tier
 * @property string $provider
 * @property string $provider_reference
 * @property string $identity_type
 * @property string $status
 * @property string|null $verified_at
 */
class KycVerification extends Model
{
    protected $fillable = [
        'user_id', 'requested_tier', 'provider', 'provider_reference',
        'identity_type', 'status', 'verified_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
