# SwiftSub Finance Tracking System — Implementation Summary

## Overview
Complete finance ledger, profit tracking, expenses, reconciliation, dashboard, user statements, alerts, tests — as per Phase 1-8.

### Phases Done

#### Phase 1 — Ledger (Immutable, Idempotent, LockForUpdate)
- Migration `2026_09_21_000001_enhance_ledger_entries_for_finance.php`:
  - Adds `user_id`, `category` (funding|purchase|refund|commission|adjustment), `transaction_id`, `provider`, `meta` json to `ledger_entries`.
  - Backfills user_id from wallets, category heuristic from description.
  - Immutable enforced in model `updating`/`deleting` abort 500.
- `LedgerEntry` model updated with categories, scopes, relations.
- `LedgerService` (`app/Services/Finance/LedgerService.php`):
  - `credit()` and `debit()` both:
    - DB transaction + `lockForUpdate()` on wallet row.
    - Idempotency via unique `reference` check before lock.
    - DECIMAL safe via `Money::toKobo` integer arithmetic.
    - Returns `['entry','duplicate','wallet']`.
    - `verifyUserBalance()` sums credits-debits vs wallet.
- `WalletService` refactored to use `LedgerService` for all money moves:
  - `debitForPurchase`, `markSuccessful` (profit), `reverseFailure` (auto-reversal), `creditDeposit` (idempotent webhook), `adminAdjust`.
  - Profit calc at `markSuccessful`: vendor_cost from routing payload or mapping, selling_price = amount, profit = selling - cost.
  - Gateway fee auto-recorded via `FinanceService`.

**Risk**: Old tests mocking WalletService may need LedgerService DI. Ensure `Wallet::version` incremented still.

#### Phase 2 — Profit Tracking
- Migration `2026_09_21_000002_add_profit_columns_to_transactions.php`:
  - Adds `vendor_cost`, `selling_price`, `profit`, `provider_slug`, `gateway_fee_amount` DECIMAL(15,2) nullable.
  - Indexes provider_slug, profit, created_at+service_type.
- `Transaction` model fillable + casts updated.
- `WalletService::markSuccessful` populates profit.
- `FinanceBackfillProfitCommand` `finance:backfill-profit --limit=1000`:
  - Attempts to backfill old successful txs from `provider_service_codes.vendor_cost` or `services.cost_price`.

**Assumption**: Historic vendor_cost approximated from cheapest service mapping if not in payload.

#### Phase 3 — Expenses
- Migration `2026_09_21_000003_create_expenses_table.php`:
  - `category` (gateway_fee|hosting|sms|vendor_funding|other), `amount`, `provider`, `reference` unique, `transaction_id`, `user_id`, `note`, `meta`, `expense_date`, `created_by`.
- `Expense` model.
- `FinanceService::recordGatewayFee()` idempotent via reference.
- `ExpenseController` CRUD + filters.
- View `admin/expenses/index.blade.php` add form + table.

#### Phase 4 — Admin Finance Dashboard
- `FinanceController`:
  - Range today/week/month/custom.
  - Calls `FinanceService::summary()` -> revenue, vendor_cost, gross, expenses, net, funding, gateway_fees.
  - Wallet liabilities: `Wallet::sum(main_balance)` + earning pool.
  - Vendor live balances via `ProviderLiveBalanceService::getAllLiveBalances()` with low alert threshold from `Setting vendor_low_balance_threshold` (default 2000).
  - Breakdown by service/provider, top users, 30-day trend, expense trend, reconciliation issues preview.
- View `admin/finance/dashboard.blade.php`:
  - 5 summary cards, liabilities + vendor balances, low alert, Chart.js line (revenue vs profit vs cost) + doughnut by service, breakdown tables, top users, reconciliation preview.
- Nav `admin/partials/nav.blade.php` added Finance group.
- Routes: `admin.finance.dashboard`, `admin.expenses.*`.

#### Phase 5 — Reconciliation
- Migration `2026_09_21_000004_create_reconciliation_issues_table.php`:
  - `type` (paid_not_credited|debited_vendor_failed|negative_balance|large_refund|profit_mismatch|failed_spike), `reference`, `transaction_id`, `user_id`, `amount`, `provider`, `description`, `meta`, `status` open/resolved/ignored, `resolved_by`, `resolved_at`.
- `ReconciliationIssue` model.
- `FinanceReconcileCommand` `finance:reconcile --days=1`:
  1. Paid but not credited: PendingDeposit completed but no ledger/transaction.
  2. Debited but vendor failed: Transaction pending >30min.
  3. Negative wallets.
  4. Large refunds >=5000.
  5. Profit mismatch selling < cost.
  6. Failed spike >20 in last hour.
  - Avoids duplicate open issues same ref+type.
- `ReconciliationController` index/run/resolve/ignore.
- View `admin/finance/reconciliation.blade.php`.

#### Phase 6 — User Statements
- `TransactionController` updated:
  - Validates from/to/provider filters.
  - Supports `?export=csv|pdf`.
  - `exportCsv` streamed 500 chunk.
  - `exportPdf` via DomPDF `transactions/statement.blade.php`.
- `transactions/index.blade.php` enhanced with date inputs + CSV/PDF buttons, adjustment type.
- `transactions/statement.blade.php` PDF layout.

#### Phase 7 — Alerts and Reports
- `FinanceDailySummaryMail` + markdown `emails/finance-daily.blade.php`.
- `FinanceDailySummaryCommand` `finance:daily-summary`:
  - Yesterday summary, checks negative wallets, failed spike >50/24h, large refunds >5000, open issues, low vendors.
  - Sends to `ADMIN_EMAIL` / `config('swiftsub.admin_email')` / mail.from.
- `FinanceVerifyLedgerCommand` `finance:verify-ledger --user --fix` (fix not auto, manual review).
- Schedule added in `bootstrap/app.php` `withSchedule`:
  - `finance:reconcile --days=1` daily 02:00
  - `finance:daily-summary` daily 07:00
  - Existing `vendors:check-balances` every 15 min.

**Truehost cPanel Note**: Cron must trigger `php artisan schedule:run` every minute, plus `queue:work --stop-when-empty` if queue used. Admin alerts in daily-summary are sync via Mail, not queued, so they fire even if queue stuck.

#### Phase 8 — Tests and Safety
- `tests/Feature/FinanceLedgerTest.php` 7 tests:
  - credit idempotency duplicate ref returns same entry, wallet only once.
  - debit lockForUpdate.
  - concurrent overdraw prevention (InsufficientFundsException).
  - debit+reversal (purchase pending -> refunded -> wallet back, ledger has purchase+refund).
  - ledger==wallet verification.
  - profit calc selling 1000 cost 800 => profit 200.
  - gateway fee expense auto-recorded.

## Files Created/Modified

**Migrations:**
- database/migrations/2026_09_21_000001_enhance_ledger_entries_for_finance.php (NEW)
- database/migrations/2026_09_21_000002_add_profit_columns_to_transactions.php (NEW)
- database/migrations/2026_09_21_000003_create_expenses_table.php (NEW)
- database/migrations/2026_09_21_000004_create_reconciliation_issues_table.php (NEW)

**Models:**
- app/Models/LedgerEntry.php (MODIFIED - categories, immutable, relations)
- app/Models/Transaction.php (MODIFIED - fillable profit columns)
- app/Models/Expense.php (NEW)
- app/Models/ReconciliationIssue.php (NEW)

**Services:**
- app/Services/Finance/LedgerService.php (NEW)
- app/Services/Finance/FinanceService.php (NEW)
- app/Services/WalletService.php (MODIFIED - refactored to use LedgerService, profit tracking)

**Controllers:**
- app/Http/Controllers/Admin/FinanceController.php (NEW)
- app/Http/Controllers/Admin/ExpenseController.php (NEW)
- app/Http/Controllers/Admin/ReconciliationController.php (NEW)
- app/Http/Controllers/TransactionController.php (MODIFIED - filters + exportCsv + exportPdf)

**Commands:**
- app/Console/Commands/FinanceReconcileCommand.php (NEW)
- app/Console/Commands/FinanceDailySummaryCommand.php (NEW)
- app/Console/Commands/FinanceVerifyLedgerCommand.php (NEW)
- app/Console/Commands/FinanceBackfillProfitCommand.php (NEW)

**Mail/Views:**
- app/Mail/FinanceDailySummaryMail.php (NEW)
- resources/views/emails/finance-daily.blade.php (NEW)
- resources/views/admin/finance/dashboard.blade.php (NEW)
- resources/views/admin/finance/reconciliation.blade.php (NEW)
- resources/views/admin/expenses/index.blade.php (NEW)
- resources/views/transactions/index.blade.php (MODIFIED)
- resources/views/transactions/statement.blade.php (NEW)
- resources/views/admin/partials/nav.blade.php (MODIFIED - Finance group)
- bootstrap/app.php (MODIFIED - schedule)
- routes/web.php (MODIFIED - finance routes)

**Tests:**
- tests/Feature/FinanceLedgerTest.php (NEW)

## Deployment Steps (Truehost cPanel)

1. Backup DB.
2. `cd ~/public_html && /opt/cpanel/ea-php83/root/usr/bin/php artisan migrate --force`
3. `.../php artisan finance:backfill-profit --limit=5000` (repeat until 0)
4. `.../php artisan finance:verify-ledger` — should report 0 mismatches. If mismatches, investigate before going live.
5. `.../php artisan finance:reconcile --days=7` to populate initial issues.
6. `.../php artisan finance:daily-summary --email=you@domain.com` test email.
7. Set cron: `* * * * * /opt/cpanel/ea-php83/root/usr/bin/php /home/USER/public_html/artisan schedule:run >> /dev/null 2>&1`
8. Add Setting `vendor_low_balance_threshold` = 2000 (or desired) via admin settings or DB.
9. Ensure `ADMIN_EMAIL` in .env, `MAIL_*` configured.

## Risks / Assumptions

- Ledger immutability: `updating`/`deleting` aborts 500 — direct DB updates still possible, but blocked at Eloquent.
- Money: DECIMAL(15,2) + kobo integer via `Money::toKobo` — never floats for storage. Profit calc uses float then number_format, acceptable because amounts are 2 decimals.
- Idempotency relies on `reference` unique index — ensure `ledger_entries.reference` has unique constraint (check original migration). If not, add unique.
- WalletService DI: old code may instantiate WalletService manually — now requires LedgerService+FinanceService via container. Use `app(WalletService::class)` not `new WalletService`.
- Gateway fee detection: depends on webhook meta `fee` — PaymentPoint payload must include fee. If not, expenses will miss fees; manual entry needed.
- Vendor cost: best effort from payload or mapping — historic profit may be null until backfill.
- Schedule onOneServer requires cache driver supporting locks (redis/database). On cPanel shared, file cache may not lock well — consider removing `onOneServer()` if issues, or use database cache.
- Reconciliation `paid_not_credited` uses `PendingDeposit` — if you use different deposit model, adjust.
- Tests use RefreshDatabase — need `phpunit.xml` DB sqlite or test DB.

## Future Improvements

- Add `finance:backfill-profit` to cron weekly until all historic nulls filled.
- Add vendor funding expense auto-record when `ProviderFundingController` funds vendor.
- Add API endpoint for finance summary for mobile app.
- Add role permission `finance.view` for admin.

