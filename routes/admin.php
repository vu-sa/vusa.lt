<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\Archivable;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\UpdateLastAction;
use App\Support\Media\ImageConversions;
use App\Support\TrashCollections;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
|
| These routes are for the admin interface (/mano/*) and use Inertia.js
| for page rendering. All routes require authentication via the 'auth'
| middleware applied in the RouteServiceProvider.
|
| IMPORTANT: Routes that return JSON for fetch/AJAX calls should be defined
| in routes/api.php under the /api/v1/admin/* prefix. Keep this file for
| Inertia page routes and form submissions only.
|
| See routes/api.php for:
| - /api/v1/admin/tasks/indicator (TasksIndicator component)
| - /api/v1/admin/files (file browser AJAX)
| - /api/v1/admin/tutorials/progress (tutorial state)
|
*/

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('profile', [ProfileController::class, 'userSettings'])->name('profile');
Route::get('profile/activity-requests', [ProfileController::class, 'activityRequests'])->name('profile.activityRequests');
Route::get('profile/roles', [ProfileController::class, 'roles'])->name('profile.roles');
Route::get('profile/notifications', [ProfileController::class, 'notificationSettings'])->name('profile.notifications');
Route::get('profile/appearance', [ProfileController::class, 'appearance'])->name('profile.appearance');
Route::inertia('administration', 'Admin/ShowAdministration')->name('administration');
Route::get('dashboard/atstovavimas', [AtstovavimasDashboardController::class, 'atstovavimas'])->name('dashboard.atstovavimas');
Route::get('dashboard/atstovavimas/padaliniai', [AtstovavimasDashboardController::class, 'padaliniai'])->name('dashboard.atstovavimas.padaliniai');
Route::get('dashboard/atstovavimas/statistika', [AtstovavimasDashboardController::class, 'statistika'])->name('dashboard.atstovavimas.statistika');
Route::get('dashboard/atstovavimas/statistika/export', [AtstovavimasDashboardController::class, 'statistikaExport'])->name('dashboard.atstovavimas.statistika.export');
// Older navigation payloads can still reference this route name.
Route::get('dashboard/atstovavimas/atstovai', fn () => redirect()->route('dashboard.atstovavimas.padaliniai', status: 301))->name('representatives.index');
Route::get('dashboard/atstovavimas/atstovai/{user}', [RepresentativesController::class, 'show'])->name('representatives.show');
Route::get('dashboard/svetaine', [SvetaineDashboardController::class, 'svetaine'])->name('dashboard.svetaine');
Route::get('dashboard/reservations', [ReservationsDashboardController::class, 'reservations'])->name('dashboard.reservations');
Route::get('dashboard/organizacija', [OrganizacijaDashboardController::class, 'index'])->name('dashboard.organizacija');
Route::get('dashboard/sistema', [SistemaDashboardController::class, 'index'])->name('dashboard.sistema');

Route::patch('profile', [ProfileController::class, 'updateUserSettings'])->name('profile.update');
Route::patch('profile/photos/{photo}', [ProfileController::class, 'updatePhotoPlaces'])->whereNumber('photo')->name('profile.photos.update');
Route::patch('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.updatePassword');
Route::patch('profile/notification-preferences', [ProfileController::class, 'updateNotificationPreferences'])->name('profile.updateNotificationPreferences');
Route::delete('profile/notification-preferences', [ProfileController::class, 'resetNotificationPreferences'])->name('profile.resetNotificationPreferences');
Route::patch('profile/notification-preferences/mute', [ProfileController::class, 'muteNotifications'])->name('profile.muteNotifications');
Route::post('profile/notification-preferences/test-email', [ProfileController::class, 'sendTestNotificationEmail'])->name('profile.sendTestNotificationEmail');
Route::get('tasks', [TaskController::class, 'index'])->name('tasks.index');
Route::get('institutionGraph', [DashboardController::class, 'institutionGraph'])->name('institutionGraph');

// System Status
Route::get('system-status', [SystemStatusController::class, 'index'])->name('systemStatus');
Route::post('system-status/maintenance', [SystemStatusController::class, 'runMaintenance'])
    ->middleware('throttle:10,1')
    ->name('systemStatus.maintenance');

// Rep outcome metrics (U25)

// Mail queue — the pending notification digests behind the system status card
Route::get('mail-queue', [MailQueueController::class, 'index'])->name('mailQueue');
Route::get('mail-previews', [MailPreviewController::class, 'index'])
    ->name('mailPreviews.index')
    ->withoutMiddleware(UpdateLastAction::class);
Route::get('mail-previews/{preview}/render', [MailPreviewController::class, 'render'])
    ->name('mailPreviews.render')
    ->withoutMiddleware([UpdateLastAction::class, HandleInertiaRequests::class]);
Route::get('mail-queue/users/{user}/preview', [MailQueueController::class, 'previewForUser'])
    ->name('mailQueue.previewForUser')
    ->withoutMiddleware([UpdateLastAction::class, HandleInertiaRequests::class]);
Route::delete('mail-queue', [MailQueueController::class, 'destroyAll'])->name('mailQueue.destroyAll');
Route::delete('mail-queue/users/{user}', [MailQueueController::class, 'destroyForUser'])->name('mailQueue.destroyForUser');
Route::delete('mail-queue/{mailQueueItem}', [MailQueueController::class, 'destroy'])->name('mailQueue.destroy');

// Restore and permanent-delete routes
Route::softDeletes('banners', BannerController::class);
Route::softDeletes('calendar', CalendarController::class);
Route::softDeletes('duties', DutyController::class);
Route::softDeletes('dutyTypes', DutyTypeController::class, 'type');
Route::softDeletes('eventTypes', EventTypeController::class);
Route::softDeletes('forms', FormController::class);
Route::softDeletes('institutions', InstitutionController::class);
Route::softDeletes('institutionTypes', InstitutionTypeController::class, 'type');
Route::softDeletes('meetings', MeetingController::class);
Route::softDeletes('navigation', NavigationController::class);
Route::softDeletes('news', NewsController::class);
Route::softDeletes('pages', PageController::class);
Route::softDeletes('problems', ProblemController::class);
Route::softDeletes('quickLinks', QuickLinkController::class);
Route::softDeletes('resources', ResourceController::class);
Route::softDeletes('studyPrograms', StudyProgramController::class);
Route::softDeletes('studySets', StudySetController::class);
Route::softDeletes('surveys', SurveyController::class);
Route::softDeletes('surveyTemplates', SurveyTemplateController::class);
Route::softDeletes('tags', TagController::class);
Route::softDeletes('users', UserController::class);
Route::patch('trash/{collection}', [TrashController::class, 'bulkRestore'])
    ->whereIn('collection', array_keys(TrashCollections::MODELS))
    ->name('trash.bulkRestore');
Route::post('trash/{collection}/archive', [TrashController::class, 'bulkArchive'])
    ->whereIn('collection', TrashCollections::implementing(Archivable::class))
    ->name('trash.bulkArchive');
Route::delete('trash/{collection}', [TrashController::class, 'bulkForceDelete'])
    ->whereIn('collection', array_keys(TrashCollections::MODELS))
    ->name('trash.bulkForceDelete');

Route::scopeBindings()->group(function (): void {
    Route::delete('institutions/{institution}/public-urls/{publicUrl}', [InstitutionController::class, 'destroyPublicUrl'])->name('institutions.publicUrls.destroy');
    Route::delete('news/{news}/public-urls/{publicUrl}', [NewsController::class, 'destroyPublicUrl'])->name('news.publicUrls.destroy');
    Route::delete('pages/{page}/public-urls/{publicUrl}', [PageController::class, 'destroyPublicUrl'])->name('pages.publicUrls.destroy');
    Route::delete('calendar/{calendar}/public-urls/{publicUrl}', [CalendarController::class, 'destroyPublicUrl'])->name('calendar.publicUrls.destroy');
    Route::delete('meetings/{meeting}/documents/{document}', [MeetingDocumentController::class, 'destroy'])->name('meetings.documents.destroy');
    Route::post('calendar/{calendar}/media/{media}', [CalendarController::class, 'destroyMedia'])->name('calendar.destroyMedia');
});

Route::patch('news/bulk-status', [NewsController::class, 'bulkUpdateStatus'])->name('news.bulkStatus');
Route::delete('news/bulk-delete', [NewsController::class, 'bulkDestroy'])->name('news.bulkDestroy');
Route::post('news/{news}/duplicate', [NewsController::class, 'duplicate'])->name('news.duplicate');
Route::patch('pages/bulk-status', [PageController::class, 'bulkUpdateStatus'])->name('pages.bulkStatus');
Route::delete('pages/bulk-delete', [PageController::class, 'bulkDestroy'])->name('pages.bulkDestroy');
Route::post('meetings/{meeting}/institutions', [MeetingController::class, 'attachInstitution'])->name('meetings.institutions.attach');
Route::delete('meetings/{meeting}/institutions/{institution}', [MeetingController::class, 'detachInstitution'])->name('meetings.institutions.detach');
Route::post('meetings/{meeting}/calendar-event', [MeetingCalendarController::class, 'store'])->name('meetings.calendarEvent.store');
Route::delete('meetings/{meeting}/calendar-event', [MeetingCalendarController::class, 'destroy'])->name('meetings.calendarEvent.destroy');
Route::post('meetings/{meeting}/documents', [MeetingDocumentController::class, 'store'])->name('meetings.documents.store');
Route::post('meetings/{meeting}/documents/sharepoint', [MeetingDocumentController::class, 'storeFromSharepoint'])->name('meetings.documents.storeFromSharepoint');

// Resources with Precognition (live validation)
Route::resource('pages', PageController::class)->except(['show'])
    ->middleware(HandlePrecognitiveRequests::class);
Route::resource('news', NewsController::class)->except(['show'])
    ->middleware(HandlePrecognitiveRequests::class);
Route::resource('tags', TagController::class)->except(['show']);
/** @deprecated Merge records from the tags list instead. */
Route::get('tags/merge', fn () => to_route('tags.index')->with('info', __('shell.merge.redirect')))->name('tags.merge');
Route::post('tags/merge', [TagController::class, 'processMergeTags'])->name('tags.processMerge');

Route::post('quickLinks/update-order', [QuickLinkController::class, 'updateOrder'])->name('quickLinks.update-order');
Route::resource('quickLinks', QuickLinkController::class)->except(['show']);
Route::patch('quickLinks/{quickLink}/status', [QuickLinkController::class, 'updateStatus'])->name('quickLinks.updateStatus');
Route::resource('banners', BannerController::class)->except(['show']);
Route::patch('banners/{banner}/status', [BannerController::class, 'updateStatus'])->name('banners.updateStatus');
Route::resource('navigation', NavigationController::class)->except(['show']);
Route::post('navigation/updateOrder', [NavigationController::class, 'updateOrder'])->name('navigation.updateOrder');

/** @deprecated Merge records from the users list instead. */
Route::get('users/merge', fn () => to_route('users.index')->with('info', __('shell.merge.redirect')))->name('users.merge');
Route::post('users/merge', [UserController::class, 'mergeUsers'])->name('users.mergeUsers');
Route::resource('users', UserController::class)
    ->middleware(HandlePrecognitiveRequests::class);

Route::put('users/{user}/super-admin', [UserController::class, 'updateSuperAdmin'])->name('users.superAdmin.update');
Route::post('users/{user}/generate-password', [UserController::class, 'generatePassword'])->name('users.generatePassword');
Route::delete('users/{user}/delete-password', [UserController::class, 'deletePassword'])->name('users.deletePassword');

Route::get('notifications', [UserNotificationsController::class, 'index'])->name('notifications.index');
Route::post('notification/{id}/markAsRead', [UserNotificationsController::class, 'markAsRead'])->name('notifications.markAsRead');
Route::post('notification/mark-all-as-read', [UserNotificationsController::class, 'markAllAsRead'])->name('notifications.mark-as-read.all');
Route::delete('notification/{id}', [UserNotificationsController::class, 'destroy'])->name('notifications.destroy');
Route::delete('notifications', [UserNotificationsController::class, 'destroyAll'])->name('notifications.destroy-all');

Route::post('eventTypes/reorder', [EventTypeController::class, 'reorder'])->name('eventTypes.reorder');
Route::resource('eventTypes', EventTypeController::class)->only(['index', 'store', 'update', 'destroy']);

// Surveys: drafted and approved here, delivered by LimeSurvey.
Route::resource('surveys', SurveyController::class);
Route::put('surveys/{survey}/questions', [SurveyController::class, 'syncQuestions'])->name('surveys.syncQuestions');
Route::post('surveys/{survey}/request-approval', [SurveyController::class, 'requestApproval'])->name('surveys.requestApproval');
Route::post('surveys/{survey}/resync', [SurveyController::class, 'resync'])->name('surveys.resync');
Route::resource('surveyTemplates', SurveyTemplateController::class)->except(['edit']);
Route::put('surveyTemplates/{surveyTemplate}/content', [SurveyTemplateController::class, 'content'])->name('surveyTemplates.content');
Route::post('surveyTemplates/{surveyTemplate}/publish', [SurveyTemplateController::class, 'publish'])->name('surveyTemplates.publish');
Route::resource('calendar', CalendarController::class)
    ->names(['show' => 'calendar.view'])
    ->middleware(HandlePrecognitiveRequests::class);
Route::patch('calendar/{calendar}/index', [CalendarController::class, 'updateIndex'])->name('calendar.updateIndex');
Route::post('calendar/{calendar}/duplicate', [CalendarController::class, 'duplicate'])->name('calendar.duplicate');
Route::resource('agendaItems', AgendaItemController::class)->except(['create']);
Route::post('agendaItems/reorder', [AgendaItemController::class, 'reorder'])->name('agendaItems.reorder');
Route::post('agendaItems/{agendaItem}/confirmation', [AgendaItemConfirmationController::class, 'store'])->name('agendaItems.confirmation.store');
Route::get('agendaItemHandoffs/{agendaItemHandoff}', [AgendaItemHandoffController::class, 'show'])->name('agendaItemHandoffs.show');
Route::delete('agendaItems/{agendaItem}/confirmation', [AgendaItemConfirmationController::class, 'destroy'])->name('agendaItems.confirmation.destroy');
Route::post('meetings/{meeting}/agenda-confirmation', [AgendaItemConfirmationController::class, 'storeForMeeting'])->name('meetings.agendaConfirmation.store');
Route::post('agendaItems/{agendaItem}/problems', [AgendaItemProblemController::class, 'store'])->name('agendaItems.problems.store');
Route::delete('agendaItems/{agendaItem}/problems/{problem}', [AgendaItemProblemController::class, 'destroy'])->name('agendaItems.problems.destroy');
Route::resource('votes', VoteController::class)->except(['index', 'create', 'show', 'edit']);
Route::post('votes/{vote}/set-main', [VoteController::class, 'setMain'])->name('votes.setMain');
Route::resource('meetings', MeetingController::class)->except(['create']);

// Faceted search pages (uses scoped Typesense API keys for authorization)
Route::prefix('search')->name('search.')->group(function (): void {
    Route::get('/', [SearchController::class, 'index'])->name('index');
    Route::get('meetings', [SearchController::class, 'meetings'])->name('meetings');
    Route::get('agenda-items', [SearchController::class, 'agendaItems'])->name('agendaItems');
    Route::get('institutions', [SearchController::class, 'institutions'])->name('institutions');
    Route::get('resources', [SearchController::class, 'resources'])->name('resources');
});

// Check-in actions for institutions
Route::post('institutions/{institution}/check-ins', [InstitutionCheckInController::class, 'store'])->name('institutions.check-ins.store');
Route::delete('institutions/{institution}/check-ins/active', [InstitutionCheckInController::class, 'destroyActive'])->name('institutions.check-ins.destroyActive');
Route::post('institutions/activity-requests', [InstitutionActivityRequestController::class, 'store'])
    ->middleware('throttle:50,60')
    ->name('institutions.activity-requests.store');

// One idempotent roster replacement per term; authorized by InstitutionPolicy::update (O22).
Route::scopeBindings()->group(function (): void {
    Route::post('institutions/{institution}/cadence-starts', [InstitutionCadenceStartController::class, 'store'])->name('institutions.cadenceStarts.store');
    Route::patch('institutions/{institution}/cadence-starts/{cadenceStart}', [InstitutionCadenceStartController::class, 'update'])->name('institutions.cadenceStarts.update');
    Route::delete('institutions/{institution}/cadence-starts/{cadenceStart}', [InstitutionCadenceStartController::class, 'destroy'])->name('institutions.cadenceStarts.destroy');
});
Route::put('institutions/{institution}/cadence-followers', [InstitutionCadenceFollowerController::class, 'update'])->name('institutions.cadenceFollowers.update');
Route::put('institutions/{institution}/secretaries', [InstitutionSecretaryController::class, 'update'])->name('institutions.secretaries.update');

Route::resource('resources', ResourceController::class);
Route::patch('resources/{resource}/archive', [ResourceController::class, 'archive'])->name('resources.archive');
Route::patch('resources/{resource}/unarchive', [ResourceController::class, 'unarchive'])->name('resources.unarchive');
Route::resource('resourceCategories', ResourceCategoryController::class)->only(['index', 'store', 'update', 'destroy']);

Route::put('reservations/{reservation}/add-users', [ReservationController::class, 'addUsers'])->name('reservations.add-users');

// The acting user's reservation cart; no draft id in the URL — it is always their own.
Route::put('reservationCart', [ReservationCartController::class, 'update'])->name('reservationCart.update');
Route::delete('reservationCart', [ReservationCartController::class, 'destroy'])->name('reservationCart.destroy');
Route::post('reservationCart/items', [ReservationCartController::class, 'storeItem'])->name('reservationCart.items.store');
Route::patch('reservationCart/items/{resource}', [ReservationCartController::class, 'updateItem'])->name('reservationCart.items.update');
Route::delete('reservationCart/items/{resource}', [ReservationCartController::class, 'destroyItem'])->name('reservationCart.items.destroy')->withTrashed();
Route::post('reservations/merge', [ReservationController::class, 'mergeReservations'])->name('reservations.mergeReservations');
Route::resource('reservations', ReservationController::class)->except(['edit', 'update'])
    ->missing(fn (Request $request) => $request->routeIs('reservations.show')
        ? app(ReservationController::class)->redirectMerged((string) $request->route('reservation'))
        : abort(404));
Route::resource('reservationResources', ReservationResourceController::class)->except(['index', 'create', 'edit']);

Route::get('my-support-requests', [MySupportRequestController::class, 'index'])->name('mySupportRequests.index');
Route::get('my-support-requests/create', [MySupportRequestController::class, 'create'])->name('mySupportRequests.create');
Route::post('my-support-requests', [MySupportRequestController::class, 'store'])->name('mySupportRequests.store');

Route::get('comments/{comment}/images/{media}/{conversion?}', [CommentImageController::class, 'show'])
    ->whereNumber('media')->whereIn('conversion', ['original', ...array_keys(ImageConversions::WIDTHS)])
    ->name('comments.image');
Route::get('support-requests/{supportRequest}/evidence/{media}/{conversion?}', [SupportRequestController::class, 'evidence'])
    ->whereNumber('media')->whereIn('conversion', ['original', 'thumb', 'large'])
    ->name('supportRequests.evidence')->withTrashed();
Route::patch('support-requests/{supportRequest}/status', [SupportRequestController::class, 'updateStatus'])->name('supportRequests.status.update');
Route::patch('support-requests/{supportRequest}/assign', [SupportRequestController::class, 'assign'])->name('supportRequests.assign');
Route::put('support-requests/{supportRequest}/involved-users', [SupportRequestController::class, 'syncInvolvedUsers'])->name('supportRequests.involvedUsers.sync');
Route::post('support-requests/{supportRequest}/restore', [SupportRequestController::class, 'restore'])->name('supportRequests.restore')->withTrashed();
Route::resource('support-requests', SupportRequestController::class)
    ->names('supportRequests')
    ->except(['create', 'store']);

// Approval routes
Route::post('approvals', [ApprovalController::class, 'store'])->name('approvals.store');
Route::post('approvals/bulk', [ApprovalController::class, 'bulkStore'])->name('approvals.bulkStore');
Route::post('approvals/resolve', [ApprovalController::class, 'resolve'])->name('approvals.resolve');
Route::post('approvals/backtrack', [ApprovalController::class, 'backtrack'])->name('approvals.backtrack');

// File management routes
// GET endpoints moved to API: route('api.v1.admin.files.index'), route('api.v1.admin.files.allowedTypes')
Route::post('files/createDirectory', [FilesController::class, 'createDirectory'])->name('files.createDirectory');
Route::delete('files/deleteDirectory', [FilesController::class, 'deleteDirectory'])->name('files.deleteDirectory');
Route::delete('files/delete', [FilesController::class, 'delete'])->name('files.delete');
Route::delete('files/bulk-delete', [FilesController::class, 'bulkDelete'])->name('files.bulkDelete');
Route::post('files/rename', [FileOrganizationController::class, 'rename'])->name('files.rename');
Route::post('files/move', [FileOrganizationController::class, 'move'])->name('files.move');
Route::post('files/scan-usage', [FileUsageController::class, 'scanFileUsage'])->name('files.scanUsage');
Route::post('files/scan-usage-bulk', [FileUsageController::class, 'scanFilesUsage'])->name('files.scanUsageBulk');
Route::get('files', [FilesController::class, 'index'])->name('files.index');
Route::post('files/compress', [FilesController::class, 'compressImage'])->name('files.compress');

// No destroy: SharePoint is the source, a deleted record would be rediscovered as a new one. Hide instead.
Route::resource('documents', DocumentController::class)->only('index', 'show', 'edit');
Route::get('documents/{document}/thumbnail', [DocumentController::class, 'thumbnail'])->name('documents.thumbnail');
Route::post('documents/{document}/refresh', [DocumentController::class, 'refresh'])->name('documents.refresh');
Route::post('documents/status', [DocumentController::class, 'updateStatus'])->name('documents.status');
Route::post('documents/discover', [DocumentController::class, 'discover'])->name('documents.discover');
Route::post('documents/pick', [DocumentController::class, 'pick'])->name('documents.pick');

/** @deprecated Merge records from the duties list instead. */
Route::get('duties/merge', fn () => to_route('duties.index')->with('info', __('shell.merge.redirect')))->name('duties.merge');
Route::post('duties/merge', [DutyController::class, 'mergeDuties'])->name('duties.mergeDuties');
Route::get('duties/{duty}/ex-officio-review', [DutyExOfficioReviewController::class, 'preview'])->name('duties.exOfficioReview.preview');
Route::post('duties/{duty}/ex-officio-review', [DutyExOfficioReviewController::class, 'apply'])->name('duties.exOfficioReview.apply');
Route::patch('duties/{duty}/archive', [DutyController::class, 'archive'])->name('duties.archive');
Route::patch('duties/{duty}/unarchive', [DutyController::class, 'unarchive'])->name('duties.unarchive');
Route::resource('duties', DutyController::class);
Route::get('duties-update-users', [DutyController::class, 'updateUsersWizard'])->name('duties.updateUsersWizard');
Route::post('duties/{duty}/batch-update-users', [DutyController::class, 'batchUpdateUsers'])->name('duties.batchUpdateUsers');
Route::post('duties/{duty}/responsibilities', [DutyResponsibilityController::class, 'store'])->name('duties.responsibilities.store');
Route::post('duties/{duty}/responsibilities/exemption', [DutyResponsibilityController::class, 'exempt'])->name('duties.responsibilities.exempt');
Route::delete('duties/{duty}/responsibilities/exemption', [DutyResponsibilityController::class, 'unexempt'])->name('duties.responsibilities.unexempt');
Route::delete('duties/{duty}/responsibilities/{grant}', [DutyResponsibilityController::class, 'destroy'])->name('duties.responsibilities.destroy');
Route::post('duties/{duty}/split-history', [DutySuccessionController::class, 'splitHistory'])->name('duties.splitHistory');
Route::post('duties/{duty}/predecessors', [DutySuccessionController::class, 'store'])->name('duties.predecessors.store');
Route::delete('duties/{duty}/predecessors/{succession}', [DutySuccessionController::class, 'destroy'])->name('duties.predecessors.destroy');
Route::post('duties/{duty}/predecessors/{succession}/fold-rename', [DutySuccessionController::class, 'foldRename'])->name('duties.predecessors.foldRename');
// Dutiables (occupancies) created and managed through the unified Priskirti flow (Decision O21).
// Declared before the resource so /dutiables/timeline can never be read as /dutiables/{dutiable}.
Route::get('dutiables/timeline', [DutiableTimelineController::class, 'index'])->name('dutiables.timeline');
Route::post('dutiables/timeline/apply', [DutiableTimelineController::class, 'apply'])->name('dutiables.timeline.apply');
Route::post('dutiables/timeline/merge-preview', [DutiableTimelineController::class, 'previewMerge'])->name('dutiables.timeline.mergePreview');
Route::post('dutiables/timeline/merge', [DutiableTimelineController::class, 'merge'])->name('dutiables.timeline.merge');
Route::post('dutiables/{dutiable}/review-ex-officio', [DutiableTimelineController::class, 'reviewExOfficio'])->name('dutiables.reviewExOfficio');
Route::resource('dutiables', DutiableController::class)->only(['store', 'edit', 'update', 'destroy'])
    ->middleware(HandlePrecognitiveRequests::class);
/** @deprecated Merge records from the study-program list instead. */
Route::get('studyPrograms/merge', fn () => to_route('studyPrograms.index')->with('info', __('shell.merge.redirect')))->name('studyPrograms.merge');
Route::post('studyPrograms/merge', [StudyProgramController::class, 'mergeStudyPrograms'])->name('studyPrograms.mergeStudyPrograms');
Route::get('studyPrograms/import', [StudyProgramImportController::class, 'show'])->name('studyPrograms.import.show');
Route::post('studyPrograms/import/preview', [StudyProgramImportController::class, 'preview'])->name('studyPrograms.import.preview');
Route::post('studyPrograms/import/apply', [StudyProgramImportController::class, 'apply'])->name('studyPrograms.import.apply');
Route::delete('studyPrograms/import', [StudyProgramImportController::class, 'discard'])->name('studyPrograms.import.discard');
Route::resource('studyPrograms', StudyProgramController::class)->except(['show'])
    ->middleware(HandlePrecognitiveRequests::class);
Route::patch('studyPrograms/{studyProgram}/archive', [StudyProgramController::class, 'archive'])->name('studyPrograms.archive');
Route::patch('studyPrograms/{studyProgram}/unarchive', [StudyProgramController::class, 'unarchive'])->name('studyPrograms.unarchive');
Route::resource('studySets', StudySetController::class)->except(['show']);
Route::post('institutions/reorderDuties', [InstitutionController::class, 'reorderDuties'])->name('institutions.reorderDuties');
Route::post('institutions/merge', [InstitutionController::class, 'mergeInstitutions'])->name('institutions.mergeInstitutions');
Route::patch('institutions/{institution}/archive', [InstitutionController::class, 'archive'])->name('institutions.archive');
Route::patch('institutions/{institution}/unarchive', [InstitutionController::class, 'unarchive'])->name('institutions.unarchive');
Route::resource('institutions', InstitutionController::class)
    ->middleware(HandlePrecognitiveRequests::class);

Route::get('tenants/{tenant}/main-page/edit', [TenantController::class, 'editMainPage'])->name('tenants.editMainPage');
Route::post('tenants/{tenant}/main-page', [TenantController::class, 'updateMainPage'])->name('tenants.updateMainPage');

Route::resource('tenants', TenantController::class)->except(['show']);

Route::get('forms/{form}/export', [FormController::class, 'export'])->name('forms.export');
Route::delete('forms/{form}/registrations/{registration}', [FormController::class, 'destroyRegistration'])
    ->scopeBindings()->name('forms.registrations.destroy');
Route::resource('forms', FormController::class);

Route::patch('problems/{problem}/status', [ProblemController::class, 'updateStatus'])->name('problems.updateStatus');
Route::resource('problems', ProblemController::class);
Route::resource('problemCategories', ProblemCategoryController::class)->only(['index', 'store', 'update', 'destroy']);

// Goals pilot — App\Support\Experiments\GoalsExperiment. A 404 outside the pilot.
Route::middleware('experiment.goals')->group(function (): void {
    Route::resource('goals', GoalController::class);
    Route::post('goals/{goal}/problems', [GoalController::class, 'linkProblem'])->name('goals.problems.link');
    Route::post('agendaItems/{agendaItem}/goals', [AgendaItemGoalController::class, 'store'])->name('agendaItems.goals.store');
    Route::delete('agendaItems/{agendaItem}/goals/{goal}', [AgendaItemGoalController::class, 'destroy'])->name('agendaItems.goals.destroy');
    Route::delete('goals/{goal}/problems/{problem}', [GoalController::class, 'unlinkProblem'])->name('goals.problems.unlink');

    Route::scopeBindings()->group(function (): void {
        Route::post('goals/{goal}/steps', [StepController::class, 'storeForGoal'])->name('goals.steps.store');
        Route::patch('goals/{goal}/steps/{step}', [StepController::class, 'updateForGoal'])->name('goals.steps.update');
        Route::delete('goals/{goal}/steps/{step}', [StepController::class, 'destroyForGoal'])->name('goals.steps.destroy');
        Route::post('problems/{problem}/steps', [StepController::class, 'storeForProblem'])->name('problems.steps.store');
        Route::patch('problems/{problem}/steps/{step}', [StepController::class, 'updateForProblem'])->name('problems.steps.update');
        Route::delete('problems/{problem}/steps/{step}', [StepController::class, 'destroyForProblem'])->name('problems.steps.destroy');
    });
});

// Konferencijos: Mailman lists whose membership the app keeps in sync with duties.
Route::post('mailingLists/import', [MailingListController::class, 'import'])->name('mailingLists.import');
Route::resource('mailingLists', MailingListController::class)->only(['index', 'create', 'store', 'show', 'update']);
Route::patch('mailingLists/{mailingList}/mode', [MailingListController::class, 'updateMode'])->name('mailingLists.mode');
Route::post('mailingLists/{mailingList}/sync', [MailingListController::class, 'sync'])->name('mailingLists.sync');
Route::post('mailingLists/{mailingList}/sources', [MailingListSourceController::class, 'store'])->name('mailingLists.sources.store');
Route::delete('mailingLists/{mailingList}/sources/{source}', [MailingListSourceController::class, 'destroy'])->name('mailingLists.sources.destroy');
Route::post('mailingLists/{mailingList}/exclusions', [MailingListExclusionController::class, 'store'])->name('mailingLists.exclusions.store');
Route::delete('mailingLists/{mailingList}/exclusions/{exclusion}', [MailingListExclusionController::class, 'destroy'])->name('mailingLists.exclusions.destroy');

Route::get('institutions/{institution}/pending-agenda-items/{agendaItem}', [PendingAgendaItemController::class, 'show'])->whereUlid('agendaItem')->name('institutions.pendingAgendaItems.show');
Route::post('institutions/{institution}/pending-agenda-items/{agendaItem}/dismissal', [PendingAgendaItemDismissalController::class, 'store'])->whereUlid('agendaItem')->name('institutions.pendingAgendaItems.dismiss');
Route::delete('institutions/{institution}/pending-agenda-items/{agendaItem}/dismissal', [PendingAgendaItemDismissalController::class, 'destroy'])->whereUlid('agendaItem')->name('institutions.pendingAgendaItems.restore');
Route::post('institutions/{institution}/predecessors', [InstitutionSuccessionController::class, 'store'])->name('institutions.predecessors.store');
Route::delete('institutions/{institution}/predecessors/{succession}', [InstitutionSuccessionController::class, 'destroy'])->name('institutions.predecessors.destroy');
Route::post('institutions/{institution}/links', [InstitutionLinkController::class, 'store'])->name('institutions.links.store');
Route::resource('institutionLinks', InstitutionLinkController::class)->only(['update', 'destroy']);
Route::post('institutionTypes/{type}/links', [InstitutionTypeLinkController::class, 'store'])->name('institutionTypes.links.store');
Route::resource('institutionTypeLinks', InstitutionTypeLinkController::class)->only(['update', 'destroy']);
// Atsakomybės are Spatie roles; `/mano/roles` links from before the rename keep working.
Route::resource('responsibilities', ResponsibilityController::class)->parameters(['responsibilities' => 'role']);
Route::put('responsibilities/{role}/permissions', [ResponsibilityController::class, 'updatePermissions'])->name('responsibilities.permissions.update');
Route::post('responsibilities/{role}/grants', [ResponsibilityController::class, 'storeGrant'])->name('responsibilities.grants.store');
Route::delete('responsibilities/{role}/grants/{grant}', [ResponsibilityController::class, 'destroyGrant'])->name('responsibilities.grants.destroy');
Route::delete('responsibilities/{role}/users/{user}', [ResponsibilityController::class, 'destroyUser'])->name('responsibilities.users.destroy');
Route::put('responsibilities/{role}/attachableTypes', [ResponsibilityController::class, 'syncAttachableTypes'])->name('responsibilities.attachableTypes.update');
Route::permanentRedirect('roles', '/mano/responsibilities');
Route::get('roles/{path}', fn (string $path) => redirect("/mano/responsibilities/{$path}", 301))->where('path', '.*');
Route::resource('permissions', PermissionController::class)->only(['index']);
Route::resource('tasks', TaskController::class)->only(['store', 'destroy']);
Route::get('tasks/summary', [TaskController::class, 'summary'])->name('tasks.summary');
Route::post('tasks/{task}/updateCompletionStatus', [TaskController::class, 'updateCompletionStatus'])->name('tasks.updateCompletionStatus');

// FileableFiles - a record's files kept in SharePoint
Route::post('fileables/{type}/{id}/files', [FileableFileController::class, 'store'])->name('fileableFiles.store');
Route::get('fileableFiles/{fileableFile}/open', [FileableFileController::class, 'open'])->name('fileableFiles.open');
Route::post('fileableFiles/{fileableFile}/public-link', [FileableFileController::class, 'publicLink'])->name('fileableFiles.publicLink');
Route::delete('fileableFiles/{fileableFile}/public-link', [FileableFileController::class, 'revokePublicLink'])->name('fileableFiles.revokePublicLink');
Route::delete('fileableFiles/{fileableFile}', [FileableFileController::class, 'destroy'])->name('fileableFiles.destroy');

// Settings routes
Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
Route::get('settings/keys', [SettingsController::class, 'editKeyExpiry'])->name('settings.keys.edit');
Route::post('settings/keys', [SettingsController::class, 'updateKeyExpiry'])->name('settings.keys.update');
Route::get('settings/forms', [SettingsController::class, 'editFormSettings'])->name('settings.forms.edit');
Route::post('settings/forms', [SettingsController::class, 'updateFormSettings'])->name('settings.forms.update');
Route::get('settings/meetings', [SettingsController::class, 'editMeetingSettings'])->name('settings.meetings.edit');
Route::post('settings/meetings', [SettingsController::class, 'updateMeetingSettings'])->name('settings.meetings.update');
Route::get('settings/documents', [SettingsController::class, 'editDocumentSettings'])->name('settings.documents.edit');
Route::post('settings/documents', [SettingsController::class, 'updateDocumentSettings'])->name('settings.documents.update');
Route::get('settings/atstovavimas', [SettingsController::class, 'editAtstovavimasSettings'])->name('settings.atstovavimas.edit');
Route::post('settings/atstovavimas', [SettingsController::class, 'updateAtstovavimasSettings'])->name('settings.atstovavimas.update');
Route::get('settings/purposes', [SettingsController::class, 'editSystemPurposes'])->name('settings.purposes.edit');
Route::post('settings/purposes', [SettingsController::class, 'updateSystemPurposes'])->name('settings.purposes.update');
Route::get('settings/site', [SettingsController::class, 'editSiteSettings'])->name('settings.site.edit');
Route::post('settings/site', [SettingsController::class, 'updateSiteSettings'])->name('settings.site.update');
Route::get('settings/season', [SettingsController::class, 'editSeason'])->name('settings.season.edit');
Route::post('settings/season', [SettingsController::class, 'updateSeason'])->name('settings.season.update');
Route::get('settings/cadences', [CadenceController::class, 'index'])->name('settings.cadences.index');
Route::post('settings/cadences', [CadenceController::class, 'store'])->name('settings.cadences.store');
Route::patch('settings/cadences/{cadence}', [CadenceController::class, 'update'])->name('settings.cadences.update');
Route::delete('settings/cadences/{cadence}', [CadenceController::class, 'destroy'])->name('settings.cadences.destroy');

Route::post('/logout/microsoft', [AuthController::class, 'logoutFromMicrosoft'])->name('logout.microsoft');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('types', [TypeController::class, 'index'])->name('types.index');
Route::resource('institutionTypes', InstitutionTypeController::class)->parameters(['institutionTypes' => 'type']);
Route::patch('institutionTypes/{type}/archive', [InstitutionTypeController::class, 'archive'])->name('institutionTypes.archive');
Route::patch('institutionTypes/{type}/unarchive', [InstitutionTypeController::class, 'unarchive'])->name('institutionTypes.unarchive');
Route::resource('dutyTypes', DutyTypeController::class)->parameters(['dutyTypes' => 'type']);
Route::patch('dutyTypes/{type}/archive', [DutyTypeController::class, 'archive'])->name('dutyTypes.archive');
Route::patch('dutyTypes/{type}/unarchive', [DutyTypeController::class, 'unarchive'])->name('dutyTypes.unarchive');
Route::put('institutionTypes/{type}/models', [InstitutionTypeController::class, 'syncModels'])->name('institutionTypes.models.sync');
Route::put('dutyTypes/{type}/models', [DutyTypeController::class, 'syncModels'])->name('dutyTypes.models.sync');

Route::get('knowledge', [KnowledgeBaseController::class, 'show'])->name('knowledgeBase.show');
Route::get('knowledge/for-you', fn () => redirect()->route('learningPath.show', status: 301))->name('knowledgeBase.mine');
Route::get('knowledge/library', [KnowledgeItemController::class, 'index'])->name('knowledgeItems.index');
Route::get('knowledge/documents/search', [KnowledgeItemController::class, 'searchDocuments'])->name('knowledgeItems.documentSearch');
Route::post('knowledge/items/{knowledgeItem}/progress', [KnowledgeItemProgressController::class, 'store'])->name('knowledgeItems.progress');
Route::get('knowledge/items/{knowledgeItem}/thumbnail', [KnowledgeItemController::class, 'thumbnail'])->name('knowledgeItems.thumbnail');
Route::get('knowledge/items/{knowledgeItem}/open', [KnowledgeItemController::class, 'openSource'])->name('knowledgeItems.openSource');
Route::get('knowledge/a-z', [KnowledgeBaseController::class, 'alphabet'])->name('knowledgeItems.alphabet');
Route::resource('knowledge/trainings', TrainingController::class)->names('trainings')->except(['create', 'edit']);
Route::get('knowledge/link-options', [KnowledgeItemController::class, 'linkOptions'])->name('knowledgeItems.linkOptions');
Route::put('knowledge/items/{knowledgeItem}/subjects', [KnowledgeItemController::class, 'syncSubjects'])->name('knowledgeItems.subjects.sync');
Route::post('knowledge/sections/reorder', [KnowledgeSectionController::class, 'reorder'])->name('knowledgeSections.reorder');
Route::post('knowledge/sections/{knowledgeSection}/items/reorder', [KnowledgeSectionController::class, 'reorderItems'])->name('knowledgeSections.items.reorder');
Route::resource('knowledge/sections', KnowledgeSectionController::class)->parameters(['sections' => 'knowledgeSection'])->names('knowledgeSections')->only(['show', 'store', 'update', 'destroy']);
Route::resource('knowledge/items', KnowledgeItemController::class)->parameters(['items' => 'knowledgeItem'])->names('knowledgeItems')->except('index');
Route::get('learning', [LearningPathController::class, 'show'])->name('learningPath.show');
Route::get('eglute/{year?}', [SeasonTreeController::class, 'show'])->whereNumber('year')->name('seasonTree.show');
Route::get('knowledge/graph', fn () => redirect()->route('knowledgeItems.alphabet', status: 301))->name('knowledgeBase.graph');
// Keep bookmarks to the former learning-path overview and individual representative records.
Route::get('learning/reps', fn () => redirect()->route('dashboard.atstovavimas.padaliniai', status: 301));
Route::get('learning/reps/{user}', [RepresentativesController::class, 'show']);
Route::get('learning/library', [LearningStepController::class, 'index'])->name('learningSteps.index');
Route::post('learning/steps/{learningStep}/progress', [LearningStepProgressController::class, 'store'])->name('learningSteps.progress');
Route::post('learning/steps/reorder', [LearningStepController::class, 'reorder'])->name('learningSteps.reorder');
Route::resource('learning/steps', LearningStepController::class)->parameters(['steps' => 'learningStep'])->names('learningSteps')->except('index');
