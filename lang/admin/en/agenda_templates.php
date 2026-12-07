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
    'validation' => [
        'full_person_name' => 'Enter the first and last name without initials. Each word must contain at least two letters.',
    ],
];
