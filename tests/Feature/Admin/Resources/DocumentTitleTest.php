<?php

use App\Models\Document;
use App\Models\Institution;
use App\Models\Tenant;
use App\Services\Sharepoint\DocumentSharepointSyncService;
use App\Services\Sharepoint\SharepointGraphService;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Microsoft\Graph\Generated\Models\FieldValueSet;
use Microsoft\Kiota\Abstractions\ApiException;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->whereKeyNot(Tenant::main()->id)->firstOrFail();
    $this->manager = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_MEETINGS, $this->tenant);
    $this->document = Document::factory()->pending()->for(Institution::factory()->for($this->tenant))->create([
        'name' => 'protokolas.pdf',
        'title' => 'Senas pavadinimas',
        'eTag' => '"1"',
        'sync_status' => Document::SYNC_STATUS_SUCCESS,
    ]);
    $this->graph = Mockery::mock(SharepointGraphService::class);
    $sync = Mockery::mock(DocumentSharepointSyncService::class)->makePartial()->shouldAllowMockingProtectedMethods();
    $sync->shouldReceive('makeGraphService')->andReturn($this->graph);
    app()->instance(DocumentSharepointSyncService::class, $sync);
    $this->input = ['title' => 'Naujas pavadinimas', 'version' => hash('sha256', '"1"')];
});

test('a publisher writes only Title with If-Match and syncs the saved fields', function (): void {
    $before = new FieldValueSet;
    $before->setAdditionalData(['Title' => 'Senas pavadinimas', '@odata.etag' => '"1"']);
    $fields = new FieldValueSet;
    $fields->setAdditionalData(['Title' => 'Naujas pavadinimas', '@odata.etag' => '"2"']);
    $this->graph->shouldReceive('updateListItem')->once()
        ->with($this->document->sharepoint_list_id, $this->document->sharepoint_id, ['Title' => 'Naujas pavadinimas'], '"1"')
        ->andReturn($fields);
    $this->graph->shouldReceive('getListItem')->twice()
        ->with($this->document->sharepoint_site_id, $this->document->sharepoint_list_id, $this->document->sharepoint_id)
        ->andReturn($before, $fields);

    asUser($this->manager)->patchJson(route('api.v1.admin.documents.title', $this->document), [...$this->input, 'name' => 'renamed.pdf'])
        ->assertOk()
        ->assertJsonPath('data.title', 'Naujas pavadinimas')
        ->assertJsonPath('data.name', 'protokolas.pdf')
        ->assertJsonPath('data.can.edit_title', true);

    expect($this->document->fresh()->eTag)->toBe('"2"');
});

test('a discovered document without a local eTag gets an editor version from SharePoint', function (): void {
    $this->document->update(['eTag' => null]);
    $fields = new FieldValueSet;
    $fields->setAdditionalData(['Title' => 'Naujas pavadinimas', '@odata.etag' => '"2"']);
    $this->graph->shouldReceive('getListItem')->once()->andReturn($fields);
    $this->graph->shouldNotReceive('updateListItem');

    asUser($this->manager)->getJson(route('api.v1.admin.documents.editTitle', $this->document))
        ->assertOk()
        ->assertJsonPath('data.title', 'Naujas pavadinimas')
        ->assertJsonPath('data.version', hash('sha256', '"2"'));
    expect($this->document->fresh()->eTag)->toBeNull();
});

test('a member without publish rights cannot edit a title', function (): void {
    $this->graph->shouldNotReceive('updateListItem');

    asUser(makeUser($this->tenant))->patchJson(route('api.v1.admin.documents.title', $this->document), $this->input)
        ->assertForbidden();
    expect($this->document->fresh()->title)->toBe('Senas pavadinimas');
});

test('a stale version in the sheet never changes SharePoint', function (): void {
    $fields = new FieldValueSet;
    $fields->setAdditionalData(['Title' => 'Pakeista SharePoint', '@odata.etag' => '"2"']);
    $this->graph->shouldReceive('getListItem')->once()->andReturn($fields);
    $this->graph->shouldNotReceive('updateListItem');

    asUser($this->manager)->patchJson(route('api.v1.admin.documents.title', $this->document), $this->input)
        ->assertConflict()->assertJsonPath('message', __('messages.document.title_conflict'));
    expect($this->document->fresh()->title)->toBe('Senas pavadinimas');
});

test('a refused SharePoint update preserves the local document', function (int $graphStatus, int $status, string $message): void {
    $exception = new ApiException;
    $exception->setResponseStatusCode($graphStatus);
    $this->graph->shouldReceive('updateListItem')->once()->andThrow($exception);
    $fields = new FieldValueSet;
    $fields->setAdditionalData(['@odata.etag' => '"1"']);
    $this->graph->shouldReceive('getListItem')->once()->andReturn($fields);

    asUser($this->manager)->patchJson(route('api.v1.admin.documents.title', $this->document), $this->input)
        ->assertStatus($status)->assertJsonPath('message', __($message));
    expect($this->document->fresh()->only(['title', 'name', 'eTag']))
        ->toBe(['title' => 'Senas pavadinimas', 'name' => 'protokolas.pdf', 'eTag' => '"1"']);
})->with([
    'SharePoint changed meanwhile' => [412, 409, 'messages.document.title_conflict'],
    'SharePoint failed' => [503, 502, 'messages.document.title_failed'],
]);

test('a removed document or failed sync cannot be edited', function (bool $removed): void {
    $this->document->update($removed
        ? ['removed_from_sharepoint_at' => now()]
        : ['sync_status' => Document::SYNC_STATUS_FAILED]);
    $this->graph->shouldNotReceive('updateListItem');

    asUser($this->manager)->patchJson(route('api.v1.admin.documents.title', $this->document), $this->input)
        ->assertConflict()->assertJsonPath('message', __('messages.document.title_unavailable'));
})->with([true, false]);

test('a publisher from a different tenant cannot edit this title', function (): void {
    $tenant = Tenant::query()->whereNotIn('id', [$this->tenant->id, Tenant::main()->id])->firstOrFail();
    $manager = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_MEETINGS, $tenant);
    $this->graph->shouldNotReceive('getListItem');
    $this->graph->shouldNotReceive('updateListItem');

    asUser($manager)->patchJson(route('api.v1.admin.documents.title', $this->document), $this->input)
        ->assertForbidden();
});

test('a read-only staging archive refuses title edits before contacting SharePoint', function (): void {
    config(['app.env' => 'staging', 'app.sharepoint_read_only' => true]);
    $this->graph->shouldNotReceive('getListItem');
    $this->graph->shouldNotReceive('updateListItem');

    asUser($this->manager)->patchJson(route('api.v1.admin.documents.title', $this->document), $this->input)
        ->assertServiceUnavailable();
});
