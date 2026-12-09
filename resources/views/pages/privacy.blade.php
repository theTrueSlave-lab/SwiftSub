@extends('pages.legal')

@section('title', 'Privacy Policy')
@section('legal_title', 'Privacy Policy')

@section('legal_body')
    <p class="rounded-2xl bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-600 dark:bg-amber-500/10">
        ⚠️ This is clear, standard-for-category placeholder text aligned to the Nigeria Data Protection Regulation (NDPR) — <b>not reviewed by legal counsel</b>. Have a Nigerian-qualified lawyer review it before relying on it commercially.
    </p>

    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">1. Who we are &amp; what this covers</h2>
    <p>SwiftSub ("we") is a virtual top-up platform. This policy explains what personal data we collect, why, how long we keep it, and the rights you have under the Nigeria Data Protection Regulation (NDPR) and the Nigeria Data Protection Act 2023.</p>

    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">2. Data we collect</h2>
    <ul class="list-disc space-y-1 pl-5">
        <li><b>Account data</b> — name, email, phone number, password (hashed), 4-digit transaction PIN (hashed).</li>
        <li><b>Identity data</b> — BVN or NIN, <b>only if you choose to upgrade your tier</b>: we send it to our verification partner and store only the verification result (provider reference + verified-at) — the raw number is discarded and never stored.</li>
        <li><b>Transaction data</b> — purchases, recipients (phone/meter/IUC numbers), amounts, references, vendor responses, IP address.</li>
        <li><b>Wallet data</b> — balances and a complete immutable ledger of every debit/credit.</li>
        <li><b>Beneficiaries</b> — numbers you explicitly save for quick-select.</li>
        <li><b>Support data</b> — tickets and messages you send us.</li>
    </ul>

    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">3. Why we process it (lawful bases)</h2>
    <p>To perform the service you asked for (purchases, wallet), to meet legal and anti-fraud obligations (KYC, records), and — where you consent — to verify your identity for higher tiers. Consent can be withdrawn; withdrawing may limit tier features that require verification.</p>

    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">4. Who we share it with</h2>
    <ul class="list-disc space-y-1 pl-5">
        <li><b>Payment gateway</b> — to operate your dedicated funding account and process deposits.</li>
        <li><b>VTU vendors &amp; network operators</b> — only the details needed to deliver your purchase (e.g. phone number, plan).</li>
        <li><b>KYC verification partner</b> — your BVN/NIN for tier verification, on your explicit request.</li>
        <li><b>Email provider</b> — your email address for verification, receipts and password resets.</li>
        <li><b>Authorities</b> — where required by Nigerian law or to prevent fraud.</li>
    </ul>
    <p>We never sell your personal data.</p>

    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">5. Security &amp; retention</h2>
    <p>Passwords and PINs are hashed (never readable, even to us). API keys are stored hashed. Financial records are retained as required by Nigerian financial regulations (commonly 6+ years); other data is kept only while your account is active or as needed for the purposes above.</p>

    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">6. Your rights</h2>
    <p>You may request access, correction, or deletion of your data, and object to certain processing. Note we cannot delete transaction/ledger records required by financial law, and deletion closes your account. To exercise any right, raise a ticket in-app — we respond within 30 days.</p>

    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">7. Cookies &amp; local storage</h2>
    <p>We use only essential session storage (login, security tokens) and a local theme preference. No advertising or third-party tracking cookies.</p>

    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">8. Changes &amp; contact</h2>
    <p>Material changes will be announced in-app. For privacy questions or complaints, raise a ticket or contact our support line. You also have the right to lodge a complaint with the Nigeria Data Protection Commission (NDPC).</p>
@endsection
