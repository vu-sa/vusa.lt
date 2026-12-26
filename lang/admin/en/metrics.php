<?php

return [
    'table' => [
        'compared_with' => 'cadence :term',
        'details' => 'How this is calculated',
        'agenda_definition' => 'An item is complete when its type is set and, for voting items, its main vote is complete. VU governing bodies also require the student representative’s vote and the assessment of student benefit.',
        'task_definition' => 'Only institution and meeting tasks are counted; reservation tasks are excluded.',

        'current_cadence' => 'Current cadence',
        'comparison_cadence' => 'Comparison cadence',
        'recording_definition' => 'Only past meetings recorded in the system are counted. A record created before the meeting or within 7 days after its start counts as timely; this does not measure agenda completeness.',
        'trend_definition' => 'The change beside a rate compares the current cadence’s figure with the same figure as it stood :days days ago (:date). Both are recomputed from today’s records, and changes under 0.5 pp count as no change. No change is shown until the cadence is older than :days days.',
        'retrospective' => 'The current cadence runs through today; the comparison covers its full cadence. Both periods are recalculated from retained records: later meeting entries, voting information or task completions can also change previous-cadence figures.',
    ],
    'metrics' => [
        'agenda_completion' => 'Completed agenda items',
        'recorded_within_week' => 'Meeting recorded within 7 days',
        'vote_information' => 'Agenda items with vote information',
        'task_completion' => 'Tasks completed',
        'active_reps' => 'Representatives active in the last 30 days',
    ],
    'trend' => [
        'legend' => 'Change since :date',
    ],
    'baseline' => [
        'unavailable' => 'The cadence is missing or unavailable for comparison. Check Representation settings.',
    ],
    'history' => [
        'flow_period' => 'Changes: :from – :until',
        'baseline_end' => 'Comparison cadence ends',
        'pending' => 'Restoring missing days…',
        'error' => 'Could not load the statistics. Reload the page to try again.',
        'inspect' => 'Daily institution counts. Use left and right arrow keys to inspect a day.',
        'total' => ':count institutions in total',
    ],
];
