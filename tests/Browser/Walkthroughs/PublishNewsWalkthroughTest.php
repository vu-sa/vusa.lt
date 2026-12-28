<?php

use App\Models\News;
use App\Models\User;
use Database\Seeders\DocsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(fn () => $this->seed(DocsSeeder::class));

it('writes a news item and publishes it', function (): void {
    usesTypesenseInBrowser();
    News::query()->get()->searchable();
    $title = 'Hogvartso biblioteka per sesiją dirbs ilgiau';
    $page = loginAsAdmin(User::query()->firstWhere('email', DocsSeeder::COMMUNICATION_COORDINATOR_EMAIL), '/mano/news', 1100, 760);
    waitForInertiaRender($page, '[data-slot=collection-page]');
    $page->assertSee(DocsSeeder::NEWS_TITLE);
    walkthroughStep($page, 'publish-news', 'create', 'Nauja naujiena');
    $page->click('a:has-text("Nauja naujiena"):visible');

    waitForInertiaRender($page, '[data-slot=form-page] #title');
    $page->fill('#title', $title);
    $page->page()->locator('[data-slot=form-page-main] .tiptap[contenteditable=true] >> nth=0')->fill('Nuo sausio 4 d. skaitykla atvira iki vidurnakčio.');
    walkthroughStep($page, 'publish-news', 'write', 'Įvadinis tekstas');

    $page->click('[data-testid=form-page-aside] button:has-text("Juodraštis")');
    walkthroughStep($page, 'publish-news', 'save-draft', 'Juodraštis');
    $page->click('[data-testid=form-page-save]');
    $page->assertPathContains('/edit');
    waitForInertiaRender($page, '[data-testid=form-page-aside]');

    $page->click('[data-testid=form-page-aside] button:has-text("Paskelbta")');
    walkthroughStep($page, 'publish-news', 'publish', 'Paskelbimo laikas');
    $page->click('[data-testid=form-page-save]');
    waitForInertiaRender($page, '[data-testid=form-page-bar] :text("Paskelbta")');
    walkthroughStep($page, 'publish-news', 'check', 'Peržiūrėti viešai');
    $page->assertNoJavaScriptErrors();

    expect(News::query()->where('title', $title)->sole()->draft)->toBeFalsy();
});
