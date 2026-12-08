<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Models\User;
use App\Services\SystemUpdateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;
use ZipArchive;

class SystemUpdateTest extends TestCase
{
    use RefreshDatabase;
    use BuildsFeeFixtures;

    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'agy_updater_' . uniqid();
        File::ensureDirectoryExists($this->tempDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tempDir);
        parent::tearDown();
    }

    private function buildZip(array $entries, ?array $manifest = null): string
    {
        $path = $this->tempDir . DIRECTORY_SEPARATOR . 'pkg_' . uniqid() . '.zip';
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);

        if ($manifest !== null) {
            $zip->addFromString('manifest.json', json_encode($manifest));
        }

        foreach ($entries as $name => $content) {
            $zip->addFromString($name, $content);
        }

        $zip->close();
        return $path;
    }

    public function test_only_authorized_admins_can_access_system_updates_page()
    {
        $this->makeSchool();

        $teacher = User::factory()->create(['role' => 'TEACHER']);
        $accountant = User::factory()->create(['role' => 'ACCOUNTANT']);
        $parent = User::factory()->create(['role' => 'PARENT']);

        $this->actingAs($teacher)->get(route('settings.updates'))->assertForbidden();
        $this->actingAs($accountant)->get(route('settings.updates'))->assertForbidden();
        $this->actingAs($parent)->get(route('settings.updates'))->assertForbidden();

        $admin = $this->actingAsAdmin();
        $this->get(route('settings.updates'))
            ->assertOk()
            ->assertSee('System Updates &amp; Release Manager', false)
            ->assertSee('v1.0.0');

        // When superadmin_only is enabled, SCHOOL_ADMIN is blocked and SUPERADMIN is allowed
        config(['updater.superadmin_only' => true]);
        $this->actingAs($admin)->get(route('settings.updates'))->assertForbidden();

        $superadmin = User::factory()->create(['role' => 'SUPERADMIN']);
        $this->actingAs($superadmin)->get(route('settings.updates'))->assertOk();
    }

    public function test_inspector_rejects_missing_manifest_downgrades_traversal_and_forbidden_paths()
    {
        $service = app(SystemUpdateService::class);

        // 1. Missing manifest.json
        $noManifest = $this->buildZip(['files/app/Test.php' => '<?php']);
        try {
            $service->inspectPackage($noManifest);
            $this->fail('Expected ValidationException for missing manifest');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('package', $e->errors());
        }

        // 2. Non-newer version
        $sameVer = $this->buildZip(
            ['files/app/Test.php' => '<?php'],
            ['version' => '1.0.0', 'files_prefix' => 'files/']
        );
        try {
            $service->inspectPackage($sameVer);
            $this->fail('Expected ValidationException for same version');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('package', $e->errors());
        }

        // 3. Path traversal
        $traversal = $this->buildZip(
            ['files/../evil.php' => '<?php'],
            ['version' => '1.1.0', 'files_prefix' => 'files/']
        );
        try {
            $service->inspectPackage($traversal);
            $this->fail('Expected ValidationException for path traversal');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('package', $e->errors());
        }

        // 4. Forbidden .env overwrite
        $forbiddenEnv = $this->buildZip(
            ['files/.env' => 'APP_KEY=hacked'],
            ['version' => '1.1.0', 'files_prefix' => 'files/']
        );
        try {
            $service->inspectPackage($forbiddenEnv);
            $this->fail('Expected ValidationException for forbidden .env');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('package', $e->errors());
        }

        // 5. Disallowed path outside whitelist
        $outsideWhitelist = $this->buildZip(
            ['files/random/file.php' => '<?php'],
            ['version' => '1.1.0', 'files_prefix' => 'files/']
        );
        try {
            $service->inspectPackage($outsideWhitelist);
            $this->fail('Expected ValidationException for outside whitelist');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('package', $e->errors());
        }
    }

    public function test_apply_package_and_rollback_in_sandbox_directory()
    {
        $admin = $this->actingAsAdmin();
        $service = app(SystemUpdateService::class);

        $sandboxRoot = $this->tempDir . DIRECTORY_SEPARATOR . 'sandbox_app';
        File::ensureDirectoryExists($sandboxRoot . DIRECTORY_SEPARATOR . 'app');
        $existingFile = $sandboxRoot . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Existing.php';
        file_put_contents($existingFile, '<?php // v1.0.0');

        $zipPath = $this->buildZip([
            'files/app/Existing.php' => '<?php // v1.2.0',
            'files/resources/views/new_feature.blade.php' => '<div>New Feature</div>',
        ], [
            'version' => '1.2.0',
            'min_version' => '1.0.0',
            'release_notes' => 'Added new feature view',
            'run_migrations' => false,
            'files_prefix' => 'files/',
        ]);

        $record = $service->applyPackage($zipPath, $admin->id, $sandboxRoot);

        $this->assertSame('1.2.0', $record['version']);
        $this->assertSame('1.2.0', $service->currentVersion());
        $this->assertSame('<?php // v1.2.0', file_get_contents($existingFile));
        $addedFile = $sandboxRoot . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'new_feature.blade.php';
        $this->assertFileExists($addedFile);

        $backupPath = storage_path('app/update-backups/' . $record['backup_file']);
        $this->assertFileExists($backupPath);

        // Rollback restores overwritten file, deletes newly added file, and resets version
        $rollback = $service->rollback($record['backup_file'], $admin->id, $sandboxRoot);
        $this->assertSame('1.0.0', $rollback['restored_version']);
        $this->assertSame('1.0.0', $service->currentVersion());
        $this->assertSame('<?php // v1.0.0', file_get_contents($existingFile));
        $this->assertFileDoesNotExist($addedFile);

        @unlink($backupPath);
    }

    public function test_admin_can_stage_zip_via_http_and_download_manifest_sample()
    {
        $this->makeSchool();
        $this->actingAsAdmin();

        $this->get(route('settings.updates.manifest-sample'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertSee('"version": "1.0.1"', false);

        $zipPath = $this->buildZip([
            'files/resources/views/demo_patch.blade.php' => '<p>Patched</p>',
        ], [
            'version' => '1.0.5',
            'release_notes' => 'UI patch',
            'files_prefix' => 'files/',
        ]);

        $uploaded = new UploadedFile($zipPath, 'update-v1.0.5.zip', 'application/zip', null, true);

        $res = $this->post(route('settings.updates.inspect'), [
            'package' => $uploaded,
        ]);

        $res->assertRedirect(route('settings.updates'));
        $staged = session('staged_update');
        $this->assertNotNull($staged);
        $this->assertSame('1.0.5', $staged['version']);

        // Clean up staged zip file
        $stagedZip = storage_path('app/update-staging/' . $staged['token'] . '.zip');
        $this->assertFileExists($stagedZip);
        @unlink($stagedZip);
    }

    public function test_artisan_package_update_command_bundles_valid_zip()
    {
        $this->artisan('app:package-update', [
            'version' => '9.9.9',
            '--paths' => 'config/updater.php',
            '--notes' => 'Test release package',
            '--no-migrations' => true,
        ])->assertExitCode(0);

        $outZip = storage_path('app/releases/update-v9.9.9.zip');
        $this->assertFileExists($outZip);

        $inspection = app(SystemUpdateService::class)->inspectPackage($outZip);
        $this->assertSame('9.9.9', $inspection['version']);
        $this->assertSame('config/updater.php', $inspection['files'][0]['target']);

        @unlink($outZip);
    }

    public function test_inspector_blocks_php_in_static_public_dirs_and_verifies_hmac_signature()
    {
        $service = app(SystemUpdateService::class);

        // 1. Block PHP file inside public/images/
        $evilStatic = $this->buildZip(
            ['files/public/images/shell.php' => '<?php phpinfo();'],
            ['version' => '1.1.0', 'files_prefix' => 'files/']
        );
        try {
            $service->inspectPackage($evilStatic);
            $this->fail('Expected ValidationException for php inside public/images/');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('package', $e->errors());
        }

        // 2. Enforce HMAC signature when signing_secret is configured
        config(['updater.signing_secret' => 'super-secret-key']);
        $unsigned = $this->buildZip(
            ['files/resources/views/ok.blade.php' => '<p>OK</p>'],
            ['version' => '1.1.0', 'release_notes' => 'Patch', 'files_prefix' => 'files/']
        );
        try {
            $service->inspectPackage($unsigned);
            $this->fail('Expected ValidationException for missing HMAC signature');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('package', $e->errors());
        }

        $sig = hash_hmac('sha256', '1.1.0|Patch', 'super-secret-key');
        $signed = $this->buildZip(
            ['files/resources/views/ok.blade.php' => '<p>OK</p>'],
            ['version' => '1.1.0', 'release_notes' => 'Patch', 'signature' => $sig, 'files_prefix' => 'files/']
        );
        $inspected = $service->inspectPackage($signed);
        $this->assertSame('1.1.0', $inspected['version']);
    }

    public function test_rollback_only_allows_latest_applied_release()
    {
        $admin = $this->actingAsAdmin();
        $service = app(SystemUpdateService::class);
        $sandbox = $this->tempDir . DIRECTORY_SEPARATOR . 'chain_sandbox';
        File::ensureDirectoryExists($sandbox . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'views');

        $z1 = $this->buildZip(
            ['files/resources/views/a.blade.php' => 'v1.1'],
            ['version' => '1.1.0', 'run_migrations' => false, 'files_prefix' => 'files/']
        );
        $r1 = $service->applyPackage($z1, $admin->id, $sandbox);

        $z2 = $this->buildZip(
            ['files/resources/views/a.blade.php' => 'v1.2'],
            ['version' => '1.2.0', 'run_migrations' => false, 'files_prefix' => 'files/']
        );
        $r2 = $service->applyPackage($z2, $admin->id, $sandbox);

        // Out-of-order rollback of v1.1.0 must be blocked
        try {
            $service->rollback($r1['backup_file'], $admin->id, $sandbox);
            $this->fail('Expected ValidationException for out-of-order rollback');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('backup', $e->errors());
        }

        // Rolling back latest (v1.2.0) succeeds
        $res = $service->rollback($r2['backup_file'], $admin->id, $sandbox);
        $this->assertSame('1.1.0', $res['restored_version']);

        @unlink(storage_path('app/update-backups/' . $r1['backup_file']));
        @unlink(storage_path('app/update-backups/' . $r2['backup_file']));
    }
}
