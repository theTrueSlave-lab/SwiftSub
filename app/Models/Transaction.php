<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $reference
 * @property string|null $external_reference
 * @property string $service_type deposit|data|airtime|cable|electricity|education
 * @property string $amount
 * @property string $fee
 * @property string $discount
 * @property string $total_debited
 * @property string $status pending|processing|successful|failed|refunded
 * @property array|null $recipient_details
 * @property array|null $vendor_response_payload
 * @property string|null $ip_address
 */
class Transaction extends Model
{
    public const STATUS_PENDING    = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SUCCESSFUL = 'successful';
    public const STATUS_FAILED     = 'failed';
    public const STATUS_REFUNDED   = 'refunded';

    public const SERVICE_DEPOSIT = 'deposit';

    protected $fillable = [
        'user_id',
        'reference',
        'external_reference',
        'idempotency_key',
        'service_type',
        'amount',
        'fee',
        'discount',
        'total_debited',
        'status',
        'recipient_details',
        'vendor_response_payload',
        'ip_address',
        'vendor_cost',
        'selling_price',
        'profit',
        'provider_slug',
        'gateway_fee_amount',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount'                 => 'decimal:2',
            'fee'                    => 'decimal:2',
            'discount'               => 'decimal:2',
            'total_debited'          => 'decimal:2',
            'vendor_cost'            => 'decimal:2',
            'selling_price'          => 'decimal:2',
            'profit'                 => 'decimal:2',
            'gateway_fee_amount'     => 'decimal:2',
            'recipient_details'      => 'array',
            'vendor_response_payload'=> 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeSuccessful(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SUCCESSFUL);
    }

    public function isReversible(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_PROCESSING], true);
    }
}
