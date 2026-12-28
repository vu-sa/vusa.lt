<?php

return [
    'title' => 'Trash',
    'active_records' => 'Active',
    'notice' => 'Showing deleted records. You can restore them or delete them permanently.',
    'exit_trash_view' => 'Leave trash',

    // Every delete dialog: resources/js/Utils/deleteDialog.ts.
    'delete_named' => 'Delete “:name”?',
    'delete_named_forever' => 'Delete “:name” permanently?',
    'delete_forever' => 'Delete permanently',
    'delete_forever_blocked' => 'Cannot be deleted permanently',
    'moves_to_trash' => 'The record will be moved to the trash. You can restore it from there.',
    'moves_many_to_trash' => 'The records will be moved to the trash. You can restore them from there.',
    'irreversible' => 'This cannot be undone.',
    'restore_failed' => 'The record could not be restored.',
    'delete_failed' => 'The record could not be deleted.',

    'restore_conflict' => 'The record could not be restored — another record took its value while it was deleted.',
    'restore_parent_first' => 'The institution this record belongs to has to be restored first.',
    'restore_forbidden' => 'You are not allowed to restore this record.',
    'restored' => 'Record restored.',

    // The dialog that asks what else to restore: Components/Collection/RestoreRelatedDialog.vue.
    'restore_named' => 'Restore “:name”?',
    'restore_selected' => 'Restore the selected records (:count)?',
    'related_hint' => 'Tick what else should come back from the trash.',
    'related_required' => 'Has to be restored too',
    'related_omitted' => ':count more related records did not fit here. You can find them in the trash.',
    'returns_access' => 'Gets back the access this duty gives',
    'returns_responsibilities' => 'Duties get back the responsibilities of this type',
    'deleted_on' => 'deleted :date',
    'deleted_mark' => 'Deleted',
    'in_trash' => 'in the trash',
    'term_open' => 'open-ended',
    'deleted_duties' => 'Deleted · :count',
    'live_duties' => 'Not deleted',
    'duties_go_along' => 'Deleted along with it: :duties.',

    'bulk_restored' => 'Records restored: :count.',
    'bulk_archived' => 'Records moved to the archive: :count.',
    'bulk_permanently_deleted' => 'Records permanently deleted: :count.',
    'bulk_skipped' => 'Failed: :count. Reason for the first record: :reason',
    'selection_changed' => 'Some of the selected records have already been restored or deleted. Select them again.',

    'permanently_deleted' => 'Record deleted permanently.',
    'must_be_deleted_first' => 'Only records in the trash can be deleted permanently.',

    'blocked' => [
        'generic' => 'This record cannot be deleted permanently — it is referenced by: :blockers. That data has to be preserved, so the record stays in the trash.',
        'has_related_records' => 'This record cannot be deleted permanently because other records reference it.',
        'duty_has_membership_history' => 'This duty cannot be deleted permanently — :count membership records reference it and must be preserved. The duty stays in the trash.',
    ],

    // Referenced-record labels used by trash.blocked.generic. Models that already have
    // an entities.*.model pluralisation reuse that instead of appearing here.
    'blockers' => [
        'check_ins' => 'activity check-in|activity check-ins',
        'registrations' => 'registration|registrations',
        'comments' => 'comment|comments',
        'membership_history' => 'membership record|membership records',
        'type_assignments' => 'type assignment|type assignments',
        'primary_institution_of_tenant' => 'tenant it is the primary institution for|tenants it is the primary institution for',
        'reported_problems' => 'reported problem|reported problems',
    ],

    'type_to_confirm' => 'Type this text to confirm:',
    'confirmation_label' => 'Confirmation text',
];
