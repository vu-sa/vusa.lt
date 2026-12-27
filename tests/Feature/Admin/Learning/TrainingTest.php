<?php

use App\Models\FileableFile;
use App\Models\KnowledgeItem;
use App\Models\KnowledgeSection;
use App\Models\Permission;
use App\Models\Tenant;
use App\Models\Training;
use App\Models\User;
use App\Services\Sharepoint\SharepointFileService;
use App\Services\Sharepoint\SharepointGraphService;
use App\Support\MorphMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Microsoft\Graph\Generated\Models\DriveItem;

pest()->use(RefreshDatabase::class);

function trainingEditor(string $scope = '*', ?Tenant $tenant = null): User
{
    $user = makeUser($tenant ?? Tenant::query()->firstOrFail());
    foreach (['create', 'update', 'delete'] as $ability) {
        $user->givePermissionTo(Permission::findOrCreate("knowledgeItems.{$ability}.{$scope}", 'web'));
    }

    return $user;
}

function trainingPayload(array $overrides = []): array
{
    return [
        'title' => ['lt' => 'Rudens mokymai', 'en' => ''],
        'description' => ['lt' => '<p>Skaidrės</p><script>x</script>', 'en' => ''],
        'date' => '2026-09-26',
        'links' => [['label' => 'Įrašas', 'url' => 'https://example.com/irasas']],
        'tenant_id' => null,
        ...$overrides,
    ];
}

test('every member reads trainings, newest first, without editing data', function (): void {
    $old = Training::factory()->create(['date' => '2025-03-14']);
    $new = Training::factory()->create(['date' => '2026-09-26', 'links' => [['label' => 'Įrašas', 'url' => 'https://example.com']]]);
    $reader = makeUser(Tenant::query()->firstOrFail());

    asUser($reader)->get(route('trainings.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('trainings.0.id', $new->id)->where('trainings.0.linksCount', 1)->where('trainings.1.id', $old->id)
        ->where('creating', null));
    asUser($reader)->get(route('trainings.show', $new))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('editing', null)->where('canDelete', false)->has('training.links', 1));

    asUser($reader)->post(route('trainings.store'), trainingPayload())->assertForbidden();
    asUser($reader)->put(route('trainings.update', $new), trainingPayload())->assertForbidden();
    asUser($reader)->delete(route('trainings.destroy', $new))->assertForbidden();
});

test('a Wiki editor adds, changes and deletes a training', function (): void {
    $editor = trainingEditor();

    asUser($editor)->post(route('trainings.store'), trainingPayload())->assertSessionHasNoErrors();
    $training = Training::query()->sole();
    expect($training->getTranslation('description', 'lt'))->toBe('<p>Skaidrės</p>')
        ->and($training->links)->toBe([['label' => 'Įrašas', 'url' => 'https://example.com/irasas']])
        ->and($training->created_by)->toBe($editor->id);

    asUser($editor)->put(route('trainings.update', $training), trainingPayload(['date' => '2026-10-01', 'links' => []]))->assertSessionHasNoErrors();
    expect($training->fresh()->date->toDateString())->toBe('2026-10-01')->and($training->fresh()->links)->toBe([]);

    asUser($editor)->delete(route('trainings.destroy', $training))->assertRedirect(route('trainings.index'));
    expect(Training::query()->count())->toBe(0);
});

test('a unit editor keeps trainings of their own unit only', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $other = Tenant::factory()->create();
    $editor = trainingEditor('padalinys', $tenant);

    asUser($editor)->post(route('trainings.store'), trainingPayload(['tenant_id' => $tenant->id]))->assertSessionHasNoErrors();
    $own = Training::query()->sole();

    asUser($editor)->post(route('trainings.store'), trainingPayload())->assertForbidden();
    asUser($editor)->post(route('trainings.store'), trainingPayload(['tenant_id' => $other->id]))->assertForbidden();
    asUser($editor)->put(route('trainings.update', $own), trainingPayload(['tenant_id' => $other->id]))->assertForbidden();
    asUser($editor)->put(route('trainings.update', Training::factory()->create()), trainingPayload(['tenant_id' => $tenant->id]))->assertForbidden();
});

test('a link must be a web address with a name', function (array $link, string $error): void {
    asUser(trainingEditor())->post(route('trainings.store'), trainingPayload(['links' => [$link]]))->assertInvalid($error);
})->with([
    'script' => [['label' => 'Įrašas', 'url' => 'javascript:alert(1)'], 'links.0.url'],
    'no name' => [['label' => '', 'url' => 'https://example.com'], 'links.0.label'],
]);

test('its editors upload files, readers do not', function (): void {
    $training = Training::factory()->create();
    $graph = Mockery::mock(SharepointGraphService::class);
    $graph->siteId = 'site-id';
    $item = new DriveItem;
    $item->setId('item-a');
    $item->setName('Skaidrės.pptx');
    $graph->shouldReceive('uploadDriveItem')->once()->andReturn($item);
    app()->bind(SharepointGraphService::class, fn () => $graph);
    $files = ['files' => [['file' => UploadedFile::fake()->create('Skaidrės.pptx', 10), 'type' => 'Pristatymai', 'date' => '2026-09-26']]];
    $url = route('fileableFiles.store', ['type' => 'Training', 'id' => $training->id]);

    asUser(makeUser(Tenant::query()->firstOrFail()))->post($url, $files)->assertForbidden();
    asUser(trainingEditor())->post($url, $files)->assertSessionHasNoErrors();

    expect($training->availableFiles()->sole()->name)->toBe('Skaidrės.pptx');
});

test('a training that still has files is not deleted', function (): void {
    $training = Training::factory()->create();
    FileableFile::factory()->create(['fileable_type' => MorphMap::alias(Training::class), 'fileable_id' => $training->id]);

    asUser(trainingEditor())->delete(route('trainings.destroy', $training))->assertSessionHas('error');
    expect($training->fresh())->not->toBeNull();
});

test('the folder is named by date and title, without characters SharePoint refuses', function (): void {
    $training = Training::factory()->create(['date' => '2026-09-26', 'title' => ['lt' => 'Kas? Kur: 1/2.', 'en' => '']]);

    expect(SharepointFileService::pathForFileableDriveItem($training))->toEndWith('/Mokymai/2026-09-26 Kas Kur 1 2');
});

test('a dated section becomes a training that links its articles', function (): void {
    $migration = require database_path('migrations/2026_12_27_220000_create_trainings_table.php');
    $migration->down();
    $section = KnowledgeSection::factory()->create(['title' => ['lt' => 'Įvadas', 'en' => 'Intro'], 'description' => ['lt' => 'A < B', 'en' => '']]);
    $topic = KnowledgeSection::factory()->create();
    DB::table('knowledge_sections')->where('id', $section->id)->update(['date' => '2026-09-26']);
    $item = KnowledgeItem::factory()->create(['knowledge_section_id' => $section->id, 'title' => ['lt' => 'Skaidrės', 'en' => 'Slides']]);

    $migration->up();

    $training = Training::query()->sole();
    expect($training->getTranslation('title', 'lt'))->toBe('Įvadas')
        ->and($training->date->toDateString())->toBe('2026-09-26')
        ->and($training->getTranslation('description', 'lt'))->toContain('A &lt; B', "data-knowledge-id=\"{$item->id}\"", 'Skaidrės')
        ->and($item->fresh()->knowledge_section_id)->toBe($section->id)
        ->and($topic->fresh())->not->toBeNull()
        ->and(Schema::hasColumn('knowledge_sections', 'date'))->toBeFalse();
});
