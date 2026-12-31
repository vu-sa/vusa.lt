<?php

/**
 * Activity Log Architecture Tests
 *
 * Enforces that every model opts into activity logging through
 * App\Models\Traits\LogsModelActivity rather than wiring up Spatie's
 * LogsActivity trait directly. The wrapper picks the correct
 * logFillable()/logUnguarded() strategy automatically -- using LogsActivity
 * directly reintroduces the "some models silently log nothing" bug the
 * wrapper exists to prevent (see LogsModelActivity::defaultActivitylogOptions).
 *
 * @see AGENTS.md for logging conventions
 */

use App\Models\Traits\LogsModelActivity;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

arch('only LogsModelActivity may use Spatie\'s LogsActivity trait directly')
    ->expect('App\Models')
    ->classes()
    ->not->toUse(LogsActivity::class)
    ->ignoring(LogsModelActivity::class);

/** Models that keep no history of their own, and why. */
const MODELS_WITHOUT_HISTORY = [
    // Keep their own author and date
    'Comment', 'CommentPollVote', 'CommentReaction', 'Task', 'InstitutionCheckIn', 'AgendaItemHandoff', 'InstitutionActivityRequest',
    // Logged on the record they belong to
    'Content', 'TenantHomepageContent', 'DutyName', 'InstitutionSecretary', 'KnowledgeItemSource', 'KnowledgeItemStructureNode',
    'KnowledgeItemSubject', 'LearningAudience', 'ResponsibilityExemption', 'ResponsibilityGrant', 'Taggable', 'Pivots\DutyDutyType',
    'Pivots\DutySuccession', 'Pivots\InstitutionInstitutionType', 'Pivots\InstitutionMeeting', 'Pivots\InstitutionSuccession', 'Pivots\ReservationUser', 'PublicUrl',
    'SurveyQuestion', 'SurveySection', 'SurveyTemplateVersion',
    // A person's own answers, choices and sign-in, which a history would keep after they are deleted
    'FieldResponse', 'Registration', 'InstitutionFollow', 'LearningProgress', 'UserMicrosoftIdentity', 'ReservationDraft',
    'ReservationDraftItem', 'ContentEditorDraft', 'PendingUpload', 'SeasonUnlock', 'TreeOrnament', 'TreeOrnamentHeart',
    // Written by the system or copied from elsewhere
    'Activity', 'DailyDeviceMetric', 'DailyListMetric', 'DocumentContent', 'File', 'FileableFile', 'InstitutionStatusSnapshot',
    'MailingListMember', 'MailingListMessage', 'NotificationDigestQueue', 'SharepointFolder',
    // Changed only in code
    'AdventDoor', 'ApprovalFlow', 'Emblem', 'Permission',
];

test('every model is logged or listed as having no history', function (): void {
    $path = dirname(__DIR__, 2).'/app/Models';
    $unlogged = [];

    foreach ([...glob("{$path}/*.php"), ...glob("{$path}/Pivots/*.php")] as $file) {
        $name = str_replace('/', '\\', substr($file, strlen($path) + 1, -4));

        if ($name !== 'Model' && ! in_array(LogsModelActivity::class, class_uses_recursive("App\\Models\\{$name}"), true)) {
            $unlogged[] = $name;
        }
    }

    // Both ways, so an entry goes once its model is logged or deleted.
    expect($unlogged)->toEqualCanonicalizing(MODELS_WITHOUT_HISTORY);
});
