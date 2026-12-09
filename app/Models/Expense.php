<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    public const CATEGORY_GATEWAY_FEE = 'gateway_fee';
    public const CATEGORY_HOSTING = 'hosting';
    public const CATEGORY_SMS = 'sms';
    public const CATEGORY_VENDOR_FUNDING = 'vendor_funding';
    public const CATEGORY_OTHER = 'other';

    public const CATEGORIES = [
        self::CATEGORY_GATEWAY_FEE => 'Gateway Fee',
        self::CATEGORY_HOSTING => 'Hosting',
        self::CATEGORY_SMS => 'SMS',
        self::CATEGORY_VENDOR_FUNDING => 'Vendor Funding',
        self::CATEGORY_OTHER => 'Other',
    ];

    protected $fillable = [
        'category',
        'amount',
        'provider',
        'reference',
        'transaction_id',
        'user_id',
        'note',
        'meta',
        'expense_date',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'meta' => 'array',
            'expense_date' => 'date',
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
