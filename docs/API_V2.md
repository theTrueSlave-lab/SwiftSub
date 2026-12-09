# SwiftSub API v2 — Public Documentation (First Pass)

Base URL: `https://yourdomain.com/api/v2`  
Auth: `Authorization: Bearer ss_live_…` (live) or `ss_test_…` (sandbox)  
Rate limit: 60 req/min per key (429 with Retry-After)  
Tier: Tier 3 verification required (same as v1)

---

## Authentication

Create API key from Dashboard → Pricing & API (Tier 3). Two types:

- **Live**: `ss_live_…` → real VendorRouterService, wallet debited, real provider calls, webhooks fired.
- **Sandbox**: `ss_test_…` → SandboxSimulator, NO wallet debit, simulated responses, webhooks still fired for E2E testing.

Keys are hashed (sha256) — plaintext shown once at creation. Send as Bearer token.

```
Authorization: Bearer ss_live_abc123...
Authorization: Bearer ss_test_abc123...
```

---

## Endpoints

### GET /services — Price list

Returns active catalogue, tier-aware pricing.

**Request**
```
GET /api/v2/services
Authorization: Bearer ss_live_...
```

**Response 200**
```json
{
  "status": "success",
  "meta": {"sandbox": false, "version": "v2"},
  "data": [
    {
      "id": 12,
      "category": "data",
      "provider": "MTN",
      "type": "SME",
      "name": "1GB - 30 days",
      "size": 1,
      "unit": "GB",
      "price_ngn": 530.00
    }
  ]
}
```

---

### POST /purchase — Buy service

Same two-phase pipeline as web UI: `debitForPurchase` → `VendorRouterService::execute` → `markSuccessful` / `reverseFailure`. Notifications + webhooks fired automatically.

**Request**
```json
{
  "service_id": 12,
  "phone": "08012345678",
  "amount": 1000,
  "meter_number": "12345678901",
  "customer_name": "John Doe",
  "iuc_number": "1234567890",
  "quantity": 1,
  "external_ref": "your-own-ref-123",
  "simulate": "success"
}
```

Field requirements by category:
- **data**: `phone` (11 digits) required
- **airtime**: `phone` + `amount` (50-50000)
- **electricity**: `meter_number` (10-13 digits) + `customer_name` + `amount` (min 500)
- **cable**: `iuc_number` (8-13 digits) + `customer_name`
- **education**: `quantity` 1-5

**Sandbox simulation** via header or query:
```
X-Simulate-Scenario: success | ineligible | insufficient_balance | failure
?simulate=success
```

**Response 200 (success)**
```json
{
  "status": "success",
  "message": "Data purchase delivered.",
  "transaction": {
    "reference": "DATA-AB12CD34EF",
    "external_reference": "your-own-ref-123",
    "service": "data",
    "amount_ngn": 530.00,
    "total_ngn": 530.00,
    "status": "successful",
    "recipient": {"phone": "08012345678", "network": "MTN"},
    "created_at": "2026-09-16T12:00:00Z",
    "is_sandbox": false
  }
}
```

**Response 422 (failure)**
```json
{
  "status": "error",
  "message": "Vendor could not fulfil this purchase. Wallet fully refunded.",
  "transaction": {...},
  "error_code": "INELIGIBLE_LINE"
}
```

Error codes:
- `INELIGIBLE_LINE` — number not eligible for plan
- `INSUFFICIENT_PROVIDER_BALANCE` — our provider wallet low (customer sees generic delay, admin alerted)
- `PROVIDER_TIMEOUT`
- `VENDOR_DECLINED`
- `INSUFFICIENT_USER_BALANCE` — your wallet low

---

### GET /transactions/{reference}

Lookup status (live or sandbox).

```
GET /api/v2/transactions/DATA-AB12CD34EF
```

Response: same `transaction` object + `meta.is_sandbox`.

---

### GET /wallet

Balance check.

```
GET /api/v2/wallet
→ {status: "success", data: {main_balance_ngn: 12450.00, earning_balance_ngn: 0.00}}
```

---

## Webhooks

Every transaction result fires an outgoing webhook to reseller's registered endpoint, using same classification as NotificationBotService.

### Payload Schema

```json
{
  "event": "transaction.successful",
  "status": "successful",
  "reference": "DATA-AB12CD34EF",
  "external_reference": "your-own-ref-123",
  "service_type": "data",
  "amount": 530.00,
  "total_debited": 530.00,
  "provider": "mtn",
  "recipient": {"phone": "08012345678", "network": "MTN"},
  "timestamp": "2026-09-16T12:00:00Z",
  "error_code": null,
  "is_sandbox": false,
  "idempotency_key": "DATA-AB12CD34EF-transaction.successful"
}
```

Events:
- `transaction.successful` → `successful`
- `transaction.ineligible` → `ineligible_line` + `INELIGIBLE_LINE`
- `transaction.provider_balance_low` → `insufficient_provider_balance` + `INSUFFICIENT_PROVIDER_BALANCE`
- `transaction.failed` → `failed` + `VENDOR_DECLINED` etc.
- `webhook.test` — test event

Headers:
```
X-SwiftSub-Signature: <HMAC-SHA256(payload, secret)>
X-SwiftSub-Event: transaction.successful
Content-Type: application/json
```

### Management

- `GET /api/v2/webhooks` — list endpoints
- `POST /api/v2/webhooks` — register `{url: https://..., events: [...]}` → returns secret `whsec_…` (save once)
- `DELETE /api/v2/webhooks/{id}` — delete
- `POST /api/v2/webhooks/{id}/test` — send test payload
- `GET /api/v2/webhooks/deliveries?endpoint_id=1` — recent logs (50 latest)

Max 3 endpoints per user. URLs must be https://.

### Reliability

- Timeout 10s
- Retry with backoff: 60s, 300s, 900s (matches cPanel 1-min cron)
- Logs failures in `webhook_deliveries`
- If 3+ consecutive failures → WhatsApp alert to admin (synchronous, immediate) flagging endpoint as unreachable

Cron (cPanel):
```
* * * * * /usr/bin/php /home/cpaneluser/swiftsub/artisan queue:work --stop-when-empty >> /dev/null 2>&1
```

### Verifying Signatures

Node.js:
```js
const crypto = require('crypto');
const sig = req.headers['x-swiftsub-signature'];
const expected = crypto.createHmac('sha256', secret).update(JSON.stringify(req.body)).digest('hex');
if (sig !== expected) throw new Error('Invalid signature');
```

PHP:
```php
$sig = $_SERVER['HTTP_X_SWIFTSUB_SIGNATURE'];
$expected = hash_hmac('sha256', json_encode($payload), $secret);
if (!hash_equals($expected, $sig)) die('Invalid');
```

---

## Sandbox Usage

1. Generate sandbox key from Pricing & API → type = Sandbox (ss_test_…)
2. Hit same endpoints with `X-Simulate-Scenario` header
3. Receive realistic transaction + webhook without spending balance
4. Switch to live key when ready

Scenarios:
- `success` → 200, `transaction.successful`
- `ineligible` → 422, `INELIGIBLE_LINE`, tests your ineligible handling
- `insufficient_balance` → 422, `INSUFFICIENT_PROVIDER_BALANCE`, tests generic delay message path (customer should see delay, not real reason)
- `failure` → 422, `VENDOR_DECLINED`, tests auto-refund path

Example E2E test:
```bash
# 1. Register webhook
curl -X POST https://yourdomain.com/api/v2/webhooks \
  -H "Authorization: Bearer ss_test_..." \
  -d '{"url":"https://yourapp.com/webhooks/swiftsub"}'
# → {secret: whsec_...}

# 2. Simulate each scenario
curl -X POST https://yourdomain.com/api/v2/purchase \
  -H "Authorization: Bearer ss_test_..." \
  -H "X-Simulate-Scenario: success" \
  -d '{"service_id":12,"phone":"08012345678"}'

curl -X POST https://yourdomain.com/api/v2/purchase \
  -H "Authorization: Bearer ss_test_..." \
  -H "X-Simulate-Scenario: insufficient_balance" \
  -d '{"service_id":12,"phone":"08012345678"}'

# 3. Check your endpoint logs for HMAC-verified payloads
# 4. Check /api/v2/webhooks/deliveries for delivery status
```

---

## Classification (NotificationBotService)

Deterministic PHP logic (NO LLM decides branch):

- **successful** → notify customer with confirmation (amount, network/provider, reference)
- **ineligible_line** → notify customer with clear reason
- **insufficient_provider_balance** → generic "processing delay" to customer, real reason as sensitive alert to admin WhatsApp only (synchronous)
- **failed** → generic failure + log full error for admin

Customer messages queued (cron), admin alerts synchronous immediate.

---

## Public Landing + SEO

- `/` — public landing (guest), redirects to `/dashboard` if authenticated
- `/sitemap.xml` — dynamic sitemap
- `/robots.txt` — disallows admin/wallet/transactions
- `/api-docs` — this doc rendered as HTML
- SEO: meta title/description, OG, Twitter, JSON-LD Organization + Product + FAQPage

---

## Files Changed / Created

See `IMPLEMENTATION_SUMMARY.md` for full list.

---

## Next Steps for Owner

1. Set env vars: `WHATSAPP_CLOUD_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID`, `WHATSAPP_ADMIN_NUMBER`, `WHATSAPP_ENABLED=true`
2. Run migration: `php artisan migrate`
3. Set queue to database: `QUEUE_CONNECTION=database` + cPanel cron `* * * * * php artisan queue:work --stop-when-empty`
4. Test sandbox flow end-to-end
5. Refine this markdown into public docs site
