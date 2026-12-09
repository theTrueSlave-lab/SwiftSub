<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Referral extends Model
{
    protected $fillable = [
        'referrer_id',
        'referred_id',
        'referral_code',
        'signup_bonus_credited',
        'signup_bonus_credited_at',
        'monthly_bonus_credited',
        'monthly_bonus_credited_at',
        'total_funded_first_30_days',
        'monthly_bonus_amount',
        'eligible_for_monthly_at',
    ];

    protected function casts(): array
    {
        return [
            'signup_bonus_credited' => 'boolean',
            'monthly_bonus_credited' => 'boolean',
            'signup_bonus_credited_at' => 'datetime',
            'monthly_bonus_credited_at' => 'datetime',
            'eligible_for_monthly_at' => 'datetime',
            'total_funded_first_30_days' => 'decimal:2',
            'monthly_bonus_amount' => 'decimal:2',
        ];
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function referred(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_id');
    }
}
