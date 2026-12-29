<?php

return [

    'global' => [
        'title' => 'Shared cadences',
    ],

    'fields' => [
        'start_date' => 'Start',
        'end_date' => 'End',
    ],

    'begins_with' => 'Begins :date with the meeting “:meeting”',
    'projected' => ':start – :end, expected',
    'meeting_starts' => 'The :cadence cadence begins with this meeting',
    'meeting_starts_hint' => 'It also begins for the duties and institutions that begin together with this one.',

    'actions' => [
        'link_meeting' => 'Link a meeting',
        'unlink_meeting' => 'Unlink the meeting',
    ],

    'institution' => [
        'title' => 'Cadences',
        'follows' => 'Cadences begin together with',
        'shared_dates' => 'Shared dates apply',
        'add_start' => 'Add a cadence start',
        'start' => 'Cadence start',
        'meeting_hint' => 'If the meeting is moved, the cadence start moves with it.',
        'followers' => 'Who begins together',
        'followers_hint' => 'Institutions and duties whose cadences begin on the same day as here, for example a president elected at a conference.',
        'pick_followers' => 'Choose who begins together',
        'delete_start_note' => 'The shared or expected date will apply instead.',
    ],

    'validation' => [
        'start_exists' => 'This cadence already has a start for this institution.',
        'start_order' => 'Cadence starts must be in chronological order.',
        'overlaps' => 'Overlaps the cadence :start – :end.',
    ],

    'delete_note' => 'Duty periods stay as they are, but will have nothing to align against.',
];
