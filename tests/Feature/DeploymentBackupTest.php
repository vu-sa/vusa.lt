<?php

use App\Console\Commands\DeploymentBackup;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * The backup is only worth having if a broken one announces itself. These pin the two properties
 * that decide whether a bad dump gets stored as if it were good.
 */
describe('failure is not swallowed', function (): void {
    // The dump is two mysqldump passes into one gzip stream: table data, then the disposable tables
    // as schema only. `{ a; b; }` exits with b's status, so without `set -e` a data pass that died
    // halfway was masked by the schema pass succeeding — and the resulting truncated archive still
    // ended in "-- Dump completed", so the completion check passed too.
    it('aborts the dump when the first pass fails', function (): void {
        $source = File::get(app_path('Console/Commands/DeploymentBackup.php'));

        expect($source)->toContain('set -eo pipefail');
    });

    it('names the archive only after the completion marker is verified', function (): void {
        $source = File::get(app_path('Console/Commands/DeploymentBackup.php'));

        expect($source)->toContain('-- Dump completed')
            ->and(strpos($source, 'isComplete($temp)'))
            ->toBeLessThan(strpos($source, 'rename($temp, $target)'));
    });
});

describe('what the archive contains', function (): void {
    // Telescope is 53% of the production database and activity_log another 32%. Dropping Telescope's
    // rows takes the dump from ~450 MB to ~11 MB; keeping activity_log's is deliberate, because it is
    // audit data rather than debug residue and is pruned on retention instead.
    it('keeps audit data and drops only debug residue', function (): void {
        $reflection = new ReflectionClass(DeploymentBackup::class);
        $schemaOnly = $reflection->getConstant('SCHEMA_ONLY_TABLES');

        expect($schemaOnly)->toContain('telescope_entries')
            ->and($schemaOnly)->not->toContain('activity_log')
            ->and($schemaOnly)->not->toContain('users');
    });

    // A password on the argv is readable via `ps` by every other account on the shared VPS.
    it('never puts the database password on the command line', function (): void {
        $source = File::get(app_path('Console/Commands/DeploymentBackup.php'));

        expect($source)->toContain('--defaults-extra-file=')
            ->and($source)->not->toContain("'-p'.");
    });

    // The VPS hosts other customers' accounts; a 0644 dump hands them the whole database.
    it('writes the archive readable by its owner only', function (): void {
        $source = File::get(app_path('Console/Commands/DeploymentBackup.php'));
        $path = tempnam(sys_get_temp_dir(), 'umask');
        unlink($path);

        Process::run(['bash', '-c', 'umask 077; echo x | gzip -c > '.escapeshellarg($path)]);
        $mode = fileperms($path) & 0777;
        unlink($path);

        expect($source)->toContain('umask 077; set -eo pipefail')
            ->and($mode)->toBe(0600);
    });
});

it('refuses to start on a full disk and sweeps only abandoned dumps', function (): void {
    $storage = sys_get_temp_dir().'/backup-storage-'.Str::random(8);
    File::ensureDirectoryExists("{$storage}/backups");
    $this->app->useStoragePath($storage);
    touch("{$storage}/backups/backup_old.sql.gz.tmp", now()->subDays(2)->timestamp);
    touch("{$storage}/backups/backup_running.sql.gz.tmp");
    app(Kernel::class)->registerCommand(new #[Signature('deployment:backup {--skip-if-recent=} {--keep-days=7}')] class extends DeploymentBackup
    {
        protected function freeDiskSpace(string $directory): float|false
        {
            return 1024;
        }
    });

    $this->artisan('deployment:backup')->expectsOutputToContain('Not enough disk space')->assertFailed();

    expect(array_map(basename(...), File::glob("{$storage}/backups/*")))->toBe(['backup_running.sql.gz.tmp']);
    File::deleteDirectory($storage);
});
