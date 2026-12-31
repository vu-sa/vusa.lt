<?php

use App\Actions\Trash\ResolveRelatedTrash;
use App\Contracts\KeepsHistory;
use App\Http\Controllers\Api\Admin\AcademicCalendarApiController;
use App\Http\Controllers\Api\Admin\ActionWindowApiController;
use App\Http\Controllers\Api\Admin\ActivityLogApiController;
use App\Http\Controllers\Api\Admin\AgendaItemApiController;
use App\Http\Controllers\Api\Admin\AgendaItemNoteApiController;
use App\Http\Controllers\Api\Admin\AnalyticsApiController;
use App\Http\Controllers\Api\Admin\ApprovalApiController;
use App\Http\Controllers\Api\Admin\AtstovavimasApiController;
use App\Http\Controllers\Api\Admin\BannerApiController;
use App\Http\Controllers\Api\Admin\CalendarApiController;
use App\Http\Controllers\Api\Admin\CommandPaletteApiController;
use App\Http\Controllers\Api\Admin\CommentApiController;
use App\Http\Controllers\Api\Admin\CommentPollVoteApiController;
use App\Http\Controllers\Api\Admin\CommentReactionApiController;
use App\Http\Controllers\Api\Admin\ContentEditorApiController;
use App\Http\Controllers\Api\Admin\ContentEditorDraftApiController;
use App\Http\Controllers\Api\Admin\ContentPartPreviewApiController;
use App\Http\Controllers\Api\Admin\DocumentFolderApiController;
use App\Http\Controllers\Api\Admin\DutiableTimelineApiController;
use App\Http\Controllers\Api\Admin\DutyApiController;
use App\Http\Controllers\Api\Admin\DutyCadenceApiController;
use App\Http\Controllers\Api\Admin\DutySearchApiController;
use App\Http\Controllers\Api\Admin\FileApiController;
use App\Http\Controllers\Api\Admin\FormApiController;
use App\Http\Controllers\Api\Admin\ImpersonateApiController;
use App\Http\Controllers\Api\Admin\InstitutionActivityRequestApiController;
use App\Http\Controllers\Api\Admin\InstitutionApiController;
use App\Http\Controllers\Api\Admin\InstitutionSubscriptionApiController;
use App\Http\Controllers\Api\Admin\ListMetricApiController;
use App\Http\Controllers\Api\Admin\MailQueueApiController;
use App\Http\Controllers\Api\Admin\MeetingApiController;
use App\Http\Controllers\Api\Admin\MergeCandidateApiController;
use App\Http\Controllers\Api\Admin\NavigationLinkApiController;
use App\Http\Controllers\Api\Admin\PendingUploadApiController;
use App\Http\Controllers\Api\Admin\PermalinkPreviewApiController;
use App\Http\Controllers\Api\Admin\PersonPhotoApiController;
use App\Http\Controllers\Api\Admin\ProblemApiController;
use App\Http\Controllers\Api\Admin\PushSubscriptionApiController;
use App\Http\Controllers\Api\Admin\RecordAbilitiesApiController;
use App\Http\Controllers\Api\Admin\ReservationApiController;
use App\Http\Controllers\Api\Admin\ReservationMergePreviewApiController;
use App\Http\Controllers\Api\Admin\ResourceApiController;
use App\Http\Controllers\Api\Admin\ResourceAvailabilityApiController;
use App\Http\Controllers\Api\Admin\SearchApiController;
use App\Http\Controllers\Api\Admin\SeasonTreeApiController;
use App\Http\Controllers\Api\Admin\SupportRequestCollectionApiController;
use App\Http\Controllers\Api\Admin\SurveyApiController;
use App\Http\Controllers\Api\Admin\SurveyResultApiController;
use App\Http\Controllers\Api\Admin\SurveyTemplateApiController;
use App\Http\Controllers\Api\Admin\TagApiController;
use App\Http\Controllers\Api\Admin\TaskApiController;
use App\Http\Controllers\Api\Admin\TrashApiController;
use App\Http\Controllers\Api\Admin\TutorialApiController;
use App\Http\Controllers\Api\Admin\UserApiController;
use App\Http\Controllers\Api\Admin\UserAttributionApiController;
use App\Http\Controllers\Api\Admin\UserMergePreviewApiController;
use App\Http\Controllers\Api\Admin\UserPreferencesApiController;
use App\Http\Controllers\Api\Admin\UserSearchApiController;
use App\Http\Controllers\Api\Admin\WeatherApiController;
use App\Http\Controllers\Api\CalendarController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Middleware\KeepFlashForNextPage;
use App\Services\Typesense\TypesenseManager;
use App\Support\TrashCollections;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
| IMPORTANT: All API endpoints should be defined here, not in web.php
| This ensures proper organization and middleware application.
| API routes are automatically prefixed with '/api' and names with 'api.'
|
| Route organization:
| - /api/v1/* - Public API endpoints (no auth required)
| - /api/v1/admin/* - Admin API endpoints (auth required, session-based)
|
| Note: RouteServiceProvider adds 'api.' prefix to all route names automatically.
| So route('api.v1.typesense.config') maps to /api/v1/typesense/config
|
*/

Route::prefix('v1')->name('v1.')->group(function (): void {
    /*
    |--------------------------------------------------------------------------
    | Public API Routes
    |--------------------------------------------------------------------------
    |
    | These endpoints are publicly accessible without authentication.
    | Used by external consumers (tenant pages, widgets, etc.)
    |
    */

    Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::get('documents/recommendations', [DocumentController::class, 'recommendations'])->middleware('throttle:60,1')->name('documents.recommendations');

    // Typesense configuration for frontend search
    Route::get('typesense/config', fn () => response()->json(TypesenseManager::getFrontendConfig()))->name('typesense.config');

    // Tenant-specific public content
    Route::prefix('tenants/{tenant:alias}')->name('tenants.')->group(function (): void {
        Route::get('news', [NewsController::class, 'index'])->name('news.index');
        Route::get('calendar', [CalendarController::class, 'index'])->name('calendar.index');
    });

    /*
    |--------------------------------------------------------------------------
    | Admin API Routes
    |--------------------------------------------------------------------------
    |
    | These endpoints require authentication and are used by the admin
    | interface for dynamic data loading (fetch/useFetch calls).
    |
    | Use these instead of Inertia props when:
    | - Data needs to be refreshed without page reload (polling, real-time)
    | - Data is loaded on-demand (click to load, infinite scroll)
    | - Cross-component data sharing that doesn't fit Inertia props
    |
    | Use Inertia props (lazy/defer) when:
    | - Data is page-bound and benefits from partial reloads
    | - Data should be included in browser history state
    | - Data is loaded on initial page render
    |
    */
    Route::prefix('admin')->name('admin.')->middleware(['web', KeepFlashForNextPage::class, 'auth', 'throttle:admin'])->withoutMiddleware('throttle:api')->group(function (): void {
        Route::get('weather', WeatherApiController::class)->name('weather.show');
        Route::get('season-tree/badges', [SeasonTreeApiController::class, 'badges'])->name('seasonTree.badges');
        Route::middleware('throttle:seasonTree')->group(function (): void {
            Route::put('season-tree/{year}/ornament', [SeasonTreeApiController::class, 'save'])->whereNumber('year')->name('seasonTree.ornament.save');
            Route::patch('season-tree/{year}/ornament/greeting', [SeasonTreeApiController::class, 'greeting'])->whereNumber('year')->name('seasonTree.ornament.greeting');
            Route::post('season-tree/{year}/picture', [SeasonTreeApiController::class, 'picture'])->whereNumber('year')->name('seasonTree.picture.save');
            Route::post('season-tree/ornaments/{treeOrnament}/hide-greeting', [SeasonTreeApiController::class, 'hideGreeting'])->name('seasonTree.ornaments.hideGreeting');
        });
        Route::middleware('throttle:seasonTreeInteractive')->group(function (): void {
            Route::get('season-tree/ornaments/{treeOrnament}/hearts', [SeasonTreeApiController::class, 'hearts'])->name('seasonTree.ornaments.hearts');
            Route::post('season-tree/ornaments/{treeOrnament}/heart', [SeasonTreeApiController::class, 'heart'])->name('seasonTree.ornaments.heart');
            Route::post('season-tree/{year}/doors/{day}', [SeasonTreeApiController::class, 'openDoor'])->whereNumber(['year', 'day'])->name('seasonTree.doors.open');
        });

        // Database-backed collection pages refresh these records without an Inertia visit.
        Route::get('reservations', [ReservationApiController::class, 'index'])->name('reservations.index');
        Route::get('tags/{tag}/usage', [TagApiController::class, 'usage'])->name('tags.usage');
        Route::get('duties', [DutyApiController::class, 'index'])->name('duties.index');
        Route::get('duties/{duty}/member-terms', [DutyApiController::class, 'memberTerms'])->name('duties.memberTerms');
        Route::post('duties', [DutyApiController::class, 'store'])->name('duties.store');
        Route::post('institutions', [InstitutionApiController::class, 'store'])->name('institutions.store');
        Route::get('problems', [ProblemApiController::class, 'index'])->name('problems.index');
        Route::get('forms', [FormApiController::class, 'index'])->name('forms.index');
        Route::post('forms', [FormApiController::class, 'store'])->name('forms.store');
        Route::get('surveys', [SurveyApiController::class, 'index'])->name('surveys.index');
        Route::get('surveys/{survey}/results', [SurveyResultApiController::class, 'index'])->name('surveys.results.index');
        Route::get('surveys/{survey}/results/{position}', [SurveyResultApiController::class, 'show'])->where('position', '[1-9][0-9]{0,8}')->name('surveys.results.show');
        Route::get('surveyTemplates', [SurveyTemplateApiController::class, 'index'])->name('surveyTemplates.index');
        Route::get('surveyTemplates/choices', [SurveyTemplateApiController::class, 'choices'])->name('surveyTemplates.choices');
        Route::get('surveyTemplates/{surveyTemplate}/versions/{version}', [SurveyTemplateApiController::class, 'showVersion'])
            ->scopeBindings()->name('surveyTemplates.versions.show');
        Route::get('banners', [BannerApiController::class, 'index'])->name('banners.index');
        Route::get('calendar', [CalendarApiController::class, 'index'])->name('calendar.index');
        // Unpublished SharePoint files: the documents search index only holds published ones.
        Route::get('documents/folder', [DocumentFolderApiController::class, 'index'])->name('documents.folder');
        Route::delete('documents', [DocumentFolderApiController::class, 'destroy'])->name('documents.destroyRemoved');
        Route::post('documents/status', [DocumentFolderApiController::class, 'updateStatus'])->name('documents.status');
        Route::get('documents/{document}/title', [DocumentFolderApiController::class, 'editTitle'])->name('documents.editTitle');
        Route::patch('documents/{document}/title', [DocumentFolderApiController::class, 'updateTitle'])->name('documents.title');
        Route::post('documents/{document}/refresh', [DocumentFolderApiController::class, 'refresh'])->name('documents.refresh');
        // Trash of the Typesense-backed collections: the index holds no deleted rows.
        Route::get('trash/{collection}', [TrashApiController::class, 'index'])
            ->whereIn('collection', array_keys(TrashApiController::COLLECTIONS))
            ->name('trash.index');
        Route::get('trash/{collection}/abilities', [TrashApiController::class, 'abilities'])
            ->whereIn('collection', array_keys(TrashCollections::MODELS))
            ->name('trash.abilities');
        Route::get('trash/{collection}/related', [TrashApiController::class, 'related'])
            ->whereIn('collection', ResolveRelatedTrash::COLLECTIONS)
            ->name('trash.related');
        Route::get('trash/{collection}/{id}/history', [TrashApiController::class, 'history'])
            ->whereIn('collection', TrashCollections::implementing(KeepsHistory::class))
            ->name('trash.history');

        // Tasks
        Route::get('tasks', [TaskApiController::class, 'index'])->name('tasks.index');
        Route::get('mail-queue', [MailQueueApiController::class, 'index'])->name('mailQueue.index');
        Route::get('support-requests', [SupportRequestCollectionApiController::class, 'index'])->name('supportRequests.index');

        // Push notification device subscriptions
        Route::prefix('push-subscriptions')->name('pushSubscriptions.')->group(function (): void {
            Route::get('/', [PushSubscriptionApiController::class, 'index'])->name('index');
            Route::post('/', [PushSubscriptionApiController::class, 'store'])->name('store');
            Route::delete('/', [PushSubscriptionApiController::class, 'destroy'])->name('destroy');
            Route::delete('{id}', [PushSubscriptionApiController::class, 'destroyById'])->name('destroyById');
            Route::post('test', [PushSubscriptionApiController::class, 'sendTest'])->name('test');
        });

        // Approvals
        Route::get('approvals/history', [ApprovalApiController::class, 'history'])->name('approvals.history');

        // Tenant-scoped page-view statistics (Umami) for the Svetainė dashboard
        Route::get('analytics/overview', [AnalyticsApiController::class, 'overview'])->name('analytics.overview');
        Route::get('analytics/content', [AnalyticsApiController::class, 'content'])->name('analytics.content');
        Route::get('analytics/views', [AnalyticsApiController::class, 'views'])->name('analytics.views');

        // Academic vacation periods (shaded in the meetings Gantt chart)
        Route::get('academic-calendar/vacations', [AcademicCalendarApiController::class, 'vacations'])->name('academicCalendar.vacations');

        // ViSAK tenant timeline, Gantt rows and windowed meetings, and paginated representative activity
        Route::get('visak/statistics/{group}', [AtstovavimasApiController::class, 'statistics'])
            ->whereIn('group', ['coverage', 'meetings', 'records', 'comparison', 'templates'])->name('visak.statistics');
        Route::get('visak/timeline', [AtstovavimasApiController::class, 'timeline'])->name('visak.timeline');
        Route::get('visak/timeline/history', [AtstovavimasApiController::class, 'statusHistory'])->name('visak.timeline.history');
        Route::get('visak/rep-metrics', [AtstovavimasApiController::class, 'repMetrics'])->name('visak.repMetrics');
        Route::get('visak/gantt', [AtstovavimasApiController::class, 'gantt'])->name('visak.gantt');
        Route::get('visak/gantt/members', [AtstovavimasApiController::class, 'ganttMembers'])->name('visak.gantt.members');
        Route::get('visak/meetings', [AtstovavimasApiController::class, 'meetings'])->name('visak.meetings');
        Route::get('atstovavimas/meetings', [AtstovavimasApiController::class, 'representativeMeetings'])->name('atstovavimas.meetings');
        Route::get('atstovavimas/meetings/{meeting}/agenda', [AtstovavimasApiController::class, 'meetingAgenda'])
            ->whereUlid('meeting')->name('atstovavimas.meetings.agenda');
        Route::get('visak/activity-requests', [AtstovavimasApiController::class, 'activityRequests'])->name('visak.activityRequests');

        // Guided action window ("Veiksmų langas") personalised choices
        Route::get('action-window/context', [ActionWindowApiController::class, 'context'])->name('actionWindow.context');
        Route::get('command-palette/personal-records', [CommandPaletteApiController::class, 'personalRecords'])->name('commandPalette.personalRecords');
        Route::get('command-palette/records', [CommandPaletteApiController::class, 'records'])->name('commandPalette.records');
        Route::get('activity-requests/candidates', [InstitutionActivityRequestApiController::class, 'candidates'])->name('activityRequests.candidates');
        Route::get('activity-requests/people', [InstitutionActivityRequestApiController::class, 'people'])->name('activityRequests.people');
        Route::post('activity-requests/preview', [InstitutionActivityRequestApiController::class, 'preview'])->name('activityRequests.preview');
        Route::post('reservations/merge-preview', ReservationMergePreviewApiController::class)->name('reservations.mergePreview');
        Route::get('merge-candidates/{type}', [MergeCandidateApiController::class, 'index'])->name('mergeCandidates.index');

        // Meetings
        Route::get('meetings/recent', [MeetingApiController::class, 'recent'])->name('meetings.recent');
        Route::get('meetings/{meeting}/preview', [MeetingApiController::class, 'preview'])->withTrashed()->name('meetings.preview');
        Route::get('meetings/{meeting}/pending-documents', [MeetingApiController::class, 'pendingDocuments'])->name('meetings.pendingDocuments');
        Route::get('meetings/{meeting}/agenda-items', [MeetingApiController::class, 'agendaItems'])->name('meetings.agendaItems');

        // Institutions
        Route::get('institutions/{institution}/preview', [InstitutionApiController::class, 'preview'])->withTrashed()->name('institutions.preview');
        Route::get('institutions/{institution}/pending-agenda-items', [InstitutionApiController::class, 'pendingAgendaItems'])->name('institutions.pendingAgendaItems');
        Route::get('institutions/{institution}/cadence-starts', [InstitutionApiController::class, 'cadenceStarts'])->name('institutions.cadenceStarts.index');
        Route::get('institutions/{institution}/cadence-followers', [InstitutionApiController::class, 'cadenceFollowers'])->name('institutions.cadenceFollowers.index');
        Route::get('institutions/{institution}/meeting-cadence-suggestion', [InstitutionApiController::class, 'meetingCadenceSuggestion'])->name('institutions.meetingCadenceSuggestion');
        Route::get('institutions/{institution}/agenda-templates', [InstitutionApiController::class, 'agendaTemplates'])->name('institutions.agendaTemplates');
        Route::get('institutions/{institution}/member-terms', [InstitutionApiController::class, 'memberTerms'])->name('institutions.memberTerms');

        Route::get('agenda-items/{agendaItem}/editable', [AgendaItemApiController::class, 'editable'])->name('agendaItems.editable');

        // Agenda item collaborative notes ("Atstovų pastabos")
        Route::get('agenda-items/{agendaItem}/note', [AgendaItemNoteApiController::class, 'show'])->name('agendaItems.note.show');
        Route::put('agenda-items/{agendaItem}/note', [AgendaItemNoteApiController::class, 'update'])->name('agendaItems.note.update');

        // Activity log feed for a subject's whole tree (see App\Support\ActivityRoots).
        // {subjectType} is resolved through the App\Support\Auditables allowlist;
        // read follows the subject's own `view` ability, same as discussions below.
        Route::get('activity-log/{subjectType}/{subjectId}', [ActivityLogApiController::class, 'index'])->name('activityLog.index');

        // Discussions (polymorphic comment threads). Read/write follow the
        // parent's `view` ability. {commentableType} is resolved through the
        // App\Support\Commentables allowlist.
        Route::get('discussions/feed', [CommentApiController::class, 'feed'])->name('comments.feed');
        Route::get('discussions/{commentableType}/{commentableId}', [CommentApiController::class, 'index'])->name('comments.index');
        Route::post('discussions/{commentableType}/{commentableId}/comments', [CommentApiController::class, 'store'])->name('comments.store');
        Route::get('discussions/{commentableType}/{commentableId}/mentionables', [CommentApiController::class, 'mentionables'])->name('comments.mentionables');
        Route::patch('comments/{comment}', [CommentApiController::class, 'update'])->name('comments.update');
        Route::delete('comments/{comment}', [CommentApiController::class, 'destroy'])->name('comments.destroy');
        Route::post('comments/{comment}/resolve', [CommentApiController::class, 'resolve'])->name('comments.resolve');
        Route::delete('comments/{comment}/resolve', [CommentApiController::class, 'unresolve'])->name('comments.unresolve');
        Route::put('comments/{comment}/reactions', [CommentReactionApiController::class, 'toggle'])->name('comments.reactions.toggle');
        Route::put('comments/{comment}/poll/votes', [CommentPollVoteApiController::class, 'toggle'])->name('comments.poll.votes.toggle');

        // Rich content — admin editor preview for unsaved dynamic blocks (link-list,
        // event-list, …), batched so the "preview all" toggle fires one request.
        Route::get('content-editor/{kind}/drafts/{identity}', [ContentEditorDraftApiController::class, 'show'])->name('contentEditor.drafts.show');
        Route::match(['put', 'delete'], 'content-editor/{kind}/drafts/{identity}', [ContentEditorDraftApiController::class, 'update'])->name('contentEditor.drafts.update');
        Route::post('content-editor/{kind}/pairing', [ContentEditorApiController::class, 'pairing'])->name('contentEditor.pairing');
        Route::get('content-editor/{kind}/{record}', [ContentEditorApiController::class, 'show'])->whereNumber('record')->name('contentEditor.show');
        Route::post('content-editor/pages', [ContentEditorApiController::class, 'storePage'])->name('contentEditor.pages.store');
        Route::patch('content-editor/pages/{page}', [ContentEditorApiController::class, 'updatePage'])->name('contentEditor.pages.update');
        Route::post('content-editor/news', [ContentEditorApiController::class, 'storeNews'])->name('contentEditor.news.store');
        Route::patch('content-editor/news/{news}', [ContentEditorApiController::class, 'updateNews'])->name('contentEditor.news.update');

        Route::post('content-parts/preview', ContentPartPreviewApiController::class)
            ->middleware('throttle:60,1')
            ->name('contentParts.preview');

        // Files. A listing fires one thumbnail request per visible image, so these routes
        // carry their own generous limiter instead of the shared `admin` cap.
        Route::middleware('throttle:fileManager')->withoutMiddleware('throttle:admin')->group(function (): void {
            Route::get('files', [FileApiController::class, 'index'])->name('files.index');
            Route::post('files', [FileApiController::class, 'store'])->name('files.store');
            Route::get('files/search', [FileApiController::class, 'search'])->name('files.search');
            Route::get('files/allowed-types', [FileApiController::class, 'allowedTypes'])->name('files.allowedTypes');
            Route::post('files/archive', [FileApiController::class, 'archive'])->middleware('throttle:20,1')->name('files.archive');
            Route::get('files/thumbnail', [FileApiController::class, 'thumbnail'])->name('files.thumbnail');
        });

        // Form images upload before their record is saved; the form's save attaches them.
        Route::post('pending-uploads', [PendingUploadApiController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('pendingUploads.store');

        // Tutorials
        Route::get('tutorials/progress', [TutorialApiController::class, 'progress'])->name('tutorials.progress');
        Route::post('tutorials/complete', [TutorialApiController::class, 'markComplete'])->name('tutorials.complete');
        Route::post('tutorials/reset', [TutorialApiController::class, 'resetTour'])->name('tutorials.reset');
        Route::post('tutorials/reset-all', [TutorialApiController::class, 'resetAll'])->name('tutorials.resetAll');

        // Typesense admin search configuration with scoped API keys
        Route::get('search/config', [SearchApiController::class, 'config'])->name('search.config');
        Route::post('search/refresh-key', [SearchApiController::class, 'refreshKey'])->name('search.refreshKey');

        // Resolves the public URL for a record picked in the navigation link-target
        // selector (page/news/calendar/institution/document), so NavigationForm never
        // has to assemble Ziggy routes from raw record fields itself.
        Route::post('navigation/resolve-url', [NavigationLinkApiController::class, 'resolveUrl'])->name('navigation.resolveUrl');
        Route::post('navigation/describe-url', [NavigationLinkApiController::class, 'describeUrl'])->name('navigation.describeUrl');

        // Institution follow management
        Route::prefix('institutions')->name('institutions.')->group(function (): void {
            Route::get('{institution}/status', [InstitutionApiController::class, 'status'])->name('status');
            Route::post('follows', [InstitutionSubscriptionApiController::class, 'followMany'])->name('follows.store');
            Route::delete('follows', [InstitutionSubscriptionApiController::class, 'unfollowMany'])->name('follows.destroy');
            Route::get('{institution}/subscription-status', [InstitutionSubscriptionApiController::class, 'status'])->name('subscription.status');
            Route::post('{institution}/follow', [InstitutionSubscriptionApiController::class, 'follow'])->name('follow');
            Route::delete('{institution}/follow', [InstitutionSubscriptionApiController::class, 'unfollow'])->name('unfollow');
        });

        // User preferences (sidebar customization, recent pages)
        Route::patch('user-preferences', [UserPreferencesApiController::class, 'updateUIPreferences'])->name('user-preferences.update');
        Route::patch('user-preferences/recent-page', [UserPreferencesApiController::class, 'trackRecentPage'])->name('user-preferences.trackRecentPage');

        // Anonymous daily opens per admin collection and view mode
        Route::post('list-metrics', [ListMetricApiController::class, 'store'])->name('listMetrics.store');

        // The member list's database twin (page 2+ and every filter change of the collection page).
        Route::get('users', [UserApiController::class, 'index'])->name('users.index');
        Route::post('users/merge-preview', UserMergePreviewApiController::class)->name('users.mergePreview');

        Route::get('users/search', [UserSearchApiController::class, 'search'])
            ->middleware('throttle:60,1')
            ->name('users.search');

        // Warns about an existing person before a duplicate account is created. Searches
        // every tenant on purpose, so it is throttled and returns masked emails only.
        Route::get('users/similar', [UserSearchApiController::class, 'similar'])
            ->middleware('throttle:30,1')
            ->name('users.similar');

        Route::get('users/{user}/photos', [PersonPhotoApiController::class, 'index'])->withTrashed()->name('users.photos.index');
        Route::post('users/{user}/photos', [PersonPhotoApiController::class, 'store'])->name('users.photos.store');
        Route::delete('users/{user}/photos/{media}', [PersonPhotoApiController::class, 'destroy'])
            ->whereNumber('media')->name('users.photos.destroy');
        Route::get('users/{user}/photo', [UserApiController::class, 'photo'])->withTrashed()->name('users.photo');

        // Attribution-line suggestions for the person-quote rich-content block —
        // derives "Role, Tenant" labels from a user's current duties.
        Route::get('users/{user}/attributions', [UserAttributionApiController::class, 'index'])->name('users.attributions');

        // Previews the permalink/URL a News/Page create form would end up with for the title
        // as typed, including the `-2` collision suffix — nothing is written.
        Route::get('news/permalink-preview', [PermalinkPreviewApiController::class, 'news'])->name('news.permalinkPreview');
        Route::get('pages/permalink-preview', [PermalinkPreviewApiController::class, 'page'])->name('pages.permalinkPreview');
        Route::get('institutions/alias-preview', [PermalinkPreviewApiController::class, 'institution'])->name('institutions.aliasPreview');

        // Warns about an existing duty before a duplicate is created (typically a
        // gendered twin — see DutyNameNormalizer).
        Route::get('duties/similar', [DutySearchApiController::class, 'similar'])
            ->middleware('throttle:30,1')
            ->name('duties.similar');

        // Term presets for the Priskirti sheet, current and past.
        Route::get('duties/{duty}/cadences', [DutyCadenceApiController::class, 'index'])->name('duties.cadences');

        // Feeds the dutiable timeline editor (read-only; mutations go through
        // routes/admin.php so guardSelfLockout's Inertia flash still works).
        Route::get('dutiable-timeline', [DutiableTimelineApiController::class, 'index'])
            ->name('dutiableTimeline.index');
        Route::post('dutiable-timeline/preview', [DutiableTimelineApiController::class, 'preview'])
            ->name('dutiableTimeline.preview');

        // What the user may do with each visible collection row (search hits carry no abilities)
        Route::get('record-abilities', [RecordAbilitiesApiController::class, 'index'])->name('recordAbilities');

        // Date-range resource availability for the reservation resource picker
        Route::post('resources/availability', [ResourceAvailabilityApiController::class, 'index'])->name('resources.availability');

        // Resource detail preview (reservations + managers) for the admin search pane
        Route::get('resources/{resource}/preview', [ResourceApiController::class, 'preview'])->name('resources.preview');

        // Impersonation (local/staging only, super admins)
        Route::prefix('impersonate')->name('impersonate.')->group(function (): void {
            Route::get('search', [ImpersonateApiController::class, 'search'])->name('search');
            Route::post('start', [ImpersonateApiController::class, 'start'])->name('start');
            Route::post('stop', [ImpersonateApiController::class, 'stop'])->name('stop');
        });
    });
});
