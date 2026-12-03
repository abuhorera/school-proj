# Main Dashboard — Features, Data Sources & What Was Wired Up

_Analysis and implementation, 2026-12-01. Route `GET /school/dashboard` →
`DashboardController@index` → `resources/views/dashboard/index.blade.php` (508 lines)._

---

## 1. What was wrong

The dashboard looked data-driven and largely was not. The controller computed real values;
**the Blade template ignored several of them and printed literals instead**, left over from the demo
database. With the demo records now purged, the page would still have claimed 248 students.

| Widget | Showed | Controller had | Verdict |
|---|---|---|---|
| 1 · Students | `248`, `+12%`, bar `78%` | `$totalStudents` | **literal, variable ignored** |
| 2 · Total Staff | `{{ $totalStaff }}`, `+2%`, bar `90%` | ✓ | value real, badge and bar invented |
| 3 · Attendance | `$attendanceRate`, bar falls back to `40%` | ✓ | bar implied a rate nobody recorded |
| 4 · Collected Today | `$collectedToday`, bar `60%` | ✓ | value real, bar invented |
| 5 · Fees Due | `₹4,999,399`, bar `85%` | `$feesDue` | **literal, variable ignored** |
| 6 · Net Income | `₹0`, `8%`, bar `30%` | — | **no data source at all** |
| 7 · Leaves Today | `0`, `2 Pending`, bar `20%` | `$leavesToday = 0;` | **hard-coded in both places** |
| 8 · Capacity | `2%`, `248/1000`, bar `25%` | `$totalStudents / 1000` | **literal, and 1000 was invented** |
| Active On Campus | `$todayAttendanceCount` | — | counted absentees as "on campus" |
| Visitors Inside | `$gatePasses->count()` | — | a list capped at `take(5)` — never above 5 |
| Setup progress | `75% complete · 3 of 4 · Telegram Bot pending` | — | **entirely invented** |
| AI Assistant | three canned strings | — | **fabricated figures** (below) |
| Both charts | `$financialTrend` / `$attendanceTrend` | ✓ | correctly bound |

### The AI Assistant was the worst of it

Three buttons labelled "Ask AI" returned hard-coded strings:

> "Today's student attendance is recorded across all 13 classes with an active rate of **94.2%**."
> "Total collections for active academic session 2026-27 stand at **₹111,000**."
> "Active student strength is **248 students** … capacity utilization is **2%** (target 1,000)."

None of it came from the database. A head teacher clicking "Today's attendance summary" on an empty
database would have been told 94.2% of pupils were present.

### Bugs found in the parts that *were* wired

- **`Attendance` has no `date` cast**, and the controller compared with
  `where('date', '2026-12-01')`. Whether that matches depends on what each writer happened to store.
  `staff_leaves.from_date` *is* cast and stores `"Y-m-d 00:00:00"`, so the same style of compare there
  silently matches nothing — the same trap that was making the seeders duplicate rows.
- **22 queries in loops**: the two trends ran one query per day (15 + 7).
- **Birthdays used `strftime()`** — SQLite-only, breaks on MySQL.
- **"Upcoming events" were not filtered to the future** — it showed the oldest events on file.
- **Notices ignored `published_date`**, so a notice scheduled for next week appeared immediately.
- `FeePayment::sum('amount_paid')` counts advance credit as fee collection (also raised as P1-6 in
  [COLLECT_FEES_MATH_UPGRADE_PLAN.md](COLLECT_FEES_MATH_UPGRADE_PLAN.md)).

---

## 2. What it reads now

All of it goes through `App\Services\DashboardMetrics`, which is unit-testable without the HTTP layer.

| Figure | Source |
|---|---|
| Students | `students` where `status = active` (soft-deletes excluded by the model) |
| Student growth | last 30 days against the 30 before; **null when there is no history** |
| Staff | `staff` where `status = active` |
| Attendance today | `attendances` for today, grouped by status → marked / present / absent / rate |
| Attendance trend | one grouped query over `DATE(date)`, 7 days, gaps included as null |
| Collected today | `SUM(fee_payments.amount_paid)` for today (voided receipts excluded by global scope) |
| Fee vs credit | `amount_paid − advance_amount`, so credit held is not counted as fee income |
| Fees due | `StudentFeeAllocation::outstanding()` with the module's own `balanceSql()` |
| Net income | this month's `incomes` + unposted receipts, less `expenses` (mirrors `AccountsController`) |
| Financial trend | one grouped query over `DATE(payment_date)`, 15 days |
| Leaves today | `staff_leaves` approved and spanning today, distinct staff; plus a pending count |
| Capacity | **`SUM(sections.capacity)`** — 1,355 seats here, not the invented 1,000 |
| Visitors inside | `COUNT` of gate passes with `status = inside`, separate from the list of 5 |
| Upcoming events | `event_date >= today`, soonest first |
| Notices | active and `published_date <= today`, newest first |
| Birthdays | `whereMonth` + `whereDay` — portable across drivers |
| Setup progress | eight real checks (school details, receipt prefix, challan bank, UPI, gateway secret, sections, fee heads, students) |
| Assistant answers | computed server-side from the above |

### Conventions the service follows

- **`whereDate()` everywhere**, never `where('col', 'Y-m-d')` — the columns disagree about whether they
  hold a date or a datetime, and `whereDate` is right either way.
- **Trends group by `DATE(col)`**, so a datetime value cannot land in a bucket of its own.
- **Null, not zero, when something is unknown.** "No attendance marked" and "nobody present" are
  different facts; the view prints "Not marked yet" for the first and omits the growth badge and the
  capacity percentage when there is nothing to compute them from. Every invented fallback — the 40%
  attendance bar, the 78% students bar — is gone.
- **Progress bars show a real ratio** (seats filled, staff at work, expenses against income, today
  against the fortnight's best day) or nothing.

---

## 3. Verified

`tests/Feature/DashboardMetricsTest.php` — 16 tests, including one that renders the page and asserts
none of `248`, `4,999,399`, `94.2`, `111,000`, `Setup 75% complete` or `248/1000` survives anywhere in
the HTML.

Checked in the browser against the live (purged) database:

```
STUDENTS 0 · TOTAL STAFF 0 · ATTENDANCE "Not marked yet" · COLLECTED TODAY ₹0
FEES DUE ₹0 · NET INCOME ₹0 (₹0 in · ₹0 out) · LEAVES TODAY 0 · CAPACITY 0/1,355 (0%)
Setup 50% complete — 4 of 8 configured • next: Bank account for challans, UPI for Scan & Pay
```

and the three chips:

> Attendance: No student attendance has been marked today yet, across 16 classes.
> Fee collection: Collected today: ₹0.00. This month: ₹0.00 in, ₹0.00 out, net ₹0.00. Still owed across all sessions: ₹0.00.
> Enrolment: No students are enrolled yet.

16 classes and 1,355 seats are the real figures from the surviving setup data.

---

## 4. The other 22 module dashboards

Audited on 2026-12-01 with two scans: one for literal figures in the Blade templates, one for
**fallback fabrications** — a query result replaced by a plausible literal when it comes back empty.
The second pattern is the more dangerous of the two, because it only appears on a new or empty
database, which is exactly when nobody can tell it apart from real data.

### Fixed

| Module | Was | Now |
|---|---|---|
| **accounts** | 12-month income/expense chart was two literal arrays under a comment reading `<!-- Simulated Responsive Bars -->`, tooltips showing "₹45k" | real monthly totals from `incomes` + unposted receipts and `expenses`, bars scaled to the busiest month |
| **accounts** | `Annual Inflow ₹8,92,000` / `Outflow ₹5,41,000` / `Surplus +₹3,51,000` | computed over the current academic session's own dates, falling back to a trailing window |
| **accounts** | `$pettyCash = 45000.00` hard-coded **and added into Total Cash & Bank** | `config('accounts.petty_cash')`, default **0**, labelled "Not tracked"; counter cash awaiting deposit now shown separately as the real figure it is |
| **courses** | `?: 40` enrolments, `?: 26` certificates, `?: 23040` seconds, `?: 14` overdue, `?: 20` at risk, `?: 5` pending, `?: 38.2` progress | the real counts, zero when there is nothing |
| **courses** | `26% of all enrolments completed`, `0 paid · ₹0 refunded` | completion rate and this month's paid/refunded orders |
| **assessments** | `$avgPercent = 74.4` as the default when no marks exist | null → "No marks yet" |
| **surveys** | `$avgResponseRate = 86` as the default when no survey is published | null → "—" |
| **osm** | `5.8 min per paper · avg score 68%` | `AVG(osm_papers.elapsed_seconds)` and `AVG(total_score)`, or "No papers evaluated" |
| **students** | `Active Academic Session 2026-27`, `100% Assigned` | the real session name; the real share of students allocated to a house |
| **fees** | `Session 2026-27`, `November 2026` | the real session name and the current month |
| **alumni** | `Batch of 2026` label **and** `where('batch_year', 2026)` in the controller | the most recent batch year on record |
| **canteen** | `$manualLookupsToday = 0` presented as a measured figure | left at zero, documented as untracked |

### Left alone, deliberately

- **cbc** — "NEP 2020" is the name of a policy, not a figure.
- Form-input defaults such as `$request->capacity ?? 40`, `max_guests ?? 2`, `total_marks ?? 100`. These
  fill in a field the user left blank; they are not pretending to be measurements.

### Verified

`tests/Feature/ModuleDashboardsRenderTest.php` renders **all 22** module dashboards on an empty database
and asserts that none of the removed figures appears in the HTML. 22 passed, none skipped.

---

## 5. The same bug outside the dashboards — fixed 2026-12-01

The fallback scan pointed at three controllers outside the dashboards. Each turned out to be worse on
inspection than the scan suggested.

### The report card

`resources/views/exams/report_card.blade.php` filled every absent detail with an invented one:

| Field | Printed when missing |
|---|---|
| Father's Name | **Vikram Patel** |
| Mother's Name | **Anjali Patel** |
| Roll Number | 12 |
| Class & Section | Class 10 - A |
| Attendance | 94.5% |
| Grade | A1 |
| Subject remark | "Good conceptual understanding" |
| Class teacher's remark | *"Shows exemplary academic enthusiasm and disciplined conduct in all co-curricular activities…"* |

This is a document that goes home to a parent. A card for a child with no guardian record on file named
their father as Vikram Patel. All of these now print a dash, or "Not recorded", or nothing.

### The same invention, at three more layers

The attendance and conduct figures were being manufactured in three other places, so fixing the view
alone would not have been enough:

1. **`ExamController::saveMarksheetRemarks`** — `'conduct' => ... ?? 'Exemplary'` and
   `'attendance_percentage' => floatval(... ?? 92.0)`, written to the student's record. It now writes only
   the fields the teacher actually filled in, leaving anything already stored alone.
2. **`marksheet_remarks.blade.php`** — the form pre-filled 94.0 and "Exemplary" for every student with
   no remark yet, so a teacher who saved the page without touching a row recorded both. The fields are now
   blank with a "Not recorded" placeholder.
3. **The table itself** — `student_exam_remarks` was created with `attendance_percentage DEFAULT '92.5'`
   and `conduct DEFAULT 'Exemplary'`. Dropped by
   `2026_12_01_000000_drop_invented_exam_remark_defaults`, which also clears rows still holding exactly
   92.5, since nobody types that.

### Broadcast recipient counts

`CommunicateController` sized a **paid** broadcast from invented numbers: `Student::count() ?: 120`,
`Staff::count() ?: 35`, and two groups that were not queries at all — "Parents with Due Fees" was a flat
`42` under a comment reading `// Dynamic estimation`, "Parents with No Dues" a flat `78`. The count is
multiplied by the per-message rate and checked against the comms wallet, so the school was quoted a price
for messages to recipients that do not exist. All six groups now count real students and staff, with
"due fees" resolved through `StudentFeeAllocation::outstanding()`.

### The help centre assistant

`HelpCenterController::generateAiResponse` answered questions with a whole fictional school: "Total
Collected: ₹4,82,500, Pending ₹1,08,200, Collection Rate 81.7%", a 96.4%/3.6% attendance split computed
from a hard-coded 0.96 ratio, a 53/47 gender split from 0.53, two named holidays, and "Fleet Punctuality:
98.4%". Every answer now reads the database through `DashboardMetrics` and says plainly when there is
nothing recorded.

### Verified

`tests/Feature/NoFabricatedFiguresTest.php` — 6 tests: the table's defaults, saving remarks with blank
and with filled fields, the report card, the broadcast counts, and the help centre answers.

---

## 6. /accounting/dashboard — second pass, 2026-12-01

The first pass fixed what the scanner could see (the simulated chart, the annual literals, petty cash).
A full read of the page then turned up two things a text scan cannot find.

### The same money, counted two ways on one screen

The "This Month Income" card totalled `source_type = 'fee_payment'` plus `source_type IS NULL` and
nothing else. The twelve-month chart directly beneath it totalled every income row. An `Income` with any
other source — an inventory sale, a canteen settlement — appeared in the chart and not in the card, and
the two figures for the same month quietly disagreed. Only `null` and `fee_payment` exist in this
database today, so nothing was visibly wrong yet; the next module to write an income row would have
broken it silently.

Both now go through `AccountsMetrics::monthToDate()`, which counts every row and treats the fee/other
split as presentation rather than a filter that can drop things. `todayCollection()` moved there too, so
one object answers for the whole page.

### Every fee receipt was filed under tuition

The voucher feed built each fee receipt as `'head' => 'Tuition Fee Head'` and
`'particular' => 'Tuition & Academic Fees - ' . $name`, fixed strings regardless of what the receipt
actually covered. A transport or exam receipt was booked against tuition. Both now use the receipt's own
`fee_group_names`. The feed was also sorted by `strtotime()` on the `"d M Y"` string built for display;
it now sorts on the raw date.

### Verified

`tests/Feature/AccountsDashboardTest.php` — 10 tests, including one that asserts the KPI card and the
chart report the same figure for the current month, and one that a posted fee receipt is not counted
twice. Checked against the live database: the page renders, and "Cash & Bank" of ₹8,245,650 is exactly
the six bank balances with ₹0 petty cash, which is the arithmetic working.

### The six demo bank accounts — removed

They were demo records: created 2026-11-05 by `ManagementSeeder` and `AccountsSeeder`, with invented
account numbers and **₹8,245,650 of invented balances** feeding straight into "Cash & Bank". They
survived the demo-data purge because `bank_accounts` was in the keep list as setup, which was the wrong
call — the *table* is setup, those *rows* were demo content, the same mistake already corrected for
`fee_types`. `bank_accounts` has been moved out of the keep list, and the six rows are gone. Nothing
referenced them: every `*bank_account_id` column in the database held zero non-null values.

"Cash & Bank" now reads ₹0.00 until the school adds its own accounts.

### What this nearly cost, and the guard that came out of it

Re-running `data:purge-demo` with the corrected keep list listed four more rows to delete — and they
were **not** demo data. On 2026-11-23, after the cleanup, someone created a fee group "Tution Fees"
with a fee type "Jul 2026" and a ₹200 fee for class 4 due 23 December, through the UI; the audit log
records the POST from 127.0.0.1. A blanket purge would have deleted all of it.

The command was written for a database holding nothing but demo data, and that assumption stopped being
true the moment anyone started using the system. It now refuses to run when a table it would empty holds
rows created in the last 30 days, listing them with their newest timestamp, and needs an explicit
`--include-recent` to go ahead:

```
Some of these tables hold rows created in the last 30 days:
  fee_groups    1 row(s), newest 2026-11-23 14:59:00
  That is more likely to be real work than leftover demo data — check before continuing.
```

Only the bank accounts were deleted, with a targeted statement rather than the purge. Backup:
`database/backup-before-bankaccounts-20261201-100341.sqlite`. Covered by two tests in
`NoFabricatedFiguresTest`.

---

## 6. Not done

- **The assistant is not natural-language search.** Three fixed questions now have three real answers.
  Free-text questions would need a different design, and pretending otherwise is what the canned strings
  were doing.
- **The other 23 module dashboards** (`fees`, `accounts`, `academics`, `front_office`, `leads`, `hostel`,
  `canteen`, `inventory`, …) have not been audited. `AccountsController@dashboard` is known to carry at
  least one invented figure — `$pettyCash = 45000.00` hard-coded — so the same pattern is likely
  elsewhere.
- **No role scoping.** Every viewer of `/school/dashboard` sees school-wide finances. Whether a teacher
  should see "Fees Due" and "Net Income" is a policy question, not a bug to fix silently.
- **No `school_id` scoping.** Every query spans all schools. That is correct for a single-tenant install
  and wrong the moment there are two.
- **`Attendance` still has no `date` cast.** `whereDate()` makes the dashboard correct either way, but
  the underlying inconsistency — some writers storing dates, others datetimes — is still there.
