<?php

return [

    'global' => [
        'title' => 'Bendros kadencijos',
    ],

    'fields' => [
        'start_date' => 'Pradžia',
        'end_date' => 'Pabaiga',
    ],

    'begins_with' => 'Prasideda :date su posėdžiu „:meeting“',
    'projected' => ':start – :end, numatoma',
    'meeting_starts' => 'Nuo šio posėdžio prasideda :cadence kadencija',
    'meeting_starts_hint' => 'Ji prasidės ir toms pareigybėms bei institucijoms, kurios pradeda kartu.',

    'actions' => [
        'link_meeting' => 'Susieti su posėdžiu',
        'unlink_meeting' => 'Atsieti posėdį',
    ],

    'institution' => [
        'title' => 'Kadencijos',
        'follows' => 'Kadencijos prasideda kartu su',
        'shared_dates' => 'Taikomos bendros datos',
        'add_start' => 'Pridėti kadencijos pradžią',
        'start' => 'Kadencijos pradžia',
        'meeting_hint' => 'Jei posėdis bus perkeltas, kartu persikels ir kadencijos pradžia.',
        'followers' => 'Kas pradeda kartu',
        'followers_hint' => 'Institucijos ir pareigybės, kurių kadencijos prasideda tą pačią dieną kaip čia, pavyzdžiui, konferencijoje renkamas pirmininkas.',
        'pick_followers' => 'Pasirinkti, kas pradeda kartu',
        'delete_start_note' => 'Vietoj jos bus taikoma bendra arba numatoma data.',
    ],

    'validation' => [
        'start_exists' => 'Ši institucija jau turi šios kadencijos pradžią.',
        'start_order' => 'Kadencijų pradžios datos turi eiti chronologine tvarka.',
        'overlaps' => 'Persidengia su kadencija :start – :end.',
    ],

    'delete_note' => 'Pareigybių laikotarpiai nesikeis, bet nebeturės pagal ką lygiuotis.',
];
