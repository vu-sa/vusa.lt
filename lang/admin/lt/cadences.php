<?php

return [

    'global' => [
        'title' => 'Bendros kadencijos',
    ],

    'fields' => [
        'start_date' => 'Pradžia',
        'end_date' => 'Pabaiga',
    ],

    'validation' => [
        'start_exists' => 'Ši institucija jau turi šios kadencijos pradžią.',
        'start_order' => 'Kadencijų pradžios datos turi eiti chronologine tvarka.',
        'overlaps' => 'Persidengia su kadencija :start – :end.',
    ],

    'delete_note' => 'Pareigybių laikotarpiai nesikeis, bet nebeturės pagal ką lygiuotis.',
];
