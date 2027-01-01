<?php

namespace App\Support;

use App\Enums\ModelEnum;
use App\Models;
use App\Providers\AppServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Aliases stored in polymorphic `*_type` columns, registered in {@see AppServiceProvider::boot()}.
 *
 * Spelling is `Str::snake(class_basename())`, matching {@see ModelEnum} and the frontend.
 * Never re-spell an existing alias without a data migration — the alias *is* the stored value.
 * `requireMorphMap()` is deliberately off; the rest of the rules: `.ai/rules/support.md`.
 */
final class MorphMap
{
    /**
     * @var array<string, class-string<Model>>
     */
    public const array MAP = [
        'activity' => Models\Activity::class,
        'agenda_item' => Models\Pivots\AgendaItem::class,
        'agenda_item_handoff' => Models\AgendaItemHandoff::class,
        'agenda_item_note' => Models\AgendaItemNote::class,
        'approval' => Models\Approval::class,
        'approval_flow' => Models\ApprovalFlow::class,
        'banner' => Models\Banner::class,
        'cadence' => Models\Cadence::class,
        'cadence_start' => Models\CadenceStart::class,
        'calendar' => Models\Calendar::class,
        'comment' => Models\Comment::class,
        'comment_poll_vote' => Models\CommentPollVote::class,
        'comment_reaction' => Models\CommentReaction::class,
        'content' => Models\Content::class,
        'content_editor_draft' => Models\ContentEditorDraft::class,
        'content_part' => Models\ContentPart::class,
        'daily_device_metric' => Models\DailyDeviceMetric::class,
        'daily_list_metric' => Models\DailyListMetric::class,
        'document' => Models\Document::class,
        'document_content' => Models\DocumentContent::class,
        'dutiable' => Models\Pivots\Dutiable::class,
        'duty_succession' => Models\Pivots\DutySuccession::class,
        'institution_succession' => Models\Pivots\InstitutionSuccession::class,
        'duty' => Models\Duty::class,
        'duty_name' => Models\DutyName::class,
        'event_type' => Models\EventType::class,
        'field_response' => Models\FieldResponse::class,
        'file' => Models\File::class,
        'fileable_file' => Models\FileableFile::class,
        'form' => Models\Form::class,
        'form_field' => Models\FormField::class,
        'goal' => Models\Goal::class,
        'knowledge_item' => Models\KnowledgeItem::class,
        'learning_audience' => Models\LearningAudience::class,
        'knowledge_section' => Models\KnowledgeSection::class,
        'learning_step' => Models\LearningStep::class,
        'training' => Models\Training::class,
        'knowledge_item_source' => Models\KnowledgeItemSource::class,
        'knowledge_item_structure_node' => Models\KnowledgeItemStructureNode::class,
        'learning_progress' => Models\LearningProgress::class,
        'knowledge_item_subject' => Models\KnowledgeItemSubject::class,
        'institution' => Models\Institution::class,
        'institution_secretary' => Models\InstitutionSecretary::class,
        'institution_activity_request' => Models\InstitutionActivityRequest::class,
        'institution_check_in' => Models\InstitutionCheckIn::class,
        'institution_follow' => Models\InstitutionFollow::class,
        'institution_link' => Models\InstitutionLink::class,
        'institution_meeting' => Models\Pivots\InstitutionMeeting::class,
        'lecturer_review' => Models\LecturerReview::class,
        'mailing_list' => Models\MailingList::class,
        'mailing_list_exclusion' => Models\MailingListExclusion::class,
        'mailing_list_member' => Models\MailingListMember::class,
        'mailing_list_message' => Models\MailingListMessage::class,
        'mailing_list_source' => Models\MailingListSource::class,
        'meeting' => Models\Meeting::class,
        'navigation' => Models\Navigation::class,
        'news' => Models\News::class,
        'notification_digest_queue' => Models\NotificationDigestQueue::class,
        'page' => Models\Page::class,
        'pending_upload' => Models\PendingUpload::class,
        'permission' => Models\Permission::class,
        'problem' => Models\Problem::class,
        'problem_category' => Models\ProblemCategory::class,
        'public_url' => Models\PublicUrl::class,
        'quick_link' => Models\QuickLink::class,
        'registration' => Models\Registration::class,
        'institution_status_snapshot' => Models\InstitutionStatusSnapshot::class,
        'reservation' => Models\Reservation::class,
        'reservation_draft' => Models\ReservationDraft::class,
        'reservation_draft_item' => Models\ReservationDraftItem::class,
        'reservation_resource' => Models\Pivots\ReservationResource::class,
        'reservation_user' => Models\Pivots\ReservationUser::class,
        'resource' => Models\Resource::class,
        'resource_category' => Models\ResourceCategory::class,
        'responsibility_exemption' => Models\ResponsibilityExemption::class,
        'responsibility_grant' => Models\ResponsibilityGrant::class,
        'role' => Models\Role::class,
        'sharepoint_folder' => Models\SharepointFolder::class,
        'study_program' => Models\StudyProgram::class,
        'study_set' => Models\StudySet::class,
        'study_set_course' => Models\StudySetCourse::class,
        'support_request' => Models\SupportRequest::class,
        'support_request_area' => Models\SupportRequestArea::class,
        'support_request_type' => Models\SupportRequestType::class,
        'support_service' => Models\SupportService::class,
        'step' => Models\Step::class,
        'survey' => Models\Survey::class,
        'survey_question' => Models\SurveyQuestion::class,
        'survey_template' => Models\SurveyTemplate::class,
        'survey_template_version' => Models\SurveyTemplateVersion::class,
        'survey_section' => Models\SurveySection::class,
        'tag' => Models\Tag::class,
        'taggable' => Models\Taggable::class,
        'task' => Models\Task::class,
        'tenant' => Models\Tenant::class,
        'tenant_homepage_content' => Models\TenantHomepageContent::class,
        'tree_ornament' => Models\TreeOrnament::class,
        'tree_ornament_heart' => Models\TreeOrnamentHeart::class,
        'advent_door' => Models\AdventDoor::class,
        'emblem' => Models\Emblem::class,
        'season_unlock' => Models\SeasonUnlock::class,
        'institution_type' => Models\InstitutionType::class,
        'institution_type_link' => Models\InstitutionTypeLink::class,
        'duty_type' => Models\DutyType::class,
        'institution_institution_type' => Models\Pivots\InstitutionInstitutionType::class,
        'duty_duty_type' => Models\Pivots\DutyDutyType::class,
        'user' => Models\User::class,
        'user_microsoft_identity' => Models\UserMicrosoftIdentity::class,
        'vote' => Models\Vote::class,
    ];

    /**
     * Public search-index mirrors, which must resolve back to the record admins edit. A map is
     * keyed by alias and cannot hold two classes, so these override `getMorphClass()` instead.
     *
     * @var array<class-string, class-string>
     */
    public const array ALIASED_TO_PARENT = [
        Models\PublicInstitution::class => Models\Institution::class,
        Models\PublicNews::class => Models\News::class,
        Models\PublicPage::class => Models\Page::class,
        Models\PublicMeeting::class => Models\Meeting::class,
    ];

    /**
     * The alias a model is stored under — needed whenever a `*_type` column is compared or
     * written directly. Relationship queries (`whereHasMorph`, `morphTo`) need no change.
     *
     * @param  class-string  $class
     */
    public static function alias(string $class): string
    {
        return Relation::getMorphAlias($class);
    }

    /**
     * The class an alias resolves to, or null. Historic rows
     * can outlive theirs.
     *
     * @return class-string|null
     */
    public static function classFor(string $alias): ?string
    {
        $class = Relation::getMorphedModel($alias);

        return is_string($class) && class_exists($class) ? $class : null;
    }
}
