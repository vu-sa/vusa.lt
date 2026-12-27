<?php

use App\Enums\DocumentStatus;
use App\Exceptions\SharepointItemNotFoundException;
use App\Jobs\SyncDocumentFromSharePointJob;
use App\Jobs\SyncStaleDocumentsJob;
use App\Models\Document;
use App\Models\User;
use App\Services\Sharepoint\DocumentSharepointSyncService;
use App\Services\Sharepoint\SharepointGraphService;
use Http\Promise\RejectedPromise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Microsoft\Graph\Generated\Models\DriveItem;
use Microsoft\Graph\Generated\Models\FieldValueSet;
use Microsoft\Graph\Generated\Models\Folder;
use Microsoft\Graph\Generated\Models\ODataErrors\ODataError;
use Microsoft\Graph\GraphServiceClient;
use Microsoft\Kiota\Abstractions\ApiException;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    Queue::fake();
    // Completely disable Scout indexing for tests to avoid extra job queuing
    config(['scout.driver' => null]);
    config(['scout.queue' => false]);
    config(['scout.after_commit' => false]);
});

describe('Document Sync Jobs', function (): void {
    test('excluded documents do not consume the rolling refresh quota', function (string $status, int $attempts, int $hoursSinceAttempt, int $eligibleAge): void {
        $this->freezeTime();
        $excluded = Document::factory()->create([
            'checked_at' => now()->subDays(30),
            'sync_status' => $status,
            'sync_attempts' => $attempts,
            'last_sync_attempt_at' => now()->subHours($hoursSinceAttempt),
        ]);
        $eligible = Document::factory()->create([
            'checked_at' => now()->subDays($eligibleAge),
            'sync_status' => 'success',
        ]);

        (new SyncStaleDocumentsJob)->handle();

        Queue::assertPushed(SyncDocumentFromSharePointJob::class, 1);
        Queue::assertPushed(SyncDocumentFromSharePointJob::class, fn ($job) => $job->document->is($eligible));
        Queue::assertNotPushed(SyncDocumentFromSharePointJob::class, fn ($job) => $job->document->is($excluded));
    })->with([
        'over the failure cap' => ['failed', 6, 7],
        'over the cap regardless of status' => ['success', 6, 7],
        'cooling down at three failures' => ['failed', 3, 2],
    ])->with([
        'critical replacement' => 15,
        'additional replacement' => 10,
    ]);

    test('rolling refresh retains eligible retry boundaries', function (string $status, int $attempts, ?int $hoursSinceAttempt): void {
        $this->freezeTime();
        $document = Document::factory()->create([
            'checked_at' => now()->subDays(15),
            'sync_status' => $status,
            'sync_attempts' => $attempts,
            'last_sync_attempt_at' => $hoursSinceAttempt === null ? null : now()->subHours($hoursSinceAttempt),
        ]);

        (new SyncStaleDocumentsJob)->handle();

        Queue::assertPushed(SyncDocumentFromSharePointJob::class, 1);
        Queue::assertPushed(SyncDocumentFromSharePointJob::class, fn ($job) => $job->document->is($document));
    })->with([
        'five failures exactly six hours ago' => ['failed', 5, 6],
        'no last attempt timestamp' => ['failed', 3, null],
        'only two recent failures' => ['failed', 2, 1],
        'successful status does not cool down' => ['success', 3, 1],
        'pending status does not cool down' => ['pending', 3, 1],
        'given up on a week ago' => ['failed', 7, 168],
        'stuck syncing for over an hour' => ['syncing', 1, 2],
    ]);

    test('individual sync job can be created and has correct properties', function (): void {
        $document = Document::factory()->create();

        $job = new SyncDocumentFromSharePointJob($document);

        expect($job->document->id)->toBe($document->id)
            ->and($job->maxExceptions)->toBe(3)
            ->and($job->middleware()[0]->getLockKey($job))->toBe('laravel-queue-overlap:document-sharepoint:'.$document->id)
            ->and($job->timeout)->toBeLessThan(config('queue.connections.redis.retry_after'))
            ->and($job->queue)->toBeNull()
            ->and($job->deleteWhenMissingModels)->toBeTrue();
    });

    test('rolling refresh job identifies documents for 14-day cycle correctly', function (): void {
        // Create critical documents (older than 14 days, should have priority)
        $criticalDocument1 = Document::factory()->create([
            'checked_at' => now()->subDays(15), // Critical - older than 14 days
            'sync_status' => 'success',
            'status' => DocumentStatus::Published,
            'anonymous_url' => 'https://example.com/doc1',
        ]);

        $criticalDocument2 = Document::factory()->create([
            'checked_at' => null, // Never checked - critical
            'sync_status' => 'pending',
            'status' => DocumentStatus::Published,
        ]);

        // Create documents in 7-14 day range (may be selected to fill quota)
        $recentDocument = Document::factory()->create([
            'checked_at' => now()->subDays(10), // Within 7-14 day range
            'sync_status' => 'success',
        ]);

        // Create fresh documents (should not be selected)
        $freshDocument = Document::factory()->create([
            'checked_at' => now()->subDays(3), // Fresh (less than 7 days)
            'sync_status' => 'success',
        ]);

        // Run the rolling refresh job
        $job = new SyncStaleDocumentsJob;
        $job->handle();

        // With 4 total documents, the dynamic quota should be at least 1 (4/14 = 0.28, ceil = 1)
        // Critical documents should be prioritized
        Queue::assertPushed(SyncDocumentFromSharePointJob::class, fn ($job) => in_array($job->document->id, [$criticalDocument1->id, $criticalDocument2->id]));

        // Fresh document should not be selected
        Queue::assertNotPushed(SyncDocumentFromSharePointJob::class, fn ($job) => $job->document->id === $freshDocument->id);

        // Verify at least one job was pushed (quota-based, so exact count varies)
        $pushedCount = collect(Queue::pushed(SyncDocumentFromSharePointJob::class))->count();
        expect($pushedCount)->toBeGreaterThan(0);
    });

    test('rolling refresh job skips documents with excessive failures', function (int $age): void {
        $this->freezeTime();
        Document::factory()->create([
            'checked_at' => now()->subDays($age),
            'sync_status' => 'failed',
            'sync_attempts' => 7,
            'last_sync_attempt_at' => now()->subHours(1),
        ]);

        $job = new SyncStaleDocumentsJob;
        $job->handle();

        Queue::assertNothingPushed();
    })->with([15, 10]);

    test('rolling refresh job skips recently failed documents', function (int $age): void {
        $this->freezeTime();
        Document::factory()->create([
            'checked_at' => now()->subDays($age),
            'sync_status' => 'failed',
            'sync_attempts' => 4, // Under failure limit but failed recently
            'last_sync_attempt_at' => now()->subHours(2), // Recent failure (within 6 hours)
        ]);

        $job = new SyncStaleDocumentsJob;
        $job->handle();

        Queue::assertNothingPushed();
    })->with([15, 10]);

    test('rolling refresh job uses fixed ceil(total / 14) daily quota', function (): void {
        Document::factory()->count(14)->create([
            'checked_at' => now()->subDays(15),
            'sync_status' => 'success',
        ]);

        (new SyncStaleDocumentsJob)->handle();

        Queue::assertPushed(SyncDocumentFromSharePointJob::class, 1);
    });

    test('rolling refresh job dispatches exact batch size and deterministic order without starving unlinked documents', function (): void {
        $this->freezeTime();
        Log::spy();

        $staleUnlinked = Document::factory()->create([
            'checked_at' => now()->subDays(12),
            'anonymous_url' => null,
            'sync_status' => 'success',
        ]);
        $staleLinked = Document::factory()->create([
            'checked_at' => now()->subDays(10),
            'anonymous_url' => 'https://example.com/stale-linked',
            'sync_status' => 'success',
        ]);
        $criticalUnlinked = Document::factory()->create([
            'checked_at' => now()->subDays(15),
            'anonymous_url' => null,
            'sync_status' => 'success',
        ]);
        $criticalLinkedTieA = Document::factory()->create([
            'checked_at' => now()->subDays(16),
            'anonymous_url' => 'https://example.com/tie-a',
            'sync_status' => 'success',
        ]);
        $criticalLinkedTieB = Document::factory()->create([
            'checked_at' => now()->subDays(16),
            'anonymous_url' => 'https://example.com/tie-b',
            'sync_status' => 'success',
        ]);
        $criticalLinkedOld = Document::factory()->create([
            'checked_at' => now()->subDays(20),
            'anonymous_url' => 'https://example.com/old',
            'sync_status' => 'success',
        ]);
        $criticalLinkedNever = Document::factory()->create([
            'checked_at' => null,
            'anonymous_url' => 'https://example.com/never',
            'sync_status' => 'pending',
        ]);

        // 29 published total -> fixed daily quota ceil(29 / 14) = 3.
        Document::factory()->count(22)->create([
            'checked_at' => now()->subDays(2),
            'sync_status' => 'success',
        ]);

        (new SyncStaleDocumentsJob)->handle();

        $firstBatch = collect(Queue::pushed(SyncDocumentFromSharePointJob::class));
        expect($firstBatch->pluck('document.id')->all())->toBe([
            $criticalLinkedNever->id,
            $criticalLinkedOld->id,
            $criticalLinkedTieA->id,
        ])->and($firstBatch->map(fn (SyncDocumentFromSharePointJob $job) => $job->delay->getTimestampMs())->all())->toBe([
            now()->getTimestampMs(),
            now()->addMilliseconds(500)->getTimestampMs(),
            now()->addMilliseconds(1000)->getTimestampMs(),
        ]);
        Log::shouldHaveReceived('info')->once();

        Document::query()->whereKey([$criticalLinkedNever->id, $criticalLinkedOld->id, $criticalLinkedTieA->id])
            ->update(['checked_at' => now()]);
        Queue::fake();

        (new SyncStaleDocumentsJob)->handle();

        $secondBatch = collect(Queue::pushed(SyncDocumentFromSharePointJob::class));
        expect($secondBatch->pluck('document.id')->all())->toBe([
            $criticalLinkedTieB->id,
            $criticalUnlinked->id,
            $staleLinked->id,
        ]);

        Document::query()->whereKey([$criticalLinkedTieB->id, $criticalUnlinked->id, $staleLinked->id])
            ->update(['checked_at' => now()]);
        Queue::fake();

        (new SyncStaleDocumentsJob)->handle();

        $thirdBatch = collect(Queue::pushed(SyncDocumentFromSharePointJob::class));
        expect($thirdBatch->pluck('document.id')->all())->toBe([
            $staleUnlinked->id,
        ]);
    });

    test('rolling refresh job prioritizes active and public documents', function (): void {
        // Create documents with different priorities (all critical age)
        $highPriority = Document::factory()->create([
            'checked_at' => now()->subDays(15),
            'status' => DocumentStatus::Published,
            'anonymous_url' => 'https://example.com/doc',
            'sync_status' => 'success',
        ]);

        $mediumPriority = Document::factory()->create([
            'checked_at' => now()->subDays(16), // Older but lower priority
            'status' => DocumentStatus::Published,
            'anonymous_url' => null,
            'sync_status' => 'success',
        ]);

        $lowPriority = Document::factory()->create([
            'checked_at' => now()->subDays(17), // Oldest but lowest priority
            'status' => DocumentStatus::Hidden,
            'anonymous_url' => null,
            'sync_status' => 'success',
        ]);

        $job = new SyncStaleDocumentsJob;
        $job->handle();

        // High priority document should be more likely to be selected
        // (We can't guarantee exact selection due to quota randomization, but we can test the logic)
        $pushedJobs = Queue::pushed(SyncDocumentFromSharePointJob::class);
        expect(count($pushedJobs))->toBeGreaterThan(0);

        // At least verify that some job was dispatched
        $dispatchedIds = collect($pushedJobs)->pluck('document.id')->toArray();
        expect($dispatchedIds)->toContain($highPriority->id);
    });
});

describe('Document Sync Controller', function (): void {
    test('refresh endpoint dispatches sync job for authorized users', function (): void {
        $user = User::factory()->create();
        $user->assignRole(config('permission.super_admin_role_name'));

        $document = Document::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('documents.refresh', $document));

        Queue::assertPushed(SyncDocumentFromSharePointJob::class, fn ($job) => $job->document->id === $document->id);

        $response->assertSessionHas('success', __('messages.document.refresh_queued'));
    });

    test('refresh endpoint requires authorization', function (): void {
        $user = User::factory()->create(); // User without admin role
        $document = Document::factory()->create();

        $this->actingAs($user)
            ->post(route('documents.refresh', $document))
            ->assertForbidden();

        // Ensure no sync jobs were dispatched (ignore scout jobs)
        Queue::assertNotPushed(SyncDocumentFromSharePointJob::class);
    });
});

describe('Document Sync Command', function (): void {
    test('sync command shows document count for rolling refresh in dry run', function (): void {
        // Create critical documents (older than 14 days)
        Document::factory()->count(2)->create([
            'checked_at' => now()->subDays(15), // Critical
        ]);

        // Create documents in 7-14 day range
        Document::factory()->create([
            'checked_at' => now()->subDays(10), // Within range
        ]);

        Document::factory()->create([
            'checked_at' => now()->subHours(12), // Fresh
        ]);

        $selected = (new SyncStaleDocumentsJob)->documentsToRefresh()->count();

        $this->artisan('sharepoint:sync-documents --dry-run')
            ->expectsOutputToContain("Would sync {$selected} stale documents")
            ->assertExitCode(0);

        Queue::assertNothingPushed();
    });

    test('sync command identifies failed documents for retry', function (): void {
        // Create failed documents with different attempt counts
        Document::factory()->create([
            'sync_status' => 'failed',
            'sync_attempts' => 5,
        ]);

        Document::factory()->create([
            'sync_status' => 'failed',
            'sync_attempts' => 6, // Too many attempts - should be skipped
        ]);

        Document::factory()->create([
            'sync_status' => 'success', // Not failed
        ]);

        $this->artisan('sharepoint:sync-documents --failed --dry-run')
            ->expectsOutputToContain('Would retry 1 failed documents')
            ->assertExitCode(0);

        Queue::assertNothingPushed();
    });

    test('sync command respects limit parameter', function (): void {
        Document::factory()->count(3)->create([
            'checked_at' => now()->subDays(2),
        ]);

        $this->artisan('sharepoint:sync-documents --all --limit=2 --dry-run')
            ->expectsOutputToContain('(limit: 2)')
            ->assertExitCode(0);
    });

    test('sync command leaves unpublished and removed files to discovery', function (): void {
        Document::factory()->create();
        Document::factory()->pending()->create();
        Document::factory()->inactive()->create();
        Document::factory()->removedFromSharepoint()->create();

        $this->artisan('sharepoint:sync-documents --all')->assertExitCode(0);

        Queue::assertPushed(SyncDocumentFromSharePointJob::class, 1);
    });

    test('--shortcuts option only targets .url internet shortcut documents', function (): void {
        Document::factory()->count(2)->create([
            'name' => 'ataskaita2023.vusa.lt.url',
        ]);

        Document::factory()->count(3)->create([
            'name' => 'protokolas.pdf',
        ]);

        $this->artisan('sharepoint:sync-documents --all --shortcuts --dry-run')
            ->expectsOutputToContain('Would sync 2 documents')
            ->assertExitCode(0);

        Queue::assertNothingPushed();
    });
});

describe('SharePoint Sync Failures', function (): void {
    test('throws and marks the document failed when SharePoint returns a folder', function (): void {
        $document = Document::factory()->create();

        $fields = new FieldValueSet;
        $fields->setAdditionalData(['@odata.etag' => 'new-etag']);
        $driveItem = new DriveItem;
        $driveItem->setId('drive-1');
        $driveItem->setName('Archive');
        $driveItem->setFolder(new Folder);

        $graph = Mockery::mock(SharepointGraphService::class);
        $graph->shouldReceive('getListItem')->once()->andReturn($fields);
        $graph->shouldReceive('getDriveItemByListItem')->once()->andReturn($driveItem);

        $service = Mockery::mock(DocumentSharepointSyncService::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $service->shouldReceive('makeGraphService')->once()->andReturn($graph);

        expect(fn () => $service->sync($document, force: true))
            ->toThrow(Exception::class, "SharePoint returned folder 'Archive' instead of file for list item {$document->sharepoint_id}");

        expect($document->fresh())->sync_status->toBe('failed');
    });

    test('returns null and records a friendly failure when the SharePoint item is missing', function (): void {
        $document = Document::factory()->create();

        $graph = Mockery::mock(SharepointGraphService::class);
        $graph->shouldReceive('getListItem')->once()
            ->andThrow(new SharepointItemNotFoundException('Missing'));

        $service = Mockery::mock(DocumentSharepointSyncService::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $service->shouldReceive('makeGraphService')->once()->andReturn($graph);

        expect($service->sync($document))->toBeNull();

        expect($document->fresh())
            ->sync_status->toBe('failed')
            ->sync_error_message->toBe('SharePoint item not found (may have been deleted)');
    });

    test('rethrows a createLink failure and clears the stored public URL', function (): void {
        $document = Document::factory()->create([
            'name' => 'protokolas.pdf',
            'anonymous_url' => 'https://sharepoint.example.com/stale-link',
        ]);

        $fields = new FieldValueSet;
        $fields->setAdditionalData(['@odata.etag' => 'new-etag']);
        $driveItem = new DriveItem;
        $driveItem->setId('drive-1');
        $exception = new ApiException('Graph createLink failed');

        $graph = Mockery::mock(SharepointGraphService::class);
        $graph->shouldReceive('getListItem')->once()->andReturn($fields);
        $graph->shouldReceive('getDriveItemByListItem')->once()->andReturn($driveItem);
        $graph->shouldReceive('getDriveItemPublicLink')->once()->andReturnNull();
        $graph->shouldReceive('createPublicPermission')->once()->with($document->sharepoint_site_id, 'drive-1', false)
            ->andThrow($exception);

        $service = Mockery::mock(DocumentSharepointSyncService::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $service->shouldReceive('makeGraphService')->once()->andReturn($graph);

        expect(fn () => $service->sync($document, force: true))
            ->toThrow(function (ApiException $error) use ($exception): void {
                expect($error)->toBe($exception);
            });

        expect($document->fresh())
            ->sync_status->toBe('failed')
            ->sync_error_message->toBe('Graph createLink failed')
            ->anonymous_url->toBeNull();
    });
});

describe('Document Sync Status', function (): void {
    test('documents have correct default sync status', function (): void {
        $document = Document::factory()->create();

        expect($document->sync_status)->toBe('pending')
            ->and($document->sync_attempts)->toBe(0)
            ->and($document->last_sync_attempt_at)->toBeNull();
    });

    test('the folder API returns the persisted sync status for a document', function (): void {
        $user = User::factory()->create();
        $user->givePermissionTo('documents.create.*');

        $document = Document::factory()->create([
            'sync_status' => 'success',
            'sharepoint_path' => null,
        ]);

        $this->actingAs($user)->getJson(route('api.v1.admin.documents.folder', ['path' => '']))
            ->assertOk()
            ->assertJsonFragment(['id' => $document->id, 'sync_status' => 'success']);
    });
});

test('only a SharePoint 404 counts as a missing item', function (int $status, string $exception): void {
    $error = new ODataError;
    $error->setResponseStatusCode($status);
    $client = Mockery::mock(GraphServiceClient::class);
    $client->shouldReceive('sites->bySiteId->lists->byListId->items->byListItemId->fields->get')->andReturn(new RejectedPromise($error));
    $service = new ReflectionClass(SharepointGraphService::class)->newInstanceWithoutConstructor();
    new ReflectionProperty($service, 'graph')->setValue($service, $client);

    expect(fn () => $service->getListItem('site', 'list', 'item'))->toThrow($exception);
})->with([
    'missing' => [404, SharepointItemNotFoundException::class],
    'throttled' => [429, ODataError::class],
    'unavailable' => [503, ODataError::class],
]);
