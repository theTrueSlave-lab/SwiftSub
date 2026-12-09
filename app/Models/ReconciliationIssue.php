<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReconciliationIssue extends Model
{
    public const TYPE_PAID_NOT_CREDITED = 'paid_not_credited';
    public const TYPE_DEBITED_VENDOR_FAILED = 'debited_vendor_failed';
    public const TYPE_NEGATIVE_BALANCE = 'negative_balance';
    public const TYPE_LARGE_REFUND = 'large_refund';
    public const TYPE_PROFIT_MISMATCH = 'profit_mismatch';
    public const TYPE_FAILED_SPIKE = 'failed_spike';

    protected $fillable = [
        'type',
        'reference',
        'transaction_id',
        'user_id',
        'amount',
        'provider',
        'description',
        'meta',
        'status',
        'resolved_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'meta' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }
}
