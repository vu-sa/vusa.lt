<?php

use Illuminate\Support\Arr;

// Patterns match the entire key. The path identifies where the key is assembled or supplied.
const RUNTIME_TRANSLATION_KEYS = [
    'Chemijos ir geomokslų fakultete' => 'resources/js/Composables/useTenantOptions.ts',
    'Ekonomikos ir verslo administravimo fakultete' => 'resources/js/Composables/useTenantOptions.ts',
    '(?:Filologijos|Filosofijos|Fizikos|Istorijos|Kauno|Komunikacijos|Medicinos|Teisės) fakultete' => 'resources/js/Composables/useTenantOptions.ts',
    'Gyvybės mokslų centre' => 'resources/js/Composables/useTenantOptions.ts',
    'Matematikos ir informatikos fakultete' => 'resources/js/Composables/useTenantOptions.ts',
    'Tarptautinių santykių ir politikos mokslų institute' => 'resources/js/Composables/useTenantOptions.ts',
    '(?:Verslo mokykloje|Šiaulių akademijoje|VU SA PKP|Programos, klubai ir projektai)' => 'resources/js/Composables/useTenantOptions.ts',
    'IF' => 'resources/js/Composables/useTenantOptions.ts',
    '(?:Vadovai|kuratoriai \(-ės\))' => 'resources/js/Pages/Admin/ShowMyRoles.vue',
    '(?:Vilniaus universiteto Studentų atstovybė \(VU SA\)|Studentų atstovų registracija|VU SA studentų atstovai)' => 'resources/js/Components/Public/Nav/Mobile/MobileTenantPanel.vue',
    'Invalid signature\.' => 'resources/views/errors/403.blade.php',
    'access\.baseline\.[^.]+' => 'app/Support/Permissions/BaselineAccess.php',
    'access\.history\.(?:ended|started)' => 'resources/js/Pages/Admin/ShowMyRoles.vue',
    'access\.permission_scopes\.(?:agendaItems\.create\.\*|agendaItems\.create\.padalinys|meetings\.read\.\*|meetings\.read\.padalinys)' => 'app/Services/Permissions/PermissionMatrixPresenter.php',
    'action_window\.check_in\.until\.reasons\.(?:last_check_in|last_meeting|tenure_start|today)' => 'resources/js/Components/ActionWindow/screens/CheckInUntilScreen.vue',
    'action_window\.meeting\.when\.(?:today|yesterday)' => 'resources/js/Components/ActionWindow/screens/MeetingWhenScreen.vue',
    'activity\.block\.[^.]+' => 'app/Support/Activity/ActivitySubject.php',
    'activity\.event\.(?:content_reordered|created|deleted|relation_updated|restored|results_viewed|updated)' => 'resources/js/Components/ActivityLog/ActivityLogEntry.vue',
    'activity\.status\.(?:month|never|stale|today|week)' => 'resources/js/Components/Graphs/composables/useActivityStatus.ts',
    'activity_requests\.(?:done\.(?:met|not_met|not_mine|complete)|until\.custom(?:_required)?|(?:met_hint|same_day_meeting|remove_meeting|date_hint|add_meeting))' => 'resources/views/activity-answers/show.blade.php',
    'activity_requests\.(?:history\.answers\.complete|history\.answers\.met|history\.answers\.not_met|history\.answers\.not_mine|resolution\.check_in|resolution\.confirmed_period|resolution\.meeting|resolution\.task_completed)' => 'resources/js/Components/Institutions/ActivityRequestHistoryRow.vue',
    'activity_requests\.delivery\.(?:digest|immediate|muted|off)' => 'resources/js/Components/ActionWindow/screens/ActivityRequestReviewScreen.vue',
    'activity_requests\.descriptions\.(?:activity_confirmation|missing_meetings)' => 'resources/js/Components/ActionWindow/screens/ActivityRequestCampaignScreen.vue',
    'activity_requests\.email\.subject\.(?:activity_confirmation|asks|missing_meetings|requests)' => 'app/Notifications/InstitutionActivityNotification.php',
    'activity_requests\.skip\.[^.]+' => 'resources/js/Components/ActionWindow/useActivityRequestAskability.ts',
    'agenda_templates\.staff_evaluation\.(?:fields\.[^.]+\.(?:example|help|label)|public_title|title_hint|title_example)' => 'app/Support/AgendaTemplates/AgendaTemplateDefinition.php',
    'agenda_templates\.academic_positions\.[^.]+' => 'app/Enums/AcademicPosition.php',
    'agenda_templates\.groups\.student_position' => 'resources/js/Components/AgendaItems/AgendaItemTemplateFields.vue',
    'agenda_templates\.student_request\.(?:fields\.[^.]+\.(?:example|help|label)|public_title|title_hint|title_example)' => 'app/Support/AgendaTemplates/AgendaTemplateDefinition.php',
    'agenda_templates\.student_request\.label' => 'app/Enums/AgendaItemTemplate.php',
    'agenda_templates\.student_request\.categories\.[^.]+' => 'app/Enums/StudentRequestCategory.php',
    'agenda_templates\.staff_evaluation\.label' => 'app/Enums/AgendaItemTemplate.php',
    'agenda_templates\.staff_evaluation\.procedures\.(?:attestation|competition)' => 'app/Enums/StaffEvaluationProcedure.php',
    'analytics\.kinds\.(?:event|news|other|page)' => 'resources/js/Features/Admin/SiteAnalytics/SiteTrafficPanels.vue',
    'analytics\.period_(?:12m|30d|7d)' => 'resources/js/Pages/Admin/Dashboard/ShowSvetaine.vue',
    'analytics\.sources\.groups\.(?:direct|email|other|referral|search|social)' => 'resources/js/Components/Analytics/ContentAnalyticsCard.vue',
    'appearance\.(?:city\.kaunas|city\.siauliai|city\.vilnius|weather\.clear|weather\.cloudy|weather\.fog|weather\.rain|weather\.snow)' => 'resources/js/Features/Admin/Appearance/weather/WeatherNote.vue',
    'appearance\.background\.(?:plain|winter)' => 'resources/js/Features/Admin/Appearance/BackgroundPicker.vue',
    'appearance\.hero_height\.(?:high|low|medium)' => 'resources/js/Pages/Admin/ShowAppearance.vue',
    'appearance\.photos\.[^.]+' => 'app/Services/Appearance/HeroPhotos.php',
    'cadences\.fields\.(?:end_date|start_date)' => 'resources/js/Components/Cadences/CadenceRowForm.vue',
    'charts\.weekdays\.(?:fri|sat|sun|thu|tue|wed)' => 'resources/js/Components/Statistics/charts/ViewsCalendar.vue',
    'discussions\.composer\.mode_(?:comment|poll|topic)' => 'resources/js/Components/Discussions/CommentComposer.vue',
    'dutiables\.ex_officio_review\.(?:blocked_chain|blocked_partial|blocked_permission|create|link|remove_duplicate|resync)' => 'resources/js/Features/Admin/DutiableTimeline/ExOfficioReviewSheet.vue',
    'dutiables\.timeline\.(?:help|legend)\.[^.]+' => 'resources/js/Features/Admin/DutiableTimeline/DutiableTimelineLegend.vue',
    'dutiables\.timeline\.blocked\.(?:derived|inverted)' => 'resources/js/Features/Admin/DutiableTimeline/DutiableTimelineDiffSheet.vue',
    'dutiables\.timeline\.diagnostics\.(?:codes\.[^.]+|detail\.drift_[^.]+)' => 'resources/js/Features/Admin/DutiableTimeline/DutiableTimelineSuggestions.vue',
    'dutiables\.timeline\.duration\.(?:day|month|year)' => 'resources/js/Features/Admin/DutiableTimeline/duration.ts',
    'dutiables\.timeline\.extras\.(?:languages|original_duty_name|photo|study_program_note)' => 'resources/js/Features/Admin/DutiableTimeline/DutiableExtrasBadge.vue',
    'editor\.(?:copy_local|copy_saved|copy_server|recovery_offline|recovery_unavailable)' => 'resources/js/Components/AdminForms/ContentRecoveryPanel.vue',
    'entity_actions\.(?:(?:new|all)\.[fm]|search|empty|empty_trash|none|not_found|add|choose|edit|open|delete|remove)' => 'resources/js/Utils/entityText.ts',
    'files\.kinds\.[^.]+' => 'resources/js/Components/FileManager/Components/TypeFilterMenu.vue',
    'files\.usage\.models\.[^.]+' => 'resources/js/Components/FileManager/Components/FileUsageList.vue',
    'forbidden\.actions\.(?:create|delete|forceDelete|read|update)' => 'app/Actions/ResolveForbiddenExplanation.php',
    'forms\.options\.meeting_kind_(?:assembly|conference|meeting|sitting)' => 'resources/js/Constants/meetingKinds.ts',
    'institutions\.merge\.(?:archived|members_become_public|meetings_become_(?:public|hidden)|no_tenant|loses_tenant)' => 'app/Actions/Institutions/MergeInstitutions.php',
    'learning\.audience_types\.(?:duty|duty_type|institution|institution_type|purpose|responsibility)' => 'app/Enums/LearningAudienceType.php',
    'learning\.importance\.(?:essential|optional|recommended)' => 'app/Enums/LearningImportance.php',
    'learning\.kinds\.knowledge' => 'app/Enums/KnowledgeItemKind.php',
    'learning\.path\.installation\.(?:android|desktop|ios)\.(?:label|note|step_[123])' => 'resources/js/Features/Admin/Learning/InstallationInstructions.vue',
    'learning\.stages\.(?:before_start|first_months|term_end|whole_term)' => 'app/Enums/LearningStage.php',
    'learning\.states\.(?:done|pending|skipped|updated)' => 'app/Enums/LearningProgressStatus.php',
    'learning\.system_steps\.(?:install_app|browser_push|meet_coordinator|record_first_meeting)\.(?:title|description|action)' => 'app/Services/Learning/SystemSteps/SystemStepRegistry.php',
    'learning\.wiki\.subject_types\.(?:duty_type|institution|institution_type|knowledge_item)' => 'resources/js/Features/Admin/Knowledge/WikiSubjectsSheet.vue',
    'learning_library\.library\.(?:link\.broken|link\.ok|source\.with|source\.without|visibility\.hidden|visibility\.shown)' => 'resources/js/Pages/Admin/Knowledge/IndexKnowledgeItem.vue',
    'mail_previews\.(?:scenarios|groups)\.[^.]+' => 'app/Services/MailPreview/MailPreviewCatalog.php',
    'mailing_lists\.archive_policies\.(?:never|private|public)' => 'resources/js/Pages/Admin/MailingLists/ShowMailingList.vue',
    'mailing_lists\.sources\.(?:address_mode_hints|address_modes|tenant_scopes|types)\.[^.]+' => 'resources/js/Features/Admin/MailingLists/MailingListSourceSheet.vue',
    'meetings\.item\.type_question\.(?:email_past|email_undated|email_upcoming|meeting_past|meeting_undated|meeting_upcoming)' => 'resources/js/Components/AgendaItems/agendaItemTypes.ts',
    'meetings\.visibility\.(?:never\.comments|never\.files|never\.tasks|shown\.agenda|shown\.basics|shown\.documents|shown\.representatives)' => 'resources/js/Components/Meetings/MeetingPublicVisibilityDialog.vue',
    'meetings\.visibility\.item\.(?:intro|never|shown)\.[^.]+' => 'resources/js/Components/Meetings/AgendaItemPublicVisibilityDialog.vue',
    'messages\.(?:archived\.f|archived\.m|unarchived\.f|unarchived\.m|created\.f|created\.m|deleted\.f|deleted\.m|restored\.f|restored\.m|updated\.f|updated\.m)' => 'app/Http/Traits/TranslatesEntityMessages.php',
    'metrics\.metrics\.(?:agenda_completion|recorded_within_week|task_completion|vote_information)' => 'resources/js/Pages/Admin/Dashboard/Components/TenantRepMetrics.vue',
    'metrics\.metrics\.active_reps' => 'resources/js/Pages/Admin/Dashboard/Components/TenantRepMetrics.vue',
    'navigation\.form\.image_(?:gradient|height|overlay)_[^.]+' => 'resources/js/Features/Admin/NavigationBuilder/NavigationImageStyle.vue',
    'navigation\.placeholders\.name_(?:card|heading|link)' => 'resources/js/Features/Admin/NavigationBuilder/NavigationForm.vue',
    'notifications\.agenda_items_waiting_count\.(?:few|many|one)' => 'app/Notifications/AgendaItemsWaitingNotification.php',
    'notifications\.categories\.(?:comment|duty|meeting|registration|reservation|system|task|user)' => 'app/Enums/NotificationCategory.php',
    'notifications\.context\.(?:asked_by|date|days_overdue|days_since_activity|deadline|format|institution|since|step|type|visibility)' => 'app/Notifications/BaseNotification.php',
    'notifications\.context\.access_(?:ended|started)' => 'app/Notifications/AccessChangedNotification.php',
    'notifications\.preferences\.how_(?:list|bell|email|tasks|meetings|followed|reservations|self|quiet|mute)' => 'resources/js/Pages/Admin/ShowNotificationSettings.vue',
    'notifications\.preferences\.summary_(?:digest|immediate|off|push)' => 'resources/js/Pages/Admin/ShowNotificationSettings.vue',
    'notifications\.types\.[^.]+\.(?:label|description)' => 'app/Enums/NotificationType.php',
    'radio\.(?:connecting|error|idle|paused|playing)' => 'resources/js/Components/Shared/StartFmPlayer.vue',
    'relationships\.sees\.[^.]+' => 'resources/js/Components/Relationships/linkSentence.ts',
    'relationships\.group_(?:incoming|mutual|other|outgoing)' => 'resources/js/Components/Institutions/InstitutionRelationsList.vue',
    'reservations\.(?:bulk\.(?:hand_over|return|approve|resolve|lend|reject|cancel|backtrack|not_collected)_title|actions\.(?:mark_lent|reject|cancel_reservation|resolve|backtrack|not_collected|notes_placeholder|reject_notes_placeholder|backtrack_notes_placeholder))' => 'resources/js/Components/Reservations/ReservationDecisionDialog.vue',
    'reservations\.decision\.(?:approved|cancelled|rejected)' => 'resources/js/Components/Reservations/ReservationResourceRow.vue',
    'reservations\.overview\.step\.[^.]+' => 'resources/js/Components/Reservations/useReservationStepLabel.ts',
    'reservations\.period_filter\.(?:late|open|stale)' => 'resources/js/Pages/Admin/Reservations/IndexReservation.vue',
    'responsibilities\.duty\.via_(?:duty_type|institution)' => 'resources/js/Features/Admin/Responsibilities/DutyResponsibilitiesSection.vue',
    'responsibilities\.matrix\.(?:abilities|resources|scopes)\.[^.]+' => 'app/Support/Activity/ActivitySubject.php',
    'responsibilities\.purposes\.(?:member_registration\.drives|member_registration\.label|reservation_handling\.drives|reservation_handling\.label|student_rep_coordination\.drives|student_rep_coordination\.label|student_representation\.drives|student_representation\.label|survey_approval\.drives|survey_approval\.label)' => 'app/Enums/ResponsibilityPurpose.php',
    'responsibilities\.scopes\.(?:institution|institution_type|tenant)' => 'app/Enums/ResponsibilityScope.php',
    'responsibilities\.sheet\.institution_(?:change|type)' => 'resources/js/Features/Admin/Responsibilities/ResponsibilityGrants.vue',
    'rich-content\.category_(?:embed|media|section|special|text)' => 'resources/js/Components/RichContent/BlockPickerDialog.vue',
    'rich-content\.width_(?:content|full|prose|wide)' => 'resources/js/Components/RichContent/Editor/RCWidthPicker.vue',
    'season\.greeting_email\.(?:action|action_hung|invitation|invitation_hung)' => 'app/Notifications/SeasonGreetingNotification.php',
    'season\.settings\.(?:ends_on|ornament_adjust_minutes|ornament_cooldown_hours|starts_on|tree_locks_on)' => 'resources/js/Pages/Admin/Settings/EditSeasonSettings.vue',
    'season\.tree\.(?:cord_(?:beads|candy|gold|ribbon|twine)|finish_(?:crystal|gilded|plywood|porcelain|stained-glass))' => 'resources/js/Features/Admin/Seasons/tree/panel/OrnamentLooks.vue',
    'season\.tree\.(?:kind|desc|hung)_[^.]+' => 'resources/js/Features/Admin/Seasons/tree/ornament/ornamentText.ts',
    'season\.tree\.border_(?:fir|gilded|juosta|snow|straw)' => 'resources/js/Features/Admin/Seasons/tree/ornament/OrnamentDialog.vue',
    'season\.tree\.category_(?:classic|historic)' => 'resources/js/Features/Admin/Seasons/tree/panel/OrnamentChooser.vue',
    'season\.tree\.look_(?:cord|finish)' => 'resources/js/Features/Admin/Seasons/tree/panel/OrnamentLooks.vue',
    'season\.tree\.swatch_[^.]+' => 'resources/js/Features/Admin/Seasons/tree/panel/BulbSwatches.vue',
    'season\.tree\.tier_(?:everyone|padalinys|personal)' => 'resources/js/Features/Admin/Seasons/tree/panel/tierText.ts',
    'season\.tree\.tier_(?:padalinys_tasks|personal_tasks)' => 'resources/js/Features/Admin/Seasons/tree/panel/TierTasksLink.vue',
    'settings\.atstovavimas_settings\.counted_scopes\.(?:international|national|vu|vusa)' => 'resources/js/Pages/Admin/Settings/EditAtstovavimasSettings.vue',
    'settings\.key_expiry\.(?:microsoft_login|sharepoint)_hint' => 'resources/js/Pages/Admin/Settings/EditKeyExpirySettings.vue',
    'settings\.purposes\.duty_types\.(?:coordinator\.drives|coordinator\.label|curator\.drives|curator\.label|integration_coordinator\.drives|integration_coordinator\.label)' => 'app/Enums/SystemDutyType.php',
    'shell\.palette\.personal_(?:assigned|duty|followed)' => 'resources/js/Components/CommandPalette/PaletteResults.vue',
    'sistema\.maintenance\.actions\.[^.]+\.(?:label|description)' => 'resources/js/Pages/Admin/SystemStatus.vue',
    'sistema\.overview\.(?:checks|statuses)\.[^.]+' => 'resources/js/Pages/Admin/Dashboard/ShowSistema.vue',
    'study_levels\.all\.(?:BA|INTEGRATED_STUDIES|MA|PHD|PROFESSIONAL_PEDAGOGY)' => 'app/Actions/Dutiables/BuildDutiableTimeline.php',
    'study_levels\.level\.(?:BA|INTEGRATED_STUDIES|MA|MINOR_STUDIES|PHD|PROFESSIONAL_PEDAGOGY)' => 'resources/js/Utils/studyLevels.ts',
    'surveys\.comparison\.(?:marks|parts)\.[^.]+' => 'resources/js/Features/Admin/Surveys/comparison/SurveyComparisonChanges.vue',
    'surveys\.comparison\.(?:questions|sections)_(?:added|changed|moved|removed)' => 'resources/js/Features/Admin/Surveys/comparison/comparisonSummary.ts',
    'surveys\.flow\.operators\.[^.]+' => 'resources/js/Features/Admin/Surveys/surveyFlow.ts',
    'surveys\.question_type\.[^.]+' => 'app/Enums/SurveyQuestionType.php',
    'surveys\.results\.(?:changed|unreachable)' => 'app/Http/Controllers/Api/Admin/SurveyResultApiController.php',
    'surveys\.scales\.(?:(?:agreement|frequency|quality|satisfaction)\.(?:name|[1-5])|no_opinion)' => 'app/Enums/SurveyScale.php',
    'surveys\.template\.kind_description\.(?:question|section|survey)' => 'resources/js/Pages/Admin/Surveys/CreateSurveyTemplate.vue',
    'surveys\.validation\.(?:duplicate_(?:branch|key|titles)|earlier_question|invalid_(?:decider|operator|rule_value)|later_section|options_required|row_required|rows_required|too_many_questions|unexpected_row|unknown_option)' => 'app/Http/Requests/Concerns/ValidatesSurveyTree.php',
    'svetaine\.overview\.traffic\.(?:down|flat|up)' => 'resources/js/Pages/Admin/Dashboard/ShowSvetaine.vue',
    'tasks\.collection\.types\.(?:agenda_completion|agenda_creation|approval|manual|periodicity_gap|pickup|return)' => 'resources/js/Pages/Admin/Tasks/IndexTask.vue',
    'tutorials\.admin_home\.[^.]+\.(?:title|description)' => 'resources/js/Pages/Admin/ShowAdminHome.vue',
    'types\.(?:dutyType\.example|dutyType\.lead|institutionType\.example|institutionType\.lead)' => 'resources/js/Components/AdminForms/TypeForm.vue',
    'visak\.gantt\.group_by_(?:options\.none|options\.tenant|options\.type|options\.upcoming|short\.none|short\.tenant|short\.type|short\.upcoming)' => 'resources/js/Components/Graphs/GanttGroupByMenu.vue',
    'visak\.gantt\.row_date\.(?:check_in_end|last_activity|last_meeting|next_meeting)' => 'resources/js/Components/Graphs/MeetingsGantt.vue',
    'visak\.gantt\.sort_by_(?:options\.last_activity|options\.last_meeting|options\.name|options\.next_meeting|short\.last_activity|short\.last_meeting|short\.name|short\.next_meeting)' => 'resources/js/Components/Graphs/GanttSortMenu.vue',
    'visak\.gantt\.upcoming_groups\.(?:later|next_week|no_info|past|this_month|this_week)' => 'resources/js/Components/Graphs/composables/useGanttLayout.ts',
    'visak\.gantt\.vacation\.(?:easter|other|summer|winter)' => 'resources/js/Components/Graphs/renderers/renderVacations.ts',
    'visak\.institution_summary\.(?:last_meeting|last_meeting_was|no_meeting_until|scheduled_meeting)' => 'resources/js/Components/Institutions/institutionActivity.ts',
    'visak\.statistics\.export\.columns\.[^.]+' => 'app/Exports/TenantStatisticsExport.php',
    'visak\.statistics\.panels\.profile\.(?:active|aligned|filled|met)' => 'resources/js/Features/Admin/VisakStatistics/unitProfile.ts',
    'visak\.statistics\.panels\.status\.(?:down|flat|up)' => 'resources/js/Features/Admin/VisakStatistics/InstitutionStatusTrendPanel.vue',
    'visak\.statistics\.panels\.template\.(?:accepted|aligned|bad|considered|decision|differs|good|listed|mid|open|plain|students|unit|unknown|vote\.(?:bad|good|mid)|waiting)' => 'resources/js/Features/Admin/VisakStatistics/AgendaTemplatePanel.vue',
    'visak\.statistics\.panels\.votes\.(?:bad|good|mid)' => 'resources/js/Features/Admin/VisakStatistics/VotesPanel.vue',
    'visak\.statistics\.part\.(?:autumn|spring|whole)' => 'resources/js/Features/Admin/VisakStatistics/StatisticsFilterBar.vue',
    'visak\.statistics\.term\.(?:compare\.(?:early|info|title|title_one)|ended\.(?:info|title)|facts\.(?:busiest|filled|first|institutions|last|lost|matched|meetings|people|silent|unfilled|vacant|votes)|next\.(?:done|title)|silent\.info)' => 'resources/js/Features/Admin/VisakStatistics/term/termSteps.ts',
    'visak\.statistics\.term\.(?:names\.(?:start|whole|silent|ended|compare|next)|endings\.(?:bad|good|mid|none|open))' => 'resources/js/Features/Admin/VisakStatistics/term/TermStory.vue',
];

/** @return array<string, list<string>> */
function auditedTranslationKeys(): array
{
    $excluded = [
        'entities' => true, // Entity metadata and audit fields are selected by model and attribute.
        'validation' => true, // Laravel selects messages by validation rule and field.
        'auth' => true, // Laravel selects messages by authentication outcome.
        'passwords' => true, // The password broker returns translation keys.
        'pagination' => true, // Laravel's pagination views resolve these keys.
    ];

    $keys = [];

    foreach (['lt', 'en'] as $locale) {
        foreach (['admin', 'public', 'shared'] as $area) {
            $path = "lang/{$area}/{$locale}.json";
            foreach (array_keys(json_decode(file_get_contents(base_path($path)), true, flags: JSON_THROW_ON_ERROR)) as $key) {
                $keys[$key][] = $path;
            }

            foreach (glob(base_path("lang/{$area}/{$locale}/*.php")) ?: [] as $file) {
                $group = pathinfo($file, PATHINFO_FILENAME);
                if (isset($excluded[$group])) {
                    continue;
                }

                foreach (array_keys(Arr::dot(require $file, "{$group}.")) as $key) {
                    $keys[$key][] = "lang/{$area}/{$locale}/{$group}.php";
                }
            }
        }
    }

    return $keys;
}

/** @return iterable<string, string> */
function translationAuditSources(): iterable
{
    $roots = ['resources/js', 'app', 'resources/views', 'config', 'database', 'routes', 'bootstrap', '.storybook', 'vite-plugins', 'docs'];
    $ignored = ['bootstrap/cache', 'bootstrap/icons', 'bootstrap/ssr', 'docs/.vitepress/cache', 'docs/.vitepress/dist', '.storybook/vitest.setup.ts', 'database/seeders/RichContentDemoPagesSeeder.php', 'app/Services/Typesense/TypesenseStopWords.php'];
    $extensions = ['php', 'vue', 'ts', 'tsx', 'js', 'jsx', 'mjs', 'cjs', 'json', 'md', 'html', 'yaml', 'yml', 'sql', 'css', 'typ'];
    $rootLength = strlen(base_path()) + 1;

    foreach ($roots as $root) {
        $directory = new RecursiveDirectoryIterator(base_path($root), FilesystemIterator::SKIP_DOTS);
        $files = new RecursiveCallbackFilterIterator($directory, fn (SplFileInfo $file): bool => ! $file->isLink()
            && ! in_array(substr($file->getPathname(), $rootLength), $ignored, true)
            && ! in_array($file->getFilename(), ['__tests__', 'mocks', 'tests', 'node_modules'], true)
            && ! preg_match('/\.(?:test|spec)\.[^.]+$/', $file->getFilename()));

        foreach (new RecursiveIteratorIterator($files) as $file) {
            if ($file->isFile() && in_array($file->getExtension(), $extensions, true)) {
                yield substr($file->getPathname(), $rootLength) => file_get_contents($file->getPathname());
            }
        }
    }
}

function decodeTranslationLiteral(string $literal): string
{
    if (str_contains($literal, '\\')) {
        $literal = preg_replace_callback(
            <<<'REGEX'
            ~\\(?:u\{([\da-fA-F]+)\}|u([\da-fA-F]{4})|x([\da-fA-F]{2})|(['"`\\/nrt]))~
            REGEX,
            static fn (array $escape): string => match ($escape[4] ?? '') {
                'n' => "\n",
                'r' => "\r",
                't' => "\t",
                '' => (string) mb_chr((int) hexdec($escape[1] ?: $escape[2] ?: $escape[3]), 'UTF-8'),
                default => $escape[4],
            },
            $literal,
        );
    }

    return html_entity_decode($literal, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

test('every translation key is used by a source file or a runtime lookup', function (): void {
    $keys = auditedTranslationKeys();
    $unused = $keys;
    $problems = [];

    foreach (RUNTIME_TRANSLATION_KEYS as $pattern => $builder) {
        if (! is_file(base_path($builder))) {
            $problems[] = "Missing translation source for {$pattern}: {$builder}";
        }

        $matches = preg_grep('~\A(?:'.$pattern.')\z~u', array_keys($keys)) ?: [];
        if ($matches === []) {
            $problems[] = "Runtime translation pattern matches no keys: {$pattern} ({$builder})";
        }

        foreach ($matches as $key) {
            unset($unused[$key]);
        }
    }

    $multilineKeys = array_filter(array_keys($unused), static fn (string $key): bool => str_contains($key, "\n"));
    $translationCall = '(?:\$t(?:Choice)?|\b(?:__|trans(?:_choice|Choice)?|wTrans(?:Choice)?))\(\s*';
    // Look ahead at each quote so literals nested inside Vue attributes are visible.
    $quotedLiteral = <<<'REGEX'
        (['"`])((?:\\.|(?!\1)[^\\\r\n])*+)\1
        REGEX;

    foreach (translationAuditSources() as $path => $source) {
        // Sample labels in stories and docs are plain text; only a translation call there is a use.
        $isSample = preg_match('~^docs/|\.stories\.ts$~', $path) === 1;
        $pattern = $isSample ? '~'.$translationCall.$quotedLiteral.'~' : '~(?='.$quotedLiteral.')~';

        preg_match_all($pattern, $source, $literals);
        foreach ($literals[2] as $literal) {
            unset($unused[$literal]);
            if (strpbrk($literal, '\\&') !== false) {
                unset($unused[decodeTranslationLiteral($literal)]);
            }
        }

        foreach ($multilineKeys as $key) {
            $quoted = preg_quote($key, '~');
            $prefix = $isSample ? $translationCall : '';
            if (preg_match('~'.$prefix.'([\'\"`])'.$quoted.'\1~', $source)) {
                unset($unused[$key]);
            }
        }
    }

    ksort($unused);
    foreach ($unused as $key => $paths) {
        $problems[] = 'Unused translation key '.json_encode($key, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).' in '.implode(', ', $paths);
    }

    expect($problems)->toBeEmpty(implode("\n", $problems));
});
