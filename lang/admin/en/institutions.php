<?php

return [
    'merge' => [
        'confirm' => 'Choose the institution to keep. Its profile, types and images are kept. Linked records move to it and the other institutions and their profile images are permanently deleted.',
        'active' => 'Active',
        'inactive_status' => 'Inactive',
        'no_match' => 'No eligible institution found.',
        'search_failed' => 'Could not search for institutions. Try again.',
        'invalid' => 'Select distinct institutions that still exist outside the trash.',
        'tenant' => 'The institutions must belong to the same tenant.',
        'visibility' => 'The institutions must have the same governance scope, page visibility and meeting visibility.',
        'archived' => 'An archived institution cannot be merged. Restore it from the archive first.',
        'cadences' => 'Resolve the conflicting terms or secretary rosters before merging.',
        'links' => 'Resolve the conflicting institution links before merging.',
        'handoffs' => 'Resolve the conflicting agenda item handoffs before merging.',
    ],
];
