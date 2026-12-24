<?php

return [
    'assignment_forbidden' => 'You cannot assign or remove this duty type. Delegation and permission to edit the duty are required.',
    'assignment_readonly' => 'A duty editor authorised to assign this type can change this assignment.',
    'open_responsibilities' => 'Open responsibilities',
    'grants_hint' => 'Manage responsibilities and their scope in the responsibility page’s “Given to” tab. Subtypes also receive their parent types’ responsibilities.',
    'grant_inherited_from' => 'Inherited from type',
    'parent_changes_responsibilities' => 'You can’t move this type: its duties would gain or lose responsibilities you can’t give yourself (:responsibilities).',
    'grant_needs_scope' => 'The scope is missing or invalid. On the responsibility page, remove this grant and grant it again with a scope.',
    'grants_spotlight_title' => 'Manage grants on the responsibility page',
    'grants_spotlight' => 'Open a responsibility and choose the type and scope in “Given to”. This page lists every grant to the type.',
    'no_responsibilities' => 'No responsibilities have been granted to this type.',
    'directory_title' => 'Types and categories',
    'directory_lead' => 'Choose the types or categories you want to manage.',
    'spotlight' => 'Institution and duty types now have separate lists. You can also find event types, resource categories and problem categories here.',
    'institutionType' => [
        'singular' => 'Institution type',
        'title' => 'Institution types',
        'create' => 'New institution type',
        'example' => 'e.g. Student representative body',
        'lead' => 'Types group institutions and define their representation, relationship and meeting rules.',
    ],
    'dutyType' => [
        'singular' => 'Duty type',
        'title' => 'Duty types',
        'create' => 'New duty type',
        'example' => 'e.g. Student representative',
        'lead' => 'Types group duties. Every duty of a type receives the responsibilities given to it.',
    ],
];
