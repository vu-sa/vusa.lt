<?php

return [

    'global' => [
        'title' => 'Shared cadences',
    ],

    'fields' => [
        'start_date' => 'Start',
        'end_date' => 'End',
    ],

    'validation' => [
        'start_exists' => 'This cadence already has a start for this institution.',
        'start_order' => 'Cadence starts must be in chronological order.',
        'overlaps' => 'Overlaps the cadence :start – :end.',
    ],

    'delete_note' => 'Duty periods stay as they are, but will have nothing to align against.',
];
