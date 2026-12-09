<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $base_url
 * @property string $api_key     (encrypted)
 * @property string $secret_key  (encrypted)
 * @property string|null $access_code (encrypted)
 * @property int $priority
 * @property bool $is_active
 */
class ApiProvider extends Model
{
    /** Original /purchase contract — Authorization: Bearer + X-Secret-Key. */
    public const DRIVER_GENERIC  = 'generic';

    /** Alrahuz Data (alrahuzdata.com.ng) — Authorization: Token {api_key}. */
    public const DRIVER_ALRAHUZ  = 'alrahuz';

    /** Maskawa Sub (maskawasubapi.com) — same Token-based contract as Alrahuz. */
    public const DRIVER_MASKAWA  = 'maskawa';

    /** OpenDataSub (opendatasub.com) — same Token-based contract as Alrahuz
     *  (data /data/, airtime /topup/; also hosts the NECO/NABTEB e-pin boards). */
    public const DRIVER_OPENDATASUB = 'opendatasub';

    /** Bilaldasub (bilalsadasub.com/api) — its own wire contract (data/cable/exam). */
    public const DRIVER_BILALDASUB = 'bilaldasub';

    /** Afrisub (afrisub.com.ng/api) — Authorization: Token header; airtime + data + cable + electricity. */
    public const DRIVER_AFRISUB = 'afrisub';

    /**
     * Token-based VTU drivers — identical wire contracts (Authorization: Token,
     * POST /data/, POST /topup/, GET /user/), differing only in base_url/token
     * (plus Maskawa's OPTIONAL, UNCONFIRMED payment_medium field on /data/).
     */
    public const TOKEN_VTU_DRIVERS = [self::DRIVER_ALRAHUZ, self::DRIVER_MASKAWA, self::DRIVER_OPENDATASUB];

    public const DRIVERS = [
        self::DRIVER_GENERIC => 'Generic (/purchase contract)',
        self::DRIVER_ALRAHUZ => 'Alrahuz Data (data/airtime only)',
        self::DRIVER_MASKAWA => 'Maskawa Sub (data/airtime only)',
        self::DRIVER_OPENDATASUB => 'OpenDataSub (data/airtime/e-pins)',
        self::DRIVER_BILALDASUB => 'Bilaldasub (data/cable/exam)',
        self::DRIVER_AFRISUB => 'Afrisub (airtime/data/cable/electricity)',
    ];

    /** Nigerian networks that need a vendor-specific numeric network_id. */
    public const NETWORKS = ['MTN', 'GLO', 'AIRTEL', '9MOBILE'];

    protected $fillable = [
        'name',
        'slug',
        'driver',  // generic | alrahuz | maskawa | bilaldasub
        'base_url',
        'api_key',
        'secret_key',
        'access_code',
        'priority',
        'is_active',
        'is_sandbox',
        'wallet_balance',
        'wallet_balance_updated_at',
        'last_api_response',
        'meta',
    ];

    protected $hidden = ['api_key', 'secret_key', 'access_code'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'priority'    => 'integer',
            'is_active'   => 'boolean',
            'is_sandbox'  => 'boolean',
            'meta'        => 'array',
            'wallet_balance' => 'decimal:2',
            'wallet_balance_updated_at' => 'datetime',
            'last_api_response' => 'array',
        ];
    }

    /**
     * Safe decrypt - if MAC invalid (key changed), return empty so admin can re-enter
     */
    private function decryptSafe($value): string
    {
        if (empty($value)) return '';
        try {
            return \Illuminate\Support\Facades\Crypt::decryptString($value);
        } catch (\Throwable $e) {
            try {
                // Try legacy decrypt (for older Laravel versions)
                return \Illuminate\Support\Facades\Crypt::decrypt($value);
            } catch (\Throwable $e2) {
                return ''; // Key changed - return empty so edit page doesn't crash
            }
        }
    }

    public function getApiKeyAttribute(): string
    {
        return $this->decryptSafe($this->attributes['api_key'] ?? '');
    }

    public function getSecretKeyAttribute(): string
    {
        return $this->decryptSafe($this->attributes['secret_key'] ?? '');
    }

    public function getAccessCodeAttribute(): string
    {
        return $this->decryptSafe($this->attributes['access_code'] ?? '');
    }

    public function setApiKeyAttribute($value): void
    {
        $this->attributes['api_key'] = empty($value) ? '' : \Illuminate\Support\Facades\Crypt::encryptString($value);
    }

    public function setSecretKeyAttribute($value): void
    {
        $this->attributes['secret_key'] = empty($value) ? '' : \Illuminate\Support\Facades\Crypt::encryptString($value);
    }

    public function setAccessCodeAttribute($value): void
    {
        $this->attributes['access_code'] = empty($value) ? '' : \Illuminate\Support\Facades\Crypt::encryptString($value);
    }

    /**
     * Vendor-specific numeric network ids (Alrahuz), stored in meta:
     *   {"network_ids": {"MTN": "1", "GLO": "2", ...}}
     *
     * @return array<string, string>  e.g. ['MTN' => '1', ...] — [] when unset
     */
    public function networkIds(): array
    {
        $ids = $this->meta['network_ids'] ?? [];

        return is_array($ids) ? array_map('strval', $ids) : [];
    }

    /** Numeric network_id for a network name, or null when not configured. */
    public function networkId(string $network): ?string
    {
        return $this->networkIds()[strtoupper(trim($network))] ?? null;
    }

    /** True when this provider uses the shared Token-based VTU contract. */
    public function isTokenVtuDriver(): bool
    {
        return in_array($this->driver, self::TOKEN_VTU_DRIVERS, true);
    }

    /**
     * OPTIONAL / UNCONFIRMED (Maskawa Sub only): their example /data/ body
     * includes "payment_medium" with a truncated explanatory note — it is
     * unknown whether it is required, what values it accepts, or what happens
     * when omitted. Stored in meta.payment_medium ONLY when the admin sets it;
     * the request builder omits the key entirely while unset (never null /
     * guessed defaults). Confirm with Maskawa's full docs or support before
     * relying on it — data purchases may fail against Maskawa if it is in
     * fact required.
     */
    public function paymentMedium(): ?string
    {
        // Guard: only Maskawa may ever carry this field — even if stray meta
        // data lands on an Alrahuz row, it is ignored on the wire.
        if ($this->driver !== self::DRIVER_MASKAWA) {
            return null;
        }

        $medium = isset($this->meta['payment_medium']) ? trim((string) $this->meta['payment_medium']) : '';

        return $medium !== '' ? $medium : null;
    }

    /**
     * Provider-level markup % for selling price (stored in meta.markup_percent)
     * e.g. 10 = cost + 10%, 15 = cost + 15%
     */
    public function markupPercent(): ?float
    {
        $v = $this->meta['markup_percent'] ?? null;
        return $v === null || $v === '' ? null : (float) $v;
    }

    public function markupBase(): string
    {
        return $this->meta['markup_base'] ?? 'vendor_cost'; // vendor_cost | cost_price
    }

    public function markupRound(): string
    {
        return $this->meta['markup_round'] ?? 'none'; // none | 5 | 10
    }

    public function autoUpdateCost(): bool
    {
        return (bool) ($this->meta['auto_update_cost'] ?? true); // default true
    }

    public function autoApplyMarkupOnCostChange(): bool
    {
        return (bool) ($this->meta['auto_apply_markup_on_cost_change'] ?? false);
    }

    public function serviceCodes(): HasMany
    {
        return $this->hasMany(ProviderServiceCode::class);
    }
}
