# Finance & Fees — Concept, Gap Analysis & Upgrade Plan

_Analysis date: 2026-11-13 · Builds on [BUGFIX_PLAN.md](BUGFIX_PLAN.md) Phases 0–6, which made **collection, reversal, discounts, fines, shifts and permissions** correct._
_This document covers what is still missing or misleading in the module as a whole. Data figures in §1–§2 come from a migrated copy of the `database.sqlite` as it was on 2026-11-13, before the work below._

> **Status 2026-11-11 — everything in §3 is built except the parent portal, and the Collect Fees page UI upgrade (P0–P7) is done.** U0–U7, plus two hardening rounds (V1, V2) added after U2, are done and covered by tests (`php artisan test` → 504 passing, 21 test files under `tests/Feature/Fees`). §1.3 and the step results in §3 describe the module as it is now; §2 is the original findings list with a resolution map. What is *not* built is listed in §5.

---

## 1. How the module is meant to work

### 1.1 The fee lifecycle

```
 SET UP                ASSIGN               ADJUST                COLLECT               FOLLOW UP              CLOSE YEAR
 ───────               ──────               ──────                ───────               ─────────              ──────────
 Fee group             Group → students     Concession (discount) Counter / POS         Due list & defaulters  Carry forward unpaid
  └ Fee type (head)    (snapshot amount     Late fine (rules)     Online gateway        Due slips & reminders  dues to next session
     └ Fee master        into a student     Fine waiver           Bank challan          Reports & dashboards   Clone structure
       amount, due date  fee item)                                Receipt, shift / Z    Accounts / bank        Write-offs, refunds
```

### 1.2 Data model (as built)

| Table | Meaning | Notes |
|---|---|---|
| `fee_groups` | A package, e.g. "Tuition Fees 2026-27" | No session, no class |
| `fee_types` | A head inside one group, e.g. "Quarter 1 Tuition" | Belongs to **one** group — the same head name is duplicated across groups (42 types, 30 names) |
| `fee_masters` | Price + due date + own fine for a head | Has `session_id` and optional `class_id`; the UI always saves `class_id = null` |
| `student_fee_allocations` | What one student owes for one master | Amount is **copied** at assignment; `paid_amount`, fine and discount tracked (Phases 1–2) |
| `fee_payments` / `fee_payment_items` / `fee_payment_splits` | Receipt, its lines, its tenders | Void instead of delete (Phase 2) |
| `fee_discounts` / `fee_concession_requests` | Concession types and every concession asked, given, rejected | Screens and approval since U2 |
| `fee_fine_rules` / `fee_fine_waivers` | Late fine rules (school / group / head, capped) and waivers | Screens since U2 |
| `cashier_shifts`, `fee_receipt_sequences`, `fee_receipt_deliveries` | Drawer, numbering, WhatsApp queue | Working; shifts also record `closed_by` / `force_closed` and `expected_bank` (V1) |
| `fee_shift_adjustments` | A receipt reverted after its shift closed | Correction on the shift that paid the refund (V1) |
| `fee_ledger_entries` | **Append-only ledger** of every change to a fee item's six money columns | V2; the checker proves item = sum of ledger |
| `online_payments`, `fee_challans`, `gateway_events` | Gateway payments, bank challans, signed webhook events | Linked to receipts through `fee_payment_id` (U3) |
| `fee_due_slips`, `fee_reminders` | Saved due slips; queued parent reminders | U4 |
| `fee_bank_deposits`; `incomes.source_*` | Cash banked; Accounts income made by a receipt | U5 |
| `fee_carry_forwards`, `fee_writeoffs`, `fee_credit_entries`, `fee_refunds` | Year-end carry forward, write-offs, student fee credit, refunds | U6 |
| `fee_imports`, `fee_import_results`, `fee_review_marks` | Import Center files and what they created; "reviewed, fine as is" notes | U6 |

### 1.3 What is real today

| Screen | Status | What it does |
|---|---|---|
| Collect Fees (POS) | ✅ | Partial payments, fines, split tenders (cash, UPI, card, cheque, bank), receipts, void (time-limited), discount, waiver, advance credit, "use credit on dues", statement link; a double click records one receipt |
| Receipt / Shifts / Z-report | ✅ | Original vs **DUPLICATE COPY**, balance after payment; open / close / **force-close** shifts; corrections for receipts reverted after close; back-dated receipts flagged |
| Fee Groups, Assign Fees, Fee Types | ✅ | Class prices, sessions, copy to session, preview before assigning, un-assign, revise price |
| Search Due Fees | ✅ | Ageing buckets, class / section / group / session filters, search, paging, students who left kept apart, queue reminders |
| Student statement | ✅ | Per-fee table, receipts, account activity from the ledger, credit held; print / save as PDF from the browser |
| Due slips + history | ✅ | Preview, generate (one per student per month), reprint exactly as made |
| Fees Dashboard | ✅ | Real trend, mode split, defaulters, "Online / bank to post" |
| All Transactions | ✅ | List, filters, **Export CSV** |
| Online Transactions | ✅ | Inbox: post as receipt, link to an existing receipt, or settle outside the system; signed Razorpay webhook (off until a secret is set) |
| Fee Challans | ✅ | Generate (needs the school's bank in `.env`), 3-part print, mark paid → receipt, cancel, auto-expire |
| Fees Discount / Late Fine Rules | ✅ | Create, edit, turn off; approval for concessions |
| Carry Forward | ✅ | Preview, run, close a session for fees |
| Write-offs / Refunds | ✅ | Two-person approval, registers |
| Bank Deposits | ✅ | Cash waiting to be banked, deposits, daily collected vs banked |
| Import Center | ✅ | CSV: opening balances, past receipts; check first, import all-or-nothing, undo |
| Data Review | ✅ | Flagged items, stray receipts, students with no fees, untyped concessions |
| Fee Reports | ✅ | By head, class, cashier, mode; concession and fine registers; outstanding by class; all receipts; CSV export |
| Fee Data Audit | ✅ | Receipt counts, **Integrity Checks** (also `php artisan fees:reconcile`) |
| Parent portal | ⏸ not built | Needs a sign-in method (see §5) |


---

## 2. Bugs & loopholes

**Resolution map** (the findings below are the original list, kept as the record of what was wrong):

| Findings | Resolved in | | Findings | Resolved in |
|---|---|---|---|---|
| F1, F2 online / challan money not in dues | U3 | | F14 heads duplicated per group | U1 |
| F3, F4 mock screens, fixed figures | U0 | | F15 mid-year joiners | U1 (skip past-due fees) |
| F5 "Deposit To" ignored, no Accounts posting | U5 | | F16–F21 discounts, fine rules, siblings | U2 |
| F6 wallet checkbox | U0 | | F22 leavers in defaulter lists | U4 (kept apart), U6 (write-off) |
| F7 no advance / refund | U6 | | F23, F24, F25 due list, search, reprint | U4 |
| F8 inconsistent payment modes | V2 | | F26 unlinked receipts, flagged items | U6 Data Review (tools; the decisions are yours) |
| F9–F13 pricing, sessions, un-assign, duplicates | U1 | | §2.5 missing concepts | all built except the parent portal |

Severity: **P0** money can be lost or double-collected · **P1** wrong numbers or staff misled · **P2** correctness/usability · **P3** cleanup.

### 2.1 Money & reconciliation

| # | Sev | Finding | Evidence |
|---|---|---|---|
| F1 | **P0** | **Online payments never reduce dues.** A "Success" gateway payment is only listed; it creates no fee payment and touches no fee item, so the parent still shows as owing and can be charged again at the counter. The fee dashboard adds online money as a separate KPI. | `FeeController.php:35`, `:580`; DB: 2 successful online payments (₹30,500), 1 with no matching counter payment |
| F2 | **P0** | **Bank challans marked "Paid" are not linked to payments** either — same double-collection risk; nothing generates or reconciles challans. | `FeeController.php:599`; DB: 2 "Paid" challans (₹30,500) |
| F3 | P1 | **Mock screens report success** (carry forward, due slips, audit "verified", import, reminders, export). Staff will believe year-end and reminders were done. | §1.3 |
| F4 | P1 | **Hard-coded figures shown as real**: dashboard trend/mode charts, "Unpaid since", "Cash in Counter Safe ₹48,500", due-list term/date, receipt "Session: 2026-2027". | `fees/dashboard.blade.php:199,229`, `fee_audit.blade.php:50`, `due_fees.blade.php:117,120`, `receipt.blade.php:81,275` |
| F5 | P1 | **"Deposit To (Account)" is hard-coded (ids 1/2/3) and ignored**; fee money never reaches a bank account or Accounts income (BUGFIX_PLAN B17). | `collect.blade.php:949` |
| F6 | P2 | **"Use Wallet Balance" checkbox does nothing** (there is no fee wallet). | `collect.blade.php:942` |
| F7 | P2 | **No advance / credit / refund**: overpayment is refused, a genuine refund (e.g. student leaves) can only be done by voiding a whole receipt. | Phase 1 design |
| F8 | P2 | Payment method values inconsistent in data (`Cash` / `cash`, `UPI` / `QR / UPI`, `Wallet`) → reports split one mode into several. | DB `fee_payments.payment_method` |

### 2.2 Fee structure & assignment

| # | Sev | Finding | Evidence |
|---|---|---|---|
| F9 | P1 | **Class-wise pricing impossible from the UI** — every master is saved with `class_id = null`; schools work around it with one group per class. | `FeeController.php:757` |
| F10 | P1 | **Assignment ignores the master's class** — if a group has class-specific prices, a student gets all of them. Latent today (no multi-class group in data), real as soon as F9 is fixed or seeds are used. | `storeAssignFees` `:646`, `quickAssignFeeGroup` `:934` |
| F11 | P1 | **Structure is not session-aware**: groups have no session; masters get the current session but nothing filters by it; "This session" switch on Collect Fees is ignored. | `collect.blade.php:447` (`fees_scope` never read) |
| F12 | P1 | **Assigned fees cannot be corrected or removed**: no "un-assign", no amount revision for a whole class; the only lever is a discount. A wrong assignment is permanent. | no route exists |
| F13 | P2 | **No database uniqueness** on (student, fee master) — two simultaneous assignments can create duplicates (code uses `firstOrCreate`, which is not atomic). | migration `…164925…php:39` |
| F14 | P2 | **Fee heads are per group**, so "Tuition" exists many times; head-wise reporting across groups is impossible. | 42 types / 30 names |
| F15 | P2 | **New admissions mid-year get the full year** — no pro-rating or "from instalment N". | — |

### 2.3 Concessions & fines

| # | Sev | Finding | Evidence |
|---|---|---|---|
| F16 | P1 | **No screen to create/edit discount types or fine rules** (only seed data). | `feeDiscounts` `:985`, `fineRules` `:1054` |
| F17 | P1 | **Concessions have no approval** — any accountant can give 100% (Staff Ward) on any student, no second person, no reason captured (only audit log). | Phase 2 design |
| F18 | P2 | **Discount defaults to the whole group**, including non-tuition heads (transport, exam); type has no "applies to heads" scope. | `applyDiscount` |
| F19 | P2 | **Sibling detection** matches father names with `LIKE` (false matches) and suggests a hard-coded "SIBLING 50%" / id `998` that doesn't exist (BUGFIX_PLAN B15). | `:408`, `:438` |
| F20 | P2 | **All active fine rules add up** (₹20/day **and** ₹250 flat); rules can't be limited to a group or head, and there is no fine cap. | `LateFineCalculator` |
| F21 | P3 | 6 legacy fee items carry a discount with no discount type (₹11,021). | DB |

### 2.4 Students & follow-up

| # | Sev | Finding | Evidence |
|---|---|---|---|
| F22 | P1 | **Students who left keep their dues in defaulter lists and totals** (e.g. YISADM-005 *transferred*, ₹39,500). No "settle on exit" or write-off. | DB |
| F23 | P2 | **Due list filters for section and fee group are ignored**; no ageing (0–30 / 31–60 / 60+ days). | `dueFees` `:522` |
| F24 | P2 | **Student search on Collect Fees includes left students** without marking them. | `studentSuggestions` `:305` |
| F25 | P2 | **Receipt reprints are not marked "DUPLICATE"** and show no balance remaining after the payment. | `receipt.blade.php` |
| F26 | P3 | 14 legacy receipts (₹44,000) aren't linked to any fee head; 15 heads flagged `needs_review`; 1 active student has no fee items at all. | DB |

### 2.5 Missing concepts (not bugs, but expected of a school fee system)

- **Parent view**: statement of account, receipts, pay online.
- **Instalment plans** as a first-class idea (today: one head per instalment).
- **Student fee ledger / statement** (opening balance, charges, payments, concessions, fines, closing balance) — printable and exportable.
- **Year-end close**: carry forward, write-off, lock the old session.
- **Real reminders** (SMS/WhatsApp provider) and due-slip PDFs.
- **Reports**: head-wise, class-wise, cashier-wise, mode-wise collection; concession register; fine register; ageing; daily collection vs bank deposit.
- **Bulk import** of opening balances and old dues.

---

## 3. Upgrade plan

Each step is one reviewable change with tests, in the same style as Phases 0–6. **U0 is first and small; it stops staff from being misled today.** After that, U1–U3 are the core; U4–U7 can follow in any order.

### U0 — Stop pretending (P1, ~1 day) ✅ DONE 2026-11-10

**Result:** `php artisan test` → 185 passing (new `tests/Feature/Fees/HonestScreensTest`, which also fails if fake success messages or the known fake figures come back).

- **18 simulated actions** (carry forward, due slips, challans, online re-sync/verify, import, export, reminders, add fee type / discount / fine rule, audit check, group waivers) are now disabled buttons marked "not available yet", each naming its upgrade step (`data-planned="U3"` etc.). The 10 partly built screens show a notice: what works today and what is planned.
- **Real data instead of fixed figures:** fee dashboard 15-day trend and payment-mode split (split payments counted by part); defaulters sorted by amount owed with real oldest due date and days overdue; online-gateway card labelled "not matched to fees yet"; due list shows real fee groups and oldest due date, and its **section and fee-group filters now work**; fine-rules table computes earliest due, fine due today and students with a fine per group; audit page shows active/reverted receipts, cash in open drawers and items to review; receipt and fee screens show the current session name.
- **Hard-coded UPI ID removed (F-new):** the "Scan & Pay" QR paid `yugschool@icici`. It now uses `FEE_UPI_ID` / `FEE_UPI_NAME` from `.env`, and without them shows a "no school UPI ID is set up" note instead of a QR.
- Removed the dead **Use Wallet** checkbox (F6) and the ignored **Deposit To** selector (bank posting comes in U5). Rapid Mode's F4 shortcut now works as advertised.
- Still external: the QR image is drawn by `api.qrserver.com` (the UPI ID and amount are sent there). A local QR library would remove that.

Original task list:
Remove or clearly label every simulated action until it is built.
- Replace each fake `alert()` success with a disabled button + "Coming soon" tooltip (carry forward, due slips, challans, online re-sync, import, audit check, export, reminders).
- Replace hard-coded figures with real queries or remove them: dashboard trend (last 15 days from `fee_payments`), payment-mode split (from payments + splits), "Unpaid since" (oldest due date of unpaid heads), due-list term/date (actual group + earliest due date), receipt session (current session name), audit page cash figure (open shift drawer).
- Remove the wallet checkbox (F6); make "Deposit To" list real bank accounts or hide it until U5.
- **Done when:** a test greps fee views for `alert(` with success wording and hard-coded money/date literals and finds none.

### U1 — Fee structure that matches how schools price (F9–F15, ~3–4 days) ✅ DONE 2026-11-10

**Result:** `php artisan test` → 207 passing (new `tests/Feature/Fees/FeeStructureTest`, 22 tests). `migrate:fresh --seed` still clean.

- Migration `2026_11_14_000000_upgrade_fee_structure`: reusable **`fee_heads`** (30 created from 50 duplicated head names), `fee_types.fee_head_id`, **`fee_groups.session_id`** (back-filled from each group's prices), **unique (student, price)** on `student_fee_allocations` (no duplicates existed), `fee_amount_revisions`.
- `App\Services\Fees\FeeStructureService` — save group, copy to session, plan/assign, un-assign, revise price.
- **Per-class prices (F9):** each row in a group has "Applies to: All classes / a class". A class price replaces the all-classes price for that class. Groups show the per-student total as a range ("₹800–1,200, depends on class").
- **Assignment (F10, F13, F15):** student gets the price for their class; heads priced only for other classes are skipped and reported; **preview** before assigning ("3 students: 3 new fee items, ₹3,600; 2 already assigned…"); optional **skip fees already past due** for mid-year joiners; `insertOrIgnore` + unique index → never duplicates. Quick Assign no longer assigns students hidden by the class filter (was a bug), and uses real sections.
- **Assigned structure (F12):** prices students have are locked in the edit form (names, due dates and new rows still allowed; assigned rows can't be removed); **Revise price** changes it for everyone who still owes, keeping discounts, skipping anyone who already paid more, with a reason and a revision log. **Remove fee** (Collect Fees, trash icon) for an item given by mistake — only if nothing was ever paid or receipted on it; reason stored on the audit log.
- **Sessions (F11):** groups belong to a session; Fee Groups filters by session (default current); **Copy to session** copies heads, class prices and fines, moving due dates by the gap between sessions and renaming "2026-27" → "2027-28"; the "This session" switch on Collect Fees now works; Search Due Fees has a session filter (default all). A warning shows when several sessions are marked current.
- **Fee heads (F14):** Fee Types page is now the shared heads list with a real "Add fee head" form (fake Edit/Delete buttons removed).
- Also fixed: **success messages appeared twice** on 133 pages that print their own (new `flash_success_handled` marker); `AcademicSession::currentId()` now matches the Academics module (first session marked current).

**Data found (not changed):** the database has **two sessions marked current** (#1 "2026-2027", #2 "2026-2027 (26-27)") and **56 copies of "2028-2029 (28-29)"** — set the right current session in Academics → Sessions and remove the duplicates.

Original task list:
- Migration: `fee_groups.session_id`; reusable **fee heads** table (`fee_heads`: Tuition, Transport, Exam…) referenced by `fee_types` (keep `fee_types` as "head inside group" for compatibility); unique index on `student_fee_allocations(student_id, fee_master_id)` (after de-duplicating).
- Fee Groups screen: per head, **price per class** (one master per class) with "same for all classes" shortcut; session picker; **"Copy structure to next session"**.
- Assignment respects `master.class_id` (and section if added); preview "N students × M heads = ₹X" before confirming.
- **Un-assign** a head from a student (only if nothing paid / discounted; otherwise must void first) and **revise amount** for unpaid assigned students (writes a revision log).
- Mid-year admission option: "assign from instalment N" (skip heads whose due date is past).
- Session switch on Collect Fees and all fee lists actually filters by session.
- **Tests:** class targeting, uniqueness, un-assign rules, revision, copy-to-next-session.

### U2 — Concessions & fines with control (F16–F21, ~2–3 days) ✅ DONE 2026-11-10

**Result:** `php artisan test` → 224 passing (new `tests/Feature/Fees/ConcessionControlTest`, 17 tests). Migration tested on a copy of the database (migrate, rollback, re-run) and the screens checked in the browser on that copy.

- Migration `2026_11_15_000000_concessions_and_fine_rules_upgrade`: discount types get **applies-to heads, valid from/to, needs approval**; fine rules get **scope (fee group / fee head) and a cap**; new **`fee_concession_requests`** table (every concession requested, given, rejected or withdrawn — this is the register). Existing 100% discounts ("Staff Ward Concession") are set to need approval.
- `App\Services\Fees\ConcessionService` (give / approve / reject / withdraw) on top of `FeeAdjustmentService::applyDiscount`, which now also refuses discounts outside their dates or on heads they don't cover.
- **Approval (F16, F17):** new ability `fees.concession.approve` (admins only — the `'*'` roles). Someone without it giving a "needs approval" discount, or a concession above `FEE_CONCESSION_APPROVAL_ABOVE` (off by default), creates a request with a required reason instead of changing the balance. **Approvers can't approve their own request.** Approvers giving a concession apply it directly; it's still registered. A request that could never be applied (item already paid beyond the discounted amount) is refused up front. Requests can be withdrawn by the requester or an approver.
- **Screens:** Discounts & Concessions — add/edit/turn off discount types, pending requests with approve/reject (reject needs a reason), and the **concession register** (filter by discount and outcome, approved total). Late Fine Rules — add/edit/turn off/delete rules with type, grace, amount, cap and scope; per-group "fine due today" table links to the due list. Collect Fees — banner for each pending request (approve/reject for approvers, "awaiting approval" for others, withdraw for the requester); the Apply Discount dialog marks discounts that need approval, shows head limits and asks for a reason.
- **Discount scope (F18):** a discount limited to heads skips other heads and says how many were skipped; if none qualify it's refused.
- **Fine engine (F19, F20):** for each fee the most specific rules apply — fee head, else fee group, else whole school; each rule's cap is applied; rules at the same level are added (or the highest taken with `FEE_FINE_COMBINE=max`). A fee master's own fine amount still takes precedence.
- **Siblings (F21, B15):** matched on **exact father or mother phone** (no more name `LIKE`, which matched strangers), and the suggestion uses the school's real sibling discount type (by code/name containing "sibling") instead of the hard-coded `discount_id 998` / "50%". No banner button when no sibling discount is set up.
- Fake buttons and the "planned" notices on both screens removed. Group-level fine waiver is not built; the page says so (waive per student on Collect Fees).
- Also fixed (outside fees): the main dashboard's chart script had five stray closing lines, so none of its charts rendered.

**Limits:** concessions given before U2 are not in the register (they only exist as `discount_amount` on fee items). Changing a discount type or fine rule does not change concessions already given or fines already on receipts.

Original task list:
- CRUD screens for **discount types** (%, fixed, applies-to heads, valid dates, needs approval yes/no) and **fine rules** (type, grace, amount, cap, applies-to groups/heads, active).
- **Approval workflow** for concessions above a threshold or marked "needs approval": cashier/accountant *requests*, admin *approves*; pending requests visible on Collect Fees; ability `fees.concession.approve`.
- Concession register report (who gave what to whom, why).
- Fine engine: pick the most specific rule (head > group > school) instead of summing; apply cap.
- Sibling detection by guardian phone / guardian record, using real discount types (fixes B15).
- **Tests:** approval flow, scope of discount, rule specificity, cap.

### Hardening rounds added after U2 (V1, V2) ✅ DONE 2026-11-10

These came from a second review of the counter code (race conditions, shift handling, no proof the books agree). They are not in the original list.

**V1 — Counter safety** (`php artisan test` → 241)
- `fee_payments.manual_receipt_no` is **unique in the database** (duplicates found in old data were tagged `-DUP<id>`); duplicate numbers show a normal error.
- **Double-submit protection:** each collect page carries a one-time key (`idempotency_key`, unique). The same form sent twice records one receipt. Covers double click, back button and retry, not two separately opened tabs.
- Shifts: optional `FEE_REQUIRE_SHIFT`; admin **force-close** of an absent cashier's shift (reason required, kept); closing is locked against a payment saved at the same moment; Z-report shows bank transfers, back-dated receipts and corrections.
- A receipt **reverted after its shift closed** leaves that Z-report unchanged; the correction comes off the voider's open shift and is listed on both reports (`fee_shift_adjustments`).
- Void **time limit** (`FEE_VOID_WINDOW_DAYS`, 7) and **back-date limit** (`FEE_MAX_BACKDATE_DAYS`, 7); admins are exempt (`fees.void.late`, `fees.backdate`).
- Split tenders now include **cheque** and **bank transfer**; Bank Transfer has its own shift column (it used to be counted as UPI). Receipt numbers follow the issue date, not the payment date.

**V2 — Integrity** (253, then 307 with the ledger)
- `FeeReconciler` + `php artisan fees:reconcile` + **Integrity Checks** on Fee Data Audit. Read-only. Checks: receipt total vs lines, split parts, **fee item vs ledger**, paid / fine-paid vs receipts (and credit used), over-payment, status, shift totals vs receipts (with corrections and refunds), unknown payment mode, online / challan money not posted, receipts vs Accounts, credit, refunds.
- Payment modes normalised (`cash` / `UPI` / `POS` / `neft`…) on input and in old data.
- **Fee ledger** (`fee_ledger_entries`): append-only; the six money columns of a fee item can only change through the model, which writes the ledger itself, so a new code path cannot move money unrecorded. Types: charge, price revision, concession, payment, void, fine waiver, removal, carry forward, write-off, credit applied / reverted, correction. History before 2026-11-10 is one "balance when the ledger started" row per item. Changes made with raw SQL are what the checker reports.
- `php artisan fees:repair-drift` (dry run unless `--apply`; backs up SQLite first) was used once to clean seed data: 12 items back to unpaid, 4 test receipts marked void.

### U3 — Online payments & bank challans reconciled ✅ DONE 2026-11-10 (code; no live gateway)

**Result:** tests 295 at the time (`ExternalPaymentsTest`, 28 tests).
- **Payments inbox** (Online Transactions): each successful online payment becomes a normal receipt through `FeeCollectionService` (**Post as receipt**: its stated items, else oldest dues first; money beyond the dues becomes fee credit), or is **linked** to an existing receipt (same student and amount, used once), or **settled outside the system** with a written reason. The same payment can never make two receipts (`online-<id>` key). A payment that cannot be applied (e.g. the fee was paid at the counter meanwhile) stays listed with the reason.
- **Webhook** `POST /webhooks/razorpay`: refused (503) until `FEE_GATEWAY_WEBHOOK_SECRET` is set; HMAC-SHA256 signature checked; each event id handled once; a payment for an unknown student is kept and shown; `FEE_GATEWAY_AUTO_POST=true` posts straight away when clear, otherwise it waits for a person. `payment.failed` never overrides a success.
- **Challans:** generate for a student's unpaid fees (valid until a date; a fee with an open challan cannot get a second), 3-part print, **Mark paid** → receipt, cancel with a reason, expire by `fees:expire-challans` (scheduled daily 00:10; needs the Laravel scheduler). The made-up HDFC account is gone: set `FEE_CHALLAN_BANK_NAME` / `FEE_CHALLAN_BANK_ACCOUNT`.
- The dashboard no longer lists online money as a separate "collected" figure; it shows **money waiting to be posted**.
- **Not built:** creating gateway orders, gateway refunds, bank MIS file import (needs credentials / the parent portal).
- **Data:** the 2 "Success" online rows and 2 "Paid" challans from the seed are shown as "Needs posting". They look like the same two payments entered twice; **decide per row** (post one of each pair, settle the other with a note).

### U4 — Follow-up: dues, reminders, statements ✅ DONE 2026-11-10

**Result:** tests 267 at the time (`DueFollowUpTest`, 12 tests).
- **Due list:** ageing buckets (not yet due, 1–30, 31–60, 61–90, 90+) over the whole filtered list, bucket filter, name / admission search, 25 per page; **students who left are hidden by default** with a count and a switch.
- **Reminders:** queued (per student or ticked), skipped when there is no parent number or one is already queued today; **nothing is ever marked sent** until a provider exists (`fee_reminders`).
- **Student statement** (printable) and **due slips** (preview → generate one per student per month → reprint exactly as made; arrears vs current month).
- Receipts: **DUPLICATE COPY** on every opening after the first; **balance still due** after this payment (A4/A5 voucher only).
- Leavers: flagged and kept apart; settling them is done with write-off (U6).

### U5 — Accounts & banking ✅ DONE 2026-11-10 (decision: auto-post)

**Result:** tests 326 at the time (`AccountsPostingTest`, 19 tests).
- Every new receipt creates an Accounts income under the head "Student Fees" (one per payment mode of a split) **in the same transaction**; reverting removes it. Cash waits as **cash to bank**; UPI / card / cheque / bank transfer go to the account in `FEE_BANK_ACCOUNT_ID` (set to **2**, SBI Fee Collection).
- **Bank Deposits** page: record cash banked (closed shifts suggest counted cash less float; once per shift; never more than was taken), daily cash received / bank money received / cash banked for 30 days.
- No double counting: the Accounts dashboard and Day Book count a posted receipt once. Accounts "total cash and bank" includes fee cash not yet banked. An income posted by a receipt cannot be deleted in Accounts.
- **Receipts before 2026-11-10 are not posted** (marked `accounts_legacy`): Accounts was kept by hand and they would count twice; reports keep adding them.
- Simplifications: a cheque counts as banked when received (no clearing / bounce handling); an advance is income when received, not a liability.

### U6 — Year-end & data ✅ DONE 2026-11-10

**Result:** tests 353 → 379 → 403 → 416 across four parts (`YearEndTest`, `CreditRefundTest`, `ImportCenterTest`, `DataReviewTest`).
- **Carry forward:** preview, then each student's unpaid fees of the closing session move into **one Arrears fee** in the next session; old items are written down to what was paid (status `carried`), late fine already built up stays collectible, repeat-safe. **Close a session for fees** (no payments, assignments, price changes or concessions on it; admin reopens).
- **Write-offs:** fee unpaid plus late fine due; admin applies directly, others file a request that a *different* approver accepts or rejects (reason required); a request is refused if the fee was paid meanwhile; register on the page; no undo from the screen.
- **Advance credit and refunds:** receive an advance (a receipt; counts in shift and Accounts), overpayments from online / challan become credit, **use credit on dues** (oldest first, no cash, undoable once), **refund** with two-person approval (Accounts expense under "Fee Refunds", bank down or cash out of the approver's shift and the cash-to-bank pool). Reverting an advance receipt is refused once the credit was used.
- **Import Center:** `opening_balances` (old dues → Arrears-style fee in a chosen session; advance credit) and `past_receipts` (recorded as receipts against oldest dues, **not** posted to Accounts / shifts / banks). Check first with row-by-row messages, all-or-nothing import (admins), the same file cannot be imported twice, **undo** while nothing is built on it. CSV only (≤ 5,000 rows, 2 MB).
- **Data Review:** flagged items (mark reviewed with a note), receipts never applied to a fee (apply to a fee that owes enough, revert, or keep with a note), active students with no fees, concessions with no type. Nothing is changed automatically.
- Payment-mode clean-up was V2.

### U7 — Reporting ✅ DONE 2026-11-10 · Parent portal ⏸ deferred

**Result:** tests 432 (`ReportsTest`, 16 tests).
- **Fee Reports** (accountants and admins; cashiers excluded): collection by fee head, class, cashier, payment mode (all four add up to the same total, tested); concession register; late fine register; outstanding by class (with past-due and leaver parts); all receipts. Period, class, cashier, mode filters (max 400 days). **CSV export** for each (Excel-readable, formula-safe); the Transactions page's dead Export button now exports receipts.
- **Parent portal not built.** There are no parent accounts, and a parent user would fall into the default role that can open most school pages. It needs: a PARENT role locked out of `/school`, a guardian ↔ user link, and a sign-in method (an SMS / email provider for OTP, or admin-issued one-time links). Then a read-only statement, receipts, upcoming dues, and "Pay now" through U3.

### After U7 — the Collect Fees counter ✅ DONE 2026-11-11 (tests 504)

**Student finder fix.** The counter used to show students outside the chosen class/section (a hard-coded student and a filter bypass). `CounterStudentFinder` now applies class/section to every way of finding a student (`CounterFinderTest`). `classes:dedupe` merged duplicate classes/sections (dry-run first, SQLite backup); the remaining Nursery section duplicates that hold `class_subjects` are left for a decision.

**UI upgrade of the page, P0–P7** (`tests/Feature/Fees/CollectPageUiTest.php`):

| Phase | What changed |
|---|---|
| P0 | Visible defects: raw template code in the WhatsApp label, wallet tile, invented due date, one search field, missing Bootstrap-style classes (`collect-compat.css`), no `alert()` boxes |
| P1 | Student bar leading with "Due now"; four totals; fee groups that owe start open; pay bar (Pay all due / Pay selected / lump sum) |
| P2 | Fee list: five columns, status edge colour, "N days late" chips, ⋮ menu for waive/remove, card layout on narrow screens |
| P3 | Payment dialog: fees first, payment-mode buttons, "More options" for split/receipt no./note, total and buttons in one footer |
| P4 | Search as a combobox with suggestions (class/section scoped, shows dues), keyboard use |
| P5 | Phones: the app menu slides over the page (the second `toggleSidebarCollapse` in `public/js/app.js` was removed), header fits 375px, compact pay bar, stacked payment lines, touch-size and focus styles |
| P6 | `collect.blade.php` 2,166 → ~710 lines; styles in `public/css/collect-page.css`, behaviour in `public/js/collect-fees.js` (server values via `window.COLLECT`), dialogs in `fees/partials/collect_modals.blade.php` |
| P7 | Final checks: JS syntax, Blade cache, live walk-through (search → open → tick → dialog → mode), full suite |

Not covered: tablet widths, screen-reader testing, the QR image and a real save in the browser (the save path is covered by feature tests).

### Order & dependencies (as it was done)

| Step | Depends on | Size | Status |
|---|---|---|---|
| U0 Stop pretending | — | S | ✅ |
| U1 Structure | — | L | ✅ |
| U2 Concessions & fines | U1 | M | ✅ |
| V1 Counter safety | — | M | ✅ |
| V2 Integrity (checker, modes, ledger) | — | M | ✅ |
| U4 Follow-up | U1 | M | ✅ |
| U3 Online & challans | U1 | L | ✅ (no live gateway) |
| U5 Accounts | U3 | M | ✅ |
| U6 Year-end & data | U1, U2 | L | ✅ |
| U7 Reports | U3, U4 | M | ✅ |
| U7 Parent portal | U3, U4, a sign-in method | M | ⏸ |

---

## 4. Decisions from the school

| # | Decision | Answer so far |
|---|---|---|
| 1 | Accounts income from fee receipts or kept separate | **Auto-post receipts** (U5); fee bank account = #2 |
| 2 | Online gateway and webhook URL | **Open.** Razorpay is assumed; set `FEE_GATEWAY_WEBHOOK_SECRET` when an account exists |
| 3 | Which concessions need approval, above what amount, who approves | Defaults: discount types marked "needs approval"; `FEE_CONCESSION_APPROVAL_ABOVE` unset; admins approve. **Confirm** |
| 4 | Fine policy (most specific rule wins, caps) | Built as most-specific-wins with caps; `FEE_LATE_FINES`, `FEE_FINE_COMBINE`. **Confirm** |
| 5 | Dues of students who leave | Tools exist (write-off with approval, or carry them); **no default chosen** |
| 6 | Mid-year admissions | "Skip fees already past due" at assignment; no pro-rating |
| 7 | Class-wise pricing in one group | Built (U1) |
| 8 | Parent sign-in method | **Open** (OTP needs a provider; admin-issued link is possible) |

---

## 5. Not built, and settings you may need

**Not built**
- Parent portal (see U7).
- WhatsApp / SMS sending: receipts and reminders are queued only (`fee_receipt_deliveries`, `fee_reminders`); nothing sends them.
- Gateway order creation and gateway refunds; bank MIS file import.
- Cheque clearing / bounce handling (a bounced cheque means reverting the receipt).
- Pro-rating for mid-year joiners; instalment plans as a first-class idea; fee-head split of credit.
- Advance credit as a liability in Accounts; bank reconciliation against bank statements.
- Excel `.xlsx` import (CSV only).
- The DUPLICATE mark and balance-after on the thermal and challan receipt layouts.

**Settings (`.env`)**

| Variable | Meaning | Default |
|---|---|---|
| `FEE_BANK_ACCOUNT_ID` | Bank account that non-cash fee money is added to | 2 (set) |
| `FEE_CHALLAN_BANK_NAME`, `FEE_CHALLAN_BANK_ACCOUNT` | Bank printed on challans (no challan without them) | unset |
| `FEE_GATEWAY_WEBHOOK_SECRET`, `FEE_GATEWAY_AUTO_POST` | Razorpay webhook (refused until a secret is set); post straight away | unset, false |
| `FEE_REQUIRE_SHIFT` | Refuse payments from a cashier with no open shift | false |
| `FEE_MAX_BACKDATE_DAYS`, `FEE_VOID_WINDOW_DAYS` | Limits for non-admins | 7, 7 |
| `FEE_CONCESSION_APPROVAL_ABOVE` | Concessions above this need an approver | unset |
| `FEE_UPI_ID`, `FEE_UPI_NAME` | "Scan & Pay" QR on Collect Fees | unset |
| `FEE_INCOME_HEAD` | Accounts head for fee income | Student Fees |

**Commands:** `php artisan fees:reconcile` (read-only checks; non-zero exit on a problem), `fees:repair-drift` (dry run unless `--apply`), `fees:expire-challans` (daily).

**Old data still waiting for a decision** (nothing was changed): closed shift #1's totals include early payments that were never linked to receipts; the 4 online / challan seed rows; 15 flagged fee items and 14 receipts not applied to a fee (Data Review); 1 active student with no fees; 5 concessions with no discount type; two sessions marked current and 56 copies of "2028-2029 (28-29)".

**Rollback points:** a database backup was made before every migration and data change (`database/database.sqlite.bak-before-*`); `database/.gitignore` already keeps them out of git. Delete them once you are sure nothing needs rolling back.
