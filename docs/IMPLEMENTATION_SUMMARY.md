# SwiftSub Implementation Summary — Landing + Notifications + API v2

Date: 2026-09-16 (Africa/Lagos)
Priorities implemented: Public landing + SEO (2-3d), Transaction notifications (1-2d), API v2 webhooks + docs + sandbox (1 week)

---

## PART 0 — Public Landing Page + SEO (Priority 1)

**Why biggest gap:** Traffic was silently thrown away — "/" required auth, no public page, no SEO, no conversion.

**Files created:**
- `app/Http/Controllers/LandingController.php` — public index + sitemap.xml, redirects auth users to dashboard
- `resources/views/landing/index.blade.php` — full Tailwind landing, reuses design system (brand-800 #142464, accent-500 #1fa55a, rounded-3xl, shadow-card/float), sections: hero, trust logos, 5 services, how-it-works, API v2 teaser, FAQ with schema, CTA, footer
- `resources/views/landing/sitemap.blade.php` — dynamic XML sitemap
- `resources/views/api-docs/index.blade.php` — public HTML docs (also markdown in docs/API_V2.md)
- `public/robots.txt` — allows /, disallows /admin/, /wallet/, etc., points to sitemap

**Files modified:**
- `routes/web.php` — "/" now public landing (name landing), "/dashboard" is authenticated dashboard (was "/"), "/sitemap.xml", "/api-docs", "/robots.txt" added, "/home" redirect kept
- SEO meta: title, description, keywords, canonical, robots, OG, Twitter, JSON-LD Organization + Product + FAQPage, theme-color

**How it hooks:**
- Guest hits "/" → sees landing → CTA to /register or /login
- Auth user hits "/" → LandingController redirects to dashboard (no marketing for logged-in)
- Google crawls sitemap.xml, robots.txt, structured data

**Deploy check:**
- Ensure `config('app.url')` is correct for canonical + sitemap
- No extra build — uses existing `public/css/tailwind.css` + `app.css`

---

## PART A — End-user Transaction Notifications

**Goal:** Cut support load immediately — purchase success/failure + deposit arrival via WhatsApp (email now, PWA push next, WhatsApp later per original note, but implemented WhatsApp as per STEP).

**Files created:**
- `config/swiftsub.php` — central config for whatsapp, notifications, webhooks, api_v2
- `app/Services/WhatsApp/WhatsAppNotifier.php` — wraps Meta Cloud API v20.0, `sendToCustomer(phone, message)` (queued path) + `sendToAdmin(message)` (sync immediate), phone normalization (0803 → 234803), masking, error logging never breaks flow
- `app/Services/WhatsApp/NotificationBotService.php` — deterministic classifier (NO LLM decides branch), 4 outcomes:
  - successful → confirmation with amount, network/provider, reference
  - ineligible_line → clear reason (number not eligible)
  - insufficient_provider_balance → generic "processing delay" to customer, real reason as sensitive alert to admin WhatsApp only (sync)
  - failed → generic failure + log full payload for admin
  - Also `handleDeposit()` for PaymentPoint/Monnify
- `app/Jobs/SendCustomerWhatsAppJob.php` — queued, tries 3, backoff 60s, cron every minute, updates transaction payload with notification status
- `app/Jobs/GenerateFriendlyMessageJob.php` — optional LLM rewrite for friendlier tone, queued async, fallback to static if fails/timeout, only for successful (does NOT affect classification)

**Files modified:**
- `app/Http/Controllers/Services/AbstractServiceController.php` — injects NotificationBotService, calls `handle()` after `markSuccessful()` and `reverseFailure()`, try/catch so notifier never breaks purchase
- `app/Http/Controllers/Api/V1/ResellerApiController.php` — same notification hook for API v1 purchases
- `app/Http/Controllers/PaymentPointWebhookController.php` — after idempotent credit, calls `handleDeposit()` (outside DB tx), logs, queued
- `app/Http/Controllers/MonnifyWebhookController.php` — same deposit notification
- `.env.example` — added WHATSAPP_CLOUD_TOKEN, PHONE_NUMBER_ID, ADMIN_NUMBER, ENABLED, LLM flags, NOTIFY_*, WEBHOOK_*, API_V2_*

**Classification logic (deterministic PHP):**
```php
flattenPayload() = json_encode(payload + attempts + routing.failed_over_from)
if status == successful → SUCCESS
else if contains "insufficient balance", "low balance", "wallet balance low", etc. → INSUFFICIENT_PROVIDER_BALANCE
else if contains "ineligible", "not eligible", "invalid number", "barred", "plan not available", etc. → INELIGIBLE
else → FAILED
```
Order matters: insufficient checked before ineligible (higher sensitivity). Looks at `attempts` array for pool failures.

**Shared hosting constraint:**
- `QUEUE_CONNECTION=database` (not sync) in .env.example
- cPanel cron: `* * * * * /usr/bin/php /home/cpaneluser/swiftsub/artisan queue:work --stop-when-empty >> /dev/null 2>&1`
- Customer messages + webhook retries = queued path (cron)
- Admin alerts (insufficient balance, webhook unreachable) = synchronous immediate via `sendToAdmin()`

**Error handling:**
- Every notifier call wrapped in try/catch + Log::error
- WhatsApp failures logged with masked phone, never throw
- Failed WhatsApp never breaks transaction flow

---

## PART B — API v2 / B2B Integration (1-week scope)

**Goal:** B2B differentiator — webhooks + public docs + sandbox.

**Files created:**
- `app/Models/WebhookEndpoint.php` — user_id, url (https), secret (whsec_…), is_active, consecutive_failures, last_failure/success, events (nullable = all)
- `app/Models/WebhookDelivery.php` — endpoint_id, transaction_id, event, payload (json), response_status/body, attempts, status (pending/delivered/failed/retrying)
- `database/migrations/2026_09_16_000200_create_webhook_tables_and_api_key_sandbox.php` — adds is_sandbox to api_keys + creates webhook tables
- `app/Services/ApiV2/WebhookDispatcher.php` — `dispatch(Transaction, outcome, payload)`:
  - Finds active endpoints for user
  - Builds documented JSON payload: event, status, reference, external_reference, service_type, amount, total_debited, provider, recipient, timestamp, error_code, is_sandbox, idempotency_key
  - Maps outcome to event: successful→transaction.successful, ineligible→transaction.ineligible, insufficient→transaction.provider_balance_low, failed→transaction.failed
  - Creates WebhookDelivery + dispatches SendWebhookJob
  - `signPayload()` = HMAC-SHA256(payload, secret)
  - `checkAndAlertFailingEndpoint()` → if 3+ consecutive fails, sync WhatsApp admin alert
- `app/Jobs/SendWebhookJob.php` — timeout 10s, tries 4, backoff [60,300,900], posts with X-SwiftSub-Signature + X-SwiftSub-Event, marks success/failure, retry logic, admin alert on permanent failure
- `app/Services/ApiV2/SandboxSimulator.php` — simulates 4 scenarios without touching VendorRouterService or wallet:
  - success, ineligible, insufficient_balance, failure
  - Via header X-Simulate-Scenario or ?simulate=
  - Returns same shape as VendorRouterService::execute() + creates sandbox Transaction with total_debited 0.00
- `app/Http/Middleware/ApiV2Auth.php` — supports ss_live_… + ss_test_…, Tier 3 gate, 60/min rate limit, sets request->is_sandbox
- `app/Http/Controllers/Api/V2/ResellerApiV2Controller.php` — services, purchase (live + sandbox branches), status, wallet
- `app/Http/Controllers/Api/V2/WebhookController.php` — index, store (https only, max 3), destroy, deliveries (50 latest), test (sends webhook.test)
- `routes/api.php` — added v2 group with api.v2.key middleware
- `bootstrap/app.php` — registered alias api.v2.key
- `app/Models/ApiKey.php` — updated: is_sandbox field, issue() supports sandbox (ss_test_…), findActive() accepts both prefixes, scopes sandbox/live
- `app/Http/Controllers/ApiKeyController.php` — store now accepts type=live|sandbox, generates appropriate key
- `resources/views/pages/pricing.blade.php` — UI for live vs sandbox keys, shows SANDBOX/LIVE badge, webhook quickstart, v2 curl examples
- `docs/API_V2.md` — first-pass markdown docs: routes, request/response examples, webhook payload schema, sandbox instructions, signature verification (Node + PHP), error codes
- `resources/views/api-docs/index.blade.php` — HTML docs at /api-docs

**Sandbox design:**
- Flag or separate API key tier: `is_sandbox` bool on api_keys, ss_test_… prefix
- Lets developers hit same endpoints with simulated responses (success, insufficient balance, ineligible line, failure) without touching real VendorRouterService or spending real provider balance
- Webhooks still fire so E2E handling can be tested
- Transaction created with sandbox=true, total_debited 0.00, no wallet impact

**Webhook delivery reliability:**
- Retry failed deliveries with backoff, log failures
- If reseller's webhook fails repeatedly (3+ consecutive) → bot sends WhatsApp alert to admin flagging endpoint as unreachable

**Docs:**
- Markdown stub in docs/API_V2.md + HTML at /api-docs
- Based on actual routes/controllers built

---

## PART C — Shared Infrastructure

- WhatsAppNotifier: sendToCustomer + sendToAdmin, config in .env, not hardcoded
- Customer messages: optional LLM wording via GenerateFriendlyMessageJob, queued/async, fallback to static if fails/timeout
- Sensitive admin alerts: synchronous immediate (sendToAdmin), not via cron queue
- cPanel 1-min cron: customer confirmations + webhook retries = queued, admin alerts = direct
- Error handling + logging (Log facade) so failed WhatsApp/webhook never breaks transaction flow
- Clean Laravel code matching existing conventions (services, jobs, models, middleware, controllers)

---

## Files Created or Modified (Full List)

**Created:**
- app/Http/Controllers/LandingController.php
- resources/views/landing/index.blade.php
- resources/views/landing/sitemap.blade.php
- resources/views/api-docs/index.blade.php
- config/swiftsub.php
- app/Services/WhatsApp/WhatsAppNotifier.php
- app/Services/WhatsApp/NotificationBotService.php
- app/Jobs/SendCustomerWhatsAppJob.php
- app/Jobs/GenerateFriendlyMessageJob.php
- app/Models/WebhookEndpoint.php
- app/Models/WebhookDelivery.php
- database/migrations/2026_09_16_000200_create_webhook_tables_and_api_key_sandbox.php
- app/Services/ApiV2/WebhookDispatcher.php
- app/Services/ApiV2/SandboxSimulator.php
- app/Jobs/SendWebhookJob.php
- app/Http/Middleware/ApiV2Auth.php
- app/Http/Controllers/Api/V2/ResellerApiV2Controller.php
- app/Http/Controllers/Api/V2/WebhookController.php
- public/robots.txt
- docs/API_V2.md
- docs/IMPLEMENTATION_SUMMARY.md

**Modified:**
- routes/web.php (landing, sitemap, api-docs, robots, dashboard moved to /dashboard)
- routes/api.php (added v2 group)
- bootstrap/app.php (added api.v2.key alias)
- app/Http/Controllers/Services/AbstractServiceController.php (inject notifier, call handle)
- app/Http/Controllers/Api/V1/ResellerApiController.php (inject notifier)
- app/Http/Controllers/PaymentPointWebhookController.php (deposit notification)
- app/Http/Controllers/MonnifyWebhookController.php (deposit notification)
- app/Models/ApiKey.php (sandbox support)
- app/Http/Controllers/ApiKeyController.php (type param)
- resources/views/pages/pricing.blade.php (live/sandbox UI)
- .env.example (WhatsApp, notifications, webhooks, api v2)
- public/robots.txt (also route in web.php)

---

## How Each Part Hooks Into Existing System

1. **Landing:** Free-standing public route, no auth, reuses Tailwind. Existing "/" dashboard moved to "/dashboard" — auth users redirected from landing to dashboard. SEO via meta + sitemap + robots + JSON-LD.

2. **Notifications:** Hooks after wallet settlement (markSuccessful/reverseFailure) in AbstractServiceController and ResellerApiController, and after deposit credit in webhook controllers. Uses same classification as webhooks for consistency. Queue via database + cron, admin alerts sync.

3. **Webhooks:** Hooks via NotificationBotService → WebhookDispatcher → SendWebhookJob. Every transaction (web or API) that has user endpoints triggers delivery. Secret per endpoint, HMAC header, retry, admin alert.

4. **Sandbox:** Hooks via ApiV2Auth detecting ss_test_… keys → ResellerApiV2Controller branches to SandboxSimulator instead of VendorRouterService, creates fake transaction, still fires notifier + webhooks.

5. **Docs:** Based on actual routes/controllers, markdown for you to refine, HTML at /api-docs for quick publish.

---

## cPanel Truehost Setup (After Deploy)

1. `.env`: set `QUEUE_CONNECTION=database`, `WHATSAPP_ENABLED=true`, `WHATSAPP_CLOUD_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID`, `WHATSAPP_ADMIN_NUMBER`
2. `php artisan migrate` (creates webhook tables, adds is_sandbox)
3. `php artisan queue:table` if not already (jobs table exists)
4. cPanel → Cron Jobs → Add: `* * * * * /usr/bin/php /home/youruser/swiftsub/artisan queue:work --stop-when-empty >> /dev/null 2>&1`
5. Test: create sandbox key, register https webhook (e.g. webhook.site), POST /api/v2/purchase with X-Simulate-Scenario: success, check delivery logs
6. Fund provider wallets, set live keys, test insufficient balance scenario → admin should get WhatsApp alert synchronously

---

## What Still Needs Splitting (If Needed)

- Email notifications (currently WhatsApp only) — add Mailable + job
- PWA push notifications — infra already in (service worker), needs push subscription table + VAPID keys
- Admin UI for webhook deliveries (currently API only)
- Postman collection generation
- Real WhatsApp template approval for first message outside 24h window (currently plain text)

All core requested features are in this drop and follow existing Laravel conventions.
