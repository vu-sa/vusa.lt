<?php

namespace App\Support;

use App\Models\AgendaItemNote;
use App\Models\Calendar;
use App\Models\ContentPart;
use App\Models\Document;
use App\Models\Duty;
use App\Models\EventType;
use App\Models\Form;
use App\Models\FormField;
use App\Models\Institution;
use App\Models\KnowledgeItem;
use App\Models\KnowledgeSection;
use App\Models\LearningStep;
use App\Models\LecturerReview;
use App\Models\Meeting;
use App\Models\News;
use App\Models\Page;
use App\Models\Pivots\Dutiable;
use App\Models\Pivots\ReservationResource;
use App\Models\Problem;
use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Models\Role;
use App\Models\StudyProgram;
use App\Models\StudySet;
use App\Models\StudySetCourse;
use App\Models\Survey;
use App\Models\Tenant;
use App\Models\Training;
use App\Models\User;
use App\Models\Vote;

/**
 * Extra typing hints for App\Services\ActivityChangeFormatter, for the cases
 * casts/heuristics can't infer on their own: rich-text/long-form columns
 * (which get a word diff rather than a flat before/after) and foreign-key
 * columns that should resolve to a display name rather than a raw id.
 *
 * Not meant to be exhaustive -- a model absent here still gets a sensible type
 * via ActivityChangeFormatter's cast/heuristic fallback chain. Extend as
 * models are added to the models covered by App\Support\Auditables.
 */
class ActivityFields
{
    /**
     * owner class => field => explicit type.
     *
     * @var array<class-string, array<string, string>>
     */
    public const OVERRIDES = [
        Role::class => ['description' => 'diff'],
        Problem::class => [
            'description' => 'diff',
            'solution' => 'diff',
            'steps_taken' => 'diff',
            'status' => 'enum',
        ],
        Survey::class => [
            'description' => 'diff',
            'welcome_text' => 'diff',
            'questions' => 'diff',
            'status' => 'enum',
        ],
        AgendaItemNote::class => [
            // Not 'diff': notes_html isn't translatable, so it doesn't need
            // Problem's raw-value logging fix, but it also hasn't been
            // exercised through diffDisplay() yet -- kept on the flat
            // "Content updated" placeholder until it has its own test pass.
            'notes_html' => 'rich',
        ],
        Calendar::class => ['description' => 'diff'],
        ContentPart::class => [
            // Excerpt, not the raw json_content it's derived from -- see
            // ContentPart::getContentSummaryAttribute(). Plain text already
            // (not HTML), see DIFF_HTML_SOURCED below.
            'content_summary' => 'diff',
            'options' => 'json',
        ],
        Vote::class => ['student_vote' => 'enum', 'decision' => 'enum', 'student_benefit' => 'enum'],
        Resource::class => ['description' => 'diff'],
        KnowledgeItem::class => ['summary' => 'diff', 'description' => 'diff'],
        KnowledgeSection::class => ['description' => 'diff'],
        LearningStep::class => ['description' => 'diff'],
        Training::class => ['description' => 'diff', 'links' => 'json'],
        StudyProgram::class => ['degree' => 'enum', 'languages' => 'enum'],
        StudySet::class => ['description' => 'diff'],
        StudySetCourse::class => ['semester' => 'enum'],
        LecturerReview::class => ['comment' => 'diff'],
        Form::class => ['description' => 'diff'],
        FormField::class => [
            'description' => 'diff',
            'type' => 'enum',
            'subtype' => 'enum',
            'options' => 'rich',
        ],
    ];

    /**
     * 'diff' fields whose stored value is HTML and therefore needs the
     * HTML-to-plain-text pipeline (Activity\ActivityValue::diffPlainText())
     * before diffing -- entity decoding, block-tag-to-space, strip_tags().
     * ContentPart::content_summary is deliberately absent: it is already
     * plain text via getSearchableContent(), and running entity-decoding
     * over it would silently rewrite a literal "&amp;" an author typed.
     *
     * @var array<class-string, list<string>>
     */
    public const DIFF_HTML_SOURCED = [
        Problem::class => ['description', 'solution', 'steps_taken'],
        Calendar::class => ['description'],
        Form::class => ['description'],
        KnowledgeItem::class => ['summary', 'description'],
        LearningStep::class => ['description'],
        Training::class => ['description'],
        FormField::class => ['description'],
    ];

    /**
     * owner class => field => [target class, display attribute].
     *
     * @var array<class-string, array<string, array{0: class-string, 1: string}>>
     */
    public const RELATIONS = [
        Problem::class => [
            'responsible_user_id' => [User::class, 'name'],
        ],
        Survey::class => [
            'submitted_by_id' => [User::class, 'name'],
        ],
        Duty::class => [
            'institution_id' => [Institution::class, 'name'],
        ],
        Document::class => [
            'institution_id' => [Institution::class, 'name'],
        ],
        News::class => [
            // PairTranslatedRecord::execute() runs on every News save and
            // otherwise leaves a bare numeric id in the feed.
            'other_lang_id' => [News::class, 'title'],
        ],
        Page::class => [
            'other_lang_id' => [Page::class, 'title'],
        ],
        Calendar::class => [
            'event_type_id' => [EventType::class, 'name'],
            'meeting_id' => [Meeting::class, 'title'],
        ],
        KnowledgeItem::class => [
            'knowledge_section_id' => [KnowledgeSection::class, 'title'],
        ],
        Resource::class => [
            'resource_category_id' => [ResourceCategory::class, 'name'],
        ],
        LecturerReview::class => [
            'study_set_course_id' => [StudySetCourse::class, 'name'],
        ],
        Dutiable::class => [
            'duty_id' => [Duty::class, 'name'],
        ],
        ReservationResource::class => [
            'resource_id' => [Resource::class, 'name'],
        ],
        Tenant::class => [
            'primary_institution_id' => [Institution::class, 'name'],
        ],
    ];

    /**
     * Field name => [target class, display attribute], applied regardless of
     * owner class -- 'tenant_id' means the same thing everywhere in this app.
     *
     * @var array<string, array{0: class-string, 1: string}>
     */
    public const GENERIC_RELATIONS = [
        'tenant_id' => [Tenant::class, 'shortname'],
    ];

    /**
     * Fields never worth diffing even though the model logs them (large
     * binary/JSON blobs, timestamps already excluded globally, internal ids).
     *
     * @var list<string>
     */
    public const HIDDEN_KEYS = ['id', 'tenant_id', 'updated_by'];

    public static function isHidden(string $ownerClass, string $key): bool
    {
        // A term's tenant is the one the person represents, not whose record it is.
        return in_array($key, self::HIDDEN_KEYS, true) && ! ($ownerClass === Dutiable::class && $key === 'tenant_id');
    }
}
