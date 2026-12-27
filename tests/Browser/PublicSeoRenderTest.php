<?php

use App\Models\Content;
use App\Models\ContentPart;
use App\Models\Institution;
use App\Models\News;
use App\Models\Page;
use App\Models\Tenant;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Uri;

pest()->use(RefreshDatabase::class);

it('keeps the server head and an accessible outline after the public page mounts', function (Closure $arrange): void {
    $path = $arrange();
    $page = visitPublicSubdomain('www', $path);
    waitForInertiaRender($page, 'main h1');
    $page->assertNoJavaScriptErrors();

    $elements = $page->script('JSON.parse(document.querySelector("script[data-page]").textContent).props.head');
    $serverHead = HTMLDocument::createFromString('<!DOCTYPE html><html><head>'.implode('', $elements).'</head><body></body></html>', LIBXML_NOERROR)->head;

    expect($page->script('document.title'))->toBe($serverHead->querySelector('title')->textContent)
        ->and($page->script('document.querySelectorAll("head title").length'))->toBe(1)
        ->and($page->script('document.querySelector("meta[name=description]").content'))
        ->toBe($serverHead->querySelector('meta[name="description"]')->getAttribute('content'));

    $structure = $page->script(<<<'JS'
        (() => {
            const headings = [...document.querySelectorAll('main h1, main h2, main h3, main h4, main h5, main h6')];
            const skipped = headings.filter((heading, index) => {
                const previous = headings[index - 1];
                return previous && Number(heading.tagName[1]) > Number(previous.tagName[1]) + 1;
            });
            const unnamedNavs = [...document.querySelectorAll('nav, [role="navigation"]')].filter(nav => {
                const labels = (nav.getAttribute('aria-labelledby') ?? '').trim().split(/\s+/);
                return !nav.getAttribute('aria-label')?.trim()
                    && !labels.some(id => document.getElementById(id)?.textContent.trim());
            });
            return {
                titleCount: document.querySelectorAll('h1').length,
                mainCount: document.querySelectorAll('main').length,
                skipped: skipped.map(heading => heading.textContent.trim()),
                unnamedNavs: unnamedNavs.map(nav => nav.outerHTML.slice(0, 200)),
            };
        })()
        JS);

    expect($structure['titleCount'])->toBe(1)
        ->and($structure['mainCount'])->toBe(1)
        ->and($structure['skipped'])->toBe([])
        ->and($structure['unnamedNavs'])->toBe([]);

    if ($path === '/lt/naujiena/seo-browser-news') {
        expect($page->script('Array.from(document.querySelectorAll("article h2.rc-as-h3"), heading => heading.id)'))
            ->toBe(['first-section', 'second-section']);
    }

    if ($path === '/lt') {
        $page->resize(390, 844);
        $page->keys('[data-slot=mobile-navigation-trigger]', 'Enter');
        $page->assertVisible('[data-slot=mobile-navigation] nav[aria-label]');
    }

    if ($path === '/lt/naujienos') {
        $page->assertSee('Kas vyksta Studentų atstovybėje ir universitete');
    }

})->with([
    'home' => fn () => '/lt',
    'archive' => fn () => '/lt/naujienos',
    'documents' => fn () => '/lt/dokumentai',
    'content with a hidden title and a hero' => function (): string {
        $content = Content::factory()->create();
        ContentPart::factory()->create([
            'content_id' => $content->id,
            'type' => 'hero',
            'json_content' => ['title' => '<p>Student information</p>', 'description' => '', 'buttons' => []],
            'options' => ['variant' => 'centered'],
        ]);
        $page = Page::factory()->create([
            'tenant_id' => Tenant::main()->id,
            'title' => 'Student guide',
            'permalink' => 'seo-browser-page',
            'is_active' => true,
            'show_title' => false,
            'content_id' => $content->id,
        ]);

        return '/lt/'.$page->permalink;
    },
    'article with only h3 headings' => function (): string {
        $content = Content::factory()->create();
        ContentPart::factory()->create([
            'content_id' => $content->id,
            'type' => 'tiptap',
            'json_content' => ['type' => 'doc', 'content' => [
                ['type' => 'heading', 'attrs' => ['level' => 3, 'id' => 'first-section'], 'content' => [['type' => 'text', 'text' => 'First section']]],
                ['type' => 'heading', 'attrs' => ['level' => 3, 'id' => 'second-section'], 'content' => [['type' => 'text', 'text' => 'Second section']]],
            ]],
        ]);
        News::factory()->for(Tenant::main())->create([
            'content_id' => $content->id,
            'title' => 'Student news',
            'lang' => 'lt',
            'permalink' => 'seo-browser-news',
            'draft' => false,
            'publish_time' => now()->subDay(),
        ]);

        return '/lt/naujiena/seo-browser-news';
    },
    'institution' => function (): string {
        $institution = Institution::factory()->create([
            'tenant_id' => Tenant::main()->id,
            'name' => ['lt' => 'Studijų kolegija', 'en' => 'Study committee'],
            'alias' => 'seo-browser-institution',
            'description' => ['lt' => '', 'en' => ''],
            'is_active' => true,
        ]);

        return '/'.ltrim(Uri::of($institution->publicUrl('lt'))->path(), '/');
    },
]);
