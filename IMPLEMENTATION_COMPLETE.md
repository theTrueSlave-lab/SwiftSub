# SwiftSub — Implementation Complete: Landing + Notifications + API v2

**Date:** 2026-09-16 (Africa/Lagos)  
**Host:** Truehost cPanel shared hosting (no persistent workers)  
**Stack:** Laravel, Tailwind (brand #142464, accent #1fa55a), SQLite/MySQL, PaymentPoint, Meta WhatsApp Cloud API v20.0

---

## ✅ What Was Built (Your 3 Priorities)

### 1. Public Landing Page + SEO (2-3 days) — Biggest Gap

**Problem:** "/" required auth, no public page, traffic silently thrown away, no SEO.

**Solution:**
- `LandingController` at "/" — guest sees marketing landing, auth user redirected to "/dashboard"
- Dashboard moved to "/dashboard" (same name, new path) + "/home" redirect for compat
- Landing reuses existing design system: Tailwind, rounded-3xl, shadow-card/float, brand-800, accent-500
- Sections: hero with DVA mock, trust logos, 5 services (Data, Airtime, Electricity, Cable, Education), how-it-works with two-phase explanation, API v2 teaser, FAQ, CTA, footer
- SEO: meta title/description/keywords/canonical/robots, OG, Twitter, JSON-LD Organization + Product + FAQPage, theme-color, PWA meta
- `sitemap.xml` dynamic, `robots.txt` (allows /, disallows admin/wallet/transactions, points to sitemap), `/api-docs` HTML

**Files:**
- Created: `app/Http/Controllers/LandingController.php`, `resources/views/landing/index.blade.php`, `resources/views/landing/sitemap.blade.php`, `resources/views/api-docs/index.blade.php`, `public/robots.txt`
- Modified: `routes/web.php`

---

### 2. Transaction Notifications (1-2 days) — Cuts Support Load

**Goal:** Purchase success/failure + deposit arrival via WhatsApp (email now, PWA push next, WhatsApp later per original, but WhatsApp implemented as per STEP).

**Classification (deterministic PHP, NOT LLM):**
- VendorRouterService returns `['successful' => bool, 'payload' => [...]]` — payload shapes vary per driver (alrahuz, maskawa, bilaldasub, afrisub, generic)
- `NotificationBotService::classify()`:
  1. If Transaction status == successful → SUCCESS
  2. Else if payload contains "insufficient balance", "low balance", "wallet balance low", "balance 0.0", etc. (scans payload + attempts + routing.failed_over_from) → INSUFFICIENT_PROVIDER_BALANCE
  3. Else if contains "ineligible", "not eligible", "invalid number", "barred", "plan not available", etc. → INELIGIBLE_LINE
  4. Else → FAILED

**Customer messages (queued):**
- Success: ✅ "MTN 1GB of ₦530 to 080... successful! Ref: DATA-... Thanks..."
- Ineligible: ⚠️ "number not eligible for selected plan... Reason: ... Ref: ... wallet NOT debited (auto-refunded)"
- Insufficient provider balance: ⏳ Generic "processing delay... auto-refunded... try again in few minutes" (DO NOT expose real reason)
- Failed: ❌ Generic failure + refunded + contact support with ref

**Admin alerts (synchronous immediate):**
- Insufficient provider balance: 🚨 ADMIN ALERT with real reason, provider, ref, user_id, payload snippet, time, action "Fund provider wallet ASAP!"
- Webhook unreachable (3+ consecutive fails): 🚨 ADMIN ALERT with endpoint URL, failures, last failure time
- Generic failures: Log::error full payload for debugging (not WhatsApp to avoid spam)

**Shared hosting:**
- `QUEUE_CONNECTION=database` + cron `* * * * * php artisan queue:work --stop-when-empty`
- Customer confirmations + webhook retries = queued (cron)
- Admin alerts = synchronous direct `sendToAdmin()` (no queue)
- Never breaks transaction flow: every notifier call try/catch + Log

**Files:**
- Created: `config/swiftsub.php`, `app/Services/WhatsApp/WhatsAppNotifier.php`, `app/Services/WhatsApp/NotificationBotService.php`, `app/Jobs/SendCustomerWhatsAppJob.php`, `app/Jobs/GenerateFriendlyMessageJob.php`
- Modified: `app/Http/Controllers/Services/AbstractServiceController.php`, `app/Http/Controllers/Api/V1/ResellerApiController.php`, `app/Http/Controllers/PaymentPointWebhookController.php`, `app/Http/Controllers/MonnifyWebhookController.php`, `.env.example`

**Optional LLM friendly tone:**
- `GenerateFriendlyMessageJob` — if `WHATSAPP_LLM_ENABLED=true` + `OPENAI_API_KEY`, rewrites success message in friendly Nigerian tone, queued async 5s delay, fallback to static if fails/timeout. Does NOT decide branch.

---

### 3. API v2: Webhooks + Public Docs + Sandbox (1 week) — B2B Differentiator

**Goal:** Outgoing webhooks, public docs, sandbox/test environment.

**Webhook Dispatch:**
- `WebhookEndpoint` model: user_id, url (https only), secret whsec_…, is_active, consecutive_failures, last_failure/success, events (nullable = all)
- `WebhookDelivery` model: endpoint_id, transaction_id, event, payload (json), response_status/body, attempts, status (pending/delivered/failed/retrying)
- `WebhookDispatcher::dispatch()` — called from NotificationBotService after every transaction:
  - Finds active endpoints for user
  - Builds documented payload: event, status, reference, external_reference, service_type, amount, total_debited, provider, recipient, timestamp, error_code, is_sandbox, idempotency_key
  - Maps outcome to event: successful→transaction.successful, ineligible→transaction.ineligible, insufficient→transaction.provider_balance_low, failed→transaction.failed
  - Creates delivery + dispatches SendWebhookJob
  - HMAC: `hash_hmac('sha256', json_encode(payload), secret)` → header X-SwiftSub-Signature
- `SendWebhookJob`: timeout 10s, tries 4, backoff [60,300,900] (matches cPanel 1-min cron), posts with X-SwiftSub-Signature + X-SwiftSub-Event, marks success (resets failures) or failure (increments, retry), on permanent failure → `checkAndAlertFailingEndpoint()` → sync WhatsApp admin alert

**Sandbox/Test Mode:**
- `ApiKey` extended: is_sandbox bool, supports ss_test_… (sandbox) + ss_live_… (live), `issue()` generates appropriate prefix, `findActive()` accepts both
- `SandboxSimulator`: simulates 4 scenarios without touching VendorRouterService or spending balance:
  - `success` → successful true, status success, external_reference SND-..., sandbox true
  - `ineligible` → successful false, outcome ineligible_line, error "Number not eligible...", auto_reversed true
  - `insufficient_balance` → successful false, outcome insufficient_provider_balance, error " insufficient balance  ₦0.0 " (matches live Alrahuz shape), auto_reversed
  - `failure` → successful false, outcome failed, error "Simulated vendor failure — timeout"
- Trigger via header `X-Simulate-Scenario` or query `?simulate=` — normalized with aliases
- `createSandboxTransaction()` creates Transaction with total_debited 0.00, status successful/refunded, recipient_details sandbox=true, no wallet impact
- ResellerApiV2Controller branches: if is_sandbox → simulate + create sandbox tx + still fire notifier + webhooks (E2E test)

**API v2 Endpoints (routes/api.php):**
- `GET /api/v2/services` — price list, tier-aware, meta sandbox flag
- `POST /api/v2/purchase` — buy, supports live + sandbox + X-Simulate-Scenario, same validation as v1, returns transaction + webhook meta
- `GET /api/v2/transactions/{reference}` — lookup, meta is_sandbox
- `GET /api/v2/wallet` — balance
- `GET /api/v2/webhooks` — list endpoints
- `POST /api/v2/webhooks` — register {url: https://..., events: [...]}, returns secret whsec_… (save once), max 3 per user
- `DELETE /api/v2/webhooks/{id}` — delete
- `POST /api/v2/webhooks/{id}/test` — sends webhook.test
- `GET /api/v2/webhooks/deliveries` — 50 latest logs

**Auth:**
- `ApiV2Auth` middleware: Bearer ss_live_… or ss_test_…, Tier 3 gate, 60/min rate limit, sets is_sandbox attribute
- Registered in `bootstrap/app.php` as `api.v2.key`

**Docs:**
- `docs/API_V2.md` — markdown stub: routes, request/response examples, webhook payload schema, sandbox usage, signature verification (Node + PHP), error codes, based on actual routes/controllers
- `resources/views/api-docs/index.blade.php` — HTML docs at /api-docs (public), same content styled with Tailwind, sidebar nav

**Files:**
- Created: `app/Models/WebhookEndpoint.php`, `app/Models/WebhookDelivery.php`, `database/migrations/2026_09_16_000200_create_webhook_tables_and_api_key_sandbox.php`, `app/Services/ApiV2/WebhookDispatcher.php`, `app/Services/ApiV2/SandboxSimulator.php`, `app/Jobs/SendWebhookJob.php`, `app/Http/Middleware/ApiV2Auth.php`, `app/Http/Controllers/Api/V2/ResellerApiV2Controller.php`, `app/Http/Controllers/Api/V2/WebhookController.php`, `docs/API_V2.md`, `docs/IMPLEMENTATION_SUMMARY.md`
- Modified: `routes/api.php`, `bootstrap/app.php`, `app/Models/ApiKey.php`, `app/Http/Controllers/ApiKeyController.php`, `resources/views/pages/pricing.blade.php`

---

## Shared Infrastructure (Part C)

- WhatsAppNotifier wraps Meta Cloud API: `sendToCustomer($phone, $message)` + `sendToAdmin($message)`, config from .env not hardcoded, phone normalization, masking, logging
- Customer wording optional LLM via `GenerateFriendlyMessageJob`, queued/async, fallback to static
- Sensitive admin alerts synchronous immediate (no cron)
- cPanel 1-min cron for customer messages + webhook retries, admin alerts direct
- Error handling + logging (Log facade) so failed WhatsApp/webhook never breaks transaction flow
- Clean Laravel code matching existing conventions (services, jobs, models, middleware, controllers, Blade)

---

## .env Additions (See .env.example)

```
QUEUE_CONNECTION=database
WHATSAPP_ENABLED=false
WHATSAPP_CLOUD_TOKEN=EAA...
WHATSAPP_PHONE_NUMBER_ID=123...
WHATSAPP_API_VERSION=v20.0
WHATSAPP_ADMIN_NUMBER=234...
WHATSAPP_USE_TEMPLATES=false
WHATSAPP_LLM_ENABLED=false
OPENAI_API_KEY=sk-...
NOTIFY_CUSTOMER_WHATSAPP=true
NOTIFY_DEPOSIT_WHATSAPP=true
WEBHOOKS_ENABLED=true
WEBHOOK_TIMEOUT=10
WEBHOOK_MAX_FAILURES=3
API_V2_ENABLED=true
API_V2_SANDBOX_ENABLED=true
```

---

## cPanel Cron (Truehost)

cPanel → Cron Jobs → Add:

```
* * * * * /usr/bin/php /home/cpaneluser/swiftsub/artisan queue:work --stop-when-empty >> /dev/null 2>&1
```

Replace /home/cpaneluser/swiftsub with your actual path (shown in File Manager).

Also ensure `php artisan queue:table` already migrated (jobs table exists).

---

## Testing Checklist

1. `php artisan migrate` — creates webhook tables, adds is_sandbox
2. Set `QUEUE_CONNECTION=database` + cron
3. Landing: visit "/" as guest → landing, as auth → redirect to /dashboard, check /sitemap.xml, /robots.txt, /api-docs
4. Create sandbox key (Pricing → type Sandbox) → ss_test_...
5. Register webhook: `POST /api/v2/webhooks` with https://webhook.site/...
6. `POST /api/v2/purchase` with ss_test_... + header `X-Simulate-Scenario: success` → check webhook.site for HMAC-verified payload
7. Test ineligible, insufficient_balance, failure scenarios → verify customer message wording (generic delay for insufficient) + admin alert log
8. Create live key ss_live_... → real purchase (small amount) → check wallet debit, vendor call, success notification queued, webhook delivered
9. Simulate webhook failure (invalid URL) 3 times → admin should get WhatsApp alert (if enabled) + logs
10. Deposit: trigger PaymentPoint simulate-deposit → check deposit WhatsApp queued

---

## What Can Be Split Into Separate Task (Per Your Note)

- Email notifications (currently WhatsApp only, but config ready)
- PWA push notifications (infra already in sw.js, needs subscription table + VAPID)
- Admin UI for webhook deliveries (currently API only)
- Postman collection
- WhatsApp template approval for first message outside 24h window (currently plain text, works within window)

All core requested features are in this drop and follow existing Laravel conventions.

---

## Next Steps for You

1. Review `docs/API_V2.md` and `/api-docs` HTML, refine wording
2. Set WhatsApp Cloud API credentials in cPanel .env + enable
3. Deploy modified files to Truehost (via DEPLOY-FROM-ZIP.sh or manual)
4. Run migrations on production
5. Set cron
6. Test sandbox E2E before going live with resellers
