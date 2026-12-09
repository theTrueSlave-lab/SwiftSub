<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Internal product catalogue entry (data bundle, airtime profile, cable
 * package, electricity disco, education exam pin).
 *
 * @property int $id
 * @property string $category  data|airtime|cable|electricity|education
 * @property string $network_or_provider
 * @property string|null $type_or_subcategory
 * @property string $name
 * @property string|null $plan_code
 * @property string|null $face_value
 * @property string $face_value_unit
 * @property string $cost_price
 * @property string $selling_price
 * @property string $status active|inactive
 */
class Service extends Model
{
    public const CATEGORY_DATA        = 'data';
    public const CATEGORY_AIRTIME     = 'airtime';
    public const CATEGORY_CABLE       = 'cable';
    public const CATEGORY_ELECTRICITY = 'electricity';
    public const CATEGORY_EDUCATION   = 'education';

    protected $fillable = [
        'category',
        'network_or_provider',
        'type_or_subcategory',
        'name',
        'plan_code',
        'face_value',
        'face_value_unit',
        'cost_price',
        'selling_price',
        'status',
        'is_social',
        'social_type',
        'social_label',
        'social_badge',
        'social_description',
        'description',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'face_value'     => 'decimal:2',
            'cost_price'     => 'decimal:2',
            'selling_price'  => 'decimal:2',
            'is_social'      => 'boolean',
        ];
    }

    public function scopeSocial(Builder $query): Builder
    {
        return $query->where('is_social', true);
    }

    public function scopeNotSocial(Builder $query): Builder
    {
        return $query->where('is_social', false);
    }

    public function providerCodes(): HasMany
    {
        return $this->hasMany(ProviderServiceCode::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }
}
