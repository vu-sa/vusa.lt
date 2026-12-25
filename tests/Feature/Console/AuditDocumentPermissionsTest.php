<?php

use App\Exceptions\SharepointThrottledException;
use App\Models\Document;
use App\Services\Sharepoint\SharepointGraphService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Microsoft\Graph\Generated\Models\Identity;
use Microsoft\Graph\Generated\Models\ItemReference;
use Microsoft\Graph\Generated\Models\Permission;
use Microsoft\Graph\Generated\Models\SharePointIdentity;
use Microsoft\Graph\Generated\Models\SharePointIdentitySet;
use Microsoft\Graph\Generated\Models\SharingLink;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->csv = sys_get_temp_dir().'/'.uniqid('permission-audit-', true).'.csv';
});

afterEach(function (): void {
    @unlink($this->csv);
});

function auditGrant(string $role, bool $inherited = false, bool $siteGroup = false): Permission
{
    $identities = new SharePointIdentitySet;
    $siteGroup ? $identities->setSiteGroup(new SharePointIdentity) : $identities->setUser(new Identity);

    $permission = new Permission;
    $permission->setRoles([$role]);
    $permission->setGrantedToV2($identities);

    if ($inherited) {
        $permission->setInheritedFrom(new ItemReference);
    }

    return $permission;
}

function auditLink(): Permission
{
    $link = new SharingLink;
    $link->setScope('anonymous');
    $link->setWebUrl('https://vusa.sharepoint.com/:b:/s/secret-link');

    $permission = new Permission;
    $permission->setRoles(['read']);
    $permission->setLink($link);

    return $permission;
}

/** A strict mock: any SharePoint write would fail the test. */
function auditWithPermissions(Closure $permissions): void
{
    $graph = Mockery::mock(SharepointGraphService::class);
    $graph->shouldReceive('getPermissionsForDriveItems')->andReturnUsing($permissions);

    app()->bind(SharepointGraphService::class, fn () => $graph);
}

function auditedDocument(string $driveItemId): Document
{
    return Document::factory()->create(['sharepoint_drive_item_id' => $driveItemId, 'sharepoint_path' => 'Dokumentų sistema/Protokolai']);
}

test('lists only files left with owners and their own link', function (): void {
    $stripped = auditedDocument('stripped');
    auditedDocument('inherited');
    auditedDocument('copied');
    auditedDocument('group');
    $before = Document::query()->orderBy('id')->get()->toArray();

    auditWithPermissions(fn (): array => ['items' => [
        'stripped' => [auditLink(), auditGrant('owner')],
        'inherited' => [auditLink(), auditGrant('owner', inherited: true)],
        'copied' => [auditLink(), auditGrant('owner'), auditGrant('write')],
        'group' => [auditLink(), auditGrant('owner', siteGroup: true)],
    ], 'transient' => []]);

    expect(Artisan::call('sharepoint:audit-document-permissions', ['--csv' => $this->csv]))->toBe(0);

    $rows = array_map(fn (string $line): array => str_getcsv($line, escape: ''), file($this->csv, FILE_IGNORE_NEW_LINES));

    expect(array_column(array_slice($rows, 1), 0))->toBe([(string) $stripped->id])
        ->and(file_get_contents($this->csv).Artisan::output())->not->toContain('secret-link', $stripped->anonymous_url)
        ->and(Document::query()->orderBy('id')->get()->toArray())->toBe($before);
});

test('reports an incomplete audit when a file cannot be read', function (): void {
    auditedDocument('unreadable');
    auditWithPermissions(fn (): array => ['items' => [], 'transient' => ['unreadable']]);

    $this->artisan('sharepoint:audit-document-permissions')->expectsOutputToContain('could not be read')->assertFailed();
});

test('reports an incomplete audit when SharePoint asks for a long pause', function (): void {
    auditedDocument('throttled');
    auditWithPermissions(fn () => throw new SharepointThrottledException(600));

    $this->artisan('sharepoint:audit-document-permissions')->expectsOutputToContain('600 s')->assertFailed();
});

test('refuses to overwrite an existing CSV', function (): void {
    file_put_contents($this->csv, 'keep');
    auditWithPermissions(fn (): array => ['items' => [], 'transient' => []]);

    $this->artisan('sharepoint:audit-document-permissions', ['--csv' => $this->csv])->assertExitCode(2);

    expect(file_get_contents($this->csv))->toBe('keep');
});

test('refuses --csv without a file name', function (): void {
    auditedDocument('unchecked');
    auditWithPermissions(fn (): array => ['items' => [], 'transient' => []]);

    $this->artisan('sharepoint:audit-document-permissions --csv')->expectsOutputToContain('needs a file name')->assertExitCode(2);
});
