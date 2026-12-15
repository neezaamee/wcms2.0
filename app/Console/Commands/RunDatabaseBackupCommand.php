<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;

class RunDatabaseBackupCommand extends Command
{
    protected $signature = 'wcms:backup {--prune-days=30 : Delete SQL backups older than this many days}';

    protected $description = 'Create an automated WCMS database backup and prune backups older than retention window';

    public function handle(DatabaseBackupService $backupService): int
    {
        $result = $backupService->createBackup();

        if (! $result['ok']) {
            $this->error($result['message']);
            return self::FAILURE;
        }

        $this->info("Created backup: {$result['filename']}");

        $pruneDays = (int) $this->option('prune-days');
        if ($pruneDays > 0) {
            $pruned = $backupService->pruneOldBackups($pruneDays);
            $this->info("Pruned {$pruned} expired backup(s) older than {$pruneDays} days.");
        }

        return self::SUCCESS;
    }
}
