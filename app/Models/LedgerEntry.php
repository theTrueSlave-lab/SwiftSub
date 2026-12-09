<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable double-entry ledger record — finance tracking enhanced.
 *
 * @property int $id
 * @property int $wallet_id
 * @property int $user_id
 * @property string $type  debit|credit
 * @property string $category funding|purchase|refund|commission|adjustment
 * @property string $amount
 * @property string $balance_before
 * @property string $balance_after
 * @property string $reference unique
 * @property int|null $transaction_id
 * @property string|null $provider vendor slug or gateway slug
 * @property array|null $meta
 * @property string|null $description
 */
class LedgerEntry extends Model
{
    public const TYPE_DEBIT  = 'debit';
    public const TYPE_CREDIT = 'credit';

    public const CATEGORY_FUNDING    = 'funding';
    public const CATEGORY_PURCHASE   = 'purchase';
    public const CATEGORY_REFUND     = 'refund';
    public const CATEGORY_COMMISSION = 'commission';
    public const CATEGORY_ADJUSTMENT = 'adjustment';

    public const CATEGORIES = [
        self::CATEGORY_FUNDING,
        self::CATEGORY_PURCHASE,
        self::CATEGORY_REFUND,
        self::CATEGORY_COMMISSION,
        self::CATEGORY_ADJUSTMENT,
    ];

    protected $fillable = [
        'wallet_id',
        'user_id',
        'reference',
        'type',
        'category',
        'amount',
        'balance_before',
        'balance_after',
        'description',
        'transaction_id',
        'provider',
        'meta',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount'         => 'decimal:2',
            'balance_before' => 'decimal:2',
            'balance_after'  => 'decimal:2',
            'meta'           => 'array',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /** Ledger entries are append-only: updates/deletes are blocked at the model layer. */
    protected static function booted(): void
    {
        static::updating(function (): never {
            abort(500, 'Ledger entries are immutable.');
        });

        static::deleting(function (): never {
            abort(500, 'Ledger entries are immutable.');
        });
    }

    public function scopeCredits($query)
    {
        return $query->where('type', self::TYPE_CREDIT);
    }

    public function scopeDebits($query)
    {
        return $query->where('type', self::TYPE_DEBIT);
    }

    public function scopeCategory($query, string $category)
    {
        return $query->where('category', $category);
    }
}
