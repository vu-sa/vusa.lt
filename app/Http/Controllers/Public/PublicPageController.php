<?php

namespace App\Http\Controllers\Public;

use App\Enums\LocaleEnum;
use App\Helpers\ContentHelper;
use App\Http\Controllers\PublicController;
use App\Models\Calendar;
use App\Models\Content;
use App\Models\ContentPart;
use App\Models\Institution;
use App\Models\Navigation;
use App\Models\News;
use App\Models\Page;
use App\Models\Tenant;
use App\Services\PublicUrlService;
use App\Support\CanonicalRedirect;
use App\Support\LocalizedRouteSlugs;
use App\Support\PublicCacheTags;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Head\Facades\Head;
use Symfony\Component\HttpFoundation\Response;

class PublicPageController extends PublicController
{
    public function home()
    {
        // Get shared data (these are cached internally)
        $this->getBanners();
        $this->getTenantLinks();

        // Share other language URL for locale switching
        $this->shareOtherLangURL('home', $this->subdomain);

        // Cache the homepage-specific content
        $locale = app()->getLocale();
        $cacheKey = "homepage_content_{$this->tenant->id}_{$locale}";

        $content = Cache::tags(['homepage'])
            ->remember($cacheKey, 3600, fn () => $this->homepageContentForLocale($this->tenant, $locale)
                ?? $this->homepageContentForLocale(Tenant::main(), $locale));

        // Only authenticated users pay for edit-link resolution.
        if (Auth::check()) {
            $this->sharePublicEditLink($this->tenant);
        }

        $heading = $locale === 'lt' ? $this->tenant->fullname : __($this->tenant->isMain() ? 'seo.home_title_main' : 'seo.home_title_unit');

        $this->applyPageHead(
            contentTenant: $this->tenant,
            title: $heading,
            description: __($this->tenant->isMain() ? 'seo.default_description' : 'seo.unit_default_description', ['tenant' => $this->tenant->shortname]),
        );

        $resolvedParts = $this->resolveContentParts($content);
        $firstNewsImageUrl = $this->firstNewsImageUrl($content, $resolvedParts);

        if ($firstNewsImageUrl !== null) {
            Head::link('preload', $firstNewsImageUrl, ['as' => 'image', 'fetchpriority' => 'high']);
        }

        Head::schema($this->getWebSiteSchema($this->tenant));

        return Inertia::render('Public/HomePage', [
            'tenantSwitchTarget' => 'same-page',
            'heading' => $heading,
            'content' => $content,
            'resolvedParts' => (object) $resolvedParts,
        ]);
    }

    /**
     * The first news card's image, preloaded as the likely LCP element.
     *
     * @param  array<int, array<string, mixed>>  $resolvedParts
     */
    private function firstNewsImageUrl(?Content $content, array $resolvedParts): ?string
    {
        $newsPart = $content?->parts->first(fn (ContentPart $part) => $part->type === 'news');

        return $newsPart ? ($resolvedParts[$newsPart->id]['items'][0]['image'] ?? null) : null;
    }

    private function homepageContentForLocale(?Tenant $tenant, string $locale): ?Content
    {
        if ($tenant === null) {
            return null;
        }

        $tenant->loadMissing('homepageContents.content.parts');
        $homepageContents = $tenant->homepageContents->keyBy('locale');

        foreach (array_unique([$locale, LocaleEnum::LT->value]) as $candidateLocale) {
            $content = $homepageContents->get($candidateLocale)?->content;

            if ($content?->parts->isNotEmpty()) {
                return $content;
            }
        }

        return null;
    }

    public function page(?PublicUrlService $publicUrls = null)
    {
        $publicUrls ??= app(PublicUrlService::class);

        // Old PKP pages live on as contacts pages.
        if (Institution::query()->publiclyVisible()->pkpAlias($this->permalink())->exists()) {
            return redirect()->route('contacts.alias', ['subdomain' => $this->subdomain, 'lang' => app()->getLocale(), 'institution' => $this->permalink()]);
        }

        $this->getBanners();
        $this->getTenantLinks();

        $pageData = $this->cachedPageData();

        if ($pageData === false) {
            $publicUrl = $publicUrls->resolve(request()->url());
            $destination = $publicUrl === null ? null : $publicUrls->destinationFor($publicUrl);

            if ($destination !== null) {
                return CanonicalRedirect::respond(request(), $destination);
            }

            // An old PKP page whose institution has since been renamed.
            $renamedPkp = $publicUrls->resolveInstitutionAlias($this->permalink())?->urlable;

            if ($renamedPkp instanceof Institution && $renamedPkp->types()->where('slug', 'pkp')->exists()) {
                $destination = $publicUrls->institutionAliasDestination($this->permalink(), app()->getLocale());
            }

            abort_if($destination === null, 404);

            return CanonicalRedirect::respond(request(), $destination);
        }

        $page = $pageData['page'];

        if ($page->lang !== app()->getLocale() && ($canonical = $page->publicUrl()) !== null) {
            return $this->redirectToCanonical($canonical);
        }

        $navigation_item = $pageData['navigation_item'];
        $other_lang_page = $pageData['other_lang_page'];
        $ancestors = $pageData['ancestors'];
        $children = $pageData['children'];

        // Outside the page cache above — depends on the current user.
        $this->sharePublicEditLink($page);

        Inertia::share('otherLangURL', $other_lang_page?->publicUrl());

        $this->applyPageHead(
            contentTenant: $page->tenant,
            title: $page->title,
            description: [$page->meta_description, $pageData['seo_description'] ?? ContentHelper::getDescriptionForSeo($page)],
            image: $page->getFeaturedImageUrl(),
            modifiedTime: $page->last_edited_at ?? $page->updated_at,
        );

        $locale = app()->getLocale();
        $breadcrumbs = $this->pageBreadcrumbs($page, $ancestors);

        Head::schema($this->getBreadcrumbSchema($breadcrumbs));

        return Inertia::render('Public/ContentPage', [
            'navigationItemId' => $navigation_item?->id,
            // Server-resolved dynamic blocks (link-list, event-list, the news/calendar
            // bridge) — outside the page cache above, since resolution can be
            // time-relative (`latest`/`upcoming` modes) while that cache is not.
            'resolvedParts' => (object) $this->resolveContentParts($page->content),
            'page' => [
                ...$page->only('id', 'title', 'lang', 'tenant', 'permalink', 'other_lang_id', 'show_table_of_contents', 'show_title', 'show_breadcrumbs', 'highlights', 'meta_description', 'last_edited_at', 'updated_at'),
                'featured_image' => $page->getFeaturedImageUrl(),
                'featured_image_media' => $page->imageData('featured_image'),
                'content' => $page->content,
                // Section listing for this page's direct children (`Page::children()`) —
                // the permalink stays flat, this is presentation only.
                'children' => $children,
                'ancestors' => array_map(fn ($ancestor) => [
                    'id' => $ancestor->id,
                    'title' => $ancestor->title,
                    'permalink' => $ancestor->permalink,
                    'url' => $ancestor->publicUrl() ?? route('page', [
                        'subdomain' => $this->subdomain,
                        'lang' => $locale,
                        'permalink' => $ancestor->permalink,
                    ]),
                ], $ancestors),
            ],
        ]);
    }

    /**
     * The route segment, not `request()->permalink`, which an input field of the same name overrides.
     */
    private function permalink(): string
    {
        return (string) request()->route('permalink');
    }

    private function cachedPageData(): array|false
    {
        $locale = app()->getLocale();
        $cacheKey = "page_content_{$this->tenant->id}_{$locale}_".md5($this->permalink());

        $cache = Cache::tags(['pages', PublicCacheTags::pages($this->tenant->id, $locale)]);
        $cached = $cache->get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $page = Page::query()->where([
            ['permalink', '=', $this->permalink()],
            ['tenant_id', '=', $this->tenant->id],
            ['is_active', '=', true],
        ])->first();

        if ($page === null) {
            return false;
        }

        $page->load(['tenant', 'content', 'otherLanguagePage.tenant']);

        $navigation_item = $this->menuItemFor($page);
        $other_lang_page = $page->publicTranslation();

        $children = $page->children()
            ->where('is_active', true)
            ->get(['id', 'title', 'permalink', 'lang', 'tenant_id', 'meta_description'])
            ->map(function (Page $child) use ($page): array {
                if ($child->tenant_id === $page->tenant_id) {
                    $child->setRelation('tenant', $page->tenant);
                }

                return [
                    'title' => $child->title,
                    'url' => $child->publicUrl(),
                    'meta_description' => $child->meta_description,
                ];
            })
            ->values()
            ->all();

        $ancestors = $page->ancestors();
        foreach ($ancestors as $ancestor) {
            $ancestor->setRelation('tenant', $page->tenant);
        }

        $data = [
            'page' => $page,
            'navigation_item' => $navigation_item,
            'other_lang_page' => $other_lang_page,
            'ancestors' => $ancestors,
            'children' => $children,
            'seo_description' => ContentHelper::getDescriptionForSeo($page),
        ];
        $cache->put($cacheKey, $data, 3600);

        return $data;
    }

    /** The header menu item linking to the page, whatever the menu calls it. */
    private function menuItemFor(Page $page): ?Navigation
    {
        return Navigation::query()
            ->where('lang', $page->lang)
            ->where('is_active', true)
            ->where(function (Builder $query) use ($page): void {
                $query->where('padalinys_id', $page->tenant_id);
                if ($page->tenant->isMain()) {
                    $query->orWhereNull('padalinys_id')->orWhere('padalinys_id', 0);
                }
            })
            ->orderBy('id')
            ->get()
            ->first(fn (Navigation $item): bool => ($item->extra_attributes['location'] ?? 'header') !== 'footer'
                && $this->linksToPage($item->url, $page));
    }

    /** Hosts are compared by subdomain, because stored links keep the production domain everywhere. */
    private function linksToPage(?string $url, Page $page): bool
    {
        $pageUrl = $page->publicUrl();

        if (blank($url) || $pageUrl === null) {
            return false;
        }

        $path = fn (string $value): string => rawurldecode(trim((string) parse_url($value, PHP_URL_PATH), '/'));
        $subdomain = fn (string $value): string => Str::before((string) parse_url($value, PHP_URL_HOST), '.');

        return $path($url) === $path($pageUrl)
            && in_array($subdomain($url), ['', $subdomain($pageUrl)], true);
    }

    /** @param  list<Page>  $ancestors */
    private function pageBreadcrumbs(Page $page, array $ancestors): array
    {
        $locale = app()->getLocale();
        $ownerSubdomain = $this->getSubdomainForTenant($page->tenant);
        $breadcrumbs = [
            [
                'name' => $locale === 'lt' ? 'Pradžia' : 'Home',
                'url' => route('home', ['subdomain' => $ownerSubdomain, 'lang' => $locale]),
            ],
        ];

        foreach ($ancestors as $ancestor) {
            $breadcrumbs[] = [
                'name' => $ancestor->title,
                'url' => $ancestor->publicUrl() ?? route('page', [
                    'subdomain' => $ownerSubdomain,
                    'lang' => $locale,
                    'permalink' => $ancestor->permalink,
                ]),
            ];
        }

        $breadcrumbs[] = [
            'name' => $page->title,
            'url' => route('page', [
                'subdomain' => $ownerSubdomain,
                'lang' => $locale,
                'permalink' => $page->permalink,
            ]),
        ];

        return $breadcrumbs;
    }

    /**
     * `categories` was retired in favor of topics/event types/page hierarchy (taxonomy
     * redesign phase 4). The seven aliases that ever existed are a fixed, known set —
     * this is a permanent redirect table, not a lookup against live data.
     */
    public function categoryRedirect(): RedirectResponse|Response
    {
        $alias = (string) request()->route('alias');
        $locale = (string) (request()->route('lang') ?: app()->getLocale());

        // Categories carried no tenant relation, so — matching
        // NavigationLinkApiController::resolveCategoryUrl()'s previous rationale — every
        // destination resolves against `www` regardless of which subdomain was requested.
        $destination = match ($alias) {
            'red', 'yellow', 'grey' => LocalizedRouteSlugs::route('newsArchive', ['subdomain' => 'www'], $locale),
            'freshmen-camps' => LocalizedRouteSlugs::route('page', ['subdomain' => 'www', 'permalink' => $locale === 'en' ? 'freshmen-camps' : 'pirmakursiu-stovyklos'], $locale),
            'vu-sa-conferences' => LocalizedRouteSlugs::route('calendar.list', ['type' => 'konferencija'], $locale),
            'stipendijos' => LocalizedRouteSlugs::route('topic', ['tag' => 'finansine-parama-stipendijos'], $locale),
            'vu-sa-dokumentai' => LocalizedRouteSlugs::route('documents', [], $locale),
            default => null,
        };

        abort_if($destination === null, 404);

        return CanonicalRedirect::respond(request(), $destination);
    }

    // PKP is now a standard ContentPage using the institution-list content part
    public function pkp(string $lang, string $pkpString)
    {
        $permalink = app()->getLocale() === 'en' ? 'programs-clubs-and-projects' : 'programos-klubai-projektai';
        request()->route()->setParameter('permalink', $permalink);

        return $this->page();
    }
}
