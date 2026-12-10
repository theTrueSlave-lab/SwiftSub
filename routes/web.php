<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PagesController;
use App\Http\Controllers\PaymentPointWebhookController;
use App\Http\Controllers\Services\AirtimeController;
use App\Http\Controllers\Services\CableController;
use App\Http\Controllers\Services\DataController;
use App\Http\Controllers\Services\EducationController;
use App\Http\Controllers\Services\ElectricityController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SwiftSub Web Routes
|--------------------------------------------------------------------------
*/

//  Public landing page + SEO (Priority 1) 
Route::get('/', [\App\Http\Controllers\LandingController::class, 'index'])->name('landing');
Route::get('/sitemap.xml', [\App\Http\Controllers\LandingController::class, 'sitemap'])->name('sitemap');
Route::get('/api-docs', fn () => view('api-docs.index'))->name('api-docs');
Route::get('/robots.txt', function () {
    $content = "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /wallet/\nDisallow: /transactions/\nSitemap: ".url('/sitemap.xml')."\n";
    return response($content)->header('Content-Type', 'text/plain');
})->name('robots');

Route::get('/download/SwiftSub.apk', function () {
    $path = public_path('download/SwiftSub.apk');
    if (file_exists($path)) {
        return response()->download($path, 'SwiftSub.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }
    // Fallback: if APK not yet built, serve PWA install page
    return response()->view('pages.download-apk', [], 200);
})->name('download.apk');

//  Payment-gateway webhooks (CSRF-exempt, HMAC-verified) 
Route::post('/webhook/paymentpoint', PaymentPointWebhookController::class)
    ->name('webhook.paymentpoint');

Route::post('/webhook/monnify', \App\Http\Controllers\MonnifyWebhookController::class)
    ->name('webhook.monnify');

//  Guest: authentication + WebAuthn fingerprint 
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->middleware('nocache')->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('login.throttle')
        ->name('login.attempt');

    Route::get('/register', [AuthController::class, 'showRegister'])->middleware('nocache')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.attempt');

    // WebAuthn fingerprint login (no auth needed, uses credentialId)
    Route::post('/webauthn/login/options', [\App\Http\Controllers\WebAuthnController::class, 'loginOptions'])->middleware('throttle:10,1')->name('webauthn.login.options');
    Route::post('/webauthn/login/verify', [\App\Http\Controllers\WebAuthnController::class, 'loginVerify'])->middleware('throttle:10,1')->name('webauthn.login.verify');
});

//  Password reset (manual, throttled like verification.send) 
Route::middleware('guest')->group(function (): void {
    Route::get('/forgot-password', [\App\Http\Controllers\Auth\PasswordResetController::class, 'request'])
        ->middleware('nocache')->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\Auth\PasswordResetController::class, 'email'])
        ->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\Auth\PasswordResetController::class, 'reset'])
        ->middleware('nocache')->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\Auth\PasswordResetController::class, 'update'])
        ->middleware('throttle:6,1')->name('password.update');
});

//  Email verification (Laravel 13: no Auth::routes() - manual trio) 
Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/email/verify', [\App\Http\Controllers\Auth\EmailVerificationController::class, 'notice'])
        ->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', [\App\Http\Controllers\Auth\EmailVerificationController::class, 'verify'])
        ->middleware('signed')
        ->name('verification.verify');

    Route::post('/email/verification-notification', [\App\Http\Controllers\Auth\EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

//  Authenticated application 
Route::middleware(['auth', 'active'])->group(function (): void {

    // MAIN - Dashboard moved to /dashboard to free / for public landing (SEO)
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/home', fn () => redirect()->route('dashboard'))->name('home');
    Route::get('/wallet/fund', [WalletController::class, 'fund'])->middleware('verified')->name('wallet.fund');
    Route::post('/wallet/fund/card/{gateway?}', [WalletController::class, 'fundWithCard'])->middleware('verified')->name('wallet.fund.card');
    Route::get('/wallet/fund/card/sandbox/{reference}', [WalletController::class, 'sandboxCheckout'])
        ->name('wallet.fund.card.sandbox');

    // WebAuthn fingerprint management (authenticated)
    Route::get('/profile/webauthn', [\App\Http\Controllers\WebAuthnController::class, 'index'])->name('profile.webauthn');
    Route::post('/webauthn/register/options', [\App\Http\Controllers\WebAuthnController::class, 'registerOptions'])->middleware('throttle:20,1')->name('webauthn.register.options');
    Route::post('/webauthn/register/verify', [\App\Http\Controllers\WebAuthnController::class, 'registerVerify'])->middleware('throttle:20,1')->name('webauthn.register.verify');
    Route::delete('/webauthn/{credential}', [\App\Http\Controllers\WebAuthnController::class, 'destroy'])->name('webauthn.destroy');

    // PAY & RECHARGE (purchase POSTs guarded by ProtectPinAttempts)
    Route::prefix('services')->name('services.')->group(function (): void {
        Route::get('/data', [DataController::class, 'index'])->name('data.index');
        Route::post('/data/purchase', [DataController::class, 'purchase'])
            ->middleware(['protect.pin', 'verified'])->name('data.purchase');

        Route::get('/airtime', [AirtimeController::class, 'index'])->name('airtime.index');
        Route::post('/airtime/purchase', [AirtimeController::class, 'purchase'])
            ->middleware(['protect.pin', 'verified'])->name('airtime.purchase');

        Route::get('/electricity', [ElectricityController::class, 'index'])->name('electricity.index');
        Route::get('/electricity/verify-meter', [ElectricityController::class, 'verifyMeter'])->middleware('throttle:20,1')->name('electricity.verify');
        Route::post('/electricity/purchase', [ElectricityController::class, 'purchase'])
            ->middleware(['protect.pin', 'verified'])->name('electricity.purchase');

        Route::get('/cable', [CableController::class, 'index'])->name('cable.index');
        Route::get('/cable/verify-iuc', [CableController::class, 'verifyIuc'])->middleware('throttle:20,1')->name('cable.verify');
        Route::post('/cable/purchase', [CableController::class, 'purchase'])
            ->middleware(['protect.pin', 'verified'])->name('cable.purchase');

        Route::get('/education', [EducationController::class, 'index'])->name('education.index');
        Route::post('/education/purchase', [EducationController::class, 'purchase'])
            ->middleware(['protect.pin', 'verified'])->name('education.purchase');
    });

    // TRANSACTIONS
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::get('/transactions/{transaction}/receipt', [TransactionController::class, 'receipt'])->name('transactions.receipt');

    Route::get('/tickets', [\App\Http\Controllers\SupportTicketController::class, 'index'])->name('tickets.index');
    Route::post('/tickets', [\App\Http\Controllers\SupportTicketController::class, 'store'])
        ->middleware('throttle:10,1')->name('tickets.store');

    // ACCOUNT
    Route::get('/verify-tier', [PagesController::class, 'verifyTier'])->name('verify-tier');
    Route::post('/verify-tier', [PagesController::class, 'upgradeTier'])->name('verify-tier.upgrade');
    Route::get('/referral', [\App\Http\Controllers\ReferralController::class, 'index'])->name('referral');
    Route::get('/profile', [PagesController::class, 'profile'])->name('profile');
    Route::post('/profile/pin', [PagesController::class, 'updatePin'])->middleware('throttle:6,1')->name('profile.pin');
    Route::post('/profile', [PagesController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/email', [PagesController::class, 'updateEmail'])->name('profile.email');
    Route::post('/profile/password', [PagesController::class, 'updatePassword'])->name('profile.password');

    Route::get('/beneficiaries', [\App\Http\Controllers\BeneficiaryController::class, 'index'])->name('beneficiaries.index');
    Route::post('/beneficiaries', [\App\Http\Controllers\BeneficiaryController::class, 'store'])
        ->middleware('throttle:20,1')->name('beneficiaries.store');
    Route::post('/beneficiaries/{beneficiary}/delete', [\App\Http\Controllers\BeneficiaryController::class, 'destroy'])->name('beneficiaries.delete');
    Route::get('/pricing-api', [PagesController::class, 'pricing'])->name('pricing'); // Tier 3 gated

    Route::get('/pin-status', [PagesController::class, 'pinStatus'])->name('pin.status');

    // IN-APP NOTIFICATIONS (user-facing)
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [\App\Http\Controllers\NotificationController::class, 'markRead'])->name('notifications.read');

    Route::post('/api-keys', [\App\Http\Controllers\ApiKeyController::class, 'store'])
        ->middleware(['verified', 'throttle:10,1'])->name('api-keys.store');
    Route::post('/api-keys/{apiKey}/revoke', [\App\Http\Controllers\ApiKeyController::class, 'revoke'])
        ->middleware('verified')->name('api-keys.revoke');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

//  Legal pages (public) 
Route::get('/terms', fn () => view('pages.terms'))->name('terms');
Route::get('/privacy', fn () => view('pages.privacy'))->name('privacy');

// PWA offline fallback - the service worker responds with this page when a
// navigation fails with no network. Standalone view: must render even if
// everything else on the box is broken.
Route::get('/offline', fn () => view('pages.offline'))->name('offline');

//  ADMIN PANEL 
Route::middleware(['auth', 'active', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
        Route::post('/users/{user}/wallet', [Admin\UserController::class, 'adjustWallet'])->name('users.wallet');
        Route::post('/users/{user}/toggle', [Admin\UserController::class, 'toggleActive'])->name('users.toggle');
        Route::post('/users/{user}/tier', [Admin\UserController::class, 'setTier'])->name('users.tier');
        Route::post('/users/{user}/pin', [Admin\UserController::class, 'resetPin'])->name('users.pin');
        Route::post('/users/{user}/unlock-pin', [Admin\UserController::class, 'unlockPin'])->name('users.unlock-pin');
        Route::post('/users/{user}/resend-verification', [Admin\UserController::class, 'resendVerification'])->name('users.resend-verification');

        Route::get('/services', [Admin\ServiceController::class, 'index'])->name('services.index');
        Route::post('/services', [Admin\ServiceController::class, 'store'])->name('services.store');
        Route::post('/services/bulk-update', [Admin\ServiceController::class, 'bulkUpdate'])->name('services.bulk-update');
        Route::post('/services/bulk-delete', [Admin\ServiceController::class, 'bulkDelete'])->name('services.bulk-delete');
        Route::post('/services/cleanup-small-social', [Admin\ServiceController::class, 'cleanupSmallAndSocial'])->name('services.cleanup-small-social');
        Route::post('/services/cleanup-unmapped', [Admin\ServiceController::class, 'cleanupUnmapped'])->name('services.cleanup-unmapped');
        Route::post('/services/{service}/update', [Admin\ServiceController::class, 'update'])->name('services.update');
        Route::post('/services/{service}/toggle', [Admin\ServiceController::class, 'toggle'])->name('services.toggle');
        Route::post('/services/{service}/toggle-social', [Admin\ServiceController::class, 'toggleSocial'])->name('services.toggle-social');
        Route::post('/services/bulk-social', [Admin\ServiceController::class, 'bulkMarkSocial'])->name('services.bulk-social');
        Route::post('/services/{service}/delete', [Admin\ServiceController::class, 'destroy'])->name('services.delete');

        Route::get('/transactions', [Admin\TransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/{transaction}', [Admin\TransactionController::class, 'show'])->name('transactions.show');

        Route::get('/providers', [Admin\ApiProviderController::class, 'index'])->name('providers.index');
        Route::post('/providers', [Admin\ApiProviderController::class, 'store'])->name('providers.store');
        Route::get('/providers/{provider}/edit', [Admin\ApiProviderController::class, 'edit'])->name('providers.edit');
        Route::get('/providers/{provider}/mappings', [Admin\ApiProviderController::class, 'mappings'])->name('providers.mappings');
        Route::post('/providers/{provider}/mappings', [Admin\ApiProviderController::class, 'updateMappings'])->name('providers.mappings.update');
        Route::post('/providers/{provider}/mappings/add', [Admin\ApiProviderController::class, 'addMapping'])->name('providers.mappings.add');
        Route::post('/providers/{provider}/mappings/bulk', [Admin\ApiProviderController::class, 'bulkUpdate'])->name('providers.mappings.bulk');
        Route::post('/providers/{provider}/mappings/bulk-delete', [Admin\ApiProviderController::class, 'bulkDeleteMappings'])->name('providers.mappings.bulk-delete');
        Route::delete('/providers/{provider}/mappings/{code}', [Admin\ApiProviderController::class, 'destroyMapping'])->name('providers.mappings.delete');
        Route::post('/providers/{provider}/update', [Admin\ApiProviderController::class, 'update'])->name('providers.update');
        Route::post('/providers/{provider}/toggle', [Admin\ApiProviderController::class, 'toggle'])->name('providers.toggle');
        Route::post('/providers/{provider}/test', [Admin\ApiProviderController::class, 'test'])->name('providers.test');
        Route::post('/providers/{provider}/balance', [Admin\ApiProviderController::class, 'balance'])->name('providers.balance');
        Route::post('/providers/{provider}/pricing', [Admin\ApiProviderController::class, 'applyPricing'])->name('providers.pricing');
        Route::post('/providers/{provider}/delete', [Admin\ApiProviderController::class, 'destroy'])->name('providers.delete');

        // Live Balances (replaces Vendor Auto-Funding) - shows wallet from vendor API response after each purchase
        Route::get('/providers-funding', [Admin\ProviderFundingController::class, 'index'])->name('providers.funding.index');
        Route::get('/providers-funding/data', [Admin\ProviderFundingController::class, 'data'])->name('providers.funding.data');
        Route::post('/providers-funding/{provider}/refresh', [Admin\ProviderFundingController::class, 'refresh'])->name('providers.funding.refresh');
        // Deprecated auto-funding routes kept as stubs (return error) for backward compat
        Route::post('/providers-funding', [Admin\ProviderFundingController::class, 'store'])->name('providers.funding.store');
        Route::post('/providers-funding/check', [Admin\ProviderFundingController::class, 'checkBalances'])->name('providers.funding.check');
        Route::post('/providers-funding/{account}/update', [Admin\ProviderFundingController::class, 'update'])->name('providers.funding.update');
        Route::post('/providers-funding/{account}/fund', [Admin\ProviderFundingController::class, 'fund'])->name('providers.funding.fund');
        Route::delete('/providers-funding/{account}', [Admin\ProviderFundingController::class, 'destroy'])->name('providers.funding.destroy');

        Route::get('/referrals', [Admin\ReferralController::class, 'index'])->name('referrals.index');
        Route::get('/referrals/earnings', [Admin\ReferralController::class, 'earnings'])->name('referrals.earnings');

        Route::get('/gateways', [Admin\PaymentGatewayController::class, 'index'])->name('gateways.index');
        Route::post('/gateways', [Admin\PaymentGatewayController::class, 'store'])->name('gateways.store');
        Route::post('/gateways/{gateway}/update', [Admin\PaymentGatewayController::class, 'update'])->name('gateways.update');
        Route::post('/gateways/{gateway}/toggle', [Admin\PaymentGatewayController::class, 'toggle'])->name('gateways.toggle');
        Route::post('/gateways/{gateway}/test', [Admin\PaymentGatewayController::class, 'test'])->name('gateways.test');
        Route::post('/gateways/provision', [Admin\PaymentGatewayController::class, 'provision'])->name('gateways.provision');
        Route::post('/gateways/{gateway}/delete', [Admin\PaymentGatewayController::class, 'destroy'])->name('gateways.delete');

        Route::get('/routing', [Admin\RoutingController::class, 'index'])->name('routing.index');
        Route::post('/routing/{mapping}/toggle', [Admin\RoutingController::class, 'toggle'])->name('routing.toggle');
        Route::post('/routing/recompare', [Admin\RoutingController::class, 'recompare'])->name('routing.recompare');

        Route::get('/kyc', [Admin\KycRequestController::class, 'index'])->name('kyc.index');
        Route::post('/kyc/{kycRequest}/approve', [Admin\KycRequestController::class, 'approve'])->name('kyc.approve');
        Route::post('/kyc/{kycRequest}/reject', [Admin\KycRequestController::class, 'reject'])->name('kyc.reject');

        Route::get('/tickets', [Admin\TicketController::class, 'index'])->name('tickets.index');
        Route::post('/tickets/{ticket}/reply', [Admin\TicketController::class, 'reply'])->name('tickets.reply');
        Route::post('/tickets/{ticket}/close', [Admin\TicketController::class, 'close'])->name('tickets.close');

        // Finance Tracking - Ledger, Profit, Expenses, Reconciliation
        Route::get('/finance', [Admin\FinanceController::class, 'index'])->name('finance.dashboard');
        Route::get('/finance/dashboard', [Admin\FinanceController::class, 'index'])->name('finance.dashboard');

        Route::get('/expenses', [Admin\ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [Admin\ExpenseController::class, 'store'])->name('expenses.store');
        Route::post('/expenses/{expense}/update', [Admin\ExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/expenses/{expense}', [Admin\ExpenseController::class, 'destroy'])->name('expenses.destroy');

        Route::get('/notifications', [Admin\NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications', [Admin\NotificationController::class, 'store'])->name('notifications.store');
        Route::post('/notifications/{notification}/update', [Admin\NotificationController::class, 'update'])->name('notifications.update');
        Route::post('/notifications/{notification}/toggle', [Admin\NotificationController::class, 'toggle'])->name('notifications.toggle');
        Route::post('/notifications/{notification}/delete', [Admin\NotificationController::class, 'destroy'])->name('notifications.delete');
        Route::post('/notifications/{notification}/email', [Admin\NotificationController::class, 'email'])->name('notifications.email');

        Route::get('/reconciliation', [Admin\ReconciliationController::class, 'index'])->name('reconciliation.index');
        Route::post('/reconciliation/run', [Admin\ReconciliationController::class, 'run'])->name('reconciliation.run');
        Route::post('/reconciliation/{issue}/resolve', [Admin\ReconciliationController::class, 'resolve'])->name('reconciliation.resolve');
        Route::post('/reconciliation/{issue}/ignore', [Admin\ReconciliationController::class, 'ignore'])->name('reconciliation.ignore');

        Route::get('/settings', [Admin\SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');
    });
