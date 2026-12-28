<?php

return [
    'archived_institution' => 'Archived institution',
    'last_representatives' => 'Last representatives',
    'succession' => [
        'title' => 'Institution history',
        'took_over' => 'Took over from',
        'handed_over' => 'Continued by',
        'link' => 'Link previous institution',
        'changes' => [
            'shown' => 'Both institutions’ pages will show which one carries on the other’s work and from when.',
            'redirect' => 'Once the previous institution is archived, its public address will lead here if only this institution carries it on.',
        ],
        'stays' => [
            'records' => 'Members, duties and meetings stay with the previous institution.',
            'access' => 'Nobody gains access to the other institution.',
            'archive' => 'The previous institution is not archived: do that separately.',
        ],
        'archive_hint' => 'If another institution carries on the work, choose “Link previous institution” on its page.',
        'unlink_description' => 'Neither institution’s page will show this link, and the old public address will no longer lead here. Members, meetings and duties stay the same.',
        'own_predecessor' => 'An institution cannot be its own predecessor.',
        'already_linked' => 'This institution is already linked on this date.',
    ],
    'merge' => [
        'reorganised' => 'If the institutions were reorganised, do not merge them: link the new one to the previous ones and archive those.',
        'confirm' => 'Choose the institution to keep. Its profile, types and images are kept. Linked records move to it and the other institutions and their profile images are permanently deleted.',
        'no_match' => 'No eligible institution found.',
        'search_failed' => 'Could not search for institutions. Try again.',
        'invalid' => 'Select distinct institutions that still exist outside the trash.',
        'tenant' => 'The institutions must belong to the same tenant.',
        'limit' => 'You can merge at most :count records at once.',
        'visibility' => 'The institutions must have the same governance scope, page visibility and meeting visibility.',
        'archived' => 'An archived institution cannot be merged. Restore it from the archive first.',
        'cadences' => 'Resolve the conflicting terms or secretary rosters before merging.',
        'links' => 'Resolve the conflicting institution links before merging.',
        'handoffs' => 'Resolve the conflicting agenda item handoffs before merging.',
    ],
];
