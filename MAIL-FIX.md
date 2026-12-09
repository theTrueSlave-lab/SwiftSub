# Making the emails arrive — login alert · verification · password reset

The **code** for all three mails ships in this zip and is test-verified
(132 feature tests green). If a user does not receive an email, it is
**always** a server `.env` / transport problem — diagnose with the steps
below. The `swiftsub:mail-check` command (already in the app) does most
of the work for you.

> The deploy zip **never contains `.env`** and `DEPLOY-FROM-ZIP.sh`
> never touches it — the server's own `~/swiftsub/.env` stays in place.
> That means: fix the mail block in that file, and mail works.

---

## 1 · Look at what the server is actually configured for

```bash
cd ~/swiftsub
php artisan swiftsub:mail-check
```

The doctor prints the effective `MAIL_MAILER`, From address, SMTP/Resend
settings and flags the failure modes (see §5). The #1 cause of
"no emails, no errors" is **`MAIL_MAILER=log`** — every "sent" email
silently lands in `storage/logs/laravel.log` and nobody receives
anything.

## 2 · Set the mail block in `~/swiftsub/.env`

Pick ONE. Keep everything else in `.env` exactly as it is.

### Option A · cPanel webmail (TrueHost — recommended, zero extra services)

1. cPanel → **Email Accounts** → create `no-reply@swiftsubvtu.com.ng`
   (or your domain) with a strong password.
2. cPanel → Email Accounts → **Connect Devices** (for that account) →
   note the exact SMTP host (usually `mail.swiftsubvtu.com.ng`).
3. In `~/swiftsub/.env` replace the mail block with:

   ```env
   MAIL_MAILER=smtp
   MAIL_HOST=mail.swiftsubvtu.com.ng
   MAIL_PORT=465
   MAIL_SCHEME=smtps
   MAIL_USERNAME=no-reply@swiftsubvtu.com.ng
   MAIL_PASSWORD="the-email-account-password"
   MAIL_FROM_ADDRESS="no-reply@swiftsubvtu.com.ng"
   MAIL_FROM_NAME="SwiftSub"
   ```

   Notes:
   - This build uses **`MAIL_SCHEME`** — the legacy `MAIL_ENCRYPTION`
     variable is silently ignored. Port 465 → `MAIL_SCHEME=smtps`;
     port 587 → delete the `MAIL_SCHEME` line (STARTTLS is automatic).
   - Keep `MAIL_FROM_ADDRESS` **identical** to `MAIL_USERNAME` — most
     cPanel servers reject mail whose From address differs from the
     authenticated mailbox.
   - If the password contains special characters, wrap it in double quotes.
4. cPanel → **Email Deliverability** — if SPF/DKIM show problems, click
   FIX (adds the DNS records automatically). Shared-server mail tends to
   start in spam until SPF/DKIM are in place.

### Option B · Resend (better inbox placement)

1. Resend dashboard → **Domains** → add your domain → add the SPF/DKIM
   records it shows in cPanel → **Zone Editor** → wait for "Verified".
2. Resend → **API keys** → create one (`re_…`).
3. In `~/swiftsub/.env`:

   ```env
   MAIL_MAILER=resend
   RESEND_API_KEY=re_xxxxxxxxxxxxxxxxxxxxx
   MAIL_FROM_ADDRESS="no-reply@swiftsubvtu.com.ng"
   MAIL_FROM_NAME="SwiftSub"
   ```

### Both options — also confirm

```env
APP_URL=https://swiftsubvtu.com.ng
```

`APP_URL` is baked into every verification / reset link. If it is wrong
(or the http:// placeholder), the links in the emails are wrong even
though the emails arrive.

## 3 · Reload + prove it

```bash
cd ~/swiftsub
php artisan config:clear

# 1) full diagnosis
php artisan swiftsub:mail-check

# 2) REAL test email to your own inbox
php artisan swiftsub:mail-check --to=you@yourinbox.com

# 3) re-send a stuck user's verification email (also prints the signed
#    link in the terminal — hand it to the user while you finish fixing)
php artisan swiftsub:mail-check --resend-verification=user@example.com
```

Then the live smoke test: **register a fresh throwaway account** →
verification email should arrive within seconds. **Log in** → login
alert arrives. **Log out → "Forgot password?"** → reset email arrives,
and its link must work.

## 4 · Where each mail is sent from (if you ever need to change wording)

| Mail | Trigger | Code |
|---|---|---|
| Login alert | EVERY successful login | `app/Http/Controllers/AuthController.php` → `app/Mail/LoginAlertMail.php`, view `resources/views/emails/login-alert.blade.php` |
| Verification | registration + "resend" on `/email/verify` | `AuthController::register`, `app/Http/Controllers/Auth/EmailVerificationController.php` → Laravel built-in `VerifyEmail` notification |
| Password reset | "Forgot password?" | `app/Http/Controllers/Auth/PasswordResetController.php` → Laravel built-in `ResetPassword` notification |

A mail failure never blocks login/registration — it is caught and logged
to `storage/logs/laravel.log` (search "mail failed" / "Verification email").

## 5 · Failure modes cheat-sheet (what `swiftsub:mail-check` tells you)

| Symptom | Cause → fix |
|---|---|
| Doctor shows `MAIL_MAILER=log` | Nothing is sent anywhere → set the mail block (§2) + `php artisan config:clear` |
| Resend: `403 … domain` | From-domain not verified in Resend → finish domain verification (DNS records), wait for "Verified" |
| Resend: `401 / api key` | `RESEND_API_KEY` wrong or revoked → copy a fresh one |
| SMTP: connection refused / timed out | Wrong `MAIL_HOST` or port/scheme mismatch → cPanel → Email Accounts → Connect Devices; 465+`smtps` or 587+no scheme |
| SMTP: `535 / auth / login` | `MAIL_USERNAME` must be the FULL email address; `MAIL_PASSWORD` the exact cPanel email-account password |
| SMTP: sender / not owned / relay | `MAIL_FROM_ADDRESS` ≠ `MAIL_USERNAME` → make them identical |
| Emails arrive in SPAM only | cPanel → Email Deliverability → FIX SPF/DKIM; if it persists, switch to Resend |
| Links in emails go to the wrong site | Fix `APP_URL` in `.env` + `php artisan config:clear` |

## 6 · Gotcha: do NOT add `AUTH_MODEL` (or other `AUTH_*`) to `.env`

`config/auth.php` already resolves the correct model class. An env string
like `AUTH_MODEL=App\\Models\\User` is parsed **literally** — the
backslashes stay doubled — and `Auth::attempt()` then dies with
`Class "App\Models\User" not found`, breaking login (and with it the
login-alert mail) and password reset. If such a line exists in your
server `.env`, delete it and run `php artisan config:clear`.
