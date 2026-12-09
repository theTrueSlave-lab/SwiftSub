<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Admin-managed payment gateway credentials.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $base_url
 * @property string|null $api_key      (encrypted)
 * @property string|null $secret_key   (encrypted)
 * @property string|null $webhook_secret (encrypted)
 * @property string|null $business_id
 * @property string|null $bank_codes
 * @property int $priority
 * @property bool $is_active
 * @property bool $is_sandbox
 */
class PaymentGateway extends Model
{
    /** Slugs backed by a REAL driver service (DVA + checkout + webhook). */
    public const DRIVER_SLUGS = ['paymentpoint', 'monnify'];

    protected $fillable = [
        'name', 'slug', 'base_url', 'api_key', 'secret_key', 'webhook_secret',
        'business_id', 'bank_codes', 'priority', 'is_active', 'is_sandbox',
    ];

    protected $hidden = ['api_key', 'secret_key', 'webhook_secret'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            // Secrets are encrypted manually on set (setAttribute below) and
            // decrypted safely on read (accessors above) so raw-written rows
            // can't crash the gateway.
            'priority'       => 'integer',
            'is_active'      => 'boolean',
            'is_sandbox'     => 'boolean',
        ];
    }

    /**
     * Encrypted-column resilience: values written by query-builder (bypassing
     * Eloquent casts) would throw DecryptException on read and take the whole
     * gateway row down. Fall back to the raw stored value in that case.
     */
    private function decryptSafe(string $value): string
    {
        if ($value === '' || $value === null) {
            return '';
        }

        try {
            return (string) \Illuminate\Support\Facades\Crypt::decryptString($value);
        } catch (\Throwable) {
            return $value; // already plaintext (raw-written) — use as-is
        }
    }

    public function setApiKeyAttribute($value): void
    {
        $this->attributes['api_key'] = $value === null || $value === '' ? '' : \Illuminate\Support\Facades\Crypt::encryptString($value);
    }

    public function setSecretKeyAttribute($value): void
    {
        $this->attributes['secret_key'] = $value === null || $value === '' ? '' : \Illuminate\Support\Facades\Crypt::encryptString($value);
    }

    public function setWebhookSecretAttribute($value): void
    {
        $this->attributes['webhook_secret'] = $value === null || $value === '' ? '' : \Illuminate\Support\Facades\Crypt::encryptString($value);
    }

    public function getApiKeyAttribute(): ?string
    {
        return $this->decryptSafe((string) $this->attributes['api_key']);
    }

    public function getSecretKeyAttribute(): ?string
    {
        return $this->decryptSafe((string) $this->attributes['secret_key']);
    }

    public function getWebhookSecretAttribute(): ?string
    {
        return $this->decryptSafe((string) $this->attributes['webhook_secret']);
    }

    /** True when this row can make live calls. */
    public function isLive(): bool
    {
        return $this->is_active
            && ! $this->is_sandbox
            && $this->api_key !== null && $this->api_key !== ''
            && $this->secret_key !== null && $this->secret_key !== '';
    }
}
