# Collect Fees — Module Analysis & Calculation Upgrade Plan

_Analysis date: 2026-11-11. Scope: the `collect-fees` counter (route `/collect-fees`) and every calculation
that feeds it — balances, concessions, late fines, splits, advances, shifts, carry-forward and reports._
_Companion to [FEES_UPGRADE_PLAN.md](FEES_UPGRADE_PLAN.md), which covers the module's **features**. This one
covers its **arithmetic**: where the numbers are produced, where they can disagree, and what to change._

All figures in §2 and §4 were measured against `database/database.sqlite` as it stands today.

> ### Status — 2026-11-11
> **The three P0 defects and P1-5 are fixed**, with tests. `php artisan test tests/Feature/Fees` → **406 passing**;
> `npm run test:js` → **10 passing**.
>
> | Item | State |
> |---|---|
> | P0-1 lump sum bills fines on top | **fixed** — `planLumpSum()` takes fee *and* fine out of the lump sum |
> | P0-2 "oldest first" was DOM order | **fixed** — `fifoOrder()` sorts by due date then id, matching `FeeCredit::apply` |
> | P0-3 overpayment needs two receipts | **fixed** — tendered / change / keep-as-credit on the collect form; one receipt |
> | P1-5 reconciler blind to receipts with no lines | **fixed** — `leftJoin`; the 14 live receipts (₹44,000) now report |
> | P1-1 tolerance mismatch | **narrowed** — the browser now compares integer paise exactly, so the 0.008 band is unreachable; the single `config('fees.tolerance')` of M0.2 is still to do |
> | P1-2 float accumulation in the browser | **fixed** — `PAY` holds integer paise; nothing is parsed back out of a formatted string |
> | P1-3 three locales on one page | **fixed in the JS** — `money()` is the only formatter; the Blade side still uses `number_format` |
>
> Everything else below stands as written. The remaining `fees:reconcile` failures on this database
> (shift totals, four unposted online/challan payments) are pre-existing seed-data issues in code this
> change did not touch.
>
> **Still open from M0/M1, in order:** extract the allocator into a shared PHP `FeeAllocator` + a
> `/collect-fees/quote` endpoint so the preview is computed by the code that records it (M0.3, second half);
> one `config('fees.tolerance')` (M0.2); cash round-off (M1.2); decide the 14 unlinked receipts (M1.3);
> reconcile the student bar (M1.5); split advance out of the by-class and by-cashier reports (M1.6).

---

## 1. How the module is built

### 1.1 Request map

| Route | Controller | Purpose |
|---|---|---|
| `GET /collect-fees` | `FeeController@collect` | the counter page: find student, list heads, totals |
| `GET /collect-fees/data` | `FeeController@collectFeesData` | DataTables feed for the student list |
| `GET /collect-fees/rapid/student-suggestions` | `FeeController@studentSuggestions` | type-ahead with each student's due |
| `GET /collect-fees/fine-quote` | `FeeController@fineQuote` | re-quotes fines when the payment date changes |
| `POST /collect-fees/pay` \| `/store` | `FeeController@storePayment` | records the receipt |
| `POST /collect-fees/waive-fine` | `FeeController@waiveFine` | waives fine on one head |
| `POST /collect-fees/revert/{id}` | `FeeController@revertPayment` | voids a receipt |

### 1.2 Calculation layers

```
  BROWSER                         CONTROLLER / REQUEST             SERVICE (authoritative)
  ───────                         ────────────────────             ───────────────────────
  collect-fees.js                 StoreFeePaymentRequest           FeeCollectionService
   updateCollectButtonState()      shape + backdate rules           normaliseItems / normaliseTenders
   prepareCollectModal()                                            assertPayable  ← the real gate
   recalcModalTotal()             FeeController@collect             record() in one DB transaction
   applyFifoLumpSum()              totalAssigned / totalPaid /     LateFineCalculator (accrued/due/freeze)
   calculateSplitBalance()         totalConcession / totalFine /   FeeAdjustmentService (concession, waiver)
   refreshFinesForDate()           balanceDue, fineDue[]           FeeCredit (advance / apply / reverse)
                                                                   AccountsPoster, ReceiptNumberGenerator
  collect.blade.php               StudentFeeAllocation             FeeReconciler (read-only drift report)
   $dueNow, $groupDue, $bal         getBalanceAttribute()
   data-due-amount / data-fine      getGrossAmountAttribute()
                                    syncStatus()
```

The design is sound: **the browser never decides an amount.** It proposes `items[allocation_id] => {amount, fine}`
and the server recomputes every limit in `assertPayable()` under `lockForUpdate()`, inside one transaction, with an
idempotency key. The defects below are therefore not "the client can cheat" — they are **the client and the server
computing different numbers**, and **the server's own formulas being incomplete**.

### 1.3 The eight stored money columns

Every figure on the page is derived from these, per fee head (`student_fee_allocations`):

| Column | Meaning | Who writes it |
|---|---|---|
| `fee_masters.amount` | gross price of the head (the *current* price) | `FeeStructureService::saveGroup/revisePrice` |
| `discount_amount` | concession given | `FeeAdjustmentService::applyDiscount` |
| `final_amount` | payable = gross − concession | same; `revisePrice`; `CarryForwardService` |
| `paid_amount` | fee collected | `FeeCollectionService`, `FeeCredit::apply` |
| `fine_assessed` | fine frozen onto the head | `LateFineCalculator::freeze` |
| `fine_paid` | fine collected | `FeeCollectionService` |
| `fine_waived` | fine forgiven | `FeeAdjustmentService::waiveFine`, counter waiver |
| `status` | unpaid / partial / paid / waived / carried / written_off | `syncStatus()` |

Derived:
```
balance   = max(0, final_amount − paid_amount)              [0 when status = waived]
fine_due  = max(0, accrued(asOf) − fine_paid − fine_waived)
accrued   = max(fine_assessed, live_rule_value)             ← monotonic by design
due_now   = Σ balance + Σ fine_due
```
Every change to the eight columns is mirrored into `fee_ledger_entries` as deltas (548 rows today), and
`FeeReconciler` re-adds the receipts and the ledger to report drift. **This is the module's strongest asset
and the upgrade must not weaken it.**

---

## 2. Calculation defects — found, with evidence

Severity: **P0** wrong money on a receipt · **P1** wrong number shown or silently uncollectable · **P2** formula incomplete.

### P0-1 — FIFO lump sum bills fines on top of the lump sum
`public/js/collect-fees.js:250` `applyFifoLumpSum()`

The cashier types "parent is paying ₹5,000". The function subtracts only `data-due-amount` (fee) while selecting heads,
then spreads the lump sum across `.payment-amount-input` only. `prepareCollectModal()` has already pre-filled every
`.payment-fine-input` with that head's **full** fine, and nothing clears them.

> Result: a ₹5,000 lump sum produces a receipt of ₹5,000 **+ every selected head's fine**. With the live rules
> (§2 P2-1) that is routinely hundreds to thousands of rupees more than the parent handed over. The server accepts it:
> each line is within its own cap, so `assertPayable()` passes.

### P0-2 — "oldest first" FIFO is not oldest first
Same function. `document.querySelectorAll('.fee-item-checkbox')` returns **DOM order**, which is
`collect.blade.php`'s `groupBy(fee group name)` → allocation id. The comment says "oldest first"; the code is
"whatever group happens to render first".

This also makes the counter the only allocator in the codebase that does *not* order by due date:

| Allocator | Order |
|---|---|
| `FeeCredit::apply` | `sortBy([due_date, id])` ✓ |
| `ExternalPaymentService::splitDues` | `sortBy([due_date, id])` ✓ |
| `applyFifoLumpSum` (counter) | DOM / group order ✗ |

> Result: the same ₹5,000 is applied to different heads depending on whether it arrives by counter, by credit, or
> by gateway — so arrears age differently per channel and the defaulter list disagrees with the receipts.

### P0-3 — Overpayment at the counter is impossible
`FeeController@storePayment` never passes `advance`, and `StoreFeePaymentRequest` does not accept it, although
`FeeCollectionService::record()` fully supports it (`advance_amount`, `FeeCredit::add('advance')`, reconciler
check, reversal on void).

> Result: a parent paying ₹5,000 against ₹4,800 of dues cannot be served in one transaction. The cashier must
> record ₹4,800 here and then ₹200 through the separate Fee-credit → Advance form (`CreditController@advance`),
> producing **two receipt numbers for one cash handover**. In practice cashiers will instead round the fee lines
> up or pocket the difference off-book. This is the single largest functional hole in the collection maths.

### P1-1 — Client and server disagree on tolerance
`recalcModalTotal()` rejects a line at `v > max + 0.001`; `assertPayable()` rejects at `amount − balance > 0.009`.
Between the two sits a 0.008 band where the browser disables the submit button for an amount the server would have
accepted, and (in the fine-shortfall branch) a band where the browser demands a waiver reason the server would not.
Nowhere is the tolerance named once.

### P1-2 — Float accumulation in the browser total
`recalcModalTotal()` does `sum += v` over every input with no rounding, then `toFixed(2)`. `calculateSplitBalance()`
adds five tenders the same way and compares with `Math.abs(diff) < 0.01`. With many heads the displayed
"Total payable" can land a paisa away from the server's `round(Σ(amount+fine), 2)`, which then rejects the split with
"Split amounts add up to ₹X but the payment is ₹Y" — for a difference the cashier cannot see or fix.

### P1-3 — Two locales for one page
`updateCollectButtonState()` formats the pay-bar with `toLocaleString('en-US')` (1,234,567.00);
`calculateSplitBalance()` uses `toLocaleString('en-IN')` (12,34,567.00); `recalcModalTotal()` uses bare `toFixed(2)`.
Three groupings for the same rupee on one screen. Worse, `updateQrCode()` and `calculateSplitBalance()` **re-parse**
`#total-payable` back out of its own innerText with `replace(/[^0-9.]/g,'')` — a stringly-typed round trip that
breaks the moment anyone switches that element to a grouped format.

### P1-4 — `Assigned − Concession − Paid` need not equal `Balance`
`FeeController@collect` sums `totalAssigned` from `gross_amount`, which for a non-arrears head reads
**`feeMaster->amount` — today's price**, while `balance` comes from `final_amount`, which is the price at the time
of assignment or of the last applied revision. `revisePrice()` deliberately **skips** heads already paid beyond the
new price (`$skipped++`) and heads that are waived/carried/written-off.

Measured: one head today has `gross 5,000`, `discount 5,000`, `final 5,000`, status `waived` — the four figures in
the student bar cannot be reconciled by the parent reading them. Any skipped revision reproduces this.

### P1-5 — `FeeReconciler` is blind to receipts with no lines
`receiptTotals()` builds its check with `->join('fee_payment_items as i', …)`. A receipt with **zero** item rows
never appears in the result set, so it can never be reported.

Measured today:

| | |
|---|---|
| Σ `amount_paid` (active receipts) | **₹179,000.00** |
| Σ `fee_payment_items.(amount+fine)` | **₹135,000.00** |
| Σ `paid_amount` + `fine_paid` on heads | ₹134,500.00 + ₹500.00 |
| Active receipts with no item rows | **14** (₹44,000: `INV-2026-460211`, `INV-2026-0832C7`, `YIS-0099`, `YIS-81106`, `YIS-68344`, `YIS-33772`, `YIS-39725`, `YIS-28356`, `YIS-30536`, `YIS-55694`, `YIS-80398`, `YIS-49086`, `YIS-1509`, `YIS-59235`) |

₹44,000 of live receipts point at no fee head at all. `DataReviewController` counts them as "unlinked", but the
reconciler — the thing that is supposed to prove the books add up — reports the module **clean** on `receipt_total`.
An `INNER JOIN` cannot find a missing row.

### P1-6 — Reports mix fee collection with advance credit
`amount_paid = Σ(items) + advance_amount` by construction. `FeeReportService::collectionByClass()` and
`collectionByCashier()` total `sum('amount_paid')` with no advance column, so once P0-3 is fixed and advances start
flowing, both reports will overstate *fee* collection by the advances taken. (The head-wise report already
separates `$advance` correctly — the pattern exists, it is just not applied everywhere.)

### P2-1 — Daily fines are uncapped, and the live rules compound
`LateFineCalculator::compute()` applies `max_amount` only when the rule sets it. Both active rules are school-wide
with `max_amount = NULL`, and `config('fees.fine_combine') = 'sum'`:

| Rule | Type | Grace | Amount | Cap |
|---|---|---|---|---|
| Standard 5-Day Grace Daily Fine | Daily | 5 d | ₹20/day | **none** |
| One-time Slab Default Penalty | Fixed | 10 d | ₹250 | none |

So one head 2 years overdue accrues `20 × (730 − 5) + 250 = ₹14,750` — on a single fee head, forever, with no
ceiling and no relation to the fee itself. Live data already shows **₹14,570 of `fine_assessed` on 4 heads**
against ₹500 collected and ₹200 waived. There is no "stop accruing after N days" and no "cap at X% of the fee".

### P2-2 — A master's own `fine_amount` ignores grace and cap
```php
if ((float) $master->fine_amount > 0) {
    return (float) $master->fine_amount;   // one day late = the whole fine
}
```
No grace period, no cap, no proportionality, and it silently overrides every configured rule. **21 of 40 fee
masters have `fine_amount > 0`**, so this branch — not the rule engine — governs the majority of the school's heads.

### P2-3 — Percentage fines are computed on a shrinking base
`'percentage' => $allocation->balance * $amount / 100`. The base is the *current* balance, so a parent who pays half
the fee halves the fine rate going forward; `accrued()`'s `max(stored, live)` stops the fine *falling*, but the
accrual rate still drops. The base should be a stated policy (original `final_amount`, or balance at the due date),
not an incidental consequence of payment order.

### P2-4 — A frozen fine can never be re-assessed downwards
`accrued() = max(fine_assessed, live)` is right for "paying the fee must not erase its fine", but it also means a
rule corrected after the fact (wrong amount, wrong grace, rule deactivated) leaves every frozen fine standing. The
only exit is a manual waiver per head, with a reason code that says "waived" rather than "charged in error".

### P2-5 — No cash rounding
Nothing anywhere rounds a tender to the nearest rupee, and there is no `round_off` column. A counter that cannot
express "₹4,998.60 due, ₹4,999 taken, ₹0.40 round-off" will instead see cashiers type ₹4,998.60 and short the
drawer by 40 paise per transaction — which is exactly the drift `FeeReconciler::shifts()` then reports.

### P2-6 — Money is stored as SQLite `NUMERIC`
Every amount is declared `DECIMAL(10,2)` but SQLite gives it NUMERIC affinity: `select typeof(final_amount)`
returns `integer` for whole rupees and **`real`** (an IEEE-754 double) the moment there are paise. The code defends
itself well — `round(…, 2)` at every boundary and 0.009 tolerances — but the defence is convention, not a type.
`DECIMAL(10,2)` also caps a single amount at ₹99,999,999.99, which is fine per head and tight for a session total.

### P2-7 — One scalar `discount_amount` per head
`applyDiscount()` recomputes from gross and **replaces** any earlier concession (`fee_discount_id` is a single FK).
Two concessions on one head (sibling + staff ward) cannot coexist: the second silently overwrites the first.
`fee_concession_requests` records the history, so this is recoverable but not representable.

### P2-8 — No instalment / period model
`fee_masters` has `amount` + `due_date` and nothing else. A monthly or termly plan is N separate masters, so there
is no "instalment 3 of 10", no proration for a mid-session joiner or leaver, and no way to compute "pay the whole
year now and take 5% off". `transport_fee_settings.billing_months` is the only place a period exists, and only for
transport.

---

## 3. Database structure — assessment

27 fee tables. The shape is good; the gaps are specific.

### 3.1 Structure

```
fee_heads ──┐                                  (reusable: Tuition, Transport, …)
            └─< fee_types >── fee_groups ──> academic_sessions
                   │              │
                   └─< fee_masters (session, class, amount, due_date, fine_amount, is_arrears)
                            │
                            └─< student_fee_allocations ──> students        UNIQUE(student, master)
                                     │   discount/final/paid/fine_* /status
                                     ├─< fee_payment_items >── fee_payments ──> cashier_shifts
                                     │                             └─< fee_payment_splits
                                     ├─< fee_ledger_entries    (6 delta columns — the audit spine)
                                     ├─< fee_fine_waivers
                                     └─< fee_credit_entries ──> fee_refunds

  policy / workflow:  fee_fine_rules · fee_discounts · fee_concession_requests · fee_amount_revisions
  follow-up:          fee_due_slips · fee_reminders · fee_challans · fee_receipt_deliveries
  year-end & money:   fee_carry_forwards · fee_writeoffs · fee_bank_deposits · fee_shift_adjustments
  ops:                fee_imports · fee_import_results · fee_review_marks · fee_receipt_sequences
```

### 3.2 What is right

- `UNIQUE(student_id, fee_master_id)` makes double-assignment impossible at the storage layer.
- `fee_ledger_entries` holds **deltas**, not snapshots, so the reconciler can prove the stored columns by addition.
- `fee_payments.idempotency_key` + `manual_receipt_no` unique, and `fee_receipt_sequences` for gap-free numbering.
- Voids are soft (`status`, `voided_*`, `void_reason`) with a global scope hiding them from every total — reversal
  without deletion.
- `advance_amount` on the receipt and `fee_credit_entries` as an append-only ledger (balance = `SUM(amount)`).
- `fee_shift_adjustments` records a correction applied to a different shift than the original — rare, and modelled.

### 3.3 Defects

| # | Table | Problem | Severity |
|---|---|---|---|
| D1 | `fee_payment_items` | no FK to `fee_payments`/`student_fee_allocations`, no `UNIQUE(fee_payment_id, allocation_id)` — the same head can appear twice on one receipt and `normaliseItems()` merges them only because it keys by id | P1 |
| D2 | `fee_payment_items` | no index on `allocation_id`; the statement, the fee table and the reconciler all scan it | P2 |
| D3 | `fee_payments` | no index on `(student_id, payment_date)` or `cashier_shift_id`; every Z-report and statement scans | P2 |
| D4 | `fee_ledger_entries` | no index on `allocation_id` — 548 rows now, one per money change forever | P2 |
| D5 | `fee_payments` | no `round_off` column (see P2-5), and no `currency` | P2 |
| D6 | `student_fee_allocations` | no `fine_assessed_at`, so "frozen when?" is only inferable from the ledger | P2 |
| D7 | `fee_challans` | `bank_name DEFAULT 'HDFC Bank'`, `account_no DEFAULT '50200088991122'` — a made-up bank account as a column default, while `config('fees.challan_bank')` is deliberately empty | P1 |
| D8 | `cashier_shifts` | `actual_cash` only; `expected_upi/card/bank/cheque/other` have no counted counterpart, so `variance` can only ever describe cash | P1 |
| D9 | `fee_masters` | no `instalment_no` / `period_start` / `period_end` (see P2-8) | P2 |
| D10 | `student_fee_allocations` | single `fee_discount_id` (see P2-7) | P2 |
| D11 | all | `numeric` affinity on SQLite (see P2-6) | P2 |
| D12 | `fee_fine_rules` | `max_amount` nullable with no "stop after N days" and no cap basis (₹ vs % of fee) | P1 |

---

## 4. Wireframe & functionality

### 4.1 The counter page, as rendered (`collect.blade.php`, 712 lines + 425 of modals + 675 of JS)

```
┌────────────────────────────────────────────────────────────────────────────────┐
│  Collect Fees — POS Counter                      [Rapid mode ⌨ F2/F4/F9]       │  header
├────────────────────────────────────────────────────────────────────────────────┤
│  FIND STUDENT   [ type-ahead: name or admission no ▾ ]                         │
│  Class ▾   Section ▾   [Search] [Reset]   ☐ Only students with dues            │  finder
│  ── Drawer: ₹xx,xxx (open shift)  ·  ⏳ Concession waiting for approval …       │  banners
├────────────────────────────────────────────────────────────────────────────────┤
│ ┌──────────────────────────────┬─────────────────────────────────────────────┐ │
│ │ 👤 Name  ADM-1234            │              DUE NOW                        │ │  student bar
│ │ Class 8 (B) · Roll 12        │             ₹ 12,450.00                      │ │
│ │ Profile · Statement · Parent │  Fees ₹11,200 + late fine ₹1,250 · 4 items  │ │
│ │                              │  Credit ₹0.00                                │ │
│ ├──────────────────────────────┴─────────────────────────────────────────────┤ │
│ │ Assigned ₹48,000 │ Paid ₹35,550 │ Concession ₹1,000 │ Late fine ₹1,250     │ │  ← P1-4 lives here
│ └────────────────────────────────────────────────────────────────────────────┘ │
│  ▸ Fee credit  ₹0.00   [Receive advance] [Use credit]                          │  ← P0-3's workaround
├────────────────────────────────────────────────────────────────────────────────┤
│  FEES                                   [Expand all] [Collapse all]            │
│  ▾ Term 1 Fees            ● 2 to pay           ₹8,450 due   [% Apply Discount] │  group header
│   ☑ │ Fee        │ Due date        │ Amount  │ Paid   │ Balance        │ ⋮     │
│   ☑ │ Tuition    │ 10 Apr 26 ⚠92 late│ ₹6,000 │ ₹0     │ ₹7,840         │ ⋮     │
│     │  Unpaid · 0 receipts          │        │        │ incl ₹1,840 fine│      │
│   ☐ │ Exam Fee   │ 10 Jul 26       │ ₹610   │ ₹0     │ ₹610           │ ⋮     │
│  ▸ Transport Fees         ✓ SETTLED (10)                                       │
├────────────────────────────────────────────────────────────────────────────────┤
│  PAY BAR (sticky)   2 fees ticked  ₹8,450.00   [Pay all due ₹12,450] [Collect] │  ← P1-3 formats here
└────────────────────────────────────────────────────────────────────────────────┘
          │  Payment history table (VOID rows kept, with who/when/why)
          │  Student list (paginated) / empty + "not in chosen class" states
```

Modal — `#collectFeeModal`:

```
┌─ Collect fees ────────────────────────────────────────────────┐
│ Fee          │ Due     │ Paying now      │ Late fine          │  ← prepareCollectModal() builds rows
│ Tuition      │ ₹6,000  │ [ 6000.00 ]     │ [ 1840.00 ]        │     max = due / fine, oninput=recalc
│ Exam Fee     │ ₹610    │ [  610.00 ]     │ [    0.00 ] ro     │
├───────────────────────────────────────────────────────────────┤
│ Payment date [2026-11-11]   Mode: Cash | UPI | Card | Cheque  │  ← date change ⇒ fine-quote refetch
│ Reference / Cheque / Txn ID  [            ]                   │
│ ▸ Scan & Pay QR (upi://pay?…&am=<total>)                      │  ← amount re-parsed from innerText
│ ☐ Split payment: Cash / UPI / Card / Cheque / Bank + refs     │
│    Tendered ₹0.00 / Payable ₹0.00   [Balance to allocate …]   │  ← P1-2, P1-3
│ School receipt no. [     ]   Special note [            ]      │
│ ⚠ The late fine is ₹X more than entered → reason ▾ + note     │  ← fineShort branch
│ ☑ Send receipt on WhatsApp (queued only — no provider)        │
├───────────────────────────────────────────────────────────────┤
│ Total payable ₹8,450.00            [Save payment] [Save & Print]│
└───────────────────────────────────────────────────────────────┘
```
Also present: `#applyDiscountModal`, `#waiveFineModal`, `#revertPaymentModal`, `#removeItemModal`,
`#fifoLumpSumModal`. **There is no "amount tendered / change due" field and no advance field** — the two things a
physical cash counter needs most.

### 4.2 Functional assessment

| Capability | State |
|---|---|
| Find student (type-ahead, class/section, dues-only, admission no) | complete, class-scoped via `CounterStudentFinder` |
| Per-head selection, partial amounts, per-head fine | complete |
| Pay-all-due | complete |
| Lump-sum FIFO | **present but miscalculating** (P0-1, P0-2) |
| Split tender (5 modes + refs) | complete, server-validated to the paisa |
| Concession from the counter | complete, with approval workflow |
| Fine waiver from the counter | complete, with reason codes |
| Backdating | gated by `fees.backdate` + `max_backdate_days` |
| Idempotency / double-submit | complete (UUID per page load) |
| Void / revert | complete, shift-aware |
| Shift & Z-report | cash-only variance (D8) |
| Receipt print, manual receipt no | complete |
| WhatsApp receipt | **queued only — no provider connected** |
| UPI QR | needs `FEE_UPI_ID`; hidden otherwise |
| **Overpayment → advance in one receipt** | **missing** (P0-3) |
| **Amount tendered / change due** | **missing** |
| **Cash round-off** | **missing** (P2-5) |
| Instalment plans / proration / pay-in-full discount | **missing** (P2-8) |

Test coverage is genuinely strong — 23 files, ~416 test cases under `tests/Feature/Fees`, including
`LateFineTest`, `LedgerTest`, `ReconciliationTest`, `CounterSafetyTest`, `CollectPageUiTest`. The defects above are
in the **uncovered seams**: browser arithmetic, the FIFO helper, the inner join in the reconciler, and formula
*policy* (caps, bases) rather than formula *execution*.

---

## 5. Upgrade plan

Ordered so that each phase is independently shippable and leaves the books provably consistent. Every phase ends
with `php artisan test --filter=Fees` green plus the new tests named.

### Phase M0 — Stop the bleeding (P0, no schema change)

**M0.1 One money module in the browser.** Add `public/js/money.js`: `paise(x)` (parse → integer paise),
`rupees(p)`, `fmt(p)` (single locale, `en-IN`, from one constant), `TOLERANCE_PAISE = 1`. Convert
`recalcModalTotal`, `calculateSplitBalance`, `updateCollectButtonState`, `applyFifoLumpSum`, `updateQrCode` to
**integer paise internally**, formatting only at the edge. Delete every
`parseFloat(el.innerText.replace(/[^0-9.]/g,''))`: carry the total in a `data-total-paise` attribute instead.
_Fixes P1-2, P1-3._

**M0.2 One tolerance.** `config('fees.tolerance')` = `0.009`, exported to the page in `window.COLLECT.tolerance`,
used by both `assertPayable()` and the JS validator. Replace the three literals (`0.001`, `0.009`, `0.01`).
_Fixes P1-1._

**M0.3 Correct the lump-sum allocator.** Rewrite `applyFifoLumpSum()` to:
1. order candidates by `data-due-date` then allocation id (add `data-due-date` to the checkbox in
   `collect.blade.php:452`), matching `FeeCredit::apply`;
2. consume **fine first, then fee** per head (or fee-first — one documented policy, see M1.4), in paise;
3. write *both* the amount and the fine input for every head it touches, and **zero** the inputs of heads it does
   not reach;
4. report the unallocated remainder, and once M1.1 lands offer it as advance.

Extract the ordering+allocation rule into one PHP service, `FeeAllocator::fifo(Collection $heads, int $paise)`,
and have `FeeCredit::apply`, `ExternalPaymentService::splitDues` and a new
`GET /collect-fees/fifo-preview` endpoint all call it, so the counter preview is computed by the same code that
will record it. _Fixes P0-1, P0-2._

New tests: `FifoAllocatorTest` (order, fine-vs-fee, remainder, zeroing), `CollectPageUiTest` additions asserting
the preview endpoint equals what `FeeCollectionService` then records.

### Phase M1 — Make the counter arithmetically complete

**M1.1 Overpayment → advance, in one receipt.** Add to `StoreFeePaymentRequest`: `advance` (`nullable|numeric|min:0`)
and `tendered` (`nullable|numeric|min:0`). Pass `advance` through in `storePayment()` — the service already does the
rest. In the modal add a footer block:

```
Total payable  ₹8,450.00
Amount tendered [ 9,000.00 ]
  → Change to return  ₹550.00      ○ return cash   ● keep as fee credit (advance)
```
`advance` is submitted only when "keep as credit" is chosen; "return cash" submits `tendered` for the drawer trail
and no advance. _Fixes P0-3._ New tests: `CounterAdvanceTest` (overpay → credit entry + `advance_amount`; void
restores; split tender totals include the advance).

**M1.2 Cash round-off.** Migration: `fee_payments.round_off DECIMAL(10,2) DEFAULT 0`. Config
`fees.cash_rounding` = `0.00 | 1.00 | 5.00`. When the mode is Cash and rounding is on, the modal shows
`Round off ₹+0.40` and the service posts it as its own Accounts line, never onto a fee head. Reconciler:
`amount_paid = Σ items + advance + round_off`. _Fixes P2-5._

**M1.3 Fix the reconciler's blind spot.** Change `receiptTotals()` from `join` to `leftJoin` with
`COALESCE(SUM(...), 0)`, so a receipt with no lines reports as `₹X on the receipt, ₹0.00 in its lines`. Then add
`php artisan fees:reconcile --fix-unlinked` guidance for the **14 existing receipts (₹44,000)** — each needs a
person to decide: link to heads, convert to advance credit, or void. _Fixes P1-5._ New test: receipt with zero
items is reported (this test fails today).

**M1.4 Document and enforce one payment-waterfall policy.** Write the order down in `config/fees.php`
(`fees.waterfall = 'fine_first' | 'fee_first'`) and apply it in `FeeAllocator`, `FeeCredit::apply` and
`splitDues`. Today each path implicitly chooses its own.

**M1.5 Reconcile the student bar.** Either (a) show `Assigned` as `Σ(final_amount + discount_amount)` — what this
student was actually charged — with the gross price as a tooltip, or (b) keep gross and add an explicit
`Price revised, not applied: ₹X` chip for heads where `final + discount ≠ gross`. (a) is the smaller change and
makes the four numbers add up; (b) is more informative. **Recommend (a) plus a count badge linking to the
revisions log.** _Fixes P1-4._

**M1.6 Separate advance from fee collection in reports.** Give `collectionByClass` / `collectionByCashier` an
`Advance` column and make `Amount` mean `amount_paid − advance_amount`, as the head-wise report already does.
_Fixes P1-6._

### Phase M2 — Complete the fine engine

**M2.1 Cap and stop every rule.** Migration on `fee_fine_rules`: `max_days` (stop accruing after N days late),
`cap_basis` (`amount` | `percent_of_fee`), `cap_value`, `compound` (bool, default false). `compute()` becomes:

```
daysCharged = clamp(daysLate − grace, 0, max_days ?? ∞)
raw         = daily: amount × daysCharged
              fixed: daysLate > grace ? amount : 0
              percent: base × amount/100   (base per M2.3)
capped      = min(raw, cap_basis = percent_of_fee ? final_amount × cap_value/100 : cap_value ?? ∞)
```
Backfill the two live rules with a cap (recommend `percent_of_fee`, `cap_value = 25`) **and** re-assess the
₹14,570 of existing `fine_assessed` under M2.4. _Fixes P2-1, D12._

**M2.2 Make a master's own fine a rule, not an override.** Treat `fee_masters.fine_amount` as an implicit
`Fixed` rule at head scope so it inherits grace, cap and `max_days` instead of returning before them. Add
`fee_masters.fine_grace_days` (nullable → falls back to the applicable rule's grace). This changes the fine on
**21 of 40 masters**, so ship it behind `config('fees.fine_master_as_rule')`, default **on** for new installs and
**off** for this one until the school signs off the new figures; the migration writes a one-off comparison report
(old fine vs new fine per head) into `storage/app/fees/fine-reassessment.csv`. _Fixes P2-2._

**M2.3 State the percentage base.** `config('fees.fine_percent_base')` = `payable` (`final_amount`, recommended)
| `balance_at_due_date` | `current_balance` (today's behaviour). Default `payable` for new installs. _Fixes P2-3._

**M2.4 A re-assessment path, not just a waiver.** New service `FineReassessmentService::reassess(allocation, asOf, reason, user)`:
recomputes under current rules, writes the **signed** delta to `fine_assessed` through `FeeLedger` with
`entry_type = 'fine_reassessed'`, and refuses to go below `fine_paid + fine_waived`. Add
`fine_charged_in_error` to `FeeFineWaiver::REASONS` so a correction reads as a correction. Expose it as
`php artisan fees:reassess-fines --dry-run` plus a per-head action in the row menu behind `fees.configure`.
_Fixes P2-4._

New tests: `LateFineTest` cases for cap basis, `max_days`, master-as-rule on/off, each percentage base, and
reassessment down to (but not below) paid+waived.

### Phase M3 — Model what the arithmetic needs

**M3.1 Integer paise, or real decimals.** Two options:
- **(a) Recommended for now:** keep the columns, add `tests/Feature/Fees/MoneyPrecisionTest.php` asserting every
  write path round-trips amounts with paise (`.01`, `.05`, `.995`), and introduce a `Money` value object
  (integer paise) used by `FeeCollectionService`, `LateFineCalculator`, `FeeAdjustmentService` and `FeeCredit`
  internally. Storage stays as-is; arithmetic stops being float arithmetic.
- **(b) Later, with MySQL:** migrate to real `DECIMAL(12,2)` and widen from ₹99,999,999.99.

Do (a) now; (b) belongs with any move off SQLite. _Addresses P2-6, D11._

**M3.2 Integrity and indexes.** One migration: FKs on `fee_payment_items(fee_payment_id, allocation_id)`,
`UNIQUE(fee_payment_id, allocation_id)`, indexes on `fee_payment_items.allocation_id`,
`fee_payments(student_id, payment_date)`, `fee_payments.cashier_shift_id`, `fee_ledger_entries.allocation_id`.
Drop the fake `fee_challans` bank defaults (`bank_name`, `account_no` → nullable, no default) so the empty
`config('fees.challan_bank')` is the only source. _Fixes D1–D4, D7._

**M3.3 Count every tender at shift close.** Add `actual_upi/card/bank/cheque/other` and per-mode `variance_*` to
`cashier_shifts`; make the close form count each mode, and the Z-report show expected/counted/variance per mode.
_Fixes D8._

**M3.4 Stamp the freeze.** `student_fee_allocations.fine_assessed_at`, written by `LateFineCalculator::freeze()`.
_Fixes D6._

### Phase M4 — Pricing features the maths cannot express yet

**M4.1 Stackable concessions.** New `student_fee_concessions(allocation_id, fee_discount_id, amount, sequence,
basis)`; `discount_amount` becomes the maintained sum. `applyDiscount()` gains an explicit stacking rule
(percentages all on gross, then fixed amounts, floor 0) and stops overwriting. Backfill one row per existing
`fee_discount_id`. _Fixes P2-7, D10._

**M4.2 Instalments and proration.** `fee_masters.instalment_no`, `instalments_total`, `period_start`, `period_end`.
`FeeStructureService` gains `splitIntoInstalments(master, n, firstDueDate, cadence)` with a stated rounding rule
(**equal instalments, remainder on the first**, so N instalments always re-add to the price exactly). Proration for
a joiner/leaver: `final = round(amount × overlapDays / periodDays, 2)` recorded through `FeeLedger` as
`entry_type = 'prorated'`. _Fixes P2-8, D9._

**M4.3 Pay-in-full discount.** A `FeeDiscount` scope of `whole_session` that the counter offers when the ticked
heads cover every open head of the session — computed server-side in a `POST /collect-fees/quote` endpoint, never
in the browser.

### Phase M5 — Prove it

**M5.1 A property test for the invariants.** `tests/Feature/Fees/MoneyInvariantsTest.php`: generate random
sequences of assign → concede → revise → collect (partial, split, lump-sum, advance) → waive → void → carry
forward over a handful of students, then assert after **every** step:
```
final_amount  == gross − Σ concessions                       (or a recorded skip)
balance       == max(0, final − paid)
paid_amount   == Σ active fee_payment_items.amount + Σ credit applied
fine_paid     == Σ active fee_payment_items.fine
amount_paid   == Σ items + advance + round_off               (every receipt)
Σ ledger deltas per column == the stored column               (every head)
FeeReconciler::run() is empty
```
This is the test that would have caught P0-1, P1-5 and P1-6.

**M5.2 Quote-equals-record.** For every counter path (per-head, pay-all, lump-sum, split, advance), assert the
`/collect-fees/quote` response equals the receipt `FeeCollectionService` then writes, to the paisa. This structurally
prevents the browser and the server from ever disagreeing again.

**M5.3 Reconcile-on-deploy.** Make `php artisan fees:reconcile` exit non-zero when any check reports, and run it
in CI against a seeded database.

---

## 6. Sequence and effort

| Phase | What it buys | Schema change | Rough size |
|---|---|---|---|
| **M0** | the counter stops producing wrong receipts | none | 1–2 days |
| **M1** | one cash handover = one receipt; the books add up | 1 column | 2–3 days |
| **M2** | fines that are bounded, consistent and correctable | 5 columns + report | 3–4 days |
| **M3** | integrity, indexes, full shift counting | 1 migration | 2–3 days |
| **M4** | stacking, instalments, proration, full-payment discount | 2 tables + 4 columns | 4–6 days |
| **M5** | the invariants become untestable-to-break | none | 2 days |

**Start with M0.3 and M1.3** — the lump-sum allocator and the reconciler's inner join. The first is writing wrong
amounts onto receipts today; the second is why nobody has noticed the ₹44,000.

---

## 7. Decisions needed before M2 ships

These change the money the school asks for, so they are the school's call, not the code's:

1. **Fine cap** — cap at a flat rupee amount, or at a percentage of the fee? (Recommend 25% of the payable fee.)
2. **Stop accruing** — should a daily fine stop after N days late? (Recommend 90.)
3. **Percentage base** — payable fee, balance at the due date, or current balance?
4. **The 21 masters with their own `fine_amount`** — should they inherit grace and caps (M2.2), which lowers some
   fines, or keep behaving as a one-time penalty from day one late?
5. **The ₹14,570 already assessed** — re-assess under the new rules, or leave standing and waive case by case?
6. **Waterfall** — does a payment clear the fine first or the fee first?
7. **Cash rounding** — nearest ₹1, nearest ₹5, or none?
