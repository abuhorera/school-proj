<?php

namespace App\Http\Controllers;

use App\Services\SystemUpdateService;
use App\Support\ModuleAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Admin panel ZIP System Updater (/school/settings/updates).
 * Guarded by 'settings.manage' in config/permissions.php and unrestricted admin check.
 */
class SystemUpdateController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(config('updater.enabled', true), 403, 'System updates are disabled in configuration.');

            $user = $request->user();
            if (config('updater.superadmin_only', false)) {
                abort_unless($user && $user->role_key === 'SUPERADMIN', 403, 'Only Platform Owners (Superadmin) can apply system updates.');
            } else {
                abort_unless(ModuleAccess::isUnrestricted($user), 403, 'Only a school administrator can access system updates.');
            }

            return $next($request);
        });
    }

    public function index(Request $request, SystemUpdateService $service)
    {
        $currentVersion = $service->currentVersion();
        $history = $service->history();

        $checks = [
            'zip_extension' => class_exists(ZipArchive::class),
            'app_writable' => is_writable(base_path('app')),
            'views_writable' => is_writable(resource_path('views')),
            'routes_writable' => is_writable(base_path('routes')),
            'migrations_writable' => is_writable(database_path('migrations')),
            'storage_writable' => is_writable(storage_path('app')),
        ];

        $staged = $request->session()->get('staged_update');

        return view('settings.updates', compact(
            'currentVersion',
            'history',
            'checks',
            'staged'
        ));
    }

    public function inspect(Request $request, SystemUpdateService $service)
    {
        $maxKb = (int) config('updater.max_zip_kb', 51200);
        $request->validate([
            'package' => "required|file|mimes:zip|max:{$maxKb}",
        ]);

        $stagingDir = storage_path('app/update-staging');
        File::ensureDirectoryExists($stagingDir);

        // Clean stale staging archives older than 2 hours
        foreach (File::glob($stagingDir . DIRECTORY_SEPARATOR . '*.zip') ?: [] as $oldZip) {
            if (@filemtime($oldZip) < now()->subHours(2)->getTimestamp()) {
                @unlink($oldZip);
            }
        }

        $token = Str::uuid()->toString();
        $storedPath = $stagingDir . DIRECTORY_SEPARATOR . $token . '.zip';
        $request->file('package')->move($stagingDir, $token . '.zip');

        try {
            $inspection = $service->inspectPackage($storedPath);
        } catch (\Throwable $e) {
            @unlink($storedPath);
            throw $e;
        }

        $request->session()->put('staged_update', [
            'token' => $token,
            'filename' => $request->file('package')->getClientOriginalName(),
            'version' => $inspection['version'],
            'current_version' => $inspection['current_version'],
            'notes' => (string) ($inspection['manifest']['release_notes'] ?? $inspection['manifest']['notes'] ?? ''),
            'files' => $inspection['files'],
            'migrations' => $inspection['migrations'],
            'warnings' => $inspection['warnings'],
        ]);

        return redirect()
            ->route('settings.updates')
            ->with('info', "Package v{$inspection['version']} verified (" . count($inspection['files']) . ' files). Review and click Apply Update to deploy.');
    }

    public function apply(Request $request, SystemUpdateService $service)
    {
        $validated = $request->validate([
            'staging_token' => 'required|string',
        ]);

        $safeToken = preg_replace('/[^a-zA-Z0-9\-]/', '', $validated['staging_token']);
        $stagedPath = storage_path('app/update-staging/' . $safeToken . '.zip');

        if (!is_file($stagedPath)) {
            $request->session()->forget('staged_update');
            return redirect()->route('settings.updates')
                ->withErrors(['package' => 'Staged update package expired or missing. Please upload the ZIP again.']);
        }

        try {
            $record = $service->applyPackage($stagedPath, auth()->id());
        } finally {
            @unlink($stagedPath);
            $request->session()->forget('staged_update');
        }

        return redirect()
            ->route('settings.updates')
            ->with('success', "Updated successfully from v{$record['previous_version']} to v{$record['version']} ({$record['files_count']} files applied).");
    }

    public function rollback(Request $request, SystemUpdateService $service)
    {
        $validated = $request->validate([
            'backup_file' => 'required|string|max:255',
        ]);

        $res = $service->rollback($validated['backup_file'], auth()->id());

        return redirect()
            ->route('settings.updates')
            ->with('success', "Rolled back to v{$res['restored_version']} ({$res['restored_files']} restored, {$res['removed_files']} removed).");
    }

    public function downloadManifestSample(SystemUpdateService $service)
    {
        $current = $service->currentVersion();
        $parts = explode('.', explode('-', $current)[0]);
        $nextPatch = count($parts) === 3
            ? "{$parts[0]}.{$parts[1]}." . ((int) $parts[2] + 1)
            : '1.0.1';

        $sample = json_encode([
            'version' => $nextPatch,
            'min_version' => $current,
            'release_notes' => 'Describe new features and bug fixes included in this release.',
            'run_migrations' => true,
            'files_prefix' => 'files/',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        return response($sample, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="manifest.json"',
        ]);
    }
}
