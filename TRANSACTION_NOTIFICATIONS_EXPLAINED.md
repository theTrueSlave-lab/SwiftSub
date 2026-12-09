# SwiftSub Transaction Notifications — How It Works

## Overview

Every transaction (data, airtime, electricity, cable, education) triggers `NotificationBotService::handle()` after settlement. It never breaks the purchase flow — all errors are logged, never thrown.

**Location:** `app/Services/WhatsApp/NotificationBotService.php`

---

## 1. Deterministic Classification (NO AI)

The service classifies every transaction into 4 outcomes using plain PHP `str_contains` — no LLM:

| Outcome | When | Customer Sees | Admin Sees |
|---------|------|---------------|------------|
| `successful` | `$transaction->status == successful` | ✅ Success receipt with ref, amount, network | Log only |
| `ineligible_line` | Payload contains `ineligible`, `not eligible`, `invalid number`, `barred`, etc | ⚠️ Number not eligible, wallet NOT debited, advice to check number/network | Log only |
| `insufficient_provider_balance` | Payload contains `insufficient balance`, `low balance`, `wallet balance low`, `balance is low`, etc — checked BEFORE ineligible | ⏳ Generic "processing delay, auto-refunded, try again in few minutes" — **real reason hidden** | 🚨 **SYNCHRONOUS immediate WhatsApp + Email to admin** with provider, ref, amount, payload |
| `failed` | Anything else | ❌ Failed, wallet refunded, contact support with ref | Error log with full payload |

**Why deterministic?** You asked for plain PHP, not AI. AI may misclassify and expose sensitive provider balance to customers. PHP logic is auditable.

**Sensitive handling:** For `insufficient_provider_balance`, customer gets generic delay message, admin gets real alert via `WhatsAppNotifier::sendToAdmin()` **synchronously** (not queued) + email fallback.

---

## 2. Notification Paths

### Customer Notifications — Queued (cPanel cron)

```php
dispatch(new SendCustomerWhatsAppJob($phone, $message, $tx->id, $outcome));
```

- Job: `app/Jobs/SendCustomerWhatsAppJob.php`
- Queue: `database` (configured for Truehost shared hosting — no persistent workers)
- Cron: `* * * * * php artisan queue:work --stop-when-empty` every minute
- Tries: 3 with 60s backoff
- Never blocks transaction — if WhatsApp fails, job retries, then logs.

**Message templates (static, in NotificationBotService):**

- Success: `✅ SwiftSub: {serviceName} ({network}) of ₦{amount} to {phone} successful! Ref: {ref}. Thanks...`
- Ineligible: `⚠️ SwiftSub: Your {serviceName} purchase for {phone} could not be completed — number not eligible... Ref: {ref}. Wallet NOT debited.`
- Processing delay (insufficient balance hidden): `⏳ SwiftSub: Your {serviceName} purchase of ₦{amount} is experiencing a processing delay. Ref: {ref}. Auto-refunded. Try again...`
- Failure: `❌ SwiftSub: Your {serviceName} purchase of ₦{amount} could not be completed. Ref: {ref}. Fully refunded.`

**Optional LLM friendly rewrite:**

If `WHATSAPP_LLM_ENABLED=true` + `OPENAI_API_KEY` set, a second job `GenerateFriendlyMessageJob` is dispatched 5s later to rewrite tone. It is async, queued, and falls back to static template if LLM fails/times out. Customer always gets at least static template.

### Admin Alerts — Synchronous Immediate

```php
$this->whatsapp->sendToAdmin($message); // in alertAdminInsufficientBalance()
```

- **NOT queued** — fires instantly in same request, so you see it within seconds.
- Also sends **email fallback** to `ADMIN_EMAIL` (from `.env`) if WhatsApp disabled or fails.
- Implementation: `app/Services/WhatsApp/WhatsAppNotifier.php::sendToAdmin()`
  - If `WHATSAPP_ENABLED=false`: logs warning + sends email via `AdminAlertMail`
  - If enabled but send fails: logs error + sends email
  - Email: `app/Mail/AdminAlertMail.php` + `resources/views/emails/admin-alert.blade.php`

**Why sync for admin?** Sensitive issues like provider balance low need immediate action. With 1-min cron queue, queued admin alerts could be 60s late. Sync ensures instant.

---

## 3. Email Fallback (Your Request)

You said: "I would have uploaded my WhatsApp Cloud API for the bot but I am having trouble to get the API. Can it be instead routed to admin email?"

**Yes — now implemented:**

1. Set in `.env`:
   ```
   ADMIN_EMAIL=youradmin@gmail.com
   WHATSAPP_ENABLED=false
   MAIL_MAILER=smtp
   MAIL_HOST=mail.yourdomain.com
   ... (fill SMTP as per .env.example)
   ```

2. All admin alerts will go to email instead of WhatsApp:
   - Subject: `🚨 ADMIN ALERT — Insufficient Provider Balance` or first line of message
   - Body: Full alert + context (whatsapp_sent=no, provider, ref, amount)
   - Uses Laravel Mail (SMTP or Resend)

3. Customer WhatsApp notifications will be skipped if `WHATSAPP_ENABLED=false` (logged only). If you want customer email notifications later, set `NOTIFY_CUSTOMER_EMAIL=true` and implement `SendCustomerEmailJob` (infra ready).

**Files changed for email fallback:**
- `app/Services/WhatsApp/WhatsAppNotifier.php` — added `adminEmail` property + `sendAdminEmailFallback()`
- `app/Mail/AdminAlertMail.php` — new mailable
- `resources/views/emails/admin-alert.blade.php` — markdown template
- `config/swiftsub.php` — added `admin_email` config
- `.env.example` — added `ADMIN_EMAIL`

---

## 4. Hooks — Where Notifications Are Called

**In `AbstractServiceController::purchase()`** (parent of Data, Airtime, etc):

```php
// After success:
$transaction = $this->wallets->markSuccessful($transaction, $result['payload']);
try {
    $this->notifier->handle($transaction->fresh(), $result['payload'], $service);
} catch (Throwable $e) {
    Log::error('Notifier failed after success: ...'); // never breaks flow
}

// After failure:
$transaction = $this->wallets->reverseFailure($transaction, $result['payload']);
try {
    $this->notifier->handle($transaction->fresh(), $result['payload'], $service);
} catch ...
```

**For deposits (PaymentPoint/Monnify webhooks):**

`NotificationBotService::handleDeposit()` queues deposit credit message.

---

## 5. Testing Without WhatsApp API

1. Set `WHATSAPP_ENABLED=false` + `ADMIN_EMAIL=you@gmail.com`
2. Make a test data purchase that fails with "insufficient balance" (simulate by setting vendor balance low or forcing error in VendorRouterService)
3. Check:
   - `storage/logs/laravel.log` — should have `ADMIN ALERT (WhatsApp disabled): ...`
   - Your email inbox — should receive admin alert email
   - Customer (test user phone) — should NOT receive WhatsApp (logged as skipped), but transaction still succeeds/fails correctly
4. For customer flow test, check `jobs` table — `SendCustomerWhatsAppJob` should be inserted, then processed by cron.

---

## 6. What You Need to Configure in cPanel

**Cron (already required for queue):**
```
* * * * * /usr/bin/php /home/youruser/swiftsub/artisan queue:work --stop-when-empty >> /dev/null 2>&1
```

**Env (.env):**
```
ADMIN_EMAIL=admin@swiftsubvtu.com.ng
MAIL_MAILER=smtp
MAIL_HOST=mail.swiftsubvtu.com.ng
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=no-reply@swiftsubvtu.com.ng
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=no-reply@swiftsubvtu.com.ng
MAIL_FROM_NAME="SwiftSub"

WHATSAPP_ENABLED=false  # set true once you get Cloud API
# When true, also fill WHATSAPP_CLOUD_TOKEN, WHATSAPP_PHONE_NUMBER_ID, WHATSAPP_ADMIN_NUMBER
```

**Once you get WhatsApp Cloud API:**

1. Meta Developers → WhatsApp Business → API Setup → get Token + Phone Number ID
2. Set `WHATSAPP_ENABLED=true` + fill tokens
3. Admin alerts will then go BOTH WhatsApp (sync) + Email (fallback)
4. Customer notifications will go via WhatsApp (queued)

---

## 7. Social Bundle Labeling (Related to Notifications)

Social bundles now flagged by `SocialBundleDetector` in `DataController`. When a customer buys a social bundle, the success notification could include social disclaimer:

Future improvement (optional):
```php
if ($service && SocialBundleDetector::isSocial($service->name, ...)) {
    $message .= " Note: This is a SOCIAL bundle — works only on {$social['label']}.";
}
```

Currently, UI already warns before purchase (purple badge + modal), so notification doesn't need extra disclaimer, but you can add if wanted.

---

## Summary

- **Customer:** Queued WhatsApp (cron every minute), 3 retries, static template + optional LLM friendly rewrite, never blocks purchase.
- **Admin (sensitive):** Synchronous immediate WhatsApp + Email fallback to `ADMIN_EMAIL`, so you get alert even if WhatsApp not configured.
- **Classification:** Deterministic PHP, no AI decides branch.
- **Email fallback works now:** Just set `ADMIN_EMAIL` and SMTP, set `WHATSAPP_ENABLED=false`.

