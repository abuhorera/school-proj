# Database Wiring Audit — which modules are real and which are facades

_Audit date: 2026-12-02. Driven from `config/modules.php` (all 40 modules: 21 management + 19
modules/facilities)._

> ### Changes made since the audit — 2026-12-02
>
> The audit itself changed nothing. Priority 5 (the broken routes) has since been actioned; everything
> else below is as found. Four edits:
>
> | File | Change |
> |---|---|
> | `routes/web.php:561` | `GET /school/surveys` → `SurveyController@index` (was `ModulesController@surveys`, which does not exist — a real 500) |
> | `routes/web.php:560`, `:735` | `GET /school/osm` → `OsmController@dashboard`, and the duplicate closure that had been silently replacing it removed |
> | `resources/views/management/attendance_devices.blade.php:49` | `route('biometric.create')` → `route('biometric.devices.create')` |
> | `resources/views/management/hpc_cbc.blade.php:91` | `route('cbc.competencies.create')` → `route('cbc.competencies')` |
>
> Guarded by `tests/Feature/RoutesResolveTest.php` (3 tests, added with the fix).
>
> **One finding in the first draft was wrong and §2a is corrected:** `/school/osm` was described as a hard
> 500 alongside `/school/surveys`. It was not. A duplicate route registration had replaced it, so the URL
> always worked and the dead reference to a non-existent method was unreachable. Only `/school/surveys`
> actually threw. `cbc` and `surveys` are therefore now `fully wired` and the tally is 13 / 22 / 4 / 1.

## How this was measured

- **Tables**: `database/migrations/*` and `app/Models/*`, cross-checked against the live schema
  (`database/database.sqlite`, 255 tables). A table "has no model" means no class in `app/Models`
  resolves to it, by `protected $table` or by Eloquent's naming convention.
- **Reads**: every controller method behind a `GET` route was read. Literal arrays in controllers and
  in Blade `@php` blocks were found by grep and then confirmed by eye.
- **Writes**: every `<form>` in `resources/views` (662 of them) was parsed, its `action` resolved against
  the 1,073 registered routes, and its method checked against the verbs that route accepts. Forms with an
  empty `action` were traced to the JavaScript that sets it (`resources/views/**`, `public/js/**`); where
  no code sets it, that is reported. Every write route's target method was then checked for a persistence
  call, and the ones that had none were read individually.
- **Route names used in views** were diffed against the route table; 947 are used and 4 did not exist (two of those have since been fixed — see the note above).

Two things the project already knows are encoded in tests and were used to calibrate: `tests/Feature/
NoFabricatedFiguresTest.php` (exam remarks, report card, broadcast costing, help-centre answers) and
`tests/Feature/ModuleDashboardsRenderTest.php` (22 dashboards must render on an empty database and must
not print specific literals). **Both of those tests pass, and the fabrications below are the ones they do
not cover** — mostly because they live on screens other than the 22 dashboards, or inside print views.

### What "fully wired" looks like here

`fees`, `canteen` and `exams` are the calibration points: a dedicated migration per suite, Eloquent models
with relations, service classes for the money paths (`app/Services/`), 30+ write routes each, and feature
tests. `accounts` is the same shape one size down. Measured against those, 11 of the 40 modules are clean.

---

## 1. Summary — all 40 modules

### Management (21)

| # | Module | Tables / models | Verdict |
|---|---|---|---|
| 1 | `fees` Finance & Fees | 40+ `fee_*` tables, full models, services | **partially wired** — one dead UI control |
| 2 | `accounts` Accounts & Ledger | `incomes`, `expenses`, `*_heads`, `bank_accounts` + models | **fully wired** |
| 3 | `students` Student Information | `students`, `guardians`, `student_*` + models | **partially wired** |
| 4 | `academics` Academics & Timetable | `classes`, `sections`, `subjects`, `timetables`, `time_slots`, `attendances` + models | **fully wired** |
| 5 | `website` School Website | `site_contents` + `SiteContent`, `SiteSchema`, `SiteContentEditor` | **fully wired** |
| 6 | `front_office` Front Office | `visitors`, `postal_records`, `complaints`, `gate_passes`, `campus_workers`, `admission_enquiries` + models | **fully wired** |
| 7 | `leads` Lead Management | `leads`, `lead_followups`, `lead_stages`, `lead_sources` + models | **fully wired** |
| 8 | `exams` Offline Examinations | `exams`, `exam_schedules`, `exam_marks`, `student_exam_remarks`, `cocurricular_*`, `uploaded_marksheets` + models | **fully wired** |
| 9 | `cbc` CBC Academics | `cbc_*` (9 tables) + models | **fully wired** — but see §9: the "fully wired" verdict missed that the module fabricated its content. Rebuilt 2026-12-02. |
| 10 | `online_exams` Online Examinations | `online_exams`, `online_exam_questions`, `online_exam_attempts`, `online_questions` + models | **partially wired** |
| 11 | `hr` Human Resource | `staff`, `staff_salaries`, `staff_payslips`, `staff_leaves`, `staff_loans`, `payrolls` + models | **partially wired** |
| 12 | `ptm` PTM Meetings | `ptm_meetings`, `ptm_attendances`, `ptm_followups` + models | **fully wired** |
| 13 | `lesson_planner` Lesson Planner | `lesson_plans`, `lesson_plan_topics`, `lesson_planner_settings` + models | **fully wired** |
| 14 | `osm` On-screen Marking | `osm_sessions`, `osm_papers`, `osm_questions`, `osm_paper_scores`, `osm_annotations`, `osm_session_evaluators` + models | **partially wired** |
| 15 | `qr_attendance` QR Code Attendance | `qr_attendance_scans`, `qr_attendance_settings`, `qr_scan_audits` + models | **fully wired** |
| 16 | `biometric` Biometric Devices | `biometric_devices`, `biometric_logs`, `biometric_device_commands`, `biometric_*_logs` + models | **partially wired** |
| 17 | `assessment` Assessment | `classroom_assessments`, `assessment_occurrences`, `assessment_student_marks` + models | **fully wired** |
| 18 | `surveys` Surveys & Feedback | `surveys`, `survey_questions`, `survey_responses`, `survey_answers`, `feedback_triage_items` + models | **fully wired** (was partially; its one defect was fixed 2026-12-02) |
| 19 | `compliance` Compliance & Governance | `compliance_documents`, `compliance_inspection_items`, `compliance_validation_findings`, `compliance_packs`, `privacy_*` + models; plus seeded-only `compliance_items` (no model) | **partially wired** |
| 20 | `hpc` Holistic Progress Card | `hpc_frameworks`, `hpc_cards`, `hpc_activities`, `hpc_activity_marks`, `hpc_card_settings` + models | **partially wired** |
| 21 | `classrooms` Classrooms & Buildings | `buildings`, `classroom_rooms`, `room_bookings`, `room_maintenances`, `room_label_matches`, `room_temporary_allocations` + models | **partially wired** |

### Modules & Facilities (19)

| # | Module | Tables / models | Verdict |
|---|---|---|---|
| 22 | `live_classes` Live Classes | `live_class_sessions` — **no model**, raw `DB::table` | **partially wired** |
| 23 | `apps_center` Apps Center | **no table at all** | **shell** |
| 24 | `study_center` Study Center | `study_classworks`, `study_syllabuses`, `study_materials`, `study_homeworks`, `study_homework_submissions` + models | **partially wired** |
| 25 | `certificates` Certificates | `certificate_templates` — **no model**, seeded only | **read-only mock** |
| 26 | `id_cards` ID Cards | `id_card_templates` — **no model**, raw `DB::table` (but full CRUD) | **wired** — rebuilt 2026-12-02; see §26 for what the cards invented and the print-layout defects |
| 27 | `communicate` Communicate | `notices`, `events`, `broadcast_messages`, `broadcast_templates`, `gallery_*`, `comms_wallets`, `comms_transactions` + models | **partially wired** |
| 28 | `library` Library | `library_books`, `book_categories`, `book_issues` — **no models**, seeded only, **no write route** | **read-only mock** |
| 29 | `inventory` Inventory & Store | `inventory_*` (13 tables) + models | **partially wired** |
| 30 | `transport` Transport | `transport_*` (8 tables) + models | **partially wired** |
| 31 | `hostel` Hostel | `hostels`, `hostel_rooms`, `hostel_room_types`, `hostel_allocations` + models | **fully wired** |
| 32 | `help_center` Help Center | `kb_categories`, `kb_articles`, `ai_chat_conversations` + models; **no ticket table** | **partially wired** |
| 33 | `assets` Asset Management | `asset_categories`, `asset_assignments`, `asset_audits`, `asset_movements`, `asset_maintenance_*`, `asset_disposals`, `school_assets` + models; plus seeded-only `asset_items` (no model) | **partially wired** |
| 34 | `engagement` Engagement | `engagement_designs`, `engagement_festivals`, `engagement_dispatches`, `engagement_settings` + models | **partially wired** |
| 35 | `cctv` CCTV | `cctv_cameras` — **no model**, seeded only, **no write route** | **read-only mock** |
| 36 | `alumni` Alumni | `alumni`, `alumni_events`, `alumni_event_rsvps`, `alumni_settings` + models; plus seeded-only `alumni_members` (no model) | **partially wired** |
| 37 | `labs` Labs | `lab_profiles`, `lab_items`, `lab_batches`, `lab_sessions`, `lab_incidents`, `lab_issues` + models; plus seeded-only `lab_records` (no model) | **partially wired** |
| 38 | `canteen` Canteen | `canteen_*` (15 tables) + models + services | **partially wired** |
| 39 | `courses` Online Courses | `courses`, `course_*` (12 tables) + models; plus seeded-only `online_courses` (no model) | **partially wired** |
| 40 | `reports` Reports & Analytics | **no table, no query** | **read-only mock** |

**Tally:** 13 fully wired · 22 partially wired · 4 read-only mocks · 1 shell.

_As first written this was 11 / 24 / 4 / 1. `cbc` and `surveys` moved to fully wired on 2026-12-02 when
the broken route and broken link that were their only findings were fixed; nothing else about them
changed. Each still has an unreachable orphan facade view listed in §2b, which affects no behaviour._

---

## 2. The structural finding: a legacy facade layer under `ModulesController`

`database/migrations/2026_11_05_124317_create_comprehensive_modules_suite_tables.php` created a first pass
at 26 tables for the "19 modules & facilities" screens. Later, nine dedicated suite migrations
(`2026_11_06_*`) created the **real** tables for inventory, transport, hostel, help center, assets,
engagement, alumni, labs, canteen and courses, with models, controllers and CRUD.

The first pass was never removed. `app/Http/Controllers/ModulesController.php` (1,170 lines) still serves
screens off those legacy tables, and those screens are still linked from the sidebar
(`resources/views/layouts/app.blade.php`). The result is that **ten modules have two front doors**: a real
one and a facade. The facade reads the legacy table, has no model, and its "Save" buttons do nothing.

Legacy tables still read by `ModulesController`, with their only writer:

| Table | Model | Written by | Read by |
|---|---|---|---|
| `library_books`, `book_categories`, `book_issues` | none | `ModulesSuiteSeeder` only | `ModulesController@library:980` |
| `cctv_cameras` | none | `ModulesSuiteSeeder:232` only | `ModulesController@cctv:1087` |
| `certificate_templates` | none | `ModulesSuiteSeeder:344` only | `ModulesController@certificates:466` |
| `alumni_members` | none | `ModulesSuiteSeeder:240` only | `ModulesController@alumni:1099` |
| `asset_items` | none | `ModulesSuiteSeeder:310` only | `ModulesController@assets:1059` |
| `online_courses` | none | `ModulesSuiteSeeder:304` only | `ModulesController@courses:1153` (unrouted) |
| `lab_records` | none | `ModulesSuiteSeeder` only | `ModulesController@labs:1112` (unrouted) |
| `live_class_sessions` | none | `ModulesController@storeLiveClass:45` + seeder | `ModulesController@liveClasses:32` |
| `compliance_items` | none | `ManagementSeeder:306` only | `ManagementController@compliance:108` |
| `id_card_templates` | none | `ModulesController@storeIdCardTemplate:911` | `ModulesController@idCards:488` |

### 2a. Two routes naming methods that do not exist — one of them reachable

> **Corrected 2026-12-02, and both are now fixed.** The first draft of this section called both of
> these hard 500s. Only `/school/surveys` was. See the note at the end for what was actually true.

`ModulesController` has no `surveys` or `osmConsole` method, but both were still routed:

- `routes/web.php:561` — `GET /school/surveys` → `ModulesController@surveys` (**method does not exist**),
  named `surveys.index`. **This one really did throw.** Nothing in the views links to it, and the real
  survey module lives under the singular `/school/survey` (`survey.index`), so it was a dead URL that
  500'd if typed. **Now points at `SurveyController@index`.**
- `routes/web.php:560` — `GET /school/osm` → `ModulesController@osmConsole` (**method does not exist**),
  named `osm.index`. **This one never threw**, and the reason is worth keeping: `routes/web.php:735`
  registered `GET /school/osm` a second time, as an unnamed closure redirecting to `osm.dashboard`.
  Laravel keys its route collection on method + URI and the later registration wins outright, so the
  closure replaced this route **and its name** — `Route::has('osm.index')` was false, and the broken
  action never reached the collection at all. It was dead code hidden by a duplicate, not a fault.
  **Now a single declaration, pointing at `OsmController@dashboard`; the duplicate closure is gone.**

Their orphan views still exist: `resources/views/modules/osm_console.blade.php` and
`resources/views/modules/surveys.blade.php` (§2b).

**Why the osm case is the interesting one.** A route that loses this race is absent from the route
collection, so it cannot be found by inspecting routes at runtime — `php artisan route:list` does not show
it, and neither does the `test_every_route_resolves_to_a_real_controller_method` guard added in
`tests/Feature/RoutesResolveTest.php`. It is only visible by reading the routes file. Catching it
automatically needs the `->name()` declarations in `routes/web.php` parsed and checked against
`Route::has()`, which means resolving group `->name()` prefixes — attempted and abandoned as too noisy to
be worth it. **Duplicate method+URI registrations remain an unguarded blind spot**; `grep -n "Route::get('/'" routes/web.php`
against the alias block at `routes/web.php:562–568` is the manual check. One related duplicate is still
there and benign: `management.devices` is declared on both `/school/management/attendance-devices` and
`/school/devices`, two different URIs sharing one name, so the name resolves to the second.

### 2b. Nine orphaned facade views

Never rendered by any controller, so unreachable, but still in the tree. Each is a small facade whose
primary button is `onclick="alert(...)"`:

| View | Dead button |
|---|---|
| `resources/views/modules/assessments.blade.php:13` | `alert('Create assessment')` |
| `resources/views/modules/enter_marks.blade.php:13` | `alert('Marks successfully saved!')` |
| `resources/views/modules/exam_types.blade.php:13` | `alert('Add exam type')` |
| `resources/views/modules/leads.blade.php:13` | `alert('Add enquiry modal')` |
| `resources/views/modules/online_exams.blade.php:13` | `alert('Create online quiz')` |
| `resources/views/modules/osm_console.blade.php:26` | `alert('Starting evaluation session')` |
| `resources/views/modules/surveys.blade.php:13` | `alert('Create survey')` |
| `resources/views/modules/admit_cards.blade.php` | — |

Plus five more whose `ModulesController` method exists but is no longer routed (`routes/web.php:1056,
1057, 1062, 1063, 1064` now point at the real controllers or redirect): `modules/hostel.blade.php`,
`modules/help_center.blade.php`, `modules/labs.blade.php`, `modules/canteen.blade.php`,
`modules/courses.blade.php`.

---

## 3. Per-module findings

Only modules that are **not** `fully wired` get a section.

### 1. `fees` — Finance & Fees · partially wired

The module itself is the most real thing in the codebase: `fee_*` tables with their own migrations, models
with relations, service classes, and feature tests. One UI control is dead.

**Dead form / button**

- `resources/views/fees/fee_groups.blade.php:95` — the page's primary action, **"Add Fee Group"**, is
  `<button data-toggle="modal" data-target="#addFeeGroupModal">`. **No element with `id="addFeeGroupModal"`
  exists anywhere in `resources/views`.** Clicking it does nothing. The JS at
  `resources/views/fees/fee_groups.blade.php:509` also references the missing modal. The POST route
  (`fees.fee-groups.store`, `FeeController@storeFeeGroup:912`) is real and works — only the way in is gone.

**Verified not a problem** (listed so it is not re-flagged): `fees/partials/collect_modals.blade.php:362`
and `:411` have `action=""`, but `public/js/collect-fees.js:652` and `:665` set it from the row's
`data-action`. Both post to real routes (`routes/web.php:132`, `:178`).

### 3. `students` — Student Information · partially wired

Tables, models and the 1,402-line controller are real; admissions, guardians, documents, behaviour, exits
and electives all persist.

**Faked reads**

- `resources/views/students/dashboard.blade.php:123` — `$count = $c->enrollments_count ?? 25;`. On the
  "Class-wise Enrollment & Capacity" panel, any class whose eager-loaded count is absent prints **25
  students**. Line 124 then divides by a hardcoded denominator of **40** for every class and draws a
  progress bar from it, ignoring `sections.capacity`, which is a real column.

**Facade screen**

- `resources/views/students/face_search.blade.php:38` — "Biometric / Visual AI Photo Match · Upload Face
  Photo to Identify Student". The file input is
  `onchange="alert('Photo selected. Comparing against registered student photo gallery...');"`. There is no
  upload target, no comparison, and no face-vector column or table. The rest of the page
  (`StudentController@faceSearch`, `routes/web.php:582`) is an ordinary name/class filter over `students`.

### 9. `cbc` — CBC Academics · ~~fully wired~~ **was fabricating its content; rebuilt 2026-12-02**

> **Correction to this audit.** This section first read "partially wired", then "fully wired (fixed
> 2026-12-02)" once the one dead route name was repaired. That verdict was wrong in a way worth stating
> plainly, because it is a limitation of how this audit measured things.
>
> The measurement was: does a table exist, does the screen read it, and does every `<form action>` resolve
> to a route that persists? CBC passed all three. Seven tables, seven models, sixteen write routes, every
> form wired to one. What the measurement could not see is that the module **wrote invented academic
> records about named children** — content fabricated by the application itself, through routes that
> persisted it correctly. "Fully wired" and "trustworthy" are not the same property, and this audit only
> tested the first.
>
> A full read of the module on 2026-12-02 found the following. All of it is fixed; see the §9 notes below
> and `tests/Feature/CbcAcademicsTest.php` (31 tests) for the guard.

`cbc_pathways`, `cbc_strands`, `cbc_competencies`, `cbc_outcomes`, `cbc_tracks`, `cbc_assessments`,
`cbc_student_evaluations` exist with models. Two tables were missing and have been added:
`cbc_competency_observations` and `cbc_report_summaries` (see "Part II had no table" below).

**Fabricated student records**

- `resources/views/cbc/assessments.blade.php` — the rubric sheet pre-checked **ME ("Meeting
  Expectations")** for every outcome nobody had assessed (`$curLevel = $evalRecord ? ... : 'ME'`). The form
  posts every radio on the page, so a teacher saving one student's marks recorded "meeting expectations"
  for the whole class against every learning outcome. `cbc_student_evaluations.rubric_level` carried
  `DEFAULT 'ME'` as a second layer of the same thing.
  **Fix:** "not assessed" is a real, default radio that stores no row; the column default is dropped and
  the level is nullable.
- `database/seeders/CbcAcademicsSeeder.php` — for the first ten real students in the school, against every
  outcome in the database, it wrote a rubric level picked at random from `['EE','ME','ME','AE']` and one
  fixed sentence of teacher feedback. It was never registered in `DatabaseSeeder`: its only caller was
  `CbcAcademicsController@seedDefaults`, behind **three buttons** labelled as setup ("Seed Default
  Frameworks", "Reload 7 Defaults", "Load Default 7 Competencies"), reachable by any teacher with "edit"
  on the module.
  **Fix:** the seeder, the route and the three buttons are deleted, and
  `2026_12_05_000100_remove_seeded_cbc_demo_records` removes what they already wrote, matching on the
  seeder's own literals so that anything a school typed or edited is left alone.

**The printable progress card invented most of what it printed**

`resources/views/cbc/student_report.blade.php` is an official NEP-2020 document about a named child. It
carried, as literals in the Blade file:

| Was | Now |
| --- | --- |
| `$school->name ?? 'MultiSchool International Academy'`, plus the demo address and phone, as the issuing school | the school's own record; a detail not entered is left off |
| `Academic Year: 2025–2026` | `AcademicSession::currentName()` |
| `$student->admission_number ?? 'ST-'.$student->id` — and `admission_number` is **not a column** (it is `admission_no`), so this always printed the invented form | `admission_no` |
| `?? 'Class 10'` / `?? 'A'` for a student with no enrollment | "Not enrolled" |
| `<span>Proficient</span>` against **every core competency for every student** | the recorded observation, or "Not yet observed" |
| a fixed "Class Teacher's Holistic Summary" paragraph with the child's first name interpolated into it | the summary a teacher wrote, or a blank box |
| `$ev->teacher_feedback ?? 'Demonstrates solid conceptual understanding…'` | the remark, or a dash |
| `?? 'Core Learning Outcome'` / `?? 'Syllabus Strand'` for a deleted outcome | stated plainly; and the cascade below stops it arising |

**Part II had no table behind it.** `cbc_competencies` was an island: nothing in the schema linked a
competency to a student, an outcome, an assessment or anything else, which is why the card could only
print a literal. Two tables now carry it, written on a new screen (`cbc.reports.profile`,
`resources/views/cbc/student_profile.blade.php`): `cbc_competency_observations` (student × competency →
rubric level, remark, who observed it and when) and `cbc_report_summaries` (student × academic session →
summary, recommendations, author).

**Fabricated figures on the reports screen**

- `resources/views/cbc/reports.blade.php:154` — a green **"Ready"** badge on every class row, whatever had
  been recorded.
- `:161`/`:163` — `{{ $masteryRate > 0 ? $masteryRate : 85 }}%` in a column headed "Competency Mastery".
  Two faults at once: **85%** invented when there was no data, and when there *was* data it printed the
  **school-wide** rate on every class row as though it were that class's.
- **Fix:** `CbcAcademicsController::classStats()` measures assessments, students scored, evaluations and
  the EE+ME share per class in SQL; a class with nothing recorded shows "Not started" and a dash, and
  `masteryRate` is `null` rather than `0` when nothing has been assessed.

**Authorization: CBC writes were ungated for every role except teachers**

`config/permissions.php` had **no rule covering `CbcAcademicsController`**, and
`Permissions::abilityForRoute()` returns `null` for an uncovered action, which `EnsureActionAllowed` passes
through. `EnsureModuleAllowed` only gates "managed" roles — `config/modules.php` lists just `TEACHER`. So
every other signed-in role, **accountant and cashier included**, could create, edit and delete curriculum
strands, outcomes, competencies and pathways, record rubric evaluations against named children, and print
any student's progress card. **Fix:** `cbc.view` and `cbc.manage` abilities, granted to `TEACHER` and the
`*` roles; teachers remain gated per user by the module layer.

**Cross-school scope (IDOR)**

Every method opened with `$schoolId = 1` and every `destroy*` used a bare `findOrFail($id)` on an id taken
from the URL. The delete buttons removed any strand, outcome, competency, pathway, track or assessment in
the database by id, and `/cbc/reports/student/{id}` printed any student's assessment record.
**Fix:** `schoolId()` resolves the signed-in user's school; every read, write and delete is scoped by it,
and every foreign key in a write is validated with `Rule::exists(...)->where('school_id', …)`.

**Unvalidated writes**

- `saveEvaluations` read the student ids and outcome ids out of the POST array's **keys**, unvalidated, and
  stored whatever arrived as `rubric_level`. A hand-written request could score any student in any school
  against any outcome, at any "level". **Fix:** the payload is checked key by key against the assessment —
  its class and section for students, its subject for outcomes — and the level against `App\Support\CbcRubric`.
- `storeAssessment` wrote `$validated['section_id'] ?? 1`: an assessment with no section chosen was filed
  against **section id 1**, whatever class that section belonged to, and then listed the wrong children to
  score. **Fix:** no section means no section, and a section must belong to the chosen class.
- `storeOutcome` defaulted the code to `'LO-' . rand(100, 999)` — a different code on every save, printed
  on the report card as though it referred to something. `storeStrand` built one from the first four
  letters of the name. **Fix:** a code the school does not give is left blank.
- `assessments()` fell back to **`CbcOutcome::all()`** when the subject had no outcomes: every outcome in
  the database, from every subject and every school, offered as the rubric for the task. **Fix:** removed.
- Track subject lists were `'nullable|array'` with no element rule, accepting any strings into the JSON
  column. **Fix:** each element must be one of the school's own subject names.
- Every model was `protected $guarded = []`. **Fix:** explicit `$fillable`.

**Schema defects** (`2026_12_05_000000_harden_cbc_academics_tables`)

- No unique index behind `CbcStudentEvaluation::updateOrCreate`, so two teachers saving the same
  assessment produced two rows for one student-and-outcome and the mastery figures counted both.
- `cbc_outcome_id` had **no foreign key** while `destroyStrand` deletes a strand's outcomes, so deleting a
  strand left scored rows pointing at outcome ids that no longer existed — which is what the card's
  "Core Learning Outcome" fallback was printing over. Now cascades.
- `cbc_competencies.category DEFAULT 'Core Competency'` (and therefore NOT NULL): an uncategorised
  competency was filed under that literal phrase, and the controller had to keep supplying it to insert at
  all. Now nullable with no default.
- `school_id DEFAULT 1` on all seven tables — the demo school's id. Dropped on the two tables rebuilt here.
- No index anywhere beyond the primary keys, on tables every read filters by `school_id`.

**Missing workflow**

The module could create and delete but not **edit** anything — no update route for a strand, outcome,
competency, assessment, pathway or track, so correcting a strand's name meant deleting it along with its
outcomes and every rubric level recorded against them. A track could be created and never removed: there
was no delete route and no button, so the only way was to delete the whole pathway. Update routes now
exist for all six, plus `cbc.tracks.destroy` and `cbc.assessments.destroy`, and each delete dialog says
what else goes with the record.

**Smaller fixes**

- The management hub (`ManagementController@hpcCbc`) read `DB::table('cbc_competencies')->get()` — every
  school's rows, and as raw rows, so `indicators` arrived as undecoded JSON and was printed into a badge.
  Its three right-hand column headings named columns the table does not have: `category` as "Mapped
  Domain", `description` as "Assessment Rubric", and `indicators` — a list of observable behaviours — as
  "Target Grades".
- The assessment type dropdown offered "Authentic Task", which is not one of the types the model accepts.
- The create form listed the sections of the class chosen in the *filter*, not in the *form*.
- The dashboard's five step cards looked identical whatever the school had set up; they now show which
  steps are done, from the real counts.
- A "NEP 2020 Aligned" badge on every competency card asserted an alignment nothing records.
- `resources/views/cbc/reports.blade.php` hardcoded the `/school` URL prefix in JavaScript.

**Earlier fix, retained** — `resources/views/management/hpc_cbc.blade.php:91`: the empty-state link
"Define First Competency" called `route('cbc.competencies.create')`, a name that was never registered, so
Blade raised `RouteNotFoundException` and the management hub's HPC/CBC card threw whenever
`cbc_competencies` was empty — the state a new school is in. It now calls `route('cbc.competencies')`; the
create form lives in a modal on that master page, so there is no separate create route by design.

### 10. `online_exams` — Online Examinations · partially wired

Question bank, papers, attempts and the CBT simulator all persist.

**Fabricated write**

- `app/Http/Controllers/OnlineExamController.php:562` — on submitting an exam,
  `'started_at' => Carbon::now()->subMinutes(rand(10, $exam->duration))`. The attempt's start time is
  **invented at submit time** rather than recorded when the student opened the paper, so every "time taken"
  figure derived from `online_exam_attempts` is random.

### 11. `hr` — Human Resource · partially wired

`staff`, `staff_salaries`, `staff_payslips`, `staff_leaves`, `staff_loans`, `payrolls`, `departments`,
`designations` with models and 16 write routes.

**Fabricated writes** — all in `StaffController@store`:

- `app/Http/Controllers/StaffController.php:105` — `'qualification' => $request->qualification ?? 'B.Ed / Masters Degree'`
- `app/Http/Controllers/StaffController.php:107` and `:112` — `basic_salary ?? 30000.00`; the allowance
  (`* 0.35`), deduction (`* 0.08`) and net salary at `:113`–`:115` are then computed from that invented
  figure and written to `staff_salaries`.
- `app/Http/Controllers/StaffController.php:125` — `'payment_method' => 'Bank Transfer'`
- `app/Http/Controllers/StaffController.php:126` — `'bank_name' => 'State Bank of India'`
- `app/Http/Controllers/StaffController.php:127` — `'bank_account_no' => 'SBI-' . rand(100000000, 999999999)`

Every staff member onboarded through the form gets a **random bank account number at State Bank of India
and a ₹30,000 salary** written to the database, with no field on the form that could have supplied them.
`resources/views/staff/salary.blade.php:145` then edits that record as though it were entered.

### 14. `osm` — On-screen Marking · partially wired

Sessions, papers, questions, scores, annotations and evaluator allocation all persist, and the evaluation
canvas writes real scores. The **ingest step is a stub**.

**Simulated write**

- `app/Http/Controllers/OsmController.php:278–307` — `uploadSheets()`. Comment at `:282` reads
  _"In demo / prototype mode, simulate receiving uploaded bundles and map to students"_. The method
  **ignores the request entirely** (`$request` is never read): it takes `Student::take(5)->get()` (`:283`)
  and creates one `OsmPaper` per student with
  - `:292` `anonymous_code` built from the session title plus `2000 + $idx`,
  - `:293` `original_file_name => "scanned_script_std_{$st->id}.pdf"` — a file that does not exist,
  - `:294` `page_count => rand(8, 24)`.

  `:302` then writes `total_sheets` from that invented set, and the success message claims the sheets were
  "uploaded and mapped successfully". There is no file storage, no scan, and no link to any upload.

**Dead route registration — fixed 2026-12-02, but it was never a live fault**

- `routes/web.php:560` — `GET /school/osm` → `ModulesController@osmConsole`, which does not exist. A
  duplicate registration at `:735` had already replaced this route, so the URL always worked; see the
  corrected §2a. **Fixed:** one declaration now, pointing at `OsmController@dashboard`, and the duplicate
  closure is gone — so `/school/osm` serves the dashboard directly instead of redirecting to it.

`uploadSheets` above is untouched and is what keeps this module off `fully wired`.

### 16. `biometric` — Biometric Devices · partially wired

The device registry, the command log, the punch log and the three system-log tables are real and the writes
persist. **Every interaction with actual hardware is fabricated.**

**Fabricated reads/writes** — `app/Http/Controllers/BiometricDeviceController.php`:

- `:166–176` — `executeCommand()` holds a `$messages` map of canned success strings, which are then written
  into `biometric_device_commands.response` (`:180`) and `biometric_system_logs.message` (`:187`) as
  though a device had replied:
  - `:167` `"Attendance logs pull executed … 12 new records synchronized."` — no records are pulled.
  - `:174` `"Biometric templates backed up from device. Total 145 user profiles cached."` — nothing is cached.
  - `:169` `"Voice test triggered … Audio chime played successfully."`
  - `:195–198` the device is then marked `online_status => 'online'` and `last_sync_at => now()`
    **regardless of whether it is reachable**.
- `:206–219` — `ping()` updates `last_heartbeat_at`, sets the device online and returns
  `'latency_ms' => 28` with the message `"… successful. Latency: 28ms."`. **No network call is made**;
  28 ms is a literal.
- `:225–234` — `importTemplates()` counts entries in the uploaded JSON and reports
  `"{$count} templates synced"`, but **persists nothing**. (Flagged by the write-route scan as the only
  non-fee POST route whose handler contains no persistence call.)
- `:239–256` — `exportTemplates()` invents the biometric data it exports:
  `'templates' => ['fp1' => 'BIO_TPL_STF_' . $s->id]` (`:245`) and `'BIO_TPL_STD_' . $st->id` (`:254`).
  There is no fingerprint-template column anywhere in the schema.

**Route that did not exist — fixed 2026-12-02**

- `resources/views/management/attendance_devices.blade.php:49` — the empty-state link called
  `route('biometric.create')`. The registered name is `biometric.devices.create`
  (`BiometricDeviceController@create`), so this threw `RouteNotFoundException` whenever
  `biometric_devices` was empty. **Fixed:** the link now calls `biometric.devices.create`.
  (`biometric.create` was never a route name — it is the name of the *view* that
  `BiometricDeviceController@create:47` returns, which is how the two got confused.)

The fabrications above are untouched and are what keeps this module off `fully wired`.

**Honest by contrast**: `biometric.playground` (`BiometricDeviceController@simulatePush:411`) is labelled
"Simulate Hardware Biometric Punch", stamps `raw_data => json_encode(['simulated' => true, …])` (`:435`),
and writes a real `biometric_logs` row. That one is fine — it is declared.

### 18. `surveys` — Surveys & Feedback · ~~partially wired~~ **fully wired (fixed 2026-12-02)**

`surveys`, `survey_questions`, `survey_responses`, `survey_answers`, `feedback_triage_items` with models,
13 GET and 10 write routes, a public response link, and template instantiation
(`SurveyController@useTemplate:138` writes real questions from the preset).

**Broken route — fixed — plus an orphan facade view**

- `routes/web.php:561` — `GET /school/surveys` → `ModulesController@surveys`, which does not exist (§2a).
  This was the one URL in the audit that genuinely returned a 500. **Fixed:** it now serves
  `SurveyController@index`, matching how `/school/hostel` at `:564` already reached `HostelController`.
  Note the real module is mounted on the **singular** `/school/survey` (`survey.*`); this plural alias is
  the odd one out and only existed for the demo URL shape.
- `resources/views/modules/surveys.blade.php:13` — the orphan view it used to render:
  `onclick="alert('Create survey')"`. Now unreachable from anywhere; safe to delete with the rest of §2b.

The `$templates` (`SurveyController:87–130`) and `$presets` (`:140`) arrays are literals, but they are
**reference data, not fabricated figures** — the presets are instantiated into real rows. Not a finding.

### 19. `compliance` — Compliance & Governance · partially wired

`ComplianceDocument`, `ComplianceInspectionItem`, `ComplianceValidationFinding`, `CompliancePack`,
`SchoolComplianceProfile`, `PrivacyConsent`, `PrivacyGrievance` are all real, and the checklist
(`ComplianceController@checklist:228`) genuinely joins the expected-document list against what is on file.

**Writes that save nothing**

- `app/Http/Controllers/ComplianceController.php:147–150` — `updateFields()` is
  `return back()->with('success', 'Compliance field visibility and requirement settings saved.');`
  **Body is one line; nothing is written.** The form that posts to it is
  `resources/views/compliance/fields.blade.php` (route `compliance.fields.update`), and every checkbox state
  it submits is discarded on every save.
- `app/Http/Controllers/ComplianceController.php:323–326` — `runValidator()` is
  `return back()->with('success', 'Data validation run completed over master records. Quality findings updated.');`
  **No validation runs and no finding is created or updated.** The page it returns to
  (`ComplianceController@validator:310`) reads real `compliance_validation_findings` rows, so the counts on
  screen are whatever was seeded; the button that claims to refresh them does nothing.

**Faked reads**

- `resources/views/compliance/fields.blade.php:69–78` — `$stFields`, the student statutory-field registry
  (APAAR ID, PEN, Aadhaar, social category, CWSN, minority group, BPL/EWS, blood group) with their
  `visible`/`required` flags, is a **hardcoded array in the view**. There is no settings table behind it,
  which is why `updateFields()` has nothing to write to.
- `resources/views/compliance/fields.blade.php:116–122` — `$staffFields` the same (TET, professional
  qualification, EPF UAN, ESI). The "Visible in HR" and "Include in Export" checkboxes at `:128` and `:130`
  have **no `name` attribute at all**, so they are not even submitted.
- `app/Http/Controllers/ManagementController.php:108` — `management.compliance` reads
  `DB::table('compliance_items')`, a table with **no model whose only writer is
  `database/seeders/ManagementSeeder.php:306`**. Nothing in the UI can add, edit or delete a row, so the
  screen shows seed data forever. `ManagementController.php:32` counts the same table on the hub.
- `resources/views/compliance/records.blade.php:124` — the row action "Quick Edit" is
  `onclick="alert('Quick Edit modal opened for …')"`.

**Misleading write**

- `app/Http/Controllers/ComplianceController.php:197–209` — `storeDocument()` accepts no file. It writes
  `'file_name' => $request->input('title') . '.pdf'` (`:206`) and `'is_verified' => true` (`:207`). The
  document vault therefore lists **verified PDFs that do not exist**, and the expiry dashboard at `:30`–`:39`
  counts them as documents on file.

### 20. `hpc` — Holistic Progress Card · partially wired

Frameworks, domains, activities, activity marks, cards and card settings all persist; 14 write routes.
`HpcController@generalInfoFor:305–327` is a model of how to do this right — it has an explicit comment
(`:321–326`) saying which fields are deliberately **not** prefilled and why, and `array_filter`s absent
values away instead of inventing them. Migration `2026_12_04_000000_drop_invented_hpc_principal_default.php`
removed an invented column default.

**The printed card still fabricates attendance.** None of these figures exists in the HPC schema — there is
no attendance column on `hpc_cards` and nothing populates `$att`:

- `resources/views/hpc/show_card.blade.php:283` — `{{ $att[$m]['present'] ?? 20 }}` per month
- `resources/views/hpc/show_card.blade.php:285` — `{{ $att['total_present'] ?? 230 }}`
- `resources/views/hpc/show_card.blade.php:290` — `{{ $att[$m]['working'] ?? 22 }}` per month
- `resources/views/hpc/show_card.blade.php:292` — `{{ $att['total_working'] ?? 240 }}`
- `resources/views/hpc/preview_card.blade.php:134` — `{{ $att['percentage'] ?? 95.8 }}% ({{ $att['total_present'] ?? 230 }}/…)`
- `resources/views/hpc/preview_card.blade.php:158` and `:160` — the same monthly row and total
- `resources/views/hpc/colour_card.blade.php:101` — `{{ $att['percentage'] ?? 95.8 }}%`

A card printed for a child with no attendance record states **95.8% attendance, 230 days present out of
240**. This is the same class of defect as the exam-remark `92%` and `"Exemplary"` that
`NoFabricatedFiguresTest` was written for, on a document that goes home to parents.

### 21. `classrooms` — Classrooms & Buildings · partially wired

`buildings`, `classroom_rooms`, `room_bookings`, `room_maintenances`, `room_label_matches`,
`room_temporary_allocations` with models and 20 write routes; rooms, buildings, bookings, maintenance and
the seating plan all persist.

**Entirely fabricated screen: Room Usage** (`ClassroomController@usage:494`, which passes only `$rooms`)

- `resources/views/classrooms/usage.blade.php:55` — `$rates = [75, 80, 65, 90, 70, 40];` **inside the
  `@foreach` over rooms**, so *every* room renders the identical Mon–Sat heatmap, and `:56` computes the
  same 70% week average for all of them. There is no usage, booking-count or timetable query anywhere in the
  method or the view.
- `resources/views/classrooms/usage.blade.php:14` — "Average Room Use: **68%**" (literal)
- `resources/views/classrooms/usage.blade.php:20` — "Busy 80%+ of Day: **4 Rooms**" (literal)
- `resources/views/classrooms/usage.blade.php:26` — "Under-utilized (Below 30%): **1 Room**" (literal)

The data to compute all of this exists — `timetables`, `time_slots` and `room_bookings` are real tables.

**Faked read**

- `resources/views/classrooms/plan.blade.php:79` — `$studentCount = $sec->students->count() ?: 25;`. A
  section with no students enrolled is planned for as though it had **25**.

### 22. `live_classes` — Live Classes · partially wired

**Table**: `live_class_sessions` (`…124317_create_comprehensive_modules_suite_tables.php:360`). **No
Eloquent model** — read and written through `DB::table`.

**Reads** are real (`ModulesController@liveClasses:32`). **The write persists but invents most of the row**:

- `app/Http/Controllers/ModulesController.php:48` — `'meeting_id' => 'MC-' . rand(100000, 999999)`
- `app/Http/Controllers/ModulesController.php:49` — `'join_url' => … ?: ('https://zoom.us/j/' . rand(100000000, 999999999))` — a **random Zoom URL that joins nothing**, saved and then shown to teachers as the joining link
- `app/Http/Controllers/ModulesController.php:50` — `'host_name' => … ?: 'Prof. Rajesh Sharma'` — a demo person's name written into the school's data
- `app/Http/Controllers/ModulesController.php:52` — `'subject_name' => … ?: 'General Studies'`
- `:53`/`:54` — start/end default to tomorrow 10:00–11:00

There is no integration with Zoom, Meet or anything else, no edit route, and no delete route: a session
once created cannot be changed. `actions` in the registry is `['view', 'create']`, which matches.

**Faked reads in the view**

- `resources/views/modules/live_classes.blade.php:272` — "Enrolled Students: **140+**" (literal)
- `resources/views/modules/live_classes.blade.php:286` — "Virtual Attendance Rate: **98.5%**" (literal; no attendance is recorded for live classes at all)
- `resources/views/modules/live_classes.blade.php:391` — the "copy meeting link" button falls back to `'#'`

The create form at `resources/views/modules/live_classes.blade.php:447` is genuine —
`action="{{ route('modules.live-classes.store') }}"`, which is a real POST.

### 23. `apps_center` — Apps Center · **shell**

**No table. No model. No query. No write route.** `ModulesController@appsCenter:66–70` passes only
`School::first()`.

- `resources/views/modules/apps_center.blade.php:72–77` — the entire integrations catalogue is a literal
  array in the view: Razorpay Payment Gateway, WhatsApp Business Cloud API, Zoom Meetings for Education,
  Biometric ADMS Push Agent, Google Meet & Classroom — **each with `'status' => 'Active'` hardcoded**. The
  page tells the school that five third-party integrations are live. None of them exists in the codebase
  (there is no HTTP client call anywhere in `app/` — see §4).
- `resources/views/modules/apps_center.blade.php:28` — "**12**" (literal)
- `resources/views/modules/apps_center.blade.php:39` — "**100%**" (literal)
- `resources/views/modules/apps_center.blade.php:50` — "**3**" (literal)

### 24. `study_center` — Study Center · partially wired

The best of the `ModulesController` modules: `study_classworks`, `study_syllabuses`, `study_materials`,
`study_homeworks`, `study_homework_submissions` have their own migration
(`…150054_create_study_center_module_tables.php`) and models, and classwork, syllabus, materials, homework
and evaluation all persist with real uploads to `public/uploads/`.

**Faked reads**

- `app/Http/Controllers/ModulesController.php:436–438` — on the homework-submissions screen, if no student
  is enrolled in the homework's class, the roster falls back to `DB::table('students')->take(10)->get()` —
  **ten arbitrary students from other classes**, each shown an evaluation row for homework that was not set
  for them.
- `resources/views/modules/study_center.blade.php:786` — "Fully Evaluated: **1**" (literal, beside two
  neighbouring tiles at `:778` and `:782` that are computed properly).

### 25. `certificates` — Certificates · **read-only mock**

**Table**: `certificate_templates` (`…124317…:175`). **No model.** Only writer is
`database/seeders/ModulesSuiteSeeder.php:344`. **No write route of any kind** — the registry declares
`actions => ['view', 'create']`, but nothing can create.

- `app/Http/Controllers/ModulesController.php:466–473` — reads `certificate_templates` and
  `Student::with('schoolClass')->take(10)` (an arbitrary ten students, not a chosen class).
- `resources/views/modules/certificates.blade.php:15` → `:138` — the "New Certificate Template" modal
  **contains no `<form>` and no `name` attribute on any input**. Its footer button at `:175` is
  `<button type="button" … data-dismiss="modal">Save Template</button>` — it closes the modal and discards
  everything typed.
- `resources/views/modules/certificates.blade.php:73` — the per-student action is
  `onclick="alert('Generating official digital signed certificate for {{ $st->first_name }}...')"`. No TC,
  bonafide or character certificate is ever produced; there is no PDF generation and no merge-tag engine
  behind the `{student_name}`, `{class}` placeholders the modal advertises at `:169`.
- `routes/web.php:1119` — `/school/generate-document` is a closure that redirects to
  `modules.certificates?tab=generate`, i.e. to the above.

### 26. `id_cards` — ID Cards · ~~partially wired~~ **rebuilt 2026-12-02**

The audit was right that this is the most complete thing `ModulesController` owns — template CRUD, real
filtering, A4/A3 sheet imposition with cut marks, print preview and PNG/ZIP export — and right about the
two invented values it named. A full read of the module found that those two were part of a pattern
running through every line the card prints, plus a set of print-layout defects that only show on paper.
All of it is fixed; `tests/Feature/IdCardPrintTest.php` (18 tests) is the guard.

**Table**: `id_card_templates`, still raw `DB::table` (no model). The field catalogue and the geometry it
is read through now live in `App\Support\IdCard` and `App\Support\IdCardSheet`.

**Every line on the card ended in a literal**

| Printed | Where it came from |
| --- | --- |
| `"Parent / Guardian"` as the father's name on **every** card | `$item->father_name` — and `students` has no `father_name` column. The name is in `guardians.father_name`, which the card never joined. |
| `9876543210` as the **Emergency** contact on every student card | `$item->phone` — `students` has no `phone` column either. A printed emergency number that reaches a stranger. |
| blood group `"B+"` on every staff card | `staff` has no `blood_group` column. |
| blood group `"O+"` on every ZIP-exported card | `createCardPng`, same pattern. |
| `01 Jan, 2015` as the date of birth, `15 Jun, 2020` as the joining date | `?? ` fallbacks in the Blade file. |
| `"Section A"`, `"Class"`, `"Academics"`, `"Faculty"` | fallbacks for an unenrolled student or an unassigned staff member. |
| `YISADM-007` as the admission number | `?? ('YISADM-' . str_pad($item->id, 3, '0', STR_PAD_LEFT))`. |
| `YUG INTERNATIONAL SCHOOL` as the issuing school | `$school->name ?? 'YUG INTERNATIONAL SCHOOL'`, the demo tenant's name. |

**Fix**: the card payload is built in the controller, one field at a time, from the record and its
`guardian` relation — a value that is absent yields no row at all. The sticky live preview, the row
preview modal and the printed sheet now render that one payload; there used to be three separate
renderings of the card, and the modal's was assembled in JavaScript from `data-` attributes that
defaulted to `'O+'` and `'9876543210'` whenever an attribute was missing, which for a column that does
not exist was always.

**No card ever printed a photo**

`students.photo` holds a path relative to `public/`, e.g. `uploads/students/x.jpg` (see
`App\Services\Students\StudentImageService`). The card checked
`file_exists(public_path('uploads/' . $item->photo))` → `public/uploads/uploads/students/x.jpg`, which
never exists, so the `<img>` was never emitted and every card fell back to the holder's initial. The
sticky preview looked under `storage/` instead, a directory this project does not use; the table looked
in the right place. Three renderings, three different paths, at most one of them right. Resolved once now,
against the file that is actually there — and a student with no photo gets "No photo", not an initial
presented as a likeness.

**`fields_json` was stored and never read**

Each design declares what it prints — `['Photo', 'Student Name', 'Admission No', …]` — and the print view
carried one hardcoded block of six rows for every design. So the eight shipped templates differed only in
background colour and card size, and `storeIdCardTemplate` wrote the same six-field JSON for every design
a school created, with no field picker on the form. `App\Support\IdCard::fieldsFor()` now decides the
card's content; the create form picks fields and names the column each one reads; and a design asking for
a field nothing can answer (the seeded "Smart RFID Campus Pass" wants a `Library Code`, which exists
nowhere) is reported as such on the Designs tab instead of silently printing nothing.

**Print layout**

- The coloured header band was **dropped from the printed card**. `print-color-adjust: exact` was set on
  the paper sheet only, not on the card or its band, and browsers discard background colour by default —
  so a card whose school name is white text on a brand band printed as a blank white strip. Now set on
  the card, the band, the footer and the barcode, and the toolbar says to leave "Background graphics"
  ticked, because the browser may still honour its own checkbox.
- **A blank page after every sheet.** `page-break-after: always` on each `.imp-page`, with a page box
  exactly as tall as the sheet and `@page { margin: 0 }`, emits a break after the last sheet too. The
  break is now `.imp-page + .imp-page { break-before: page }` — between sheets, not after each one.
- **The landscape card lost its footer.** `.is-landscape` turned the card into a flex row, which made the
  footer band a third column: the barcode and the signature were squeezed into a sliver beside the
  details. It is a grid now — band down the left, details right, footer full width.
- **Typography did not scale.** Every size was a fixed pt value tuned for a 54 mm CR80 card, so the A6
  badge (105 × 148 mm) printed 5 pt rows on a card nearly three times the area. One factor derived from
  the card's short edge drives all of them.
- **The "barcode" was a Font Awesome glyph** next to the admission number: a picture of a barcode, on a
  pass whose purpose at a gate or a library desk is to be scanned. It is a real Code 39 symbol now, drawn
  as bars (`IdCard::code39()`, no library needed), on the sheet and in the PNG export alike. A design
  asking for a QR code gets the same Code 39, since this project carries no QR encoder — the old card
  drew a QR *glyph* that encoded nothing.
- **Crop marks were a #94a3b8 hairline**, below the threshold most laser drivers put toner on, and only at
  the paper edges — no help cutting the interior of a 3 × 5 grid. They are black now, with ticks in the
  gutters, and are suppressed where the grid leaves no room for them.
- **Rounded corners and a drop shadow printed.** A guillotine cuts straight; the card is squared off in
  print and the shadow is dropped.
- **A card too large for the paper was silently clipped.** The sheet now says so, and says when the margin
  is inside the printer's unprintable area.
- **The ZIP export was unreadable.** `createCardPng` drew its text with GD's built-in bitmap fonts, whose
  largest face is 9 × 15 px: on a 638 × 1011 image the name was about 1.5 % of the card's height, and the
  barcode was the literal string `"|||| | ||||| || ||||||"`. TrueType where a face is available, with the
  real Code 39 bars. Two people with no id number also collided on one filename and the second card
  silently replaced the first inside the archive.

**Authorization: the ID card screens were open to every signed-in role**

`config/permissions.php` had no rule covering the module, and `Permissions::abilityForRoute()` returns
`null` for an uncovered action, which `EnsureActionAllowed` passes through. Worse, the three tab routes
were **closures** calling the controller by hand, and the middleware resolves an ability from the route's
`Controller@action` — a closure route has none, so no rule could ever have matched them however
`permissions.php` was written. A cashier could open any class's roll, read each child's admission number,
class, guardian's name and emergency contact on screen, and print or download a sheet of their cards with
photo, date of birth and blood group on it. **Fix**: `idcards.view` / `idcards.manage`, and the tabs are
`idCardsStudents` / `idCardsStaff` / `idCardsDesigns` so the middleware has something to match.

**Cross-school scope (IDOR) and unvalidated writes**

- `School::first()` everywhere, and `Student::whereIn('id', $request->input('student_ids'))` with no
  school filter: any id in the POST printed that person's card. Both endpoints now resolve the signed-in
  user's school and validate every id with `Rule::exists(...)->where('school_id', …)`.
- `paper` and `paper_orientation` went straight from the request into a CSS `@page` rule
  (`size: {{ $paper }} {{ $paperOrientation }}`), and `margin_mm` / `gap_mm` / the custom card dimensions
  were cast to float with no bounds. Everything geometric is validated against `IdCardSheet`'s own tables
  now, and the `@page` keyword comes from that table rather than from request text.
- `$request->input('template_id', 1)` for students and `6` for staff — the ids the seeder happens to
  insert — and a Staff design id was honoured on the student tab, printing student records through a staff
  field list. The default now comes from `is_default` for the right card type, and a mismatched id is
  ignored.
- The student query left-joined `student_enrollments` and grouped by `students.id` while selecting
  `students.*`: invalid under any strict SQL mode, and for a student enrolled in more than one session it
  picked an arbitrary row, so the card could print last year's class. Class and section now come from the
  student's latest enrolment, and filtering is a `whereHas`.
- `assessment`-style faked read: with no class filter and no search the student list silently became
  `Student::take(16)->get()` — sixteen arbitrary children, ticked for printing by default. Removed.
- The delete button was shown only for `$tpl->id > 5`, a guard written against seeder ids, so a school
  could delete a shipped design and not one of its own; the staff gallery had no delete button at all.
  Both galleries have one, and the controller refuses to delete the last design of a type and hands the
  default on when one is deleted.
- Three form controls were posted and read by nothing: `archive_document`, `back_mode` and `cut_stack`
  (the controller took `cut_stack` into a variable, passed it to the view, and the view never mentioned
  it). Removed rather than left looking functional.

### 27. `communicate` — Communicate · partially wired

Notices, events, gallery albums and photos (with real uploads), broadcast templates, the comms wallet and
its transaction ledger are all real tables with models and 19 write routes. Recipient counting was already
fixed and is covered by `NoFabricatedFiguresTest::test_broadcast_recipient_counts_are_real`.

**Nothing is ever sent.** There is no HTTP client, mail or notification call anywhere in `app/` (§4) — no
SMS, WhatsApp or email gateway exists.

- `app/Http/Controllers/CommunicateController.php:276–376` — `broadcastSend()` validates, counts real
  recipients, computes a cost, **debits the comms wallet for real** (`:338` `$wallet->balance -= …`;
  `:341` writes a `CommsTransaction`), writes a `BroadcastMessage` with `'status' => 'Completed'` (`:372`)
  and reports `"Broadcast successfully dispatched to {$recipientCount} recipients"` (`:375`) — **without
  dispatching anything.**
- The delivery statistics it stores are invented:
  - `app/Http/Controllers/CommunicateController.php:354` — `$delivered = max(0, $sent - rand(0, 3));`
  - `app/Http/Controllers/CommunicateController.php:355` — `$opened = round($delivered * 0.88);`
  - `:356` `$failed = $sent - $delivered`

  So the broadcast history screen reports a random 0–3 failures and a flat **88% open rate** for every
  campaign, as stored columns (`broadcast_messages.delivered_count`, `.opened_count`).
- `app/Http/Controllers/CommunicateController.php:409–439` — `broadcastResend()` debits the wallet again
  and `replicate()`s the row. Still sends nothing.
- `app/Http/Controllers/CommunicateController.php:697–724` — `commsTopup()` credits the wallet with
  whatever amount is posted and records
  `'transaction_title' => "Wallet top-up (Order #" . rand(100, 999) . " · via {$gateway})"` (`:716`) and
  `'payment_gateway' => 'Razorpay'` (`:705`, `:720`). **No payment is taken**; the order number is random.
  The school's message credit is therefore free money, spent on messages that are never sent.

**Legacy facade screen** (`modules.communicate`, `ModulesController@communicate:967`, still in the sidebar):

- `resources/views/modules/communicate.blade.php:205` — the broadcast composer is
  `<form onsubmit="event.preventDefault(); alert('Broadcast queued successfully! Messages will be delivered via DLT gateway.');">`
- `resources/views/modules/communicate.blade.php:405` — the new-notice form is
  `<form onsubmit="event.preventDefault(); alert('Notice published to Notice Board!'); closeModal(…)">`
  — it does not reach `CommunicateController@noticesStore`, which is real.
- `resources/views/modules/communicate.blade.php:271` — `onclick="alert('Upload album modal')"`
- `resources/views/modules/communicate.blade.php:102` — "Dispatched Broadcasts: **18**" (literal)
- `resources/views/modules/communicate.blade.php:116` — "Avg Delivery Success: **99.2%** · DLT Verified
  Gateways" (literal)

### 28. `library` — Library · **read-only mock**

**Tables**: `library_books`, `book_categories`, `book_issues`
(`…124317…:12`, `:22`, `:39`). **No models.** Only writer is `database/seeders/ModulesSuiteSeeder.php`
(`:62` for issues) — `DemoDataPurger` explicitly names `library_books` ("Concepts of Physics", "To Kill a
Mockingbird") as demo content to purge (`app/Services/DemoDataPurger.php:43`).

**There is no `LibraryController` and not one write route.** The registry grants the module all four
actions (`view, create, edit, delete`) and makes it a teacher default — but the only route is
`GET /school/library` / `GET /school/modules/library` → `ModulesController@library:980`, plus the
unnamed alias `routes/web.php:1198`.

Every action in the UI is a lie:

- `resources/views/modules/library.blade.php:361` — "Add Book" form:
  `onsubmit="event.preventDefault(); alert('Book added to catalog successfully!'); closeModal('addBookModal');"`
- `resources/views/modules/library.blade.php:433` — "Issue Book" form:
  `onsubmit="event.preventDefault(); alert('Book issued to student member!'); closeModal('issueBookModal');"`
- `resources/views/modules/library.blade.php:191` — `onclick="alert('Book returned successfully! Stock updated.');"` — no stock is updated
- `resources/views/modules/library.blade.php:325` — `onclick="alert('Barcode label: … Ready for barcode thermal printing');"`
- `resources/views/modules/library.blade.php:117` — a KPI tile hardcoded to `0`

The KPI tiles at `:75`, `:89` and `:103` do read the (seeded) rows correctly. There is no members table —
`book_issues.member_id` points at nothing that the UI can manage.

### 29. `inventory` — Inventory & Store · partially wired

**The real module is complete**: `…090000_create_inventory_full_suite_tables.php`, 13 tables, 13 models,
`InventoryController` (826 lines, 22 GET / 19 write), items, categories, suppliers, purchase orders, GRN,
stock logs, issues, supplier payments and a working POS (`resources/views/inventory/pos_create.blade.php`
builds its catalogue from `$items` with real stock, `:224–235`).

**The legacy facade at `modules.inventory` is still linked from the sidebar** and is pure theatre
(`ModulesController@inventory:1001`):

- `resources/views/modules/inventory.blade.php:410` — "Add Item" form:
  `onsubmit="event.preventDefault(); alert('Inventory item created successfully!'); closeModal('addItemModal');"`
- `resources/views/modules/inventory.blade.php:299` — `onclick="alert('Sale processed successfully! Receipt printed.');"` — **no sale, no receipt, no stock movement**
- `resources/views/modules/inventory.blade.php:153` — `onclick="alert('New supplier registration modal');"`
- `resources/views/modules/inventory.blade.php:184` — `onclick="alert('Purchase orders for: …')"`
- `resources/views/modules/inventory.blade.php:374` — `onclick="alert('Add stock batch for: …')"`
- `resources/views/modules/inventory.blade.php:481` — `alert('Added to POS Cart: …')` — a cart that is never submitted

### 30. `transport` — Transport · partially wired

**The real module is complete**: `…100000_create_transport_full_suite_tables.php`, 8 tables, 8 models,
`TransportController` (15 GET / 16 write) — routes, stops, schedules, vehicles, drivers, student
assignment, fee settings and a boarding report over `transport_boarding_logs` all persist.

**GPS / live tracking is a facade.** The columns exist but nothing ever updates them:

- `app/Http/Controllers/TransportController.php:76–78` — every vehicle created is stamped with
  `'current_latitude' => 21.2514, 'current_longitude' => 81.6296, 'speed' => 0`. **The same fixed
  coordinates for every bus in the fleet**, and the only code in the entire application that writes those
  three columns (confirmed by grep: `current_latitude` appears in `TransportController.php:76`,
  `app/Models/TransportVehicle.php` and the migration — nowhere else).
- `app/Http/Controllers/TransportController.php:251–252` — stop coordinates default to
  `$request->latitude ?? 21.2480` / `?? 81.6320`, so unspecified stops all land on one point.
- `resources/views/transport/live.blade.php:26` — "Punctuality Rate: **98.4%** · Average delay < 3 mins" (literal)
- `resources/views/transport/live.blade.php:37` — "Speed Guard Alerts: **0** · All buses within 40 km/h limit" (literal; no alert table exists)
- `resources/views/transport/live.blade.php:89` — every row's "Started At" is the literal **07:05 AM**
- `resources/views/transport/live.blade.php:92` — every row's punctuality is the literal **"On Time"**
- `resources/views/transport/live.blade.php:99` — every row's telemetry age is the literal **"Just now (GPS OK)"**, under a "Live Telematics Feed" banner with a pulsing dot (`:51`)
- `resources/views/transport/tracking.blade.php:26`, `:58` — the map falls back to `'32'` KM/H and
  `LAT 21.2480 | LNG 81.6320`, with "● Live Moving" at `:52`. To its credit the canvas is labelled
  "Interactive Simulated Map Canvas" (`:9`) and "Simulated Highway Path" (`:36`) — but the surrounding
  chrome says "GPS Live Telemetry".

**Fabricated write**

- `app/Http/Controllers/TransportController.php:365` — `$code = '6649-' . rand(1000, 9999);` becomes the
  driver's `driver_id_code`, and `:375` defaults `device_info` to `'Android Device'`.

**Legacy facade screen** (`modules.transport`, `ModulesController@transport:1019`, still in the sidebar):

- `resources/views/modules/transport.blade.php:79` — "**72**" (literal; no query)
- `resources/views/modules/transport.blade.php:90` — "**100%**" (literal)
- `resources/views/modules/transport.blade.php:255` — `<button type="button" … data-dismiss="modal">Save Vehicle</button>` — closes the modal, saves nothing. The view contains **zero `<form>` elements**.

### 32. `help_center` — Help Center · partially wired

`kb_categories`, `kb_articles` and `ai_chat_conversations` are real with models and full CRUD
(`HelpCenterController`, 13 GET / 7 write). The assistant answers from the database and is covered by
`NoFabricatedFiguresTest::test_the_help_centre_answers_from_the_database`.

**Missing feature, declared in the registry**

- `config/modules.php` describes the module as "Help articles, **support tickets** and the assistant".
  There is **no ticket table, no model, no controller method and no route** — grep for "ticket" across
  `app/Http/Controllers/HelpCenterController.php` and `routes/web.php` returns nothing. The module is
  articles + categories + chatbot only.

**Faked read**

- `resources/views/help_center/categories.blade.php:133–142` — a second table on the real categories page
  renders `$platformCategories`, a **hardcoded array of eight categories with invented article counts**
  (Getting Started 3, Dashboard & Navigation 2, Student Management 4, Attendance 3, Fee Collection 5,
  Examinations 3, Transport 2, Hostel 2) and all marked "Public" (`:159`). It sits directly beside the real
  `kb_categories` listing, so the page shows 8 categories and 24 articles that do not exist.

**Orphan facade**: `resources/views/modules/help_center.blade.php:155` —
`<button type="button" … data-dismiss="modal">Publish Article</button>`. Unreachable since
`routes/web.php:1057` repointed `modules.help-center` at the real `HelpCenterController@articles`.

### 33. `assets` — Asset Management · partially wired

**The real module is complete**: `…140000_create_school_asset_management_suite_tables.php`, 11 tables, 11
models, `AssetManagementController` (1,073 lines, 18 GET / 19 write) — register, categories, assignments,
movements, audits with items, maintenance schedules and logs, depreciation, disposal, tag printing.

**Legacy facade at `modules.assets`** (`ModulesController@assets:1059`, reading the modelless, seeded-only
`asset_items`), still in the sidebar:

- `resources/views/modules/assets.blade.php:57` — `{{ count($assets) > 0 ? count($assets) : 47 }}` — shows **47 assets** on an empty table
- `resources/views/modules/assets.blade.php:68` — `$totalAcquisition > 0 ? … : 4390400` — shows **₹43,90,400** acquisition value out of nothing
- `resources/views/modules/assets.blade.php:79` — `$currentBookValue > 0 ? … : 2271210` — shows **₹22,71,210** book value out of nothing
- `resources/views/modules/assets.blade.php:90` — "**100%**" (literal)
- `resources/views/modules/assets.blade.php:191` — `<button type="button" … data-dismiss="modal">Register Asset</button>`; the view has **zero `<form>` elements**

This is the `?: literal` pattern `ModuleDashboardsRenderTest` was written to catch, on a screen that test
does not cover (it checks `school.assets.dashboard`, not `modules.assets`).

### 34. `engagement` — Engagement · partially wired

`engagement_designs`, `engagement_festivals`, `engagement_dispatches`, `engagement_settings` with models;
designs (clone, edit, delete), the festival calendar and settings are all real CRUD.

**Sends that do not send.** As with `communicate`, there is no gateway anywhere (§4); each "send" writes a
dispatch row claiming success:

- `app/Http/Controllers/EngagementController.php:297–311` — `sendBirthdayGreeting()` writes
  `'status' => 'Sent'` (`:306`) over `'channels' => 'email, sms, whatsapp, push'` (`:304`) and reports
  "dispatched successfully". Nothing leaves the server.
- `app/Http/Controllers/EngagementController.php:372–386` — `sendFestivalGreeting()` writes
  `'recipient_name' => 'Entire School Community'`, `'status' => 'Sent'` and a note claiming it was
  "dispatched to all students, parents and faculty" (`:382`).
- `app/Http/Controllers/EngagementController.php:442–453` — `sendTestGreeting()` writes
  `'status' => 'Delivered'` and `'notes' => 'Test simulation verified delivery to gateway.'` (`:452`).
  There is no gateway to verify.
- `resources/views/engagement/preview.blade.php:191` — `alert('Card image downloaded in high-resolution PNG format.')` — no image is rendered or downloaded.

**Legacy facade** (`modules.engagement`, `ModulesController@engagement:1073`, still in the sidebar). Its
one real part is the birthday query (`:1077–1079`, `strftime('%m-%d', dob)` against `students`/`staff`):

- `resources/views/modules/engagement.blade.php:89–94` — `$creatives`, the card-design gallery (Independence
  Day, Diwali, Teachers Day, Sports Day, Birthday), is a **literal array in the view** with CSS gradients,
  while `engagement_designs` is a real table next door.
- `resources/views/modules/engagement.blade.php:15` — `onclick="alert('Triggering automated birthday wishes...')"`

### 35. `cctv` — CCTV · **read-only mock**

**Table**: `cctv_cameras` (`…124317…:201`). **No model.** Only writer is
`database/seeders/ModulesSuiteSeeder.php:232`. **No write route** — the registry's `actions` is
`['view']`, which is at least honest, but there is no way to register a camera either.

`ModulesController@cctv:1087–1093` reads the table and passes `$cameras`.

- `resources/views/modules/cctv.blade.php:66` — every camera's "Stream Health" is a hardcoded
  `badge-success` **"Online"**, whatever the row says.
- `resources/views/modules/cctv.blade.php:87` — every tile on the video wall carries a hardcoded red
  **"LIVE"** badge with a pulsing dot.
- `resources/views/modules/cctv.blade.php:92` — every tile states **"RTSP High Bitrate · 1080p 30 FPS"**;
  `:65` and `:92` default resolution to `'1080p'`.
- There is **no `<img>`, `<video>` or `<iframe>` in the file** — the "feed" is a `fa-video-slash` icon on a
  gradient (`:89–96`) with `now()` stamped in the corner (`:94`) to look like a running timecode.
- `resources/views/modules/cctv.blade.php:67` — the "Configure" button has no handler and no form.
- The third tab, "Recording Logs" (`:34`), has **no data source** — no `$logs` is passed, and the `@else`
  at `:79` silently falls through to the video wall, so the tab appears to work and shows the wrong screen.

### 36. `alumni` — Alumni · partially wired

**The real module is complete**: `…160000_create_alumni_management_tables.php`, `alumni`, `alumni_events`,
`alumni_event_rsvps`, `alumni_settings` with the `Alumnus`, `AlumniEvent`, `AlumniEventRsvp`,
`AlumniSetting` models, and `AlumniController` (1,058 lines, 17 GET / 20 write) — directory, events, an
event desk with walk-in registration, RSVPs, contributions and CSV export.

**Legacy facade at `modules.alumni`** (`ModulesController@alumni:1099`, reading the modelless, seeded-only
`alumni_members`), still in the sidebar:

- `resources/views/modules/alumni.blade.php:57` — `{{ count($members) > 0 ? count($members) : 240 }}` — **240 alumni** on an empty table
- `resources/views/modules/alumni.blade.php:68` — "Industry Placement: **85%**" (literal)
- `resources/views/modules/alumni.blade.php:79` — "Countries Represented: **14**" (literal)
- `resources/views/modules/alumni.blade.php:90` — "**180**" (literal)
- `resources/views/modules/alumni.blade.php:224` — `<button type="button" … data-dismiss="modal">Save Alumni</button>`; the view has **zero `<form>` elements**

### 37. `labs` — Labs · partially wired

**The real module is complete**: `…170000_create_labs_management_tables.php`, `lab_profiles`, `lab_items`,
`lab_batches`, `lab_batch_students`, `lab_sessions`, `lab_incidents`, `lab_issues` with models, and
`LabController` (1,141 lines, 16 GET / 19 write).

**Fabricated writes and reads** in `LabController`:

- `app/Http/Controllers/LabController.php:239` — `'qty' => $request->qty ?? 10` — an item issued without a
  quantity is recorded as **10 units**
- `app/Http/Controllers/LabController.php:240` — `'stock_in_store' => $inv->stock_quantity ?? 20` — stock
  that is not known is recorded as **20**
- `app/Http/Controllers/LabController.php:287` — `$stationsInLab = $selectedLab->stations_count ?? 20;` —
  a lab with no station count is planned as having **20 workstations**
- `app/Http/Controllers/LabController.php:99` — `'seats_count' => $room->capacity ?? 30`

**Orphan facade**: `ModulesController@labs:1112` reads the modelless, seeded-only `lab_records` but is no
longer routed (`routes/web.php:1062` points `modules.labs` at `LabController@index`). The view survives:
`resources/views/modules/labs.blade.php:67` (`count($labs) > 0 ? … : 4`), `:78`
(`sum('equipment_count') > 0 ? … : …`), `:267` (`data-dismiss="modal">Save Lab`).

### 38. `canteen` — Canteen · partially wired

The real module is one of the three calibration points: 15 tables with their own migration, 15 models,
service classes, 24 GET / **37 write** routes, POS with tender breakdown, wallets, shifts, settlements,
refunds, leavers and accounts posting, plus feature tests.

**The sidebar's canteen link still lands on the facade.**

- `routes/web.php:565` — `GET /school/canteen`, named **`canteen.index`**, points at
  `ModulesController@canteen:1134`, not at `CanteenController`. (`routes/web.php:1063` does the right thing
  and redirects `modules.canteen` to `canteen.dashboard`; `canteen.index` was missed.)
- `app/Http/Controllers/ModulesController.php:1140–1145` joins
  `canteen_transactions` to `canteen_wallets` and selects `canteen_wallets.user_name` — a column from the
  **legacy** `…124317…:299` definition, not from the real canteen suite.
- `resources/views/modules/canteen.blade.php:131` — the POS product button is
  `onclick="alert('Added {{ $p->name }} to bill…')"`
- `resources/views/modules/canteen.blade.php:169` — the checkout button is
  `onclick="alert('POS Terminal ready. Please add items to complete t…')"`

So a cashier who follows the sidebar reaches a POS that cannot take money, while the real one
(`canteen.pos`) sits one route away.

### 39. `courses` — Online Courses · partially wired

The real module is large and genuine: `…190000_create_online_courses_and_lms_tables.php`, `courses` plus
12 `course_*` tables with models, `CourseController` (1,109 lines, 17 GET / **26 write**) — catalogue,
sections, lessons, progress, quizzes, discussions, coupons, orders with receipts, refunds, certificates,
settings (`CourseSetting::set`, `:1063`) and accounts posting (`:1071`). `ModuleDashboardsRenderTest`
already removed the `?: 40` / `?: 26` fallbacks from the dashboard figures.

**Faked reads that remain**

- `app/Http/Controllers/CourseController.php:66–72` — `$dropOffLessons`, the dashboard's **"Where learners
  stop (Drop-off analysis)"** panel, is a hardcoded array of five named lessons with counts:
  "Balancing equations — 5 rules" (5), "Loops cheat sheet (PDF)" (4), "Lists and functions" (3),
  "Refraction of light" (3), "What is Python? (in 100 seconds)" (2). Those lesson and course titles are
  demo data; the panel reports drop-off for courses the school does not have. `course_lesson_progress` is a
  real table that could answer this.
- `resources/views/courses/dashboard.blade.php:54–63` — `$chartWeeks`, the **"Learning hours per week ·
  Past 8 weeks"** bar chart, is eight hardcoded values against eight hardcoded dates
  (14 Sep → 02 Nov: 4.2, 6.8, 9.4, 12.1, 8.5, 5.2, 3.1, 6.4 h). The bar heights at `:67` are computed from
  those literals.
- `resources/views/courses/_header.blade.php:34` —
  `CourseEnrolment::whereIn('status', ['overdue','at_risk'])->count() ?: 14` — the "needs attention" badge
  in the module header shows **14** whenever the real count is zero, on every courses page.

**Orphan facade**: `ModulesController@courses:1153` reads the modelless, seeded-only `online_courses` but is
unrouted (`routes/web.php:1064` redirects `modules.courses` to `courses.dashboard`). The view survives:
`resources/views/modules/courses.blade.php:72` ("1"), `:83` ("40"), `:94` (`count($courses) > 0 ? … : 6`),
`:105` ("26%"), `:210` (`data-dismiss="modal">Publish Course`).

### 40. `reports` — Reports & Analytics · **read-only mock**

**No table. No model. No query.** `ModulesController@reports:1165–1169` passes only `School::first()`.

- `resources/views/modules/reports.blade.php:24–29` — the page is a literal array of five report tiles,
  each with a prose description of analytics it does not compute ("Subject-wise bell curves, toppers
  ledger, fail remediation lists", "Attendance heatmaps", "statutory PF/ESI deduction summaries") and a
  `url` that simply links to another module's index page. Nothing is aggregated, exported or charted.
- `resources/views/modules/reports.blade.php:15` — the header button is
  `onclick="alert('Exporting Master Institutional Audit Package (E…')"`.

It works as a navigation page; it is not an analytics module. Note that real, working exports do exist
elsewhere — `AlumniController:457`, `AssetManagementController:943`, `ComplianceController:344`/`:375`,
`CourseController:661`, `LabController:1050`/`:1093`, `QrAttendanceController:449`/`:535`,
`SurveyController:496`, `BiometricDeviceController:315` all stream genuine CSVs. They are just not reachable
from here.

---

## 4. Cross-cutting findings

### 4a. There is no outbound integration of any kind

`grep -rl "Http::\|Mail::\|Notification::\|Twilio\|msg91\|gupshup" app/` matches **one file**:
`app/Providers/EventServiceProvider.php` (a framework stub). There is no HTTP client call, no mailer, no
queue worker and no SDK anywhere in the application.

Every screen that claims to send, sync or integrate is therefore a facade by construction:

| Claim | Where | Reality |
|---|---|---|
| SMS / WhatsApp / email broadcasts | `CommunicateController@broadcastSend:276` | writes a row, debits the wallet, sends nothing |
| Birthday / festival greetings | `EngagementController:297, :372, :442` | writes a dispatch row with `status => 'Sent'` |
| Razorpay wallet top-up | `CommunicateController@commsTopup:697` | credits the wallet, takes no payment |
| Biometric device commands, ping, template push | `BiometricDeviceController:166, :206, :225` | canned strings, `28ms`, nothing persisted |
| Zoom / Meet live classes | `ModulesController@storeLiveClass:49` | `https://zoom.us/j/` + `rand()` |
| Bus GPS telemetry | `TransportController:76`, `transport/live.blade.php` | one fixed coordinate pair, hardcoded "On Time" |
| CCTV RTSP streams | `modules/cctv.blade.php:89` | an icon on a gradient |
| "5 integrations Active" | `modules/apps_center.blade.php:72` | a literal array |

Payment *in* is the exception and is real: `ExternalPaymentController`, `GatewayWebhookController`,
`gateway_events` and `online_payments` handle challans and gateway callbacks against real tables.

### 4b. The `?: literal` / `?? literal` fabrication pattern

`ModuleDashboardsRenderTest` was written to kill this pattern on 22 dashboards. It survives on screens the
test does not list. Complete inventory of cases that fabricate a **figure a user would read as data**:

| Location | Fabrication |
|---|---|
| `resources/views/modules/assets.blade.php:57, :68, :79` | 47 assets, ₹43,90,400, ₹22,71,210 |
| `resources/views/modules/alumni.blade.php:57` | 240 alumni |
| `resources/views/modules/courses.blade.php:94` | 6 courses |
| `resources/views/modules/labs.blade.php:67, :78` | 4 labs, equipment count |
| `resources/views/courses/_header.blade.php:34` | 14 enrolments needing attention |
| `resources/views/students/dashboard.blade.php:123` | 25 students per class |
| `resources/views/classrooms/plan.blade.php:79` | 25 students per section |
| `resources/views/hpc/show_card.blade.php:283, :285, :290, :292` | 20/22 days per month, 230/240 total |
| `resources/views/hpc/preview_card.blade.php:134, :158, :160` | 95.8%, 230, 20 |
| `resources/views/hpc/colour_card.blade.php:101` | 95.8% attendance |
| `resources/views/academics/sections.blade.php:91` | "40 seats" for a section with no capacity |
| `app/Http/Controllers/LabController.php:239, :240, :287` | qty 10, stock 20, 20 stations |
| `app/Http/Controllers/StaffController.php:105, :107, :112` | B.Ed, ₹30,000 salary |
| `app/Http/Controllers/ModulesController.php:818, :819` | blood group O+, phone 9876543210 |

Not fabrications (configuration defaults pre-filling an editable form field, or a documented unit):
`canteen/settings.blade.php:24–40`, `courses/settings.blade.php:39–69`, `courses/edit.blade.php:711–759`,
`transport/fee_settings.blade.php:74, :90`, `modules/id_cards.blade.php:163, :164` (CR80 card dimensions),
`AcademicsController:209`, `OnlineExamController:132, :133`, `OsmController:264`, `HpcController:134`.

### 4c. Literal arrays standing in for tables

| Location | What it fakes | Table that could back it |
|---|---|---|
| `resources/views/modules/apps_center.blade.php:72` | 5 "Active" integrations | — (none) |
| `resources/views/modules/reports.blade.php:24` | 5 analytics reports | — (aggregate queries) |
| `resources/views/modules/engagement.blade.php:89` | 5 card designs | `engagement_designs` ✓ exists |
| `resources/views/help_center/categories.blade.php:133` | 8 categories, 24 articles | `kb_categories`, `kb_articles` ✓ exist |
| `resources/views/compliance/fields.blade.php:69, :116` | 13 statutory field settings | — (none; this is why saving fails) |
| `resources/views/classrooms/usage.blade.php:55` | weekly room utilisation | `timetables`, `room_bookings` ✓ exist |
| `resources/views/courses/dashboard.blade.php:54` | 8 weeks of learning hours | `course_lesson_progress` ✓ exists |
| `app/Http/Controllers/CourseController.php:66` | 5 drop-off lessons | `course_lesson_progress` ✓ exists |

Legitimate reference data, **not** findings: `HpcController:96, :104` (NEP domains and pedagogies),
`SurveyController:87, :140` (survey templates, which are instantiated into real rows),
`ComplianceController:177, :230` (statutory document catalogue, joined against real uploads),
`cbc/dashboard.blade.php:179` (an explainer comparing CBC to traditional assessment),
`lesson_plans/*`, `ptm/*`, `fees/discounts.blade.php:7` (status→CSS-class maps), everything under
`resources/views/site/` (page-section maps for the public website), `*/guide.blade.php` (documentation).

### 4d. Form plumbing is sound

Of 662 `<form>` elements, **none** has a missing, `#` or `javascript:void(0)` action that is never
assigned, and **none** posts to a GET-only route. The 24 forms with an empty or absent `action` are all
modal forms whose target is set by JavaScript from a `data-*` attribute, and all resolve to real write
routes (verified individually, including `public/js/collect-fees.js:652, :665` for the two fee modals and
`$().attr('action', …)` for the two hostel modals).

Of 947 `route('…')` names used in views, four were not registered: `biometric.create` (§16) and
`cbc.competencies.create` (§9), **both now fixed** and guarded by
`tests/Feature/RoutesResolveTest.php::test_every_route_name_used_in_a_view_is_registered`; plus
`register` (`resources/views/welcome.blade.php:33`, the unused Laravel starter page, which guards its own
link with `@if (Route::has('register'))` at `:32`, so it is harmless) and `page` (a false positive —
`request()->route('page')` reads a route *parameter*).

So where UI is dead, it is dead by `onclick="alert()"`, by `type="button" data-dismiss="modal"`, or by a
missing modal — never by a mis-wired form.

---

## 5. What to implement first

Ordered by harm, then by effort. The first three are not "unfinished features" — they are screens that
make a factual claim about the real world which is false, and someone will act on it.

> **Status, 2026-12-03:** items 1–6 are fixed. `tests/Feature/NoFabricatedOperationsTest.php` (14 tests)
> guards them — one case per defect, plus two whole-route-table checks that would have caught §2a:
> `test_every_route_points_at_a_real_controller_method()` and
> `test_every_declared_route_name_is_registered()`. Items 7–14 below are untouched.

1. ~~**Stop charging for messages that are never sent.**~~ **Done, 2026-12-03.**
   `CommunicateController@broadcastSend` no longer debits the wallet and writes no `comms_transactions`
   row; it stores `status => 'Queued'` with all four counters at 0 and tells the user plainly that nothing
   was sent and nothing was charged. `broadcastResend` likewise queues instead of charging, and
   `commsTopup` records the top-up as manual (`payment_gateway => null`, reference `MANUAL_<timestamp>`)
   rather than as a Razorpay payment. `broadcast_history.blade.php` prints `—` for the delivery metrics of
   a queued send and shows its real status instead of a hardcoded "Completed" badge — the counters stay 0
   in the database because the columns are `NOT NULL` and doctrine/dbal is absent, so the view, not the
   schema, carries the distinction. `EngagementController`'s three dispatch writes now store
   `dispatched_at => null, status => 'Queued'`, and `engagement/birthdays.blade.php` prints `—` rather
   than "Just now".
2. ~~**Stop printing invented attendance on a child's progress card.**~~ **Done, 2026-12-03.**
   `HpcController` now counts the real register: `attendanceFor()` reads the student's `attendances` rows
   for the session's date range, de-duplicates by day, groups them per month in PHP (a date function would
   have to be written per database engine) and returns `null` for every figure when nothing is marked —
   the same convention `DashboardMetrics` uses. `generateCards()` stores that instead of the literal
   `['total_working' => 220, 'total_present' => 210, 'percentage' => 95.4]`, and `showCard`, `previewCard`
   and `colourCard` recount it for cards generated earlier. All four view literals (`?? 20`, `?? 22`,
   `?? 230`, `?? 240`) now print `—`, and the preview card labels an unmarked card "(not marked)".
3. ~~**Stop writing invented salary and bank details for staff.**~~ **Done, 2026-12-03.**
   `StaffController@store` no longer invents ₹30,000, a qualification, "State Bank of India" or an
   `'SBI-' . rand(…)` account number: unsupplied fields are stored as null, `basic_salary` defaults to 0,
   and a `staff_salaries` row is created **only** when a salary was actually entered — with
   `total_allowances`/`total_deductions` at 0 and `net_salary` equal to the basic, instead of a 35%
   allowance nobody authorised. `updateStaffSalary` stores a missing `bank_name` as null.
   `payment_method` still defaults to "Bank Transfer" because the column is `NOT NULL` and it describes
   the school's disbursement method, not a fact about the person.
4. ~~**Stop reporting biometric devices as online and synced when nothing was contacted.**~~ **Done, 2026-12-03.**
   `executeCommand` now queues (`status => 'pending'`, `response => null`) and no longer touches
   `last_sync_at` or `online_status`, so no device is reported as freshly synced by a button press; the
   control panel's copy says so. `ping()` became a genuine capability rather than a deletion: it opens a
   real TCP connection to the device's IP and port (4370 by default, the usual ZKTeco port) with a 2-second
   timeout, reports the measured latency on success, and on failure logs a warning, marks the device
   `offline` and returns `latency_ms => null` instead of the literal 28 ms. `importTemplates` validates and
   stores the uploaded file and states that nothing was pushed to hardware; `exportTemplates` drops the
   invented `BIO_TPL_STF_<id>` template blobs and labels what the roster actually contains.
5. ~~**Fix the two routes that 500 and the two that throw.**~~ **Done, 2026-12-02.**
   `routes/web.php:561` (`surveys.index` → missing method) was the one URL that really 500'd, and now
   serves `SurveyController@index`. `management/attendance_devices.blade.php:49` now calls
   `biometric.devices.create` and `management/hpc_cbc.blade.php:91` now calls `cbc.competencies`; both
   management-hub cards threw `RouteNotFoundException` on an empty database, which is the state a new
   school is in. `routes/web.php:560` (`osm.index` → missing method) turned out never to throw — it was
   shadowed by a duplicate registration; see the corrected §2a. It is now a single declaration pointing at
   `OsmController@dashboard`. Guarded by `tests/Feature/RoutesResolveTest.php` (3 tests), which covers the
   first two classes of fault but **not** duplicate method+URI registrations — §2a explains why.
   That remaining gap is closed by `test_every_declared_route_name_is_registered()`, added with item 6.
6. ~~**Point `canteen.index` at the real canteen.**~~ **Done, 2026-12-03 — and the finding was wrong.**
   `/school/canteen` was *already* serving the real `CanteenController@dashboard`. Laravel keys its route
   table on method+URI, so the real canteen group's `/` registration silently **replaced** the facade
   declaration; `canteen.index` was not merely pointing at the wrong screen, it had been discarded and did
   not resolve at all. Same mistake as the original §2a reading of `osm.index`. The facade was therefore
   unreachable, but only by accident of declaration order — moving the canteen group would have brought it
   back. So: the dead declaration is gone, and with it `ModulesController@canteen` and
   `resources/views/modules/canteen.blade.php` (261 lines, two `alert()` POS buttons), both of which
   nothing referenced.

   Checking for the same fault elsewhere turned up four more cases, all now fixed:
   - `transport.index` and `hostel.index` (`routes/web.php:581–582`) were likewise discarded —
     `/school/transport` already reaches `TransportController@dashboard` and `/school/hostel` reaches
     `HostelController@dashboard`. Both aliases removed.
   - `assessment.assessments.update`, `survey.update` and `feedback.update` each claimed `POST` on the
     same URI as their `destroy` sibling, so for `POST` the **destroy** route won and update's POST entry
     vanished. Every edit form spoofs `PUT`, so nothing broke — but one edit form written without
     `@method('PUT')` and a save would have deleted the record. The three are now plain `Route::put`.

   Guarded by `test_every_declared_route_name_is_registered()`, which reads the `->name()` declarations
   out of `routes/web.php` and asserts each one resolves — the check §5.5 noted was missing, and the only
   way to catch this class of fault, since the discarded route leaves no trace in the route collection.
7. **Retire the legacy facade layer.** Delete or repoint the nine sidebar links that still reach
   `ModulesController` facades over modules that are already real — `modules.inventory`, `modules.transport`,
   `modules.assets`, `modules.alumni`, `modules.communicate`, `modules.engagement`, plus the aliases
   `library.index`, `cctv.index`, `certificates.index` (`transport.index` and the canteen facade are
   already gone — see item 6). Then delete the 14 orphan views
   in §2b, `ModulesController@{inventory, transport, assets, alumni, communicate, hostel, helpCenter, labs,
   courses}` (`@canteen` is already deleted), and the legacy tables `asset_items`, `alumni_members`, `online_courses`,
   `lab_records`, `compliance_items` once nothing reads them. This removes the single largest source of
   fabricated figures in one change and shrinks `ModulesController` by roughly half.
8. **Make the two no-op compliance writes real or remove the buttons.**
   `ComplianceController@updateFields:147` and `@runValidator:323` both return a success message and save
   nothing. `updateFields` needs a settings table (the field registry is hardcoded at
   `compliance/fields.blade.php:69, :116`); `runValidator` needs to write `compliance_validation_findings`,
   which already exists and is already read. Also stop `storeDocument:206, :207` claiming a verified PDF
   when no file was uploaded.
9. **Build the library, or remove it.** Three tables exist with no model, no controller and **no write
   route**, while the registry grants full CRUD and makes it a teacher default. Both forms are
   `onsubmit=alert()` (`modules/library.blade.php:361, :433`), as are return and barcode printing
   (`:191, :325`). This is the largest genuinely missing module; a `LibraryController` plus models over the
   existing schema would finish it.
10. **Compute room usage.** `classrooms/usage.blade.php:55` shows every room the same six hardcoded rates,
    and `:14, :20, :26` are literal KPIs. `timetables`, `time_slots` and `room_bookings` already hold what
    this screen claims to show.
11. **Make OSM ingest real.** `OsmController@uploadSheets:278` ignores the upload and invents five papers
    with fake filenames and `rand(8,24)` pages. Store the file, split it, and map by the anonymous code.
12. **Replace the remaining fabricated figures** in the `?:`/`??` table in §4b, and the literal arrays in
    §4c that already have tables behind them (`engagement_designs`, `kb_categories`/`kb_articles`,
    `course_lesson_progress` twice).
13. **Decide about the declared-but-absent features.** Help Center "support tickets"
    (`config/modules.php` describes them; nothing exists), GPS tracking (`transport/live.blade.php`,
    `tracking.blade.php` — the columns exist but only one fixed coordinate is ever written), CCTV streams,
    certificate generation, and the Apps Center integrations. Each is a module whose registry entry
    promises more than the schema can deliver; either build it or narrow the registry entry and the
    sidebar.
14. **Extend the guard tests.** `ModuleDashboardsRenderTest::dashboards()` lists 22 routes. The
    fabrications above live mostly on the other screens. Worth adding: `modules.assets`, `modules.alumni`,
    `modules.transport`, `modules.courses`, `modules.library`, `modules.cctv`, `modules.apps`,
    `modules.live-classes`, `modules.communicate`, `classrooms.usage`, `students.dashboard`, and the three
    HPC card views, each with the literals named in §4b as forbidden strings.

    The route half of this is **done**: `tests/Feature/RoutesResolveTest.php` asserts that every registered
    route resolves to an existing controller method, that every `route()` name used in a Blade view is
    registered, and that the three repaired screens open on an empty database. It would have caught the
    `surveys.index`, `biometric.create` and `cbc.competencies.create` faults. It does **not** catch
    duplicate method+URI registrations (the `osm.index` case) — §2a explains why that needs the routes file
    parsed rather than the route table inspected, and why the first attempt was abandoned.
