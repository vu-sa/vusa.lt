<?php

use App\Actions\GetFormUsages;
use App\Models\Content;
use App\Models\Form;
use App\Models\News;
use App\Models\Page;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('form usages include live owners and expose edit links only for updatable owners', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $form = Form::factory()->for($tenant)->create();
    $unused = Form::factory()->for($tenant)->create();
    $page = Page::factory()->for($tenant)->active()->create(['lang' => 'lt']);
    $news = News::factory()->for($tenant)->create(['lang' => 'en', 'draft' => true]);
    $trashed = Page::factory()->for($tenant)->create();
    $home = Content::factory()->create();
    $tenant->homepageContents()->create(['content_id' => $home->id, 'locale' => 'en']);
    foreach ([$page->content, $news->content, $home, $trashed->content] as $content) {
        $content->parts()->create(['type' => 'form', 'json_content' => [], 'options' => ['formId' => $form->id]]);
    }
    $trashed->delete();
    $actor = makeTenantUserWithPermissions(['forms.read.padalinys', 'pages.update.padalinys'], $tenant);

    $usages = GetFormUsages::execute([$form->id, $unused->id], $actor);

    expect($usages)->toBe([
        $form->id => [
            ['type' => 'page', 'id' => $page->id, 'title' => $page->title, 'public_url' => $page->publicUrl(), 'edit_url' => route('pages.edit', $page)],
            ['type' => 'news', 'id' => $news->id, 'title' => $news->title, 'public_url' => null, 'edit_url' => null],
            ['type' => 'homepage', 'id' => $tenant->id, 'title' => $tenant->fullname, 'public_url' => route('home', ['subdomain' => $tenant->subdomain(), 'lang' => 'en']), 'edit_url' => route('tenants.editMainPage', ['tenant' => $tenant, 'locale' => 'en'])],
        ],
        $unused->id => [],
    ]);
});
