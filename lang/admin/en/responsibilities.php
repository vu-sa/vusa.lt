<?php

return [
    'label' => 'Responsibilities',

    'entity' => [
        'singular' => 'Responsibility',
        'plural' => 'Responsibilities',
    ],

    'purposes' => [
        'survey_approval' => [
            'label' => 'Survey approval',
            'drives' => 'Current holders receive surveys from the tenant and decide whether to approve them. Authors and submitters sit out the decision.',
        ],
        'reservation_handling' => [
            'label' => 'Reservation handling',
            'drives' => 'Who receives reservation approval requests and outstanding review tasks, and appears as the current resource contact. Decisions require separate permissions.',
        ],
        'student_representation' => [
            'label' => 'Student representation',
            'drives' => 'Its holders count as student representatives: they are listed in meetings, receive tasks when the institution has no secretary, get activity requests and count in the representative metrics.',
        ],
        'student_rep_coordination' => [
            'label' => 'Student representative coordination',
            'drives' => 'Representatives in VU bodies turn to its holders; they are notified about registrations and meetings, and emails are signed in their name.',
        ],
        'member_registration' => [
            'label' => 'Member registration',
            'drives' => 'Its holders receive new member registrations in their tenant and may read them.',
        ],
    ],

    'scopes' => [
        'tenant' => 'Whole tenant',
        'own_tenant' => 'Own tenant',
        'institution_type' => 'Institution type',
        'institution' => 'Institution',
    ],

    'index' => [
        'lead' => 'A responsibility says what a duty does and grants the permissions that work needs. Give it to a duty, a duty type or a whole institution.',
        'purpose' => 'System purpose',
        'access_only' => 'Access',
        'sort_purpose' => 'With a purpose first',
        'sort_people' => 'Most people',
        'permissions' => ':count permission|:count permissions',
        'duties' => ':count duty|:count duties',
        'people' => ':count person|:count people',
    ],

    'form' => [
        'title_hint' => 'Shown in lists and on the duty page.',
        'title_example' => 'e.g. Communication',
        'description_hint' => 'This text is shown to people who hold this responsibility.',
        'purpose_note' => 'This responsibility fulfils the system purpose ":purpose". You change that under Settings → System purposes.',
    ],

    'page' => [
        'purpose_settings' => 'Change in settings',
        'gaps' => ':count duty lacks permissions this work needs.|:count duties lack permissions this work needs.',
        'super_admin' => 'The super admin can do everything; there is nothing to change here.',
        'delete_description' => 'It is taken from every duty it was given to, and their holders lose its permissions.',
    ],

    'tabs' => [
        'permissions' => 'Permissions',
        'grants' => 'Granted to',
        'people' => 'People',
        'delegation' => 'Delegation',
    ],

    'facts' => [
        'permissions' => 'Permissions',
        'duties' => 'Duties',
        'people' => 'People now',
    ],

    'matrix' => [
        'intro' => 'For each action, choose where it applies: own records, the whole tenant or everywhere. Locked actions are available without a responsibility. The matrix shows who can use them.',
        'search' => 'Search areas',
        'only_granted' => 'Granted only',
        'nothing_found' => 'No such areas.',
        'everyone' => 'Every member',
        'pilot_members' => 'Pilot members',
        'not_applicable' => 'Not applicable',
        'discard' => 'Discard',
        'changes' => ':added added, :removed removed|:added added, :removed removed',
        'legacy_title' => 'Old permissions',
        'legacy_description' => 'The system no longer checks these. They stay until an administrator removes them.',
        'abilities' => [
            'read' => 'View',
            'create' => 'Create',
            'update' => 'Edit',
            'delete' => 'Move to trash',
            'forceDelete' => 'Delete permanently',
            'delete_permanent' => 'Delete permanently',
            'delete_permanent_hint' => 'no trash – gone immediately',
        ],
        'scopes' => [
            'own' => 'Own',
            'padalinys' => 'In tenant',
            'all' => 'Everywhere',
        ],
        'resources' => [
            'learningSteps' => 'Learning steps',
            'knowledgeItems' => 'Wiki entries',
            'settings' => 'Settings',
        ],
    ],

    'grants' => [
        'intro' => 'Most often you give a responsibility to a duty. Duties can inherit responsibilities from their type or institution unless they have an exemption.',
        'duties' => 'Duties',
        'duties_empty' => 'Not given to any duty directly.',
        'duty_types' => 'Duty types',
        'duty_types_hint' => 'Every duty of this type receives the responsibility automatically.',
        'duty_types_empty' => 'Not given to any type.',
        'institutions' => 'Institutions',
        'institutions_hint' => 'Rare: every duty in the institution receives the responsibility, e.g. everyone in the Central office.',
        'institutions_empty' => 'Not granted to any institution.',
        'exemptions' => 'Exemptions',
        'exemptions_hint' => 'These duties do not receive the responsibility from their type or institution.',
        'add' => 'Grant',
        'add_type' => 'Give to a type',
        'add_institution' => 'Give to an institution',
        'remove' => 'Take away',
        'remove_confirm' => 'Take the responsibility away from ":name"?',
        'remove_description' => 'Everyone who gets it only through this grant loses its permissions.',
        'holders' => ':count holder|:count holders',
        'reaches' => 'Reaches :count duty|Reaches :count duties',
        'missing' => 'This work also needs: :permissions',
        'sheet_title' => 'Give the responsibility',
        'sheet_description' => 'Choose who receives this responsibility and its permissions.',
        'to' => 'To',
        'to_duty' => 'A duty',
        'to_duty_type' => 'A type',
        'to_institution' => 'An institution',
        'duty_type' => 'Duty type',
        'institution' => 'Institution',
        'scope_hint' => 'What the duty is responsible for: a more specific grant overrides a broader one.',
        'own_tenant_hint' => "Each duty is responsible for its own institution's tenant.",
        'institution_tenant_hint' => "The institution's duties are responsible for its tenant.",
        'users' => 'Users',
        'users_hint' => 'The old way: the responsibility is given to the user themselves, not to a duty. It applies in every tenant they hold a duty in, so give it to a duty instead and take it away here.',
        'users_super_admin_hint' => 'A member is made a super admin in the “Access” section of their page.',
        'applies_in' => 'Applies in:',
        'no_current_duties' => 'No current duties',
        'submit' => 'Grant',
    ],

    'people' => [
        'title' => 'People now',
        'description' => 'Everyone currently holding a duty with this responsibility.',
        'empty' => 'Nobody holds this responsibility right now.',
    ],

    'delegation' => [
        'title' => 'May assign duty types',
        'description' => 'Holders of this responsibility may put the checked types on duties in the duty form.',
    ],

    'duty' => [
        'exempt' => 'Don\'t apply',
        'not_applied' => 'Not applied',
        'unexempt' => 'Apply again',
        'title' => 'Responsibilities',
        'description' => 'What this duty does. Responsibilities also grant the permissions that work needs.',
        'remove_confirm' => 'Remove the responsibility “:name”?',
        'toggle' => 'Description: :name',
        'via_duty_type' => 'Via the type ":name"',
        'via_institution' => 'Via the institution ":name"',
    ],

    'sheet' => [
        'description' => 'The duty\'s holders receive the responsibility and its permissions. When it has a system purpose, say what they are responsible for.',
        'responsibility' => 'Responsibility',
        'only_yours' => 'You can only give responsibilities you hold yourself.',
        'scope' => 'For',
        'tenant' => 'Tenant',
        'institution_type' => 'Institution type',
        'type' => 'Institution type',
        'institution' => 'Institution',
        'institution_pick' => 'Choose an institution',
        'institution_change' => 'Change',
    ],

    'attention' => [
        'no_coordinator' => 'Tenants without a student representative coordinator',
        'no_coordinator_empty' => 'Every tenant has a student representative coordinator',
        'no_coordinator_hint' => 'Representatives here have nobody to turn to, and registration notifications reach no one. Give the coordination responsibility to the coordinator\'s duty.',
    ],

    'spotlight' => [
        'title' => 'Roles are now responsibilities',
        'body' => 'Say here what the duty does. A responsibility grants its permissions too, so there are no separate roles any more.',
    ],

    'messages' => [
        'added' => 'Responsibility given.',
        'removed' => 'Responsibility taken away.',
        'permissions_saved' => 'Permissions saved: :added added, :removed removed.',
        'minimum_unmet' => 'Some duties now lack permissions this work needs.',
        'purpose_blocks_delete' => 'This responsibility cannot be deleted: it fulfils the system purpose ":purpose". Move the purpose under Settings → System purposes first.',
        'list_blocks_delete' => 'This responsibility cannot be deleted: the mailing lists :lists take people by it.',
    ],

    'validation' => [
        'not_inherited' => 'This duty does not inherit this responsibility.',
        'no_exemption' => 'This duty has no exemption for this responsibility.',
        'merge_exemption_conflict' => 'Merging these duties would let a direct grant bypass an inheritance exemption.',
        'not_grantable' => 'You cannot grant this responsibility: only its holders or members who manage responsibilities can.',
        'scope_not_allowed' => 'This responsibility cannot be assigned that way.',
        'target_out_of_reach' => 'You cannot manage this tenant, institution or type.',
        'not_type_grantable' => 'This responsibility can’t be given to a duty type: a responsibility given to a type can’t hold “Everywhere” or “Delete permanently” permissions (:permissions). Give it to the duties one by one instead.',
        'type_granted_role' => 'Duty types receive this responsibility, so it can’t hold “Everywhere” or “Delete permanently” permissions (:permissions). Remove the type grants first, or leave these permissions out.',
        'self_lockout' => 'This would take away your own ability to manage responsibilities. Ask another administrator.',
    ],
];
