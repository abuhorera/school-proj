<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * Validates, backs up, applies, and rolls back versioned ZIP update packages.
 */
class SystemUpdateService
{
    private const SETTING_GROUP = 'system_update';

    public function currentVersion(): string
    {
        try {
            $row = SystemSetting::where('group', self::SETTING_GROUP)
                ->where('key', 'current_version')
                ->first();
            if ($row && trim((string) $row->value) !== '') {
                return trim((string) $row->value);
            }
        } catch (\Throwable) {
            // Early install fallback
        }

        return (string) config('updater.default_version', '1.0.0');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function history(): array
    {
        try {
            $row = SystemSetting::where('group', self::SETTING_GROUP)
                ->where('key', 'history')
                ->first();
            if ($row && $row->value) {
                $decoded = json_decode((string) $row->value, true);
                if (is_array($decoded)) {
                    return array_values($decoded);
                }
            }
        } catch (\Throwable) {
        }

        return [];
    }

    /**
     * Inspects a ZIP update package without modifying any project files.
     *
     * @return array{
     *   manifest: array<string, mixed>,
     *   version: string,
     *   current_version: string,
     *   files: array<int, array{zip_entry: string, target: string, size: int}>,
     *   migrations: array<int, string>,
     *   warnings: array<int, string>
     * }
     */
    public function inspectPackage(string $zipPath): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw ValidationException::withMessages([
                'package' => 'PHP ZipArchive extension is not enabled on this server.',
            ]);
        }

        if (!is_file($zipPath)) {
            throw ValidationException::withMessages([
                'package' => 'Uploaded update package could not be found on disk.',
            ]);
        }

        $zip = new ZipArchive();
        $opened = $zip->open($zipPath);
        if ($opened !== true) {
            throw ValidationException::withMessages([
                'package' => 'Invalid or corrupted ZIP archive.',
            ]);
        }

        try {
            $manifestIndex = $this->findManifestIndex($zip);
            if ($manifestIndex === null) {
                throw ValidationException::withMessages([
                    'package' => 'Update ZIP must include a manifest.json file at its root.',
                ]);
            }

            $rawManifest = $zip->getFromIndex($manifestIndex);
            $manifest = json_decode((string) $rawManifest, true);
            if (!is_array($manifest)) {
                throw ValidationException::withMessages([
                    'package' => 'manifest.json is not valid JSON.',
                ]);
            }

            $newVersion = trim((string) ($manifest['version'] ?? ''));
            if ($newVersion === '' || !preg_match('/^\d+\.\d+\.\d+([\-+][A-Za-z0-9.\-]+)?$/', $newVersion)) {
                throw ValidationException::withMessages([
                    'package' => 'manifest.json must specify a valid semantic version (e.g. 1.2.0).',
                ]);
            }

            $currentVersion = $this->currentVersion();
            if (!version_compare($newVersion, $currentVersion, '>')) {
                throw ValidationException::withMessages([
                    'package' => "Package version ({$newVersion}) must be newer than the installed version ({$currentVersion}).",
                ]);
            }

            if (!empty($manifest['min_version'])) {
                $minVersion = trim((string) $manifest['min_version']);
                if (version_compare($currentVersion, $minVersion, '<')) {
                    throw ValidationException::withMessages([
                        'package' => "This update requires at least version {$minVersion} (current: {$currentVersion}).",
                    ]);
                }
            }

            if ($secret = config('updater.signing_secret')) {
                $sig = trim((string) ($manifest['signature'] ?? ''));
                $expected = hash_hmac('sha256', $newVersion . '|' . ($manifest['release_notes'] ?? ''), (string) $secret);
                if ($sig === '' || !hash_equals($expected, $sig)) {
                    throw ValidationException::withMessages([
                        'package' => 'Package HMAC signature verification failed.',
                    ]);
                }
            }

            $prefix = trim((string) ($manifest['files_prefix'] ?? 'files/'), '/');
            $prefixWithSlash = $prefix !== '' ? $prefix . '/' : '';

            $files = [];
            $migrations = [];
            $warnings = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $entryName = str_replace('\\', '/', (string) ($stat['name'] ?? ''));

                // Reject POSIX symlink entries inside ZIP
                $extAttr = (int) ($stat['external_attributes'] ?? 0);
                if ($extAttr > 0 && ((($extAttr >> 16) & 0170000) === 0120000)) {
                    throw ValidationException::withMessages([
                        'package' => "Blocked symlink entry inside ZIP: {$entryName}",
                    ]);
                }

                if ($entryName === '' || str_ends_with($entryName, '/')) {
                    continue;
                }

                // Skip manifest.json itself
                if ($entryName === 'manifest.json') {
                    continue;
                }

                // Reject zip-slip traversal or absolute paths
                if (str_starts_with($entryName, '/') || str_contains($entryName, '..') || str_contains($entryName, "\0")) {
                    throw ValidationException::withMessages([
                        'package' => "Blocked unsafe path inside ZIP: {$entryName}",
                    ]);
                }

                $target = $entryName;
                if ($prefixWithSlash !== '' && str_starts_with($entryName, $prefixWithSlash)) {
                    $target = substr($entryName, strlen($prefixWithSlash));
                } elseif ($prefixWithSlash !== '' && $zip->locateName($prefixWithSlash) !== false) {
                    // If the ZIP uses files/ prefix, ignore unrelated root docs like README.txt
                    if (!str_contains($entryName, '/')) {
                        continue;
                    }
                }

                $target = ltrim($target, '/');
                if ($target === '' || str_contains($target, '..')) {
                    throw ValidationException::withMessages([
                        'package' => "Invalid target path inside ZIP: {$entryName}",
                    ]);
                }

                if ($this->isForbiddenPath($target)) {
                    throw ValidationException::withMessages([
                        'package' => "Forbidden path in update package: {$target}",
                    ]);
                }

                if (!$this->isAllowedPath($target)) {
                    throw ValidationException::withMessages([
                        'package' => "Path '{$target}' is outside the allowed application update directories.",
                    ]);
                }

                if ($this->violatesStaticAssetExtension($target)) {
                    throw ValidationException::withMessages([
                        'package' => "Blocked executable or disallowed extension in static directory: {$target}",
                    ]);
                }

                if (str_starts_with($target, 'database/migrations/') && str_ends_with($target, '.php')) {
                    $migrations[] = $target;
                }

                $files[] = [
                    'zip_entry' => $entryName,
                    'target' => $target,
                    'size' => (int) ($stat['size'] ?? 0),
                ];
            }

            if (empty($files)) {
                throw ValidationException::withMessages([
                    'package' => 'Update ZIP does not contain any deployable files.',
                ]);
            }

            if (!empty($migrations)) {
                $warnings[] = count($migrations) . ' database migration(s) included — take a database backup before applying.';
            }

            return [
                'manifest' => $manifest,
                'version' => $newVersion,
                'current_version' => $currentVersion,
                'files' => $files,
                'migrations' => $migrations,
                'warnings' => $warnings,
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * Backs up existing target files, extracts package files, runs migrations, and clears caches.
     *
     * @return array<string, mixed>
     */
    public function applyPackage(string $zipPath, ?int $userId = null, ?string $basePath = null): array
    {
        $lock = Cache::lock('system_update_lock', 120);
        if (!$lock->get()) {
            throw ValidationException::withMessages([
                'package' => 'Another system update or rollback is currently in progress. Please wait.',
            ]);
        }

        try {
            $inspection = $this->inspectPackage($zipPath);
            $targetRoot = rtrim($basePath ?: base_path(), '/\\');
            $isLiveRoot = realpath($targetRoot) === realpath(base_path());

            $backupDir = storage_path('app/update-backups');
            File::ensureDirectoryExists($backupDir);

            $backupFilename = sprintf(
                'backup-v%s-to-v%s-%s.zip',
                $inspection['current_version'],
                $inspection['version'],
                now()->format('Ymd_His')
            );
            $backupPath = $backupDir . DIRECTORY_SEPARATOR . $backupFilename;

            $this->createPreUpdateBackup($backupPath, $inspection, $targetRoot);

            $zip = new ZipArchive();
            if ($zip->open($zipPath) !== true) {
                throw ValidationException::withMessages(['package' => 'Could not re-open update ZIP.']);
            }

            $enteredMaintenance = false;
            $migrationOutput = '';
            $migrationsRan = false;
            $filesApplied = false;

            try {
                if ($isLiveRoot && !app()->runningUnitTests()) {
                    Artisan::call('down', ['--retry' => 15, '--secret' => Str::random(24)]);
                    $enteredMaintenance = true;
                }

                foreach ($inspection['files'] as $file) {
                    $dest = $targetRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file['target']);
                    File::ensureDirectoryExists(dirname($dest));

                    $contents = $zip->getFromName($file['zip_entry']);
                    if ($contents === false) {
                        throw new \RuntimeException("Failed to read '{$file['zip_entry']}' from update ZIP.");
                    }

                    if (@file_put_contents($dest, $contents) === false) {
                        throw new \RuntimeException("Failed to write file '{$file['target']}'. Check server file permissions.");
                    }
                }
                $filesApplied = true;

                $runMigrations = !empty($inspection['manifest']['run_migrations']) || !empty($inspection['migrations']);
                if ($isLiveRoot && $runMigrations) {
                    Artisan::call('migrate', ['--force' => true]);
                    $migrationOutput = trim(Artisan::output());
                    $migrationsRan = true;
                }

                if ($isLiveRoot) {
                    Artisan::call('optimize:clear');
                    $this->flushOpcache();
                }
            } catch (\Throwable $e) {
                // Auto-restore overwritten files if write failed mid-apply
                if (!$filesApplied && is_file($backupPath)) {
                    try {
                        $this->restoreFilesFromBackup($backupPath, $targetRoot, $isLiveRoot);
                    } catch (\Throwable) {
                    }
                }
                throw $e;
            } finally {
                $zip->close();
                if ($enteredMaintenance) {
                    Artisan::call('up');
                }
            }

            $record = [
                'id' => 'UPD-' . now()->format('YmdHis'),
                'version' => $inspection['version'],
                'previous_version' => $inspection['current_version'],
                'notes' => (string) ($inspection['manifest']['release_notes'] ?? $inspection['manifest']['notes'] ?? ''),
                'files_count' => count($inspection['files']),
                'migrations_count' => count($inspection['migrations']),
                'migrations_ran' => $migrationsRan,
                'migration_output' => $migrationOutput,
                'backup_file' => $backupFilename,
                'status' => 'applied',
                'applied_by' => $userId,
                'applied_at' => now()->toIso8601String(),
            ];

            $this->saveVersionAndHistory($inspection['version'], $record, $userId);

            AuditLog::create([
                'user_id' => $userId,
                'user_name' => auth()->user()?->name ?? 'System Updater',
                'event' => 'system.update.applied',
                'auditable_type' => SystemSetting::class,
                'auditable_id' => 0,
                'old_values' => ['version' => $inspection['current_version']],
                'new_values' => [
                    'version' => $inspection['version'],
                    'files_count' => count($inspection['files']),
                ],
                'url' => request()->method() . ' ' . request()->path(),
                'ip_address' => request()->ip(),
            ]);

            return $record;
        } finally {
            $lock->release();
        }
    }

    /**
     * Restores overwritten files and removes newly added files from the latest pre-update backup ZIP.
     *
     * @return array<string, mixed>
     */
    public function rollback(string $backupFilename, ?int $userId = null, ?string $basePath = null): array
    {
        $lock = Cache::lock('system_update_lock', 120);
        if (!$lock->get()) {
            throw ValidationException::withMessages([
                'backup' => 'Another system update or rollback is currently in progress. Please wait.',
            ]);
        }

        try {
            $safeName = basename($backupFilename);
            $backupPath = storage_path('app/update-backups/' . $safeName);
            if (!is_file($backupPath)) {
                throw ValidationException::withMessages([
                    'backup' => 'Selected backup archive does not exist.',
                ]);
            }

            // Enforce rolling back only the latest applied update so newer releases aren't clobbered out of order.
            $history = $this->history();
            $latestApplied = collect($history)->first(fn ($item) => ($item['status'] ?? '') === 'applied');
            if ($latestApplied && ($latestApplied['backup_file'] ?? '') !== $safeName) {
                throw ValidationException::withMessages([
                    'backup' => 'Only the most recent applied update (v' . ($latestApplied['version'] ?? '?') . ') can be rolled back directly.',
                ]);
            }

            $targetRoot = rtrim($basePath ?: base_path(), '/\\');
            $isLiveRoot = realpath($targetRoot) === realpath(base_path());

            [$previousVersion, $restoredCount, $removedCount] = $this->restoreFilesFromBackup($backupPath, $targetRoot, $isLiveRoot);

            foreach ($history as &$item) {
                if (($item['backup_file'] ?? '') === $safeName) {
                    $item['status'] = 'rolled_back';
                    $item['rolled_back_at'] = now()->toIso8601String();
                }
            }
            unset($item);

            $this->writeSetting('current_version', $previousVersion, $userId);
            $this->writeSetting('history', json_encode($history), $userId);

            AuditLog::create([
                'user_id' => $userId,
                'user_name' => auth()->user()?->name ?? 'System Updater',
                'event' => 'system.update.rolled_back',
                'auditable_type' => SystemSetting::class,
                'auditable_id' => 0,
                'new_values' => [
                    'restored_version' => $previousVersion,
                    'restored_files' => $restoredCount,
                    'removed_files' => $removedCount,
                ],
                'url' => request()->method() . ' ' . request()->path(),
                'ip_address' => request()->ip(),
            ]);

            return [
                'restored_version' => $previousVersion,
                'restored_files' => $restoredCount,
                'removed_files' => $removedCount,
            ];
        } finally {
            $lock->release();
        }
    }

    /**
     * @return array{0: string, 1: int, 2: int}
     */
    private function restoreFilesFromBackup(string $backupPath, string $targetRoot, bool $isLiveRoot): array
    {
        $zip = new ZipArchive();
        if ($zip->open($backupPath) !== true) {
            throw ValidationException::withMessages(['backup' => 'Could not open backup archive.']);
        }

        $restoredCount = 0;
        $removedCount = 0;
        $previousVersion = $this->currentVersion();

        try {
            $metaRaw = $zip->getFromName('backup_manifest.json');
            $meta = json_decode((string) $metaRaw, true);
            if (!is_array($meta)) {
                throw ValidationException::withMessages(['backup' => 'Invalid backup_manifest.json in archive.']);
            }

            $previousVersion = (string) ($meta['previous_version'] ?? $previousVersion);

            foreach ((array) ($meta['overwritten_files'] ?? []) as $relPath) {
                $relPath = ltrim(str_replace('\\', '/', (string) $relPath), '/');
                if (!$this->isAllowedPath($relPath) || $this->isForbiddenPath($relPath)) {
                    continue;
                }
                $contents = $zip->getFromName('files/' . $relPath);
                if ($contents !== false) {
                    $dest = $targetRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
                    File::ensureDirectoryExists(dirname($dest));
                    file_put_contents($dest, $contents);
                    $restoredCount++;
                }
            }

            foreach ((array) ($meta['added_files'] ?? []) as $relPath) {
                $relPath = ltrim(str_replace('\\', '/', (string) $relPath), '/');
                if (!$this->isAllowedPath($relPath) || $this->isForbiddenPath($relPath)) {
                    continue;
                }
                $dest = $targetRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
                if (is_file($dest)) {
                    @unlink($dest);
                    $removedCount++;
                }
            }

            if ($isLiveRoot) {
                Artisan::call('optimize:clear');
                $this->flushOpcache();
            }
        } finally {
            $zip->close();
        }

        return [$previousVersion, $restoredCount, $removedCount];
    }

    private function flushOpcache(): void
    {
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    private function createPreUpdateBackup(string $backupPath, array $inspection, string $targetRoot): void
    {
        $backupZip = new ZipArchive();
        if ($backupZip->open($backupPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not create pre-update backup archive.');
        }

        $overwritten = [];
        $added = [];

        foreach ($inspection['files'] as $file) {
            $rel = $file['target'];
            $full = $targetRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            if (is_file($full)) {
                $backupZip->addFile($full, 'files/' . $rel);
                $overwritten[] = $rel;
            } else {
                $added[] = $rel;
            }
        }

        $backupZip->addFromString('backup_manifest.json', json_encode([
            'previous_version' => $inspection['current_version'],
            'target_version' => $inspection['version'],
            'created_at' => now()->toIso8601String(),
            'overwritten_files' => $overwritten,
            'added_files' => $added,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $backupZip->close();
    }

    private function saveVersionAndHistory(string $version, array $record, ?int $userId): void
    {
        $history = $this->history();
        array_unshift($history, $record);
        $history = array_slice($history, 0, 25);

        $this->writeSetting('current_version', $version, $userId);
        $this->writeSetting('history', json_encode($history), $userId);
    }

    private function writeSetting(string $key, string $value, ?int $userId): void
    {
        SystemSetting::updateOrCreate(
            ['group' => self::SETTING_GROUP, 'key' => $key],
            [
                'value' => $value,
                'is_encrypted' => false,
                'updated_by' => $userId,
            ]
        );
    }

    private function findManifestIndex(ZipArchive $zip): ?int
    {
        $idx = $zip->locateName('manifest.json');
        return $idx !== false ? $idx : null;
    }

    private function isAllowedPath(string $target): bool
    {
        foreach ((array) config('updater.allowed_exact_files', []) as $exact) {
            if ($target === $exact) {
                return true;
            }
        }

        foreach ((array) config('updater.allowed_prefixes', []) as $prefix) {
            if (str_starts_with($target, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function isForbiddenPath(string $target): bool
    {
        foreach ((array) config('updater.forbidden_patterns', []) as $pattern) {
            if ($target === $pattern || str_starts_with($target, $pattern) || str_contains($target, '/' . $pattern)) {
                return true;
            }
        }

        return false;
    }

    private function violatesStaticAssetExtension(string $target): bool
    {
        $isStaticDir = false;
        foreach ((array) config('updater.static_only_prefixes', []) as $prefix) {
            if (str_starts_with($target, $prefix)) {
                $isStaticDir = true;
                break;
            }
        }

        if (!$isStaticDir) {
            return false;
        }

        $ext = strtolower(pathinfo($target, PATHINFO_EXTENSION));
        $allowed = array_map('strtolower', (array) config('updater.allowed_static_extensions', []));

        return $ext === '' || !in_array($ext, $allowed, true);
    }
}
