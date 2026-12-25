<?php

return [
    'academic_positions' => [
        'professor' => 'professor',
        'associate_professor' => 'associate professor',
        'assistant' => 'assistant',
        'junior_assistant' => 'junior assistant',
        'senior_lecturer' => 'senior lecturer',
        'lecturer' => 'lecturer',
        'chief_researcher' => 'chief researcher',
        'senior_researcher' => 'senior researcher',
        'researcher' => 'researcher',
        'junior_researcher' => 'junior researcher',
    ],
    'staff_evaluation' => [
        'label' => 'Staff attestation or competition',
        'title_hint' => 'The title is built from the name, position and procedure.',
        'title_example' => 'Minerva McGonagall — professor (attestation)',
        'public_title' => 'Closed item',
        'procedures' => [
            'attestation' => 'attestation',
            'competition' => 'competition for a position',
        ],
        'fields' => [
            'procedure' => ['label' => 'Procedure'],
            'position' => ['label' => 'Position'],
            'full_name' => [
                'label' => 'Full name',
                'help' => 'Full first and last name, without initials.',
            ],
            'student_opinion' => [
                'label' => 'Student opinion',
                'help' => 'Why students voted the way they did, especially if they voted against or abstained.',
            ],
            'student_grounds' => [
                'label' => 'Students’ reasons',
                'help' => 'What the students’ position rests on: facts, student feedback, survey results.',
            ],
            'evaluation_form_notes' => [
                'label' => 'Evaluation form notes',
                'help' => 'What stood out in the evaluation form and the record of academic activities.',
            ],
            'other_members_arguments' => [
                'label' => 'Other commission members’ reasons',
                'help' => 'How the other commission members explained their decision.',
            ],
        ],
    ],
    'groups' => [
        'student_position' => 'Students’ position',
    ],
    'ui' => [
        'former_description' => 'Previous description',
        'former_student_position' => 'Previous student position',
        'always_no' => 'Always no',
        'always_yes' => 'Always yes',
        'group_empty' => 'Not filled in yet.',
        'group_fill' => 'Fill in',
        'reasoning_hint' => 'Students voted against or abstained: it’s worth explaining their position.',
        'remove_row' => 'Remove row',
        'details_missing' => 'Template fields missing',
        'details_fill' => 'Fill in the template fields',
        'plain' => 'Ordinary item',
        'paste_as' => 'Each line is',
        'change' => 'Change template',
        'change_title' => 'Change the template?',
        'to_plain_body' => 'The template fields will be deleted and the title replaced with a generic one. The item stays private until you publish it yourself.',
        'to_other_body' => 'Saving deletes the fields the new template does not have. The item stays private.',
        'private_short' => 'Always private',
        'private_optional' => 'Can be shown publicly',
        'required' => 'required',
        'view' => 'View template',
        'view_title' => 'Title',
        'view_privacy' => 'Privacy',
        'view_fields' => 'Fields',
        'always_private' => 'Items from this template are always private: the public page shows only a generic title.',
        'type_field' => 'Agenda item templates',
        'type_hint' => 'Ticked templates can be chosen when adding an item.',
    ],
    'validation' => [
        'full_person_name' => 'Enter the first and last name without initials. Each word must contain at least two letters.',
    ],
];
