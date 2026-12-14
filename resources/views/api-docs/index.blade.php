<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SwiftSub API v2 Documentation — Webhooks, Sandbox, Public Docs</title>
    <meta name="description" content="SwiftSub API v2 for B2B resellers: purchase data, airtime, cable, electricity, education pins programmatically with webhooks, sandbox test mode, and HMAC signatures.">
    <link rel="canonical" href="{{ url('/api-docs') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.pwa')
</head>
<body class="min-h-screen bg-[var(--ss-canvas)] text-[var(--ss-ink)] antialiased">

<header class="sticky top-0 z-40 border-b border-[var(--ss-border)] bg-[var(--ss-surface)]/90 backdrop-blur-xl">
    <div class="mx-auto flex min-h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:px-6">
        <a href="/" class="flex min-h-[44px] items-center gap-2" aria-label="SwiftSub API home">
            <img src="{{ asset('images/logo.jpeg') }}" alt="" width="32" height="32" class="h-8 w-8 rounded-[var(--ss-radius-sm)] object-cover">
            <span class="font-extrabold text-[var(--ss-ink)]">SwiftSub <span class="text-[var(--ss-primary-ink)]">API v2</span></span>
        </a>
        <div class="flex items-center gap-2">
            <x-ui.button href="{{ route('pricing') }}">Get API Key</x-ui.button>
            <x-ui.button href="/" variant="outline" class="hidden sm:inline-flex">← Home</x-ui.button>
        </div>
    </div>
</header>

<main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:flex lg:gap-8">
    <!-- Sidebar -->
    <aside class="hidden lg:block lg:w-64 shrink-0" aria-label="Documentation sections">
        <nav class="sticky top-24 space-y-6 text-sm">
            <div><p class="font-bold text-[var(--ss-ink)]">Getting Started</p><ul class="mt-2 space-y-1 text-[var(--ss-body)]"><li><a href="#auth" class="flex min-h-[44px] items-center hover:text-[var(--ss-primary-ink)]">Authentication</a></li><li><a href="#sandbox" class="flex min-h-[44px] items-center hover:text-[var(--ss-primary-ink)]">Sandbox Mode</a></li><li><a href="#errors" class="flex min-h-[44px] items-center hover:text-[var(--ss-primary-ink)]">Error Codes</a></li></ul></div>
            <div><p class="font-bold text-[var(--ss-ink)]">Endpoints</p><ul class="mt-2 space-y-1 text-[var(--ss-body)]"><li><a href="#services" class="flex min-h-[44px] items-center hover:text-[var(--ss-primary-ink)]">GET /services</a></li><li><a href="#purchase" class="flex min-h-[44px] items-center hover:text-[var(--ss-primary-ink)]">POST /purchase</a></li><li><a href="#status" class="flex min-h-[44px] items-center hover:text-[var(--ss-primary-ink)]">GET /transactions/{ref}</a></li><li><a href="#wallet" class="flex min-h-[44px] items-center hover:text-[var(--ss-primary-ink)]">GET /wallet</a></li></ul></div>
            <div><p class="font-bold text-[var(--ss-ink)]">Webhooks</p><ul class="mt-2 space-y-1 text-[var(--ss-body)]"><li><a href="#webhooks" class="flex min-h-[44px] items-center hover:text-[var(--ss-primary-ink)]">Overview</a></li><li><a href="#webhook-payload" class="flex min-h-[44px] items-center hover:text-[var(--ss-primary-ink)]">Payload Schema</a></li><li><a href="#webhook-mgmt" class="flex min-h-[44px] items-center hover:text-[var(--ss-primary-ink)]">Management</a></li><li><a href="#webhook-security" class="flex min-h-[44px] items-center hover:text-[var(--ss-primary-ink)]">Signature Verify</a></li></ul></div>
        </nav>
    </aside>

    <div class="min-w-0 flex-1">
        <div class="rounded-[var(--ss-radius-xl)] bg-[var(--ss-brand)] p-6 text-[var(--ss-on-brand)] shadow-float sm:p-8">
            <h1 class="text-3xl font-extrabold">SwiftSub API v2</h1>
            <p class="mt-3 max-w-2xl text-[var(--ss-on-brand)]/85">B2B reseller API — same two-phase wallet pipeline as the app, plus outgoing webhooks, sandbox test mode, and deterministic classification (successful, ineligible_line, insufficient_provider_balance, failed).</p>
            <div class="mt-6 flex flex-wrap gap-2 text-xs">
                <span class="rounded-full bg-white/10 px-3 py-1.5">Base URL: {{ config('app.url') }}/api/v2</span>
                <span class="rounded-full bg-[var(--ss-primary)] px-3 py-1.5 font-bold text-[var(--ss-on-primary)]">Live &amp; Sandbox</span>
                <span class="rounded-full bg-white/10 px-3 py-1.5">Rate: 60 req/min/key</span>
            </div>
        </div>

        <!-- Auth -->
        <section id="auth" aria-labelledby="auth-title" class="ss-card mt-8 p-5 sm:p-6">
            <h2 id="auth-title" class="text-lg font-extrabold text-[var(--ss-ink)]">Authentication</h2>
            <p class="mt-2 text-sm text-[var(--ss-body)]">Create an API key from the Pricing &amp; API page (Tier 3 required). Keys are hashed (sha256) — the plaintext is shown once. Send it as a Bearer token.</p>
            <div class="ss-code mt-4" tabindex="0" role="region" aria-label="Authentication header example">
                <span class="ss-code-comment"># Live key — real money</span>
Authorization: Bearer ss_live_…
<span class="ss-code-comment"># Sandbox key — no spend</span>
Authorization: Bearer ss_test_…
            </div>
            <div class="mt-4 grid gap-3 text-xs md:grid-cols-2">
                <div class="rounded-[var(--ss-radius-md)] bg-[var(--ss-surface-2)] p-3"><p class="font-bold text-[var(--ss-ink)]">Live key</p><p class="mt-1 text-[var(--ss-body)]">ss_live_… → real VendorRouterService, wallet debited, real provider calls, webhooks fired.</p></div>
                <div class="rounded-[var(--ss-radius-md)] bg-[var(--ss-warning-soft)] p-3"><p class="font-bold text-[var(--ss-warning-ink)]">Sandbox key</p><p class="mt-1 text-[var(--ss-warning-ink)]">ss_test_… → SandboxSimulator, NO wallet debit, simulated responses, webhooks still fired for E2E testing.</p></div>
            </div>
        </section>

        <!-- Sandbox -->
        <section id="sandbox" aria-labelledby="sandbox-title" class="ss-card mt-6 p-5 sm:p-6">
            <h2 id="sandbox-title" class="text-lg font-extrabold text-[var(--ss-ink)]">Sandbox / Test Mode</h2>
            <p class="mt-2 text-sm text-[var(--ss-body)]">A minimal flag or separate API key tier that lets developers hit the same endpoints with simulated responses without touching the real VendorRouterService or spending real provider balance.</p>
            <div class="ss-code mt-4" tabindex="0" role="region" aria-label="Sandbox simulation example">
<span class="ss-code-comment"># Simulate scenarios via header or query</span>
X-Simulate-Scenario: success | ineligible | insufficient_balance | failure

<span class="ss-code-prompt">curl</span> -X POST {{ config('app.url') }}/api/v2/purchase \
  -H <span class="ss-code-string">"Authorization: Bearer ss_test_abc..."</span> \
  -H <span class="ss-code-string">"X-Simulate-Scenario: ineligible"</span> \
  -d <span class="ss-code-string">'{"service_id":1,"phone":"08012345678"}'</span>

<span class="ss-code-comment"># Also ?simulate=success works</span>
            </div>
            <x-ui.table-region label="Sandbox scenarios" class="mt-4">
                <table>
                    <thead><tr><th>Scenario</th><th>Outcome</th><th>HTTP</th><th>Webhook Event</th></tr></thead>
                    <tbody>
                        <tr><td class="font-mono">success</td><td>successful</td><td>200</td><td>transaction.successful</td></tr>
                        <tr><td class="font-mono">ineligible</td><td>ineligible_line</td><td>422</td><td>transaction.ineligible</td></tr>
                        <tr><td class="font-mono">insufficient_balance</td><td>insufficient_provider_balance</td><td>422</td><td>transaction.provider_balance_low</td></tr>
                        <tr><td class="font-mono">failure</td><td>failed</td><td>422</td><td>transaction.failed</td></tr>
                    </tbody>
                </table>
            </x-ui.table-region>
        </section>

        <!-- Endpoints -->
        <section id="services" aria-labelledby="services-title" class="ss-card mt-6 p-5 sm:p-6">
            <h2 id="services-title" class="text-lg font-extrabold text-[var(--ss-ink)]">GET /services — Price list</h2>
            <p class="mt-2 text-sm text-[var(--ss-body)]">Active catalogue, tier-aware pricing.</p>
            <div class="ss-code mt-4" tabindex="0" role="region" aria-label="Services request example">
GET {{ config('app.url') }}/api/v2/services
Authorization: Bearer ss_live_…

→ {status: <span class="ss-code-string">"success"</span>, data: [{id, category, provider, type, name, size, unit, price_ngn}, …]}
            </div>
        </section>

        <section id="purchase" aria-labelledby="purchase-title" class="ss-card mt-6 p-5 sm:p-6">
            <h2 id="purchase-title" class="text-lg font-extrabold text-[var(--ss-ink)]">POST /purchase — Buy service</h2>
            <div class="mt-3 grid gap-4 md:grid-cols-2">
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.08em] text-[var(--ss-muted)]">Request</p>
                    <div class="ss-code mt-2" tabindex="0" role="region" aria-label="Purchase request example">{
  <span class="ss-code-method">"service_id"</span>: 12, <span class="ss-code-comment">// required</span>
  <span class="ss-code-method">"phone"</span>: <span class="ss-code-string">"08012345678"</span>, <span class="ss-code-comment">// data/airtime</span>
  <span class="ss-code-method">"amount"</span>: 1000, <span class="ss-code-comment">// airtime/electricity</span>
  <span class="ss-code-method">"meter_number"</span>: <span class="ss-code-string">"12345678901"</span>, <span class="ss-code-comment">// electricity</span>
  <span class="ss-code-method">"customer_name"</span>: <span class="ss-code-string">"John Doe"</span>, <span class="ss-code-comment">// electricity/cable</span>
  <span class="ss-code-method">"iuc_number"</span>: <span class="ss-code-string">"1234567890"</span>, <span class="ss-code-comment">// cable</span>
  <span class="ss-code-method">"quantity"</span>: 1, <span class="ss-code-comment">// education</span>
  <span class="ss-code-method">"external_ref"</span>: <span class="ss-code-string">"your-own-ref-123"</span> <span class="ss-code-comment">// optional idempotency</span>
}

<span class="ss-code-fg font-bold">Headers (optional but recommended):</span>
Idempotency-Key: your-own-ref-123 <span class="ss-code-comment">// prevents double debit on retry</span>
X-Simulate-Scenario: success <span class="ss-code-comment">// sandbox only</span></div>
                    <p class="mt-3 text-[11px] leading-relaxed text-[var(--ss-muted)]">Idempotency: send the same Idempotency-Key or external_ref within 24h → the original transaction is returned, no new debit. Header X-Idempotent-Replayed: true on replay.</p>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.08em] text-[var(--ss-muted)]">Response (success)</p>
                    <div class="ss-code mt-2" tabindex="0" role="region" aria-label="Purchase response example">{
  <span class="ss-code-method">"status"</span>: <span class="ss-code-string">"success"</span>,
  <span class="ss-code-method">"message"</span>: <span class="ss-code-string">"Data purchase delivered."</span>,
  <span class="ss-code-method">"transaction"</span>: {
    <span class="ss-code-method">"reference"</span>: <span class="ss-code-string">"DATA-AB12CD34EF"</span>,
    <span class="ss-code-method">"service"</span>: <span class="ss-code-string">"data"</span>,
    <span class="ss-code-method">"amount_ngn"</span>: 530.00,
    <span class="ss-code-method">"status"</span>: <span class="ss-code-string">"successful"</span>,
    <span class="ss-code-method">"recipient"</span>: {<span class="ss-code-method">"phone"</span>: <span class="ss-code-string">"080..."</span>}
  }
}</div>
                </div>
            </div>
            <p class="mt-4 text-xs text-[var(--ss-body)]">Failure → 422 with error_code: INELIGIBLE_LINE, INSUFFICIENT_PROVIDER_BALANCE, PROVIDER_TIMEOUT, VENDOR_DECLINED, INSUFFICIENT_USER_BALANCE</p>
        </section>

        <section id="status" aria-labelledby="status-title" class="ss-card mt-6 p-5 sm:p-6">
            <h2 id="status-title" class="text-lg font-extrabold text-[var(--ss-ink)]">GET /transactions/{reference}</h2>
            <p class="mt-2 text-sm text-[var(--ss-body)]">Lookup status. Works for both live and sandbox transactions.</p>
        </section>

        <section id="wallet" aria-labelledby="wallet-title" class="ss-card mt-6 p-5 sm:p-6">
            <h2 id="wallet-title" class="text-lg font-extrabold text-[var(--ss-ink)]">GET /wallet</h2>
            <p class="mt-2 text-sm text-[var(--ss-body)]">Balance check.</p>
            <div class="ss-code mt-3" tabindex="0" role="region" aria-label="Wallet response example">{ <span class="ss-code-method">"status"</span>: <span class="ss-code-string">"success"</span>, <span class="ss-code-method">"data"</span>: { <span class="ss-code-method">"main_balance_ngn"</span>: 12450.00, <span class="ss-code-method">"earning_balance_ngn"</span>: 0.00 } }</div>
        </section>

        <!-- Webhooks -->
        <section id="webhooks" aria-labelledby="webhooks-title" class="ss-card mt-6 p-5 sm:p-6">
            <h2 id="webhooks-title" class="text-lg font-extrabold text-[var(--ss-ink)]">Webhooks — Outgoing transaction status</h2>
            <p class="mt-2 text-sm text-[var(--ss-body)]">Every transaction result also fires an outgoing webhook to the reseller's registered endpoint, using the same classification as Part A, with a documented JSON payload shape.</p>
            <div class="mt-4 rounded-[var(--ss-radius-md)] bg-[var(--ss-warning-soft)] p-4 text-xs text-[var(--ss-warning-ink)]">
                <p class="font-bold">Delivery reliability</p>
                <ul class="mt-2 list-disc space-y-1 pl-4">
                    <li>Retry failed deliveries with backoff: 60s, 300s, 900s</li>
                    <li>Log failures (webhook_deliveries table)</li>
                    <li>If 3+ consecutive failures → WhatsApp alert to admin flagging the endpoint as unreachable</li>
                    <li>Queue via cron: <code>php artisan queue:work --stop-when-empty</code> every minute (cPanel compatible)</li>
                </ul>
            </div>
        </section>

        <section id="webhook-payload" aria-labelledby="payload-title" class="ss-card mt-6 p-5 sm:p-6">
            <h2 id="payload-title" class="text-lg font-extrabold text-[var(--ss-ink)]">Webhook Payload Schema</h2>
            <div class="ss-code mt-4" tabindex="0" role="region" aria-label="Webhook payload example">{
  <span class="ss-code-method">"event"</span>: <span class="ss-code-string">"transaction.successful"</span>, <span class="ss-code-comment">// or transaction.ineligible, transaction.provider_balance_low, transaction.failed</span>
  <span class="ss-code-method">"status"</span>: <span class="ss-code-string">"successful"</span>, <span class="ss-code-comment">// successful | ineligible_line | insufficient_provider_balance | failed</span>
  <span class="ss-code-method">"reference"</span>: <span class="ss-code-string">"DATA-AB12CD34EF"</span>,
  <span class="ss-code-method">"external_reference"</span>: <span class="ss-code-string">"your-own-ref-123"</span>,
  <span class="ss-code-method">"service_type"</span>: <span class="ss-code-string">"data"</span>,
  <span class="ss-code-method">"amount"</span>: 530.00,
  <span class="ss-code-method">"total_debited"</span>: 530.00,
  <span class="ss-code-method">"provider"</span>: <span class="ss-code-string">"mtn"</span>,
  <span class="ss-code-method">"recipient"</span>: {<span class="ss-code-method">"phone"</span>: <span class="ss-code-string">"08012345678"</span>, <span class="ss-code-method">"network"</span>: <span class="ss-code-string">"MTN"</span>},
  <span class="ss-code-method">"timestamp"</span>: <span class="ss-code-string">"2026-09-16T12:00:00Z"</span>,
  <span class="ss-code-method">"error_code"</span>: null, <span class="ss-code-comment">// INELIGIBLE_LINE | INSUFFICIENT_PROVIDER_BALANCE | VENDOR_DECLINED etc.</span>
  <span class="ss-code-method">"is_sandbox"</span>: false,
  <span class="ss-code-method">"idempotency_key"</span>: <span class="ss-code-string">"DATA-AB12CD34EF-transaction.successful"</span>
}

<span class="ss-code-fg font-bold">Headers:</span>
X-SwiftSub-Signature: &lt;HMAC-SHA256(payload, secret)&gt;
X-SwiftSub-Event: transaction.successful</div>
        </section>

        <section id="webhook-mgmt" aria-labelledby="webhook-mgmt-title" class="ss-card mt-6 p-5 sm:p-6">
            <h2 id="webhook-mgmt-title" class="text-lg font-extrabold text-[var(--ss-ink)]">Webhook Management</h2>
            <div class="mt-4 space-y-3 font-mono text-xs">
                <div class="ss-code"><p class="font-bold"><span class="ss-code-method">POST</span> /api/v2/webhooks</p><p class="mt-1">{<span class="ss-code-method">"url"</span>: <span class="ss-code-string">"https://yourapp.com/webhooks/swiftsub"</span>, <span class="ss-code-method">"events"</span>: [<span class="ss-code-string">"transaction.successful"</span>,<span class="ss-code-string">"transaction.failed"</span>] } → returns secret whsec_…</p></div>
                <div class="ss-code"><p class="font-bold"><span class="ss-code-method">GET</span> /api/v2/webhooks</p><p>List your endpoints</p></div>
                <div class="ss-code"><p class="font-bold"><span class="ss-code-method">DELETE</span> /api/v2/webhooks/{id}</p><p>Delete endpoint</p></div>
                <div class="ss-code"><p class="font-bold"><span class="ss-code-method">POST</span> /api/v2/webhooks/{id}/test</p><p>Send test payload</p></div>
                <div class="ss-code"><p class="font-bold"><span class="ss-code-method">GET</span> /api/v2/webhooks/deliveries</p><p>Recent delivery logs (50 latest)</p></div>
            </div>
        </section>

        <section id="webhook-security" aria-labelledby="webhook-security-title" class="ss-card mt-6 p-5 sm:p-6">
            <h2 id="webhook-security-title" class="text-lg font-extrabold text-[var(--ss-ink)]">Verifying Signatures</h2>
            <p class="mt-2 text-sm text-[var(--ss-body)]">Each webhook includes X-SwiftSub-Signature = HMAC-SHA256(JSON payload, secret). Verify it to ensure authenticity.</p>
            <div class="ss-code mt-4" tabindex="0" role="region" aria-label="Signature verification example"><span class="ss-code-comment">// Node.js example</span>
const crypto = require(<span class="ss-code-string">'crypto'</span>);
const sig = req.headers[<span class="ss-code-string">'x-swiftsub-signature'</span>];
const expected = crypto.createHmac(<span class="ss-code-string">'sha256'</span>, secret).update(JSON.stringify(req.body)).digest(<span class="ss-code-string">'hex'</span>);
if (sig !== expected) throw new Error(<span class="ss-code-string">'Invalid signature'</span>);

<span class="ss-code-comment">// PHP</span>
$sig = $_SERVER[<span class="ss-code-string">'HTTP_X_SWIFTSUB_SIGNATURE'</span>];
$expected = hash_hmac(<span class="ss-code-string">'sha256'</span>, json_encode($payload), $secret);
if (!hash_equals($expected, $sig)) die(<span class="ss-code-string">'Invalid'</span>);</div>
        </section>

        <section id="errors" aria-labelledby="errors-title" class="ss-card mt-6 p-5 sm:p-6">
            <h2 id="errors-title" class="text-lg font-extrabold text-[var(--ss-ink)]">Error Codes &amp; Classification</h2>
            <p class="mt-2 text-sm text-[var(--ss-body)]">NotificationBotService classifies using deterministic PHP logic (NOT an LLM).</p>
            <x-ui.table-region label="Error codes and classification" class="mt-4">
                <table>
                    <thead><tr><th>Outcome</th><th>Customer Message</th><th>Admin Alert</th><th>Webhook</th></tr></thead>
                    <tbody>
                        <tr><td class="font-bold text-[var(--ss-primary-ink)]">successful</td><td>Confirmation with amount, network, ref</td><td>Log only</td><td>transaction.successful</td></tr>
                        <tr><td class="font-bold text-[var(--ss-warning-ink)]">ineligible_line</td><td>Clear reason: number not eligible</td><td>Log</td><td>transaction.ineligible + INELIGIBLE_LINE</td></tr>
                        <tr><td class="font-bold text-[var(--ss-danger-ink)]">insufficient_provider_balance</td><td>Generic "processing delay" (hide real reason)</td><td>SYNC WhatsApp admin with real reason</td><td>transaction.provider_balance_low</td></tr>
                        <tr><td class="font-bold text-[var(--ss-body)]">failed</td><td>Generic failure + refunded</td><td>Log full payload</td><td>transaction.failed + VENDOR_DECLINED etc.</td></tr>
                    </tbody>
                </table>
            </x-ui.table-region>
        </section>

        <div class="mt-8 rounded-[var(--ss-radius-xl)] bg-[var(--ss-brand)] p-6 text-[var(--ss-on-brand)]">
            <p class="font-bold">Need help integrating?</p>
            <p class="mt-2 text-sm text-[var(--ss-on-brand)]/85">Use sandbox keys to test all scenarios without spending. Webhooks retry automatically. Admin gets a WhatsApp alert if your endpoint fails 3+ times.</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <x-ui.button href="{{ route('pricing') }}" variant="outline" class="border-transparent bg-[var(--ss-on-brand)] text-[var(--ss-brand)] hover:bg-white/90 hover:text-[var(--ss-brand)]">Get API Keys</x-ui.button>
                <x-ui.button href="/" variant="ghost" class="text-[var(--ss-on-brand)] hover:bg-white/10 hover:text-[var(--ss-on-brand)]">Back to home</x-ui.button>
            </div>
        </div>

        <p class="mt-8 text-center text-xs text-[var(--ss-muted)]">SwiftSub API v2 • Lagos, Nigeria • Built with Laravel • Docs generated from actual routes/controllers</p>
    </div>
</main>

<footer class="border-t border-[var(--ss-border)] bg-[var(--ss-surface)]">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-4 text-[11px] text-[var(--ss-muted)] sm:px-6">
        <span>© 2026 SwiftSub Technologies</span>
        <span class="flex items-center gap-1">
            <a href="{{ route('terms') }}" class="inline-flex min-h-[44px] items-center px-2 text-[var(--ss-body)] hover:underline">Terms</a> ·
            <a href="{{ route('privacy') }}" class="inline-flex min-h-[44px] items-center px-2 text-[var(--ss-body)] hover:underline">Privacy</a>
        </span>
    </div>
</footer>

</body>
</html>
