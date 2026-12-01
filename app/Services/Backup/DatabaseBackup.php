<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * MySQL backup and restore-verification. The password is passed to the
 * MySQL tools through the MYSQL_PWD environment variable, never on the
 * command line, so it does not appear in process listings or logs.
 */
class DatabaseBackup
{
    /**
     * Dump the database to <path>/<name>.sql.gz and write <name>.json with row counts.
     *
     * @return array{file: string, size: int, tables: int}
     */
    public function create(): array
    {
        $connection = $this->mysqlConnection();
        File::ensureDirectoryExists(config('backup.path'));
        $name = $connection['database'].'-'.now()->format('Ymd-His');
        $sqlPath = config('backup.path')."/{$name}.sql";

        $process = new Process([
            config('backup.mysqldump'),
            '--host='.$connection['host'],
            '--port='.$connection['port'],
            '--user='.$connection['username'],
            '--single-transaction', '--quick', '--routines', '--triggers', '--no-tablespaces',
            '--default-character-set=utf8mb4',
            // Without this a MySQL dump cannot be restored onto a server that already ran those transactions.
            ...($this->isMariaDbDump() ? [] : ['--set-gtid-purged=OFF']),
            '--result-file='.$sqlPath,
            $connection['database'],
        ], null, ['MYSQL_PWD' => (string) $connection['password']], null, (float) config('backup.timeout'));
        $process->run();

        if (! $process->isSuccessful() || ! is_file($sqlPath) || filesize($sqlPath) === 0) {
            @unlink($sqlPath);

            throw new RuntimeException('mysqldump failed: '.trim($process->getErrorOutput() ?: $process->getOutput()));
        }

        $gzPath = $this->gzip($sqlPath);
        $counts = $this->rowCounts();
        File::put(config('backup.path')."/{$name}.json", json_encode([
            'database' => $connection['database'],
            'created_at' => now()->toIso8601String(),
            'app_url' => config('app.url'),
            'tables' => $counts,
        ], JSON_PRETTY_PRINT));

        if (filled(config('backup.disk'))) {
            Storage::disk(config('backup.disk'))->putFileAs('backups', $gzPath, basename($gzPath));
            Storage::disk(config('backup.disk'))->putFileAs('backups', config('backup.path')."/{$name}.json", "{$name}.json");
        }

        return ['file' => $gzPath, 'size' => (int) filesize($gzPath), 'tables' => count($counts)];
    }

    /**
     * Restore the newest backup into a scratch database, compare row counts with its manifest, then drop it.
     *
     * @return array{file: string, tables: int, mismatches: array<string, array{expected: int, restored: int}>}
     */
    public function verifyLatest(): array
    {
        $connection = $this->mysqlConnection();
        $latest = collect(File::glob(config('backup.path').'/*.sql.gz'))->sort()->last();

        if ($latest === null) {
            throw new RuntimeException('No backups found in '.config('backup.path').'.');
        }

        $manifest = json_decode((string) File::get(str_replace('.sql.gz', '.json', $latest)), true);
        $scratch = $connection['database'].'_restore_check';
        $sqlPath = sys_get_temp_dir().'/'.basename($latest, '.gz');

        DB::statement("DROP DATABASE IF EXISTS `{$scratch}`");
        DB::statement("CREATE DATABASE `{$scratch}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        try {
            $this->gunzip($latest, $sqlPath);

            $process = new Process([
                config('backup.mysql'),
                '--host='.$connection['host'],
                '--port='.$connection['port'],
                '--user='.$connection['username'],
                '--default-character-set=utf8mb4',
                $scratch,
            ], null, ['MYSQL_PWD' => (string) $connection['password']], null, (float) config('backup.timeout'));
            $input = fopen($sqlPath, 'rb');
            $process->setInput($input);
            $process->run();
            fclose($input);

            if (! $process->isSuccessful()) {
                throw new RuntimeException('Restore failed: '.trim($process->getErrorOutput()));
            }

            $mismatches = [];

            foreach ((array) ($manifest['tables'] ?? []) as $table => $expected) {
                $restored = (int) DB::table("{$scratch}.{$table}")->count();

                if ($restored !== (int) $expected) {
                    $mismatches[$table] = ['expected' => (int) $expected, 'restored' => $restored];
                }
            }

            return ['file' => $latest, 'tables' => count((array) ($manifest['tables'] ?? [])), 'mismatches' => $mismatches];
        } finally {
            DB::statement("DROP DATABASE IF EXISTS `{$scratch}`");
            @unlink($sqlPath);
        }
    }

    /**
     * Delete backups older than the retention period, always keeping the newest few.
     *
     * @return array<int, string> Deleted files.
     */
    public function prune(): array
    {
        $files = collect(File::glob(config('backup.path').'/*.sql.gz'))->sort()->values();
        $keep = $files->slice(-max(1, (int) config('backup.keep_minimum')));
        $cutoff = now()->subDays((int) config('backup.retention_days'))->getTimestamp();
        $deleted = [];

        foreach ($files->diff($keep) as $file) {
            if (File::lastModified($file) < $cutoff) {
                File::delete([$file, str_replace('.sql.gz', '.json', $file)]);
                $deleted[] = basename($file);
            }
        }

        return $deleted;
    }

    private function isMariaDbDump(): bool
    {
        $version = new Process([config('backup.mysqldump'), '--version']);
        $version->run();

        return str_contains(strtolower($version->getOutput()), 'mariadb');
    }

    /**
     * @return array<string, int>
     */
    private function rowCounts(): array
    {
        $database = DB::connection()->getDatabaseName();

        return collect(DB::select('SELECT table_name AS name FROM information_schema.tables WHERE table_schema = ? AND table_type = ?', [$database, 'BASE TABLE']))
            ->mapWithKeys(fn (object $row): array => [$row->name => (int) DB::table($row->name)->count()])
            ->sortKeys()
            ->all();
    }

    /**
     * @return array{host: string, port: int, database: string, username: string, password: ?string}
     */
    private function mysqlConnection(): array
    {
        $config = config('database.connections.'.config('database.default'));

        if (($config['driver'] ?? null) !== 'mysql' && ($config['driver'] ?? null) !== 'mariadb') {
            throw new RuntimeException('Backups support MySQL/MariaDB only (current driver: '.($config['driver'] ?? 'unknown').').');
        }

        return [
            'host' => (string) $config['host'],
            'port' => (int) $config['port'],
            'database' => (string) $config['database'],
            'username' => (string) $config['username'],
            'password' => $config['password'] ?? null,
        ];
    }

    private function gzip(string $path): string
    {
        $target = "{$path}.gz";
        $in = fopen($path, 'rb');
        $out = gzopen($target, 'wb6');

        while (! feof($in)) {
            gzwrite($out, (string) fread($in, 1024 * 512));
        }

        fclose($in);
        gzclose($out);
        unlink($path);

        return $target;
    }

    private function gunzip(string $source, string $target): void
    {
        $in = gzopen($source, 'rb');
        $out = fopen($target, 'wb');

        while (! gzeof($in)) {
            fwrite($out, (string) gzread($in, 1024 * 512));
        }

        gzclose($in);
        fclose($out);
    }
}
