<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SwiftSub API v2 Documentation — Webhooks, Sandbox, Public Docs</title>
    <meta name="description" content="SwiftSub API v2 for B2B resellers: purchase data, airtime, cable, electricity, education pins programmatically with webhooks, sandbox test mode, and HMAC signatures.">
    <link rel="canonical" href="{{ url('/api-docs') }}">
    <meta name="theme-color" content="#142464">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.pwa')
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased dark:bg-slate-950 dark:text-slate-200">
<header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/90 backdrop-blur-xl">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
        <a href="/" class="flex items-center gap-2"><img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" width="32" height="32" class="h-8 w-8 rounded-xl"><span class="font-extrabold text-brand-800">SwiftSub API v2</span></a>
        <div class="flex gap-2"><a href="{{ route('pricing') }}" class="rounded-xl bg-brand-800 px-4 py-2 text-xs font-bold text-white">Get API Key</a><a href="/" class="rounded-xl border px-4 py-2 text-xs font-bold">← Home</a></div>
    </div>
</header>

<main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:flex lg:gap-8">
    <!-- Sidebar -->
    <aside class="hidden lg:block lg:w-64 shrink-0">
        <nav class="sticky top-24 space-y-6 text-sm">
            <div><p class="font-bold">Getting Started</p><ul class="mt-2 space-y-1 text-slate-500 dark:text-slate-400"><li><a href="#auth" class="hover:text-brand-800">Authentication</a></li><li><a href="#sandbox" class="hover:text-brand-800">Sandbox Mode</a></li><li><a href="#errors" class="hover:text-brand-800">Error Codes</a></li></ul></div>
            <div><p class="font-bold">Endpoints</p><ul class="mt-2 space-y-1 text-slate-500 dark:text-slate-400"><li><a href="#services" class="hover:text-brand-800">GET /services</a></li><li><a href="#purchase" class="hover:text-brand-800">POST /purchase</a></li><li><a href="#status" class="hover:text-brand-800">GET /transactions/{ref}</a></li><li><a href="#wallet" class="hover:text-brand-800">GET /wallet</a></li></ul></div>
            <div><p class="font-bold">Webhooks</p><ul class="mt-2 space-y-1 text-slate-500 dark:text-slate-400"><li><a href="#webhooks" class="hover:text-brand-800">Overview</a></li><li><a href="#webhook-payload" class="hover:text-brand-800">Payload Schema</a></li><li><a href="#webhook-mgmt" class="hover:text-brand-800">Management</a></li><li><a href="#webhook-security" class="hover:text-brand-800">Signature Verify</a></li></ul></div>
        </nav>
    </aside>

    <div class="min-w-0 flex-1">
        <div class="rounded-3xl bg-gradient-to-br from-brand-800 to-brand-950 p-8 text-white shadow-float">
            <h1 class="text-3xl font-extrabold">SwiftSub API v2</h1>
            <p class="mt-3 max-w-2xl text-brand-200">B2B reseller API — same two-phase wallet pipeline as the app, plus outgoing webhooks, sandbox test mode, and deterministic classification (successful, ineligible_line, insufficient_provider_balance, failed).</p>
            <div class="mt-6 flex flex-wrap gap-2 text-xs"><span class="rounded-full bg-white/10 px-3 py-1">Base URL: {{ config('app.url') }}/api/v2</span><span class="rounded-full bg-accent-500 px-3 py-1 font-bold">Live & Sandbox</span><span class="rounded-full bg-white/10 px-3 py-1">Rate: 60 req/min/key</span></div>
        </div>

        <!-- Auth -->
        <section id="auth" class="mt-8 rounded-3xl border bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
            <h2 class="text-lg font-extrabold">Authentication</h2>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Create API key from Pricing & API page (Tier 3 required). Keys are hashed (sha256) — plaintext shown once. Send as Bearer token.</p>
            <div class="mt-4 max-w-full overflow-x-auto rounded-2xl bg-slate-900 p-4 font-mono text-xs text-emerald-300">
                Authorization: Bearer ss_live_… (real money)<br>
                Authorization: Bearer ss_test_… (sandbox — no spend)
            </div>
            <div class="mt-4 grid gap-3 md:grid-cols-2 text-xs">
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/80"><p class="font-bold">Live key</p><p class="mt-1 text-slate-500 dark:text-slate-400">ss_live_… → real VendorRouterService, wallet debited, real provider calls, webhooks fired.</p></div>
                <div class="rounded-xl bg-amber-50 p-3 dark:bg-amber-500/10"><p class="font-bold">Sandbox key</p><p class="mt-1 text-slate-500 dark:text-slate-400">ss_test_… → SandboxSimulator, NO wallet debit, simulated responses, webhooks still fired for E2E testing.</p></div>
            </div>
        </section>

        <!-- Sandbox -->
        <section id="sandbox" class="mt-6 rounded-3xl border bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
            <h2 class="text-lg font-extrabold">Sandbox / Test Mode</h2>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Minimal flag or separate API key tier that lets developers hit same endpoints with simulated responses without touching real VendorRouterService or spending real provider balance.</p>
            <div class="mt-4 max-w-full overflow-x-auto rounded-2xl bg-slate-900 p-4 font-mono text-xs leading-relaxed text-slate-300">
                <p class="text-white"># Simulate scenarios via header or query</p>
                <p>X-Simulate-Scenario: success | ineligible | insufficient_balance | failure</p>
                <p class="mt-2">curl -X POST {{ config('app.url') }}/api/v2/purchase \</p>
                <p class="pl-2">-H "Authorization: Bearer ss_test_abc..." \</p>
                <p class="pl-2">-H "X-Simulate-Scenario: ineligible" \</p>
                <p class="pl-2">-d '{"service_id":1,"phone":"08012345678"}'</p>
                <p class="mt-3 text-white"># Also ?simulate=success works</p>
            </div>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-xs [&_td]:px-3 [&_th]:px-3">
                    <thead class="text-[11px] uppercase text-[var(--color-body)]"><tr><th class="py-2">Scenario</th><th>Outcome</th><th>HTTP</th><th>Webhook Event</th></tr></thead>
                    <tbody class="divide-y">
                        <tr><td class="py-2 font-mono">success</td><td>successful</td><td>200</td><td>transaction.successful</td></tr>
                        <tr><td class="py-2 font-mono">ineligible</td><td>ineligible_line</td><td>422</td><td>transaction.ineligible</td></tr>
                        <tr><td class="py-2 font-mono">insufficient_balance</td><td>insufficient_provider_balance</td><td>422</td><td>transaction.provider_balance_low</td></tr>
                        <tr><td class="py-2 font-mono">failure</td><td>failed</td><td>422</td><td>transaction.failed</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Endpoints -->
        <section id="services" class="mt-6 rounded-3xl border bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
            <h2 class="text-lg font-extrabold">GET /services — Price list</h2>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Active catalogue, Tier-aware pricing.</p>
            <div class="mt-4 max-w-full overflow-x-auto rounded-2xl bg-slate-900 p-4 font-mono text-xs text-emerald-300">
                GET {{ config('app.url') }}/api/v2/services<br>
                Authorization: Bearer ss_live_…<br><br>
                → {status: "success", data: [{id, category, provider, type, name, size, unit, price_ngn}, …]}
            </div>
        </section>

        <section id="purchase" class="mt-6 rounded-3xl border bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
            <h2 class="text-lg font-extrabold">POST /purchase — Buy service</h2>
            <div class="mt-3 grid gap-4 md:grid-cols-2">
                <div>
                    <p class="text-xs font-bold uppercase text-[var(--color-body)]">Request</p>
                    <div class="mt-2 max-w-full overflow-x-auto rounded-2xl bg-slate-900 p-4 font-mono text-xs text-slate-300">
                        {<br>
                        &nbsp;&nbsp;"service_id": 12, // required<br>
                        &nbsp;&nbsp;"phone": "08012345678", // data/airtime<br>
                        &nbsp;&nbsp;"amount": 1000, // airtime/electricity<br>
                        &nbsp;&nbsp;"meter_number": "12345678901", // electricity<br>
                        &nbsp;&nbsp;"customer_name": "John Doe", // electricity/cable<br>
                        &nbsp;&nbsp;"iuc_number": "1234567890", // cable<br>
                        &nbsp;&nbsp;"quantity": 1, // education<br>
                        &nbsp;&nbsp;"external_ref": "your-own-ref-123" // optional idempotency<br>
                        }<br><br>
                        <span class="text-white">Headers (optional but recommended):</span><br>
                        Idempotency-Key: your-own-ref-123 // prevents double debit on retry<br>
                        X-Simulate-Scenario: success // sandbox only
                    </div>
                    <p class="mt-3 text-[11px] text-slate-500 dark:text-slate-400">Idempotency: send same Idempotency-Key or external_ref within 24h → original transaction returned, no new debit. Header X-Idempotent-Replayed: true on replay.</p>
                </div>
                <div>
                    <p class="text-xs font-bold uppercase text-[var(--color-body)]">Response (success)</p>
                    <div class="mt-2 max-w-full overflow-x-auto rounded-2xl bg-slate-900 p-4 font-mono text-xs text-emerald-300">
                        {<br>
                        &nbsp;&nbsp;"status": "success",<br>
                        &nbsp;&nbsp;"message": "Data purchase delivered.",<br>
                        &nbsp;&nbsp;"transaction": {<br>
                        &nbsp;&nbsp;&nbsp;&nbsp;"reference": "DATA-AB12CD34EF",<br>
                        &nbsp;&nbsp;&nbsp;&nbsp;"service": "data",<br>
                        &nbsp;&nbsp;&nbsp;&nbsp;"amount_ngn": 530.00,<br>
                        &nbsp;&nbsp;&nbsp;&nbsp;"status": "successful",<br>
                        &nbsp;&nbsp;&nbsp;&nbsp;"recipient": {"phone": "080..."}<br>
                        &nbsp;&nbsp;}<br>
                        }
                    </div>
                </div>
            </div>
            <p class="mt-4 text-xs text-slate-500 dark:text-slate-400">Failure → 422 with error_code: INELIGIBLE_LINE, INSUFFICIENT_PROVIDER_BALANCE, PROVIDER_TIMEOUT, VENDOR_DECLINED, INSUFFICIENT_USER_BALANCE</p>
        </section>

        <section id="status" class="mt-6 rounded-3xl border bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
            <h2 class="text-lg font-extrabold">GET /transactions/{reference}</h2>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Lookup status. Works for both live and sandbox transactions.</p>
        </section>

        <section id="wallet" class="mt-6 rounded-3xl border bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
            <h2 class="text-lg font-extrabold">GET /wallet</h2>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Balance check.</p>
            <div class="mt-3 max-w-full overflow-x-auto rounded-2xl bg-slate-900 p-4 font-mono text-xs text-emerald-300">
                { "status": "success", "data": { "main_balance_ngn": 12450.00, "earning_balance_ngn": 0.00 } }
            </div>
        </section>

        <!-- Webhooks -->
        <section id="webhooks" class="mt-6 rounded-3xl border bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
            <h2 class="text-lg font-extrabold">Webhooks — Outgoing transaction status</h2>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Every transaction result also fires an outgoing webhook to reseller's registered endpoint, using same classification as Part A, with documented JSON payload shape.</p>
            <div class="mt-4 rounded-2xl bg-amber-50 p-4 text-xs">
                <p class="font-bold">Delivery reliability</p>
                <ul class="mt-2 list-disc pl-4 space-y-1 text-slate-600 dark:text-slate-300">
                    <li>Retry failed deliveries with backoff: 60s, 300s, 900s</li>
                    <li>Log failures (webhook_deliveries table)</li>
                    <li>If 3+ consecutive failures → WhatsApp alert to admin flagging endpoint as unreachable</li>
                    <li>Queue via cron: <code>php artisan queue:work --stop-when-empty</code> every minute (cPanel compatible)</li>
                </ul>
            </div>
        </section>

        <section id="webhook-payload" class="mt-6 rounded-3xl border bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
            <h2 class="text-lg font-extrabold">Webhook Payload Schema</h2>
            <div class="mt-4 max-w-full overflow-x-auto rounded-2xl bg-slate-900 p-4 font-mono text-xs leading-relaxed text-slate-300">
                {<br>
                &nbsp;&nbsp;"event": "transaction.successful", // or transaction.ineligible, transaction.provider_balance_low, transaction.failed<br>
                &nbsp;&nbsp;"status": "successful", // successful | ineligible_line | insufficient_provider_balance | failed<br>
                &nbsp;&nbsp;"reference": "DATA-AB12CD34EF",<br>
                &nbsp;&nbsp;"external_reference": "your-own-ref-123",<br>
                &nbsp;&nbsp;"service_type": "data",<br>
                &nbsp;&nbsp;"amount": 530.00,<br>
                &nbsp;&nbsp;"total_debited": 530.00,<br>
                &nbsp;&nbsp;"provider": "mtn",<br>
                &nbsp;&nbsp;"recipient": {"phone": "08012345678", "network": "MTN"},<br>
                &nbsp;&nbsp;"timestamp": "2026-09-16T12:00:00Z",<br>
                &nbsp;&nbsp;"error_code": null, // INELIGIBLE_LINE | INSUFFICIENT_PROVIDER_BALANCE | VENDOR_DECLINED etc.<br>
                &nbsp;&nbsp;"is_sandbox": false,<br>
                &nbsp;&nbsp;"idempotency_key": "DATA-AB12CD34EF-transaction.successful"<br>
                }<br><br>
                <span class="text-white">Headers:</span><br>
                X-SwiftSub-Signature: &lt;HMAC-SHA256(payload, secret)&gt;<br>
                X-SwiftSub-Event: transaction.successful
            </div>
        </section>

        <section id="webhook-mgmt" class="mt-6 rounded-3xl border bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
            <h2 class="text-lg font-extrabold">Webhook Management</h2>
            <div class="mt-4 max-w-full space-y-3 overflow-x-auto font-mono text-xs">
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/80"><p class="font-bold">POST /api/v2/webhooks</p><p class="mt-1">{"url": "https://yourapp.com/webhooks/swiftsub", "events": ["transaction.successful","transaction.failed"] } → returns secret whsec_…</p></div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/80"><p class="font-bold">GET /api/v2/webhooks</p><p>List your endpoints</p></div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/80"><p class="font-bold">DELETE /api/v2/webhooks/{id}</p><p>Delete endpoint</p></div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/80"><p class="font-bold">POST /api/v2/webhooks/{id}/test</p><p>Send test payload</p></div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800/80"><p class="font-bold">GET /api/v2/webhooks/deliveries</p><p>Recent delivery logs (50 latest)</p></div>
            </div>
        </section>

        <section id="webhook-security" class="mt-6 rounded-3xl border bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
            <h2 class="text-lg font-extrabold">Verifying Signatures</h2>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Each webhook includes X-SwiftSub-Signature = HMAC-SHA256(JSON payload, secret). Verify to ensure authenticity.</p>
            <div class="mt-4 max-w-full overflow-x-auto rounded-2xl bg-slate-900 p-4 font-mono text-xs text-emerald-300">
                // Node.js example<br>
                const crypto = require('crypto');<br>
                const sig = req.headers['x-swiftsub-signature'];<br>
                const expected = crypto.createHmac('sha256', secret).update(JSON.stringify(req.body)).digest('hex');<br>
                if (sig !== expected) throw new Error('Invalid signature');<br><br>
                // PHP<br>
                $sig = $_SERVER['HTTP_X_SWIFTSUB_SIGNATURE'];<br>
                $expected = hash_hmac('sha256', json_encode($payload), $secret);<br>
                if (!hash_equals($expected, $sig)) die('Invalid');
            </div>
        </section>

        <section id="errors" class="mt-6 rounded-3xl border bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100">
            <h2 class="text-lg font-extrabold">Error Codes & Classification</h2>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">NotificationBotService classifies using deterministic PHP logic (NOT LLM).</p>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-xs [&_td]:px-3 [&_th]:px-3">
                    <thead class="text-[11px] uppercase text-[var(--color-body)]"><tr><th class="py-2">Outcome</th><th>Customer Message</th><th>Admin Alert</th><th>Webhook</th></tr></thead>
                    <tbody class="divide-y">
                        <tr><td class="py-2 font-bold text-accent-600">successful</td><td>Confirmation with amount, network, ref</td><td>Log only</td><td>transaction.successful</td></tr>
                        <tr><td class="py-2 font-bold text-amber-600">ineligible_line</td><td>Clear reason: number not eligible</td><td>Log</td><td>transaction.ineligible + INELIGIBLE_LINE</td></tr>
                        <tr><td class="py-2 font-bold text-rose-600">insufficient_provider_balance</td><td>Generic "processing delay" (hide real reason)</td><td>SYNC WhatsApp admin with real reason</td><td>transaction.provider_balance_low</td></tr>
                        <tr><td class="py-2 font-bold text-slate-600 dark:text-slate-300">failed</td><td>Generic failure + refunded</td><td>Log full payload</td><td>transaction.failed + VENDOR_DECLINED etc.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="mt-8 rounded-3xl bg-brand-800 p-6 text-white">
            <p class="font-bold">Need help integrating?</p>
            <p class="mt-2 text-sm text-brand-200">Use sandbox keys to test all scenarios without spending. Webhooks retry automatically. Admin gets WhatsApp alert if your endpoint fails 3+ times.</p>
            <div class="mt-4 flex gap-2"><a href="{{ route('pricing') }}" class="rounded-xl bg-white px-4 py-2 text-xs font-bold text-brand-800">Get API Keys</a><a href="/" class="rounded-xl bg-white/10 px-4 py-2 text-xs font-bold">Back to home</a></div>
        </div>

        <p class="mt-8 text-center text-xs text-[var(--color-body)]">SwiftSub API v2 • Lagos, Nigeria • Built with Laravel • Docs generated from actual routes/controllers</p>
    </div>
</main>
</body>
</html>
