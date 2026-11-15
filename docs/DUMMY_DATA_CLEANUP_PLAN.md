# Dummy Data — Analysis & Cleanup Plan

_Analysis date: 2026-11-11 · Measured against `database/database.sqlite` (3.4 MB, 255 tables, `APP_ENV=local`)._

**Nothing was deleted. This is a plan.** Every figure below came from reading the database, not from the seeders.

> ### Status — 2026-11-11 · the cleanup has been run
> **`database/database.sqlite` now holds the school's setup and nothing else:** 732 rows in 45 tables, down
> from ~11,300 in 235. Both problem **A** (demo records) and problem **B** (duplicate reference data) are
> done. `php artisan fees:reconcile` reports **"All records agree"**, where it reported 19 problems before.
>
> Two backups, both git-ignored — restore by copying one back over `database.sqlite`:
>
> | File | State |
> |---|---|
> | `database/backup-before-dedupe-20261111-203014.sqlite` | everything, untouched |
> | `database/backup-before-purge-20261111-203544.sqlite` | after the dedupe, before the demo records went |
>
> **What was kept:** 1 school, 2 branches, 4 users (the demo logins — `admin@yugschool.com` / `password`,
> still needing its password changed), 5 academic sessions with exactly one current, 16 classes, 34
> sections, 21 subjects, 59 class↔subject mappings, and the taxonomies — `fee_heads` (30), `grades`,
> `designations`, `departments`, `leave_types`, `student_categories`, `student_houses`, `lead_stages`,
> `lead_sources`, the various `*_categories`, templates and `*_settings` singletons.
>
> **What went:** every student (70), guardian, staff member, receipt, fee allocation, ledger entry,
> attendance mark, exam result, lead, visitor, canteen and inventory movement — 10,573 rows across 189
> tables, plus the 41 demo staff assignments on kept rows (`class_subjects.teacher_id`,
> `classes.coordinator_id`, `sections.in_charge_teacher_id`, all nulled, mappings kept). Id counters were
> reset, so the first real student is id 1 and the first real receipt is number 1.
>
> Verified after: **zero orphans** across all 254 tables (every `*_id` column checked against its target),
> and the app still opens — school, admin login and current session all resolve.
>
> **Still on disk:** `public/uploads/students/student_1794382349_gtjsEgKY.png` and
> `public/uploads/notices/1794238208_67e15d4a-4e1a-43b1-8839-652b65645c4a.jfif` (121 KB). They belonged to
> demo records and are now orphaned; no database operation touches them.
>
> Verified after the run: no new orphans anywhere (every `*_id` column in all 255 tables diffed before
> against after), `AcademicSession::currentId()` still returns session 1 so nothing shifted for the app,
> `extraCurrent()` is empty, and the fee module is untouched — 547 allocations, 32 receipts, 557 ledger
> entries, and `fees:reconcile` reporting the same 19 pre-existing problems as before, not one more.
>
> | Table | Before | After | | Table | Before | After |
> |---|---|---|---|---|---|---|
> | `academic_sessions` | 60 | **5** | | `grades` | 64 | **10** |
> | `sections` | 83 | **34** | | `designations` | 52 | **7** |
> | `subjects` | 76 | **21** | | `departments` | 51 | **6** |
> | `time_slots` | 66 | **11** | | `leave_types` | 50 | **5** |
> | `student_houses` | 63 | **5** | | `lead_stages` | 65 | **10** |
> | `student_categories` | 64 | **6** | | `lead_sources` | 63 | **8** |
> | `bank_accounts` | 63 | **6** | | `exam_types` | 61 | **7** |
> | `id_card_templates` | 49 | **11** | | `fee_types` | 50 | 50 (none were duplicates) |
>
> **Phase 1 items 1–3 are done.** Seeding is idempotent, all 16 reference tables carry a unique index, only
> one academic session can be current, and `ReferenceDataDeduplicator` collapses the duplicates already
> there without orphaning anything. Covered by `tests/Feature/SeederIdempotencyTest.php` (7) and
> `tests/Feature/ReferenceDataConstraintsTest.php` (14).
>
> **Two root causes were found along the way, both different from what this document first claimed:**
> - The duplicate reference rows did **not** come from the seeders. They came through the app's own create
>   forms, driven by the `test_*.py` smoke-test scripts — §2.1 has the evidence.
> - `academic_sessions.is_current` was declared `->default(true)`, so **every session ever created was born
>   current.** That is the two-current-sessions bug at its source; see Phase 1 item 3.
>
> **Route 2 was taken** (§4): the schema and the school's setup were kept, the records emptied. Route 1
> (`migrate:fresh` + a production baseline seeder) is no longer needed for cleanliness, but
> `ProductionBaselineSeeder` is still worth writing — it is what lets a *new* school start clean without
> `DatabaseSeeder`'s fictional one.
>
> **Still open:**
> - The `test_*.py` scripts (Phase 1 item 4). Running them now will fail rather than duplicate, thanks to the
>   unique indexes, but they will also re-create demo records in the emptied tables.
> - `php artisan db:seed` will put the demo school's data back. That is what it is for, but it is now the
>   one easy way to undo this cleanup by accident.
> - The school's real identity (Phase 4): name, code, receipt prefix, bank and UPI details, its own classes
>   and sections, and a changed admin password.
> - The two orphaned upload files above.

---

## 1. The concept: what is actually in there

### 1.1 All of it is generated

Every row in the database was created between **2026-11-04 and 2026-11-11** — the development window. There is
no older data, and no record that looks like a real school's history.

| Table | Created on |
|---|---|
| `users` | all 4 on 11-04 |
| `students` | 10 on 11-04, 30 on 11-05, 21 on 11-06, 4 on 11-08, 5 on 11-09 |
| `student_fee_allocations` | 20 on 11-04, 19 on 11-06, 246 on 11-08, 262 on 11-09 |
| `fee_payments` | 6 / 5 / 4 / 11 / 3 across 11-04…11-09, **3 on 11-11** |
| `audit_logs` | 438 on 11-09, 12 on 11-10, 28 on 11-11 |

It comes from `DatabaseSeeder` → `ModulesSuiteSeeder` plus 23 module seeders, with some of it added later
through the UI and through the one-off scripts in `scratch/`. The three receipts dated 11-11
(`YIS-2026-000004/5/6`, ₹19,000 + ₹19,000 + ₹84,000, "Counter POS Collection", `received_by = 1`) were taken
at the counter by hand, not seeded — they are the newest dummy data, not real money.

**So this is not a "find the fake rows among the real ones" job.** There are no real rows. That makes the
cleanup much easier, and it changes which approach is right (§4).

### 1.2 There are three different problems, not one

Calling it all "dummy data" hides the fact that three separate things are wrong, and they need different
treatment:

| # | Problem | Size |
|---|---|---|
| **A** | Demo **records** — fake students, receipts, attendance, orders, leads | ~10,500 rows across 194 tables |
| **B** | **Duplicated reference data** from running the seeders ~50 times over | 1,580 rows where ~250 belong |
| **C** | The schema **cannot** clean itself up: 135 of 255 tables have no foreign keys at all | 2,831 orphan-prone rows |

Problem B is the surprising one, and problem C is the reason the obvious approach fails.

---

## 2. Problem B — reference data duplicated 46–66 times

> **Correction, 2026-11-11.** An earlier version of this section blamed the seeders. That was wrong, and the
> difference matters because it changes the fix. The seeders had a different bug, now fixed — see §2.2.

Measured:

| Table | Rows | Distinct names | Worst duplicate |
|---|---|---|---|
| `time_slots` | 66 | **1** | ×66 |
| `academic_sessions` | 60 | 5 | ×56 |
| `id_card_templates` | 49 | **1** | ×49 |
| `student_categories` | 64 | 6 | ×59 |
| `student_houses` | 63 | 5 | ×59 |
| `lead_stages` | 65 | 10 | ×56 |
| `lead_sources` | 63 | 8 | ×56 |
| `subjects` | 76 | 21 | ×56 |
| `grades` | 64 | 10 | ×55 |
| `exam_types` | 61 | 7 | ×55 |
| `bank_accounts` | 63 | 6 | ×58 |
| `designations` | 52 | 7 | ×46 |
| `departments` | 51 | 6 | ×46 |
| `leave_types` | 50 | 5 | ×46 |
| `sections` | 83 | 5 | ×50 |
| `fee_types` | 50 | 30 | ×8 |

Clean by comparison: `classes` (16 / 16) and `fee_heads` (30 / 30) — these are the two that already use a
unique key, which is exactly why they survived.

### 2.1 What actually created these rows

Not the seeders. Look at *which* name is duplicated: in every case it is **one** name repeated, while every
seeded name appears exactly once.

| Table | Duplicated row | × | The seeder's own rows |
|---|---|---|---|
| `student_houses` | `Golden Lions` | 59 | Red Tigers, Blue Falcons, Green Cheetahs, Yellow Eagles — **1 each** |
| `time_slots` | `Zero Period` | 56 | Period 1–7, Recess — **1 each** |
| `designations` | `AI Curriculum Specialist` | 46 | Principal, Vice Principal, TGT, … — **1 each** |

Those three names are not in any seeder. They are in the HTTP smoke-test scripts in the project root:

```
test_students.py:94          'name': 'Golden Lions',
test_academics.py:88         'name': 'Zero Period',
test_human_resource.py:95    'name': 'AI Curriculum Specialist',
```

Each script POSTs a create form once and never cleans up. The rows were created **one at a time, minutes
apart, across 11-05 → 11-09** — the signature of a script run by hand about fifty times, not of a batch
seeder. The four seeded houses sitting there at ×1 are the proof that `firstOrCreate` was working all along.

**So the fix is not in the seeders — it is that the application accepts the duplicate.** `POST
/school/student-houses` will create a 60th "Golden Lions" without complaint, and so will a user who
double-clicks Save. That is a real defect independent of any script, and the unique indexes in Phase 1 are
the fix for it. The conclusion in Phase 1 was right; the reason given for it was not.

### 2.2 The seeders had a different bug — now fixed

Running `php artisan db:seed` twice did not duplicate anything. It **crashed**:

```
SQLSTATE[23000]: UNIQUE constraint failed: schools.code
```

`DatabaseSeeder` called `School::create()` unconditionally, so the second run aborted on the first insert.
That is why `schools` has exactly 1 row and why `DatabaseSeeder`'s other 40 `create()` calls never
duplicated anything — nobody ever got past line one. A latent bug rather than the cause of the mess, but it
made the database un-reseedable and would have bitten on any new environment.

**Fixed.** All 25 seeders are now keyed on natural keys and can be run repeatedly, covered by
`tests/Feature/SeederIdempotencyTest.php`, which runs each one twice and fails if any table grows. What was
wrong, beyond the school itself:

| Seeder | Problem | Fix |
|---|---|---|
| `DatabaseSeeder` | 41 unconditional `create()`; `attach()` on class subjects | keyed on code / email / admission no / invoice no; `syncWithoutDetaching` |
| `ModulesSuiteSeeder` | 31 raw `insert()` / `insertGetId()` | `onceId()` / `onceEach()` keyed per table |
| `ManagementSeeder` | 18 raw inserts across 12 tables | same |
| `HumanResourceSeeder` | `firstOrCreate(['date' => '2026-11-05'])` never matched | bind a Carbon instance — see below |
| `QrCodeAttendanceSeeder` | same date-cast mismatch | same |
| `AssessmentSeeder`, `ComplianceSeeder`, `SurveySeeder` | bulk demo records with no natural key | guard: skip when already present |

The date-cast mismatch is worth knowing about, because it will bite anywhere else the pattern appears: a
model with `'date' => 'date'` in `$casts` **stores** `2026-11-05 00:00:00`, but
`firstOrCreate(['date' => now()->toDateString()])` **queries** `where date = '2026-11-05'`. The strings do
not match, so the lookup fails and a duplicate is inserted every single time. Binding the Carbon instance
(`now()->startOfDay()`) makes the query use the same format the cast writes.

`DatabaseSeeder` also now clears `is_current` on every other session before marking its own, so seeding can
no longer produce the two-current-sessions state described next.

### 2.3 Two live bugs the duplication has already caused

This is not cosmetic. The duplication is breaking the application right now:

**Two sessions are both marked `is_current = 1`** — ids 1 (`2026-2027`) and 2 (`2026-2027 (26-27)`).
`AcademicSession::currentId()` is written defensively (`where('is_current', true)->orderBy('id')`), so it
always returns **1** rather than flip-flopping. But that means everything priced in session 2 is invisible
wherever the app filters by the current session:

| | session 1 | session 2 |
|---|---|---|
| `fee_groups` | 11 | 4 |
| `fee_masters` | 32 | 8 |
| `student_fee_allocations` | **285** | **262** |

**262 of 547 fee items — nearly half — sit in a session the app never selects.** On Collect Fees, switching
the scope to "This session" hides them. There is already an `AcademicSession::extraCurrent()` helper that
exists purely to detect this state, so the team has met it before.

**`sections`: class_id 1 has 54 sections.** Every other class has 2. Class 1 ("Nursery") collected a new
Section A and Section B on each seed run. There is already a `php artisan dedupe:classes` command, which
confirms the same thing happened to classes and was patched once by hand.

---

## 3. Problem C — why "delete the students" does not work

The intuitive plan is `DELETE FROM students` and let the database cascade. Measured against the schema, that
cleans up far less than it appears to:

- **190 foreign keys across 255 tables; 157 are `ON DELETE CASCADE`.** Good, where they exist.
- **135 of 255 tables declare no foreign key at all.** Their `student_id`, `staff_id`, `school_id` are plain
  integer columns.
- The file's `PRAGMA foreign_keys` default is **0**. Laravel turns it on per connection, so cascades work
  through the app — but not for a `sqlite3` session or a raw script, which is how a cleanup is usually run.

Only **17 tables** cascade from `students`. These do **not**:

| Column | Tables with it but no FK | Rows that would be orphaned |
|---|---|---|
| `student_id` | 18 | **2,831** — `ptm_attendances` (1,917), `fee_ledger_entries` (557), `survey_responses` (64), `uploaded_marksheets` (57), `osm_papers` (50), `ptm_followups` (47), `cocurricular_grades` (32), `alumni` (23), … |
| `staff_id` | 11 | 238 — `study_materials` (38), `study_classworks` (38), `study_homeworks` (37), `canteen_counters` (29), `lesson_plans` (22), … |
| `user_id` | 10 | 1,335 — `fee_ledger_entries` (557), `audit_logs` (478), `lead_followups` (184), … |
| `school_id` | 56 | 3,770 — `ptm_attendances` (1,917), `class_subjects` (206), `osm_questions` (107), `leads` (74), … |
| `guardian_id` | 1 | 1,917 — `ptm_attendances` |

So a student-led delete leaves `ptm_attendances` — the single largest table in the database at 1,917 rows —
completely untouched, pointing at students, guardians and a school that no longer exist. **Deleting by
entity cannot be made safe here without first adding the missing constraints.** That is what decides §4.

---

## 4. The two routes

### Route 1 — rebuild (recommended)

```bash
php artisan migrate:fresh          # drops all 255 tables, re-runs the 63 migrations
php artisan db:seed --class=ProductionBaselineSeeder    # to be written (§5.2)
```

**Why this is the right answer here:** there is no real data to preserve (§1.1), so the only thing a
selective delete buys is keeping the demo school's config — which is itself duplicated 50× and would have to
be deduplicated anyway. `migrate:fresh` is the only route that *provably* leaves zero orphans, because it
drops the tables rather than trying to out-reason 135 missing foreign keys. It also clears problem B
completely and for free.

**What it costs:** the login (`admin@yugschool.com` / `password`) and the school's setup have to be recreated
by the baseline seeder. Nothing else.

### Route 2 — selective truncation

Keep the schema and the demo school's identity, empty the operational tables, deduplicate the reference
tables. Appropriate **only** if you want to keep clicking around a configured-but-empty system.

It needs a truncation list that covers all 194 operational tables in dependency order, and it still leaves
you deduplicating 16 reference tables by hand. It is strictly more work and strictly less certain than
Route 1. §5.4 specifies it for completeness.

### What to do about Problem B either way

**The seeders must be made idempotent regardless of the route you pick**, or the duplication comes straight
back the next time anyone runs `db:seed`. This is the one piece of work that is not optional. See §5.1.

---

## 5. The plan

### Phase 0 — Back up, and confirm the premise (do this first, always)

```bash
cp database/database.sqlite "database/backup-$(date +%Y%m%d-%H%M%S).sqlite"
```

The whole database is a single 3.4 MB file, so the backup is a file copy and the restore is a file copy
back. Nothing in this plan is irreversible as long as this file exists.

`database/.gitignore` line 1 is `*.sqlite*`, so both the database and the backup are already outside version
control — which means **the backup is yours to keep safe; git will not do it for you.** Put the copy
somewhere outside the repo before Phase 2.

Then confirm, explicitly, that **no row in this database matters**. Everything in §1 says so, but it is the
user's call, not the plan's. The three receipts from 11-11 are the only rows a person entered recently; if
any of them represent money a parent actually handed over, stop and say so.

Also note the uploaded files, which no database operation will touch:

```
public/uploads/students/student_1794382349_gtjsEgKY.png
public/uploads/notices/1794238208_67e15d4a-4e1a-43b1-8839-652b65645c4a.jfif
```
Two files, 121 KB. Delete them with the data they belong to, or they become orphans on disk.

### Phase 1 — Make seeding and the app duplicate-proof

1. ~~Replace `insert` / `create` with natural-key upserts in every seeder.~~ **Done, 2026-11-11.** All 25
   seeders are re-runnable; `tests/Feature/SeederIdempotencyTest.php` runs each one twice and fails if any
   table grows. Details in §2.2. This fixed the crash on re-seeding, and it stops seeding from ever being
   the cause — but note it does **not** remove the existing duplicate rows, and it was never what created
   them (§2.1).
2. ~~Add the unique indexes that would have made this impossible.~~ **Done, 2026-11-11.** A unique index on
   all 16 reference tables, via
   `database/migrations/2026_11_26_000000_add_reference_data_unique_indexes.php`. Because an index cannot be
   added over existing duplicates, the migration first runs `App\Services\ReferenceDataDeduplicator`, which
   repoints references and refuses to delete a row anything still points at. Preview it with:

   ```bash
   php artisan data:dedupe-reference --dry-run
   ```

   On this database that reports **778 rows** to remove across 15 tables. A trial run on a copy collapsed
   `subjects` 76 → 21, `academic_sessions` 60 → 5, `student_houses` 63 → 5, `sections` 83 → 34, with
   **no new orphans** (verified by diffing every `*_id` column in all 255 tables before and against after)
   and the fee data untouched — 547 allocations, 32 payments, all 206 `class_subjects` rows repointed rather
   than orphaned.

   `fee_types` turned out to have **no** duplicates: 50 rows, 50 distinct `(fee_group_id, name)`. The ×8 in
   the table above counted the same name across different groups, which is legitimate. It still gets an
   index.

   Validation is in place too: `Rule::unique` on the student-house, student-category and time-slot forms, and
   a `QueryException` handler that turns any unique violation into a validation error rather than a 500 — the
   11 controllers that manage reference data do not all validate uniqueness, and this covers the ones that
   do not. `classes` and `fee_heads` already have one
   and are the only clean tables, which is the argument. Candidates:
   `academic_sessions(school_id, name)`, `sections(class_id, name)`, `subjects(school_id, code)`,
   `grades(school_id, name)`, `exam_types(school_id, name)`, `designations(school_id, name)`,
   `departments(school_id, name)`, `leave_types(school_id, name)`, `student_categories(school_id, name)`,
   `student_houses(school_id, name)`, `lead_stages(school_id, name)`, `lead_sources(school_id, name)`,
   `time_slots(school_id, label)`, `bank_accounts(school_id, account_number)`.
   Add these **after** the data is clean, or the migration will fail on the existing duplicates — which is
   a reason to do Route 1 first and add the indexes to the clean schema.
3. ~~Add a partial unique index or a model guard so **only one session can be `is_current`**.~~
   **Done, 2026-11-11** — and this turned up the root cause.

   `is_current` was declared `->default(true)`, so **every academic session ever created was born current.**
   That is where the two-current-sessions state came from, and any new session added through the app would
   have joined it. The partial unique index
   (`academic_sessions_one_current_unique ON academic_sessions (school_id) WHERE is_current = 1`) caught it
   immediately: with the index in place, `AcademicSeeder` could no longer run at all.

   Fixed in three places: the column default is now `false`, the model defaults `is_current` to `false` (and
   casts it to boolean) because SQLite cannot alter a column default without rebuilding the table, and
   `AcademicSession::makeCurrent()` is now the one way to switch — it clears the flag on every other session
   for that school first. `AcademicsController` and both seeders go through it.

   The migration also leaves exactly one session current before adding the index, choosing the lowest id —
   the same session `currentId()` already picked, so nothing changes about which one the app considers
   current. On this database that means **the 262 fee items priced in session 2 stay where they are**;
   making them visible is a separate decision, not something a constraint should do silently.
4. Decide what to do about the smoke-test scripts in the project root (`test_*.py`, 18 of them, with copies
   in `scratch/`). They are what filled these tables (§2.1): each run POSTs a create form and never cleans
   up. Either have them delete what they create, give them names they can safely re-use, or point them at a
   throwaway database. Leaving them as they are means the duplicates come back after any cleanup.

### Phase 2 — Rebuild (Route 1)

```bash
php artisan migrate:fresh
```

Expect this to work: `migrate:fresh` drops tables outright, so the SQLite `down()` limitations noted in the
fee migrations (`bundled SQLite cannot DROP COLUMN`) do not apply.

### Phase 3 — Write `ProductionBaselineSeeder` (Route 1)

This does not exist yet, and it is the real deliverable of the cleanup. Today's seeders cannot be reused as
a baseline because **they mix reference data with demo transactions** — `ModulesSuiteSeeder` creates
`book_categories` and `library_books` (fine) in the same breath as `book_issues` (demo). Re-running them to
"restore config" would re-import the dummy data.

The baseline seeder should create **only** what a real school cannot start without, and nothing a real
school would want to enter itself:

| Include | Leave out |
|---|---|
| 1 school record (real name, code, currency) | branches, unless the school has them |
| 1 academic session, `is_current = true` | the other 4 |
| 1 admin user with a **changed** password | the teacher / accountant / superadmin demo logins |
| classes and sections the school actually has | 54 duplicate sections |
| grade scale, exam types, leave types, designations, departments | staff, payslips, loans |
| fee heads, income heads, expense heads | fee groups, masters, allocations, receipts |
| student categories, houses, lead sources, lead stages | students, guardians, leads, enquiries |
| `fee_receipt_sequences` starting at 0 | the 32 demo receipts |
| ID-card / certificate templates (1 each, not 49) | gallery, notices, events, gate passes |

Keep the existing seeders as `database/seeders/demo/` for development, and make it obvious which is which —
a `--demo` flag or a separate `DemoDataSeeder` entry point. The reason the database ended up like this is
that there was only ever one seeding path.

### Phase 4 — Set the receipt counter and the school's identity

- `config('fees.receipt_prefix')` is `YIS` from `FEE_RECEIPT_PREFIX`. Set it to the real school's prefix
  **before** the first real receipt, because changing it later splits the sequence.
- `fee_receipt_sequences` must start clean so numbering begins at 1. It currently holds one row,
  `key = 'YIS-2026'`, `last_number = 6` — the six receipts the new generator has issued, the last at
  13:24 on 11-11.
- `config('fees.challan_bank')` and `config('fees.upi.vpa')` are deliberately empty and must be filled with
  the school's real account, or challans and the Scan-&-Pay QR stay hidden.
- Note the fake bank defaults still sitting in the schema: `fee_challans.bank_name DEFAULT 'HDFC Bank'`,
  `account_no DEFAULT '50200088991122'` (also raised as D7 in
  [COLLECT_FEES_MATH_UPGRADE_PLAN.md](COLLECT_FEES_MATH_UPGRADE_PLAN.md)). Drop those defaults in Phase 1's
  migration so no challan can ever print a made-up account.

### Phase 5 — Route 2, if you choose it instead

Build `php artisan data:purge-demo {--dry-run} {--force}` rather than running SQL by hand, so it is
reviewable, repeatable and refuses to run outside `local`.

1. **Guard**: abort unless `app()->environment('local')` or `--force`, and require an interactive
   confirmation naming the row count to be deleted.
2. **Order**: wrap in a transaction, `PRAGMA foreign_keys = OFF`, delete children before parents, then
   `PRAGMA foreign_keys = ON` and run an integrity check. With 135 tables lacking FKs the order matters less
   than completeness — the list must name all 194 operational tables, not a representative sample.
3. **Groups** (all 254 tables are accounted for — this classification is the checklist):
   - **framework (4), keep**: `migrations`, `failed_jobs`, `password_resets`, `personal_access_tokens`
   - **tenant (4), keep 1 row each**: `schools`, `branches`, `users`, `academic_sessions`
   - **reference (43), keep but deduplicate**: `classes`, `sections`, `subjects`, `class_subjects`, `grades`,
     `exam_types`, `time_slots`, `designations`, `departments`, `leave_types`, `student_categories`,
     `student_houses`, `lead_sources`, `lead_stages`, `fee_heads`, `fee_types`, `income_heads`,
     `expense_heads`, `bank_accounts`, `book_categories`, `inventory_categories`, `asset_categories`,
     `canteen_categories`, `course_categories`, `kb_categories`, `question_topics`, `hostel_room_types`,
     `salary_templates`, `id_card_templates`, `certificate_templates`, `broadcast_templates`,
     `lab_profiles`, `department_heads`, `school_compliance_profiles`, `transport_fee_settings`,
     and the `*_settings` singletons
   - **people (9), empty**: `students`, `guardians`, `student_enrollments`, `student_documents`,
     `student_exits`, `staff`, `campus_workers`, `alumni`, `alumni_members`
   - **operational (194), empty**: everything else — the full list is in §6
4. **Reset** `AUTOINCREMENT` counters (`DELETE FROM sqlite_sequence WHERE name IN (…)`) so the first real
   student is id 1 and the first receipt is number 1.
5. **Deduplicate** the 16 reference tables of §2: keep `MIN(id)` per natural key, repoint children to the
   kept id, delete the rest. `sections` and `academic_sessions` need care because `student_enrollments`,
   `fee_groups` and `fee_masters` point at them — but in Route 2 those tables are already empty by step 3,
   which is the one way Route 2 is easier than it looks.
6. **Fix** the two-current-sessions state as part of the same command.

### Phase 6 — Verify

Run all of these and expect them clean:

```bash
php artisan fees:reconcile          # must report 0 problems, not the 19 it reports today
php artisan test                    # the suite uses :memory:, so it is unaffected either way
```

Plus a check that nothing points at a row that no longer exists. A `data:check-orphans` command is worth
writing alongside `data:purge-demo`, because §3 shows the database cannot answer this question itself:
for each of the 56 `school_id`, 18 `student_id`, 11 `staff_id`, 10 `user_id` and 1 `guardian_id` columns
with no foreign key, assert every non-null value resolves. That command keeps earning its place long after
this cleanup.

Also confirm by hand:
- exactly one `academic_sessions` row with `is_current = 1`
- `sections` has 2 per class, not 54 on one
- `SELECT COUNT(*) FROM fee_payments` is 0, and `fee_receipt_sequences.last_number` is 0
- the admin password is no longer `password`
- `public/uploads/` holds no file belonging to a deleted record

---

## 6. The 194 operational tables (the Route 2 checklist)

`admission_enquiries`, `ai_chat_conversations`, `alumni_event_rsvps`, `alumni_events`,
`assessment_occurrences`, `assessment_student_marks`, `asset_assignments`, `asset_audit_items`,
`asset_audits`, `asset_depreciations`, `asset_disposals`, `asset_items`, `asset_maintenance_logs`,
`asset_maintenance_schedules`, `asset_movements`, `attendances`, `audit_logs`,
`biometric_device_commands`, `biometric_devices`, `biometric_logs`, `biometric_monitoring_logs`,
`biometric_system_logs`, `book_issues`, `broadcast_messages`, `buildings`, `canteen_counters`,
`canteen_order_items`, `canteen_orders`, `canteen_outlets`, `canteen_products`, `canteen_refunds`,
`canteen_settlements`, `canteen_shifts`, `canteen_stock_levels`, `canteen_stock_movements`,
`canteen_topups`, `canteen_transactions`, `canteen_wallets`, `cashier_shifts`, `cbc_assessments`,
`cbc_competencies`, `cbc_outcomes`, `cbc_pathways`, `cbc_strands`, `cbc_student_evaluations`,
`cbc_tracks`, `cctv_cameras`, `classroom_assessments`, `classroom_rooms`, `cocurricular_grades`,
`comms_transactions`, `comms_wallets`, `complaints`, `compliance_calendar_events`,
`compliance_documents`, `compliance_inspection_items`, `compliance_items`, `compliance_packs`,
`compliance_validation_findings`, `course_certificates`, `course_coupons`, `course_discussions`,
`course_enrolments`, `course_lesson_progress`, `course_lessons`, `course_orders`, `course_quizzes`,
`course_sections`, `courses`, `engagement_designs`, `engagement_dispatches`, `engagement_festivals`,
`events`, `exam_marks`, `exam_schedules`, `exams`, `expenses`, `fee_amount_revisions`,
`fee_bank_deposits`, `fee_carry_forwards`, `fee_challans`, `fee_concession_requests`,
`fee_credit_entries`, `fee_discounts`, `fee_due_slips`, `fee_fine_rules`, `fee_fine_waivers`,
`fee_groups`, `fee_import_results`, `fee_imports`, `fee_ledger_entries`, `fee_masters`,
`fee_payment_items`, `fee_payment_splits`, `fee_payments`, `fee_receipt_deliveries`,
`fee_receipt_sequences`, `fee_refunds`, `fee_reminders`, `fee_review_marks`, `fee_shift_adjustments`,
`fee_writeoffs`, `feedback_triage_items`, `gallery_albums`, `gallery_photos`, `gate_passes`,
`gateway_events`, `hostel_allocations`, `hostel_blocks`, `hostel_rooms`, `hostels`, `hpc_activities`,
`hpc_activity_marks`, `hpc_cards`, `hpc_framework_classes`, `hpc_frameworks`, `incomes`,
`inventory_goods_receipt_items`, `inventory_goods_receipts`, `inventory_issued_items`,
`inventory_items`, `inventory_purchase_order_items`, `inventory_purchase_orders`,
`inventory_sale_items`, `inventory_sales`, `inventory_stock_logs`, `inventory_supplier_payments`,
`inventory_suppliers`, `kb_articles`, `lab_batch_students`, `lab_batches`, `lab_incidents`,
`lab_issues`, `lab_items`, `lab_records`, `lab_sessions`, `lead_followups`, `leads`,
`lesson_plan_topics`, `lesson_plans`, `library_books`, `live_class_sessions`, `notices`,
`online_courses`, `online_exam_attempts`, `online_exam_questions`, `online_exams`, `online_payments`,
`online_questions`, `osm_annotations`, `osm_paper_scores`, `osm_papers`, `osm_session_evaluators`,
`osm_sessions`, `payrolls`, `postal_records`, `ptm_attendances`, `ptm_followups`, `ptm_meetings`,
`qr_attendance_scans`, `qr_scan_audits`, `room_bookings`, `room_label_matches`, `room_maintenances`,
`room_temporary_allocations`, `school_assets`, `staff_attendances`, `staff_leaves`, `staff_loans`,
`staff_payslips`, `staff_salaries`, `student_behavior_records`, `student_exam_remarks`,
`student_fee_allocations`, `study_classworks`, `study_homework_submissions`, `study_homeworks`,
`study_materials`, `study_syllabuses`, `survey_answers`, `survey_questions`, `survey_responses`,
`surveys`, `timetables`, `transport_boarding_logs`, `transport_drivers`, `transport_route_schedules`,
`transport_route_stops`, `transport_routes`, `transport_student_assignments`, `transport_vehicles`,
`uploaded_marksheets`, `visitors`

Note that some of these hold what a school would call configuration — `inventory_items`,
`canteen_products`, `library_books`, `transport_routes`, `hostels`, `courses`, `kb_articles`,
`broadcast_templates`. They are listed as operational because **the seeded rows are demo content**
(H.C. Verma's *Concepts of Physics*, *To Kill a Mockingbird*), not because the table is transactional. A real
school re-enters its own. Decide these case by case if you take Route 2; Route 1 makes the question go away.

---

## 7. Recommendation

**Route 1, in this order:** back up the file (Phase 0) → make the seeders idempotent and add the unique
indexes and the single-current-session guard (Phase 1) → `migrate:fresh` (Phase 2) → write
`ProductionBaselineSeeder` with the demo seeders moved aside (Phase 3) → set the receipt prefix, bank and UPI
details (Phase 4) → verify (Phase 6).

Doing Phase 1 **before** Phase 2 matters: the unique indexes cannot be added to the current database because
the duplicates are already there, and `migrate:fresh` is the moment they become addable.

The single most valuable artifact to come out of this is `ProductionBaselineSeeder` plus the demo/production
split. The database got into this state because there was only ever one seeding path, and no amount of
deleting fixes that.

---

## 8. Decisions needed

1. **Is any row in this database real?** Everything in §1 says no. The three receipts of 2026-11-11
   (₹19,000, ₹19,000, ₹84,000) are the only rows entered by a person in the last two days — confirm they are
   test clicks and not a parent's money.
2. **Route 1 or Route 2?** Route 1 is recommended and is the only one that provably leaves no orphans.
   Route 2 only makes sense if you want to keep a configured, empty demo school to click around in.
3. **Which school is this becoming?** The baseline seeder needs the real name, code, currency, academic
   session dates, class list and receipt prefix. Without them Phase 3 can only produce a placeholder.
4. **Keep the demo seeders at all?** Recommend yes, moved to `database/seeders/demo/` behind an explicit
   entry point, because they are genuinely useful for development — once they can no longer be run by
   accident, and can no longer duplicate.
5. **Where does the backup live?** `database/database.sqlite` is the entire system, and it is git-ignored,
   so nothing is keeping a copy but you. Decide where the pre-cleanup copy goes before Phase 2 runs.
