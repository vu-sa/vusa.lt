<?php

namespace App\Http\Controllers\Admin;

use App\Actions\BuildCalendarIndexQuery;
use App\Actions\DuplicateCalendarAction;
use App\Actions\GetPublicMeetingDocuments;
use App\Actions\GetTenantsForUpserts;
use App\Actions\HandleModelMediaUploads;
use App\Actions\Media\SyncImageMedia;
use App\Http\Controllers\AdminController;
use App\Http\Requests\IndexCalendarRequest;
use App\Http\Requests\StoreCalendarRequest;
use App\Http\Requests\UpdateCalendarIndexRequest;
use App\Http\Requests\UpdateCalendarRequest;
use App\Http\Traits\HandlesSoftDeletes;
use App\Http\Traits\HasTanstackTables;
use App\Models\Calendar;
use App\Models\EventType;
use App\Models\PublicUrl;
use App\Models\Tag;
use App\Services\ModelAuthorizer as Authorizer;
use App\Services\PostCreateRedirect;
use App\Services\TanstackTableService;
use App\Support\Archive\ArchiveLock;
use App\Support\LocalizedRouteSlugs;
use App\Support\MeetingTitle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class CalendarController extends AdminController
{
    use HandlesSoftDeletes, HasTanstackTables;

    public function __construct(public Authorizer $authorizer, private TanstackTableService $tableService) {}

    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', Calendar::class)]
    public function index(IndexCalendarRequest $request)
    {
        $calendar = BuildCalendarIndexQuery::execute($request, $this->tableService)
            ->paginate($request->getPerPage());

        return Inertia::render('Admin/Calendar/IndexCalendarEvents', [
            'calendar' => [
                'data' => $calendar->getCollection()->map(fn (Calendar $event): array => $event->toFullArray())->values(),
                'meta' => [
                    'total' => $calendar->total(),
                    'per_page' => $calendar->perPage(),
                    'current_page' => $calendar->currentPage(),
                    'last_page' => $calendar->lastPage(),
                ],
            ],
            'deletedCount' => $this->scopedTrashedCount(Calendar::query(), $request->user(), 'tenant', 'calendars.read.padalinys'),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    #[Authorize('create', Calendar::class)]
    public function create(Request $request)
    {
        return Inertia::render('Admin/Calendar/CreateCalendarEvent', [
            'assignableTenants' => GetTenantsForUpserts::execute($request->user(), 'calendars.create.padalinys', $this->authorizer),
            'eventTypes' => EventType::query()->orderBy('sort_order')->get(),
            'availableTags' => Tag::orderBy('alias')->get()->map->toFullArray(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    #[Authorize('create', Calendar::class)]
    public function store(StoreCalendarRequest $request, SyncImageMedia $syncImage, PostCreateRedirect $redirect)
    {
        $calendar = new Calendar;

        $calendar->fill($request->safe()->except(['images', 'main_image_media', 'tags']));
        $calendar->event_type_id = $request->validated('event_type_id');

        DB::transaction(function () use ($calendar, $request, $syncImage): void {
            $calendar->save();

            $calendar->tags()->sync($request->validated('tags') ?? []);

            $syncImage->fromValidated($calendar, 'main_image', $request->validated(), 'main_image_media', $request->user());
            HandleModelMediaUploads::execute($calendar, $request, [
                'images' => ['collection' => 'images', 'single' => false],
            ]);
        });

        return redirect($redirect->url($request->user(), $calendar, 'calendar.edit', 'update', 'calendar.index'))
            ->with('success', $this->entityMessage('created', 'calendar'));
    }

    /**
     * Display the specified resource.
     * Content objects (Decision O4) have no separate record page; the editor is canonical.
     */
    #[Authorize('view', 'calendar')]
    public function show(Calendar $calendar)
    {
        return redirect()->route('calendar.edit', $calendar);
    }

    /**
     * Show the form for editing the specified resource.
     */
    #[Authorize('view', 'calendar')]
    public function edit(Request $request, Calendar $calendar): Response
    {
        $canUpdate = $request->user()->can('update', $calendar);
        $calendar->loadMissing('tenant:id,type,shortname', 'tags', 'meeting.institutions', 'media');

        return Inertia::render('Admin/Calendar/EditCalendarEvent', [
            'calendar' => [
                ...(clone $calendar)->unsetRelation('meeting')->unsetRelation('tags')->makeHidden(['media', 'main_image_media'])->toFullArray(),
                'main_image_media' => $calendar->imageData('main_image'),
                'images' => $calendar->getMedia('images')->map(
                    fn ($image) => [
                        'id' => $image->id,
                        'name' => $image->name,
                        'url' => $image->original_url,
                        'status' => 'finished',
                    ]
                ),
                'public_urls' => $calendar->publicUrls()->get(['id', 'url', 'locale', 'created_at']),
                // Informational only — still resolves live (Public\CalendarController::redirectLegacy()),
                // never stored, so nothing to delete here.
                'legacy_date_urls' => $this->legacyDateUrls($calendar),
                'tags' => $calendar->tags->pluck('id')->toArray(),
            ],
            'eventTypes' => EventType::query()->orderBy('sort_order')->get(),
            'availableTags' => Tag::orderBy('alias')->get()->map->toFullArray(),
            'assignableTenants' => $canUpdate
                ? GetTenantsForUpserts::execute($request->user(), 'calendars.update.padalinys', $this->authorizer)
                : collect([$calendar->tenant]),
            'canUpdate' => $canUpdate,
            // An event standing for a meeting is not an ordinary event: publishing it is what
            // opens that meeting's agenda to the public, so the form has to say so.
            'meeting' => $this->announcedMeeting($calendar),
        ]);
    }

    /**
     * @return array<string, string|null>
     */
    private function legacyDateUrls(Calendar $calendar): array
    {
        if ($calendar->created_at->gte(Calendar::DATE_URLS_RETIRED_AT)) {
            return ['lt' => null, 'en' => null];
        }

        return collect(['lt', 'en'])->mapWithKeys(function (string $locale) use ($calendar) {
            // useFallbackLocale: false — don't show an "English" legacy URL that's actually
            // just the Lithuanian title, for an event with no English title of its own.
            $title = $calendar->getTranslation('title', $locale, false);

            if (blank($title)) {
                return [$locale => null];
            }

            return [$locale => LocalizedRouteSlugs::route('calendar.event.legacy', [
                'year' => $calendar->date->format('Y'),
                'month' => $calendar->date->format('m'),
                'day' => $calendar->date->format('d'),
                'slug' => Str::slug($title),
            ], $locale)];
        })->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function announcedMeeting(Calendar $calendar): ?array
    {
        $meeting = $calendar->meeting;

        if ($meeting === null) {
            return null;
        }

        $meeting->loadMissing('institutions');

        return [
            'id' => $meeting->id,
            'start_time' => $meeting->start_time,
            'type' => $meeting->type,
            'title_noun' => MeetingTitle::noun($meeting->type, app()->getLocale(), $meeting->meetingKind(), joint: $meeting->is_joint),
            'is_joint' => $meeting->is_joint,
            'trashed' => $meeting->trashed(),
            'agenda_items_count' => $meeting->agendaItems()->count(),
            'documents_count' => count(GetPublicMeetingDocuments::execute($meeting)),
            'institution_name' => $meeting->institutions->pluck('name')->filter()->implode(', ') ?: null,
        ];
    }

    /**
     * Update the specified resource in storage.
     */
    #[Authorize('update', 'calendar')]
    public function update(UpdateCalendarRequest $request, Calendar $calendar, SyncImageMedia $syncImage)
    {
        DB::transaction(function () use ($request, $calendar, $syncImage): void {
            // Exclude file fields from fill. An event announcing a meeting also gives up its
            // timing: the meeting owns it and pushes changes down (Meeting::syncCalendarEventTiming),
            // so accepting a date here would only let the two drift. The form disables the
            // fields; this is what actually enforces it.
            // `tags` isn't a column — fill() would try to write it as one — so it's excluded
            // here and synced through the relation below instead.
            $protected = ['images', 'main_image_media', 'tags', 'keep_old_url'];

            if ($calendar->meeting_id !== null) {
                $protected[] = 'date';
                $protected[] = 'end_date';
            }

            $calendar->fill($request->safe()->except($protected));
            $calendar->event_type_id = $request->validated('event_type_id');
            $calendar->keepsRetiredUrls = $request->boolean('keep_old_url', true);

            // The focal point now travels with main_image_media.
            // Transitional(calendar-focal-point): remove with the main_image_focal_point column.
            if ($request->has('main_image_media')) {
                $calendar->main_image_focal_point = null;
            }

            $calendar->save();

            $calendar->syncAudited('tags', $request->validated('tags') ?? []);

            $syncImage->fromValidated($calendar, 'main_image', $request->validated(), 'main_image_media', $request->user());
            HandleModelMediaUploads::execute($calendar, $request, [
                'images' => ['collection' => 'images', 'single' => false],
            ]);
        });

        return back()->with('success', $this->entityMessage('updated', 'calendar'));
    }

    #[Authorize('update', 'calendar')]
    public function updateIndex(UpdateCalendarIndexRequest $request, Calendar $calendar): RedirectResponse
    {
        $data = $request->validated();

        if (array_key_exists('is_draft', $data)) {
            $calendar->is_draft = $data['is_draft'];
        }

        if (array_key_exists('event_type_id', $data)) {
            $calendar->event_type_id = $data['event_type_id'];
        }

        $calendar->save();

        return back()->with('success', $this->entityMessage('updated', 'calendar'));
    }

    #[Authorize('create', Calendar::class)]
    #[Authorize('view', 'calendar')]
    public function duplicate(Calendar $calendar)
    {
        ArchiveLock::authorize($calendar);

        abort_unless($this->authorizer->scope(auth()->user(), 'calendars.create.padalinys')->allowsTenant($calendar->tenant), 403);

        DuplicateCalendarAction::execute($calendar);

        // Newest first: the copy keeps the original's date, so the default order could bury it.
        return redirect()->route('calendar.index', ['sort' => 'created_at:desc'])
            ->with('success', __('messages.calendar.duplicated'));
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'calendar')]
    public function destroy(Calendar $calendar)
    {
        $calendar->delete();

        return redirect()->route('calendar.index')->with('info', $this->entityMessage('deleted', 'calendar'));
    }

    /**
     * Remove a legacy public URL (an old permalink that still 301-redirects here).
     */
    #[Authorize('update', 'calendar')]
    public function destroyPublicUrl(Calendar $calendar, PublicUrl $publicUrl): RedirectResponse
    {
        $publicUrl->delete();

        return back()->with('info', $this->entityMessage('deleted', 'publicUrl'));
    }

    #[Authorize('update', 'calendar')]
    public function destroyMedia(Calendar $calendar, Media $media)
    {
        HandleModelMediaUploads::deleteMedia($calendar, 'images', $media->id);

        return back()->with('info', __('messages.calendar.image_deleted'));
    }

    #[Authorize('restore', 'calendar')]
    public function restore(Calendar $calendar): RedirectResponse
    {
        return $this->restoreModel($calendar);
    }

    #[Authorize('forceDelete', 'calendar')]
    public function forceDelete(Calendar $calendar): RedirectResponse
    {
        return $this->forceDeleteModel($calendar);
    }
}
