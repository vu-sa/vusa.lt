<?php

namespace App\Http\Controllers\Public;

use App\Actions\GetPublicMeetingDocuments;
use App\Enums\LocaleEnum;
use App\Helpers\ContentHelper;
use App\Http\Controllers\PublicController;
use App\Http\Requests\IndexPublicCalendarRequest;
use App\Models\Calendar;
use App\Models\Content;
use App\Models\ContentPart;
use App\Models\EventType;
use App\Models\Institution;
use App\Models\Navigation;
use App\Models\News;
use App\Models\Page;
use App\Models\Tenant;
use App\Services\AgendaItemPresenter;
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

        $response = Inertia::render('Public/HomePage', [
            'tenantSwitchTarget' => 'same-page',
            'heading' => $heading,
            'content' => $content,
            'resolvedParts' => (object) $resolvedParts,
        ]);

        $response->withViewData([
            'JSONLD_Schemas' => [$this->getWebSiteSchema($this->tenant)],
        ]);

        return $response;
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
        if (Institution::query()->pkpAlias($this->permalink())->exists()) {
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

        $response = Inertia::render('Public/ContentPage', [
            'navigationItemId' => $navigation_item?->id,
            // Server-resolved dynamic blocks (link-list, event-list, the news/calendar
            // bridge) — outside the page cache above, since resolution can be
            // time-relative (`latest`/`upcoming` modes) while that cache is not.
            'resolvedParts' => (object) $this->resolveContentParts($page->content),
            'page' => [
                ...$page->only('id', 'title', 'lang', 'tenant', 'permalink', 'other_lang_id', 'layout', 'show_table_of_contents', 'show_title', 'show_breadcrumbs', 'highlights', 'meta_description', 'last_edited_at', 'updated_at'),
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

        $response->withViewData([
            'JSONLD_Schemas' => [$this->getBreadcrumbSchema($breadcrumbs)],
        ]);

        return $response;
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

        return Cache::tags(['pages', PublicCacheTags::pages($this->tenant->id, $locale)])
            ->remember($cacheKey, 3600, function () {
                $page = Page::query()->where([
                    ['permalink', '=', $this->permalink()],
                    ['tenant_id', '=', $this->tenant->id],
                    ['is_active', '=', true],
                ])->first();

                // false, not null: the cache treats a stored null as a miss, and page saves
                // flush this entry when the permalink appears.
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

                return [
                    'page' => $page,
                    'navigation_item' => $navigation_item,
                    'other_lang_page' => $other_lang_page,
                    'ancestors' => $ancestors,
                    'children' => $children,
                    'seo_description' => ContentHelper::getDescriptionForSeo($page),
                ];
            });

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

    public function individualStudies()
    {
        $this->getBanners();
        $this->getTenantLinks();
        $this->shareOtherLangURL('individualStudies');

        // Global content - use null for current tenant. This route only exists on the www
        // domain group, so the derived " - VU SA" suffix matches what was hardcoded here.
        $this->applyPageHead(
            contentTenant: null,
            title: __('Individualios studijos'),
            description: app()->getLocale() === 'lt'
                ? 'Nuo 2023 m. Vilniaus universitete kiekvienas naujai įstojęs (-usi) bakalauro ar vientisųjų studijų programos studentas (-ė) turi galimybę dėlioti savo studijas pagal asmeninius interesus, pasinaudodas (-a) individualių studijų galimybe.'
                : 'Since 2023, every newly enrolled bachelor\'s or integrated study programme student at Vilnius University can arrange their studies around personal interests through individual studies.',
        );

        return Inertia::render('Public/IndividualStudies');
    }

    // PKP is now a standard ContentPage using the institution-list content part
    public function pkp(string $lang, string $pkpString)
    {
        $permalink = app()->getLocale() === 'en' ? 'programs-clubs-and-projects' : 'programos-klubai-projektai';
        request()->route()->setParameter('permalink', $permalink);

        return $this->page();
    }

    public function calendarEvent(Calendar $calendar)
    {
        return $this->calendarEventMain('lt', $calendar);
    }

    public function calendarEventList(IndexPublicCalendarRequest $request)
    {
        $this->getBanners();
        $this->getTenantLinks();
        $this->shareOtherLangURL(
            $this->tenant->isMain() ? 'calendar.list' : 'tenant.calendar.list',
            $this->tenant->isMain() ? null : $this->subdomain,
        );

        $perPage = 20; // Number of events per page
        $tab = $request->validated('tab', 'upcoming');

        // Create base query with common filters
        $query = Calendar::query()
            ->with(['eventType', 'media', 'tenant:id,alias,shortname,fullname'])
            ->where('is_draft', false);

        // Filter by locale
        if (app()->getLocale() === 'en') {
            $query->where('is_international', true);
        }

        // Apply common filters from request parameters
        $this->applyCalendarFilters($query, $request);

        // Apply tab-specific filters and ordering
        if ($tab === 'past') {
            $query->past()
                ->orderBy('date', 'desc');
        } else {
            // Default to upcoming
            $query->upcoming()
                ->orderBy('date', 'asc');
        }

        // Execute pagination
        $events = $query->paginate($perPage)
            ->through(fn ($event) => [
                ...$event->toArray(),
                'googleLink' => $event->googleLink(),
                'images' => $event->getMedia('images'),
                'images_media' => $event->imageGallery('images'),
                'public_url' => $event->publicUrl(app()->getLocale()),
            ]);

        $filterOptions = $this->getCalendarFilterOptions();

        $this->applyPageHead(
            contentTenant: $this->tenant,
            title: __('Visų renginių sąrašas'),
            description: __('Vilniaus universiteto Studentų atstovybės ir bendruomenės renginių sąrašas.'),
        );

        // Share pagination SEO metadata for rel=next/prev links
        $this->sharePaginationSeoMeta($events, $this->tenant);

        return Inertia::render('Public/CalendarEventList', [
            'tenantSwitchTarget' => 'same-page',
            'events' => $events,
            'activeTab' => $tab,
            'allEventTypes' => $filterOptions['eventTypes'],
            'allTenants' => $filterOptions['tenants'],
        ]);
    }

    public function calendarListLegacy(string $lang)
    {
        return redirect(LocalizedRouteSlugs::route('calendar.list', request()->query(), $lang), 301);
    }

    /**
     * Tab switches on the calendar list happen client-side against Typesense, with no
     * Inertia reload — so these options must not be scoped to whichever tab was active at
     * the initial page load, or the filter would stay stuck on that tab's set (e.g. only
     * "VU SA" for "Upcoming") even after switching to "Past" in the browser.
     */
    private function getCalendarFilterOptions(): array
    {
        $locale = app()->getLocale();

        return Cache::tags(['calendar'])->remember("calendar_filter_options_{$locale}", 3600,
            fn () => $this->queryCalendarFilterOptions());
    }

    /**
     * @return array{eventTypes: array<int, mixed>, tenants: array<int, mixed>}
     */
    private function queryCalendarFilterOptions(): array
    {
        $eventTypes = EventType::query()
            ->whereHas('calendarEvents', function ($query): void {
                $query->where('is_draft', false);

                if (app()->getLocale() === 'en') {
                    $query->where('is_international', true);
                }
            })
            ->select('id', 'name')
            ->orderBy('sort_order')
            ->get()
            // The index stores the Lithuanian name (Calendar::toSearchableArray), so that is what filters match.
            ->map(fn (EventType $eventType): array => [
                'id' => $eventType->id,
                'name' => $eventType->name,
                'value' => $eventType->getTranslation('name', 'lt'),
            ])
            ->all();

        $tenants = Tenant::query()
            ->whereHas('calendar', function ($query): void {
                $query->where('is_draft', false);

                if (app()->getLocale() === 'en') {
                    $query->where('is_international', true);
                }
            })
            ->select('id', 'shortname')
            ->orderBy('shortname')
            ->get()
            ->toArray();

        return [
            'eventTypes' => $eventTypes,
            'tenants' => $tenants,
        ];
    }

    /**
     * Apply filters to calendar query
     */
    private function applyCalendarFilters(Builder $query, IndexPublicCalendarRequest $request): Builder
    {
        if ($request->validated('type') !== null) {
            $query->where('event_type_id', $request->validated('type'));
        }

        if ($request->validated('tenant') !== null) {
            $query->where('tenant_id', $request->validated('tenant'));
        }

        $search = $request->validated('search');
        if ($search !== null && $search !== '') {
            $query->whereTranslationLike(['title', 'description', 'location'], $search, [app()->getLocale()]);
        }

        return $query;
    }

    public function calendarEventRedirect($lang, Calendar $calendar)
    {
        abort_if($calendar->is_draft, 404);

        return redirect($calendar->publicUrl($lang) ?? route('calendar.list', ['lang' => $lang]), 301);
    }

    public function calendarCanonical(string $lang, string $calendarString, string $year, string $permalink, PublicUrlService $publicUrls)
    {
        $calendar = Calendar::query()
            ->published()
            ->whereYear('date', $year)
            ->where("permalink->{$lang}", $permalink)
            ->first();

        if ($calendar !== null) {
            return $this->calendarEventMain($lang, $calendar);
        }

        // No event currently holds this permalink — it may be one the event has since moved on
        // from, in which case public_urls still has the redirect history.
        $url = route('calendar.show', ['lang' => $lang, 'year' => $year, 'permalink' => $permalink]);
        $publicUrl = $publicUrls->resolve($url);
        $destination = $publicUrl === null ? null : $publicUrls->destinationFor($publicUrl);

        if ($destination === null) {
            abort(404);
        }

        return redirect($destination, 301);
    }

    public function calendarLegacy(string $lang, string $year, string $month, string $day, string $slug, PublicUrlService $publicUrls)
    {
        // Deliberately not backed by a stored row: date + title are still on the row, so this
        // stays resolvable forever without ever writing to public_urls.
        // Zero-padded: SQLite's whereDate() compares against strftime()'s zero-padded output and
        // silently misses "2026-4-5", even though MySQL tolerates it.
        $calendar = Calendar::query()
            ->published()
            ->whereDate('date', sprintf('%04d-%02d-%02d', $year, $month, $day))
            ->get()
            ->first(fn (Calendar $event) => Str::slug($event->getTranslation('title', $lang)) === $slug);

        if ($calendar === null) {
            abort(404);
        }

        return redirect($calendar->publicUrl($lang) ?? route('calendar.list', ['lang' => $lang]), 301);
    }

    /**
     * The meeting this event announces, shaped for the page: agenda, documents and a link back
     * to the meeting record. Null for an ordinary event, or when the event is still a draft.
     *
     * @return array<string, mixed>|null
     */
    private function meetingBehind(Calendar $calendar): ?array
    {
        if ($calendar->is_draft || $calendar->meeting_id === null) {
            return null;
        }

        $meeting = $calendar->meeting;

        if ($meeting === null || $meeting->trashed()) {
            return null;
        }

        $meeting->load([
            'agendaItems' => fn ($query) => $query->orderBy('order')->orderBy('start_time'),
            'agendaItems.votes',
            'institutions.types',
        ]);

        $institution = $meeting->institutions->first();

        return [
            'id' => $meeting->id,
            'start_time' => $meeting->start_time,
            'agenda_items' => $meeting->agendaItems->map(fn ($item): array => AgendaItemPresenter::publicItem($item))->all(),
            'requires_student_perspective' => $meeting->requiresStudentPerspective(),
            'documents' => GetPublicMeetingDocuments::execute($meeting),
            'institution' => $institution?->only(['id', 'name', 'alias']),
            // The event page shows the agenda regardless, but a link to the meeting page/search
            // entry must not point somewhere that 404s — see Meeting::isPubliclyVisible().
            'is_publicly_visible' => $meeting->isPubliclyVisible(),
        ];
    }

    /**
     * The nearest published announcements before/after this one, for the same institution —
     * calendar event to calendar event, not meeting to meeting, so the links stay valid
     * regardless of MeetingSettings.
     *
     * @param  array<string, mixed>  $meeting  The array shaped by meetingBehind().
     * @return array{0: array<string, mixed>|null, 1: array<string, mixed>|null}
     */
    private function siblingMeetingEvents(Calendar $calendar, array $meeting): array
    {
        $institutionId = $meeting['institution']['id'] ?? null;

        if ($institutionId === null) {
            return [null, null];
        }

        $siblingsFor = fn (string $direction) => Calendar::query()
            ->where('is_draft', false)
            ->where('id', '!=', $calendar->id)
            ->whereHas('meeting.institutions', fn ($q) => $q->where('institutions.id', $institutionId))
            ->where('date', $direction === 'previous' ? '<' : '>', $calendar->date)
            ->orderBy('date', $direction === 'previous' ? 'desc' : 'asc')
            ->first(['id', 'title', 'date', 'permalink']);

        $toArray = function (?Calendar $event): ?array {
            if ($event === null) {
                return null;
            }

            return [
                ...$event->only(['id', 'title', 'date']),
                'public_url' => $event->publicUrl(app()->getLocale()),
            ];
        };

        return [$toArray($siblingsFor('previous')), $toArray($siblingsFor('next'))];
    }

    /**
     * The events offered alongside this one: the soonest still to come first, topped up
     * with the most recent past ones when little is coming.
     *
     * @return array<int, array<string, mixed>>
     */
    private function otherEventsAround(Calendar $calendar, int $limit = 4): array
    {
        $base = fn () => Calendar::query()
            ->with(['eventType', 'media', 'tenant:id,alias,shortname,fullname'])
            ->forLocale(app()->getLocale())
            ->where('is_draft', false)
            ->whereKeyNot($calendar->id);

        $upcoming = $base()
            ->upcoming()
            ->orderBy('date')
            ->take($limit)
            ->get();

        $events = $upcoming->count() >= $limit
            ? $upcoming
            : $upcoming->concat(
                $base()
                    ->past()
                    ->orderByDesc('date')
                    ->take($limit - $upcoming->count())
                    ->get()
            );

        return $events->map(fn (Calendar $event) => [
            ...$event->toArray(),
            'images' => $event->getMedia('images'),
            'images_media' => $event->imageGallery('images'),
            'googleLink' => $event->googleLink(),
            'public_url' => $event->publicUrl(app()->getLocale()),
        ])->all();
    }

    public function calendarEventMain($lang, Calendar $calendar)
    {
        abort_if($calendar->is_draft, 404);

        $this->getBanners();
        $this->getTenantLinks();
        Inertia::share('otherLangURL', $calendar->publicUrl($this->getOtherLang()));

        $calendar->load(['tenant:id,alias,fullname,shortname', 'eventType']);

        $this->sharePublicEditLink($calendar);

        $meeting = $this->meetingBehind($calendar);
        [$previousMeetingEvent, $nextMeetingEvent] = $meeting !== null
            ? $this->siblingMeetingEvents($calendar, $meeting)
            : [null, null];

        $this->applyPageHead(
            contentTenant: $calendar->tenant,
            title: $calendar->title,
            description: [
                $calendar->description,
                __('seo.calendar_event_description', ['event' => $calendar->title, 'tenant' => $calendar->tenant->shortname]),
            ],
            image: $calendar->getFirstMediaUrl('images'),
            modifiedTime: $calendar->updated_at,
            canonicalUrl: $calendar->publicUrl(app()->getLocale()),
        );

        $relatedEvents = $this->otherEventsAround($calendar);

        $locale = app()->getLocale();
        $breadcrumbs = [
            [
                'name' => $locale === 'lt' ? 'Pradžia' : 'Home',
                'url' => route('home', ['subdomain' => 'www', 'lang' => $locale]),
            ],
            [
                'name' => $locale === 'lt' ? 'Renginiai' : 'Events',
                'url' => LocalizedRouteSlugs::route('calendar.list', [], $locale),
            ],
            [
                'name' => $calendar->title,
                'url' => $calendar->publicUrl($locale),
            ],
        ];

        $response = Inertia::render('Public/CalendarEvent', [
            'event' => [
                ...$calendar->toArray(),
                'images' => $calendar->getMedia('images'),
                'images_media' => $calendar->imageGallery('images'),
            ],
            'calendar' => $relatedEvents,
            'googleLink' => $calendar->googleLink(),
            'meeting' => $meeting,
            'previousMeetingEvent' => $previousMeetingEvent,
            'nextMeetingEvent' => $nextMeetingEvent,
        ]);

        $response->withViewData([
            'JSONLD_Schemas' => [
                $this->getBreadcrumbSchema($breadcrumbs),
                $calendar->toEventSchema(),
            ],
        ]);

        return $response;
    }
}
