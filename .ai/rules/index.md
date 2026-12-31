# Project Rules Index

Before planning or editing, check every row for a glob matching the file's path and read every matching rule file. A file may match multiple rows.

| Applies to | Rule file |
| --- | --- |
| resources/js/Components/ActionWindow/** | .ai/rules/action-window.md |
| resources/js/Components/AdminForms/**, resources/js/Components/Layouts/FormPage.vue, resources/js/Components/Patterns/SheetForm.vue, resources/js/Components/Patterns/FormPanel.vue, resources/js/Pages/Admin/**/{Create,Edit}*.vue, resources/js/{Pages,Features}/Admin/**/*Form.vue | .ai/rules/admin-forms.md |
| resources/js/Pages/Admin/ShowAdminHome.vue, resources/js/Components/Home/** | .ai/rules/admin-home.md |
| app/Enums/ModelEnum.php, app/Support/MorphMap.php, app/Services/AdminNavigation/AdminNavigationCatalog.php, app/Policies/ModelPolicy.php | .ai/rules/admin-section.md |
| app/**, tests/Feature/System/DutiableDetachConventionTest.php | .ai/rules/app.md |
| app/Contracts/{Archivable,LockedByArchive,KeepsHistory}.php, app/Models/Traits/HasArchive.php, app/Support/Archive/**, app/Actions/Archive/**, app/Http/Traits/ArchivesRecords.php, resources/js/Components/Archive/** | .ai/rules/archiving.md |
| app/Actions/GetInstitution*.php, app/Actions/{GetMeetingOverseers,ResolveMeetingNotificationAudience,ResolveMailingListMembers,ResolveTaskAssignees,ResolveTaskAudience}.php, app/Services/{MeetingRepresentative,Responsibility,CommentRecipient}Resolver.php, app/Tasks/Subscribers/**, app/Models/InstitutionSecretary.php, app/Services/CommentableMentionResolver.php, app/Console/Commands/SendMeetingReminders.php, app/Notifications/** | .ai/rules/audiences.md |
| app/Actions/**, app/Services/**, app/Support/**, app/ValueObjects/**, app/Helpers/** | .ai/rules/backend-layout.md |
| resources/js/Components/**/*.vue, resources/js/Pages/**/*.vue | .ai/rules/base.md |
| app/Http/**, resources/js/**, routes/** | .ai/rules/boost/http-js-routes.md |
| app/Http/**, routes/** | .ai/rules/boost/http-routes.md |
| database/migrations/** | .ai/rules/boost/migrations.md |
| app/Models/**, database/migrations/** | .ai/rules/boost/models-migrations.md |
| app/Models/** | .ai/rules/boost/models.md |
| tests/** | .ai/rules/boost/tests.md |
| tests/Browser/** | .ai/rules/browser.md |
| app/Models/{Cadence,CadenceStart}.php, app/Policies/{Cadence,CadenceStart}Policy.php, app/Actions/Cadences/**, app/Http/Requests/Cadences/**, resources/js/Components/Cadences/**, app/Http/Requests/UpdateInstitutionSecretariesRequest.php | .ai/rules/cadences.md |
| docs/changelog/**, docs/en/changelog/** | .ai/rules/changelog.md |
| app/Console/Commands/** | .ai/rules/commands.md |
| config/vusa.php | .ai/rules/config.md |
| resources/js/Components/Patterns/**, resources/js/Constants/**, resources/js/Pages/Admin/**, resources/js/Features/Admin/** | .ai/rules/constants.md |
| app/Http/Controllers/** | .ai/rules/controllers.md |
| resources/css/**/*.css | .ai/rules/css-files.md |
| resources/css/**/*.css, resources/js/**/*.vue | .ai/rules/css.md |
| resources/js/Components/Tables/**, resources/js/Components/ui/data-table/**, resources/js/Components/Collection/** | .ai/rules/data-table.md |
| .github/workflows/deploy*.yml, app/Console/Commands/Deployment*.php, app/Console/Commands/StagingRefreshDatabase.php, deployment/** | .ai/rules/deploy.md |
| resources/js/Components/ui/alert-dialog/**, resources/js/Components/ui/dialog/** | .ai/rules/dialog.md |
| docs/** | .ai/rules/docs.md |
| resources/js/Features/Admin/{Appearance,Seasons}/**, resources/js/Composables/{useEffectFrames,useSteppedAnimations}.ts, resources/js/Components/Patterns/Turtle*.vue, resources/css/admin/quiet.css | .ai/rules/effects.md |
| app/Enums/** | .ai/rules/enums.md |
| tests/Feature/** | .ai/rules/feature.md |
| resources/js/** | .ai/rules/frontend.md |
| CLAUDE.md | .ai/rules/general.md |
| resources/js/Pages/Admin/Representation/**, resources/js/Pages/Admin/Dashboard/**, resources/js/Components/Home/**, resources/js/Pages/Admin/ShowAdminHome.vue, resources/js/Components/ActionWindow/** | .ai/rules/home.md |
| resources/js/Pages/Admin/**, resources/js/Features/Admin/** | .ai/rules/js-pages-admin.md |
| resources/js/**/*.test.ts, vitest.config.ts, tests/setup.ts | .ai/rules/js.md |
| lang/**, app/Notifications/**, app/Mail/**, docs/** | .ai/rules/lang-glossary.md |
| lang/**, resources/js/**, app/Http/Controllers/**, app/Http/Requests/**, app/Notifications/**, app/Mail/**, resources/views/** | .ai/rules/lang.md |
| app/Models/Training.php, app/Policies/TrainingPolicy.php, app/Services/Trainings/**, resources/js/Features/Admin/Trainings/**, resources/js/Pages/Admin/Trainings/**, app/Actions/ResolveLearningPath.php, app/Services/Learning/**, app/Services/Learning*Presenter.php, app/Services/KnowledgeBasePresenter.php, app/Models/Learning*.php, app/Models/Knowledge*.php, app/Policies/Learning*.php, app/Policies/Knowledge*.php, app/Http/Controllers/Admin/Learning*.php, app/Http/Controllers/Admin/Knowledge*.php, app/Actions/SyncKnowledgeLinks.php, resources/js/Features/Admin/Knowledge/**, resources/js/Search/admin/{wikiSearch,useWikiLinkTargets}.ts, resources/js/Features/Admin/Learning/**, resources/js/Pages/Admin/Learning/**, resources/js/Pages/Admin/Knowledge/**, database/seeders/LearningPathPilotSeeder.php, app/Services/Documents/DocumentPreviewService.php, app/Support/StructureGraphs.php, resources/js/Components/StructureGraph/**, app/Http/Requests/{KnowledgeItem,LearningStep}Request.php | .ai/rules/learning.md |
| app/Services/LimeSurvey/**, app/Actions/Surveys/**, app/Jobs/*Survey*, app/Services/Surveys/**, app/Support/Surveys/**, docker/limesurvey/** | .ai/rules/limesurvey.md |
| app/Actions/Reservations/MergeReservations.php, app/Events/RecordUpdated.php, app/Http/Controllers/Admin/{AgendaItem,Document,Meeting,Reservation}Controller.php, app/Http/Middleware/CollectLiveRecordChanges.php, app/Jobs/DiscoverSharepointDocumentsJob.php, app/Models/{AgendaItemNote,Calendar,Meeting,Reservation,Task,Vote}.php, app/Models/Pivots/{AgendaItem,InstitutionMeeting,ReservationResource,ReservationUser}.php, app/Observers/LiveRecordObserver.php, app/Services/{ApprovalService,LiveRecordChanges}.php, app/Support/LiveRecords.php, routes/channels.php, resources/js/Plugins/inertiaLive.ts, resources/js/Composables/useLiveChanges.ts, resources/js/Composables/useLiveRowMotion.ts, resources/js/Components/Layouts/LiveUpdateMark.vue | .ai/rules/live-props.md |
| app/Http/Controllers/Admin/MailQueueController.php, app/Console/Commands/PruneNotificationDigests.php, resources/js/Pages/Admin/MailQueue.vue, app/Http/Controllers/Api/Admin/MailQueueApiController.php, app/Actions/BuildMailQueuePage.php | .ai/rules/mail-queue.md |
| app/Models/Meeting.php, app/Models/PublicMeeting.php, app/Models/InstitutionType.php, app/Models/Vote.php, app/Models/Pivots/AgendaItem.php, app/Http/Requests/UpdateAgendaItemRequest.php, app/Models/AgendaItemHandoff.php, app/Policies/AgendaItemHandoffPolicy.php, app/Services/Meetings/**, app/Http/Controllers/Admin/{AgendaItem,PendingAgendaItem}Controller.php, resources/js/Components/AgendaItems/AgendaItemJourney*.vue, app/Http/Controllers/Public/{Contact,Calendar}Controller.php, app/Enums/AgendaItemType.php, app/Services/{InstitutionScopeResolver,MeetingCompletionService,VoteStatisticsCalculator}.php, app/Tasks/Handlers/AgendaCompletionTaskHandler.php, resources/js/Composables/useAgendaItemStyling.ts | .ai/rules/meetings-agenda.md |
| resources/js/Pages/Admin/**, app/Http/Controllers/Admin/**, app/Http/Middleware/HandleInertiaRequests.php | .ai/rules/middleware.md |
| database/migrations/**, database/schema/**, database/settings/** | .ai/rules/migrations.md |
| app/Models/** | .ai/rules/models.md |
| app/Services/NavigationService.php, app/Http/Requests/NavigationRequest.php, app/Http/Controllers/Admin/NavigationController.php, app/Models/Navigation.php, resources/js/Features/Admin/NavigationBuilder/** | .ai/rules/navigation.md |
| app/Http/Controllers/SitemapController.php, app/Models/News.php | .ai/rules/news-sitemap.md |
| app/Notifications/**, app/Mail/**, app/Enums/NotificationType.php, app/Services/Notifications/**, app/Listeners/HandleTaskCreated.php, app/Listeners/QueueNotificationForDigest.php, app/Tasks/Subscribers/**, app/Actions/Schedulable/TaskNotifier.php, app/Console/Commands/Send*.php, resources/js/Pages/Admin/ShowNotificationSettings.vue | .ai/rules/notifications.md |
| resources/css/components/turtle-loader.css, resources/views/turtle-loader.blade.php, resources/js/admin.ts, resources/js/public.ts, resources/views/app.blade.php | .ai/rules/page-loader.md |
| app/Services/**/*Presenter.php, app/Http/Resources/**, app/Http/Controllers/** | .ai/rules/payloads.md |
| app/Support/Permissions/**, app/Services/Permissions/PermissionMatrixPresenter.php, app/Policies/**, app/Enums/ModelEnum.php, app/Actions/Permissions/**, app/Console/Commands/*Permissions.php, database/seeders/ModelPermissionSeeder.php, resources/js/Features/Admin/PermissionMatrix/** | .ai/rules/permissions.md |
| resources/js/Components/AdminForms/**, resources/js/Components/Pickers/**, resources/js/Components/Search/**, resources/js/Components/ui/single-select/**, resources/js/Components/ui/native-select/**, resources/js/Components/ui/date-picker/**, resources/js/Components/ui/time-picker/**, resources/js/Components/ui/picker-field/** | .ai/rules/pickers.md |
| app/Providers/** | .ai/rules/providers.md |
| app/Http/Controllers/Public/**, app/Http/Controllers/PublicController.php, app/Providers/AppServiceProvider.php | .ai/rules/public-head.md |
| resources/js/**/Public/** | .ai/rules/public.md |
| app/Http/Requests/** | .ai/rules/requests.md |
| app/Models/{Duty,DutyType,Role,ResponsibilityGrant,ResponsibilityExemption}.php, app/Actions/ProjectDutyResponsibilities.php, app/Actions/MergeDuties.php, app/Http/Requests/DutyTypeRequest.php | .ai/rules/responsibilities.md |
| resources/js/Components/RichContent/** | .ai/rules/rich-content.md |
| routes/api.php, routes/admin.php, routes/web.php, bootstrap/app.php | .ai/rules/routes.md |
| routes/console.php, app/Jobs/**, app/Listeners/RecordTaskRuns.php, app/Services/Monitoring/** | .ai/rules/scheduling.md |
| app/Http/Controllers/Public/**, app/Http/Controllers/PublicController.php, resources/js/Pages/Public/**, resources/js/Components/Public/**, public/robots.txt, resources/views/app.blade.php | .ai/rules/seo.md |
| app/Services/** | .ai/rules/services.md |
| resources/js/Pages/Admin/Settings/**, app/Settings/** | .ai/rules/settings.md |
| app/Services/AdminNavigation/**, resources/js/Components/Layouts/Shell/** | .ai/rules/shell.md |
| resources/js/Components/Staging*.vue, resources/js/Components/Shared/StagingWatermark.vue, resources/js/Composables/useStaging.ts, app/Http/Middleware/Staging*.php, app/Services/NotificationRouter.php, app/Listeners/BlockExternalNotificationsOnStaging.php, app/Support/StagingProtection.php, app/Services/StagingMediaStore.php, app/Services/StagingIsolationService.php, config/filesystems.php, config/media-library.php | .ai/rules/staging.md |
| app/Support/MorphMap.php, app/Support/LocalizedRouteSlugs.php | .ai/rules/support.md |
| app/Tasks/**, app/Models/Task.php, app/Models/Traits/HasTasks.php, app/Http/Controllers/Admin/TaskController.php, app/Actions/ResolveTaskAssignees.php, app/Actions/ResolveTaskAudience.php, app/Actions/ResyncTaskAssigneesForCadence.php, app/Actions/Schedulable/**, app/Listeners/HandleTaskCreated.php, app/Console/Commands/SendTaskOverdueReminders.php, app/Models/Cadence.php | .ai/rules/tasks.md |
| tests/**, database/factories/** | .ai/rules/tests.md |
| app/Http/Middleware/ConvertOffsetDatesToAppTimezone.php, app/Http/Requests/**, database/migrations/**, resources/js/Utils/dateTime.ts, resources/js/Components/AdminForms/**, resources/js/Components/ActionWindow/** | .ai/rules/time.md |
| app/Services/ResourceCapacityCalculator.php, app/Services/ApprovalService.php, app/Tasks/Synchronizers/{InstitutionActivity,ReservationReview}TaskSynchronizer.php, app/Console/Commands/{CancelOwnerlessTasks,RepopulateTasks}.php, app/Actions/HasNoCurrentAgendaAssignees.php, app/Actions/Dutiables/AnalyzeDutiableTimeline.php, app/Http/Requests/StoreDutiableRequest.php, app/ValueObjects/MailingListDiff.php | .ai/rules/tolerated-data.md |
| app/Services/Typesense/**, app/Console/Commands/GenerateTypesenseSearchKey.php, app/Models/**, config/scout.php, resources/js/Search/** | .ai/rules/typesense.md |
| app/Http/Controllers/Admin/UserController.php, app/Policies/UserPolicy.php, app/Http/Requests/UpdateUserRequest.php, app/Models/User.php, app/Http/Middleware/UpdateLastAction.php, app/Http/Resources/UserRowResource.php | .ai/rules/users.md |
| resources/js/Components/Statistics/**, resources/js/Components/Overview/**, resources/js/Components/Analytics/**, resources/js/Features/Admin/**, resources/js/Pages/Admin/** | .ai/rules/visual-text.md |
