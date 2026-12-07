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
    'pak' => [
        'label' => 'Admissions and Attestation Commission',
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
        'reasoning_hint' => 'Students voted against or abstained: it’s worth explaining their position.',
        'reasoning_empty' => 'The students’ position is not filled in yet.',
        'reasoning_fill' => 'Fill in the students’ position',
        'always_private' => 'These items are always private: the public page shows only a generic title.',
        'title_generated' => 'The title is built from the name, position and procedure.',
        'details_missing' => 'Person details missing',
        'details_fill' => 'Fill in the person details',
        'convert' => 'Fill in with the template',
        'unconvert' => 'Make it a plain item',
        'add_person' => 'Add a person',
        'add_other' => 'Other item',
        'row_person' => 'Person',
        'row_other' => 'Other item',
        'unconvert_title' => 'Make it a plain item?',
        'unconvert_body' => 'The person details and the students’ position will be deleted and the title replaced with a generic one. The item stays private until you publish it yourself.',
        'reasoning_title' => 'Students’ position',
        'type_field' => 'Agenda item template',
        'type_hint' => 'Items of this type’s institutions are filled in with the template and always stay private.',
        'type_none' => 'No template',
        'remove_row' => 'Remove row',
    ],
    'validation' => [
        'full_person_name' => 'Enter the first and last name without initials. Each word must contain at least two letters.',
    ],
];
