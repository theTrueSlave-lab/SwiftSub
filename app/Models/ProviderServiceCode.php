<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pivot mapping an internal Service/plan to a vendor ApiProvider code.
 *
 * @property int $id
 * @property int $service_id
 * @property int $api_provider_id
 * @property string $provider_plan_code
 * @property string|null $provider_service_id
 * @property bool $is_active
 */
class ProviderServiceCode extends Model
{
    protected $fillable = [
        'service_id',
        'api_provider_id',
        'provider_plan_code',
        'provider_service_id',
        'vendor_cost',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'vendor_cost' => 'decimal:2',
            'is_active'   => 'boolean',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function apiProvider(): BelongsTo
    {
        return $this->belongsTo(ApiProvider::class);
    }
}
