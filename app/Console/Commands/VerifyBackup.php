<?php

namespace App\Console\Commands;

use App\Services\Backup\DatabaseBackup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('backup:verify')]
#[Description('Restore the newest backup into a scratch database and check every table\'s row count')]
class VerifyBackup extends Command
{
    public function handle(DatabaseBackup $backup): int
    {
        try {
            $result = $backup->verifyLatest();
        } catch (Throwable $exception) {
            Log::error('Backup verification failed.', ['message' => $exception->getMessage()]);
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($result['mismatches'] !== []) {
            foreach ($result['mismatches'] as $table => $counts) {
                $this->components->warn("{$table}: expected {$counts['expected']} rows, restored {$counts['restored']}.");
            }

            Log::error('Backup verification found row-count differences.', ['file' => basename($result['file']), 'tables' => array_keys($result['mismatches'])]);

            return self::FAILURE;
        }

        $this->components->info('Restored '.basename($result['file'])." successfully: {$result['tables']} tables, all row counts match.");

        return self::SUCCESS;
    }
}
