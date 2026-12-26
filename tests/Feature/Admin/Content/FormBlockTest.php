<?php

use App\Models\Content;
use App\Models\Form;
use App\Models\News;
use App\Models\Page;
use App\Models\Tenant;
use App\Settings\FormSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

test('the editor exposes form actions from the corresponding permissions', function (array $formPermissions, bool $pick, bool $create): void {
    $tenant = Tenant::query()->firstOrFail();
    $page = Page::factory()->for($tenant)->create();
    $editor = makeTenantUserWithPermissions(['pages.create.padalinys', 'pages.update.padalinys', ...$formPermissions], $tenant);

    asUser($editor)->get(route('pages.create'))->assertInertia(fn (Assert $props) => $props
        ->where('formBlock', ['canPick' => $pick, 'canCreate' => $create, 'createTenantIds' => $create ? [$tenant->id] : []]));
    asUser($editor)->get(route('pages.edit', $page))->assertInertia(fn (Assert $props) => $props
        ->where('formBlock', ['canPick' => $pick, 'canCreate' => $create]));
})->with([
    'create only' => [['forms.create.padalinys'], false, true],
    'read only' => [['forms.read.padalinys'], true, false],
    'neither' => [[], false, false],
]);

test('content creation requires form access', function (string $kind): void {
    $tenant = Tenant::query()->firstOrFail();
    $form = Form::factory()->for($tenant)->published()->create();
    $editor = makeTenantUserWithPermissions(["{$kind}.create.padalinys"], $tenant);

    asUser($editor)->postJson(route("api.v1.admin.contentEditor.{$kind}.store"), [
        'tenant_id' => $tenant->id,
        'title' => 'Embedded form',
        'lang' => 'lt',
        'is_active' => true,
        'draft' => true,
        'short' => 'Summary',
        'content' => ['parts' => [formBlockData($form)]],
    ])->assertUnprocessable()->assertJsonValidationErrors('content.parts.0.options.formId');
})->with(['pages', 'news']);

test('an unchanged block with a deleted form survives a save by a page-only editor', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $page = Page::factory()->for($tenant)->active()->create(['lang' => 'lt']);
    $form = Form::factory()->for($tenant)->create();
    $part = $page->content->parts()->create(formBlockData($form));
    $form->delete();
    $editor = makeTenantUserWithPermissions(['pages.update.padalinys'], $tenant);

    asUser($editor)->putJson(route('pages.update', $page), formBlockPageData($page, [
        formBlockData($form, $part->id),
    ]))->assertRedirect();

    expect($part->fresh()->options['formId'])->toBe($form->id);
});

test('record updates and recovery drafts cannot borrow the exemption from another content block', function (string $surface): void {
    $tenant = Tenant::query()->firstOrFail();
    $editor = makeTenantUserWithPermissions(['pages.update.padalinys', 'news.update.padalinys'], $tenant);
    $form = Form::factory()->for($tenant)->create();
    $other = Page::factory()->for($tenant)->create();
    $borrowed = $other->content->parts()->create(formBlockData($form));
    $parts = [formBlockData($form, $borrowed->id)];
    asUser($editor);

    if ($surface === 'homepage') {
        $this->postJson(route('tenants.updateMainPage', $tenant), ['locale' => 'lt', 'parts' => $parts])
            ->assertUnprocessable()->assertJsonValidationErrors('parts.0.options.formId');

        return;
    }

    if ($surface === 'news') {
        $news = News::factory()->for($tenant)->create(['lang' => 'lt']);
        $this->putJson(route('news.update', $news), [
            'title' => $news->title,
            'lang' => 'lt',
            'draft' => true,
            'permalink' => $news->permalink,
            'content' => ['parts' => $parts],
        ])->assertUnprocessable()->assertJsonValidationErrors('content.parts.0.options.formId');

        return;
    }

    $page = Page::factory()->for($tenant)->active()->create(['lang' => 'lt']);
    if ($surface === 'draft') {
        $this->putJson(route('api.v1.admin.contentEditor.drafts.update', ['kind' => 'pages', 'identity' => 'record-'.$page->id]), [
            'revision' => 0,
            'snapshot' => ['id' => $other->id, 'content' => ['parts' => $parts]],
        ])->assertUnprocessable()->assertJsonValidationErrors('snapshot.content.parts.0.options.formId');

        return;
    }

    $this->putJson(route('pages.update', $page), formBlockPageData($page, $parts))
        ->assertUnprocessable()->assertJsonValidationErrors('content.parts.0.options.formId');
})->with(['page', 'news', 'homepage', 'draft']);

test('a block of another type does not grandfather a form reference', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $page = Page::factory()->for($tenant)->active()->create(['lang' => 'lt']);
    $form = Form::factory()->for($tenant)->create();
    $part = $page->content->parts()->create([...formBlockData($form), 'type' => 'tiptap']);
    $editor = makeTenantUserWithPermissions(['pages.update.padalinys'], $tenant);

    asUser($editor)->putJson(route('pages.update', $page), formBlockPageData($page, [
        formBlockData($form, $part->id),
    ]))->assertUnprocessable()->assertJsonValidationErrors('content.parts.0.options.formId');

    expect($part->fresh()->type)->toBe('tiptap');
});

test('a user with form access cannot add a special registration form', function (string $setting): void {
    $tenant = Tenant::query()->firstOrFail();
    $page = Page::factory()->for($tenant)->active()->create(['lang' => 'lt']);
    $form = Form::factory()->for($tenant)->published()->create();
    $settings = app(FormSettings::class);
    $settings->{$setting} = $form->id;
    $settings->save();
    $editor = makeTenantUserWithPermissions(['pages.update.padalinys', 'forms.read.padalinys'], $tenant);

    asUser($editor)->putJson(route('pages.update', $page), formBlockPageData($page, [formBlockData($form)]))
        ->assertUnprocessable()->assertJsonValidationErrors('content.parts.0.options.formId');
})->with(['member_registration_form_id', 'student_rep_registration_form_id']);

test('a homepage accepts an eligible form once and stores only its form options', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $form = Form::factory()->for($tenant)->create();
    $editor = makeTenantUserWithPermissions(['pages.update.padalinys', 'forms.read.padalinys'], $tenant);
    $part = formBlockData($form);
    $part['options'] += ['verticalSpacing' => 'compact', 'showTitle' => '1', 'title' => 'Unrelated'];
    $part['json_content'] = ['arbitrary' => 'Unrelated'];

    asUser($editor)->postJson(route('tenants.updateMainPage', $tenant), ['locale' => 'lt', 'parts' => [$part]])
        ->assertRedirect();

    $contentId = $tenant->homepageContents()->where('locale', 'lt')->value('content_id');
    $stored = Content::findOrFail($contentId)->parts()->sole();
    expect($stored->options->toArray())->toEqual(['formId' => $form->id, 'width' => 'prose', 'verticalSpacing' => 'compact', 'showTitle' => true])
        ->and($stored->json_content->toArray())->toBe([]);
});

test('the same form cannot appear twice in one page', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $page = Page::factory()->for($tenant)->active()->create(['lang' => 'lt']);
    $form = Form::factory()->for($tenant)->create();
    $editor = makeTenantUserWithPermissions(['pages.update.padalinys', 'forms.read.padalinys'], $tenant);

    asUser($editor)->putJson(route('pages.update', $page), formBlockPageData($page, [
        formBlockData($form),
        formBlockData($form),
    ]))->assertUnprocessable()->assertJsonValidationErrors('content.parts.1.options.formId');
});

test('duplicating an article requires access to the forms it copies', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $news = News::factory()->for($tenant)->create();
    $form = Form::factory()->for($tenant)->create();
    $news->content->parts()->create([...formBlockData($form), 'order' => 1]);
    $editor = makeTenantUserWithPermissions(['news.read.padalinys', 'news.create.padalinys'], $tenant);
    $articleCount = News::query()->count();

    asUser($editor)->postJson(route('news.duplicate', $news))
        ->assertUnprocessable()->assertJsonValidationErrors('content.parts.1.options.formId');

    expect(News::query()->count())->toBe($articleCount);
});

function formBlockData(Form $form, ?int $id = null): array
{
    return ['id' => $id, 'type' => 'form', 'json_content' => [], 'options' => ['formId' => $form->id, 'width' => 'prose']];
}

function formBlockPageData(Page $page, array $parts): array
{
    return ['title' => $page->title, 'lang' => 'lt', 'is_active' => true, 'content' => ['parts' => $parts]];
}
