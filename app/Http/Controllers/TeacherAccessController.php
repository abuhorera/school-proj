<?php

namespace App\Http\Controllers;

use App\Models\PermissionPreset;
use App\Models\Staff;
use App\Models\User;
use App\Models\UserModulePermission;
use App\Support\ModuleAccess;
use App\Support\Modules;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Teacher role & access management (admin panel).
 *
 * An admin decides, per teacher, which modules they can open and what they may
 * do inside each one. Grants are enforced by EnsureModuleAllowed on every
 * /school route and by the @module directive in the sidebar, so a teacher sees
 * only what has been granted.
 *
 * Every screen here is behind the 'teachers.permissions' ability
 * (config/permissions.php), which only '*' roles hold.
 */
class TeacherAccessController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(ModuleAccess::isUnrestricted($request->user()), 403,
                'Only a school admin can change who may open which module.');

            return $next($request);
        });
    }

    // ───────────────────────────── teacher list ─────────────────────────────

    public function index(Request $request)
    {
        PermissionPreset::syncSystemPresets();

        $managedRoles = config('modules.managed_roles', ['TEACHER']);

        $users = User::query()
            ->whereIn('role', $managedRoles)
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->input('q') . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when($request->input('access') === 'custom', fn ($q) => $q->where('module_access_mode', 'custom'))
            ->when($request->input('access') === 'inherit', fn ($q) => $q->where('module_access_mode', '!=', 'custom'))
            ->when($request->input('access') === 'none', fn ($q) => $q
                ->where('module_access_mode', 'custom')
                ->whereDoesntHave('modulePermissions'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        // Staff records are matched by user_id so the list can show employee id
        // and designation next to the login.
        $staff = Staff::whereIn('user_id', $users->pluck('id'))->get()->keyBy('user_id');

        $summaries = [];
        foreach ($users as $user) {
            $matrix = ModuleAccess::matrixFor($user);
            $summaries[$user->id] = [
                'modules' => count(array_filter($matrix, fn ($f) => $f['view'])),
                'writes' => count(array_filter($matrix, fn ($f) => $f['create'] || $f['edit'] || $f['delete'])),
                'deletes' => count(array_filter($matrix, fn ($f) => $f['delete'])),
            ];
        }

        return view('management.teacher_access.index', [
            'users' => $users,
            'staff' => $staff,
            'summaries' => $summaries,
            'presets' => PermissionPreset::orderBy('name')->get(),
            'totalModules' => count(Modules::keys()),
            'roleTemplateConfigured' => ModuleAccess::roleTemplateIsConfigured('TEACHER'),
            'filters' => $request->only('q', 'access'),
        ]);
    }

    // ──────────────────────────── matrix editor ─────────────────────────────

    public function edit(Request $request, User $user)
    {
        $this->assertManageable($user);
        PermissionPreset::syncSystemPresets();

        return view('management.teacher_access.edit', [
            'user' => $user,
            'staff' => Staff::where('user_id', $user->id)->first(),
            'matrix' => ModuleAccess::matrixFor($user),
            'grouped' => Modules::grouped(),
            'actions' => config('modules.actions'),
            'presets' => PermissionPreset::orderBy('name')->get(),
            'roleMatrix' => ModuleAccess::roleMatrix($user->role_key),
            'peers' => User::whereIn('role', config('modules.managed_roles', ['TEACHER']))
                ->where('id', '!=', $user->id)
                ->where('module_access_mode', 'custom')
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'grantedBy' => UserModulePermission::where('user_id', $user->id)
                ->with('grantedBy:id,name')
                ->latest('updated_at')
                ->first(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->assertManageable($user);

        $matrix = $this->matrixFromRequest($request);

        DB::transaction(function () use ($user, $matrix, $request) {
            ModuleAccess::saveUserMatrix($user, $matrix, $request->user()->id);
        });

        $open = count(array_filter($matrix, fn ($f) => !empty($f['view'])));

        return redirect()
            ->route('teacher-access.edit', $user)
            ->with('success', "Saved. {$user->name} can now open {$open} "
                . Str::plural('module', $open) . '.');
    }

    /** Hand the account back to the role template. */
    public function resetToRole(Request $request, User $user)
    {
        $this->assertManageable($user);

        ModuleAccess::resetUserToRole($user);

        return redirect()
            ->route('teacher-access.edit', $user)
            ->with('success', "{$user->name} now follows the "
                . config('permissions.labels.' . $user->role_key, $user->role_key)
                . ' role template.');
    }

    /** Apply a preset to one teacher. */
    public function applyPreset(Request $request, User $user)
    {
        $this->assertManageable($user);

        $data = $request->validate(['preset_id' => 'required|exists:permission_presets,id']);
        $preset = PermissionPreset::findOrFail($data['preset_id']);

        ModuleAccess::saveUserMatrix($user, $preset->matrix(), $request->user()->id);

        return redirect()
            ->route('teacher-access.edit', $user)
            ->with('success', "Applied the “{$preset->name}” preset to {$user->name}.");
    }

    /** Copy another teacher's access onto this one. */
    public function copyFrom(Request $request, User $user)
    {
        $this->assertManageable($user);

        $data = $request->validate(['source_id' => 'required|exists:users,id|different:' . $user->id]);
        $source = User::findOrFail($data['source_id']);
        $this->assertManageable($source);

        ModuleAccess::saveUserMatrix($user, ModuleAccess::matrixFor($source), $request->user()->id);

        return redirect()
            ->route('teacher-access.edit', $user)
            ->with('success', "Copied {$source->name}'s access onto {$user->name}.");
    }

    /** Suspend or restore a login without deleting the account. */
    public function toggleActive(Request $request, User $user)
    {
        $this->assertManageable($user);

        $user->forceFill(['is_active' => !$user->is_active])->save();

        return back()->with('success', $user->is_active
            ? "{$user->name} can sign in again."
            : "{$user->name} is suspended and cannot sign in.");
    }

    // ───────────────────────── bulk apply to many ──────────────────────────

    public function bulkApply(Request $request)
    {
        $data = $request->validate([
            'preset_id' => 'required|exists:permission_presets,id',
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'exists:users,id',
        ]);

        $preset = PermissionPreset::findOrFail($data['preset_id']);
        $users = User::whereIn('id', $data['user_ids'])
            ->whereIn('role', config('modules.managed_roles', ['TEACHER']))
            ->get();

        DB::transaction(function () use ($users, $preset, $request) {
            foreach ($users as $user) {
                ModuleAccess::saveUserMatrix($user, $preset->matrix(), $request->user()->id);
            }
        });

        return redirect()
            ->route('teacher-access.index')
            ->with('success', "Applied “{$preset->name}” to {$users->count()} "
                . Str::plural('teacher', $users->count()) . '.');
    }

    // ───────────────────────── role template editor ────────────────────────

    public function roleDefaults(Request $request)
    {
        $role = strtoupper($request->input('role', 'TEACHER'));
        abort_unless(in_array($role, config('modules.managed_roles', ['TEACHER']), true), 404);

        return view('management.teacher_access.role_defaults', [
            'role' => $role,
            'roleLabel' => config('permissions.labels.' . $role, $role),
            'matrix' => ModuleAccess::roleMatrix($role),
            'grouped' => Modules::grouped(),
            'actions' => config('modules.actions'),
            'isConfigured' => ModuleAccess::roleTemplateIsConfigured($role),
            'inheritingCount' => User::where('role', $role)
                ->where('module_access_mode', '!=', 'custom')
                ->count(),
        ]);
    }

    public function updateRoleDefaults(Request $request)
    {
        $role = strtoupper($request->input('role', 'TEACHER'));
        abort_unless(in_array($role, config('modules.managed_roles', ['TEACHER']), true), 404);

        $matrix = $this->matrixFromRequest($request);

        DB::transaction(fn () => ModuleAccess::saveRoleMatrix($role, $matrix));

        $count = User::where('role', $role)->where('module_access_mode', '!=', 'custom')->count();

        return redirect()
            ->route('teacher-access.role-defaults', ['role' => $role])
            ->with('success', "Saved the role template. {$count} "
                . Str::plural('account', $count) . ' following it changed too.');
    }

    // ──────────────────────────────── presets ───────────────────────────────

    public function presets()
    {
        PermissionPreset::syncSystemPresets();

        return view('management.teacher_access.presets', [
            'presets' => PermissionPreset::with('creator:id,name')->orderBy('name')->get(),
            'grouped' => Modules::grouped(),
            'actions' => config('modules.actions'),
        ]);
    }

    public function storePreset(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'description' => 'nullable|string|max:200',
        ]);

        $matrix = $this->matrixFromRequest($request);

        $preset = PermissionPreset::create([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'description' => $data['description'] ?? null,
            'modules' => Modules::compactMatrix($matrix),
            'is_system' => false,
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('teacher-access.presets')
            ->with('success', "Created the “{$preset->name}” preset.");
    }

    public function updatePreset(Request $request, PermissionPreset $preset)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'description' => 'nullable|string|max:200',
        ]);

        // The rename form on the list screen posts no grid; only a form that
        // actually carries one may rewrite the preset's modules.
        $changes = [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ];

        if ($request->has('modules')) {
            $changes['modules'] = Modules::compactMatrix($this->matrixFromRequest($request));
        }

        $preset->update($changes);

        return redirect()
            ->route('teacher-access.presets')
            ->with('success', "Updated the “{$preset->name}” preset. Teachers already saved from it are unchanged.");
    }

    public function destroyPreset(PermissionPreset $preset)
    {
        abort_if($preset->is_system, 422, 'Presets that ship with the ERP cannot be deleted.');

        $name = $preset->name;
        $preset->delete();

        return redirect()
            ->route('teacher-access.presets')
            ->with('success', "Deleted the “{$name}” preset.");
    }

    // ──────────────────────────────── helpers ───────────────────────────────

    /**
     * Read the checkbox grid into a matrix. Input shape:
     *   modules[exams][view]=1, modules[exams][create]=1, …
     * Anything the module does not support, or that is not in the registry,
     * is dropped — a tampered form cannot grant a module that does not exist.
     */
    private function matrixFromRequest(Request $request): array
    {
        $posted = (array) $request->input('modules', []);
        $matrix = Modules::emptyMatrix();

        foreach ($posted as $module => $flags) {
            if (!Modules::exists($module) || !is_array($flags)) {
                continue;
            }
            foreach (Modules::ACTIONS as $action) {
                $matrix[$module][$action] = !empty($flags[$action]) && Modules::supports($module, $action);
            }
        }

        return $matrix;
    }

    /** Only module-managed, non-admin accounts may be edited here. */
    private function assertManageable(User $user): void
    {
        abort_if(ModuleAccess::isUnrestricted($user), 403,
            'Admin accounts are not module-restricted; change their role instead.');

        abort_unless(
            in_array(Permissions::normaliseRole($user->role), config('modules.managed_roles', ['TEACHER']), true),
            404,
            'This account is not managed by module grants.'
        );
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'preset';
        $slug = $base;
        $n = 2;
        while (PermissionPreset::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }
}
