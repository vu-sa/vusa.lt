<?php

namespace App\Http\Controllers\Public;

use App\Actions\GetPublicMeetingDocuments;
use App\Http\Controllers\PublicController;
use App\Http\Requests\IndexPublicCalendarRequest;
use App\Models\Calendar;
use App\Models\EventType;
use App\Models\Tenant;
use App\Services\AgendaItemPresenter;
use App\Services\Calendar\CalendarEventPresenter;
use App\Services\PublicUrlService;
use App\Support\LocalizedRouteSlugs;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Laravel\Head\Facades\Head;

class CalendarController extends PublicController
{
    public function index(IndexPublicCalendarRequest $request): InertiaResponse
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
            ->published();

        // Filter by locale
        if (app()->getLocale() === 'en') {
            $query->where('is_international', true);
        }

        // Apply common filters from request parameters
        $this->applyFilters($query, $request);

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
            ->through(fn (Calendar $event): array => CalendarEventPresenter::present($event));

        $filterOptions = $this->filterOptions();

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

    public function legacyIndex(string $lang): RedirectResponse
    {
        return redirect(LocalizedRouteSlugs::route('calendar.list', request()->query(), $lang), 301);
    }

    /**
     * Tab switches on the calendar list happen client-side against Typesense, with no
     * Inertia reload — so these options must not be scoped to whichever tab was active at
     * the initial page load, or the filter would stay stuck on that tab's set (e.g. only
     * "VU SA" for "Upcoming") even after switching to "Past" in the browser.
     */
    private function filterOptions(): array
    {
        $locale = app()->getLocale();

        return Cache::tags(['calendar'])->flexible(
            "calendar_filter_options_{$locale}",
            [3600, 86400],
            fn () => $this->queryFilterOptions(),
            lock: ['seconds' => 30],
        );
    }

    /**
     * @return array{eventTypes: array<int, mixed>, tenants: array<int, mixed>}
     */
    private function queryFilterOptions(): array
    {
        $eventTypes = EventType::query()
            ->whereHas('calendarEvents', function ($query): void {
                $query->published();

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
            ->whereHas('calendar', function (Builder $query): void {
                /** @var Builder<Calendar> $query */
                $query->published();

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
    private function applyFilters(Builder $query, IndexPublicCalendarRequest $request): Builder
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

    public function redirectById(string $lang, Calendar $calendar): RedirectResponse
    {
        abort_if($calendar->is_draft, 404);

        return redirect($calendar->publicUrl($lang) ?? route('calendar.list', ['lang' => $lang]), 301);
    }

    public function show(string $lang, string $calendarString, string $year, string $permalink, PublicUrlService $publicUrls): InertiaResponse|RedirectResponse
    {
        $calendar = Calendar::query()
            ->published()
            ->whereYear('date', $year)
            ->where("permalink->{$lang}", $permalink)
            ->first();

        if ($calendar !== null) {
            return $this->renderEvent($calendar);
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

    public function redirectLegacy(string $lang, string $year, string $month, string $day, string $slug, PublicUrlService $publicUrls): RedirectResponse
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
            ->published()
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

        return $events->map(fn (Calendar $event): array => CalendarEventPresenter::present($event))->all();
    }

    private function renderEvent(Calendar $calendar): InertiaResponse
    {
        abort_if($calendar->is_draft, 404);

        $this->getBanners();
        $this->getTenantLinks();
        Inertia::share('otherLangURL', $calendar->publicUrl($this->getOtherLang()));

        $calendar->load(['tenant:id,alias,fullname,shortname', 'eventType', 'media']);

        $this->sharePublicEditLink($calendar);

        $meeting = $this->meetingBehind($calendar);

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

        Head::schema($this->getBreadcrumbSchema($breadcrumbs));
        Head::schema($calendar->toEventSchema());

        return Inertia::render('Public/CalendarEvent', [
            'event' => CalendarEventPresenter::present($calendar),
            'calendar' => $relatedEvents,
            'googleLink' => $calendar->googleLink(),
            'meeting' => $meeting,
        ]);
    }
}
