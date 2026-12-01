<?php

namespace App\Console\Commands;

use App\Services\Backup\DatabaseBackup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('backup:database {--no-prune : Keep old backups}')]
#[Description('Back up the MySQL database (gzipped dump + row-count manifest) and remove expired backups')]
class BackupDatabase extends Command
{
    public function handle(DatabaseBackup $backup): int
    {
        try {
            $result = $backup->create();
        } catch (Throwable $exception) {
            Log::error('Database backup failed.', ['message' => $exception->getMessage()]);
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf('Backup written: %s (%s KB, %d tables).', basename($result['file']), number_format($result['size'] / 1024), $result['tables']));

        if (! $this->option('no-prune')) {
            $deleted = $backup->prune();
            $this->components->info(count($deleted).' expired '.str('backup')->plural(count($deleted)).' removed.');
        }

        return self::SUCCESS;
    }
}
