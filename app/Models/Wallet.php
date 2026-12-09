<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $main_balance
 * @property string $earning_balance
 * @property int $version
 */
class Wallet extends Model
{
    protected $fillable = [
        'user_id',
        'main_balance',
        'earning_balance',
        'version',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'main_balance'    => 'decimal:2',
            'earning_balance' => 'decimal:2',
            'version'         => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    /** Rows are always selected FOR UPDATE during balance mutations. */
    public function scopeForUpdate(Builder $query): Builder
    {
        return $query->lockForUpdate();
    }
}
