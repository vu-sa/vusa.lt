<?php

use App\Jobs\SyncManagedMailingLists;
use App\Models\MailingList;
use App\Models\MailingListMessage;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

pest()->use(RefreshDatabase::class);

it('saves a mailing list source on a phone and keeps its record readable across widths and themes', function (): void {
    Queue::fake([SyncManagedMailingLists::class]);
    config(['services.mailman.enabled' => true, 'services.mailman.api_url' => 'https://konf.test/3.1', 'services.mailman.username' => 'app']);
    Http::preventStrayRequests();
    Http::fake(['https://konf.test/3.1/lists/*/roster/member*' => Http::response(['entries' => [], 'total_size' => 0])]);
    $tenant = Tenant::main();
    $editor = makeTenantUserWithPermissions(['mailingLists.create.padalinys', 'mailingLists.read.padalinys', 'mailingLists.update.padalinys'], $tenant);
    $editor->update(['name' => 'Luna Geranorė', 'email' => 'luna.geranore@hogvartsas.test']);
    $list = MailingList::factory()->for($tenant)->create([
        'address' => 'taryba@konf.hogvartsas.test',
        'display_name' => 'Hogvartso SA Taryba',
    ]);
    $list->exclusions()->create(['email' => 'neitraukti@hogvartsas.test']);
    $page = loginAsAdmin($editor, '/mano/mailingLists/'.$list->id, 390, 844);
    waitForInertiaRender($page, '[data-slot=mailing-list-sources]');
    $page->click('[data-testid=source-add]');
    $page->select('#source_type', 'email');
    $page->type('#source_email', 'patarejas@hogvartsas.test');
    $page->type('#source_note', 'Tarybos patarėjas');
    $page->click('[data-slot=sheet-form] button[type=submit]');
    $page->assertSee('patarejas@hogvartsas.test');
    expect($list->sources()->sole()->email)->toBe('patarejas@hogvartsas.test');

    foreach ([false, true] as $dark) {
        $page->script('document.documentElement.classList.toggle("dark", '.($dark ? 'true' : 'false').')');
        foreach ([390, 820, 1180, 1440] as $width) {
            $page->resize($width, 900);
            $page->script('new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)))');
            expect($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();
        }
    }

    $page->resize(1440, 1000);
    navigateTo($page, '/mano/mailingLists/'.$list->id);
    waitForInertiaRender($page, '[data-slot=record-title]');
    $page->click('button[role=tab]:has-text("Šaltiniai")');
    $page->script('document.documentElement.classList.remove("dark")');
    docsScreenshot($page, 'mailing-list-sources');
    docsScreenshot($page, 'v3-mailing-lists', highlights: [
        '[data-slot=mailing-list-sources] [data-slot=overview-section]:first-child',
        '[data-slot=mailing-list-sources] [data-slot=overview-section]:nth-child(2)',
    ]);
    $page->assertNoJavaScriptErrors();
});

it('loads older archived messages through the built Inertia pagination and opens the collection', function (): void {
    $tenant = Tenant::main();
    $list = MailingList::factory()->for($tenant)->create(['archive_backfilled_at' => now()]);
    MailingListMessage::factory()->count(51)->for($list)->sequence(fn ($sequence) => [
        'subject' => 'Laiškas '.$sequence->index,
        'sent_at' => '2026-10-16 12:00:00',
    ])->create();
    $page = loginAsAdmin(makeTenantUserWithPermissions(['mailingLists.create.padalinys', 'mailingLists.read.padalinys', 'mailingLists.update.padalinys'], $tenant), '/mano/mailingLists/'.$list->id, 1440, 900);
    waitForInertiaRender($page, '[data-slot=record-title]');
    $page->click('button[role=tab]:has-text("Archyvas")');
    $page->assertSee('Laiškas 50')->assertDontSee('Laiškas 0');
    $page->click('button:has-text("Rodyti daugiau")');
    $page->assertSee('Laiškas 0');

    navigateTo($page, '/mano/mailingLists');
    waitForInertiaRender($page, '[data-slot=collection-page]');
    foreach ([390, 1440] as $width) {
        $page->resize($width, 900);
        $page->script('new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)))');
        expect($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();
    }
    $page->assertNoJavaScriptErrors();
});
