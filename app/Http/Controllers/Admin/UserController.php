<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly WalletService $wallets) {}

    public function index(Request $request): View
    {
        $users = User::query()
            ->withCount('transactions')
            ->when($request->input('q'), function ($q, $term) {
                $q->where(fn ($w) => $w
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%"));
            })
            ->when($request->input('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($request->input('status') === 'active', fn ($q) => $q->where('is_active', true))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users]);
    }

    public function show(User $user): View
    {
        return view('admin.users.show', [
            'user'         => $user->load('wallet'),
            'account'      => $user->primaryVirtualAccount()->first(),
            'transactions' => Transaction::where('user_id', $user->id)->latest()->limit(20)->get(),
            'ledger'       => $user->wallet?->ledgerEntries()->latest()->limit(15)->get() ?? collect(),
        ]);
    }

    /** Credit / debit a user's main wallet with an audited ledger entry. */
    public function adjustWallet(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'direction' => ['required', 'in:credit,debit'],
            'amount'    => ['required', 'numeric', 'min:1'],
            'reason'    => ['required', 'string', 'max:190'],
        ]);

        try {
            $entry = $this->wallets->adminAdjust(
                user:      $user,
                amount:    (float) $validated['amount'],
                direction: $validated['direction'],
                reason:    $validated['reason'],
                admin:     $request->user(),
            );

            return back()->with('admin.success',
                sprintf('Wallet %s of ₦%s recorded. New balance: ₦%s.',
                    $validated['direction'],
                    number_format((float) $validated['amount'], 2),
                    $user->wallet->fresh()->main_balance,
                ));
        } catch (\App\Exceptions\InsufficientFundsException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $user->forceFill(['is_active' => ! $user->is_active])->save();

        return back()->with('admin.success', 'User '.($user->is_active ? 'activated' : 'deactivated').'.');
    }

    public function setTier(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate(['tier' => ['required', 'integer', 'between:1,3']]);
        $user->forceFill(['tier_level' => $validated['tier']])->save();

        return back()->with('admin.success', "User tier set to {$validated['tier']}.");
    }

    /**
     * Support tool: instantly clear a user's PIN lockout + attempt counter
     * (e.g. after verifying the customer over WhatsApp).
     */
    public function unlockPin(Request $request, User $user): RedirectResponse
    {
        Cache::forget("pin.attempts.{$user->id}");
        Cache::forget("pin.locked.{$user->id}");

        return back()->with('admin.success', "PIN lockout cleared for {$user->email}.");
    }

    /** Admin-triggered reset of a user's transaction PIN. */
    public function resetPin(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate(['transaction_pin' => ['required', 'digits:4', 'confirmed']]);
        $user->forceFill(['transaction_pin' => $validated['transaction_pin']])->save();

        return back()->with('admin.success', 'Transaction PIN reset.');
    }

    /**
     * Re-send the email-verification mail to a user (support rescue for
     * "I never got my verification email" — e.g. after a mail outage or a
     * mailer misconfiguration that has since been fixed).
     */
    public function resendVerification(Request $request, User $user): RedirectResponse
    {
        if ($user->hasVerifiedEmail()) {
            return back()->with('admin.error', "{$user->email} is already verified — nothing to send.");
        }

        try {
            $user->sendEmailVerificationNotification();

            return back()->with('admin.success', "Verification email re-sent to {$user->email}.");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Verification email (admin resend) failed: '.$e->getMessage());

            return back()->with('admin.error', 'Could not send the email: '.mb_substr($e->getMessage(), 0, 180).' — run <code>php artisan swiftsub:mail-check</code> on the terminal for the full diagnosis.');
        }
    }
}
