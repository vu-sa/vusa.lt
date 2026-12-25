<?php

/*
 * Flash messages shown after an admin action.
 *
 * The four CRUD actions keep an 'f' and an 'm' variant because Lithuanian participles agree
 * with the entity's gender. English has no such agreement, so both variants read the same —
 * they exist only so the lt/en files hold matching keys.
 */

return [
    'created' => [
        'f' => ':Model created successfully.',
        'm' => ':Model created successfully.',
    ],
    'updated' => [
        'f' => ':Model updated successfully.',
        'm' => ':Model updated successfully.',
    ],
    'deleted' => [
        'f' => ':Model deleted successfully.',
        'm' => ':Model deleted successfully.',
    ],
    'restored' => [
        'f' => ':Model restored successfully.',
        'm' => ':Model restored successfully.',
    ],
    'bulk_updated' => 'Records updated: :count.',
    'bulk_deleted' => 'Records deleted: :count.',
    'users_attached_to_reservation' => 'Users attached to reservation!',

    'event_type' => [
        'order_updated' => 'Event type order updated successfully!',
        'order_stale' => 'The event type list has changed. Reopen the order and try again.',
    ],

    'auth' => [
        'logout_success' => 'You have been logged out.',
        'password_changed' => 'Password changed successfully.',
        'login_cancelled' => 'Login was cancelled. Please try again if you wish to sign in.',
        'login_error' => 'An error occurred during login. Please try again.',
        'login_failed' => 'Login failed. Please try again.',
        'login_unexpected_error' => 'An unexpected error occurred. Please try again.',
        'duty_email_many_users' => 'Could not sign in with a duty email address, because it has more than one active user. Please contact an administrator.',
        'duty_email_no_user' => 'Could not sign in with a duty email address, because it has no active user. Try clearing your cookies or using a private browser window.',
        'no_account_found' => 'No account or duty was found with this email address. Please contact a VU SR student representative coordinator or administrator to get access.',
    ],

    'meeting' => [
        'created' => 'Meeting created successfully!',
        'create_failed' => 'Could not create the meeting.',
        'updated' => 'Meeting updated successfully.',
        'deleted' => 'Meeting deleted successfully!',
        'discarded' => 'Meeting deleted permanently.',
        'restored' => 'Meeting restored successfully.',
        'institution_attached' => 'Institution attached to the meeting.',
        'calendar_event_created' => 'Draft calendar event created. Publish it to make the meeting publicly visible.',
        'calendar_event_linked' => 'Meeting linked to the calendar event.',
        'calendar_event_unlinked' => 'Meeting unlinked from the calendar event. The event itself was kept.',
        'document_linked' => 'Document linked to the meeting.',
        'picked_document_elsewhere' => 'These files belong to another padalinys or have none set in SharePoint: :titles.',
        'document_unlinked' => 'Document unlinked from the meeting.',
        'document_linked_elsewhere' => 'This document is already linked to another meeting. Unlink it there first.',
        'institution_detached' => 'Institution detached from the meeting.',
        'institution_required' => 'A meeting must keep at least one institution.',
    ],

    'agenda_item' => [
        'confirmed' => 'Agenda item confirmed',
        'confirmed_many' => 'Confirmed :count agenda item|Confirmed :count agenda items',
        'confirmation_removed' => 'Confirmation removed',
        'not_filled' => 'Fill in all agenda item fields and the vote first',
        'created_many' => 'Agenda items created successfully!',
        'reordered' => 'Agenda item order updated successfully!',
        'notes_saved' => 'Notes saved.',
        'notes_conflict' => 'The notes changed in the meantime. Merging and saving again.',
    ],

    'vote' => [
        'main_changed' => 'Main vote changed successfully!',
    ],

    'comment' => [
        'invalid_type' => 'Invalid comment type.',
        'model_not_found' => 'Model not found.',
    ],

    'document' => [
        'edit_unavailable' => 'The document has no SharePoint link or the file has been removed.',
        'none_to_process' => 'No documents to process.',
        'stored' => 'Documents have been successfully stored.',
        'refresh_queued' => 'Document refresh has been queued. It will be updated shortly.',
        'bulk_sync_queued' => 'Bulk sync queued for :count documents. They will be updated shortly.',
        'published' => 'Documents published: :count. Public links will be ready in a few minutes.',
        'hidden' => 'Documents hidden: :count. They are no longer shown on vusa.lt.',
        'hidden_unpublished' => 'Documents hidden: :count. They will not be shown on vusa.lt.',
        'discovery_queued' => 'Checking SharePoint – new files will appear in a few minutes.',
        'removed_deleted' => 'Documents deleted: :count.',
        'only_removed_deletable' => 'Only documents whose files were removed from SharePoint can be deleted.',
        'picked_published' => 'Files published: :count. Public links will be ready in a few minutes.',
        'picked_incomplete' => 'These files are missing SharePoint data, fill it in SharePoint: :titles.',
        'picked_no_institution' => 'These files have no “Padalinys” set in SharePoint, so you cannot publish them. Fill it in SharePoint and try again: :titles.',
        'pick_outside_archive' => 'The file “:name” is not in the document archive, so it cannot be published.',
        'pick_not_found' => 'The chosen file was not found in SharePoint. Try again.',
    ],

    'duty' => [
        'order_updated' => 'Duty order updated successfully!',
        'email_updated' => 'Duty email updated successfully!',
    ],

    'tenant' => [
        'has_records' => 'This unit cannot be deleted: it still has institutions, news or other records.',
    ],

    'institution' => [
        'cannot_delete_own' => 'You cannot delete an institution you belong to!',
    ],

    'navigation' => [
        'order_updated' => 'Navigation order updated.',
    ],

    'news' => [
        'duplicated' => 'News item duplicated successfully!',
        'no_available_tenant' => 'There is no unit available for you to create news for.',
    ],

    'pages' => [
        'no_available_tenant' => 'There is no unit available for you to create a page for.',
    ],

    'quick_link' => [
        'order_updated' => 'Quick link order updated successfully!',
    ],

    'role' => [
        'not_editable' => 'This responsibility cannot be edited.',
        'not_deletable' => 'This responsibility cannot be deleted.',
        'permissions_updated' => 'Role permissions updated.',
        'attachables_updated' => 'Role attachables updated.',
        'duties_updated' => 'Role duties updated.',
        'not_assignable_to_duty' => 'This responsibility cannot be given to duties.',
    ],

    'study_program' => [
        'merged' => 'Study programmes merged successfully.',
        'in_use' => 'Cannot delete this study programme. It is currently assigned to :count duty assignment(s). Its edit page lists where it is used.',
    ],

    'task' => [
        'automatic_not_markable' => 'This task completes automatically and cannot be marked manually.',
        'cannot_reopen_without_subject' => 'Cannot reopen this task because its record has been deleted.',
        'status_updated' => 'Task status updated successfully.',
    ],

    'system_maintenance' => [
        'done' => 'Done.',
        'queued' => 'The task is queued and will run within a few minutes.',
        'failed' => 'The action failed. Check the log.',
    ],

    'mail_queue' => [
        'item_deleted' => 'The line was removed from the queued email.',
        'recipient_cleared' => 'Removed :count pending line(s) for this recipient.',
        'cleared' => 'The mail queue was emptied — :count item(s) removed.',
    ],

    'user' => [
        'merged' => 'Members merged successfully.',
        'password_created' => 'Password created successfully!',
        'password_deleted' => 'Password deleted successfully!',
    ],

    'dashboard' => [
        'settings_saved' => 'Settings saved.',
        'notification_settings_saved' => 'Notification settings saved.',
    ],

    'feedback' => [
        'thanks' => 'Thank you for your feedback!',
    ],

    'calendar' => [
        'duplicated' => 'Event duplicated as a draft!',
        'image_deleted' => 'Image deleted!',
    ],

    'sharepoint' => [
        'not_fileable' => 'This file cannot be attached to the object.',
        'fileable_missing' => 'The related object does not exist.',
        'fileable_not_allowed' => 'The related object cannot hold files.',
        'uploaded' => 'File uploaded to SharePoint successfully!',
        'file_deleted' => 'File deleted.',
        'invalid_request' => 'Invalid request. Please report this to an administrator.',
        'deleted_locally_only' => 'The file was marked as deleted, but the SharePoint operation failed.',
        'uploaded_many' => 'Files uploaded: :count.',
        'uploaded_partially' => 'Uploaded :uploaded of :total. Failed: :failed.',
        'upload_failed' => 'Could not upload: :failed.',
        'link_failed' => 'Could not open the file. Try again or contact an administrator.',
        'file_missing' => 'This file is no longer in SharePoint.',
        'link_revoked' => 'The link no longer works. Opening the file creates a new one.',
        'link_revoke_failed' => 'Could not revoke the link. Try again or contact an administrator.',
    ],
];
