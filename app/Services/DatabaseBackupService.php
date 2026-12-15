<?php

namespace App\Services;

use Carbon\Carbon;
use Ifsnop\Mysqldump\Mysqldump;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DatabaseBackupService
{
    protected string $backupPath = 'backups';

    public function ensureDirectory(): void
    {
        if (! Storage::exists($this->backupPath)) {
            Storage::makeDirectory($this->backupPath);
        }
    }

    /**
     * Create a SQL backup file in Storage ('backups/backup-YYYY-mm-dd-HH-ii-ss.sql').
     *
     * @return array{ok: bool, filename: string|null, path: string|null, message: string}
     */
    public function createBackup(): array
    {
        $this->ensureDirectory();

        $filename = 'backup-' . Carbon::now()->format('Y-m-d-H-i-s') . '-' . substr(uniqid(), -4) . '.sql';
        $relativePath = $this->backupPath . '/' . $filename;
        $fullPath = Storage::path($relativePath);

        $driver = DB::connection()->getDriverName();

        try {
            if ($driver === 'sqlite') {
                $tables = DB::select("SELECT sql FROM sqlite_master WHERE sql IS NOT NULL AND type = 'table'");
                $header = "-- WCMS 2.0 SQLite Backup Snapshot (" . now()->toIso8601String() . ")\n";
                $sql = $header . collect($tables)->pluck('sql')->map(fn ($s) => $s . ';')->implode("\n\n") . "\n";
                Storage::put($relativePath, $sql);
            } else {
                $conn = config('database.default', 'mysql');
                $dbName = config("database.connections.{$conn}.database");
                $dbUser = config("database.connections.{$conn}.username");
                $dbPass = config("database.connections.{$conn}.password");
                $dbHost = config("database.connections.{$conn}.host", '127.0.0.1');
                $dbPort = config("database.connections.{$conn}.port", '3306');

                $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName}";
                $dumpSettings = [
                    'compress' => 'None',
                    'no-data' => false,
                    'add-drop-table' => true,
                    'single-transaction' => true,
                    'lock-tables' => false,
                    'add-locks' => true,
                    'extended-insert' => true,
                ];

                $dump = new Mysqldump($dsn, $dbUser, $dbPass, $dumpSettings);
                $dump->start($fullPath);
            }

            if (Storage::exists($relativePath) && Storage::size($relativePath) > 0) {
                return [
                    'ok' => true,
                    'filename' => $filename,
                    'path' => $relativePath,
                    'message' => 'Backup created successfully.',
                ];
            }

            return [
                'ok' => false,
                'filename' => $filename,
                'path' => null,
                'message' => 'Backup file was created but is empty.',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'filename' => null,
                'path' => null,
                'message' => 'Backup failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Delete SQL backups older than $retentionDays days.
     */
    public function pruneOldBackups(int $retentionDays = 30): int
    {
        $this->ensureDirectory();

        if ($retentionDays <= 0) {
            return 0;
        }

        $cutoff = Carbon::now()->subDays($retentionDays)->timestamp;
        $pruned = 0;

        foreach (Storage::files($this->backupPath) as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) !== 'sql') {
                continue;
            }

            if (Storage::lastModified($file) < $cutoff) {
                Storage::delete($file);
                $pruned++;
            }
        }

        return $pruned;
    }
}
