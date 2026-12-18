<?php

use App\Jobs\SyncFileableFilesJob;
use App\Models\FileableFile;
use App\Models\Institution;
use App\Models\Tenant;
use App\Services\Sharepoint\SharepointGraphService;
use Http\Promise\FulfilledPromise;
use Http\Promise\RejectedPromise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Microsoft\Graph\Generated\Models\DriveItem;
use Microsoft\Graph\Generated\Models\ODataErrors\MainError;
use Microsoft\Graph\Generated\Models\ODataErrors\ODataError;
use Microsoft\Graph\GraphServiceClient;
use Microsoft\Kiota\Abstractions\ApiException;

pest()->use(RefreshDatabase::class);

function fakeFileableGraphLookup(DriveItem|Exception ...$results): void
{
    $graph = Mockery::mock(GraphServiceClient::class);
    $graph->shouldReceive('drives->byDriveId->items->byDriveItemId->get')
        ->times(count($results))->andReturn(...array_map(
            fn ($result) => $result instanceof Exception ? new RejectedPromise($result) : new FulfilledPromise($result),
            $results,
        ));

    $service = new ReflectionClass(SharepointGraphService::class)->newInstanceWithoutConstructor();
    new ReflectionProperty($service, 'graph')->setValue($service, $graph);
    new ReflectionProperty($service, 'driveId')->setValue($service, 'test-drive');
    app()->bind(SharepointGraphService::class, fn () => $service);
}

function fileableGraphError(int $status): ApiException
{
    $error = new ApiException;
    $error->setResponseStatusCode($status);

    return $error;
}

test('job has a timeout long enough for the full sequential SharePoint sync and runs where it is not redelivered mid-run', function (): void {
    $job = new SyncFileableFilesJob;

    expect($job->timeout)->toBe(1800)
        ->and($job->connection)->toBe('long-running')
        ->and(config('queue.connections.long-running.retry_after'))->toBeGreaterThan($job->timeout);
});

test('only an item-not-found result hides an attachment during sync', function (): void {
    $institution = Institution::factory()->for(Tenant::main())->create();
    [$throttled, $unavailable, $disconnected, $missing, $missingByCode] = FileableFile::factory()
        ->count(5)->create(['fileable_id' => $institution->id])->sortBy('id')->values()->all();
    $detail = new MainError;
    $detail->setCode('itemNotFound');
    $error = new ODataError;
    $error->setError($detail);
    fakeFileableGraphLookup(fileableGraphError(429), fileableGraphError(503), new RuntimeException('Connection failed'), fileableGraphError(404), $error);
    Log::spy();

    (new SyncFileableFilesJob)->handle();

    expect($throttled->fresh()->deleted_externally_at)->toBeNull()
        ->and($unavailable->fresh()->deleted_externally_at)->toBeNull()
        ->and($disconnected->fresh()->deleted_externally_at)->toBeNull()
        ->and($missing->fresh()->deleted_externally_at)->not->toBeNull()
        ->and($missingByCode->fresh()->deleted_externally_at)->not->toBeNull();
    Log::shouldHaveReceived('info')->with('FileableFile sync completed', [
        'synced' => 0, 'marked_deleted' => 2, 'errors' => 3, 'fileable_type' => 'all',
    ])->once();
});

test('the recovery command clears only confirmed false deletion markers and continues after errors', function (): void {
    $institution = Institution::factory()->for(Tenant::main())->create();
    FileableFile::factory()->create(['fileable_id' => $institution->id]);
    [$unavailable, $missing, $found] = FileableFile::factory()->deletedExternally()
        ->count(3)->create(['fileable_id' => $institution->id])->sortBy('id')->values()->all();
    fakeFileableGraphLookup(fileableGraphError(503), fileableGraphError(404), new DriveItem);

    config(['filesystems.sharepoint.vusa_drive_id' => 'test-drive']);

    $this->artisan('sharepoint:recheck-deleted-files', ['--since' => today()->subDay()->toDateString()])->assertFailed();

    expect($unavailable->fresh()->deleted_externally_at)->not->toBeNull()
        ->and($missing->fresh()->deleted_externally_at)->not->toBeNull()
        ->and($found->fresh()->deleted_externally_at)->toBeNull();
});

test('the recovery command leaves deletions outside the window alone and changes nothing on a dry run', function (): void {
    config(['filesystems.sharepoint.vusa_drive_id' => 'test-drive']);
    $institution = Institution::factory()->for(Tenant::main())->create();
    $adminDeleted = FileableFile::factory()->create(['fileable_id' => $institution->id, 'deleted_externally_at' => now()->subMonth()]);
    $hiddenBySync = FileableFile::factory()->create(['fileable_id' => $institution->id, 'deleted_externally_at' => now()->subDay()]);
    fakeFileableGraphLookup(new DriveItem);

    $this->artisan('sharepoint:recheck-deleted-files', ['--since' => today()->subWeek()->toDateString(), '--dry-run' => true])
        ->expectsOutputToContain('Would restore 1')
        ->assertSuccessful();

    expect($hiddenBySync->fresh()->deleted_externally_at)->not->toBeNull()
        ->and($adminDeleted->fresh()->deleted_externally_at)->not->toBeNull();
});

test('the recovery command refuses to run without a window or a configured drive', function (): void {
    config(['filesystems.sharepoint.vusa_drive_id' => null]);
    $this->artisan('sharepoint:recheck-deleted-files', ['--since' => today()->toDateString()])->assertFailed();

    config(['filesystems.sharepoint.vusa_drive_id' => 'test-drive']);
    $this->artisan('sharepoint:recheck-deleted-files')->assertFailed();
});

test('a sync that finds most attachments missing marks none of them', function (): void {
    $institution = Institution::factory()->for(Tenant::main())->create();
    $files = FileableFile::factory()->count(21)->create(['fileable_id' => $institution->id]);
    fakeFileableGraphLookup(...array_fill(0, 21, fileableGraphError(404)));

    (new SyncFileableFilesJob)->handle();

    expect(FileableFile::query()->whereKey($files->modelKeys())->whereNotNull('deleted_externally_at')->count())->toBe(0);
});
