<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'mems-backup-'.uniqid();
        config(['mems.backup.folder' => $this->folder]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    public function test_backup_contains_every_table_and_removes_only_old_backups(): void
    {
        foreach (['2020-01-01_000000', '2020-01-02_000000', 'my-own-folder'] as $name) {
            File::makeDirectory("$this->folder/$name", recursive: true);
        }

        $this->artisan('mems:backup', ['--keep' => 2])->assertSuccessful();

        $names = collect(File::directories($this->folder))->map(fn ($path) => basename($path));
        $this->assertFalse($names->contains('2020-01-01_000000'));
        $this->assertTrue($names->contains('2020-01-02_000000'));
        $this->assertTrue($names->contains('my-own-folder'));

        $sql = File::get("$this->folder/{$names->sortDesc()->first(fn ($name) => $name[0] === '2')}/database.sql");
        foreach (['equipment', 'maintenance_requests', 'request_status_logs', 'part_usage', 'audit_logs'] as $table) {
            $this->assertStringContainsString("CREATE TABLE `$table`", $sql);
        }
    }

    public function test_a_failed_backup_reports_the_failure_and_leaves_no_folder(): void
    {
        config(['database.connections.mysql.port' => 1]);

        $this->artisan('mems:backup')->assertFailed();
        $this->assertSame([], File::directories($this->folder));
    }
}
