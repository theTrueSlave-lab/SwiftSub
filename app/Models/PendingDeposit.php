<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $reference
 * @property string $gateway_slug
 * @property string $expected_amount
 * @property string|null $settled_amount
 * @property string $status pending|completed|expired
 * @property string|null $expires_at
 */
class PendingDeposit extends Model
{
    public const STATUS_PENDING   = 'pending';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_EXPIRED   = 'expired';

    protected $fillable = [
        'user_id',
        'reference',
        'gateway_slug',
        'expected_amount',
        'settled_amount',
        'status',
        'expires_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'expected_amount' => 'decimal:2',
            'settled_amount'  => 'decimal:2',
            'expires_at'      => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
