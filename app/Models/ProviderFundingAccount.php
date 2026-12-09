<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderFundingAccount extends Model
{
    protected $fillable = [
        'api_provider_id',
        'account_number',
        'bank_code',
        'account_name',
        'bank_name',
        'auto_fund_amount',
        'min_balance_threshold',
        'is_active',
        'auto_fund_enabled',
        'last_funded_at',
        'last_funded_amount',
        'last_transfer_reference',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'auto_fund_amount' => 'decimal:2',
            'min_balance_threshold' => 'decimal:2',
            'last_funded_amount' => 'decimal:2',
            'is_active' => 'boolean',
            'auto_fund_enabled' => 'boolean',
            'last_funded_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function apiProvider(): BelongsTo
    {
        return $this->belongsTo(ApiProvider::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(ApiProvider::class, 'api_provider_id');
    }
}
