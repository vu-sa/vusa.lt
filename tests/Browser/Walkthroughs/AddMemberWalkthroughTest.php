<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\User;
use Database\Seeders\DocsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(fn () => $this->seed(DocsSeeder::class));

it('adds a member and gives their duty access', function (): void {
    usesTypesenseInBrowser();
    $board = Institution::query()->where('name->lt', 'Hogvartso SA padalinio valdyba')->firstOrFail();
    $duty = Duty::factory()->for($board)->create([
        'name' => ['lt' => 'Naujienų redaktorius', 'en' => 'News editor'],
        'description' => ['lt' => '', 'en' => ''],
        'email' => 'naujienos@hogvartsas.test',
    ]);
    Duty::query()->get()->searchable();

    $page = loginAsAdmin(User::query()->firstWhere('email', DocsSeeder::COMMUNICATION_COORDINATOR_EMAIL), '/mano/users/create', 1100, 1100);
    waitForInertiaRender($page, '#user-name');
    $page->fill('#user-name', 'Kolinas Krevis');
    $page->fill('#user-email', 'kolinas.krevis@stud.hogvartsas.test');
    walkthroughStep($page, 'add-member', 'identify', 'Vardas ir pavardė');

    $page->resize(1100, 760);
    $page->click('#user-duties');
    $page->click('[role=dialog] :text("Naujienų redaktor") >> nth=0');
    walkthroughStep($page, 'add-member', 'choose-duty', 'Pareigybės');
    $page->click('[role=dialog] button:has-text("Pasirinkti")');
    $page->click('[data-testid=form-page-save]');

    waitForInertiaRender($page, '[data-slot=record-title]');
    walkthroughStep($page, 'add-member', 'profile', 'Laikotarpių istorija');

    $page->navigate("/mano/duties/{$duty->id}");
    waitForInertiaRender($page, 'button[role=tab]:has-text("Atsakomybės")');
    $page->click('button[role=tab]:has-text("Atsakomybės")');
    waitForInertiaRender($page, '[data-testid=responsibility-add]');
    walkthroughStep($page, 'add-member', 'open-responsibilities', 'Pridėti atsakomybę');
    $page->click('[data-testid=responsibility-add]');
    waitForInertiaRender($page, 'select#responsibility');
    $page->select('#responsibility', 'Redaguoti vusa.lt padalinio puslapio informaciją');
    walkthroughStep($page, 'add-member', 'grant', 'Atsakomybė');
    $page->click('[role=dialog] button:has-text("Pridėti")');
    waitForInertiaRender($page, '[data-testid=responsibility-row]');
    $page->assertNoJavaScriptErrors();

    $member = User::query()->firstWhere('email', 'kolinas.krevis@stud.hogvartsas.test');
    asUser($member)->get(route('news.index'))->assertOk();
});
