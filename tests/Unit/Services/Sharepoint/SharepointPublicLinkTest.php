<?php

use App\Services\Sharepoint\SharepointGraphService;
use Http\Promise\FulfilledPromise;
use Microsoft\Graph\Generated\Drives\Item\Items\Item\CreateLink\CreateLinkPostRequestBody;
use Microsoft\Graph\Generated\Models\DriveItem;
use Microsoft\Graph\Generated\Models\File;
use Microsoft\Graph\Generated\Models\Permission;
use Microsoft\Graph\Generated\Models\PermissionCollectionResponse;
use Microsoft\Graph\Generated\Models\SharingLink;
use Microsoft\Graph\GraphServiceClient;

/**
 * Builds a service whose Graph call is replaced by a fixed permission list.
 *
 * @param  array<int, Permission>  $permissions
 */
function fakePermissionService(array $permissions): SharepointGraphService
{
    return new class($permissions) extends SharepointGraphService
    {
        /** @param array<int, Permission> $permissions */
        public function __construct(private readonly array $permissions)
        {
            parent::__construct(siteId: 'test-site', driveId: 'test-drive', listId: null);
        }

        #[Override]
        protected function getDriveItemPermissions(string $driveItemId): PermissionCollectionResponse
        {
            $response = new PermissionCollectionResponse;
            $response->setValue($this->permissions);

            return $response;
        }
    };
}

function anonymousPermission(string $id, ?string $webUrl): Permission
{
    $link = new SharingLink;
    $link->setScope('anonymous');
    $link->setType('view');

    if ($webUrl !== null) {
        $link->setWebUrl($webUrl);
    }

    $permission = new Permission;
    $permission->setId($id);
    $permission->setLink($link);

    return $permission;
}

describe('getDriveItemPublicLink', function (): void {
    test('ignores an anonymous permission whose webUrl Graph withheld', function (): void {
        // Graph drops link.webUrl once an identity is granted on an "anyone" link.
        $service = fakePermissionService([
            anonymousPermission('3c7581d4-4537-466b-8654-9ce078a78f06', null),
        ]);

        expect($service->getDriveItemPublicLink('drive-item-id'))->toBeNull();
    });

    test('picks the readable permission when a urlless one is listed first', function (): void {
        $service = fakePermissionService([
            anonymousPermission('withheld-url', null),
            anonymousPermission('usable', 'https://vustudentuatstovybe.sharepoint.com/:b:/s/vieningai/IQBuUQuoGF9SYOZie4WZ0AiASIHzNkp6N4awW08YsBgU'),
        ]);

        $permission = $service->getDriveItemPublicLink('drive-item-id');

        expect($permission?->getId())->toBe('usable');
    });

    test('still rejects folder links', function (): void {
        $service = fakePermissionService([
            anonymousPermission('folder', 'https://vustudentuatstovybe.sharepoint.com/:f:/s/vieningai/IQBuUQuoGF9SYOZie4WZ0Ai'),
        ]);

        expect($service->getDriveItemPublicLink('drive-item-id'))->toBeNull();
    });
});

describe('createPublicPermission', function (): void {
    test('keeps the permissions the file inherits from its folder', function (): void {
        $file = new DriveItem;
        $file->setFile(new File);

        $graph = Mockery::mock(GraphServiceClient::class);
        $item = 'drives->byDriveId->items->byDriveItemId';
        $graph->shouldReceive("{$item}->get")->andReturn(new FulfilledPromise($file));
        $graph->shouldReceive("{$item}->createLink->withUrl->post")->once()
            ->withArgs(fn (CreateLinkPostRequestBody $body): bool => $body->getRetainInheritedPermissions() === true
                && $body->getScope() === 'anonymous'
                && $body->getType() === 'view')
            ->andReturn(new FulfilledPromise(anonymousPermission('new', 'https://vusa.sharepoint.com/:b:/s/new')));

        $service = new SharepointGraphService(siteId: 'test-site', driveId: 'test-drive');
        new ReflectionProperty($service, 'graph')->setValue($service, $graph);

        expect($service->createPublicPermission('test-site', 'drive-item-id', false)->getId())->toBe('new');
    });
});
