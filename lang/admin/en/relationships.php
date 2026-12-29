<?php

return [
    // Section headings on an institution's record, by who sees whom.
    'group_outgoing' => 'Oversees',
    'group_incoming' => 'Overseen by',
    'group_mutual' => 'Parallel',
    'group_other' => 'Related',

    // Authorization
    'not_authorized' => 'Not authorised',

    // Tooltip
    'tooltip_via' => 'Via relationship with',
    'tooltip_authorized' => 'Full data access',
    'tooltip_not_authorized' => 'Meeting view only (no agenda)',

    // Graph visualisation (legend, tooltips)
    'graph' => [
        'legend_title' => 'Relationship types',
        'scope_legend_title' => 'Relationship scope',
        'directional' => 'Directional',
        'bidirectional' => 'Bidirectional',
        'type_direct' => 'Direct',
        'type_type_based' => 'By type',
        'type_cross_tenant' => 'Across tenants',
        'scope_within_tenant' => 'Within the same tenant',
        'scope_cross_tenant' => 'Across tenants',
    ],

    // One sentence for a link, in its form and in the list.
    'not_picked' => '…',
    'direction_outgoing' => 'This one sees the other',
    'direction_incoming' => 'The other sees this one',
    'scope_main_to_units' => 'Central Office and tenants',
    'passes' => 'Ticked items adopted by “:from” go on to “:to” and wait there to be considered.',
    'sees' => [
        'institution' => 'Members of “:seer” see the meetings and agendas of “:seen”.',
        'institution_mutual' => 'Members of “:seer” and “:seen” see each other’s meetings and agendas.',
        'same_tenant' => 'Members of “:seer” institutions see the meetings and agendas of “:seen” institutions in their own tenant.',
        'same_tenant_mutual' => 'Members of “:seer” and “:seen” institutions in the same tenant see each other’s meetings and agendas.',
        'main_to_units' => 'Members of “:seer” institutions in the Central Office see the meetings and agendas of “:seen” institutions in every tenant.',
        'main_to_units_mutual' => 'Members of “:seer” institutions in the Central Office and “:seen” institutions in every tenant see each other’s meetings and agendas.',
        'all_tenants' => 'Members of “:seer” institutions in every tenant and the Central Office see the meetings and agendas of all “:seen” institutions.',
        'all_tenants_mutual' => 'Members of “:seer” and “:seen” institutions in every tenant and the Central Office see each other’s meetings and agendas.',
    ],
];
