<?php

use App\Events\FileableNameUpdated;
use App\Jobs\RenameSharepointFolderJob;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Tenant;
use App\Services\Sharepoint\SharepointFileService;
use App\Services\Sharepoint\SharepointGraphService;
use Http\Promise\FulfilledPromise;
use Http\Promise\RejectedPromise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Microsoft\Graph\Generated\Models\DriveItem;
use Microsoft\Graph\GraphServiceClient;
use Microsoft\Kiota\Abstractions\ApiException;

pest()->use(RefreshDatabase::class);

describe('UpdateSharepointFolder Listener', function (): void {
    beforeEach(function (): void {
        $this->tenant = Tenant::factory()->create(['shortname' => 'test-tenant']);
    });

    test('event is dispatched when existing Institution name changes', function (): void {
        // Create institution first (without faking events for creation)
        $institution = Institution::factory()->for($this->tenant)->create([
            'name' => ['lt' => 'Original Name', 'en' => 'Original Name EN'],
        ]);

        // Now fake events for the update
        Event::fake([FileableNameUpdated::class]);

        $institution->name = ['lt' => 'New Name', 'en' => 'New Name EN'];
        $institution->save();

        Event::assertDispatched(FileableNameUpdated::class, fn ($event) => $event->fileable->is($institution));
    });

    test('event is NOT dispatched when Institution name does not change', function (): void {
        // Create institution first (without faking events for creation)
        $institution = Institution::factory()->for($this->tenant)->create([
            'name' => ['lt' => 'Original Name', 'en' => 'Original Name EN'],
            'short_name' => 'OldShort',
        ]);

        // Now fake events for the update
        Event::fake([FileableNameUpdated::class]);

        // Change a different field
        $institution->short_name = 'NewShort';
        $institution->save();

        Event::assertNotDispatched(FileableNameUpdated::class);
    });

    test('the event carries the original name after the database row is written', function (): void {
        $institution = Institution::factory()->for($this->tenant)->create([
            'name' => ['lt' => 'Original Name', 'en' => 'Original Name EN'],
        ]);

        $originalName = null;
        $persistedName = null;

        Event::listen(FileableNameUpdated::class, function ($event) use (&$originalName, &$persistedName): void {
            $originalName = json_decode($event->fileable->getRawOriginal('name'), true)['lt'];
            $persistedName = $event->fileable->fresh()->getTranslation('name', 'lt');
        });

        $institution->name = ['lt' => 'New Name', 'en' => 'New Name EN'];
        $institution->save();

        expect($originalName)->toBe('Original Name')->and($persistedName)->toBe('New Name');
    });

    test('the SharePoint rename is queued only after a committed institution edit', function (): void {
        Queue::fake([RenameSharepointFolderJob::class]);
        $institution = Institution::factory()->for($this->tenant)->create(['name' => ['lt' => 'Original Name', 'en' => 'Original Name']]);
        $path = SharepointFileService::pathForFileableDriveItem($institution);
        app()->instance('env', 'local');
        $newName = ['lt' => 'New Name', 'en' => 'New Name'];

        try {
            expect(fn () => DB::transaction(function () use ($institution, $newName): void {
                $institution->update(['name' => $newName]);

                throw new RuntimeException('Editing failed');
            }))->toThrow(RuntimeException::class, 'Editing failed');
            Queue::assertNotPushed(RenameSharepointFolderJob::class);
            expect($institution->refresh()->getTranslation('name', 'lt'))->toBe('Original Name');

            DB::transaction(function () use ($institution, $newName): void {
                $institution->update(['name' => $newName]);
                Queue::assertNotPushed(RenameSharepointFolderJob::class);
            });
        } finally {
            app()->instance('env', 'testing');
        }

        Queue::assertPushed(RenameSharepointFolderJob::class, fn (RenameSharepointFolderJob $job): bool => $job->fileableType === Institution::class
            && $job->fileableId === $institution->getKey()
            && $job->oldPath === $path
            && $job->oldName === 'Original Name');
        Queue::assertPushed(RenameSharepointFolderJob::class, 1);
    });
});

test('successive edits rename the original folder to the current name in either queue order', function (bool $reverse): void {
    $institution = Institution::factory()->create(['name' => ['lt' => 'A', 'en' => 'A']]);
    $pathA = SharepointFileService::pathForFileableDriveItem($institution);
    $institution->update(['name' => ['lt' => 'B', 'en' => 'B']]);
    $pathB = SharepointFileService::pathForFileableDriveItem($institution);
    $institution->update(['name' => ['lt' => 'C', 'en' => 'C']]);

    $folder = new DriveItem;
    $folder->setId('folder-id');
    $graph = Mockery::mock(SharepointGraphService::class);
    $graph->shouldReceive('findDriveItemByPath')->once()->with($pathA)->andReturn($folder);
    $graph->shouldReceive('findDriveItemByPath')->once()->with($pathB)->andReturnNull();
    $graph->shouldReceive('renameDriveItem')->once()->with('folder-id', 'C');
    app()->bind(SharepointGraphService::class, fn () => $graph);

    $jobs = [
        new RenameSharepointFolderJob(Institution::class, $institution->getKey(), $pathA, 'A'),
        new RenameSharepointFolderJob(Institution::class, $institution->getKey(), $pathB, 'B'),
    ];

    foreach ($reverse ? array_reverse($jobs) : $jobs as $job) {
        $job->handle();
    }
})->with(['first edit first' => false, 'second edit first' => true]);

test('a queued rename skips a deleted record', function (): void {
    $institution = Institution::factory()->create();
    $job = new RenameSharepointFolderJob(Institution::class, $institution->getKey(), 'Old', 'Old');
    $institution->delete();
    $graph = Mockery::spy(SharepointGraphService::class);
    app()->bind(SharepointGraphService::class, fn () => $graph);

    $job->handle();

    $graph->shouldNotHaveReceived('findDriveItemByPath');
});

test('a queued rename respects the current staging write restriction', function (): void {
    config(['app.env' => 'staging', 'app.sharepoint_read_only' => true]);
    $institution = Institution::factory()->create(['name' => ['lt' => 'New', 'en' => 'New']]);
    $graph = Mockery::spy(SharepointGraphService::class);
    app()->bind(SharepointGraphService::class, fn () => $graph);

    (new RenameSharepointFolderJob(Institution::class, $institution->getKey(), 'Old', 'Old'))->handle();

    $graph->shouldNotHaveReceived('findDriveItemByPath');
});

test('only a Graph 404 is treated as an absent folder during a rename', function (bool $duringPatch, int $status): void {
    $institution = Institution::factory()->create(['name' => ['lt' => 'New', 'en' => 'New']]);
    $folder = new DriveItem;
    $folder->setId('folder-id');
    $exception = new ApiException('Graph request failed');
    $exception->setResponseStatusCode($status);
    $client = Mockery::mock(GraphServiceClient::class);
    $client->shouldReceive('drives->byDriveId->root->withUrl->get')->once()
        ->andReturn($duringPatch ? new FulfilledPromise($folder) : new RejectedPromise($exception));

    if ($duringPatch) {
        $client->shouldReceive('drives->byDriveId->items->byDriveItemId->patch')->once()
            ->withArgs(fn (DriveItem $changes): bool => $changes->getName() === 'New')
            ->andReturn(new RejectedPromise($exception));
    }

    $service = new SharepointGraphService(siteId: 'test-site', driveId: 'test-drive');
    new ReflectionProperty($service, 'graph')->setValue($service, $client);
    app()->bind(SharepointGraphService::class, fn () => $service);
    $job = new RenameSharepointFolderJob(Institution::class, $institution->getKey(), 'Old', 'Old');

    if ($status === 404) {
        $job->handle();
    } else {
        expect(fn () => $job->handle())->toThrow(ApiException::class, 'Graph request failed');
    }
})->with([
    'lookup not found' => [false, 404],
    'rename not found' => [true, 404],
    'lookup outage' => [false, 503],
    'rename outage' => [true, 503],
]);

describe('Meeting SharePoint folder renaming', function (): void {
    beforeEach(function (): void {
        $this->tenant = Tenant::factory()->create(['shortname' => 'test-tenant']);
        $this->institution = Institution::factory()->for($this->tenant)->create();
    });

    test('event is dispatched when existing Meeting start_time changes', function (): void {
        // Create meeting first (without faking events for creation)
        $meeting = Meeting::factory()->create([
            'start_time' => '2025-10-27 15:00:00',
        ]);
        $meeting->institutions()->attach($this->institution);

        // Now fake events for the update
        Event::fake([FileableNameUpdated::class]);

        $meeting->start_time = '2025-10-27 13:00:00';
        $meeting->save();

        Event::assertDispatched(FileableNameUpdated::class, fn ($event) => $event->fileable->is($meeting));
    });

    test('event is NOT dispatched when Meeting start_time does not change', function (): void {
        // Create meeting first (without faking events for creation)
        $meeting = Meeting::factory()->create([
            'start_time' => '2025-10-27 15:00:00',
        ]);
        $meeting->institutions()->attach($this->institution);

        // Now fake events for the update
        Event::fake([FileableNameUpdated::class]);

        // Change a different field
        $meeting->title = 'New Title';
        $meeting->save();

        Event::assertNotDispatched(FileableNameUpdated::class);
    });

});
