<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Log of outgoing webhook delivery attempts.
 *
 * @property int $id
 * @property int $webhook_endpoint_id
 * @property int|null $transaction_id
 * @property string $event
 * @property array $payload
 * @property int|null $response_status
 * @property string|null $response_body
 * @property int $attempts
 * @property string $status pending|delivered|failed|retrying
 */
class WebhookDelivery extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_FAILED = 'failed';
    public const STATUS_RETRYING = 'retrying';

    protected $fillable = [
        'webhook_endpoint_id',
        'transaction_id',
        'event',
        'payload',
        'response_status',
        'response_body',
        'attempts',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'response_status' => 'integer',
            'attempts' => 'integer',
        ];
    }

    public function endpoint(): BelongsTo
    {
        return $this->belongsTo(WebhookEndpoint::class, 'webhook_endpoint_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
