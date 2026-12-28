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

    expect(fn () => (new SyncFileableFilesJob)->handle())->toThrow(RuntimeException::class, 'failed for 3 of 5 files')
        ->and($throttled->fresh()->deleted_externally_at)->toBeNull()
        ->and($unavailable->fresh()->deleted_externally_at)->toBeNull()
        ->and($disconnected->fresh()->deleted_externally_at)->toBeNull()
        ->and($missing->fresh()->deleted_externally_at)->not->toBeNull()
        ->and($missingByCode->fresh()->deleted_externally_at)->not->toBeNull();
    Log::shouldHaveReceived('info')->with('FileableFile sync completed', [
        'synced' => 0, 'marked_deleted' => 2, 'errors' => 3, 'fileable_type' => 'all',
    ])->once();
});

test('a sync that finds every attachment missing fails and marks none of them', function (int $count): void {
    $institution = Institution::factory()->for(Tenant::main())->create();
    $files = FileableFile::factory()->count($count)->create(['fileable_id' => $institution->id]);
    fakeFileableGraphLookup(...array_fill(0, $count, fileableGraphError(404)));

    expect(fn () => (new SyncFileableFilesJob)->handle())->toThrow(RuntimeException::class, 'refused to mark')
        ->and(FileableFile::query()->whereKey($files->modelKeys())->whereNotNull('deleted_externally_at')->count())->toBe(0);
})->with([2, 6]);
