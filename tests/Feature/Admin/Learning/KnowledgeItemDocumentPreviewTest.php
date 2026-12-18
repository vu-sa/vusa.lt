<?php

use App\Enums\DocumentStatus;
use App\Jobs\CheckKnowledgeSourceUrlJob;
use App\Jobs\RefreshDocumentThumbnailJob;
use App\Jobs\SyncDocumentFromSharePointJob;
use App\Models\Document;
use App\Models\KnowledgeItem;
use App\Models\KnowledgeItemSource;
use App\Models\Permission;
use App\Models\Tenant;
use App\Services\Documents\DocumentPreviewService;
use App\Services\KnowledgeBasePresenter;
use App\Services\Sharepoint\DocumentSharepointSyncService;
use App\Services\Sharepoint\SharepointGraphService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use Microsoft\Graph\Generated\Models\DriveItem;
use Microsoft\Graph\Generated\Models\Thumbnail;
use Microsoft\Graph\Generated\Models\ThumbnailSet;

pest()->use(RefreshDatabase::class);

function knowledgeItemWithDocument(array $documentAttributes): array
{
    $document = Document::factory()->create($documentAttributes);
    $item = KnowledgeItem::factory()->create();
    $item->sources()->create(['locale' => 'lt', 'document_id' => $document->id]);

    return [$item, $document];
}

/** @param  list<string>  $thumbnailUrls */
function previewServiceWithDriveItem(array $thumbnailUrls): DocumentPreviewService
{
    $driveItem = new DriveItem;
    $driveItem->setId('drive-item');
    $driveItem->setThumbnails(array_map(function (string $url): ThumbnailSet {
        $large = new Thumbnail;
        $large->setUrl($url);
        $set = new ThumbnailSet;
        $set->setLarge($large);

        return $set;
    }, $thumbnailUrls));

    $graph = Mockery::mock(SharepointGraphService::class);
    $graph->shouldReceive('getDriveItemByListItem')->andReturn($driveItem);

    $service = Mockery::mock(DocumentPreviewService::class)->makePartial()->shouldAllowMockingProtectedMethods();
    $service->shouldReceive('graphFor')->andReturn($graph);

    return $service;
}

beforeEach(function (): void {
    Storage::fake();
    $this->member = makeUser(Tenant::query()->firstOrFail());
});

describe('thumbnail route', function (): void {
    test('a reader gets the thumbnail of a hidden document', function (): void {
        [$item] = knowledgeItemWithDocument(['status' => DocumentStatus::Hidden, 'anonymous_url' => null, 'thumbnail_path' => 'document-thumbnails/1.webp', 'thumbnail_etag' => 'etag']);
        Storage::put('document-thumbnails/1.webp', 'webp-bytes');

        asUser($this->member)->get(route('knowledgeItems.thumbnail', $item))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');
    });

    test('guests are sent to log in', function (): void {
        [$item] = knowledgeItemWithDocument(['thumbnail_path' => 'document-thumbnails/1.webp']);

        $this->get(route('knowledgeItems.thumbnail', $item))->assertRedirect();
    });

    test('items without a document thumbnail return 404', function (): void {
        [$withoutThumbnail] = knowledgeItemWithDocument(['thumbnail_path' => null]);
        $urlOnly = KnowledgeItem::factory()->create();
        $urlOnly->sources()->create(['locale' => 'lt', 'url' => 'https://example.test/guide']);

        asUser($this->member)->get(route('knowledgeItems.thumbnail', $withoutThumbnail))->assertNotFound();
        asUser($this->member)->get(route('knowledgeItems.thumbnail', $urlOnly))->assertNotFound();
    });
});

describe('open route', function (): void {
    test('a reader opens a hidden document through a temporary SharePoint link without making it public', function (): void {
        [$item, $document] = knowledgeItemWithDocument(['status' => DocumentStatus::Hidden, 'anonymous_url' => null]);
        $this->mock(DocumentPreviewService::class)->shouldReceive('temporaryUrl')->once()->andReturn('https://sharepoint.test/preview');

        asUser($this->member)->get(route('knowledgeItems.openSource', $item))->assertRedirect('https://sharepoint.test/preview');
        expect($document->fresh()->anonymous_url)->toBeNull();
    });

    test('a published document opens through its public link', function (): void {
        [$item, $document] = knowledgeItemWithDocument(['status' => DocumentStatus::Published, 'anonymous_url' => 'https://example.test/shared']);
        $this->mock(DocumentPreviewService::class)->shouldNotReceive('temporaryUrl');

        asUser($this->member)->get(route('knowledgeItems.openSource', $item))->assertRedirect(route('documents.show', $document->id));
    });

    test('an unavailable SharePoint link returns with an error', function (): void {
        [$item] = knowledgeItemWithDocument(['status' => DocumentStatus::Hidden, 'anonymous_url' => null]);
        $this->mock(DocumentPreviewService::class)->shouldReceive('temporaryUrl')->andReturnNull();

        asUser($this->member)->from(route('knowledgeItems.show', $item))->get(route('knowledgeItems.openSource', $item))
            ->assertRedirect(route('knowledgeItems.show', $item))
            ->assertSessionHas('error');
    });

    test('url-only items have no document to open', function (): void {
        $urlOnly = KnowledgeItem::factory()->create();
        $urlOnly->sources()->create(['locale' => 'lt', 'url' => 'https://example.test/guide']);

        asUser($this->member)->get(route('knowledgeItems.openSource', $urlOnly))->assertNotFound();
    });

    test('guests are sent to log in', function (): void {
        [$item] = knowledgeItemWithDocument(['status' => DocumentStatus::Hidden, 'anonymous_url' => null]);
        $this->mock(DocumentPreviewService::class)->shouldNotReceive('temporaryUrl');

        $this->get(route('knowledgeItems.openSource', $item))->assertRedirect(route('login'));
    });
});

describe('thumbnail refresh', function (): void {
    test('linking a document queues its thumbnail', function (): void {
        Queue::fake();
        foreach (['learningSteps.create.*', 'learningSteps.update.*', 'documents.read.*'] as $permission) {
            $this->member->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $document = Document::factory()->create(['eTag' => 'etag-1']);

        asUser($this->member)->post(route('knowledgeItems.store'), [
            'title' => ['lt' => 'Atstovo žinios', 'en' => 'Representative knowledge'],
            'summary' => ['lt' => 'Ką atstovas turi žinoti.'],
            'description' => ['lt' => '<p>Žinok savo teises.</p>', 'en' => '<p>Know your rights.</p>'],
            'audiences' => [['type' => 'everyone', 'tenant_id' => null, 'importance' => 'recommended']],
            'sources' => ['lt' => ['document_id' => $document->id]],
            'order' => 1, 'is_active' => true,
        ])->assertRedirect();

        Queue::assertPushed(RefreshDocumentThumbnailJob::class, fn (RefreshDocumentThumbnailJob $job): bool => $job->document->is($document));
    });

    test('linking a never-synced hidden document syncs it first, which then queues its thumbnail', function (): void {
        Queue::fake();
        foreach (['learningSteps.create.*', 'documents.update.*'] as $permission) {
            $this->member->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $document = Document::factory()->create(['status' => DocumentStatus::Hidden, 'eTag' => null]);

        asUser($this->member)->post(route('knowledgeItems.store'), [
            'title' => ['lt' => 'Atstovo planas', 'en' => 'Representative plan'],
            'summary' => ['lt' => 'Ką atstovas planuoja.'],
            'description' => ['lt' => '<p>Planas.</p>', 'en' => '<p>Plan.</p>'],
            'audiences' => [['type' => 'everyone', 'tenant_id' => null, 'importance' => 'recommended']],
            'sources' => ['lt' => ['document_id' => $document->id]],
            'order' => 1, 'is_active' => true,
        ])->assertRedirect();

        Queue::assertPushed(SyncDocumentFromSharePointJob::class, fn (SyncDocumentFromSharePointJob $job): bool => $job->document->is($document));
        Queue::assertNotPushed(RefreshDocumentThumbnailJob::class);
    });

    test('the command syncs a never-synced source document before fetching its thumbnail', function (): void {
        Http::fake(['thumbnails.test/*' => Http::response(Image::createImage(800, 1100)->encodeUsingFileExtension('png')->toString(), 200, ['Content-Type' => 'image/png'])]);
        [, $document] = knowledgeItemWithDocument(['status' => DocumentStatus::Hidden, 'eTag' => null]);
        $this->mock(DocumentSharepointSyncService::class)->shouldReceive('sync')->once()
            ->andReturnUsing(function (Document $synced): Document {
                $synced->forceFill(['eTag' => 'etag-5'])->save();

                return $synced;
            });
        $this->app->instance(DocumentPreviewService::class, previewServiceWithDriveItem(['https://thumbnails.test/large']));

        $this->artisan('sharepoint:refresh-thumbnails')->assertSuccessful();

        expect($document->fresh()->thumbnail_path)->toBe("document-thumbnails/{$document->id}.webp")
            ->and($document->fresh()->thumbnail_etag)->toBe('etag-5');
    });

    test('the first-page thumbnail is stored as WebP for the current file version', function (): void {
        Http::fake(['thumbnails.test/*' => Http::response(Image::createImage(800, 1100)->encodeUsingFileExtension('png')->toString(), 200, ['Content-Type' => 'image/png'])]);
        $document = Document::factory()->create(['status' => DocumentStatus::Hidden, 'eTag' => 'etag-2']);
        $service = previewServiceWithDriveItem(['https://thumbnails.test/large']);

        $service->refreshThumbnail($document);

        expect($document->fresh()->thumbnail_path)->toBe("document-thumbnails/{$document->id}.webp")
            ->and($document->fresh()->thumbnail_etag)->toBe('etag-2')
            ->and(Image::decodeBinary(Storage::get("document-thumbnails/{$document->id}.webp"))->width())->toBe(600)
            ->and($service->needsThumbnail($document->fresh()))->toBeFalse();
    });

    test('a file without a thumbnail is remembered until it changes', function (): void {
        $document = Document::factory()->create(['eTag' => 'etag-3']);

        previewServiceWithDriveItem([])->refreshThumbnail($document);

        expect($document->fresh()->thumbnail_path)->toBeNull()
            ->and($document->fresh()->thumbnail_etag)->toBe('etag-3');
    });

    test('a failed download reaches the thumbnail job and a retry updates the stored version', function (): void {
        $image = Image::createImage(100, 150)->encodeUsingFileExtension('png')->toString();
        Http::fake(['thumbnails.test/*' => Http::sequence()->push('unavailable', 503)->push($image, 200, ['Content-Type' => 'image/png'])]);
        $document = Document::factory()->create(['status' => DocumentStatus::Hidden, 'eTag' => 'etag-4', 'thumbnail_etag' => 'etag-3']);
        $service = previewServiceWithDriveItem(['https://thumbnails.test/large']);
        $job = new RefreshDocumentThumbnailJob($document);

        expect(fn () => $job->handle($service))->toThrow(RequestException::class)
            ->and($document->fresh()->thumbnail_etag)->toBe('etag-3');

        $job->handle($service);

        expect($document->fresh()->thumbnail_etag)->toBe('etag-4');
        Storage::assertExists("document-thumbnails/{$document->id}.webp");
    });
});

test('a reader gets a URL source thumbnail in their locale with fallback', function (): void {
    $item = KnowledgeItem::factory()->create();
    $source = $item->sources()->forceCreate(['locale' => 'en', 'url' => 'https://example.test/guide', 'thumbnail_path' => 'source-thumbnails/url.webp', 'thumbnail_version' => 'v1']);
    Storage::put($source->thumbnail_path, 'webp-bytes');

    asUser($this->member)->get(route('knowledgeItems.thumbnail', $item))
        ->assertOk()->assertHeader('Content-Type', 'image/webp')->assertHeader('Cache-Control', 'max-age=604800, private');

    $payload = KnowledgeBasePresenter::source($item->fresh(), 'lt');
    expect($payload['thumbnailUrl'])->toContain('v=6654c734');
});

test('saving a changed URL clears stale check data and queues a check after commit', function (): void {
    Queue::fake([CheckKnowledgeSourceUrlJob::class]);
    $this->member->givePermissionTo(Permission::findOrCreate('knowledgeItems.update.*', 'web'));
    $item = KnowledgeItem::factory()->create();
    $source = $item->sources()->forceCreate([
        'locale' => 'lt', 'url' => 'https://example.test/old', 'checked_at' => now(), 'check_status' => 404,
        'check_failures' => 3, 'content_version' => 'old', 'thumbnail_path' => 'source-thumbnails/old.webp', 'thumbnail_version' => 'old',
    ]);
    Storage::put($source->thumbnail_path, 'old-image');

    asUser($this->member)->put(route('knowledgeItems.update', $item), [
        'title' => ['lt' => 'Žinios', 'en' => 'Knowledge'],
        'summary' => ['lt' => 'Ką verta žinoti.', 'en' => 'Worth knowing.'],
        'description' => ['lt' => '<p>Aprašymas.</p>', 'en' => '<p>Description.</p>'],
        'sources' => ['lt' => ['url' => 'https://example.test/new']],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->assertDatabaseHas('knowledge_item_sources', [
        'id' => $source->id, 'url' => 'https://example.test/new', 'checked_at' => null, 'check_status' => null,
        'check_failures' => 0, 'content_version' => null, 'thumbnail_path' => null, 'thumbnail_version' => null,
    ]);
    Storage::assertMissing('source-thumbnails/old.webp');
    Queue::assertPushed(CheckKnowledgeSourceUrlJob::class, fn ($job): bool => $job->source->is($source) && $job->afterCommit === true);
});

test('saving a new URL source queues a check', function (): void {
    Queue::fake([CheckKnowledgeSourceUrlJob::class]);
    $this->member->givePermissionTo(Permission::findOrCreate('knowledgeItems.create.*', 'web'));

    asUser($this->member)->post(route('knowledgeItems.store'), [
        'title' => ['lt' => 'Žinios', 'en' => 'Knowledge'],
        'summary' => ['lt' => 'Ką verta žinoti.', 'en' => 'Worth knowing.'],
        'description' => ['lt' => '<p>Aprašymas.</p>', 'en' => '<p>Description.</p>'],
        'sources' => ['lt' => ['url' => 'https://example.test/new']],
        'is_active' => true,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $source = KnowledgeItemSource::query()->where('url', 'https://example.test/new')->sole();
    expect($source->check_status)->toBeNull()->and($source->check_failures)->toBe(0);
    Queue::assertPushed(CheckKnowledgeSourceUrlJob::class, fn ($job): bool => $job->source->is($source));
});

test('saving the same URL keeps its preview and does not queue another check', function (): void {
    Queue::fake([CheckKnowledgeSourceUrlJob::class]);
    $this->member->givePermissionTo(Permission::findOrCreate('knowledgeItems.update.*', 'web'));
    $item = KnowledgeItem::factory()->create();
    $source = $item->sources()->forceCreate([
        'locale' => 'lt', 'url' => 'https://example.test/guide', 'check_status' => 200,
        'thumbnail_path' => 'source-thumbnails/same.webp', 'thumbnail_version' => 'v1',
    ]);
    Storage::put($source->thumbnail_path, 'image');

    asUser($this->member)->put(route('knowledgeItems.update', $item), [
        'title' => ['lt' => 'Žinios', 'en' => 'Knowledge'],
        'summary' => ['lt' => 'Ką verta žinoti.', 'en' => 'Worth knowing.'],
        'description' => ['lt' => '<p>Aprašymas.</p>', 'en' => '<p>Description.</p>'],
        'sources' => ['lt' => ['url' => 'https://example.test/guide']],
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($source->fresh()->thumbnail_version)->toBe('v1');
    Storage::assertExists('source-thumbnails/same.webp');
    Queue::assertNotPushed(CheckKnowledgeSourceUrlJob::class);
});
