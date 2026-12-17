<?php

namespace App\Http\Controllers;

use App\Actions\GetAliasSubdomainForPublic;
use App\Actions\GetPublicEditLink;
use App\Http\Traits\ResolvesPublicContent;
use App\Models\Banner;
use App\Models\QuickLink;
use App\Models\Tenant;
use App\Services\PublicAssetService;
use App\Services\PublicUrlService;
use App\Support\CanonicalRedirect;
use App\Support\LocalizedRouteSlugs;
use App\Support\PublicCacheTags;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;
use Inertia\Inertia;
use Laravel\Head\Enums\OgType;
use Laravel\Head\Facades\Head;
use Spatie\SchemaOrg\BreadcrumbList;
use Spatie\SchemaOrg\ListItem;
use Spatie\SchemaOrg\Organization;
use Spatie\SchemaOrg\WebSite;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PublicController extends Controller
{
    use ResolvesPublicContent;

    /** Project heuristic for preferring a useful summary over a very short fragment. */
    private const int MIN_DESCRIPTION_LENGTH = 50;

    protected Tenant $tenant;

    protected string $subdomain;

    public function __construct(private readonly PublicAssetService $publicAssets)
    {
        [$alias, $subdomain] = GetAliasSubdomainForPublic::execute();

        $tenant = Tenant::forAlias($alias);

        // An unrecognized Host (e.g. the catch-all {permalink} route matching a request whose
        // domain isn't a known tenant subdomain) must 404, not crash with a TypeError trying to
        // assign null to the non-nullable $tenant property below.
        abort_if($tenant === null, 404, 'Tenant not found');

        $this->tenant = $tenant;

        $this->subdomain = $subdomain;

        $locale = request()->route('lang');
        $locale = is_string($locale) ? $locale : app()->getLocale();

        Inertia::share('publicAssets.logoSrc', $this->publicAssets->logoSrc($this->tenant->alias, $locale));

        // Subdomain and alias won't be different, except when alias = 'vusa', then subdomain = 'www'
        Inertia::share('tenant', $this->tenant->only(['id', 'shortname', 'alias', 'type']) +
            [
                'subdomain' => $subdomain,
                'homeUrl' => route('home', ['subdomain' => $subdomain, 'lang' => $locale]),
            ]
        );

        // Pages that exist for every tenant override this with "same-page" in their Inertia props.
        Inertia::share('tenantSwitchTarget', 'home');

        // Initialize otherLangURL as null by default - controllers can override this
        Inertia::share('otherLangURL', null);

        // Same for the admin edit link — only controllers that show an editable record set it
        Inertia::share('publicEditLink', null);
    }

    protected function getBanners()
    {
        // The tenant's own banners come first, each group in a fresh random order per request.
        [$tenantBanners, $mainBanners] = Cache::tags(['banners'])
            ->remember("banner_groups_{$this->tenant->id}", 3600, fn () => [
                $this->tenant->isMain() ? (new Banner)->newCollection() : $this->tenant->banners()->where('is_active', 1)->with('media')->get(),
                Tenant::main()->banners()->where('is_active', 1)->with('media')->get(),
            ]);

        Inertia::share('tenant.banners', $tenantBanners->shuffle()->merge($mainBanners->shuffle())->values()
            ->map(fn (Banner $banner): array => [...$banner->withoutRelations()->toArray(), 'image_media' => $banner->imageData('image')]));
    }

    protected function getTenantLinks()
    {
        $locale = app()->getLocale();
        $cacheKey = "tenant_links_{$this->tenant->id}_{$locale}";

        $quickLinks = Cache::tags(['quick_links', PublicCacheTags::quickLinks($this->tenant->id, $locale)])
            ->remember($cacheKey, 3600, fn () => QuickLink::query()
                ->where([
                    ['tenant_id', $this->tenant->id],
                    ['lang', $locale],
                ])
                ->orderBy('order')
                ->get(['id', 'link', 'text', 'icon', 'is_important']));

        $hiddenLinks = app(PublicUrlService::class)->hiddenNewsLinks($quickLinks->pluck('link'), $this->subdomain);
        $quickLinks = $quickLinks->reject(fn (QuickLink $link) => isset($hiddenLinks[$link->link]))->values();

        Inertia::share('tenant.links', $quickLinks);
        Inertia::share('publicAssets.icons', fn () => (object) $this->publicAssets->icons(
            $quickLinks->pluck('icon')->filter()->unique()->values()->all()
        ));
    }

    /**
     * Share the current page's URL in the other language, for the language toggle.
     *
     * Routes with a localized segment ("/lt/dokumentai" vs "/en/documents") get the other
     * language's slug filled in by {@see LocalizedRouteSlugs::route()} — `URL::defaults()`
     * always describes the language being rendered, so it cannot serve this.
     *
     * Pages whose content differs per language (news, pages) share their own URL instead.
     */
    protected function shareOtherLangURL($name, ?string $subdomain = null, $calendarId = null, array $extraParameters = [])
    {
        try {
            $otherLangURL = LocalizedRouteSlugs::route($name, array_filter(array_merge([
                'calendar' => $calendarId,
                'subdomain' => $subdomain,
            ], $extraParameters)), $this->getOtherLang());

            Inertia::share('otherLangURL', $otherLangURL);
        } catch (\Exception $exception) {
            // A missing route means the toggle silently disappears, which is how two pages
            // pointing at routes that no longer exist went unnoticed. Report it outside
            // production so it surfaces, and still let LocaleButton hide itself.
            if (! app()->isProduction()) {
                report($exception);
            }

            Inertia::share('otherLangURL', null);
        }
    }

    protected function getOtherLang()
    {
        return app()->getLocale() === 'lt' ? 'en' : 'lt';
    }

    /**
     * Redirect to a canonical URL while preserving the query string (minus `lang`),
     * using `Inertia::location()` for Inertia requests to match `SetLocale::redirectTo()`.
     */
    protected function redirectToCanonical(string $url): RedirectResponse|SymfonyResponse
    {
        return CanonicalRedirect::to(request(), $url);
    }

    /**
     * Share the admin edit link for the record this public page displays. Null for
     * guests and unauthorized users — GetPublicEditLink short-circuits both, so
     * anonymous traffic never reaches policy resolution.
     *
     * Call this outside any Cache::remember() closure: the result depends on the
     * current user and must never be cached.
     */
    protected function sharePublicEditLink(Model $model): void
    {
        Inertia::share('publicEditLink', GetPublicEditLink::execute($model));
    }

    /**
     * Get the subdomain for a tenant.
     *
     * @param  Tenant|null  $tenant  The tenant to get subdomain for (defaults to current tenant)
     */
    protected function getSubdomainForTenant(?Tenant $tenant = null): string
    {
        return ($tenant ?? $this->tenant)->subdomain();
    }

    /**
     * Generate a route URL for a specific tenant's subdomain.
     *
     * Uses Laravel's route() helper to generate proper URLs. Any parameters
     * not matching route parameters will be added as query string.
     *
     * @param  string  $routeName  The route name
     * @param  array  $parameters  Route parameters (extra params become query string)
     * @param  Tenant|null  $tenant  The tenant to use for subdomain (defaults to current tenant)
     */
    protected function tenantRoute(string $routeName, array $parameters = [], ?Tenant $tenant = null): string
    {
        // www-only routes have no {subdomain}; route() would append it as "?subdomain=…".
        if (in_array('subdomain', Route::getRoutes()->getByName($routeName)?->parameterNames() ?? [], true)) {
            $parameters = [...$parameters, 'subdomain' => $this->getSubdomainForTenant($tenant)];
        } else {
            unset($parameters['subdomain']);
        }

        return route($routeName, $parameters);
    }

    /**
     * Generate the canonical URL for the current page on the content owner's subdomain.
     *
     * Only allow-listed query parameters survive, so tracking (`utm_*`, `fbclid`) and filter
     * noise never mint duplicate canonicals; `page=1` is dropped as it equals the bare URL.
     *
     * @param  list<string>  $allowedQuery
     */
    protected function getCanonicalUrl(?Tenant $contentTenant = null, array $allowedQuery = ['page']): string
    {
        $currentRoute = Route::current();
        $routeName = Route::currentRouteName();

        if (! $currentRoute || ! $routeName) {
            return request()->url();
        }

        $query = array_filter(
            Arr::only(request()->query(), $allowedQuery),
            fn ($value, $key) => is_string($value) && $value !== '' && ! ($key === 'page' && (int) $value <= 1),
            ARRAY_FILTER_USE_BOTH,
        );
        ksort($query);

        $parameters = Arr::only($currentRoute->parameters(), $currentRoute->parameterNames());

        return $this->tenantRoute($routeName, [...$parameters, ...$query], $contentTenant);
    }

    /**
     * Regenerate a route URL with a different tenant's subdomain.
     *
     * Takes a route name and parameters (typically from another route generation)
     * and rebuilds with the specified tenant's subdomain.
     *
     * @param  string  $routeName  The route name to generate
     * @param  array  $parameters  Route parameters
     * @param  Tenant|null  $tenant  The tenant to use for subdomain (defaults to current tenant)
     */
    protected function regenerateRouteForTenant(string $routeName, array $parameters, ?Tenant $tenant = null): string
    {
        return $this->tenantRoute($routeName, $parameters, $tenant);
    }

    /**
     * Replace the subdomain in an existing URL with a tenant's subdomain.
     *
     * This is used for normalizing URLs that were already generated (like otherLangURL)
     * to use the content owner's subdomain instead of the accessing subdomain.
     *
     * @param  string  $url  The URL to modify
     * @param  Tenant|null  $tenant  The tenant to use for subdomain (defaults to current tenant)
     */
    protected function replaceSubdomainInUrl(string $url, ?Tenant $tenant = null): string
    {
        $targetSubdomain = $this->getSubdomainForTenant($tenant);

        $uri = Uri::of($url);

        if (! $uri->host()) {
            return $url;
        }

        // Get the base domain from config (e.g., 'vusa.lt' from 'https://www.vusa.lt')
        $baseDomain = Uri::of(config('app.url'))->host() ?? 'vusa.lt';

        // Remove any subdomain prefix from base domain
        if (str_starts_with($baseDomain, 'www.')) {
            $baseDomain = substr($baseDomain, 4);
        }

        // withHost() preserves scheme, port, path, query and fragment
        return (string) $uri->withHost($targetSubdomain.'.'.$baseDomain);
    }

    /**
     * Share pagination SEO metadata for rel=next/prev links.
     *
     * Uses Laravel's route() helper to generate proper paginated URLs
     * with the content owner's subdomain.
     *
     * @param  LengthAwarePaginator  $paginator  The paginator instance
     * @param  Tenant|null  $contentTenant  The tenant that owns the content (for proper canonical URLs)
     */
    protected function sharePaginationSeoMeta(LengthAwarePaginator $paginator, ?Tenant $contentTenant = null): void
    {
        $currentRoute = Route::current();
        $routeName = Route::currentRouteName();

        if (! $currentRoute || ! $routeName) {
            return;
        }

        // Get current route parameters and query params (excluding page)
        $routeParams = $currentRoute->parameters();
        $queryParams = request()->except(['page']);

        if ($paginator->currentPage() > 1) {
            $prevParams = array_merge($routeParams, $queryParams);
            // Only add page param if not going to page 1
            if ($paginator->currentPage() > 2) {
                $prevParams['page'] = $paginator->currentPage() - 1;
            }
            Head::link('prev', $this->tenantRoute($routeName, $prevParams, $contentTenant));
        }

        if ($paginator->currentPage() < $paginator->lastPage()) {
            $nextParams = array_merge($routeParams, $queryParams, [
                'page' => $paginator->currentPage() + 1,
            ]);
            Head::link('next', $this->tenantRoute($routeName, $nextParams, $contentTenant));
        }
    }

    /**
     * An empty titleSuffix suppresses the derived tenant suffix.
     *
     * @param  string|list<string|null>|null  $description  Candidates in order of preference
     */
    protected function applyPageHead(
        ?Tenant $contentTenant = null,
        ?string $title = null,
        ?string $titleSuffix = null,
        string|array|null $description = null,
        ?string $image = null,
        ?string $author = null,
        ?string $robots = null,
        ?CarbonInterface $publishedTime = null,
        ?CarbonInterface $modifiedTime = null,
        ?string $canonicalUrl = null,
    ): void {
        $headTenant = $contentTenant ?? $this->tenant;
        $canonicalUrl ??= $this->getCanonicalUrl(contentTenant: $contentTenant);

        Head::canonical($canonicalUrl);

        if ($title !== null) {
            $suffix = $titleSuffix ?? ' - '.$headTenant->shortname;

            $suffix === '' ? Head::title($title) : Head::title($title, suffix: $suffix);
        }

        Head::description($this->seoDescription($description, $headTenant, $title));

        Head::og(
            type: $publishedTime !== null ? OgType::Article : null,
            url: $canonicalUrl,
            siteName: $headTenant->shortname,
            locale: app()->getLocale() === 'en' ? 'en_US' : 'lt_LT',
        );

        Head::ogImage($this->resolveOgImageUrl($image));

        if ($author !== null) {
            Head::meta('author', $author);
        }

        if ($robots !== null) {
            Head::robots($robots);
        }

        if ($publishedTime !== null) {
            Head::meta('article:published_time', $publishedTime->toIso8601String());
        }

        if ($modifiedTime !== null) {
            Head::meta('article:modified_time', $modifiedTime->toIso8601String());
        }

        $this->shareHreflangAlternates($contentTenant, $canonicalUrl);

        // Schema objects are view data, never Inertia props: Inertia serialises JsonSerializable
        // props into arrays, which strips the ->toScript() the root view calls.
        View::share('SITE_JSONLD_Schemas', $this->getStructuredDataSchemas());
    }

    /** @param  string|list<string|null>|null  $candidates  Plain text or HTML, best first */
    protected function seoDescription(string|array|null $candidates, ?Tenant $tenant = null, ?string $title = null): string
    {
        $tenant ??= $this->tenant;
        $fallback = $title === null
            ? __($tenant->isMain() ? 'seo.default_description' : 'seo.unit_default_description', ['tenant' => $tenant->shortname])
            : __('seo.page_description', ['page' => $title, 'tenant' => $tenant->shortname]);

        foreach ([...(array) $candidates, $fallback] as $candidate) {
            $text = Str::squish(html_entity_decode(strip_tags(str_replace('<', ' <', (string) $candidate)), ENT_QUOTES | ENT_HTML5));

            if (mb_strlen($text) >= self::MIN_DESCRIPTION_LENGTH) {
                break;
            }
        }

        return Str::limit($text, 159, '…', preserveWords: true);
    }

    /**
     * Register hreflang alternate links for bilingual content, using the content owner's subdomain.
     */
    private function shareHreflangAlternates(?Tenant $contentTenant, string $canonicalUrl): void
    {
        $currentLocale = app()->getLocale();
        $otherLocale = $currentLocale === 'lt' ? 'en' : 'lt';

        // Use canonical URL for hreflang (content owner's subdomain)
        $currentUrl = $canonicalUrl;

        $alternates = [$currentLocale => $currentUrl];

        // Note: otherLangURL is already generated via route() with correct subdomain,
        // but we need to regenerate it with the content tenant's subdomain
        $otherLangURL = Inertia::getShared('otherLangURL');
        $normalizedOtherLangUrl = null;

        if ($otherLangURL) {
            // Parse the URL to extract route info and regenerate with content tenant
            // Since otherLangURL was generated via route(), we can use URL replacement
            $normalizedOtherLangUrl = $this->replaceSubdomainInUrl($otherLangURL, $contentTenant);
            $alternates[$otherLocale] = $normalizedOtherLangUrl;
        }

        // x-default to Lithuanian (primary language) - use content owner's subdomain
        $alternates['x-default'] = $currentLocale === 'lt' ? $currentUrl : ($normalizedOtherLangUrl ?? $currentUrl);

        Head::alternates($alternates);
    }

    /**
     * Resolve the Open Graph image URL, falling back to the site default when no image is
     * given or the referenced upload no longer exists in storage.
     */
    private function resolveOgImageUrl(?string $image): string
    {
        $fallback = config('app.url').'/images/photos/vusa.jpg';

        if (empty($image)) {
            return $fallback;
        }

        if (str_starts_with($image, 'http')) {
            return $image;
        }

        // Guards against stale paths left behind by deleted uploads.
        return Storage::exists(str_replace('uploads', 'public', $image)) ? $image : $fallback;
    }

    protected function getStructuredDataSchemas()
    {
        $locale = app()->getLocale();
        $cacheKey = "structured_schemas_{$locale}";

        return Cache::tags(['schemas'])
            ->remember($cacheKey, 86400, function () use ($locale) { // 24 hours TTL
                $baseUrl = config('app.url');

                // Organization schema for VU SA
                $organizationSchema = (new Organization)
                    ->name($locale === 'lt' ? 'Vilniaus universiteto Studentų atstovybė' : 'Vilnius University Students\' Representation')
                    ->alternateName('VU SA')
                    ->url($baseUrl)
                    ->logo($baseUrl.'/images/icons/logos/vusa_color_logo.png')
                    ->description($locale === 'lt'
                        ? 'VU SA - visuomeninė, ne pelno siekianti, nepolitinė, ekspertinė švietimo organizacija, atstovaujanti Vilniaus universiteto studentų interesams.'
                        : 'VU SA - a public, non-profit, non-political, expert educational organization representing the interests of Vilnius University students.'
                    )
                    ->sameAs(array_values(config('vusa.social')));

                return [
                    $organizationSchema,
                ];
            });
    }

    /** Site identity is shared across both language homepages. */
    protected function getWebSiteSchema(Tenant $tenant): WebSite
    {
        return (new WebSite)
            ->name(app()->getLocale() === 'lt' ? $tenant->fullname : $tenant->shortname)
            ->alternateName($tenant->shortname)
            ->url(route('home', ['subdomain' => $tenant->subdomain(), 'lang' => null]));
    }

    /**
     * Generate BreadcrumbList structured data from breadcrumb array.
     *
     * @param  array  $breadcrumbs  Array of ['name' => string, 'url' => string]
     */
    protected function getBreadcrumbSchema(array $breadcrumbs): BreadcrumbList
    {
        $items = [];
        $position = 1;

        foreach ($breadcrumbs as $crumb) {
            $items[] = (new ListItem)
                ->position($position++)
                ->name($crumb['name'])
                ->item($crumb['url']);
        }

        return (new BreadcrumbList)
            ->itemListElement($items);
    }
}
