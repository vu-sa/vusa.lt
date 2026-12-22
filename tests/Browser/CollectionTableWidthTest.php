<?php

use App\Models\StudyProgram;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

const COLLECTION_TABLE = '[data-slot=collection-table]';

/** Turning on every column must widen the table inside its scroller, never squeeze the columns or cut the buttons. */
test('a table with every column on scrolls and keeps its action buttons whole', function (): void {
    $tenant = Tenant::query()->first();
    StudyProgram::factory()->count(3)->forTenant($tenant)->create();

    $page = loginAsAdmin(makeAdminUser($tenant), '/mano/studyPrograms', 1180, 900);
    $page->script('localStorage.setItem("admin-collection-columns:study-programs", JSON.stringify({ created_at: true, updated_at: true }))');
    navigateTo($page, '/mano/studyPrograms');
    waitForInertiaRender($page, COLLECTION_TABLE);
    $page->wait(1);

    $sizes = $page->script(<<<'JS'
        (() => {
            const scroller = document.querySelector('[data-slot=collection-table]');
            const actions = [...scroller.querySelectorAll('[data-slot=collection-row-actions]')];
            return {
                scrolls: scroller.scrollWidth > scroller.clientWidth,
                whole: actions.length > 0 && actions.every(group => group.getBoundingClientRect().left >= group.closest('td').getBoundingClientRect().left),
            };
        })()
    JS);

    expect($sizes['scrolls'])->toBeTrue()
        ->and($sizes['whole'])->toBeTrue();
});
