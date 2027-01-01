export enum AcademicPosition {
    Professor = 'professor',
    AssociateProfessor = 'associate_professor',
    Assistant = 'assistant',
    JuniorAssistant = 'junior_assistant',
    SeniorLecturer = 'senior_lecturer',
    Lecturer = 'lecturer',
    ChiefResearcher = 'chief_researcher',
    SeniorResearcher = 'senior_researcher',
    Researcher = 'researcher',
    JuniorResearcher = 'junior_researcher',
}
export enum ActionType {
    Manual = 'manual',
    Approval = 'approval',
    Pickup = 'pickup',
    Return = 'return',
    AgendaCreation = 'agenda_creation',
    AgendaCompletion = 'agenda_completion',
    PeriodicityGap = 'periodicity_gap',
}
export enum ActivityRequestSkipReason {
    NotAllowed = 'not_allowed',
    NoRecipients = 'no_recipients',
    NoRepresentativeDuties = 'no_representative_duties',
    NoPeriod = 'no_period',
    InactiveInstitution = 'inactive_institution',
    UpcomingMeeting = 'upcoming_meeting',
    RecentActivity = 'recent_activity',
    NoRecordedMeetings = 'no_recorded_meetings',
    NoRecordedMeetingsAskActivity = 'no_recorded_meetings_ask_activity',
    RecordsComplete = 'records_complete',
    CheckInActive = 'check_in_active',
    AlreadyAsked = 'already_asked',
}
export enum AgendaItemTemplate {
    StaffEvaluation = 'staff_evaluation',
    StudentRequest = 'student_request',
}
export enum AgendaItemType {
    Voting = 'voting',
    Informational = 'informational',
    Deferred = 'deferred',
    Break = 'break',
    Withdrawn = 'withdrawn',
}
export enum AllowedFileablesEnum {
    DUTY = 'Duty',
    INSTITUTION = 'Institution',
    MEETING = 'Meeting',
    TRAINING = 'Training',
}
export enum AnimationPace {
    SAVING = 'saving',
    SMOOTH = 'smooth',
}
export enum AppBackground {
    AUTO = 'auto',
    PLAIN = 'plain',
    WINTER = 'winter',
}
export enum AppPrecipitation {
    OFF = 'off',
    WEATHER = 'weather',
    SNOW = 'snow',
}
export enum ApprovalDecision {
    Approved = 'approved',
    Rejected = 'rejected',
    Cancelled = 'cancelled',
}
export enum CRUDEnum {
    CREATE = 'create',
    READ = 'read',
    UPDATE = 'update',
    DELETE = 'delete',
    FORCE_DELETE = 'forceDelete',
}
export enum CalendarHeroStyleEnum {
    CARD = 'card',
    SPLIT = 'split',
    MINIMAL = 'minimal',
}
export enum CommentKind {
    Comment = 'comment',
    Poll = 'poll',
    Topic = 'topic',
}
export enum ContentPartEnum {
    IMAGE_GRID = 'IMAGE_GRID',
    SHADCN_ACCORDION = 'SHADCN_ACCORDION',
    SHADCN_CARD = 'SHADCN_CARD',
    TIPTAP = 'TIPTAP',
    HERO = 'HERO',
    SPOTIFY_EMBED = 'SPOTIFY_EMBED',
    SOCIAL_EMBED = 'SOCIAL_EMBED',
    FLOW_GRAPH = 'FLOW_GRAPH',
    NUMBER_STAT_SECTION = 'NUMBER_STAT_SECTION',
    NEWS = 'NEWS',
    CALENDAR = 'CALENDAR',
    CONTENT_GRID = 'CONTENT_GRID',
    CAROUSEL_SLIDE_DECK = 'CAROUSEL_SLIDE_DECK',
    HERO_CAROUSEL = 'HERO_CAROUSEL',
    CARD_STACK = 'CARD_STACK',
    PHOTO_GALLERY = 'PHOTO_GALLERY',
    LINK_LIST = 'LINK_LIST',
    EVENT_LIST = 'EVENT_LIST',
    PERSON_QUOTE = 'PERSON_QUOTE',
    SECTION = 'SECTION',
    PROCESS_STEPS = 'PROCESS_STEPS',
    TIMETABLE = 'TIMETABLE',
    INSTITUTION_LIST = 'INSTITUTION_LIST',
    FORM = 'form',
}
export enum DegreeEnum {
    BA = 'BA',
    MA = 'MA',
    PHD = 'PHD',
    INTEGRATED_STUDIES = 'INTEGRATED_STUDIES',
    PROFESSIONAL_PEDAGOGY = 'PROFESSIONAL_PEDAGOGY',
    MINOR_STUDIES = 'MINOR_STUDIES',
    OTHER = 'OTHER',
}
export enum DocumentContentStatus {
    Extracted = 'extracted',
    NoText = 'no_text',
    Unsupported = 'unsupported',
    TooLarge = 'too_large',
    Failed = 'failed',
}
export enum DocumentStatus {
    Pending = 'pending',
    Published = 'published',
    Hidden = 'hidden',
}
export enum EmailDelivery {
    Immediate = 'immediate',
    Digest = 'digest',
    Off = 'off',
}
export enum FormOptionSource {
    Tenant = 'tenant',
    Institution = 'institution',
}
export enum GoalStatus {
    Planned = 'planned',
    InProgress = 'in_progress',
    Achieved = 'achieved',
    NotAchieved = 'not_achieved',
    Dropped = 'dropped',
}
export enum HeroHeight {
    LOW = 'low',
    MEDIUM = 'medium',
    HIGH = 'high',
}
export enum InstitutionActivityAnswer {
    Met = 'met',
    NotMet = 'not_met',
    NotMine = 'not_mine',
    Complete = 'complete',
}
export enum InstitutionActivityCampaign {
    ActivityConfirmation = 'activity_confirmation',
    MissingMeetings = 'missing_meetings',
}
export enum InstitutionActivityStatus {
    NoActivity = 'no_activity',
    Healthy = 'healthy',
    Approaching = 'approaching',
    Overdue = 'overdue',
    CoveredByUpcomingMeeting = 'covered_by_upcoming_meeting',
    CoveredByCheckIn = 'covered_by_check_in',
    RecentCheckIn = 'recent_check_in',
}
export enum InstitutionPeriodState {
    Met = 'met',
    DeclaredNone = 'declared_none',
    NoInfo = 'no_info',
}
export enum InstitutionRelationKind {
    Advisory = 'advisory',
    ApprovesComposition = 'approves_composition',
    ForwardsIssues = 'forwards_issues',
    Oversees = 'oversees',
    Cooperates = 'cooperates',
    Related = 'related',
}
export enum InstitutionScope {
    Vusa = 'vusa',
    University = 'vu',
    National = 'national',
    International = 'international',
}
export enum InstitutionTypeLinkScope {
    SameTenant = 'same_tenant',
    MainToUnits = 'main_to_units',
    AllTenants = 'all_tenants',
}
export enum KnowledgeItemKind {
    Term = 'term',
    Material = 'material',
}
export enum LearningAudienceType {
    Everyone = 'everyone',
    DutyType = 'duty_type',
    InstitutionType = 'institution_type',
    Responsibility = 'responsibility',
    Duty = 'duty',
    Institution = 'institution',
    Purpose = 'purpose',
}
export enum LearningImportance {
    Essential = 'essential',
    Recommended = 'recommended',
    Optional = 'optional',
}
export enum LearningProgressStatus {
    Done = 'done',
    Skipped = 'skipped',
}
export enum LearningStage {
    BeforeStart = 'before_start',
    FirstMonths = 'first_months',
    WholeTerm = 'whole_term',
    TermEnd = 'term_end',
}
export enum LearningStepArea {
    Platform = 'platform',
    Representation = 'representation',
}
export enum LearningStepKind {
    Action = 'action',
    MeetingPrep = 'meeting_prep',
}
export enum LocaleEnum {
    LT = 'lt',
    EN = 'en',
}
export enum LoginRecency {
    Week = 'week',
    Month = 'month',
    Stale = 'stale',
    Never = 'never',
}
export enum MailingListAddressMode {
    Holder = 'holder',
    DutyMailbox = 'duty_mailbox',
}
export enum MailingListMode {
    Unmanaged = 'unmanaged',
    Managed = 'managed',
}
export enum MailingListSourceType {
    Duty = 'duty',
    DutyType = 'duty_type',
    Institution = 'institution',
    InstitutionType = 'institution_type',
    Responsibility = 'responsibility',
    MailingList = 'mailing_list',
    Email = 'email',
}
export enum MailingListSyncStatus {
    Synced = 'synced',
    NeedsReview = 'needs_review',
    Failed = 'failed',
}
export enum MailingListTenantScope {
    All = 'all',
    Main = 'main',
    Padaliniai = 'padaliniai',
    Selected = 'selected',
}
export enum MeetingKind {
    Sitting = 'sitting',
    Assembly = 'assembly',
    Meeting = 'meeting',
    Conference = 'conference',
}
export enum MeetingType {
    InPerson = 'in-person',
    Remote = 'remote',
    Email = 'email',
}
export enum ModelEnum {
    AGENDA_ITEM = 'agenda_item',
    BANNER = 'banner',
    CALENDAR = 'calendar',
    COMMENT = 'comment',
    DOCUMENT = 'document',
    DUTIABLE = 'dutiable',
    DUTY = 'duty',
    DUTY_TYPE = 'duty_type',
    EVENT_TYPE = 'event_type',
    FILE = 'file',
    FORM = 'form',
    GOAL = 'goal',
    LEARNING_STEP = 'learning_step',
    KNOWLEDGE_ITEM = 'knowledge_item',
    INSTITUTION = 'institution',
    INSTITUTION_TYPE = 'institution_type',
    MAILING_LIST = 'mailing_list',
    MEETING = 'meeting',
    NAVIGATION = 'navigation',
    NEWS = 'news',
    QUICK_LINK = 'quick_link',
    PAGE = 'page',
    PERMISSION = 'permission',
    PROBLEM = 'problem',
    RELATIONSHIP = 'relationship',
    RESERVATION = 'reservation',
    RESERVATION_RESOURCE = 'reservation_resource',
    RESOURCE = 'resource',
    ROLE = 'role',
    STUDY_PROGRAM = 'study_program',
    STUDY_SET = 'study_set',
    SURVEY = 'survey',
    TAG = 'tag',
    TASK = 'task',
    TENANT = 'tenant',
    USER = 'user',
}
export enum NotificationCategory {
    Comment = 'comment',
    Task = 'task',
    Reservation = 'reservation',
    Meeting = 'meeting',
    Registration = 'registration',
    User = 'user',
    Duty = 'duty',
    System = 'system',
}
export enum NotificationType {
    TaskAssigned = 'task_assigned',
    TaskReminder = 'task_reminder',
    TaskOverdue = 'task_overdue',
    TaskAutoCompleted = 'task_auto_completed',
    MeetingReminder = 'meeting_reminder',
    InstitutionActivity = 'institution_activity',
    InstitutionActivityNotMine = 'institution_activity_not_mine',
    MeetingCreated = 'meeting_created',
    MeetingAgendaCompleted = 'meeting_agenda_completed',
    AgendaItemsWaiting = 'agenda_items_waiting',
    FollowedInstitutionActivity = 'followed_institution_activity',
    ApprovalRequested = 'approval_requested',
    ReservationStatusChanged = 'reservation_status_changed',
    AssignedToResource = 'assigned_to_resource',
    ReservationDraftItemTaken = 'reservation_draft_item_taken',
    CommentMention = 'comment_mention',
    CommentActivity = 'comment_activity',
    DutyExpiring = 'duty_expiring',
    AccessChanged = 'access_changed',
    MemberRegistration = 'member_registration',
    StudentRepRegistration = 'student_rep_registration',
    SupportRequestCreated = 'support_request_created',
    SupportRequestAssigned = 'support_request_assigned',
    SupportRequestInvolved = 'support_request_involved',
    SupportRequestStatusChanged = 'support_request_status_changed',
    KeyExpiring = 'key_expiring',
    SystemFailure = 'system_failure',
    SeasonGreeting = 'season_greeting',
    Welcome = 'welcome',
    TestPush = 'test_push',
}
export enum NotificationUrgency {
    Act = 'act',
    Know = 'know',
    Record = 'record',
    Onboarding = 'onboarding',
}
export enum PermissionScopeEnum {
    OWN = 'OWN',
    PADALINYS = 'PADALINYS',
    ALL = 'ALL',
}
export enum ReservationItemPeriod {
    Open = 'open',
    Late = 'late',
    Stale = 'stale',
}
export enum ResponsibilityPurpose {
    StudentRepresentation = 'student_representation',
    StudentRepCoordination = 'student_rep_coordination',
    MemberRegistration = 'member_registration',
    ReservationHandling = 'reservation_handling',
    SurveyApproval = 'survey_approval',
}
export enum ResponsibilityScope {
    Institution = 'institution',
    InstitutionType = 'institution_type',
    Tenant = 'tenant',
}
export enum SearchableModelEnum {
    NEWS = 'NEWS',
    PAGE = 'PAGE',
    DOCUMENT = 'DOCUMENT',
    CALENDAR = 'CALENDAR',
    PUBLIC_INSTITUTION = 'PUBLIC_INSTITUTION',
    PUBLIC_MEETING = 'PUBLIC_MEETING',
    PUBLIC_NEWS = 'PUBLIC_NEWS',
    PUBLIC_PAGE = 'PUBLIC_PAGE',
    MEETING = 'MEETING',
    AGENDA_ITEM = 'AGENDA_ITEM',
    RESOURCE = 'RESOURCE',
    INSTITUTION = 'INSTITUTION',
    USER = 'USER',
    DUTY = 'DUTY',
}
export enum SharepointConfigEnum {
    API_BASE_URL = 'API_BASE_URL',
    DEFAULT_TIMEOUT = 'DEFAULT_TIMEOUT',
    MAX_RETRIES = 'MAX_RETRIES',
    RETRY_DELAY_MS = 'RETRY_DELAY_MS',
    DEFAULT_BATCH_SIZE = 'DEFAULT_BATCH_SIZE',
}
export enum SharepointDownloadResult {
    Downloaded = 'downloaded',
    TooLarge = 'too_large',
    Empty = 'empty',
}
export enum SharepointFieldEnum {
    PADALINYS = 'PADALINYS',
    TITLE = 'TITLE',
    DATE = 'DATE',
    EFFECTIVE_DATE = 'EFFECTIVE_DATE',
    EXPIRATION_DATE = 'EXPIRATION_DATE',
    LANGUAGE = 'LANGUAGE',
    TURINYS = 'TURINYS',
    SUMMARY = 'SUMMARY',
}
export enum SharepointFolderEnum {
    GENERAL = 'GENERAL',
    PADALINIAI = 'PADALINIAI',
    INSTITUTIONS = 'INSTITUTIONS',
    MEETINGS = 'MEETINGS',
    TRAININGS = 'TRAININGS',
}
export enum SharepointPermissionTypeEnum {
    VIEW = 'VIEW',
    EDIT = 'EDIT',
    OWNER = 'OWNER',
}
export enum SharepointScopeEnum {
    ANONYMOUS = 'ANONYMOUS',
    ORGANIZATION = 'ORGANIZATION',
    USERS = 'USERS',
}
export enum StaffEvaluationProcedure {
    Attestation = 'attestation',
    Competition = 'competition',
}
export enum StudentRequestCategory {
    CourseCredit = 'course_credit',
    PracticeCredit = 'practice_credit',
    PracticeArrangement = 'practice_arrangement',
    IndividualPlan = 'individual_plan',
    ThesisChange = 'thesis_change',
    Other = 'other',
}
export enum StudyLanguage {
    Lithuanian = 'lt',
    English = 'en',
    Other = 'other',
}
export enum SupportRequestStatus {
    New = 'new',
    Reviewing = 'reviewing',
    Planned = 'planned',
    InProgress = 'in_progress',
    Done = 'done',
    Declined = 'declined',
}
export enum SupportRequestVisibility {
    Private = 'private',
    Roles = 'roles',
    Public = 'public',
}
export enum SurveyQuestionType {
    ShortText = 'short_text',
    LongText = 'long_text',
    SingleChoice = 'single_choice',
    Dropdown = 'dropdown',
    MultipleChoice = 'multiple_choice',
    YesNo = 'yes_no',
    FivePoint = 'five_point',
    Likert = 'likert',
    LikertMatrix = 'likert_matrix',
    Number = 'number',
    Date = 'date',
}
export enum SurveyScale {
    Agreement = 'agreement',
    Satisfaction = 'satisfaction',
    Frequency = 'frequency',
    Quality = 'quality',
}
export enum SurveyStatus {
    Draft = 'draft',
    PendingApproval = 'pending_approval',
    Approved = 'approved',
    Rejected = 'rejected',
    Active = 'active',
    Closed = 'closed',
}
export enum SurveyTemplateKind {
    Question = 'question',
    Section = 'section',
    Survey = 'survey',
}
export enum SystemDutyType {
    Coordinator = 'coordinator',
    Curator = 'curator',
    IntegrationCoordinator = 'integration_coordinator',
}
export enum SystemMaintenanceAction {
    RefreshPublicContent = 'refresh-public-content',
    ClearApplicationCache = 'clear-application-cache',
    RestartQueueWorkers = 'restart-queue-workers',
    SendTestMail = 'send-test-mail',
    SyncPublicSearch = 'sync-public-search',
    RefreshInstitutionActivity = 'refresh-institution-activity',
    SyncSharepointDocuments = 'sync-sharepoint-documents',
    ReindexSearch = 'reindex-search',
}
export enum TemplateFieldKind {
    Select = 'select',
    Text = 'text',
    Textarea = 'textarea',
}
export enum TenantType {
    Pagrindinis = 'pagrindinis',
    Padalinys = 'padalinys',
    Pkp = 'pkp',
}
export enum UserSearchPurpose {
    Problem = 'problem',
    DutyMember = 'duty-member',
    Involve = 'involve',
}
export enum VoteValue {
    Positive = 'positive',
    Negative = 'negative',
    Neutral = 'neutral',
}
