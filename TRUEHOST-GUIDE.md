# 🌍 First-Time Hosting on Truehost — Complete Beginner Walkthrough

Never hosted before? This page takes you from nothing to a working cPanel,
explaining every term along the way. SwiftSub-specific deployment then
continues in **CPANEL.md** (Step 1 onward).

---

## 0 · The three concepts (read this first — 2 minutes)

| Thing | What it is | Analogy |
|---|---|---|
| **Domain** (`swiftsub.com.ng`) | Your address NAME. Rent it yearly. | The street address of a shop |
| **Hosting** (cPanel plan) | The COMPUTER your website lives on | The shop building itself |
| **cPanel** | The control panel for that computer | The shop's keys + fuse box |
| **Nameservers/DNS** | The internet's phone book linking name → computer | The directory that says which building the address is |

You buy the name, rent the computer, and the provider connects them.
**Budget (Truehost, current listed prices — verify at checkout):**
`.com.ng` ₦5,500/yr (first year) · `.com` ₦10,000/yr · `.ng` ₦13,500 (renews ₦15,000)
· cPanel shared hosting plan — check their current cPanel page for tier prices.
Expect **~₦15–30k total for year one**.

## 1 · Prepare these before you start (5 min)

- A **personal email you check** (Gmail is fine) — NOT an address on the domain you're buying (that doesn't exist yet!). Every receipt, warning and verification goes here.
- Nigerian **phone number** and your **street address** (registrant details — legally required).
- A **Visa/Mastercard** that works online (Truehost pays through **Paystack**), or a PayPal account.
- **2–3 name options** — your first choice may be taken. Say it out loud: if it's confusing to say, it'll be confusing to advertise. Check the spelling against existing brands.
- ⚠️ **Two prices appear at checkout:** the first-year price and the RENEWAL price (usually higher). That's normal — just know which is which before paying.

## 2 · ORDER THE DOMAIN (truehost.com.ng)

1. **Go to `truehost.com.ng`** — confirm the site shows prices in ₦ (naira) so you're on the Nigerian store.
2. **Find the Domain Search box** on the homepage (a tab labelled *Domain Search* — ignore the *AI Suggest* and *Transfer* tabs).
3. **Type the FULL address including the extension** — e.g. `swiftsub.com.ng` (not just `swiftsub`). Including the extension keeps results focused on what you actually want. Press search.
4. **Pick the EXACT card.** Results can show: your exact address, multi-extension *bundles*, and neighbouring options (.com, .ng…). Press **Buy Now** only on the card that spells your complete address. (Bundles are fine ONLY if you deliberately want every extension listed.)
5. **Choose the term** (1–10 years; `.ng` family allows 1–5). 1 year is fine to start. Longer terms lock the name but cost more today.
6. **Nameservers step:** leave the **defaults** (Truehost's own, e.g. Cloudoon `ns1/ns2…`). Since you'll host with Truehost too, defaults are exactly right. You can change these later — nothing to decide now.
7. **Review & Checkout page — check three things:**
   - the product row spells your exact domain;
   - **Total Due Today** matches what you expected;
   - note the **renewal price** line for next year.
   **Remove any optional add-on you didn't deliberately choose** (extras sometimes ride along in carts).
8. **Account + registrant details:** first-time? Create an account here (name, email, phone, password — SAVE this login, it's your Truehost client area). Enter the registrant's REAL name/address/phone — domain rules require accurate ownership info.
9. **Pay** via Paystack (card) or PayPal. Read the terms tick-box, then **Checkout**.
10. **After payment, verify THREE things** (don't trust the redirect screen alone):
    - the order/invoice shows **Paid**;
    - the domain appears in your **client-area dashboard → Domains**;
    - 📧 **open the verification email if one arrives.** For global extensions (.com, .net, .org), ICANN requires you to verify registrant contact — **ignore it and your domain gets suspended within ~7 days.** This is the #1 first-timer trap.

✅ Done: you own the name. Nothing is "live" yet — that's normal.

## 3 · ORDER THE cPanel HOSTING

1. Menu → **Web Hosting → cPanel Hosting** (truehost.com.ng/hosting/cpanel/).
2. **Compare plan tiers** (Starter/Business-style names vary). SwiftSub needs little disk (app ~60MB), so the **cheapest tier is fine to launch** — with ONE non-negotiable check before paying:
   > 💬 Open their **live chat** and ask: *"Does this plan support PHP 8.3+ and cPanel Terminal/SSH access?"* — Terminal is how you'll run the app setup commands. If a tier lacks it, pick the tier that has it.
3. **Choose billing cycle** — monthly to try, or annual (usually discounted).
4. At configuration, choose **"Use an existing domain"** and enter `swiftsub.com.ng`. Because the domain is in the SAME Truehost account, it connects automatically — no DNS work needed.
5. **Checkout & pay** (same Paystack/PayPal flow).
6. **The welcome email is gold — save it.** It contains:
   - cPanel **URL** (like `https://…truehost…:2083`), **username**, **password**
   - your plan's **nameservers** (only needed if the domain were hosted elsewhere)

## 4 · If domain and hosting DIDN'T auto-connect

(Skip if they did — same-account purchases usually do.)

Client area → **Domains → your domain → Manage → Nameservers** → replace with the two
nameservers from the hosting welcome email (e.g. `ns1.…`, `ns2.…`) → Save.
DNS **propagation** (the internet's phone books updating) takes minutes–hours,
occasionally up to 24–48h. Check progress: `dnschecker.org` → type your domain → A record.

## 5 · First login to cPanel + 2-minute tour

From the client area (**Hosting → Manage → Login to cPanel**) or the welcome-email URL.

- **⬆️ top-right search box** — type anything to jump to it (the fastest way around)
- **File Manager** — your website's folders; you'll upload the SwiftSub zip here
- **MySQL® Database Wizard** — creates the app's database
- **Terminal** (or SSH Access) — where you'll paste the setup script
- **SSL/TLS Status** — one-click free HTTPS certificate
- **Cron Jobs** — the app's scheduled tasks
- **Zone Editor** — DNS records (you'll add Resend's email records here later)
- **Email Accounts** — optional branded inboxes like `support@swiftsub.com.ng`

**First actions inside cPanel:**
1. Note your **home directory path** (shown in File Manager's left sidebar, e.g. `/home/trueh123`) — the setup script and paths use it.
2. Check **Select PHP Version → 8.3 or 8.4**. If lower, switch it there.

## 6 · Now deploy SwiftSub

You're standing in cPanel with a domain connected — continue with **CPANEL.md**:

- **Step 1** — MySQL Database Wizard (2 min)
- **Step 3** — upload `swiftsub-project.zip` to the home directory + extract
- **Step 4** — open **Terminal** → run `scripts/cpanel-setup.sh` with your DB values
  (it does composer, `.env`, migrate, price-list imports in one paste)
- Then CPANEL.md Steps 5–11: Addon-Domain docroot → `~/swiftsub/public`, AutoSSL,
  cron, admin-panel wirings, PaymentPoint webhook, smoke test.

## 7 · First-timer gotchas (the ones that actually bite)

| Trap | What to do |
|---|---|
| Verification email ignored → domain suspended (.com/.net) | Open EVERY provider email; click verification links immediately |
| Paid first-year price, assumed renewal same | Note renewal date + price in a calendar NOW; enable auto-renew in the client area |
| Bought a bundle by accident | Only press Buy Now on the card with your EXACT address |
| Used a throwaway email for the Truehost account | Use your main email — it's the recovery path for everything |
| Checkout add-ons (SEO/SiteLock extras) | Untick anything you didn't consciously choose |
| "Where's my website?" after paying | A domain alone shows nothing — the site comes from the deployment steps |
| Card declined on Paystack | Try another bank card or PayPal; chat support has wallet/transfer options |
| Can't find Terminal in cPanel | Ticket support to enable SSH — the app NEEDS it (checked in §3.2) |

## 8 · What you'll have spent (year one, typical)

| Item | Typical |
|---|---|
| `.com.ng` domain (1 yr) | ₦5,500 (renewal slightly higher) |
| cPanel hosting (annual tier) | ~₦10–25k depending on tier/promo |
| **Total** | **~₦15–30k** — plus your ₦500 go-live smoke test in vendor credits |

When traffic grows beyond shared hosting (slow at peak, no queue workers),
graduate to the VPS path in DEPLOYMENT.md — the app moves unchanged.
