<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Files\FileStorageService;
use App\Services\Media\PdfFirstPageRenderer;
use App\Services\ModelAuthorizer;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake();

    $this->tenant = Tenant::factory()->create(['type' => 'padalinys', 'alias' => 'test-tenant']);
    $this->institution = Institution::factory()->create(['tenant_id' => $this->tenant->id]);

    foreach (['files.read.padalinys', 'files.create.padalinys', 'files.update.padalinys', 'files.delete.padalinys'] as $permission) {
        if (! Permission::where('name', $permission)->exists()) {
            Permission::create(['name' => $permission, 'guard_name' => 'web']);
        }
    }

    $coordinatorRole = Role::firstOrCreate(['name' => ResponsibilitySeeder::UNIT_COMMUNICATION, 'guard_name' => 'web']);
    $coordinatorRole->givePermissionTo(['files.read.padalinys', 'files.create.padalinys', 'files.update.padalinys', 'files.delete.padalinys']);

    $this->fileManager = User::factory()->create();
    $duty = Duty::factory()->create(['institution_id' => $this->institution->id, 'name' => 'File Manager']);
    $this->fileManager->duties()->attach($duty, ['start_date' => now()->subDay(), 'end_date' => now()->addDays(1)]);
    $duty->assignRole(ResponsibilitySeeder::UNIT_COMMUNICATION);

    $this->allowedPath = 'public/files/padaliniai/vusa'.$this->tenant->alias;
    Storage::makeDirectory('public/files/padaliniai/vusa'.$this->tenant->alias);
    Storage::put('public/files/padaliniai/vusa'.$this->tenant->alias.'/photo.jpg', 'jpg content');
    Storage::put('public/files/padaliniai/vusa'.$this->tenant->alias.'/graphic.png', 'png content');
    Storage::put('public/files/padaliniai/vusa'.$this->tenant->alias.'/document.pdf', 'pdf content');
    Storage::put('public/files/padaliniai/vusa'.$this->tenant->alias.'/notes.txt', 'txt content');
});

test('without an extensions filter, every file type is listed', function (): void {
    $response = asUser($this->fileManager)
        ->getJson(route('api.v1.admin.files.index', ['path' => $this->allowedPath]));

    $response->assertOk();
    $names = collect($response->json('data.files'))->pluck('name');
    expect($names)->toContain('photo.jpg', 'graphic.png', 'document.pdf', 'notes.txt');
});

test('an extensions filter excludes non-matching files (image picker no longer lists PDFs)', function (): void {
    $response = asUser($this->fileManager)
        ->getJson(route('api.v1.admin.files.index', ['path' => $this->allowedPath, 'extensions' => 'jpg,jpeg,png,gif,webp,svg']));

    $response->assertOk();
    $names = collect($response->json('data.files'))->pluck('name');
    expect($names)->toContain('photo.jpg', 'graphic.png')
        ->not->toContain('document.pdf', 'notes.txt');
});

test('extension matching is case-insensitive', function (): void {
    Storage::put('public/files/padaliniai/vusa'.$this->tenant->alias.'/UPPER.JPG', 'jpg content');

    $response = asUser($this->fileManager)
        ->getJson(route('api.v1.admin.files.index', ['path' => $this->allowedPath, 'extensions' => 'jpg']));

    $response->assertOk();
    expect(collect($response->json('data.files'))->pluck('name'))->toContain('UPPER.JPG');
});

test('an extension not in the allowlist is silently dropped rather than matching nothing unexpectedly', function (): void {
    // "exe" isn't in StoreFilesRequest::getAllowedExtensions(), so it's stripped from the
    // filter entirely — the request should not error, and (since no valid extension remains)
    // no files should match.
    $response = asUser($this->fileManager)
        ->getJson(route('api.v1.admin.files.index', ['path' => $this->allowedPath, 'extensions' => 'exe']));

    $response->assertOk();
    expect($response->json('data.files'))->toBeEmpty();
});

test('directories are never filtered out by an extensions filter', function (): void {
    Storage::makeDirectory('public/files/padaliniai/vusa'.$this->tenant->alias.'/subfolder');

    $response = asUser($this->fileManager)
        ->getJson(route('api.v1.admin.files.index', ['path' => $this->allowedPath, 'extensions' => 'jpg']));

    $response->assertOk();
    expect(collect($response->json('data.directories'))->pluck('name'))->toContain('subfolder');
});

test('unauthenticated users cannot list files', function (): void {
    $this->getJson(route('api.v1.admin.files.index', ['path' => $this->allowedPath]))
        ->assertUnauthorized();
});

test('batch uploads require create scope in the destination even when it is readable', function (): void {
    $otherTenant = Tenant::query()->where('type', 'padalinys')->where('id', '!=', $this->tenant->id)->firstOrFail();
    $institution = Institution::factory()->create(['tenant_id' => $otherTenant->id]);
    $duty = Duty::factory()->create(['institution_id' => $institution->id]);
    $readerRole = Role::create(['name' => 'File reader only', 'guard_name' => 'web']);
    $readerRole->givePermissionTo('files.read.padalinys');
    $duty->assignRole($readerRole);
    $this->fileManager->duties()->attach($duty, ['start_date' => now()->subDay(), 'end_date' => now()->addDay()]);
    $path = 'public/files/padaliniai/vusa'.$otherTenant->alias;

    asUser($this->fileManager)->getJson(route('api.v1.admin.files.index', ['path' => $path]))->assertOk();
    asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
        'path' => $path,
        'files' => [['file' => UploadedFile::fake()->create('forbidden.txt', 1, 'text/plain')]],
    ])->assertForbidden();

    Storage::assertMissing($path.'/forbidden.txt');
});

test('create-only actors can upload using a relative destination', function (): void {
    Role::where('name', ResponsibilitySeeder::UNIT_COMMUNICATION)->firstOrFail()->syncPermissions(['files.create.padalinys']);

    asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
        'path' => 'padaliniai/vusa'.$this->tenant->alias.'/new-folder',
        'files' => [['file' => UploadedFile::fake()->create('report.txt', 1, 'text/plain')]],
    ])->assertOk()->assertJsonPath('data.path', $this->allowedPath.'/new-folder');

    Storage::assertExists($this->allowedPath.'/new-folder/report.txt');
});

/** Its header gives a size, so it passes validation and fails only when it is decoded. */
function undecodablePng(): UploadedFile
{
    $header = 'IHDR'.pack('NNC5', 10, 10, 8, 2, 0, 0, 0);

    return UploadedFile::fake()->createWithContent('broken.png', "\x89PNG\r\n\x1a\n".pack('N', 13).$header.pack('N', crc32($header)).'broken');
}

test('API batch uploads retain successful files and report processing failures', function (): void {
    $response = asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
        'path' => $this->allowedPath,
        'files' => [
            ['file' => undecodablePng()],
            ['file' => UploadedFile::fake()->create('report.txt', 1, 'text/plain')],
        ],
    ]);

    $response->assertOk()->assertJsonPath('data.uploaded.0.name', 'report.txt')
        ->assertJsonPath('data.failed.0.name', 'broken.png')
        ->assertJsonPath('data.failed.0.reason', __('files.errors.upload_failed'));
    Storage::assertExists($this->allowedPath.'/report.txt');
    Storage::assertMissing($this->allowedPath.'/broken.webp');
});

test('API reports an all-failed batch as 422', function (): void {
    asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
        'path' => $this->allowedPath,
        'files' => [['file' => undecodablePng()]],
    ])->assertUnprocessable()->assertJsonPath('success', false)
        ->assertJsonPath('errors.files.0', __('files.errors.upload_failed'));

    Storage::assertMissing($this->allowedPath.'/broken.webp');
});

test('staging blocks a batch with 403 before writing files', function (): void {
    config(['app.env' => 'staging', 'app.files_read_only' => true, 'app.staging_basic_auth_enabled' => false]);

    asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
        'path' => $this->allowedPath,
        'files' => [['file' => UploadedFile::fake()->create('blocked.txt', 1, 'text/plain')]],
    ])->assertForbidden();

    Storage::assertMissing($this->allowedPath.'/blocked.txt');
});

test('an actor without create scope cannot resolve a global TipTap destination', function (): void {
    $user = User::factory()->create();

    expect(fn () => app(FileStorageService::class)->resolveTipTapDirectory($user, app(ModelAuthorizer::class)))
        ->toThrow(AuthorizationException::class);
});

test('a global creator without a super-admin role uploads TipTap files into the global content directory', function (): void {
    Permission::firstOrCreate(['name' => 'files.create.*', 'guard_name' => 'web']);
    Role::where('name', ResponsibilitySeeder::UNIT_COMMUNICATION)->firstOrFail()->syncPermissions(['files.create.*']);
    $this->freezeTime();

    asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
        'path' => 'content/2020/01',
        'files' => [['file' => UploadedFile::fake()->create('global.txt', 1, 'text/plain')]],
    ])->assertOk()->assertJsonPath('data.path', 'public/files/content/'.now()->format('Y/m'));

    Storage::assertExists('public/files/content/'.now()->format('Y/m').'/global.txt');
});

test('browsing rejects guests before validating malformed input', function (string $endpoint): void {
    $this->getJson(route($endpoint, ['path' => ['invalid'], 'w' => [320]]))->assertUnauthorized();
})->with(['listing' => 'api.v1.admin.files.index', 'thumbnail' => 'api.v1.admin.files.thumbnail']);

test('API listing metadata uses public URLs', function (): void {
    asUser($this->fileManager)->getJson(route('api.v1.admin.files.index', ['path' => $this->allowedPath]))
        ->assertOk()->assertJsonPath('data.files.0.name', 'document.pdf')
        ->assertJsonPath('data.files.0.url', '/uploads/files/padaliniai/vusa'.$this->tenant->alias.'/document.pdf');
});

test('listing input types are validated with 422', function (array $input, string $field): void {
    asUser($this->fileManager)->getJson(route('api.v1.admin.files.index', $input))
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'path array' => [['path' => ['public/files']], 'path'],
    'filter array' => [['extensions' => ['png']], 'extensions'],
]);

test('thumbnail input types are validated with 422', function (array $input, string $field): void {
    asUser($this->fileManager)->getJson(route('api.v1.admin.files.thumbnail', [
        'path' => $this->allowedPath.'/photo.jpg', ...$input,
    ]))->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'path array' => [['path' => ['public/files']], 'path'],
    'width array' => [['w' => [320]], 'w'],
]);

test('an image request with invalid thumbnail input gets 422 rather than a redirect', function (): void {
    asUser($this->fileManager)->get(route('api.v1.admin.files.thumbnail', ['path' => $this->allowedPath.'/photo.jpg', 'w' => 'wide']), [
        'Accept' => 'image/avif,image/webp,*/*',
    ])->assertUnprocessable()->assertJsonPath('success', false)->assertJsonValidationErrors('w');
});

test('batch upload rejects traversal and misleading storage roots', function (string $path): void {
    asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
        'path' => $path,
        'files' => [['file' => UploadedFile::fake()->create('rejected.txt', 1, 'text/plain')]],
    ])->assertStatus(400)->assertJsonPath('code', 'INVALID_PATH');

    expect(collect(Storage::allFiles())->filter(fn (string $file) => str_ends_with($file, 'rejected.txt')))->toBeEmpty();
})->with(['public/files/../outside', 'public/files-backup', 'public/news', 'content/../outside']);

test('batch validation rejects non-file values instead of crashing', function (): void {
    asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
        'path' => $this->allowedPath,
        'files' => [['file' => 'not a file']],
    ])->assertUnprocessable()->assertJsonValidationErrors('files.0.file');
});

describe('thumbnails', function (): void {
    beforeEach(function (): void {
        // The listing fixtures are text pretending to be images; the thumbnailer needs
        // something Intervention can actually decode.
        Storage::put(
            $this->allowedPath.'/real-photo.jpg',
            Image::createImage(1200, 800)->encodeUsingFileExtension('jpg')->toString()
        );
    });

    test('a stored image is served as a downscaled webp', function (): void {
        $response = asUser($this->fileManager)
            ->get(route('api.v1.admin.files.thumbnail', ['path' => $this->allowedPath.'/real-photo.jpg']));

        $response->assertOk()->assertHeader('Content-Type', 'image/webp');

        $thumbnail = Image::decodeBinary($response->streamedContent());
        expect($thumbnail->width())->toBe(320);
    });

    test('the requested width is honoured, so the hover preview gets a bigger copy', function (): void {
        $response = asUser($this->fileManager)
            ->get(route('api.v1.admin.files.thumbnail', ['path' => $this->allowedPath.'/real-photo.jpg', 'w' => 640]));

        $response->assertOk();
        expect(Image::decodeBinary($response->streamedContent())->width())->toBe(640);
    });

    test('the full-screen preview gets a large copy, not the 320px fallback', function (): void {
        Storage::put($this->allowedPath.'/poster.jpg', Image::createImage(3000, 2000)->encodeUsingFileExtension('jpg')->toString());

        $response = asUser($this->fileManager)
            ->get(route('api.v1.admin.files.thumbnail', ['path' => $this->allowedPath.'/poster.jpg', 'w' => 2400]));

        $response->assertOk();
        expect(Image::decodeBinary($response->streamedContent())->width())->toBe(2400);
    });

    test('an unlisted width falls back to the default instead of filling the cache disk', function (): void {
        $response = asUser($this->fileManager)
            ->get(route('api.v1.admin.files.thumbnail', ['path' => $this->allowedPath.'/real-photo.jpg', 'w' => 1337]));

        $response->assertOk();
        expect(Image::decodeBinary($response->streamedContent())->width())->toBe(320);
    });

    test('the derivative is written once and reused', function (): void {
        asUser($this->fileManager)
            ->get(route('api.v1.admin.files.thumbnail', ['path' => $this->allowedPath.'/real-photo.jpg']))
            ->assertOk();

        expect(Storage::files('thumbnails'))->toHaveCount(1);

        asUser($this->fileManager)
            ->get(route('api.v1.admin.files.thumbnail', ['path' => $this->allowedPath.'/real-photo.jpg']))
            ->assertOk();

        expect(Storage::files('thumbnails'))->toHaveCount(1);
    });

    test('a file that is neither an image nor a PDF is not thumbnailed', function (): void {
        Storage::put($this->allowedPath.'/notes.txt', 'notes');

        asUser($this->fileManager)
            ->get(route('api.v1.admin.files.thumbnail', ['path' => $this->allowedPath.'/notes.txt']))
            ->assertNotFound();
    });

    test('a PDF is served as an image of its first page, drawn once', function (): void {
        $png = Image::createImage(849, 1200)->encodeUsingFileExtension('png')->toString();
        $this->mock(PdfFirstPageRenderer::class)->shouldReceive('render')->once()->andReturn($png);
        $url = route('api.v1.admin.files.thumbnail', ['path' => $this->allowedPath.'/document.pdf']);

        $response = asUser($this->fileManager)->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
        expect(Image::decodeBinary($response->streamedContent())->width())->toBe(320);

        asUser($this->fileManager)->get($url)->assertOk();
    });

    test('a broken PDF has no thumbnail and is not drawn again on the next visit', function (): void {
        $this->mock(PdfFirstPageRenderer::class)->shouldReceive('render')->once()->andThrow(new RuntimeException('broken'));
        $url = route('api.v1.admin.files.thumbnail', ['path' => $this->allowedPath.'/document.pdf']);

        asUser($this->fileManager)->get($url)->assertNotFound();
        asUser($this->fileManager)->get($url)->assertNotFound();
    });

    test('a PDF without pdftoppm has no thumbnail, but is tried again later', function (): void {
        $this->mock(PdfFirstPageRenderer::class)->shouldReceive('render')->twice()->andReturn(null);
        $url = route('api.v1.admin.files.thumbnail', ['path' => $this->allowedPath.'/document.pdf']);

        asUser($this->fileManager)->get($url)->assertNotFound();
        asUser($this->fileManager)->get($url)->assertNotFound();
    });

    test('a directory the user cannot view is refused', function (): void {
        Storage::put('public/files/padaliniai/vusaother/secret.jpg', 'whatever');

        asUser($this->fileManager)
            ->get(route('api.v1.admin.files.thumbnail', ['path' => 'public/files/padaliniai/vusaother/secret.jpg']))
            ->assertForbidden();
    });

    test('unauthenticated users get nothing', function (): void {
        // An <img> request carries no Accept: application/json, so the auth middleware
        // bounces it to login rather than answering 401 — either way, no image.
        $this->get(route('api.v1.admin.files.thumbnail', ['path' => $this->allowedPath.'/real-photo.jpg']))
            ->assertRedirect();

        $this->getJson(route('api.v1.admin.files.thumbnail', ['path' => $this->allowedPath.'/real-photo.jpg']))
            ->assertUnauthorized();
    });
});

describe('batch upload', function (): void {
    test('a whole batch is stored in one request', function (): void {
        $response = asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
            'path' => $this->allowedPath,
            'files' => [
                ['file' => UploadedFile::fake()->create('report.pdf', 10, 'application/pdf')],
                ['file' => UploadedFile::fake()->create('notes.csv', 5, 'text/csv')],
            ],
        ]);

        $response->assertOk()->assertJsonPath('success', true);

        expect($response->json('data.uploaded'))->toHaveCount(2)
            ->and($response->json('data.failed'))->toBe([]);

        Storage::assertExists($this->allowedPath.'/report.pdf');
        Storage::assertExists($this->allowedPath.'/notes.csv');
    });

    test('images and other files travel together instead of racing as two visits', function (): void {
        $response = asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
            'path' => $this->allowedPath,
            'files' => [
                ['file' => UploadedFile::fake()->image('picture.png', 40, 40)],
                ['file' => UploadedFile::fake()->create('handout.pdf', 4, 'application/pdf')],
            ],
        ]);

        $response->assertOk();

        expect($response->json('data.uploaded'))->toHaveCount(2);

        // Rasterisable images are re-encoded to WebP; everything else keeps its name.
        Storage::assertExists($this->allowedPath.'/picture.webp');
        Storage::assertExists($this->allowedPath.'/handout.pdf');
    });

    test('a name collision is suffixed rather than overwritten', function (): void {
        asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
            'path' => $this->allowedPath,
            'files' => [['file' => UploadedFile::fake()->create('document.pdf', 3, 'application/pdf')]],
        ])->assertOk();

        expect(Storage::get($this->allowedPath.'/document.pdf'))->toBe('pdf content')
            ->and(collect(Storage::files($this->allowedPath))
                ->filter(fn (string $p) => str_contains($p, 'document_'))
            )->toHaveCount(1);
    });

    test('converting an image to WebP is not reported as a rename', function (): void {
        $response = asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
            'path' => $this->allowedPath,
            'files' => [['file' => UploadedFile::fake()->image('fresh.png', 10, 10)]],
        ])->assertOk()->assertJsonPath('data.uploaded.0.name', 'fresh.webp')
            ->assertJsonPath('data.uploaded.0.renamed', false);

        expect($response->json('message'))->toBe(trans_choice('files.messages.uploaded_count', 1, ['count' => 1]).'.');
    });

    test('a converted image that collides with an existing WebP is reported as a rename', function (): void {
        Storage::put($this->allowedPath.'/photo.webp', 'existing');

        asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
            'path' => $this->allowedPath,
            'files' => [['file' => UploadedFile::fake()->image('photo.png', 10, 10)]],
        ])->assertOk()->assertJsonPath('data.uploaded.0.renamed', true);

        expect(Storage::get($this->allowedPath.'/photo.webp'))->toBe('existing');
    });

    test('an empty batch is rejected', function (): void {
        asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
            'path' => $this->allowedPath,
            'files' => [],
        ])->assertUnprocessable()->assertJsonValidationErrors('files');
    });

    test('a directory the user cannot write is refused', function (): void {
        asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
            'path' => 'public/files/padaliniai/vusaother',
            'files' => [['file' => UploadedFile::fake()->create('sneaky.pdf', 3, 'application/pdf')]],
        ])->assertForbidden();

        Storage::assertMissing('public/files/padaliniai/vusaother/sneaky.pdf');
    });

    test('a file named as an image must contain one', function (string $contents): void {
        $file = UploadedFile::fake()->createWithContent('photo.jpg', $contents);
        // The fake guesses its type from the name; a real upload is sniffed.
        $upload = new UploadedFile($file->getRealPath(), 'photo.jpg', 'image/jpeg', null, true);

        asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
            'files' => [['file' => $upload]],
            'path' => $this->allowedPath,
        ])->assertUnprocessable()->assertJsonValidationErrors('files.0.file');
    })->with([
        'a path on the server' => ['images/photos/vusa.jpg'],
        'a PDF' => ["%PDF-1.4\n1 0 obj\n<<>>\nendobj\n"],
        'an encoded SVG' => ['data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciLz4='],
    ]);

    test('a disallowed extension is rejected', function (): void {
        asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
            'path' => $this->allowedPath,
            'files' => [['file' => UploadedFile::fake()->create('payload.exe', 3)]],
        ])->assertStatus(422);

        Storage::assertMissing($this->allowedPath.'/payload.exe');
    });

    test('an oversized file is rejected', function (): void {
        asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
            'path' => $this->allowedPath,
            'files' => [['file' => UploadedFile::fake()->create('huge.pdf', 60 * 1024, 'application/pdf')]],
        ])->assertStatus(422);
    });

    test('unauthenticated users cannot upload', function (): void {
        $this->postJson(route('api.v1.admin.files.store'), [
            'path' => $this->allowedPath,
            'files' => [['file' => UploadedFile::fake()->create('anon.pdf', 3, 'application/pdf')]],
        ])->assertUnauthorized();
    });
});

describe('recursive search', function (): void {
    beforeEach(function (): void {
        Storage::put($this->allowedPath.'/nested/deep/summer-camp.pdf', 'nested');
        Storage::put($this->allowedPath.'/nested/camp-notes.txt', 'nested');
    });

    test('files several folders down are found', function (): void {
        $response = asUser($this->fileManager)
            ->getJson(route('api.v1.admin.files.search', ['q' => 'camp', 'path' => $this->allowedPath]));

        $response->assertOk();

        $names = collect($response->json('data.files'))->pluck('name');
        expect($names)->toContain('summer-camp.pdf', 'camp-notes.txt');
    });

    test('each hit carries the folder it lives in', function (): void {
        $response = asUser($this->fileManager)
            ->getJson(route('api.v1.admin.files.search', ['q' => 'summer', 'path' => $this->allowedPath]));

        expect($response->json('data.files.0.directory'))->toBe($this->allowedPath.'/nested/deep');
    });

    test('the extensions filter applies to results', function (): void {
        $response = asUser($this->fileManager)->getJson(route('api.v1.admin.files.search', [
            'q' => 'camp',
            'path' => $this->allowedPath,
            'extensions' => 'pdf',
        ]));

        $names = collect($response->json('data.files'))->pluck('name');
        expect($names)->toContain('summer-camp.pdf')->not->toContain('camp-notes.txt');
    });

    test('a directory the user cannot view is never walked', function (): void {
        Storage::put('public/files/padaliniai/vusaother/camp-secret.pdf', 'other tenant');

        $response = asUser($this->fileManager)
            ->getJson(route('api.v1.admin.files.search', ['q' => 'camp', 'path' => 'public/files']));

        // The root itself is off-limits to a tenant-scoped user, so the walk never starts.
        $response->assertForbidden();
    });

    test('a sibling tenant folder is skipped when the walk does start', function (): void {
        Storage::put('public/files/padaliniai/vusaother/camp-secret.pdf', 'other tenant');

        $root = 'public/files/padaliniai';
        Gate::before(
            fn (User $user, string $ability, array $arguments) => $user->is($this->fileManager)
                && $ability === 'viewDirectory' && ($arguments[1] ?? null) === $root ? true : null
        );

        $results = asUser($this->fileManager)
            ->getJson(route('api.v1.admin.files.search', ['q' => 'camp', 'path' => $root]))
            ->assertOk()
            ->json('data.files');

        expect(array_column($results, 'name'))->toContain('summer-camp.pdf')->not->toContain('camp-secret.pdf');
    });

    test('a query shorter than two characters is rejected', function (): void {
        asUser($this->fileManager)
            ->getJson(route('api.v1.admin.files.search', ['q' => 'c', 'path' => $this->allowedPath]))
            ->assertStatus(422);
    });

    test('unauthenticated users cannot search', function (): void {
        $this->getJson(route('api.v1.admin.files.search', ['q' => 'camp']))
            ->assertUnauthorized();
    });
});

describe('rate limiting', function (): void {
    afterEach(function (): void {
        // A listing fires one thumbnail request per visible image, so these routes need a
        // higher cap than the shared `admin` limiter; the tests below shrink the limiters to
        // prove the wiring cheaply, then restore harmless values for tests sharing this process.
        $restore = fn (Request $request) => Limit::perMinute(100000)->by($request->user()?->id ?: $request->ip());
        RateLimiter::for('admin', $restore);
        RateLimiter::for('fileManager', $restore);
    });

    test('file routes are exempt from the shared admin limiter', function (): void {
        RateLimiter::for('admin', fn () => Limit::perMinute(2));

        for ($i = 0; $i < 5; $i++) {
            asUser($this->fileManager)
                ->getJson(route('api.v1.admin.files.index', ['path' => $this->allowedPath]))
                ->assertOk();
        }
    });

    test('file routes keep their own cap', function (): void {
        RateLimiter::for('fileManager', fn () => Limit::perMinute(2));

        for ($i = 0; $i < 2; $i++) {
            asUser($this->fileManager)
                ->getJson(route('api.v1.admin.files.index', ['path' => $this->allowedPath]))
                ->assertOk();
        }

        asUser($this->fileManager)
            ->getJson(route('api.v1.admin.files.index', ['path' => $this->allowedPath]))
            ->assertStatus(429);
    });
});

test('a TipTap content path resolves to the tenant folder instead of being authorized as one', function (): void {
    // The editor posts `content/Y/m`, which has no `padaliniai/` segment — authorizing it as a
    // literal directory would 403 every tenant-scoped user out of pasting an image.
    $response = asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
        'path' => 'content/'.date('Y/m'),
        'files' => [['file' => UploadedFile::fake()->create('pasted.pdf', 4, 'application/pdf')]],
    ]);

    $response->assertOk();

    Storage::assertExists('public/files/padaliniai/vusa'.$this->tenant->alias.'/content/'.date('Y/m').'/pasted.pdf');
    expect($response->json('data.uploaded.0.url'))
        ->toStartWith('/uploads/files/padaliniai/vusa'.$this->tenant->alias.'/content/');
});

describe('path spelling', function (): void {
    test('a folder whose name contains a comma is browsable', function (): void {
        // "Tyrimai, ataskaitos" exists on disk but the old character allowlist had no comma,
        // so opening it answered "Invalid path format".
        $folder = $this->allowedPath.'/Tyrimai, ataskaitos';
        Storage::put($folder.'/study.pdf', 'pdf content');

        $response = asUser($this->fileManager)
            ->getJson(route('api.v1.admin.files.index', ['path' => $folder]));

        $response->assertOk();
        expect(collect($response->json('data.files'))->pluck('name'))->toContain('study.pdf');
    });

    test('brackets, quotes, dashes and symbols are all accepted', function (): void {
        $folder = $this->allowedPath.'/Ataskaitos [2024] – „vasara“ & co. © +1';
        Storage::put($folder.'/report.pdf', 'pdf content');

        asUser($this->fileManager)
            ->getJson(route('api.v1.admin.files.index', ['path' => $folder]))
            ->assertOk();
    });

    test('traversal is still refused however it is spelled', function (): void {
        foreach (['public/files/../../../evil', 'public/files/....//evil', 'public/files/..././evil'] as $path) {
            asUser($this->fileManager)
                ->getJson(route('api.v1.admin.files.index', ['path' => $path]))
                ->assertStatus(400);
        }
    });

    test('a control character in the path is refused', function (): void {
        asUser($this->fileManager)
            ->getJson(route('api.v1.admin.files.index', ['path' => "public/files/ev\x01il"]))
            ->assertStatus(400);
    });
});

describe('upload types', function (): void {
    test('unsupported document formats are refused without storing a file', function (string $extension, string $contents): void {
        $name = 'uploaded.'.$extension;
        $fixture = UploadedFile::fake()->createWithContent($name, $contents);
        $file = new UploadedFile($fixture->getPathname(), $name, test: true);

        asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
            'path' => $this->allowedPath,
            'files' => [['file' => $file]],
        ])->assertUnprocessable()->assertJsonValidationErrors('files.0.file');

        Storage::assertMissing($this->allowedPath.'/'.$name);
    })->with([
        ['html', '<html><body>Document</body></html>'],
        ['htm', '<html><body>Document</body></html>'],
        ['xhtml', '<html xmlns="http://www.w3.org/1999/xhtml"><body>Document</body></html>'],
        ['svg', '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>'],
        ['js', 'const value = 1;'],
        ['css', 'body { color: red; }'],
        ['xml', '<?xml version="1.0"?><document>Text</document>'],
        ['html', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF"],
        ['pdf', '<html><body>Document</body></html>'],
    ]);

    test('pdf and png files are accepted and stored', function (string $extension): void {
        $file = $extension === 'png'
            ? UploadedFile::fake()->image('uploaded.png', 10, 10)
            : UploadedFile::fake()->createWithContent('uploaded.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");

        $response = asUser($this->fileManager)->postJson(route('api.v1.admin.files.store'), [
            'path' => $this->allowedPath,
            'files' => [['file' => $file]],
        ])->assertOk()->assertJsonCount(1, 'data.uploaded');

        Storage::assertExists($response->json('data.uploaded.0.path'));
    })->with(['pdf', 'png']);
});

describe('archive', function (): void {
    test('several files download as one zip named by the date and time', function (): void {
        $this->travelTo('2026-12-25 14:30');
        Storage::put($this->allowedPath.'/sub/Photo.jpg', 'another photo');

        $response = asUser($this->fileManager)->postJson(route('api.v1.admin.files.archive'), [
            'paths' => [$this->allowedPath.'/photo.jpg', $this->allowedPath.'/sub/Photo.jpg', $this->allowedPath.'/document.pdf'],
        ])->assertOk()->assertDownload('failai-2026-12-25-1430.zip');

        $zip = new ZipArchive;
        $zip->open($response->baseResponse->getFile()->getPathname());
        $names = array_map($zip->getNameIndex(...), range(0, $zip->numFiles - 1));

        expect($names)->toBe(['photo.jpg', 'Photo (2).jpg', 'document.pdf'])
            ->and($zip->getFromName('Photo (2).jpg'))->toBe('another photo');
    });

    test('one file from a folder the user cannot view refuses the whole archive', function (): void {
        Storage::put('public/files/padaliniai/vusaother/secret.pdf', 'secret');

        asUser($this->fileManager)->postJson(route('api.v1.admin.files.archive'), [
            'paths' => [$this->allowedPath.'/photo.jpg', 'public/files/padaliniai/vusaother/secret.pdf'],
        ])->assertForbidden();
    });

    test('paths outside the file manager and missing files are refused', function (string $path, int $status): void {
        asUser($this->fileManager)->postJson(route('api.v1.admin.files.archive'), [
            'paths' => [str_replace('{folder}', $this->allowedPath, $path)],
        ])->assertStatus($status);
    })->with([
        'traversal' => ['{folder}/../../../../.env', 400],
        'missing file' => ['{folder}/gone.pdf', 404],
        'folder' => ['{folder}', 403],
    ]);
});
