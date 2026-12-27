<?php

return [
    'field_decision_tooltip' => "The final decision of the entire body on this issue. Select: adopted (positive vote), not adopted (negative vote), or abstained (no decision was made / didn't vote).",
    'field_student_vote_tooltip' => 'How the student representative(s) voted on this issue.',
    'field_student_benefit_tooltip' => 'The representatives\' own view of whether the decision benefits students. Favourable: for example, it improves study quality or adds flexibility; unfavourable: it tightens requirements. Optional: leave it empty if you are unsure.',
    'field_description_tooltip' => 'Briefly describe what was discussed or decided. Include key points that may be relevant to other representatives (and students, if the meeting is made public).',
    'unexpected_benefit' => [
        'positive' => 'Really beneficial?',
        'negative' => 'Really not beneficial?',
        'adopted_for' => 'The students voted for it and the item was adopted. If you mean it, press again.',
        'adopted_against' => 'The students voted against it, but the item was adopted. If you mean it, press again.',
        'refused_for' => 'The students voted for it, but the item was not adopted. If you mean it, press again.',
        'refused_against' => 'The students voted against it and the item was not adopted. If you mean it, press again.',
        'saved' => 'Student benefit recorded',
        'explain' => 'Write why the students see it this way.',
        'write' => 'Write',
    ],
    'help_title' => 'How to fill in voting data',
    'help_description' => 'Voting data helps track student representation activities and ensures transparency.',
    'help_why_important' => 'Why is this important?',
    'help_why_important_text' => 'Voting data allows students to see how their representatives vote and whether decisions align with student interests. This promotes accountability and helps evaluate representation effectiveness.',
    'help_tips_title' => 'Tips for filling in',
    'help_tip_1' => 'Fill in immediately after the meeting while information is fresh',
    'help_tip_2' => 'If you are unsure about the benefit to students, leave it empty. Choose “Neutral” when the decision neither helps nor harms students',
    'help_tip_3' => 'Mention important arguments or discussions in the description',
    'help_contact' => 'If you have questions – contact your student representative coordinator',

    // Agenda item status explanations
    'help_agenda_status_description' => 'Each agenda item is publicly displayed based on its type and voting result. Here is what each status means:',
    'status_aligned_admin_help' => 'The final decision matches how student representatives voted. Mark when the body agreed with what students voted for.',
    'status_misaligned_admin_help' => 'The final decision differs from how student representatives voted. Mark when the body decided differently than students.',
    'status_neutral_admin_help' => 'The body abstained on the item: it was neither adopted nor rejected.',
    'status_mixed_admin_help' => 'The item has several votes and no main one, and their results differ. If one vote decides the item, mark it as the main vote.',
    'status_no_vote_admin_help' => 'A voting item, but voting data has not been entered yet. Do not forget to fill it in!',
    'status_deferred_admin_help' => 'The item was moved to a later meeting. Select type "Deferred".',
    'status_informational_admin_help' => 'The item was presented or discussed, with no vote. Select type "Discussion".',
    'status_withdrawn_admin_help' => 'The item was removed from the agenda or withdrawn and not considered. Select type "Withdrawn".',
    'status_unset_admin_help' => 'The item type has not been specified yet. Make sure to select the appropriate type!',

    // Agenda item type tooltips
    'validation' => [
        'agenda_item_required' => 'The agenda item is required.',
        'agenda_item_exists' => 'The selected agenda item does not exist.',
        'title_string' => 'The vote title must be text.',
        'title_max' => 'The vote title cannot be longer than 200 characters.',
        'student_vote_enum' => 'The student vote must be one of: positive, negative, neutral.',
        'decision_enum' => 'The decision must be one of: positive, negative, neutral.',
        'student_benefit_enum' => 'The student benefit must be one of: positive, negative, neutral.',
        'note_max' => 'The note cannot be longer than 2000 characters.',
    ],
];
