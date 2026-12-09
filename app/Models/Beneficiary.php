<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A saved recipient ("Mum" → 0803…, "Home meter" → 4532…).
 *
 * @property int $id
 * @property int $user_id
 * @property string $category data|airtime|cable|electricity
 * @property string $label
 * @property string $value
 * @property string|null $network_or_provider
 */
class Beneficiary extends Model
{
    public const MAX_PER_CATEGORY = 20;

    public const CATEGORIES = ['data', 'airtime', 'cable', 'electricity'];

    protected $fillable = [
        'user_id', 'category', 'label', 'value', 'network_or_provider',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** True when the user already has MAX_PER_CATEGORY saved for a category. */
    public static function categoryFull(User $user, string $category): bool
    {
        return self::where('user_id', $user->id)
            ->where('category', $category)
            ->count() >= self::MAX_PER_CATEGORY;
    }
}
