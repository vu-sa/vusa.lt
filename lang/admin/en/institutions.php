<?php

return [
    'archived_institution' => 'Archived institution',
    'last_representatives' => 'Last representatives',
    'succession' => [
        'title' => 'Institution history',
        'took_over' => 'Took over from',
        'handed_over' => 'Continued by',
        'link' => 'Set previous institution',
        'changes' => [
            'shown' => 'Both institutions’ pages will show which one carries on the other’s work and from when.',
            'redirect' => 'Once the previous institution is archived, its public address will lead here if only this institution carries it on.',
        ],
        'stays' => [
            'records' => 'Members, duties and meetings stay with the previous institution.',
            'access' => 'Who sees which meetings stays the same: “Relationships” control that.',
            'archive' => 'The previous institution is not archived: do that separately.',
        ],
        'archive_hint' => 'If another institution carries on the work, choose “Set previous institution” on its page.',
        'unlink_description' => 'Neither institution’s page will show that one carries on the other’s work, and the old public address will no longer lead here. Members, meetings and duties stay the same.',
        'own_predecessor' => 'An institution cannot be its own predecessor.',
        'already_linked' => 'This institution is already set for this date.',
    ],
    'merge' => [
        'reorganised' => 'If the institutions were reorganised, do not merge them: set the previous ones on the new one’s page and archive them.',
        'confirm' => 'Choose the institution to keep. Its profile, types and images are kept. Linked records move to it and the other institutions and their profile images are permanently deleted.',
        'no_match' => 'No eligible institution found.',
        'search_failed' => 'Could not search for institutions. Try again.',
        'invalid' => 'Select distinct institutions that still exist outside the trash.',
        'tenant' => 'Institutions from different tenants cannot be merged.',
        'limit' => 'You can merge at most :count records at once.',
        'check_failed' => 'Could not check what merging will change.',
        'target_archived' => 'Choose an institution that is outside the archive to keep.',
        'meetings_become_public' => 'The merged institution’s meetings will become public.',
        'meetings_become_hidden' => 'The merged institution’s meetings will be hidden from the public site unless they are also linked to an institution with public meetings.',
        'members_become_public' => 'Members of the merged institution may appear on the public site.',
        'archived' => 'The archived institution will be merged into the institution you keep.',
        'no_tenant' => 'The merged institution has no tenant. Its records will follow the institution you keep.',
        'loses_tenant' => 'The merged institution’s records will move to an institution without a tenant. Access based on its former tenant may change.',
        'links' => 'Resolve the conflicting institution links before merging.',
        'handoffs' => 'Resolve the conflicting agenda item handoffs before merging.',
    ],
];
