<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $phone
 * @property string $password
 * @property string|null $transaction_pin
 * @property int $tier_level
 * @property bool $is_active
 */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, MustVerifyEmailTrait, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'transaction_pin',
        'tier_level',
        'is_active',
        'is_admin',
        'email_verified_at',
        'bvn',
        'nin',
        'bvn_verified_at',
        'nin_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'transaction_pin',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password'        => 'hashed',
            'transaction_pin' => 'hashed',
            'tier_level'      => 'integer',
            'is_active'       => 'boolean',
            'is_admin'        => 'boolean',
            'email_verified_at' => 'datetime',
            'bvn'             => 'encrypted',
            'nin'             => 'encrypted',
            'bvn_verified_at' => 'datetime',
            'nin_verified_at' => 'datetime',
        ];
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function virtualAccounts(): HasMany
    {
        return $this->hasMany(VirtualAccount::class);
    }

    public function primaryVirtualAccount(): HasOne
    {
        return $this->hasOne(VirtualAccount::class)
            ->where('provider', 'paymentpoint')
            ->latest();
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function kycVerifications(): HasMany
    {
        return $this->hasMany(\App\Models\KycVerification::class);
    }

    public function pendingDeposits(): HasMany
    {
        return $this->hasMany(PendingDeposit::class);
    }

    public function webauthnCredentials(): HasMany
    {
        return $this->hasMany(WebAuthnCredential::class);
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(\App\Models\Referral::class, 'referrer_id');
    }

    public function referredBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public function referralEarnings(): HasMany
    {
        return $this->hasMany(\App\Models\ReferralEarning::class, 'user_id');
    }

    public function hasWebAuthn(): bool
    {
        return $this->webauthnCredentials()->exists();
    }

    /** Human tier label, e.g. "TIER 1". */
    public function tierLabel(): string
    {
        return 'TIER '.$this->tier_level;
    }

    /**
     * INVARIANT: a user must ALWAYS have a wallet. Every creation path —
     * registration, seeders, tinker, imports — triggers this hook, so the
     * user dashboard can safely assume $user->wallet exists.
     */
    protected static function booted(): void
    {
        static::created(function (User $user): void {
            Wallet::firstOrCreate(['user_id' => $user->id]);
        });
    }


}
