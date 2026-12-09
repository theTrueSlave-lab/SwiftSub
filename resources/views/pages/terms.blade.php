@extends('pages.legal')

@section('title', 'Terms of Service')
@section('legal_title', 'Terms of Service')

@section('legal_body')
    <p class="rounded-2xl bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-600 dark:bg-amber-500/10">
        ⚠️ This is clear, standard-for-category placeholder text — <b>not reviewed by legal counsel</b>. Have a Nigerian-qualified lawyer review and adapt it before relying on it commercially.
    </p>

    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">1. About SwiftSub</h2>
    <p>SwiftSub is a virtual top-up platform that lets you buy data bundles, airtime, cable TV subscriptions, electricity units and exam-result pins, funded through your SwiftSub wallet. By creating an account or using the service you agree to these Terms.</p>

    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">2. Your account</h2>
    <p>You must provide accurate information, keep your password and 4-digit transaction PIN confidential, and be at least 18 years old (or have guardian consent). You are responsible for activity on your account. Notify us immediately of unauthorised access.</p>

    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">3. Wallet &amp; funding</h2>
    <p>Wallet balances represent prepayments for services. You fund via bank transfer to your dedicated virtual account (processed by our payment gateway partner) or by card. Deposits are not bank savings and earn no interest. Balances may be withdrawn or refunded to source at our discretion, subject to verification and applicable limits.</p>

    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">4. Purchases &amp; third-party vendors</h2>
    <p>Fulfilment is performed by third-party network operators and licensed VTU vendors. When you submit a purchase we debit your wallet immediately and place the order; if a vendor fails to deliver, the debit is automatically reversed and shown as <b>refunded</b>. Delivery timelines depend on the operator — check a transaction's status in your history, and raise a dispute from its detail page if something is wrong.</p>

    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">5. Identity verification (KYC)</h2>
    <p>To unlock higher tiers you consent to us verifying your BVN or NIN with our verification partner. Verification results (not the raw numbers) are retained. We may limit, suspend or reverse transactions that fail verification checks or that we reasonably suspect of fraud.</p>

    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">6. Reseller API</h2>
    <p>API keys are issued to verified Tier-3 accounts. Keep keys secret; you are responsible for calls made with your keys. We may rate-limit (currently 60 requests/minute per key) or revoke keys abused or used to undermine service integrity.</p>

    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">7. Acceptable use</h2>
    <p>Don't use SwiftSub for fraud, money laundering, terrorism financing, or any unlawful purpose; don't probe, overload or reverse-engineer the service; don't resell without a reseller arrangement. We report suspicious activity to relevant authorities where required by Nigerian law.</p>

    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">8. Liability</h2>
    <p>The service is provided on an "as is" basis. To the maximum extent permitted by law, SwiftSub is not liable for indirect or consequential losses, and our total liability for any claim is limited to the amount involved in the affected transaction.</p>

    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">9. Changes &amp; contact</h2>
    <p>We may update these Terms; continued use after an update means acceptance. Questions or complaints: raise a ticket in-app or contact support. These Terms are governed by the laws of the Federal Republic of Nigeria.</p>
@endsection
