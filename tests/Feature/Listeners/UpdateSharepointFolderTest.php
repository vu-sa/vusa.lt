<?php

use App\Events\FileableNameUpdated;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Tenant;
use App\Services\Sharepoint\SharepointFileService;
use App\Services\Sharepoint\SharepointGraphService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Microsoft\Graph\Generated\Models\DriveItem;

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

    test('the SharePoint rename runs only after a committed institution edit', function (): void {
        $institution = Institution::factory()->for($this->tenant)->create(['name' => ['lt' => 'Original Name', 'en' => 'Original Name']]);
        $path = SharepointFileService::pathForFileableDriveItem($institution);
        $graph = Mockery::spy(SharepointGraphService::class);
        $graph->shouldReceive('getDriveItemObjectByPath')->once()->with($path)->andReturn(new DriveItem);
        $graph->shouldReceive('updateDriveItemByPath')->once()->with($path, ['name' => 'New Name'])->andReturn(new DriveItem);
        app()->bind(SharepointGraphService::class, fn () => $graph);
        app()->instance('env', 'local');
        $newName = ['lt' => 'New Name', 'en' => 'New Name'];

        try {
            expect(fn () => DB::transaction(function () use ($institution, $newName): void {
                $institution->update(['name' => $newName]);

                throw new RuntimeException('Editing failed');
            }))->toThrow(RuntimeException::class, 'Editing failed');
            $graph->shouldNotHaveReceived('getDriveItemObjectByPath');
            $graph->shouldNotHaveReceived('updateDriveItemByPath');
            expect($institution->refresh()->getTranslation('name', 'lt'))->toBe('Original Name');

            DB::transaction(function () use ($institution, $newName, $graph): void {
                $institution->update(['name' => $newName]);
                $graph->shouldNotHaveReceived('getDriveItemObjectByPath');
                $graph->shouldNotHaveReceived('updateDriveItemByPath');
            });
        } finally {
            app()->instance('env', 'testing');
        }

        $graph->shouldHaveReceived('updateDriveItemByPath')->once();
    });
});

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
