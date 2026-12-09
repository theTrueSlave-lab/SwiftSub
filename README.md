# SwiftSub — VTU Platform (Laravel 13 · Blade · Tailwind · PaymentPoint)

SwiftSub is a high-throughput Virtual Top-Up platform supporting **exactly five services** —
**Buy Data, Buy Airtime, Cable TV, Electricity Bills, Education Pins** — with automated wallet
funding through **PaymentPoint dedicated virtual accounts** and webhooks.

```
 User ──transfer──▶ PaymentPoint DVA ──HMAC webhook──▶ /webhook/paymentpoint
                                                        │ idempotency wall
                                                        ▼
                                              WalletService::creditDeposit()
                                              wallets.main_balance ▲
                                              ledger_entries (immutable credit)

 User ──purchase──▶ [ProtectPinAttempts] ──▶ ServiceController
                                               │ PHASE 1: DB::transaction( lockForUpdate,
                                               │          debit, ledger, tx=pending )
                                               │ PHASE 2: VendorRouterService (HTTP, no locks)
                                               ▼
                                    successful ─────────► tx=successful
                                    failed ─────────────► tx=failed + auto_reversal credit
```

---

## 1 · Quick start

```bash
composer install
cp .env.example .env            # then set DB + keys (see §5)
php artisan key:generate
touch database/database.sqlite  # sqlite by default; MySQL works unchanged
php artisan migrate --seed      # 77 seeded services + demo account + sandbox VA

php artisan serve               # http://127.0.0.1:8000
```

**Demo login** — `demo@swiftsub.ng` / `password` · **Transaction PIN** `1234`
**Admin login** — `admin@swiftsub.ng` / `admin123` → `/admin` (Tier 3, PIN `1234`)

### Exercise the money pipeline locally

```bash
# Simulated PaymentPoint bank transfer → webhook → wallet credit (₦5,000)
php artisan paymentpoint:simulate-deposit demo@swiftsub.ng 5000

# Replay the SAME gateway reference — 200 OK but the wallet is NOT re-credited
php artisan paymentpoint:simulate-deposit demo@swiftsub.ng 5000 --reference=PP-TRF-42

# Unsigned replay — rejected with 401
php artisan paymentpoint:simulate-deposit demo@swiftsub.ng 5000 --insecure
```

Run the test suite (8 tests / 33 assertions — webhook HMAC, idempotency, two-phase
purchase, auto-reversal, PIN lockout, insufficient funds):

```bash
php artisan test
```

---

## 2 · Frontend (Part 1 of the spec)

| Requirement | Where |
|---|---|
| Brand styling from logo (navy `#142464` + green `#1fa55a` scale) | `resources/views/layouts/app.blade.php` (Tailwind config) |
| Dark / Light mode toggle (header + settings, persisted) | `public/js/app.js` → `Alpine.store('theme')`, `resources/views/pages/profile.blade.php` |
| Floating support chat widget | layout footer — “Say hi to start a conversation. Our team will reply right here.” |
| Notification drawer (“All caught up!”) | layout header bell dropdown |
| Mobile-first card UI, sidebar drawer | layout (`MAIN` / `PAY & RECHARGE` / `TRANSACTIONS` / `ACCOUNT` blocks + `Get more on the app — Download The App` promo card) |
| Greeting + TIER badge + “Verify your account” | layout header (e.g. *“Good afternoon, Simplicit”*) |
| PaymentPoint DVA funding box (bank / number / name + copy) | `dashboard.blade.php` |
| WhatsApp banner (“Buy directly on WhatsApp — Chat with Bilal…”) | `dashboard.blade.php` |
| Main wallet ₦ card (+ Add Money / Withdraw), Earning balance, Daily usage meter (`Data purchased today: XGB`) | `dashboard.blade.php` |
| Services grid — exactly 5 cards | `dashboard.blade.php` |
| Referral card (“Invite friends, earn 2% on first deposits…” + **Earn Now**) | `dashboard.blade.php` |
| Step-by-step flows + live Order Summary + inline 4-digit PIN | `resources/views/services/{data,airtime,electricity,cable,education}.blade.php` |

All five flows follow the spec step-for-step:

- **Data** — Network → Category tabs (SME/Daily/Weekly/Monthly) → searchable plan grid
  (500MB/30d ₦270, 1GB/7d ₦394.90, 1GB/30d ₦530 …) → recipient phone.
- **Airtime** — Network → VTU / Share & Sell → amount (₦50–₦50,000) + quick chips
  (₦100…₦5,000) → phone.
- **Electricity** — 8 discos → Prepaid/Postpaid → meter number + inline **Verify**
  (returns customer name) → amount (min ₦500, chips ₦1,000–₦50,000).
- **Cable** — DSTV/GOTV/Startimes → IUC/smartcard + inline **Verify** → plan grid
  (DSTV-Yanga ₦6,000, DStv Compact ₦19,000 …).
- **Education** — WAEC ₦5,150 / NECO ₦2,120 / NABTEB ₦860 → quantity chips 1–5.

> **Styles & assets are fully self-hosted, zero-build** — Tailwind is compiled locally into
> `public/css/tailwind.css` (brand palette + dark mode baked in) and Alpine is served
> from `public/js/alpine.min.js`, so every page renders correctly with zero external
> CDNs (works offline / behind restrictive networks). To restyle after editing classes:
> `npm install --no-save tailwindcss@3 && npx tailwindcss -i resources/css/tailwind-source.css -o public/css/tailwind.css --minify`
>
> **Frontend JS lives in `public/js/app.js`** (plain, served directly — NOT the Vite
> entry in `resources/js/`, which is an intentionally-unused stub). All Alpine
> components (`theme`/`ui` stores, `pinPad`, `copier`) register inside a
> `document.addEventListener('alpine:init', …)` listener there; the self-hosted
> Alpine build starts itself. There is deliberately no `public/build` — no layout
> references `@vite`. Validate edits with `node --check public/js/app.js`.

---

## 3 · Backend (Part 2 of the spec)

### 3.1 Schema (`database/migrations/`)

| Table | Highlights |
|---|---|
| `users` | `phone` (indexed), `transaction_pin` (hashed cast), `tier_level` (default 1), `is_active` |
| `virtual_accounts` | `provider` default `paymentpoint`, `account_number` (indexed), `raw_response` json |
| `wallets` | unique `user_id`, `main_balance` & `earning_balance` decimal(12,2), `version` (optimistic lock) |
| `ledger_entries` | immutable double-entry: unique `reference`, type, amount, `balance_before/after` — update/delete blocked at model layer |
| `api_providers` | encrypted casts: `api_key`, `secret_key`, `access_code`; `priority` |
| `provider_service_codes` | pivot: internal `service_id` ⇄ `api_provider_id` + vendor plan/service codes |
| `services` | enum category (data/airtime/cable/electricity/education), network/provider, subcategory, cost/selling price |
| `transactions` | unique `reference`, `external_reference`, json `recipient_details` + `vendor_response_payload`, status enum, `ip_address` |
| `pending_deposits` | card-checkout lifecycle (`pending → completed/expired`), gateway default `paymentpoint` |

### 3.2 PaymentPoint integration (`app/Services/PaymentPointService.php`)

- **DVA provisioning** — `POST /api/v1/createVirtualAccount` (Bearer + `api-key` headers;
  `email/name/phoneNumber/bankCode[]/businessId`). Triggered automatically on
  **registration** (`AuthController::register`) and **KYC tier upgrade**
  (`PagesController::upgradeTier`). With no live keys the service runs in **sandbox mode**
  (deterministic simulated accounts — clearly flagged in `raw_response->mode`).
- **Card checkout** — `WalletController::fundWithCard` → pending deposit + hosted checkout URL.
- **Webhook** — `POST /webhook/paymentpoint`, CSRF-exempted in `bootstrap/app.php`.
  Signature verified with **`hash_equals()`** against HMAC-SHA512 of the raw body
  (`PaymentPoint-Signature: t=<ts>,v1=<hmac>`).

**Webhook settlement (`PaymentPointWebhookController`)** — inside `DB::transaction()`:

1. Parse reference / amount / destination account number.
2. Resolve the user via `virtual_accounts.account_number` (bank-transfer rail) or a
   `pending_deposits.reference` (card rail).
3. `WalletService::creditDeposit()` — idempotency wall (existing `transactions.reference`
   or `ledger_entries.reference` ⇒ acknowledged, never re-credited), `lockForUpdate` on the
   wallet row, balance increment + version bump, immutable credit entry
   `"PaymentPoint Transfer - Ref: {reference}"`, `transactions` row `successful` /
   `service_type = deposit`, pending card deposit closed out.
4. Responds `{"status":"success","message":"Webhook processed"}` with 200.

### 3.2-bis · Monnify gateway driver

`MonnifyService` mirrors PaymentPointService (DB-row credential resolution → sandbox simulation; encrypted keys; strict webhook signature). Wire contract: Basic-auth `POST /api/v1/auth/login` → accessToken (**cached 50min, never re-issued per call**) · reserved accounts `POST /api/v2/bank-transfer/reserved-accounts` (contractCode = `business_id` column) · checkout `POST /api/v1/merchant/transactions/init-transaction` → checkoutUrl · webhook `POST /webhook/monnify` (CSRF-exempt) with `monnify-signature` = HMAC-SHA512(raw body, secret_key), **eventType SUCCESSFUL_TRANSACTION** the only ledger-touching event (others logged+ignored). Wallet funding shows each ACTIVE driver-backed gateway as its own option (bank-transfer-DVA and card kept visually distinct; single gateway → straight to its flow, no picker) via `PaymentGatewayResolver`. Seeded **inactive+sandbox** — enable deliberately in Admin → Payment Gateways. Gateway Test button dispatches by slug; the "Real DVAs & webhooks active" badge renders only for `PaymentGateway::DRIVER_SLUGS` rows. Secret columns decrypt-safely (raw query-builder writes can't crash a gateway row).

### 3.3 Two-phase purchase engine (`app/Services/WalletService.php`)

- **Phase 1 — Pre-debit** (`debitForPurchase`): inside `DB::transaction()` —
  `lockForUpdate()` wallet, verify `main_balance ≥ total`, kobo-integer math, decrement +
  `version++`, append immutable **debit** ledger entry, create `transactions` row
  `pending`. **Committed immediately** — no user-row locks are held across HTTP.
- **Phase 2 — Vendor call** (`VendorRouterService::execute`): resolves the
  highest-priority active provider via `provider_service_codes` and calls the vendor API
  *outside* any DB transaction.
  - Success → `markSuccessful()` (idempotent status flip + response payload).
  - Failure → `reverseFailure()`: re-credit wallet, **credit reversal** ledger entry,
    status `failed` with metadata **`auto_reversed`**.

Sandbox vendors fail ~1-in-12 so the reversal path is observable in the UI.

### 3.3-bis · Provider drivers (`VendorRouterService::dispatch()`)

`dispatch()` branches on `api_providers.driver` — the generic contract stays
byte-for-byte identical for every existing provider:

| Driver | Contract |
|---|---|
| `generic` (default) | `POST {base_url}/purchase`, `Authorization: Bearer …` + `X-Secret-Key` — unchanged |
| `alrahuz` / `maskawa` | **Shared Token-VTU driver** (`dispatchTokenVtu()`) — **Alrahuz Data** (alrahuzdata.com.ng) & **Maskawa Sub** (maskawasubapi.com) use the identical contract, differing only in base_url + token: `Authorization: Token {api_key}` (single token, no secret). Data → `POST /api/data/` `{network:int, mobile_number, plan:int, Ported_number:true}`; Airtime → `POST /api/topup/` `{network:int, amount, mobile_number, Ported_number:true, airtime_type:"VTU"}`; token test → `GET /api/user/`. Numeric **network_ids** live in `api_providers.meta.network_ids` (per network) and numeric **plan_ids** in `provider_service_codes.provider_plan_code` (per plan) — both editable in Admin → API Providers. |
| `maskawa` extra | ⚠️ **`payment_medium` on `/api/data/` is UNCONFIRMED** (their example body carries it with a truncated note; requirement/values unknown). Stored in `meta.payment_medium` ONLY when the admin sets it; the key is **omitted entirely** while unset (never null/guessed) and is hard-ignored on non-Maskawa providers. Data purchases may fail against Maskawa if it turns out to be required — confirm with their full docs/support first. |

> ✅ **VERIFIED LIVE (2026-08-31):** a real ₦100 MTN VTU purchase succeeded through Alrahuz —
> their response uses a **capital-S "Status" key** ("Status":"successful" + api_response with the
> top-up reference + balance_before/after), which is why looksSuccessful() is case-insensitive.
> Real cost: ₦98 per ₦100 airtime. (Bilaldasub /api/data still 500s on their side — pending vendor.)

> ⚠️ **Unverified before real money:** (1) Alrahuz's success/failure JSON for
> `/data/` & `/topup/` — Postman showed no sample body, so detection uses the
> lenient `looksSuccessful()` fallback; capture a real test response and
> tighten it. (2) Cable/electricity endpoints are undocumented — those
> categories are blocked (server-side) from mapping to Alrahuz and `dispatchAlrahuz()`
> throws `VendorGatewayException` for them instead of sending malformed requests.
> Education is intentionally excluded from this integration.

### 3.3-ter · Email verification (browse freely, gate money actions)

Registration sends a signed verification email (`User` implements `MustVerifyEmail`;
`2026_08_29_000070` adds `email_verified_at` and grandfathers existing users).
Unverified users can browse the dashboard, services and pricing, but **wallet
funding + all five purchase endpoints** carry the `verified` middleware and
redirect to `/email/verify` (an amber banner shows on the dashboard). Routes:
`verification.notice` / `verification.verify` (signed) / `verification.send`
(throttled 6/min). Mail failures never block registration or DVA provisioning
(try/catch + log, same as the PaymentPoint guard).

**Mail driver — Resend** (framework-native transport, `resend` mailer already
in `config/mail.php`; keys read from `config/services.php`):

```env
MAIL_MAILER=resend
RESEND_API_KEY=re_xxxxxxxx
MAIL_FROM_ADDRESS="no-reply@yourdomain.com"
```

Dev/sandbox keeps `MAIL_MAILER=log` (emails appear in `storage/logs/laravel.log`
— the full verification link is there for local testing).

| Middleware | Behaviour |
|---|---|
| `ProtectPinAttempts` (`protect.pin`) | On all purchase endpoints. 4-digit PIN via `X-Transaction-Pin` header or body, verified with `Hash::check()`. **3 failed attempts → PIN locked 15 minutes** (423, correct PIN also rejected). |

| `LoginThrottle` (`login.throttle`) | `POST /login` limited to **5 attempts / minute per IP + email** (RateLimiter; success clears the counter). |
| `EnsureUserIsActive` (`active`) | Terminates sessions of deactivated accounts. |
| `verified` | Wallet funding + 5 purchase endpoints require a verified email (redirect to `verification.notice`; JSON requests get 403). |

### 3.3-quinquies · Alrahuz exam-pin (epin) driver + Bilaldasub demotion

- **Epin contract** — `POST {host}/api/epin/` · `Authorization: Token {key}` · JSON `{exam_name, quantity:1–5}`.
  Host routing table by board: **WAEC → alrahuzdata.com.ng** (existing Alrahuz token VERIFIED working — probe passed auth to validation), **NECO/NABTEB → opendatasub.com** (**own token required**: the Alrahuz key 401s there — verified. Set it with `php artisan opendatasub:epin-key <TOKEN>` — live-probes the token before saving, merges into Alrahuz `meta.epin_keys.opendatasub` without touching other meta; bare `opendatasub:epin-key` prints the per-board routing status; until set, NECO/NABTEB fail fast pre-HTTP with an auto-refund).
- **Response shapes — partially verified live (2026-09-01):**
  - opendatasub token VERIFIED (auth passed to validation with a real probe; per-host token stored in Alrahuz meta `epin_keys.opendatasub`).
  - **Failure shape captured for real**: `{"error": [" insufficient balance  ₦0.0 "]}` — an `error` array, no `status` key; correctly detected as failure + auto-refunded.
  - **Success shape still unconfirmed** (opendatasub wallet was ₦0 at test time — fund it and run one purchase): lenient case-insensitive success + pin normalization (`pins`/`epins`/`data.pins`, string or `{pin,serial_number}` → `[{pin,serial}]`) stands until then.
  - WAEC cost corrected to **₦5,150 from Alrahuz** (cheaper than opendatasub's ₦5,300) → all three boards live with positive margins: WAEC +₦50 · NECO +₦120 · NABTEB +₦40.
- **Margin guard (global)** — `applyCheapestProviderRouting` now NEVER activates a mapping whose vendor cost ≥ sell price (even as sole survivor): **WAEC flagged** (sell ₦5,200 ≤ cost ₦5,300 → inactive, awaiting price increase); NECO (₦120) and NABTEB (₦40) live on Alrahuz epin.
- **Bilaldasub demoted** (`is_active=false`; driver/migrations/164 mappings retained for one-click reactivation). Data re-compared among active providers (Alrahuz 109 · Afrisub 100 live winners); offline providers' mapping flags swept across data/cable/education; cable has no live endpoint (Alrahuz cable undocumented, Afrisub none) → sandbox serves it meanwhile. Admin Routing view grays offline providers' historical costs.

### 3.4-bis · Platform features (v3 gap-fill)

| Feature | Where |
|---|---|
| **Password reset** | Manual Laravel trio (`password.request/email/reset/update`, throttled 6/min) + `Forgot password?` on login; emails via the Resend mailer |
| **Resend SDK** | `resend/resend-php` installed + locked (Laravel's native resend transport requires it); keys: `MAIL_MAILER=resend`, `RESEND_API_KEY`, `MAIL_FROM_ADDRESS` |
| **KYC tier upgrades** | `upgradeTier` verifies BVN/NIN via `KycService` BEFORE granting a tier; audit rows in `kyc_verifications` (provider + reference + verified_at — **raw BVN/NIN never stored**). Sandbox driver = format check only (`config/kyc.php` — plug a live provider when you have credentials) |
| **Refunded status** | `reverseFailure` marks reversed purchases **`refunded`** (distinct from `failed`) — transaction list shows "refunded ✓ money back" |
| **Reseller API v1** | `routes/api.php` → `/api/v1/*`: custom `api_keys` table (sha-256 hashed `ss_live_…`, revocable, `last_used_at`, 60 req/min/key), Tier-3-gated `ApiKeyAuth`. `GET services · POST purchase · GET transactions/{ref} · GET wallet` — same `WalletService`/`VendorRouterService` two-phase pipeline as the web UI. Key self-service lives on the Pricing & API page |
| **PDF receipts** | `barryvdh/laravel-dompdf` — brand-styled A5 receipt download from any successful transaction's detail page |
| **Support tickets** | `support_tickets`; "Raise dispute" per transaction; user tickets page; admin list/filter/reply/close under Admin → Support Tickets |
| **Referral** | Removed entirely (was decorative) |
| **Bilaldasub driver** | Own wire contract (`POST /api/data {network, phone, data_plan, bypass:false, request-id}`, `/api/cable {cable:GOTV=1/DSTV=2/STARTIMES=3, iuc, plan_id}`, `/api/exam {exam_id, quantity, →pins[]}`); auth `Token {key}`; **success = `"status":"success"` only** (no heuristic); network table MTN=1 AIRTEL=2 GLO=3 9MOBILE=4 (≠ Alrahuz's); airtime (no endpoint) + electricity throw `VendorGatewayException`. Exam pins render on the transaction detail page |
| **Data price-comparison routing** | `provider_service_codes.vendor_cost` stores each vendor's price; `bilaldasub:import-pricelist` matches plans by network+size±5%+validity and activates the CHEAPER mapping (pricier kept inactive — one-click switch). 149 plans paired; admin console at **Admin → Data Routing** shows active vs alternate cost side-by-side with manual override + re-compare |
| **Afrisub driver** | ⚠️ **VERIFIED LIVE** (real ₦100 MTN delivery): auth is `Authorization: Token {key}` HEADER (docs wrongly say body apikey), endpoints need **trailing slashes** (`/api/airtime/`, `/api/data/`), JSON body with **integer network ids 1=MTN 2=GLO 3=9MOBILE 4=AIRTEL** (Afrisub's own table — never cross-wired with Bilaldasub's). Success = lowercase `"status":"success"` (their response carries both `status` and `Status`). Cable (`POST /api/cabletv/ {provider, plan, smartcard_number}`) + electricity (`POST /api/electricity/ {provider, meter_number, type, amount}`) + `GET …/verify/` wired from Afrisub's in-app API docs (2026-09-25) — disco/cable codes are lowercase (`ikeja`, `dstv`…) with per-provider meta overrides; exam still throws. Airtime is Afrisub-only (Alrahuz airtime mappings kept inactive as fallback); data joins the 3-way cheapest-provider pool |
| **Afrisub import** | `afrisub:import-pricelist` — 144 plans (ids 282–498) parsed from the PDF's Afrisub section; airtime switched to Afrisub as sole active source |
| **Bilaldasub import** | `bilaldasub:import-pricelist` (bundled `database/bilaldasub-pricelist.json` snapshot, or `--from-api` with a live key). Exam import = WAEC/NECO/NABTEB only (JAMB UTME/Mock/Direct Entry skipped); cable matched by plan-name tokens |
| **Profile self-edit** | Name/phone (`profile.update`, registration rules), email change (`profile.email` — new email becomes the login identity immediately, `email_verified_at` resets, verification re-sent, `verified` gates lock money until re-verified; current password required), password change (`profile.password` — `current_password` rule + PIN-lockout cache clear, same trust boundary as a reset) |
| **Saved beneficiaries** | `beneficiaries` table (category data/airtime/cable/electricity, label, value, provider context; unique per user+category+value; **cap 20/category**). "Save this number" checkbox + optional label on the 4 purchase wizards; quick-select chips above the manual entry; manage page linked from Profile (`/beneficiaries`). Education excluded (no recurring number) |
| **Legal + NDPR consent** | Public `/terms` + `/privacy` (⚠️ honest standard-for-category placeholders — **need real legal review**, clearly flagged in-page); KYC consent checkbox (unchecked by default, `accepted`-validated) before any BVN/NIN lookup; footer + registration links |

### 3.5 Deliverables map

| # | Deliverable | Location |
|---|---|---|
| 1 | Migrations incl. `virtual_accounts` | `database/migrations/*` |
| 2 | Typed Eloquent models | `app/Models/*` |
| 3 | Webhook + 5 service controllers | `app/Http/Controllers/**` |
| 4 | `PaymentPointService`, `WalletService`, `VendorRouterService` | `app/Services/*` |
| 5 | Blade/Tailwind UI + DVA card + service forms | `resources/views/**` |

---

## 3-bis · Admin panel (`/admin`)

**Authorized personnel only** (`EnsureAdmin` middleware): admission requires the
`users.is_admin` flag **and** the email to be on the `admin_emails` allowlist
(Admin → Settings → *Authorized personnel*). Everyone else — regular users,
guests after auth — receives a **404** so the console's existence is never
revealed. Lockout protection: an acting admin can never remove their own email;
an empty allowlist falls back to any `is_admin` user.

| Section | Capabilities |
|---|---|
| **Dashboard** | Users / wallet float / purchase volume / success rate, 7-day activity chart, 30-day volume per service, gateway & provider status |
| **Users & Wallets** | Search & manage every user — **credit/debit wallets** (lockForUpdate + immutable ledger entry + `adjustment` transaction, debits blocked below zero), change KYC tier, deactivate/reactivate, reset transaction PIN, full per-user ledger view |
| **Services & Pricing** | Inline cost/selling price editing (applies instantly to every purchase), pause/resume, add new services (auto-mapped to sandbox providers), delete |
| **All Transactions** | Platform-wide history with filters/search + full vendor payload inspector |
| **API Providers** | Add providers (credentials encrypted at rest), auto-map them to service categories, priority routing, sandbox ⇄ live toggle, connection test, remove. **Live providers receive real HTTP dispatch** (`POST {base_url}/purchase` — contract shown in the UI) |
| **Payment Gateways** | Manage PaymentPoint + future gateways. **Paste live API/secret/webhook keys and uncheck sandbox → DVA provisioning, card checkout and webhook validation all switch to the real gateway instantly.** “Provision missing DVAs” bulk-creates virtual accounts for existing users |
| **Settings** | **WhatsApp support numbers** (one per line — the floating button & dashboard banner pick them up instantly), agent name, banner on/off |

### What happens when you add real credentials

- **PaymentPoint API keys** (Admin → Payment Gateways): `PaymentPointService` resolves
  credentials from the DB row first. With live keys, `createVirtualAccount()` calls
  `POST {base_url}/api/v1/createVirtualAccount` for real; every user sees their assigned
  dedicated virtual account on the dashboard (auto-provisioned at signup, or via the
  bulk button). Webhook signatures are validated with the gateway's `webhook_secret`.
- **Service API provider** (Admin → API Providers): add the provider, map categories
  (mappings auto-created for every service), uncheck sandbox. Purchases immediately
  route to it by priority — `VendorRouterService` posts the documented payload and
  settles / auto-reverses based on the vendor's response. Meter & IUC verification use
  `POST {base_url}/verify` when a live provider covers that category.

## 3-ter · PWA (installable on phones, offline fallback)

SwiftSub is a full PWA — "Add to Home Screen" gives an app-style icon and
standalone launch (the dashboard's "Download The App" card points here).

| Piece | Where |
|---|---|
| Web app manifest | `public/manifest.webmanifest` (name, `standalone`, theme `#142464`, 192/512/maskable icons) |
| Icons | `public/icons/` (generated from `public/images/logo.jpeg` — regenerate if the logo changes: square PNGs, maskable = logo centred on navy) |
| Service worker | `public/sw.js` — **GET-only by design**: POSTs (purchases, funding, logins, webhooks) are never intercepted. Pages = network-first (cached copy is an offline-only fallback, then the `/offline` page). Static assets = stale-while-revalidate. Bump `VERSION` in `sw.js` to invalidate pre-caches. ⚠ `cache.addAll` is all-or-nothing — every URL in `APP_SHELL` must exist or the worker fails to install (enforced by `tests/Feature/PwaTest.php`). |
| Meta + SW registration | `resources/views/partials/pwa.blade.php`, included from every layout AND every standalone page (auth pages, offline page) |
| Offline page | `GET /offline` (`resources/views/pages/offline.blade.php`) — self-contained, branded, auto-retries on reconnect |
| Deploy | `DEPLOY-FROM-ZIP.sh` syncs `sw.js`, `manifest.webmanifest`, `icons/`, `robots.txt` to `public_html` (alongside js/css/images) |

Notes: the worker only registers on a secure context (HTTPS in production —
your cPanel AutoSSL covers this) and cache names are versioned, so shipping a
new `sw.js` self-updates all installed users on their next visit.

---

## 4 · Going-live checklist

1. `.env`: `PAYMENTPOINT_API_KEY` / `SECRET_KEY` / `BUSINESS_ID` + strong
   `PAYMENTPOINT_WEBHOOK_SECRET` (32+ random bytes); set `PAYMENTPOINT_SANDBOX=false`,
   `VENDOR_SANDBOX=false`, real MySQL credentials, Redis for cache/queue.
2. Register `https://yourdomain.com/webhook/paymentpoint` in the PaymentPoint dashboard.
3. Fill `api_providers` with encrypted live vendor credentials and map
   `provider_service_codes` to real plan codes.
4. Queue the vendor call (Phase 2) behind a worker with retries + a `transactions:reconcile`
   sweeper for `pending` rows older than N minutes.
5. Compile Tailwind via Vite; serve behind HTTPS; rotate the webhook secret periodically.

---

Built with Laravel 13 · Blade · Alpine.js · Tailwind CSS · SQLite (dev) — Lagos, Nigeria. 🇳🇬
