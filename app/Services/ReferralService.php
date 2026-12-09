<?php
namespace App\Services;

use App\Models\LedgerEntry;
use App\Models\Referral;
use App\Models\ReferralEarning;
use App\Models\User;
use App\Services\Finance\LedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ReferralService
{
    public const SIGNUP_BONUS = 90; // N90
    public const MONTHLY_PERCENT = 5; // 5%
    public const MIN_FUND_FOR_BONUS = 100; // Min funding to trigger bonus

    public function __construct(private readonly LedgerService $ledger) {}

    /**
     * Generate unique referral code for user
     */
    public function generateCode(User $user): string
    {
        if ($user->referral_code) {
            return $user->referral_code;
        }

        $base = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $user->name), 0, 3));
        if (strlen($base) < 3) $base = 'REF';
        $code = $base . $user->id . strtoupper(Str::random(3));
        $code = substr(preg_replace('/[^A-Z0-9]/', '', $code), 0, 12);

        // Ensure unique
        while (User::where('referral_code', $code)->exists()) {
            $code = strtoupper(Str::random(8));
        }

        $user->update(['referral_code' => $code]);
        return $code;
    }

    /**
     * Handle referral during registration
     */
    public function handleReferralRegistration(User $newUser, ?string $referralCode): ?Referral
    {
        if (!$referralCode) return null;

        $referralCode = strtoupper(trim($referralCode));
        $referrer = User::where('referral_code', $referralCode)->first();

        if (!$referrer) {
            Log::info("Referral code not found: {$referralCode}");
            return null;
        }

        if ($referrer->id === $newUser->id) {
            Log::warning("User tried to refer themselves: {$newUser->id}");
            return null;
        }

        // Set referred_by on new user
        $newUser->update(['referred_by' => $referrer->id]);

        // Create referral record
        $referral = Referral::create([
            'referrer_id' => $referrer->id,
            'referred_id' => $newUser->id,
            'referral_code' => $referralCode,
            'eligible_for_monthly_at' => now()->addDays(30),
        ]);

        Log::info("Referral created: {$referrer->id} -> {$newUser->id} code {$referralCode}");

        return $referral;
    }

    /**
     * Credit N90 signup bonus when referred user funds first time
     * Called from PaymentPoint/Monnify webhooks after successful funding
     */
    public function creditSignupBonusIfEligible(User $referredUser, float $fundedAmount): ?ReferralEarning
    {
        if ($fundedAmount < self::MIN_FUND_FOR_BONUS) {
            return null;
        }

        if (!$referredUser->referred_by) {
            return null;
        }

        // Check if already funded before (first_funded_at)
        if ($referredUser->first_funded_at) {
            return null; // Already funded before, not first time
        }

        $referral = Referral::where('referred_id', $referredUser->id)->first();
        if (!$referral || $referral->signup_bonus_credited) {
            return null;
        }

        $referrer = $referral->referrer;
        if (!$referrer) return null;

        return DB::transaction(function () use ($referral, $referrer, $referredUser) {
            // Lock referral row
            $referral = Referral::where('id', $referral->id)->lockForUpdate()->first();
            if ($referral->signup_bonus_credited) {
                return null;
            }

            $reference = 'REF-SIGNUP-'.$referral->id.'-'.strtoupper(Str::random(6));

            // Credit referrer wallet N90
            $result = $this->ledger->credit(
                user: $referrer,
                reference: $reference,
                amount: self::SIGNUP_BONUS,
                category: LedgerEntry::CATEGORY_COMMISSION,
                description: "Referral bonus: {$referredUser->name} funded wallet",
                provider: 'referral',
                meta: [
                    'type' => 'signup_bonus',
                    'referred_id' => $referredUser->id,
                    'referred_name' => $referredUser->name,
                    'referral_id' => $referral->id,
                ]
            );

            if ($result['duplicate']) {
                return null;
            }

            // Create earning record
            $earning = ReferralEarning::create([
                'user_id' => $referrer->id,
                'referred_id' => $referredUser->id,
                'referral_id' => $referral->id,
                'type' => 'signup_bonus',
                'amount' => self::SIGNUP_BONUS,
                'description' => "₦90 bonus for referring {$referredUser->name}",
                'reference' => $reference,
                'meta' => ['funded_amount' => $referredUser->fresh()->wallet->main_balance ?? 0],
            ]);

            // Update referral
            $referral->update([
                'signup_bonus_credited' => true,
                'signup_bonus_credited_at' => now(),
            ]);

            // Mark referred user as funded
            $referredUser->update(['first_funded_at' => now()]);

            Log::info("Referral signup bonus credited: {$referrer->id} got N90 for {$referredUser->id}");

            return $earning;
        });
    }

    /**
     * Process monthly 5% volume bonus - run via cron daily
     * Credits 5% of total funded in first 30 days, once after 30 days
     */
    public function processMonthlyBonuses(int $limit = 100): array
    {
        $result = ['processed' => 0, 'failed' => 0, 'total_amount' => 0];

        $dueReferrals = Referral::where('monthly_bonus_credited', false)
            ->where('signup_bonus_credited', true)
            ->where('eligible_for_monthly_at', '<=', now())
            ->limit($limit)
            ->get();

        foreach ($dueReferrals as $referral) {
            try {
                $amount = $this->creditMonthlyBonus($referral);
                if ($amount) {
                    $result['processed']++;
                    $result['total_amount'] += $amount;
                }
            } catch (\Throwable $e) {
                Log::error("Monthly bonus failed for referral {$referral->id}: ".$e->getMessage());
                $result['failed']++;
            }
        }

        return $result;
    }

    public function creditMonthlyBonus(Referral $referral): ?float
    {
        return DB::transaction(function () use ($referral) {
            $referral = Referral::where('id', $referral->id)->lockForUpdate()->first();
            if ($referral->monthly_bonus_credited) {
                return null;
            }

            $referredUser = $referral->referred;
            if (!$referredUser) return null;

            // Calculate total funded in first 30 days from referral creation
            $start = $referral->created_at;
            $end = $start->copy()->addDays(30);

            $totalFunded = \App\Models\LedgerEntry::where('user_id', $referredUser->id)
                ->where('type', LedgerEntry::TYPE_CREDIT)
                ->where('category', LedgerEntry::CATEGORY_FUNDING)
                ->whereBetween('created_at', [$start, $end])
                ->sum('amount');

            $totalFunded = (float) $totalFunded;

            if ($totalFunded <= 0) {
                // No funding, mark as processed with 0
                $referral->update([
                    'monthly_bonus_credited' => true,
                    'monthly_bonus_credited_at' => now(),
                    'total_funded_first_30_days' => 0,
                    'monthly_bonus_amount' => 0,
                ]);
                return 0;
            }

            $bonus = round($totalFunded * (self::MONTHLY_PERCENT / 100), 2);

            if ($bonus <= 0) {
                $referral->update([
                    'monthly_bonus_credited' => true,
                    'monthly_bonus_credited_at' => now(),
                    'total_funded_first_30_days' => $totalFunded,
                    'monthly_bonus_amount' => 0,
                ]);
                return 0;
            }

            $referrer = $referral->referrer;
            $reference = 'REF-MONTHLY-'.$referral->id.'-'.strtoupper(Str::random(6));

            $result = $this->ledger->credit(
                user: $referrer,
                reference: $reference,
                amount: $bonus,
                category: LedgerEntry::CATEGORY_COMMISSION,
                description: "5% monthly bonus: {$referredUser->name} funded ₦{$totalFunded} in 30 days",
                provider: 'referral',
                meta: [
                    'type' => 'monthly_volume',
                    'referred_id' => $referredUser->id,
                    'referred_name' => $referredUser->name,
                    'referral_id' => $referral->id,
                    'total_funded' => $totalFunded,
                    'percent' => self::MONTHLY_PERCENT,
                ]
            );

            if ($result['duplicate']) {
                return null;
            }

            ReferralEarning::create([
                'user_id' => $referrer->id,
                'referred_id' => $referredUser->id,
                'referral_id' => $referral->id,
                'type' => 'monthly_volume',
                'amount' => $bonus,
                'description' => "5% of ₦{$totalFunded} funded by {$referredUser->name} in first 30 days",
                'reference' => $reference,
                'meta' => ['total_funded' => $totalFunded, 'percent' => self::MONTHLY_PERCENT],
            ]);

            $referral->update([
                'monthly_bonus_credited' => true,
                'monthly_bonus_credited_at' => now(),
                'total_funded_first_30_days' => $totalFunded,
                'monthly_bonus_amount' => $bonus,
            ]);

            Log::info("Referral monthly bonus credited: {$referrer->id} got ₦{$bonus} (5% of ₦{$totalFunded}) for {$referredUser->id}");

            return $bonus;
        });
    }

    /**
     * Get referral stats for user
     */
    public function getStats(User $user): array
    {
        $referrals = Referral::where('referrer_id', $user->id)->with('referred')->get();
        $earnings = ReferralEarning::where('user_id', $user->id)->get();

        // Ensure user has referral code
        $code = $user->referral_code;
        if (!$code) {
            $code = $this->generateCode($user);
            $user->refresh();
        }

        return [
            'referral_code' => $code,
            'referral_link' => route('register').'?ref='.$code,
            'total_referred' => $referrals->count(),
            'total_earnings' => $earnings->sum('amount'),
            'signup_earnings' => $earnings->where('type','signup_bonus')->sum('amount'),
            'monthly_earnings' => $earnings->where('type','monthly_volume')->sum('amount'),
            'pending_monthly' => $referrals->where('monthly_bonus_credited', false)->where('signup_bonus_credited', true)->count(),
            'referrals' => $referrals,
            'earnings' => $earnings->sortByDesc('created_at')->take(20),
        ];
    }
}
