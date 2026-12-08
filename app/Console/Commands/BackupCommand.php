<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/** Saves the database and the photos in one dated folder (NFR-06). README.md explains how to restore it. */
class BackupCommand extends Command
{
    protected $signature = 'mems:backup {--keep=14 : How many backups to keep}';

    protected $description = 'Back up the database and uploaded photos';

    public function handle(): int
    {
        $database = config('database.connections.mysql');
        $folder = config('mems.backup.folder').DIRECTORY_SEPARATOR.now()->format('Y-m-d_His');
        File::ensureDirectoryExists($folder);

        // The password goes through the environment, so it never shows in the process list.
        $result = Process::timeout(600)->env(['MYSQL_PWD' => (string) $database['password']])->run([
            config('mems.backup.mysqldump'),
            "--host={$database['host']}", "--port={$database['port']}", "--user={$database['username']}",
            '--single-transaction', '--default-character-set=utf8mb4', "--result-file=$folder/database.sql",
            $database['database'],
        ]);

        // mysqldump ends a complete file with this line. A cut-off file does not have it.
        if ($result->failed() || ! str_contains(File::exists("$folder/database.sql") ? $this->lastLine("$folder/database.sql") : '', 'Dump completed')) {
            File::deleteDirectory($folder);
            $this->error('Backup failed. '.trim($result->errorOutput()));

            return self::FAILURE;
        }

        $photos = storage_path('app/private');
        if (File::isDirectory($photos)) {
            File::copyDirectory($photos, "$folder/photos");
        }

        $this->removeOldBackups((int) $this->option('keep'));
        $this->info("Backup saved in $folder");

        return self::SUCCESS;
    }

    private function lastLine(string $file): string
    {
        return (string) file_get_contents($file, offset: max(0, filesize($file) - 200));
    }

    private function removeOldBackups(int $keep): void
    {
        collect(File::directories(config('mems.backup.folder')))
            ->filter(fn (string $path) => preg_match('/^\d{4}-\d\d-\d\d_\d{6}$/', basename($path)) === 1) // only folders made here
            ->sortDesc()->values()->slice(max(1, $keep))
            ->each(fn (string $path) => File::deleteDirectory($path));
    }
}
