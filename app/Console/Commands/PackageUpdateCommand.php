<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use ZipArchive;

class PackageUpdateCommand extends Command
{
    protected $signature = 'app:package-update
                            {version : Semantic version of the release, e.g. 1.2.0}
                            {--notes= : Release notes shown in the Admin Update page}
                            {--min-version= : Minimum installed version required}
                            {--paths= : Comma-separated relative paths to bundle (files or folders)}
                            {--since= : Git ref/commit to automatically gather changed files since (e.g. HEAD~1 or v1.0.0)}
                            {--no-migrations : Set run_migrations=false in manifest.json}';

    protected $description = 'Bundle changed application files and manifest.json into a deployable update ZIP for /school/settings/updates';

    public function handle(): int
    {
        $version = trim((string) $this->argument('version'));
        if (!preg_match('/^\d+\.\d+\.\d+([\-+][A-Za-z0-9.\-]+)?$/', $version)) {
            $this->error("Invalid semantic version '{$version}'. Example: 1.2.0");
            return self::FAILURE;
        }

        $relativeFiles = [];

        if ($since = $this->option('since')) {
            $cmd = 'git diff --name-only --diff-filter=ACMRT ' . escapeshellarg((string) $since) . ' HEAD';
            $output = [];
            $code = 0;
            @exec($cmd, $output, $code);
            if ($code !== 0) {
                $this->error("Git diff failed for ref '{$since}'.");
                return self::FAILURE;
            }
            $relativeFiles = array_merge($relativeFiles, $output);
        }

        if ($pathsOpt = $this->option('paths')) {
            foreach (explode(',', (string) $pathsOpt) as $rawPath) {
                $rel = trim(str_replace('\\', '/', $rawPath), '/');
                if ($rel === '') {
                    continue;
                }
                $abs = base_path($rel);
                if (is_file($abs)) {
                    $relativeFiles[] = $rel;
                } elseif (is_dir($abs)) {
                    foreach (File::allFiles($abs) as $file) {
                        $relativeFiles[] = str_replace('\\', '/', ltrim(str_replace(base_path(), '', $file->getPathname()), '/\\'));
                    }
                } else {
                    $this->warn("Skipping missing path: {$rel}");
                }
            }
        }

        $relativeFiles = array_values(array_unique(array_filter(array_map(
            fn ($p) => ltrim(str_replace('\\', '/', trim((string) $p)), '/'),
            $relativeFiles
        ))));

        $allowedPrefixes = (array) config('updater.allowed_prefixes', []);
        $allowedExact = (array) config('updater.allowed_exact_files', []);
        $forbidden = (array) config('updater.forbidden_patterns', []);

        $deployable = [];
        foreach ($relativeFiles as $rel) {
            if (!is_file(base_path($rel))) {
                continue;
            }
            $isForbidden = false;
            foreach ($forbidden as $pat) {
                if ($rel === $pat || str_starts_with($rel, $pat) || str_contains($rel, '/' . $pat)) {
                    $isForbidden = true;
                    break;
                }
            }
            if ($isForbidden) {
                $this->warn("Excluded forbidden path: {$rel}");
                continue;
            }

            $allowed = in_array($rel, $allowedExact, true);
            if (!$allowed) {
                foreach ($allowedPrefixes as $prefix) {
                    if (str_starts_with($rel, $prefix)) {
                        $allowed = true;
                        break;
                    }
                }
            }
            if (!$allowed) {
                $this->warn("Excluded outside whitelist: {$rel}");
                continue;
            }

            $deployable[] = $rel;
        }

        if (empty($deployable)) {
            $this->error('No deployable files found. Pass --paths=... or --since=...');
            return self::FAILURE;
        }

        $outDir = storage_path('app/releases');
        File::ensureDirectoryExists($outDir);
        $zipPath = $outDir . DIRECTORY_SEPARATOR . "update-v{$version}.zip";

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error("Unable to create ZIP archive at {$zipPath}");
            return self::FAILURE;
        }

        foreach ($deployable as $rel) {
            $zip->addFile(base_path($rel), 'files/' . $rel);
        }

        $notes = (string) ($this->option('notes') ?: "Release v{$version}");
        $manifest = [
            'version' => $version,
            'min_version' => $this->option('min-version') ?: null,
            'release_notes' => $notes,
            'run_migrations' => !$this->option('no-migrations'),
            'files_prefix' => 'files/',
            'created_at' => now()->toIso8601String(),
        ];

        if ($secret = config('updater.signing_secret')) {
            $manifest['signature'] = hash_hmac('sha256', $version . '|' . $notes, (string) $secret);
        }

        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->close();

        $this->info("Created update package: {$zipPath}");
        $this->line('Bundled ' . count($deployable) . ' file(s). Upload this ZIP in /school/settings/updates.');

        return self::SUCCESS;
    }
}
