<?php

return [
    'title' => 'Surveys',
    'question_bank' => 'Question bank',
    'default_group' => 'Questions',

    'status' => [
        'draft' => 'Draft',
        'pending_approval' => 'Pending approval',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'active' => 'Running',
        'closed' => 'Closed',
    ],

    'question_type' => [
        'short_text' => 'Short text',
        'long_text' => 'Long text',
        'list' => 'Single choice',
        'multiple_choice' => 'Multiple choice',
        'five_point' => 'Rating 1–5',
    ],

    'fields' => [
        'status' => 'Status',
        'name' => 'Title',
        'description' => 'Description',
        'welcome_text' => 'Welcome text',
        'starts_at' => 'Starts',
        'ends_at' => 'Ends',
        'is_anonymous' => 'Anonymous survey',
        'tenant' => 'Unit',
        'group_name' => 'Question group',
        'title' => 'Question code',
        'type' => 'Type',
        'question' => 'Question',
        'help' => 'Help text',
        'is_required' => 'Required',
        'options' => 'Answer options',
        'option_code' => 'Code',
        'option_label' => 'Label',
        'is_active' => 'Active',
    ],

    'global_template' => 'Shared',

    'helpers' => [
        'anonymous' => 'LimeSurvey will not store a link between a response and the respondent.',
        'question_code' => 'Short code used as the LimeSurvey result column (e.g. Q01).',
        'no_questions_yet' => 'No questions yet. Add one from the bank or write a new one.',
        'locked' => 'You can edit questions while the survey is a draft or has been rejected.',
        'global_template' => 'Leave empty to make the template available to every unit.',
    ],

    'sections' => [
        'questions' => 'Questions',
        'approval' => 'Approval',
        'limesurvey' => 'LimeSurvey',
    ],

    'actions' => [
        'create' => 'New survey',
        'add_question' => 'Add question',
        'add_from_template' => 'Add from bank',
        'save_questions' => 'Save questions',
        'request_approval' => 'Submit for approval',
        'resync' => 'Refresh from LimeSurvey',
        'retry_publish' => 'Retry publishing',
        'open_survey' => 'Open survey',
        'add_option' => 'Add option',
    ],

    'limesurvey' => [
        'not_configured' => 'The LimeSurvey integration is not configured.',
        'not_published' => 'This survey has not been published to LimeSurvey yet.',
        'survey_id' => 'LimeSurvey ID',
        'public_url' => 'Public link',
        'sync_status' => 'Sync status',
        'last_synced' => 'Last refreshed',
        'completed' => 'Completed',
        'incomplete' => 'Started',
        'full' => 'Total',
        'locked_notice' => 'The questions are locked after publishing.',
    ],

    'validation' => [
        'template_unavailable' => 'This question template is unavailable for your survey.',
        'move_template_unavailable' => 'The survey uses question templates that the selected unit cannot use.',
        'list_option_code_length' => 'Single-choice answer codes can have up to 5 characters.',
        'duplicate_option_codes' => 'Use a different code for each answer to this question.',
        'duplicate_titles' => 'Question codes must be unique.',
        'options_required' => 'This question type needs at least one answer option.',
    ],

    'flash' => [
        'no_approver' => 'Nobody else in the unit can review this survey.',
        'cannot_decide' => 'You cannot make a decision on this survey right now.',
        'created' => 'Survey created.',
        'updated' => 'Survey updated.',
        'deleted' => 'Survey deleted.',
        'questions_saved' => 'Questions saved.',
        'approval_requested' => 'Survey submitted for approval.',
        'no_questions' => 'Add at least one question before submitting the survey.',
        'publish_queued' => 'Publishing has been queued.',
        'stats_queued' => 'Statistics refresh has been queued.',
        'template_created' => 'Question template created.',
        'template_updated' => 'Question template updated.',
        'template_deleted' => 'Question template deleted.',
    ],
    'publish_errors' => [
        'not_configured' => 'LimeSurvey is not connected.',
        'no_questions' => 'The survey has no questions.',
        'already_ended' => 'The survey\'s end date has already passed.',
    ],
];
