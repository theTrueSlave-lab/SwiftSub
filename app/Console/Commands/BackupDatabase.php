<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

/**
 * Automated database backup — SwiftSub Patch 4.
 *
 *   php artisan backup:database              # dump + gzip + prune to BACKUP_KEEP (default 7)
 *   php artisan backup:database --list       # show existing backups
 *   php artisan backup:database --prune-only # only enforce retention
 *   php artisan backup:database --keep=14    # override retention for this run
 *
 * MySQL:  mysqldump when available, otherwise a pure-PHP dumper (works on
 *         shared hosts with exec()/proc_open disabled).
 * SQLite: WAL checkpoint + file copy.
 * Files land in storage/app/backups/ (never public) as
 * swiftsub-YYYYMMDD-HHMMSS.sql.gz with 0600 permissions.
 *
 * Scheduled daily at 02:30 Africa/Lagos in bootstrap/app.php.
 * Requires the cPanel cron:  * * * * *  php /path/to/app/artisan schedule:run
 */
class BackupDatabase extends Command
{
    protected $signature = 'backup:database
        {--list : List existing backups instead of creating one}
        {--prune-only : Only enforce retention, do not create a backup}
        {--keep= : Override BACKUP_KEEP retention (number of backups to keep)}';

    protected $description = 'Dump the database to storage/app/backups and prune old backups';

    public function handle(): int
    {
        $dir = $this->backupDir();
        if (! is_dir($dir) && ! @mkdir($dir, 0o750, true)) {
            $this->error("Cannot create backup dir: {$dir}");
            return self::FAILURE;
        }
        // Defense in depth in case storage/ is ever web-exposed.
        $this->guardDir($dir);

        if ($this->option('list')) {
            return $this->listBackups($dir);
        }

        $keep = (int) ($this->option('keep') ?: env('BACKUP_KEEP', 7));
        $keep = max($keep, 1);

        if (! $this->option('prune-only')) {
            $file = $this->runBackup($dir);
            if ($file === null) {
                return self::FAILURE;
            }
            $this->info('Backup OK: '.basename($file).' ('.$this->humanSize((int) filesize($file)).')');
        }

        $pruned = $this->prune($dir, $keep);
        $this->line("Retention: keep {$keep}, pruned {$pruned} old file(s).");

        return self::SUCCESS;
    }

    private function backupDir(): string
    {
        return (string) (env('BACKUP_DIR') ?: storage_path('app/backups'));
    }

    private function guardDir(string $dir): void
    {
        $htaccess = $dir.'/.htaccess';
        if (! file_exists($htaccess)) {
            @file_put_contents($htaccess, "Require all denied\n");
        }
        $index = $dir.'/index.html';
        if (! file_exists($index)) {
            @file_put_contents($index, '<!-- no listing -->');
        }
    }

    private function listBackups(string $dir): int
    {
        $files = $this->backupFiles($dir);
        if ($files === []) {
            $this->line('No backups yet.');
            return self::SUCCESS;
        }
        foreach ($files as $f) {
            $this->line(basename($f).'  '.$this->humanSize((int) filesize($f)).'  '.date('Y-m-d H:i:s', (int) filemtime($f)));
        }
        return self::SUCCESS;
    }

    /** @return string[] newest-first */
    private function backupFiles(string $dir): array
    {
        $files = array_merge(
            glob($dir.'/swiftsub-*.sql.gz') ?: [],
            glob($dir.'/swiftsub-*.sql') ?: [],
        );
        rsort($files);
        return $files;
    }

    private function prune(string $dir, int $keep): int
    {
        $pruned = 0;
        foreach (array_slice($this->backupFiles($dir), $keep) as $old) {
            if (@unlink($old)) {
                $pruned++;
            }
        }
        return $pruned;
    }

    private function runBackup(string $dir): ?string
    {
        $driver = (string) DB::getDriverName();
        $stamp = date('Ymd-His');
        $gzip = function_exists('gzencode');
        $ext = $gzip ? '.sql.gz' : '.sql';

        if ($driver === 'sqlite') {
            $src = (string) DB::getDatabaseName();
            $dest = "{$dir}/swiftsub-{$stamp}{$ext}";
            try {
                DB::statement('PRAGMA wal_checkpoint(TRUNCATE)');
            } catch (\Throwable) {
                // Non-WAL databases ignore this.
            }
            $raw = @file_get_contents($src);
            if ($raw === false) {
                $this->error("Cannot read sqlite file: {$src}");
                return null;
            }
            return $this->writeFile($dest, $raw, $gzip);
        }

        if ($driver === 'mysql') {
            $dest = "{$dir}/swiftsub-{$stamp}{$ext}";
            $tables = count($this->mysqlTables());
            // Prefer mysqldump; fall back to pure PHP when unavailable/disabled.
            $sql = $this->mysqldump() ?? $this->phpDump();
            if ($sql === null || strlen($sql) < 1024) {
                $this->error('MySQL dump failed or suspiciously small.');
                return null;
            }
            $file = $this->writeFile($dest, $sql, $gzip);
            if ($file !== null) {
                $this->line("Dumped {$tables} table(s).");
            }
            return $file;
        }

        $this->error("Unsupported DB driver for backup: {$driver}");
        return null;
    }

    private function writeFile(string $dest, string $raw, bool $gzip): ?string
    {
        $bytes = $gzip ? gzencode($raw, 6) : $raw;
        if ($bytes === false || @file_put_contents($dest, $bytes) === false) {
            $this->error("Cannot write backup file: {$dest}");
            return null;
        }
        @chmod($dest, 0o600);
        return $dest;
    }

    /** @return string[] */
    private function mysqlTables(): array
    {
        try {
            $db = (string) DB::getDatabaseName();
            $rows = DB::select('SHOW TABLES');
            $key = 'Tables_in_'.$db;
            return array_map(fn ($r) => (string) ($r->{$key} ?? reset($r)), $rows);
        } catch (\Throwable) {
            return [];
        }
    }

    /** mysqldump via the Process facade; null when binary missing/disabled/failed. */
    private function mysqldump(): ?string
    {
        try {
            $cfg = config('database.connections.mysql');
            $bin = trim((string) (@shell_exec('command -v mysqldump') ?? ''));
            if ($bin === '') {
                $bin = '/usr/bin/mysqldump';
                if (! is_executable($bin)) {
                    return null;
                }
            }
            $result = Process::env(['MYSQL_PWD' => (string) ($cfg['password'] ?? '')])
                ->timeout(300)
                ->run([
                    $bin,
                    '--host='.(($cfg['host'] ?? '127.0.0.1')),
                    '--port='.(($cfg['port'] ?? '3306')),
                    '--user='.(($cfg['username'] ?? 'root')),
                    '--single-transaction', '--skip-lock-tables',
                    '--routines', '--events',
                    '--default-character-set=utf8mb4',
                    (string) ($cfg['database'] ?? ''),
                ]);
            return $result->successful() && strlen($result->output()) > 1024
                ? $result->output()
                : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Pure-PHP MySQL dump: no shell, no extensions beyond pdo_mysql. */
    private function phpDump(): ?string
    {
        try {
            $pdo = DB::connection()->getPdo();
            $out = "-- SwiftSub backup ".date('Y-m-d H:i:s')."\nSET FOREIGN_KEY_CHECKS=0;\n\n";
            foreach ($this->mysqlTables() as $table) {
                $q = '`'.str_replace('`', '``', $table).'`';
                $create = DB::selectOne("SHOW CREATE TABLE {$q}");
                $ddl = (string) ($create->{'Create Table'} ?? '');
                if ($ddl === '') {
                    continue;
                }
                $out .= "DROP TABLE IF EXISTS {$q};\n{$ddl};\n";
                $offset = 0;
                do {
                    $rows = DB::select("SELECT * FROM {$q} LIMIT 1000 OFFSET {$offset}");
                    if ($rows === []) {
                        break;
                    }
                    $cols = array_keys((array) $rows[0]);
                    $colList = implode(',', array_map(fn ($c) => '`'.str_replace('`', '``', (string) $c).'`', $cols));
                    $chunks = [];
                    foreach ($rows as $row) {
                        $vals = [];
                        foreach ((array) $row as $v) {
                            $vals[] = $v === null ? 'NULL' : $pdo->quote((string) $v);
                        }
                        $chunks[] = '('.implode(',', $vals).')';
                    }
                    $out .= "INSERT INTO {$q} ({$colList}) VALUES\n".implode(",\n", $chunks).";\n";
                    $offset += count($rows);
                } while (count($rows) === 1000);
                $out .= "\n";
            }
            $out .= "SET FOREIGN_KEY_CHECKS=1;\n";
            return $out;
        } catch (\Throwable $e) {
            $this->error('PHP dump failed: '.$e->getMessage());
            return null;
        }
    }

    private function humanSize(int $bytes): string
    {
        foreach (['B', 'KB', 'MB', 'GB'] as $u) {
            if ($bytes < 1024) {
                return round($bytes, 1).' '.$u;
            }
            $bytes /= 1024;
        }
        return round($bytes, 1).' TB';
    }
}
