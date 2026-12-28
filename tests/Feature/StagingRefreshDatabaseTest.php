<?php

use App\Console\Commands\StagingRefreshDatabase;
use App\Models\FileableFile;
use App\Models\Navigation;
use App\Models\QuickLink;
use App\Models\Tenant;
use App\Models\User;
use App\Services\StagingAccountScrubber;
use App\Services\StagingMediaStore;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Console\ClosureCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $connection = (string) config('database.default');

    config([
        'app.staging_refresh.expected_database' => config("database.connections.{$connection}.database"),
        'app.staging_refresh.expected_database_username' => 'staging_test_user',
        "database.connections.{$connection}.username" => 'staging_test_user',
    ]);
});

/**
 * This command drops every table in the database it points at. The guard is the only thing that
 * decides which database that is, so it gets tested harder than the happy path.
 */
describe('the environment guard', function (): void {
    test('it refuses to run outside staging', function (string $environment): void {
        config(['app.env' => $environment]);

        $this->artisan('staging:refresh-database')
            ->expectsOutputToContain('Refused')
            ->assertExitCode(1);
    })->with(['production', 'local', 'testing', '']);

    test('it refuses before reading any configuration', function (): void {
        // A misconfigured source must not be what stops a production run — the guard has to fire
        // first, or the command's safety depends on an unrelated env var being absent.
        config([
            'app.env' => 'production',
            'app.staging_refresh.source_backup_dir' => '/tmp',
        ]);

        $this->artisan('staging:refresh-database')
            ->expectsOutputToContain('Refused')
            ->assertExitCode(1);
    });

    test('it does not drop any tables when refused', function (): void {
        config(['app.env' => 'production']);

        $before = DB::table('users')->count();

        $this->artisan('staging:refresh-database')->assertExitCode(1);

        expect(DB::table('users')->count())->toBe($before);
    });

    test('it refuses a staging database that does not match the expected target', function (): void {
        config([
            'app.env' => 'staging',
            'app.staging_refresh.expected_database' => 'expected_staging_database',
        ]);

        $before = DB::table('users')->count();

        $this->artisan('staging:refresh-database', ['--scrub-only' => true, '--skip-reindex' => true])
            ->expectsOutputToContain('database target is not verified')
            ->assertExitCode(1);

        expect(DB::table('users')->count())->toBe($before);
    });

    test('it refuses a source directory that is its own backups folder', function (): void {
        // Production and staging both have storage/backups on the same VPS. Restoring staging from
        // staging succeeds silently and looks like a working refresh.
        config([
            'app.env' => 'staging',
            'app.staging_refresh.source_backup_dir' => storage_path('backups'),
        ]);
        File::ensureDirectoryExists(storage_path('backups'));

        $this->artisan('staging:refresh-database')
            ->expectsOutputToContain("this application's own storage/backups")
            ->assertExitCode(1);
    });

    test('it refuses an unsafe media disk before dropping any tables', function (): void {
        $source = sys_get_temp_dir().'/staging-refresh-source-'.Str::random(8);
        $outside = sys_get_temp_dir().'/staging-media-outside-'.Str::random(8);
        File::ensureDirectoryExists($source);
        File::ensureDirectoryExists($outside);
        File::put($source.'/backup_2026-10-01.sql.gz', '');
        config([
            'app.env' => 'staging',
            'app.staging_refresh.source_backup_dir' => $source,
            'filesystems.disks.stagingMedia.root' => $outside,
        ]);

        $before = DB::table('users')->count();

        $this->artisan('staging:refresh-database', ['--skip-reindex' => true])
            ->expectsOutputToContain('Refused to empty the staging media disk')
            ->assertExitCode(1);

        expect(DB::table('users')->count())->toBe($before);

        File::deleteDirectory($source);
        File::deleteDirectory($outside);
    });

    test('it gets past the guard in staging and fails on the source instead', function (): void {
        config([
            'app.env' => 'staging',
            'app.staging_refresh.source_backup_dir' => null,
        ]);

        $this->artisan('staging:refresh-database')
            ->expectsOutputToContain('No source directory configured')
            ->assertExitCode(1);
    });
});

describe('scrubbing personal data', function (): void {
    beforeEach(function (): void {
        config([
            'app.env' => 'staging',
            'app.staging_refresh.email_allowlist' => 'keep@vusa.lt, second@vusa.lt',
        ]);
    });

    test('it rewrites every address outside the allowlist', function (): void {
        $scrubbed = User::factory()->create(['email' => 'student@stud.vu.lt', 'phone' => '+37060000000']);

        $this->artisan('staging:refresh-database', ['--scrub-only' => true, '--skip-reindex' => true])
            ->assertExitCode(0);

        $scrubbed->refresh();

        expect($scrubbed->email)->toBe("user{$scrubbed->id}@staging.invalid")
            ->and($scrubbed->phone)->toBeNull();
    });

    test('it leaves allowlisted addresses alone so staging mail still reaches someone', function (): void {
        $kept = User::factory()->create(['email' => 'keep@vusa.lt']);

        $this->artisan('staging:refresh-database', ['--scrub-only' => true, '--skip-reindex' => true])
            ->assertExitCode(0);

        expect($kept->refresh()->email)->toBe('keep@vusa.lt');
    });

    test('temporary email preservation still clears phones and remember tokens', function (): void {
        $user = User::factory()->create([
            'email' => 'student@stud.vu.lt',
            'phone' => '+37060000000',
            'remember_token' => 'production-token',
        ]);

        app(StagingAccountScrubber::class)->scrub(true);

        expect($user->refresh()->email)->toBe('student@stud.vu.lt')
            ->and($user->phone)->toBeNull()
            ->and($user->remember_token)->toBeNull();
    });

    test('scrub-only rewrites emails even when temporary preservation is enabled', function (): void {
        config(['app.staging_refresh.preserve_account_emails' => true]);
        $user = User::factory()->create(['email' => 'student@stud.vu.lt']);

        $this->artisan('staging:refresh-database', ['--scrub-only' => true, '--skip-reindex' => true])
            ->assertExitCode(0);

        expect($user->refresh()->email)->toBe("user{$user->id}@staging.invalid");
    });

    test('it leaves no address that could reach a real person', function (): void {
        User::factory()->create(['email' => 'a@stud.vu.lt']);
        User::factory()->create(['email' => 'b@vusa.lt']);
        User::factory()->create(['email' => 'keep@vusa.lt']);

        $this->artisan('staging:refresh-database', ['--scrub-only' => true, '--skip-reindex' => true])
            ->assertExitCode(0);

        $reachable = DB::table('users')
            ->whereNotIn('email', ['keep@vusa.lt', 'second@vusa.lt'])
            ->where('email', 'not like', '%@staging.invalid')
            ->count();

        expect($reachable)->toBe(0);
    });

    test('it empties the tables that would replay production state', function (): void {
        $user = User::factory()->create();

        DB::table('notifications')->insert([
            'id' => Str::uuid()->toString(),
            'type' => 'App\\Notifications\\Test',
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'data' => '{}',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('push_subscriptions')->insert([
            'subscribable_type' => $user->getMorphClass(),
            'subscribable_id' => $user->id,
            'endpoint' => 'https://push.example.test/subscription',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('staging:refresh-database', ['--scrub-only' => true, '--skip-reindex' => true])
            ->assertExitCode(0);

        expect(DB::table('notifications')->count())->toBe(0)
            ->and(DB::table('push_subscriptions')->count())->toBe(0);
    });

    test('it drops the outcomes of production tasks and starts the heartbeats afresh', function (): void {
        DB::table('scheduled_task_runs')->delete();
        DB::table('scheduled_task_runs')->insert([
            ['name' => 'task:database-backup', 'last_success_at' => now('UTC')->subDay()],
            ['name' => 'heartbeat:queue', 'last_success_at' => now('UTC')->subDay()],
        ]);

        $this->artisan('staging:refresh-database', ['--scrub-only' => true, '--skip-reindex' => true])->assertExitCode(0);

        $run = DB::table('scheduled_task_runs')->sole();
        expect($run->name)->toBe('heartbeat:queue')
            ->and($run->last_success_at)->toBeGreaterThan(now('UTC')->subMinute()->toDateTimeString());
    })->skip(fn (): bool => ! Schema::hasTable('scheduled_task_runs'), 'Needs the table from the failure alerts change.');

    test('it empties production fileable files only when staging SharePoint is writable', function (bool $readOnly, int $remaining): void {
        config(['app.sharepoint_read_only' => $readOnly]);
        FileableFile::factory()->create();

        $this->artisan('staging:refresh-database', ['--scrub-only' => true, '--skip-reindex' => true])
            ->assertExitCode(0);

        expect(DB::table('fileable_files')->count())->toBe($remaining);
    })->with([
        'writable test site' => [false, 0],
        'read-only' => [true, 1],
    ]);

    test('it empties Telescope tables with a foreign-key relationship', function (): void {
        Schema::drop('telescope_entries_tags');
        Schema::create('telescope_entries_tags', function (Blueprint $table): void {
            $table->char('entry_uuid', 36);
            $table->string('tag');
            $table->foreign('entry_uuid')->references('uuid')->on('telescope_entries');
        });

        $entryUuid = Str::uuid()->toString();

        DB::table('telescope_entries')->insert([
            'uuid' => $entryUuid,
            'batch_id' => Str::uuid()->toString(),
            'should_display_on_index' => true,
            'type' => 'request',
            'content' => '{}',
            'created_at' => now(),
        ]);
        DB::table('telescope_entries_tags')->insert([
            'entry_uuid' => $entryUuid,
            'tag' => 'staging',
        ]);

        $this->artisan('staging:refresh-database', ['--scrub-only' => true, '--skip-reindex' => true])
            ->assertExitCode(0);

        $this->assertDatabaseEmpty('telescope_entries')
            ->assertDatabaseEmpty('telescope_entries_tags');
    });

    test('it rewrites production navigation and quick-link URLs for staging', function (): void {
        config(['app.url' => 'https://www.naujas.vusa.lt']);
        $navigation = Navigation::factory()->create(['url' => 'https://www.vusa.lt/lt/naujienos']);
        $quickLink = QuickLink::factory()->for(Tenant::factory())->create(['link' => 'https://www.vusa.lt/en/documents']);

        $this->artisan('staging:refresh-database', ['--scrub-only' => true, '--skip-reindex' => true])
            ->assertExitCode(0);

        expect($navigation->refresh()->url)->toBe('https://www.naujas.vusa.lt/lt/naujienos')
            ->and($quickLink->refresh()->link)->toBe('https://www.naujas.vusa.lt/en/documents');
    });

    test('scrub-only still refuses outside staging', function (): void {
        config(['app.env' => 'production']);
        $user = User::factory()->create(['email' => 'student@stud.vu.lt']);

        $this->artisan('staging:refresh-database', ['--scrub-only' => true])->assertExitCode(1);

        expect($user->refresh()->email)->toBe('student@stud.vu.lt');
    });
});

describe('the scheduled task', function (): void {
    test('it is only scheduled on staging', function (): void {
        // Registered from routes/console.php behind the same environment check, so production's
        // scheduler never even lists it.
        $names = collect(app(Schedule::class)->events())
            ->map(fn ($event) => $event->description)
            ->all();

        expect($names)->not->toContain('staging:refresh-database');
    });
});

describe('maintenance during the import', function (): void {
    beforeEach(function (): void {
        $this->source = sys_get_temp_dir().'/staging-refresh-source-'.Str::random(8);
        File::ensureDirectoryExists($this->source);
        File::put($this->source.'/backup_20261001_000000.sql.gz', '');
        config(['app.env' => 'staging', 'app.staging_refresh.source_backup_dir' => $this->source]);

        $this->calls = $calls = new ArrayObject;
        foreach (['down {--retry=} {--render=}', 'up', 'migrate {--force}'] as $signature) {
            app(Kernel::class)->registerCommand(new ClosureCommand($signature, fn (): int => $calls->append(Str::before($signature, ' ')) ?? 0));
        }
    });

    afterEach(fn () => File::deleteDirectory($this->source));

    test('a failed import leaves staging down', function (): void {
        $this->mock(StagingMediaStore::class)->shouldReceive('rootError')->andReturnNull();
        app(Kernel::class)->registerCommand(new #[Signature('staging:refresh-database {--source=} {--scrub-only} {--skip-reindex}')] class extends StagingRefreshDatabase
        {
            protected function dropAllTables(): bool
            {
                return true;
            }

            protected function import(string $backup): bool
            {
                return false;
            }
        });

        $this->artisan('staging:refresh-database', ['--skip-reindex' => true])
            ->expectsOutputToContain('stays in maintenance mode')->assertFailed();

        expect($this->calls->getArrayCopy())->toBe(['down']);
    });

    test('a stale backup is refused before anything is touched', function (): void {
        touch($this->source.'/backup_20261001_000000.sql.gz', now()->subHours(49)->timestamp);

        $this->artisan('staging:refresh-database')->expectsOutputToContain('older than 48 hours')->assertFailed();

        expect($this->calls->getArrayCopy())->toBe([]);
    });

    test('a failed migration is reported', function (): void {
        app(Kernel::class)->registerCommand(new ClosureCommand('migrate {--force}', fn (): int => 1));

        $this->artisan('staging:refresh-database', ['--scrub-only' => true, '--skip-reindex' => true])
            ->expectsOutputToContain('Migrations failed')->assertFailed();
    });
});
