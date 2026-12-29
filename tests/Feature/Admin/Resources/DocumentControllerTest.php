<?php

use App\Enums\DocumentStatus;
use App\Jobs\SyncDocumentFromSharePointJob;
use App\Models\Document;
use App\Models\Institution;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->regularUser = makeUser($this->tenant);
    $this->documentManager = makeUser($this->tenant);
    $this->documentManager->duties()->first()->assignRole(ResponsibilitySeeder::UNIT_MEETINGS);
    $this->institution = Institution::factory()->create(['tenant_id' => $this->tenant->id]);
});

describe('unauthorized access', function (): void {
    test('browses documents without management abilities', function (): void {
        asUserWithInertia($this->regularUser)->get(route('documents.index'))
            ->assertOk()
            ->assertJsonMissingPath('liveProps')
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Files/IndexDocument')
                ->where('discovery', null)
                ->where('defaultTenantShortnames', [$this->tenant->shortname, Tenant::main()->shortname])
            );
    });

    test('cannot refresh documents', function (): void {
        $document = Document::factory()->create(['institution_id' => $this->institution->id]);

        $response = asUser($this->regularUser)->post(route('documents.refresh', $document));
        expect($response->status())->toBe(403);
    });

});

describe('authorized access', function (): void {
    test('document manager can access documents index', function (): void {
        Document::factory()->count(3)->create(['institution_id' => $this->institution->id]);

        $response = asUserWithInertia($this->documentManager)->get(route('documents.index'));
        $response->assertStatus(200)
            ->assertJsonPath('liveProps.discovery', [
                'listeners' => [['channel' => ['name' => 'document-discovery', 'type' => 'private'], 'events' => ['record.updated']]],
                'throttle' => 500,
            ])
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Files/IndexDocument')
                ->has('importantContentTypes')
                ->has('discovery.counts')
            );
    });

    test('says titles are read-only where the SharePoint archive may not be written to', function (bool $isProductionDrive): void {
        config([
            'filesystems.sharepoint.archive_drive_id' => 'archive',
            'filesystems.sharepoint.production.drive_ids' => $isProductionDrive ? ['archive'] : [],
        ]);

        asUserWithInertia($this->documentManager)->get(route('documents.index'))
            ->assertInertia(fn ($page) => $page->where('titlesReadOnly', $isProductionDrive));
    })->with([true, false]);

    test('show redirects to anonymous url if available', function (): void {
        $document = Document::factory()->create([
            'institution_id' => $this->institution->id,
            'anonymous_url' => 'https://example.sharepoint.com/:b:/test',
        ]);

        $response = asUser($this->documentManager)->get(route('documents.show', $document));
        $response->assertRedirect('https://example.sharepoint.com/:b:/test');
    });

    test('show redirects to index if anonymous url not available', function (): void {
        $document = Document::factory()->create([
            'institution_id' => $this->institution->id,
            'anonymous_url' => null,
        ]);

        $response = asUser($this->documentManager)->get(route('documents.show', $document));
        $response->assertRedirect(route('documents.index'));
    });

    test('document manager can queue a full refresh of a document from SharePoint', function (): void {
        Queue::fake();
        $document = Document::factory()->create(['institution_id' => $this->institution->id]);

        asUser($this->documentManager)->post(route('documents.refresh', $document))->assertRedirect();

        Queue::assertPushed(SyncDocumentFromSharePointJob::class, fn ($job) => $job->document->is($document) && $job->force);
    });

    test('cannot manage documents from other tenants as document manager', function (): void {
        $otherTenant = Tenant::factory()->create();
        $otherInstitution = Institution::factory()->create(['tenant_id' => $otherTenant->id]);
        $otherDocument = Document::factory()->create(['institution_id' => $otherInstitution->id]);

        asUser($this->documentManager)->post(route('documents.refresh', $otherDocument))->assertForbidden();
    });

});

describe('relationships', function (): void {
    test('documents are scoped to tenant through institution', function (): void {
        $otherTenant = Tenant::factory()->create();
        $otherInstitution = Institution::factory()->create(['tenant_id' => $otherTenant->id]);

        // Create documents for this tenant
        $ourDocs = Document::factory()->count(2)->create(['institution_id' => $this->institution->id]);

        // Create documents for other tenant
        $otherDocs = Document::factory()->count(3)->create(['institution_id' => $otherInstitution->id]);

        expect($ourDocs->first()->tenant()->first()->id)->toBe($this->tenant->id)
            ->and($otherDocs->first()->tenant()->first()->id)->toBe($otherTenant->id);
    });

});

describe('document edit entry point', function (): void {
    test('opens the source SharePoint file for an authorized editor', function (): void {
        $document = Document::factory()->create([
            'institution_id' => $this->institution->id,
            'sharepoint_web_url' => 'https://vusa.sharepoint.com/sites/test/file.docx',
        ]);

        asUser($this->documentManager)->get(route('documents.edit', $document))
            ->assertRedirect('https://vusa.sharepoint.com/sites/test/file.docx');
    });

    test('refuses read-only members and editors from another tenant', function (): void {
        $document = Document::factory()->create(['institution_id' => $this->institution->id]);
        asUser($this->regularUser)->get(route('documents.edit', $document))->assertForbidden();

        $other = Document::factory()->create(['institution_id' => Institution::factory()->create()->id]);
        asUser($this->documentManager)->get(route('documents.edit', $other))->assertForbidden();
    });

    test('returns to the collection when the source file is unavailable', function (): void {
        $document = Document::factory()->create([
            'institution_id' => $this->institution->id,
            'sharepoint_web_url' => null,
        ]);

        asUser($this->documentManager)->get(route('documents.edit', $document))
            ->assertRedirect(route('documents.index'))->assertSessionHas('info', __('messages.document.edit_unavailable'));
    });
});

describe('document thumbnail', function (): void {
    test('serves a public document thumbnail to any signed-in member and has the browser ask again each time', function (): void {
        Storage::fake();
        $document = Document::factory()->create([
            'institution_id' => $this->institution->id,
            'thumbnail_path' => 'document-thumbnails/published.webp',
            'anonymous_url' => 'https://example.com/published',
        ]);
        Storage::put('document-thumbnails/published.webp', 'RIFFwebp');

        $otherManager = makeTenantUserWithRole(
            ResponsibilitySeeder::UNIT_MEETINGS,
            Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail(),
        );

        foreach ([$this->regularUser, $this->documentManager, $otherManager] as $viewer) {
            $response = asUser($viewer)->get(route('documents.thumbnail', $document))
                ->assertOk()
                ->assertHeader('Content-Type', 'image/webp');

            $cacheControl = (string) $response->headers->get('Cache-Control');
            expect($cacheControl)->toContain('private')
                ->and($cacheControl)->toContain('no-cache')
                ->and($cacheControl)->not->toContain('max-age');

            asUser($viewer)
                ->get(route('documents.thumbnail', $document), ['If-Modified-Since' => $response->headers->get('Last-Modified')])
                ->assertStatus(304);
        }
    });

    test('returns 404 when the thumbnail path is unset or missing from disk', function (): void {
        Storage::fake();
        $withoutPath = Document::factory()->create([
            'institution_id' => $this->institution->id,
            'thumbnail_path' => null,
        ]);
        $missingFile = Document::factory()->create([
            'institution_id' => $this->institution->id,
            'thumbnail_path' => 'document-thumbnails/missing.webp',
        ]);

        asUser($this->regularUser)->get(route('documents.thumbnail', $withoutPath))->assertNotFound();
        asUser($this->regularUser)->get(route('documents.thumbnail', $missingFile))->assertNotFound();
    });

    test('refuses a hidden, pending or removed document thumbnail to callers without edit access even when the file stays on disk', function (array $state): void {
        Storage::fake();
        $document = Document::factory()->create([
            'institution_id' => $this->institution->id,
            'thumbnail_path' => 'document-thumbnails/private.webp',
            ...$state,
        ]);
        Storage::put('document-thumbnails/private.webp', 'RIFFwebp');

        $otherManager = makeTenantUserWithRole(
            ResponsibilitySeeder::UNIT_MEETINGS,
            Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail(),
        );

        asUser($this->regularUser)->get(route('documents.thumbnail', $document))->assertForbidden();
        asUser($otherManager)->get(route('documents.thumbnail', $document))->assertForbidden();
        asUser($this->documentManager)->get(route('documents.thumbnail', $document))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');
    })->with([
        'hidden' => [['status' => DocumentStatus::Hidden, 'anonymous_url' => null]],
        'pending' => [['status' => DocumentStatus::Pending, 'anonymous_url' => null]],
        'removed' => [['removed_from_sharepoint_at' => now()]],
        'published without a public link' => [['anonymous_url' => null]],
    ]);

    test('redirects guests trying to fetch a document thumbnail', function (): void {
        $document = Document::factory()->create([
            'institution_id' => $this->institution->id,
            'thumbnail_path' => 'document-thumbnails/guest.webp',
        ]);

        $this->get(route('documents.thumbnail', $document))->assertRedirect(route('login'));
    });
});
