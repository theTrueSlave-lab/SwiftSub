<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Patch 4 — backup:database on sqlite (safe in CI + prod dry-run).
 * Uses a temp BACKUP_DIR so real backups are never touched.
 */
class BackupDatabaseTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/swiftsub-backup-test-'.uniqid();
        putenv('BACKUP_DIR='.$this->dir);
        $_ENV['BACKUP_DIR'] = $this->dir;
    }

    protected function tearDown(): void
    {
        putenv('BACKUP_DIR');
        unset($_ENV['BACKUP_DIR']);
        foreach (glob($this->dir.'/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($this->dir);
        parent::tearDown();
    }

    public function test_backup_creates_file(): void
    {
        $this->assertSame('sqlite', DB::getDriverName());

        if (DB::connection()->getDatabaseName() === ':memory:') {
            $this->markTestSkipped('backup:database needs a file-backed sqlite database; the test suite runs in-memory.');
        }

        $code = Artisan::call('backup:database');

        $this->assertSame(0, $code, Artisan::output());
        $files = glob($this->dir.'/swiftsub-*.sql*') ?: [];
        $this->assertCount(1, $files);
        $this->assertGreaterThan(0, filesize($files[0]));
    }

    public function test_backup_prunes_beyond_keep(): void
    {
        if (DB::connection()->getDatabaseName() === ':memory:') {
            $this->markTestSkipped('backup:database needs a file-backed sqlite database; the test suite runs in-memory.');
        }

        mkdir($this->dir, 0o750, true);
        foreach (['20250101-010101', '20250102-010101', '20250103-010101'] as $stamp) {
            file_put_contents($this->dir."/swiftsub-{$stamp}.sql", '-- old');
        }

        $code = Artisan::call('backup:database', ['--keep' => 2]);

        $this->assertSame(0, $code, Artisan::output());
        $files = glob($this->dir.'/swiftsub-*.sql*') ?: [];
        $this->assertCount(2, $files, 'new backup + newest old file should remain');
    }

    public function test_backup_list_and_prune_only_do_not_create(): void
    {
        $this->assertSame(0, Artisan::call('backup:database', ['--list' => true]));
        $this->assertSame(0, Artisan::call('backup:database', ['--prune-only' => true]));
        $this->assertSame([], glob($this->dir.'/swiftsub-*.sql*') ?: []);
    }
}
