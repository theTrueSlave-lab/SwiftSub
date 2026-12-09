<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $provider
 * @property string $account_number
 * @property string $account_name
 * @property string $bank_name
 * @property string|null $bank_code
 * @property array|null $raw_response
 */
class VirtualAccount extends Model
{
    protected $fillable = [
        'user_id',
        'provider',
        'account_number',
        'account_name',
        'bank_name',
        'bank_code',
        'raw_response',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'raw_response' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
