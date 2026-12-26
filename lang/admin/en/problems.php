<?php

return [
    'internal_support' => [
        'guidance' => 'For internal support requests, go to',
        'link' => '“vusa.lt support”.',
    ],
    'categories' => [
        'in_use' => '{1} The category is used by :count problem and cannot be deleted.|[2,*] The category is used by :count problems and cannot be deleted.',
        'preview_empty' => 'No problems are assigned to this category yet.',
        'preview_trashed' => 'Only deleted problems use this category. It cannot be deleted until they are permanently removed.',
        'preview_error' => 'Could not load problems for this category.',
        'preview_show_all' => 'Show all (:count)',
    ],
    'linked' => 'Problem linked.',
    'unlinked' => 'Problem unlinked.',
    'form' => [
        'responsible_user_placeholder' => 'Search by name',
    ],
    'hints' => [
        'steps_taken' => 'What has already been done: conversations, letters, meetings and their outcomes.',
        'solution' => 'The final solution to the problem. May be left empty and filled in later.',
    ],
    'validation' => [
        'title_required' => 'The problem title must be provided in at least one language.',
        'description_required' => 'The problem description must be provided in at least one language.',
        'tenant_required' => 'The tenant is required.',
        'tenant_exists' => 'The selected tenant is invalid.',
        'occurred_at_required' => 'The occurred date is required.',
        'resolved_at_after' => 'The resolved date must be after or equal to the occurred date.',
        'status_in' => 'The selected status is invalid.',
        'categories_exist' => 'One or more selected categories are invalid.',
        'institutions_in_tenant' => 'Only institutions of this tenant can be linked.',
    ],
    'show' => [
        'status' => 'Status',
        'duration_resolved' => 'Resolved in :count d.',
        'duration_open' => 'Open for :count d.',
        'created_by_label' => 'Created by',
        'tab_description' => 'Description',
        'tab_steps' => 'Steps taken',
        'tab_solution' => 'Solution',
        'tab_meetings' => 'Discussed in meetings',
        'no_description' => 'No description provided.',
        'no_steps_title' => 'Steps not yet described',
        'no_steps_description' => 'Describe the steps already taken to resolve this problem.',
        'add_steps' => 'Add steps',
        'unresolved_title' => 'Problem not yet resolved',
        'unresolved_description' => 'Once the problem is resolved, describe the solution here.',
        'add_solution' => 'Add solution',
        'no_institutions_title' => 'No related institutions',
        'no_institutions_description' => 'There are no institutions assigned to this problem.',
    ],
];
