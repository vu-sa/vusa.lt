<?php

return [
    // Section headings on an institution's record, by who sees whom.
    'group_outgoing' => 'Prižiūri',
    'group_incoming' => 'Prižiūrima',
    'group_mutual' => 'Lygiagrečios',
    'group_other' => 'Susijusios',

    // Authorization
    'not_authorized' => 'Be prieigos',

    // Tooltip
    'tooltip_via' => 'Per ryšį su',
    'tooltip_authorized' => 'Pilna prieiga prie duomenų',
    'tooltip_not_authorized' => 'Tik susitikimų peržiūra (be darbotvarkės)',

    // Graph visualisation (legend, tooltips)
    'graph' => [
        'legend_title' => 'Ryšių tipai',
        'scope_legend_title' => 'Ryšio aprėptis',
        'directional' => 'Vienkryptis',
        'bidirectional' => 'Dvikryptis',
        'type_direct' => 'Tiesioginis',
        'type_type_based' => 'Per tipą',
        'type_cross_tenant' => 'Tarp padalinių',
        'scope_within_tenant' => 'Tame pačiame padalinyje',
        'scope_cross_tenant' => 'Tarp padalinių',
    ],

    // One sentence for a link, in its form and in the list. Names stay in quotes, so they need no case.
    'not_picked' => '…',
    'direction_outgoing' => 'Ši mato kitą',
    'direction_incoming' => 'Kita mato šią',
    'scope_main_to_units' => 'Centrinis biuras ir padaliniai',
    'passes' => 'Pažymėti priimti klausimai keliauja iš „:from“ į „:to“ ir ten laukia svarstymo.',
    'sees' => [
        'institution' => 'Institucijos „:seer“ nariai mato institucijos „:seen“ posėdžius ir darbotvarkes.',
        'institution_mutual' => 'Institucijų „:seer“ ir „:seen“ nariai mato vieni kitų posėdžius ir darbotvarkes.',
        'same_tenant' => 'Institucijų „:seer“ nariai mato savo padalinio institucijų „:seen“ posėdžius ir darbotvarkes.',
        'same_tenant_mutual' => 'To paties padalinio institucijų „:seer“ ir „:seen“ nariai mato vieni kitų posėdžius ir darbotvarkes.',
        'main_to_units' => 'Centrinio biuro institucijų „:seer“ nariai mato visų padalinių institucijų „:seen“ posėdžius ir darbotvarkes.',
        'main_to_units_mutual' => 'Centrinio biuro institucijų „:seer“ ir visų padalinių institucijų „:seen“ nariai mato vieni kitų posėdžius ir darbotvarkes.',
        'all_tenants' => 'Visų padalinių ir Centrinio biuro institucijų „:seer“ nariai mato visų institucijų „:seen“ posėdžius ir darbotvarkes.',
        'all_tenants_mutual' => 'Visų padalinių ir Centrinio biuro institucijų „:seer“ ir „:seen“ nariai mato vieni kitų posėdžius ir darbotvarkes.',
    ],
];
