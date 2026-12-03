# Teacher role & module access

A school admin decides, module by module, what each teacher can open. Anything
not granted disappears from the teacher's sidebar and is refused with a 403 if
they reach for the URL directly.

## The two layers

The ERP now has two independent permission layers. They stack; both must pass.

| Layer | Question it answers | Configured in | Enforced by |
|---|---|---|---|
| **Role abilities** (pre-existing) | May this *role* touch money? | `config/permissions.php` | `EnsureActionAllowed` + Gates |
| **Module grants** (new) | Which *modules* has the admin opened for this *user*? | `config/modules.php` + three tables | `EnsureModuleAllowed` + `@module` |

Granting the Finance module to a teacher does **not** let them collect fees:
the `TEACHER` role holds no `fees.collect` ability, and that check runs first.
The two layers are deliberately separate so money rules cannot be handed out by
accident from the access screen.

## Resolution order

For a signed-in user, in order:

1. **Unrestricted role** (`SUPERADMIN`, `SCHOOL_ADMIN`) — every module, every action.
2. **Unmanaged role** (`ACCOUNTANT`, `CASHIER`) — not module-gated at all;
   `config/permissions.php` alone decides. Finance staff are unaffected by this
   feature.
3. **Managed role on custom access** (`users.module_access_mode = 'custom'`) —
   their own rows in `user_module_permissions`. A module with no row is closed.
4. **Managed role inheriting** — the role template in
   `role_module_permissions`. When the template has no rows for the role, the
   `teacher_default` flags in `config/modules.php` apply, so an install that
   has never visited the screen behaves exactly as it did before.

Which roles are unrestricted and which are managed is set by
`modules.unrestricted_roles` and `modules.managed_roles`.

## Actions

Each grant carries up to four actions. A module declares which of them are
meaningful (CCTV, for instance, is view-only).

| Action | A request gets it when |
|---|---|
| `view` | `GET` / `HEAD` / `OPTIONS` |
| `create` | the route name ends in `store`, `create`, `generate`, `add`, `import`, `duplicate`, `clone` |
| `delete` | the verb is `DELETE`, or the route name ends in `destroy`, `delete`, `remove`, `purge` |
| `edit` | any other `POST` / `PUT` / `PATCH` |

Route names carry the intent far more reliably than the verb alone here, where
almost every write is a `POST`.

**`view` is the floor.** A write grant without `view` would be unreachable, so
saving switches `view` on; clearing `view` clears the writes. Enforced in the
grid's JavaScript, in `ModuleAccess::saveUserMatrix()` and in
`ModuleAccess::allows()`, so neither a tampered form nor a hand-edited row can
produce an inconsistent grant.

## The module registry

`config/modules.php` lists all 40 modules — the 21 management modules and the 19
facility modules that make up the sidebar. Each entry declares its label, icon,
sidebar group, summary, supported actions, teacher default, and the patterns
that map a request to it:

- `controllers` — `Controller@method` patterns, same wildcard syntax as
  `config/permissions.php`. Matched first, because it is unambiguous.
- `routes` — route-name patterns, for aliased and closure routes.
- `uris` — URI patterns, the last resort for the handful of unnamed closure
  routes (`/school/osm`, `/school/library/books`, …).

`TeacherModuleAccessTest::test_every_school_route_maps_to_a_module_or_is_deliberately_open`
fails if a new `/school` route belongs to no module, so a module added later
cannot silently escape the gate. The three routes that are open on purpose —
the dashboard, the audit log and the management hub — are listed in
`modules.always_allowed`.

## Admin screens

All under `/school/teacher-access`, behind the `teachers.permissions` ability
*and* an unrestricted-role check in the controller constructor.

| Screen | Route name | What it does |
|---|---|---|
| Teacher list | `teacher-access.index` | Search and filter teachers, see how many modules each has, bulk-apply a preset |
| Access editor | `teacher-access.edit` | The 40 × 4 grid for one teacher, with filter, group toggles and a "differs from role template" marker |
| Role template | `teacher-access.role-defaults` | The baseline for every inheriting teacher; saving changes them all at once |
| Presets | `teacher-access.presets` | Create, rename and delete reusable grant sets |

The editor also offers: apply a preset, copy another teacher's access, reset to
the role template, and suspend or restore the login.

Six presets ship in `config/modules.php` — Class Teacher, Subject Teacher, Exam
Coordinator, Head of Department, Read Only, No Access. They are copied into
`permission_presets` on first visit (`PermissionPreset::syncSystemPresets()`),
so an admin can tweak them; the copy is skipped if the slug already exists, so
those tweaks survive. Shipped presets cannot be deleted.

Editing a preset does **not** change teachers it was already applied to — a
preset is a starting point that gets flattened into rows, not a live link.
Apply it again to roll a change out.

## Blade directives

```blade
@module('exams')                     {{-- can they see it? --}}
@module('fees', 'accounts')          {{-- any of these? --}}
@moduleAction('students', 'create')  {{-- may they add one? --}}
```

Both are true for admins and for unmanaged roles, so wrapping an existing menu
entry never takes it away from staff. They are registered in
`AppServiceProvider::registerModuleDirectives()`.

Gates are available for controller code: `Gate::allows('module.view', 'exams')`,
and likewise `module.create` / `module.edit` / `module.delete`.

## Sidebar

All 38 treeview groups plus the two plain links (Apps Center, Reports) in
`resources/views/layouts/app.blade.php` are wrapped in `@module`. The section
headers count what the signed-in user actually has rather than the fixed 21 and
19, the MODULES header hides when empty, and a teacher with nothing granted gets
a short note instead of a bare rail.

While wrapping, a pre-existing bug was fixed: `@can('fees.view')` closed after
the Accounts group and `@can('accounts.view')` wrapped nothing, so Accounts was
hidden by the *fees* ability. Each group now sits in its own pair.

## Tables

| Table | Holds |
|---|---|
| `user_module_permissions` | One row per user + module, with the four flags and `granted_by`. Rows that grant nothing are deleted rather than stored. |
| `role_module_permissions` | The role template, one row per role + module. |
| `permission_presets` | Named grant sets; `modules` is JSON of `{module: [actions]}`. |

`users` also gains `module_access_mode` (`inherit` / `custom`),
`module_access_updated_at` and `is_active`. A suspended account keeps its data
but is refused at sign-in by `AuthController::login()`.

All three models use the `Auditable` trait, so every grant change lands in
`audit_logs` with the admin who made it.

## Performance

`ModuleAccess` memoises each user's matrix for the life of the request, so a
page with forty sidebar checks hits the database once. Call
`ModuleAccess::flush()` after writing grants outside the controller (it is
already called by the save helpers).
