# Bug Audit & Implementation Plan

_Audit date: 2026-11-09 · Scope: money paths (Fees, Canteen, Inventory POS, Courses, Accounts), schema, access control._
_Auth on `/school/*` was fixed earlier (all 950 routes now require login; demo login is local-only)._

Legend: **[R]** = reproduced on a copy of the database · Severity: P0 (money/data loss) → P3 (cleanup)

---

## 1. Bug list

### A. Schema & setup

| # | Sev | Bug | Where |
|---|---|---|---|
| A1 | P0 | `cashier_shifts`, `fee_payment_splits`, `fee_receipt_deliveries` have **no migration** — they exist only in the committed `database.sqlite`. On any fresh install, `storePayment` crashes. | `FeeController` |
| A2 | P1 | `class_sections` table does not exist anywhere → `/school/get-sections/{id}` returns **500** **[R]** (section dropdown on Collect Fees is broken). | `FeeController.php:401` |
| A3 | P1 | `migrate:fresh --seed` fails: `ModulesSuiteSeeder` inserts `hostel_rooms` with a non-existent `block_id` (FK violation) **[R]**. Blocks any automated test setup. | `database/seeders/ModulesSuiteSeeder.php` |
| A4 | P2 | `FeeMaster` rows are created with hard-coded `session_id = 1`. | `FeeController.php:787, 878` |

### B. Fee collection (`FeeController`)

| # | Sev | Bug | Where |
|---|---|---|---|
| B1 | P0 | If the amount is 0/missing, the payment is saved as **₹500** (fallback). | `:204-206` |
| B2 | P0 | `amount_paid` from the form (default `value="2000"`) wins over the per-item `fees[][amount]`; amount is client-trusted and never checked against what is actually due. | `:196-203`, `collect.blade.php:1023` |
| B3 | P0 | Every selected allocation is set to **`paid`** regardless of how much was paid. Partial payments are impossible; ₹1 clears a ₹28,000 head. With no items, the *first unpaid* allocation is silently marked paid. | `:291-318` |
| B4 | P0 | When paying via `fees[]`, the payment's `allocation_id` stays `NULL` → per-head "Paid" column can't find it, and **revert never restores the allocation**. View hides this with `if paid && paidForThis==0 → paidForThis = feeAmt`. | `:225`, `collect.blade.php:654-655` |
| B5 | P0 | No DB transaction: payment, splits, shift totals, delivery log and allocation updates are independent writes. | `storePayment` |
| B6 | P1 | `fees[][discount]` and `fees[][fine]` are posted but ignored. | `:299-307` |
| B7 | P1 | Split tender amounts are not validated against `amount_paid` (cash+UPI+card can be ≠ total). | `:236-260` |
| B8 | P1 | Shift register only counts `Cash` / `Card / POS` / `QR / UPI` / `Bank Transfer`; `Cheque` and `Other` disappear from Z-report. Shift totals are not reversed on revert. Shift is not tied to the cashier (`latest()` open shift of anyone). | `:263-274`, `:359-371` |
| B9 | P1 | Receipt number = `YIS-` + `rand(1,99999)` → non-sequential, collision-prone (loop is racy); user-supplied `school_receipt_no` accepted unchecked. | `:208-215` |
| B10 | P1 | `applyDiscount` subtracts from the **already-discounted** `final_amount` and overwrites `discount_amount` → stacking / wrong totals; missing discount defaults to ₹500. | `:329-350` |
| B11 | P1 | Balance formula double-counts discounts: `feeMaster.amount − paid − discount_amount` here vs `final_amount` (already net of discount) on the dashboard. Dashboards disagree. | `:109-114`, `dashboard()` |
| B12 | P1 | `revertPayment` hard-deletes the payment (no audit trail, no reason, no permission). | `:359-371` |
| B13 | P2 | Fake success: `waiveFine` only flashes a message; `fineQuote` returns `{}`; WhatsApp receipts are logged as `sent` with fake IDs and fallback phone `9876500015`. | `:352, 373, 277-289, 453` |
| B14 | P2 | `collectFeesData` shows **₹28,200** due for any student with nothing due. | `:435` |
| B15 | P2 | `siblingSuggestions` returns hard-coded `discount_id = 998`; `orWhere` inside `whereHas` matches unrelated guardians with similar names. | `:481-515` |
| B16 | P2 | Fee status vocabulary is inconsistent: `unpaid / partial / paid / waived / Pending`. | throughout |
| B17 | P3 | Fee payments never post to Accounts (income / bank balance); the "deposit to account" select in the form is hard-coded `1/2/3` and ignored. | `collect.blade.php:915` |

### C. Canteen (`CanteenController`)

| # | Sev | Bug | Where |
|---|---|---|---|
| C1 | P0 | Declined sale still consumes stock: stock is decremented, then a 422 is **returned** inside `DB::transaction` → transaction commits **[R]** (3 units lost on an "insufficient balance" sale). | `:386-407` |
| C2 | P0 | **Negative quantity accepted**: `qty: -5` creates a ₹0 order and *adds* 5 units to stock **[R]**. | `:372` |
| C3 | P0 | Refunds unbounded: amount can exceed the order, the same order can be refunded repeatedly, and a **voided** order can be refunded (double credit). No transaction. | `refundStore :1223` |
| C4 | P0 | Void refunds the full `net_total` to the wallet even when the wallet paid only part (split tender) → wallet gains the cash portion. Status check is outside the transaction (double-void race). | `posVoid :528` |
| C5 | P0 | Wallet loaded outside the transaction without `lockForUpdate` → two concurrent sales can overdraw. Same for `walletAdjust`, `posTopup`. | `:361`, `:818`, `:591` |
| C6 | P1 | Stock not checked: sold-out / inactive / out-of-stock items still sell; stock goes negative. | `:370-390` |
| C7 | P1 | Tenders not reconciled with the bill (cash+UPI+card+wallet ≠ total accepted); discount unlimited and unauthorised. | `:331-346, 392` |
| C8 | P2 | Tax always `5% × net` ignoring `product.tax_rate`; "shift summary" counts all of today's orders, not the shift. | `:427, 462` |
| C9 | P0 | Controller uses column `wallet_number`, but the table has `wallet_no` → wallet creation, wallet search and scan-to-pay by wallet number throw SQL errors. _(found in Phase 0)_ | `:291, 353, 662, 711, 1342` |

### D. Other modules

| # | Sev | Bug | Where |
|---|---|---|---|
| D1 | P1 | Inventory POS: unit **price comes from the client** (`$line['price']`), no stock check, negative qty allowed. | `InventoryController.php:~512-520` |
| D2 | P1 | Course orders: `amount` is free-form (not tied to course price/coupon); coupons not validated or counted (`max_uses`, `min_amount`, expiry); refund repeatable and doesn't revoke enrolment. | `CourseController.php:761-851` |
| D3 | P2 | Accounts: income/expense delete reverses bank balance but there's no edit path that keeps balances consistent; no transaction. | `AccountsController.php:146-290` |

### E. Access & cross-cutting

| # | Sev | Bug |
|---|---|---|
| E1 | P1 | No roles/permissions: any logged-in user (teacher) can revert receipts, refund, adjust wallets, delete fee groups. `users` table has no `role` column. |
| E2 | P2 | `Auth::id() ?? 1` everywhere — now that auth is enforced this is dead code, but it hides mistakes. |
| E3 | P2 | `GET /logout` (CSRF-able logout). |
| E4 | P3 | `$guarded = []` on all models; ~half the controllers have no `validate()`. |

---

## 2. Implementation plan

Each phase is one reviewable commit/PR. Phases 1–3 are the critical path; 4–6 can follow in any order.

### Phase 0 — Make the app buildable and testable (prerequisite) ✅ DONE 2026-11-09

**Result:** `migrate:fresh --seed` succeeds on an empty DB; `php artisan test` → 19 passing.
Bugs not yet fixed are pinned by 8 `@group known-bug` tests (excluded by default; run with
`php artisan test --group=known-bug`). When a phase fixes one, delete its `@group known-bug` tag.

- Migration `2026_11_09_000000_create_fee_pos_support_tables` (guarded with `hasTable`, safe on the existing DB).
- `getSections()` now uses `sections.class_id`.
- `ModulesSuiteSeeder`: creates hostel/room type if missing; alumni event, lab sessions, canteen wallet/transactions updated to the new module schemas. (`DatabaseSeeder` only calls `ModulesSuiteSeeder`; the other 23 seeders each run cleanly on their own.)
- `phpunit.xml`: in-memory SQLite forced (tests previously would have used `database/database.sqlite`), `DEMO_LOGIN=false`, `known-bug` group excluded.
- `tests/Concerns/BuildsFeeFixtures.php` + tests: `AuthAccessTest`, `Fees/FeeSetupTest`, `Fees/FeeCollectionTest`, `Canteen/CanteenPosTest`.

Original task list:
1. Add migration `2026_11_09_000000_create_fee_pos_support_tables` for `cashier_shifts`, `fee_payment_splits`, `fee_receipt_deliveries` — copy the column definitions from the current SQLite schema; wrap each in `if (!Schema::hasTable(...))` so the existing DB is unaffected. **(A1)**
2. Fix `getSections()` to read `sections` filtered by class via the real relation (`SchoolClass::with('sections')`), drop `class_sections`. **(A2)**
3. Fix `ModulesSuiteSeeder` FK order (create hostel blocks before rooms). **(A3)**
4. Configure `phpunit.xml` for `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`; add a minimal `FeeTestFactory` helper (school, session, class, student, group → type → master → allocation).
   - _Done when:_ `php artisan migrate:fresh --seed` succeeds and `php artisan test` runs green.

### Phase 1 — Fee payment correctness (B1–B7, B9, B11, B14, B16) ✅ DONE 2026-11-10

**Result:** `php artisan test` → 44 passing; all 5 fee known-bug tests now pass and are in the default run.
Only the 3 canteen known-bug tests remain (Phase 3).

- Migration `2026_11_10_000000_add_partial_payment_tracking_to_fees`: `paid_amount`, `needs_review`,
  `fee_payment_items`, `fee_receipt_sequences`, `fee_payments.manual_receipt_no`; statuses normalised; back-fill.
  On the current DB: 5 heads clean, **15 flagged `needs_review`** (12 marked paid with no payment, 3 over-collected) — shown with a "Review" badge on Collect Fees.
- `App\Services\Fees\FeeCollectionService` (collect / reverse) + `ReceiptNumberGenerator` (`YIS-2026-000001`, gap-free, rolled back with the payment).
- `StudentFeeAllocation::balance` is the single source of truth; used by Collect Fees, fee dashboard, due fees, DataTables feed, main dashboard, student profile.
- Collect view: no ₹2,000/₹500 defaults; submit disabled until valid; overpay flagged; split must match; wallet tender disabled; Quick FIFO Pay now really spreads the lump sum; error alert added.
- Receipt lists one line per head; shows the school's own receipt no.
- Revert now reverses each head's `paid_amount` (still deletes — Phase 2 turns it into a void).
- Deferred to Phase 2 as planned: per-item discount/fine inputs (now shown as "—"), WhatsApp still logged as "sent", shifts ignore Cheque/Other.

**New bug found during Phase 1 UI check:**

| # | Sev | Bug |
|---|---|---|
| U1 | P1 | ✅ **Fixed 2026-11-12.** jQuery and Bootstrap JS/CSS were never loaded, so every Bootstrap modal rendered inline at the bottom of the page and "Collect Selected" / "Quick FIFO Pay" / "Apply Discount" / "Revert" appeared to do nothing. Fix: `public/js/bs-compat.js` (dependency-free: Bootstrap 4 **and** 5 `data-*` attributes for modals, alert dismiss, tabs, dropdowns; `$(..).modal()`; Esc / backdrop close; stacked modals; `*.bs.modal` events) + `public/css/modals.css` (scoped to `.modal:not(.fixed)` so the Tailwind overlays are untouched), and jQuery 3.7.1 from code.jquery.com (pinned, SRI) so pages like Hostel → Rooms work. If the CDN is unreachable, modals still work via a tiny `$` fallback. Checked in the browser: Collect Fees (collect / discount / revert / FIFO), canteen refunds (BS5 attributes), compliance tabs, engagement dropdown, hostel edit room. |

Original task list:
1. Add migration: `student_fee_allocations.paid_amount decimal(10,2) default 0`, `fine_amount`, and a `fee_payment_items` table (`fee_payment_id`, `allocation_id`, `amount`, `discount`, `fine`). One receipt can now cover many heads.
2. Create `App\Services\FeeCollectionService::collect(Student, array $items, array $tenders, User)`:
   - Validate every `allocation_id` belongs to the student and is not paid/waived.
   - Server-side `due = final_amount − paid_amount`; reject `amount > due` or `amount ≤ 0`.
   - `amount_paid = Σ items` (ignore client `amount_paid`); require `Σ tenders == amount_paid` when split.
   - Inside `DB::transaction` with `lockForUpdate()` on the allocations: insert payment, items, splits; increment `paid_amount`; set status `partial` / `paid`; update the shift.
3. Receipt numbers: `fee_receipt_sequences` table (prefix + year + next value) read with `lockForUpdate` → `YIS/2026/000123`. Keep user-supplied number only behind a permission. **(B9)**
4. Normalise status to an enum `unpaid|partial|paid|waived` (data migration mapping `Pending → unpaid`). **(B16)**
5. Single source of truth for balances: `StudentFeeAllocation::balance()` = `final_amount + fine − paid_amount`; use it in `collect`, `dashboard`, `dueFees`, `collectFeesData` (also removes the ₹28,200 fallback). **(B11, B14)**
6. Update `collect.blade.php`: drop the `amount_paid=2000` default and the `paidForThis` patch; post only `fees[]` + tenders.
   - _Tests:_ partial payment → `partial`; overpay rejected; foreign allocation rejected; split mismatch rejected; zero amount rejected; two concurrent payments can't exceed due.

### Phase 2 — Fee reversals, discounts, fines, shifts (B8, B10, B12, B13, B6) ✅ DONE 2026-11-11

**Result:** `php artisan test` → 87 passing (4 new test files: `FeeVoidTest`, `FeeDiscountTest`, `LateFineTest`, `CashierShiftTest`).

- Migration `2026_11_11_000000_add_void_fines_and_shift_tracking_to_fees` (guarded, re-runnable).
- **Void (B12):** revert keeps the receipt (`status=voided`, who/when/reason/note), reverses fee, fine and any waiver made with it, and corrects the shift if still open. A global scope hides voided receipts from every total; history, transactions and the receipt page show them marked VOID.
- **Discounts (B10):** `FeeAdjustmentService::applyDiscount` — from gross, replaces (never stacks), applies to selected items or the whole group, rejects going below what's paid, 100% → `waived`. Fake options 997/998/999 removed.
- **Late fines (B6, B13):** `LateFineCalculator` — fee master's own `fine_amount` if set, else all active rules (Daily / Fixed / Percentage with grace days). Fines freeze when money/waivers are recorded, so paying the fee never erases them. Collect form takes a fine per item; leaving part of it needs "collect later" or a waiver reason (recorded in `fee_fine_waivers`). `fineQuote` and `waiveFine` are real. Switch off with `FEE_LATE_FINES=false`.
  On the current DB this produces fines on 16 overdue heads, ₹14,920 in total (largest ₹5,690).
- **Shifts (B8):** shifts belong to a cashier (open via "Open My Shift"; one each); payments go to the taker's shift; cheque/other counted; close-shift variance now includes the opening float; only the owner can close.
- **WhatsApp:** deliveries recorded as `queued` (no fake message ids, no fallback phone); resend endpoint says "queued".
- Also removed fake fallbacks on Collect Fees summary (₹48,700 / ₹14,000 / ₹6,500 / ₹28,200).

Original task list:
1. Replace hard delete with **void**: `fee_payments.status = active|voided`, `voided_by`, `voided_at`, `void_reason` (required). Void reverses `paid_amount` per item and the shift totals in one transaction. **(B12)**
2. `applyDiscount`: compute from `feeMaster.amount` (gross), store `discount_id`; recompute `final_amount = gross − discount`; reject if it would go below `paid_amount`; remove ₹500 default. **(B10)**
3. Implement fines from `fee_fine_rules` (`Daily / Fixed / Percentage`, `grace_days`) in a `FineCalculator`; `fineQuote` returns real numbers; `waiveFine` writes a waiver record (`allocation_id`, amount, reason, approver). Honour `fees[][fine]` / `[discount]` from the modal. **(B6, B13)**
4. Shifts: `cashier_shifts.user_id`; one open shift per cashier; map **every** payment mode (add `cheque`, `other` columns or a JSON breakdown). **(B8)**
5. WhatsApp: until a real provider exists, record status `queued`, not `sent`; remove fallback phone; UI says "queued". **(B13)**

### Phase 3 — Canteen money safety (C1–C7, C9) ✅ DONE 2026-11-12

**Result:** `php artisan test` → 129 passing; the last 3 known-bug tests now pass (no `@group known-bug` tests remain).
`phpunit.xml` memory limit raised to 1G (the suite exhausted the default 128M).

- Migration `2026_11_12_000000_add_tender_breakdown_and_refund_tracking_to_canteen`: per-tender amounts, `refunded_amount` / `wallet_refunded`, `client_uuid` (unique), legacy status `paid` → `completed`; back-filled.
- `App\Services\Canteen\CanteenLedger` — every money movement (sale, void, refund, top-up, adjustment, leaver pay-back / forfeit / transfer) in one transaction with wallet / order / product rows locked; errors throw so everything rolls back; every wallet change writes before/after balances.
- **Sale:** qty 1–50 whole numbers; product must be on sale and not sold out; stock checked (setting `stop_sales_at_zero_stock`, default on); prices only from the menu; tenders must equal the bill; discount ≤ bill, needs a reason, capped by `max_discount_pct` (default 100); cash can be switched off (`enable_cash_at_pos`); `client_uuid` makes retries charge once.
- **Wallet controls now enforced server-side:** status must be active, balance (unless `allow_overdraft`), per-bill limit, daily limit (parent's if set), PIN (`pin_mode` always / above amount).
- **Void / refund:** only the wallet's share goes back to the wallet (cash part reported as "hand back"); refunds capped at what is left, to wallet only up to what the wallet paid; voided or fully refunded bills cannot be refunded; reasons required.
- **C9:** `wallet_number` → `wallet_no` (plus a read accessor for the views); wallet search / open / leaver transfer fixed.

**Found and fixed during Phase 3:**

| # | Sev | Bug |
|---|---|---|
| C10 | P0 | The live POS sends `{tender: "wallet"}` but the server read `method`, so **every POS sale was recorded as cash and wallets were never charged**. |
| C11 | P1 | Wallet PIN / limits never worked: code used non-existent `pin_code`, `pin_requirement`, `effective_daily_limit`; saving a PIN crashed and the POS showed no limits. |
| C12 | P1 | Close-to-zero data issue: the current DB has **17 refunds (₹980) on orders that were also voided** — those wallets were very likely credited twice. Needs a manual check; not changed automatically. |

**Still open (not in scope):** C8 tax per product (still 5% of net); `public/js/pos.js` is an unused copy of the POS script inlined in `canteen/pos.blade.php`; holder subtitle shows a literal `&middot;`.

Original task list:
0. Replace `wallet_number` with `wallet_no` everywhere in `CanteenController` and its views. **(C9)**
1. In `posSale`: validate input (`lines.*.qty integer|min:1|max:50`, product exists, active, not sold out). **(C2, C6)**
2. Move wallet lookup **inside** the transaction with `lockForUpdate()`; lock products too; check stock `>= qty` before decrementing. **(C5, C6)**
3. Replace every `return response()->json(..., 422)` inside the closure with throwing a `CanteenSaleException` caught outside → transaction rolls back. **(C1)**
4. Reconcile tenders: `Σ payments == finalTotal`; cap discount (setting `canteen_settings.max_discount_pct`) and require reason. **(C7)**
5. Store per-tender breakdown on the order (`wallet_amount`, `cash_amount`, …). Void refunds only `wallet_amount` to the wallet; lock the order row and re-check status inside the transaction. **(C4)**
6. Refunds: `amount ≤ net_total − Σ previous refunds`, order must be `completed` (not voided), transaction + lock; set order status `refunded` / `partially_refunded`. **(C3)**
7. Wrap `walletAdjust`, `posTopup`, `walletTopup` in transactions with locked wallet; reject top-ups on frozen/left wallets.
   - _Tests:_ the two reproduced cases (declined sale keeps stock; negative qty rejected), overdraft race, refund > total, refund after void, split-tender void.

### Phase 4 — Roles & permissions (E1–E3) ✅ DONE 2026-11-12

**Result:** `php artisan test` → 143 passing (new `PermissionsTest`).

- `users.role` already existed (`SUPERADMIN`, `SCHOOL_ADMIN`, `ACCOUNTANT`, `TEACHER`); added `CASHIER`. Its DB default is `SCHOOL_ADMIN`, so the `User` model now defaults new accounts to `TEACHER` (least privilege). Unknown/empty roles are treated as `TEACHER`.
- **`config/permissions.php`** is the single table: role → abilities, and controller action → ability (verb-aware, first match wins). Enforced by the `action.allowed` middleware (`EnsureActionAllowed`) on the whole `/school` group; gates are defined from the same table so `@can` works in Blade. Matching on the controller action also covers unnamed alias routes.
- Covered: fees (view / collect / void / concession / configure), accounts, canteen (view / pos / refund / wallets / manage), payroll & loans, inventory sales & purchasing, course orders & refunds. Everything else stays open to signed-in users, as before.
- Default matrix: admins everything · **Accountant** all finance · **Cashier** view fees, collect fees, canteen POS & top-ups, inventory sales, course orders — no voids, refunds, discounts, waivers, wallet adjustments or setup · **Teacher** no finance.
- UI: finance menus/links hidden per role; Revert / Apply Discount / Waive / Collect buttons hidden without the ability; POS void only for `canteen.refund`; role shown in the user menu; friendly 403 page.
- Logout is POST-only (form in the user menu); `GET /logout` removed.
- `Auth::id() ?? 1` / `->name ?? '…'` fallbacks removed from 6 controllers (all routes are signed-in now).
- Two guard tests keep the table honest: every rule points at a real method, and every Fee/Accounts/Canteen route is covered by some rule.
- Fixed on the way: Collect Fees returned 500 when opened with no student selected (introduced in Phase 2's WhatsApp label).

Original task list:
1. Migration: `users.role` (`superadmin|schooladmin|accountant|teacher|cashier`), seed existing demo users.
2. Gates in `AuthServiceProvider`: `fees.collect`, `fees.void`, `fees.discount`, `fees.configure`, `canteen.pos`, `canteen.refund`, `canteen.wallet.adjust`, `accounts.manage`.
3. Apply via route middleware `can:` on the relevant route groups; hide buttons with `@can` in Blade.
4. Make logout POST-only; replace `Auth::id() ?? 1` with `$request->user()->id`. **(E2, E3)**

### Phase 5 — Other modules (D1–D3) ✅ DONE 2026-11-12

**Result:** `php artisan test` → 167 passing (new `tests/Feature/Phase5/*`: inventory sales, course orders, accounts).

- **Inventory POS (D1):** only item ids and whole quantities (1–1000) are taken from the browser; price is the item's selling price (unit price if none); tax 0 (items have no tax field); stock checked with rows locked (duplicate lines merged first); discount ≤ bill; vendor required for vendor billing; one transaction; invoice no. from the row id (no more count+1 race). Validation errors now shown on the POS page.
- **Course orders (D2):** amount must equal course price − coupon; coupons checked (active, dates, max uses, course list, minimum price, per-learner limit — refunded orders don't count) and `times_used` incremented in the same transaction; no buying the same course twice; refund once, only paid orders, and it now **cancels the bought enrolment** (re-buying restores it); coupon creation rejects >100% and duplicate codes instead of appending a random suffix.
- **Accounts (D3):** income/expense create & delete move the bank balance inside one transaction with the account row locked; invoice/voucher numbers unique; amounts > 0; bank accounts and income/expense heads that entries use cannot be deleted.
- **Layout:** error flashes and validation errors now show on every page (only success did before). The 27 pages that already print their own errors declare `@section('flash_handled', '1')` so nothing appears twice.

**Not done, on purpose (B17):** fee / course / canteen receipts are **not** auto-posted into Accounts incomes. The Accounts dashboard already adds fee collections from `fee_payments` directly, so posting them as incomes too would count them twice. Needs a decision on which screen is the source of truth.

**Data notes (current DB, not changed):** bank accounts #1–#5 show balances that don't match opening balance + their incomes − expenses (seed data); 53 near-identical "Punjab National Bank" accounts and many `AUTOTEST25-*` coupons look like leftovers from the Python smoke-test scripts. Pre-existing UI nit: Inventory → Sales shows the success message twice (page + layout).

Original task list:
1. Inventory POS: price from `InventoryItem.selling_price`; stock check + lock; `qty ≥ 1`; transaction. **(D1)**
2. Course orders: compute amount from course price − validated coupon; increment `used_count` atomically; refund once, revoke enrolment. **(D2)**
3. Accounts: transactions around balance changes; post fee/course/canteen receipts to `incomes` + bank account (optional, configurable). **(D3, B17)**

### Phase 6 — Hardening (E4, A4) ✅ DONE 2026-11-13

**Result:** `php artisan test` → 175 passing (new `tests/Feature/Phase6/HardeningTest`); `migrate:fresh --seed` still clean.

- **Audit log:** migration `2026_11_13_000000_create_audit_logs_table`; `App\Models\Concerns\Auditable` trait records create / update / delete with user, changed fields before → after, URL and IP. On 17 models: fee payments, payment lines, fee items, fine waivers, discount types, canteen wallets / bills / refunds / top-ups / products, bank accounts, incomes, expenses, course orders & coupons, inventory sales, users (so role changes are tracked). Written in the same transaction, so rejected operations leave no trace; `pin` / `password` are never stored. **Audit Log** page (`/school/audit-log`, user menu) with filters — admins only (`audit.view`).
- **Explicit `$fillable`** on the money models (they all had `$guarded = []`). Real case closed: canteen product update passed `$request->except(...)` straight to `update()`, so any column (even `id`) could be set.
- **Form Requests:** validation of the 15 money endpoints moved to `app/Http/Requests/{Fees,Canteen,Accounts,Courses,Inventory}` (rules unchanged; permissions stay in `config/permissions.php`; business rules stay in the services).
- **A4:** `AcademicSession::currentId()` (session marked current, else newest) replaces hard-coded session `1` in fee groups, assessments and surveys.

Original task list:
- Form Request classes for all money endpoints; replace `$guarded = []` with `$fillable` on financial models.
- Use the current academic session instead of `session_id = 1`. **(A4)**
- Add an `audit_logs` table written by model observers on `FeePayment`, `StudentFeeAllocation`, `CanteenWallet`, `CanteenOrder`.

---

## 3. Suggested order & effort

| Phase | Depends on | Size |
|---|---|---|
| 0 Buildable + tests | — | S |
| 1 Fee payment correctness | 0 | L |
| 2 Fee reversals/discounts/fines | 1 | M |
| 3 Canteen safety | 0 | M |
| 4 Roles | — | M |
| 5 Other modules | 0 | M |
| 6 Hardening | 1–5 | M |

Phases 1 and 3 touch different files and can be done in parallel after Phase 0.

**Data note:** existing `paid` allocations created by the buggy flow have no reliable link to payments. Phase 1's data migration should back-fill `paid_amount` from `fee_payments.allocation_id` where present, and otherwise set `paid_amount = final_amount` for `paid` rows (matching what the UI currently shows), flagging those rows for manual review.
