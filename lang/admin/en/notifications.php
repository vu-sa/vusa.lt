<?php

return [
    // Categories
    'categories' => [
        'comment' => 'Comments',
        'task' => 'Tasks',
        'reservation' => 'Reservations',
        'meeting' => 'Meetings',
        'registration' => 'Registrations',
        'user' => 'User',
        'duty' => 'Duties',
        'system' => 'System',
    ],

    // Channels
    'channels' => [
        'push_enable' => 'Enable',
        'push_disable' => 'Disable',
    ],

    // Digest
    'digest_subject_categories' => '{1} :count notification: :categories|[2,*] :count notifications: :categories',
    'meeting_created_digest_group' => 'New meetings created',
    'meeting_agenda_completed_digest_group' => 'Meeting agendas completed',
    'reservation_status_batch_body' => ':changes.',
    'reservation_status_batch_body_with_user' => ':user changed resource statuses: :changes.',
    'reservation_batch_hint_reserved' => 'You will find a task to pick up the approved resources (:date).',
    'reservation_batch_hint_lent' => 'You will find a task to return the lent resources (:date).',

    'digest_footer' => 'You can change notification settings in your profile.',
    'digest_more_items' => '{1} :count more item|[2,*] :count more items',
    'digest_open_system' => 'Open My VU SR',
    'view_all' => 'View All Notifications',
    'toast_fallback_title' => 'New Notification',

    'quote' => '“:text”',

    // Comment notifications
    'comment_digest_group' => 'New comments',
    'comment_posted_title' => 'New comment: :name',
    'comment_posted_body' => ':commenter left a comment',
    'comment_mentioned_body' => ':commenter mentioned you in a comment',
    'comment_poll_body' => ':commenter started a poll',
    'poll_posted_title' => 'New poll: :name',
    'poll_mentioned_body' => ':commenter mentioned you in a poll',

    // Assignment notifications
    'assigned_to_resource_title' => 'Assigned to: :resource',
    'assigned_to_resource_body' => ':assigner added you to this.',

    // Task notifications
    'task_assigned_title' => 'New task: :task',
    'task_assigned_body' => 'Complete it by the deadline.',
    'task_assigned_body_with_assigner' => ':assigner asks you to complete it by the deadline.',
    'task_reminder_title' => 'Due soon: :task',
    'task_reminder_deadline_title' => 'Deadline: :task',
    'task_reminder_body' => ':days days left until the deadline.',
    'task_reminder_deadline' => 'The task deadline is :date.',
    'task_auto_completed_title' => 'Automatically completed: :task',
    'task_auto_completed_body' => 'Reason: :reason.',
    'task_auto_completed_body_with_user' => ':user performed the action. Reason: :reason.',
    'task_overdue_title' => '{1} You have :count overdue task|[2,*] You have :count overdue tasks',
    'task_overdue_body_single' => ':task',
    'task_overdue_body_multiple_more' => ':tasks and :count more',
    'overdue_tasks' => 'Overdue Tasks',
    'activity_request_multi_title' => 'Did your institutions meet?',
    'activity_request_note' => ':name writes: “:note”',
    'action_register_meeting' => 'Yes, it met',
    'action_report_activity' => 'No, it did not',
    'action_not_mine' => 'I do not represent this institution',
    'action_answer' => 'Answer',
    'action_open_institution' => 'Open institution',
    'activity_not_mine_title' => 'Check the representatives of “:institution”',
    'activity_not_mine_body' => ':name says they do not represent this institution. Check its representative and secretary lists.',

    // Registration notifications
    'member_registered_title' => 'Member registration: :name',
    'member_registered_body' => 'Wants to join :institution. Get in touch about the next steps – we have sent the confirmation.',
    'student_rep_registered_title' => 'Representative registration: :name',
    'student_rep_registered_body' => 'Wants to represent students at :institution. Get in touch about the next steps – we have sent the confirmation.',

    // Reservation notifications
    'reservation_status_changed_title' => 'Status changed: :reservation',
    'reservation_status_changed_body' => 'Resource “:resource” status: :status.',
    'reservation_status_changed_body_with_user' => ':user changed resource “:resource” status to :status.',
    'reservation_task_hint_pickup' => 'Pick it up by :date.',
    'reservation_task_hint_return' => 'Return it by :date.',
    'reservation_draft_item_taken_title' => 'Not enough left for your reservation',
    'reservation_draft_item_taken_body' => '{1} Someone reserved :resources, so there is no longer enough of it for your chosen time. Change the quantity or the time.|[2,*] Someone reserved :resources, so there is no longer enough of them for your chosen time. Change the quantities or the time.',

    // Approval notifications
    'approval_requested_title' => 'Review for approval: :item',
    'approval_requested_body' => 'Review it and make a decision.',

    // Meeting notifications
    'meeting_reminder_title' => 'Upcoming meeting: :meeting',
    'meeting_reminder_soon_title' => 'Meeting soon: :meeting',
    'meeting_reminder_body' => ':meeting starts in :hours hours.',
    'meeting_reminder_body_duration' => ':meeting starts in :duration.',
    'meeting_reminder_body_one_hour' => ':meeting starts in an hour.',
    'meeting_created_title' => 'New meeting: :institution',
    'meeting_created_body' => ':meeting takes place on :date.',
    'meeting_created_body_past' => ':meeting took place on :date.',
    'meeting_phrase' => 'The :noun of :institutions',
    'meeting_phrase_joint' => 'The :noun of :institutions',
    'meeting_phrase_without_institution' => 'The :noun',
    'meeting_agenda_items' => ':count item|:count items',
    'meeting_agenda_items_accusative' => ':count item|:count items',
    'quoted' => '“:text”',
    'list_and' => 'and',
    'agenda_items_waiting_count' => [
        'one' => ':count item',
        'few' => ':count items',
        'many' => ':count items',
    ],
    'agenda_items_waiting_title' => ':institution passed on :items',
    'agenda_items_waiting_body' => 'Waiting for: :receiver',
    'agenda_items_waiting_action' => 'View items',
    'meeting_agenda_completed_title' => 'Agenda completed: :institution',
    'meeting_agenda_completed_body' => 'The whole agenda is filled in – :items.',
    'meeting_agenda_completed_body_with_user' => ':user filled in the whole agenda – :items.',
    'meeting_agenda_additional_votes_note' => 'If there were additional votes, don\'t forget to add them.',

    // Duty notifications
    'duty_expiring_title' => 'Duty period ending: :duty',
    'access_changed_title' => 'Your access changed',
    'access_changed_body' => 'Your duties changed. Check what you can do now.',
    'duty_expiring_body' => 'Your last day in office is :date. Prepare to hand over your experience.',

    'key_expiring_title' => 'Key expiring: :key',
    'key_expired_title' => 'Key expired: :key',
    'key_expiring_body' => 'The key is valid until :date. Create a new one, set it on the server and update the date in the settings.',
    'key_expired_body' => 'The key expired on :date, so features that use it may not work. Create a new one, set it on the server and update the date in the settings.',
    'action_update_key_date' => 'Update date',
    'system_failure_title' => 'System task failed: :task',
    'system_failure_body' => 'System status shows the error and when the task last succeeded.',
    'action_open_system_status' => 'Open system status',

    // System notifications
    'welcome_title' => 'Welcome to My VU SR! 🎉',
    'welcome_body' => 'Great job, :name! You\'ve completed your first intro to the platform. Enjoy exploring!',
    'test_notification_title' => 'Test notification',
    'test_notification_body' => 'Push notifications are working.',

    // Test email
    'test_email_button' => 'Send test email',
    'test_email_hint' => 'The email is sent to your saved addresses. Save your changes first.',
    'test_email_sent' => 'Test email sent to: :emails',
    'test_email_failed' => 'Could not send the email: :error',

    // Actions
    'action_view_comment' => 'View comment',
    'action_view_resource' => 'View resource',
    'action_view_details' => 'View details',
    'action_view_tasks' => 'View tasks',
    'action_view_registration' => 'View registration',
    'action_view_reservation' => 'View reservation',
    'action_review_reservation_draft' => 'Review reservation',
    'action_view_meeting' => 'View meeting',
    'action_view_duty' => 'View duty',
    'action_view_access' => 'View my responsibilities',

    'action_open_support_request' => 'Open request',
    'support_request_created_title' => 'New support request: :title',
    'support_request_created_body' => ':user submitted this request. Review it and assign someone to handle it.',
    'support_request_assigned_title' => 'Request assigned to you: :title',
    'support_request_assigned_body' => ':user assigned this request to you.',
    'support_request_involved_title' => 'Request discussion: :title',
    'support_request_involved_body' => ':user included you in this request. You can see and comment on it.',
    'support_request_status_changed_title' => 'Request status: :title',
    'support_request_status_changed_body' => 'New status: :status.',
    'support_request_status_changed_body_with_user' => ':user changed the status to :status.',
    // Email footer: sign-off and "why you got this"
    'mail' => [
        'why_received' => 'You are getting this email because “:category” emails are turned on in your notification settings.',
        'settings_link' => 'Change notification settings',
    ],

    // Context rows (label/value pairs shown under a notification)
    'context' => [
        'institution' => 'Institution',
        'deadline' => 'Deadline',
        'days_overdue' => 'Overdue by',
        'days_since_activity' => 'No activity for',
        'days_value' => ':count d.',
        'date' => 'Time',
        'format' => 'Format',
        'step' => 'Step',
        'access_started' => 'From :date you have',
        'access_ended' => 'From :date you no longer have',
        'since' => 'Period',
        'asked_by' => 'Asked by',
        'type' => 'Type',
        'visibility' => 'Visibility',
    ],

    // One entry per NotificationType
    'types' => [
        'task_assigned' => [
            'label' => 'A task is assigned to you',
            'description' => 'When someone assigns you a task. Automatic tasks, e.g. filling in a meeting agenda, appear in Tasks without a separate notice; you are reminded of them before the deadline.',
        ],
        'task_reminder' => [
            'label' => 'Task deadline is near',
            'description' => 'One reminder, 3 days or 1 day before an open task is due. A missed reminder can arrive up to two days later.',
        ],
        'task_overdue' => [
            'label' => 'Overdue tasks',
            'description' => 'In the Monday digest if a task became overdue since your last summary. If nothing new is overdue, at most once every 4 weeks.',
        ],
        'task_auto_completed' => [
            'label' => 'Task completed automatically',
            'description' => 'When the system closes your task itself, e.g. after a reservation decision.',
        ],
        'meeting_reminder' => [
            'label' => 'Upcoming meeting',
            'description' => 'The chosen number of hours before a meeting of an institution you hold a duty in. Reminders set for at least 24 hours ahead can arrive up to 3 hours late.',
        ],
        'institution_activity' => [
            'label' => 'Did the institution meet?',
            'description' => 'When your institution has had no recorded meeting for a long time, or a coordinator asks whether it met. Answer with one button, no sign-in needed.',
        ],
        'institution_activity_not_mine' => [
            'label' => 'Email reached the wrong person',
            'description' => 'When someone asked “Did the institution meet?” answers that they do not represent it.',
        ],
        'meeting_created' => [
            'label' => 'New meeting created',
            'description' => 'When a meeting is created in an institution you represent, coordinate or oversee.',
        ],
        'agenda_items_waiting' => [
            'label' => 'Items waiting for consideration',
            'description' => 'When another institution passes items to your institution. Current secretaries receive this notice, or current student representatives if no secretary is appointed.',
        ],
        'meeting_agenda_completed' => [
            'label' => 'Meeting agenda filled in',
            'description' => 'When the agenda of a meeting you coordinate or oversee is complete.',
        ],
        'followed_institution_activity' => [
            'label' => 'Meetings of followed institutions',
            'description' => 'When a followed institution gets a new meeting or its agenda is filled in. You follow institutions from the institution list.',
        ],
        'approval_requested' => [
            'label' => 'Approval request',
            'description' => 'When a new or handed-over reservation needs your review, or your tenant submits a survey you can review.',
        ],
        'reservation_status_changed' => [
            'label' => 'Reservation status changed',
            'description' => 'When a resource you reserved is picked up, returned or changes status. Reservations that ended more than 14 days ago are left out.',
        ],
        'assigned_to_resource' => [
            'label' => 'Added to a reservation',
            'description' => 'When someone adds you to their reservation.',
        ],
        'reservation_draft_item_taken' => [
            'label' => 'Draft is short of resources',
            'description' => 'When others reserved resources your unsubmitted reservation needed.',
        ],
        'comment_mention' => [
            'label' => 'You were mentioned',
            'description' => 'When someone tags you with @name in a comment.',
        ],
        'comment_activity' => [
            'label' => 'New comments',
            'description' => 'When someone comments on your meeting, task or other record, or replies to your comment.',
        ],
        'duty_expiring' => [
            'label' => 'Your duty period is ending',
            'description' => 'About 30 days before your duty ends.',
        ],
        'access_changed' => [
            'label' => 'Your access changed',
            'description' => 'When a duty of yours starts or ends and what you can see changes.',
        ],
        'member_registration' => [
            'label' => 'New member registration',
            'description' => 'When someone registers to become a VU SR member in your tenant.',
        ],
        'student_rep_registration' => [
            'label' => 'Student representative registration',
            'description' => 'When someone registers to become a student representative in your tenant.',
        ],
        'support_request_created' => [
            'label' => 'New support request',
            'description' => 'When someone submits a support request. Sent to platform administrators.',
        ],
        'support_request_assigned' => [
            'label' => 'Support request assigned to you',
            'description' => 'When you are made responsible for a support request.',
        ],
        'support_request_involved' => [
            'label' => 'Added to a support request',
            'description' => 'When you are marked as one of the people involved in a support request.',
        ],
        'support_request_status_changed' => [
            'label' => 'Support request status',
            'description' => 'When the status of a support request you submitted or are involved in changes.',
        ],
        'key_expiring' => [
            'label' => 'A key is about to expire',
            'description' => '30 and 7 days before a system key expires, and on the expiry day.',
        ],
        'system_failure' => [
            'label' => 'A system task failed',
            'description' => 'When a scheduled or background system task fails, at most once a day for each task.',
        ],
        'season_greeting' => [
            'label' => 'Christmas greeting',
            'description' => 'Once a year, before Christmas: a greeting with a picture of the shared tree and an invitation to visit it.',
        ],
    ],

    // Preferences UI
    'preferences' => [
        'lead' => 'Choose how each notification reaches you. The bell always shows everything.',
        'email_label' => 'Email',
        'push_label' => 'Push',
        'email_immediate' => 'Email at once',
        'email_digest' => 'In digest',
        'email_off' => 'No email',
        'email_locked' => 'Sent to the duty inbox',
        'summary_immediate' => ':count right away',
        'summary_digest' => ':count in the digest',
        'summary_off' => ':count without email',
        'summary_push' => ':count with push',
        'section_all' => 'All',
        'push_no_devices' => 'You have no connected devices, so push notifications won\'t arrive. Turn them on in the side panel.',
        'emails_title' => 'Emails',
        'mute_description' => 'While muted, emails, push notifications and queued digests are skipped rather than sent later. The bell still shows everything.',
        'mute_week' => '1 week',
        'mute_month' => '1 month',
        'unmuted' => 'Notifications are back on.',
        'title' => 'Notification Settings',
        'mute_all' => 'Temporary Mute',
        'muted_until' => 'Muted until :date',
        'unmute' => 'Unmute',
        'personal_email' => 'personal',
        'duty_email' => 'duty',
        'task_reminder_days' => 'When to remind you about a task',
        'meeting_reminder_hours' => 'Meeting Reminder Hours',
        'emails_hint' => 'Both immediate emails and the digest go here. With no address selected, they go to :email.',
        'emails_label' => 'Addresses',
        'digest_daily' => 'Daily, at your chosen time',
        'digest_every_four_hours' => 'Every 4 hours',
        'digest_send_hour' => 'Delivery time',
        'digest_label' => 'Digest',
        'digest_hint' => 'Choose a daily delivery time between 07:00 and 21:00 Lithuania time, or delivery every 4 hours.',
        'section_all_label' => 'All notifications in this section',
        'push_off_all' => 'Turn push off for all',
        'push_on_all' => 'Turn push on for all',
        'reset' => 'Restore defaults',
        'reset_title' => 'Restore the default settings?',
        'reset_description' => 'Email and push choices for every notification, reminder times and the digest schedule go back to their defaults. Your email addresses and mute stay as they are.',
        'reset_done' => 'Notification settings restored.',
        'how_title' => 'Who gets notifications, and when?',
        'how_bell' => 'The bell and the notification centre show all your notifications — even with email off or notifications muted.',
        'how_email' => '“Email at once” sends its own email right away; “In digest” bundles it with others at your chosen frequency. The daily digest arrives at your chosen time (15:00 by default), in Lithuania time.',
        'how_quiet' => 'From 22:00 to 07:00, push notifications and digests wait until morning; urgent emails still go at once.',
        'how_mute' => 'While muted, emails, push notifications and queued digests are skipped rather than sent later, except registration emails to a duty inbox.',
        'how_tasks' => 'Task notifications go to the people the task is assigned to who still hold a duty in that institution. When secretaries are appointed for the cadence, meeting tasks go to them rather than to every representative. Automatic tasks are created without a separate notice; reminders follow as the deadline approaches.',
        'how_meetings' => 'Meeting reminders go to everyone holding a duty in the institution on the meeting day, and to that cadence\'s secretaries. Coordinators and whoever carries the agenda task hear about a new meeting (except the person who created it); only coordinators hear about a filled-in agenda. Items passed on by another institution go to current secretaries, or to student representatives if no secretary is appointed. Messages about a passed-on item go to the secretaries of both institutions, or to student representatives if no secretary is appointed.',
        'how_followed' => 'Followed-institution notices reach you only when your duties do not already bring you the same news. Unfollow the institution to stop receiving these notices.',
        'how_reservations' => 'Review requests go to people holding the reservation-handling purpose. Outstanding reviews and their reminders follow current holders after a handover. Reservation participants hear about status changes. Survey reviewers are notified when a survey is submitted for their review.',
        'how_self' => 'You are never notified about your own action (an approval, closing a task, a status change).',
        'how_list' => 'You only see the notifications your duties and responsibilities can bring you.',
    ],

    // Notifications index page
    'index' => [
        'filter_unread' => 'Unread',
        'mark_all_read' => 'Mark all as read',
        'delete_read' => 'Delete read',
        'delete_all' => 'Delete all',
        'empty_unread_title' => 'No new notifications',
        'empty_all_title' => 'No notifications',
        'empty_unread_body' => 'You have read all your notifications! New notifications will appear here.',
        'empty_all_body' => 'No notifications yet. They will appear here when you receive new ones.',
        'deleted' => 'Notification deleted.',
        'all_marked_read' => 'All notifications marked as read.',
        'read_deleted' => 'Read notifications deleted.',
        'all_deleted' => 'All notifications deleted.',
    ],

    // Push device management UI
    'push_devices' => [
        'title' => 'Push Notification Devices',
        'this_device' => 'This Device',
        'all_devices' => 'All Devices',
        'no_devices' => 'No devices with push notifications enabled',
        'unknown_device' => 'Unknown Device',
        'current_badge' => 'This',
        'send_test' => 'Send Test Notification',
        'status_not_supported' => 'Push notifications are not supported in this browser',
        'status_blocked' => 'Push notifications are blocked in browser settings',
        'status_enabled' => 'Push notifications are enabled',
        'status_disabled' => 'Push notifications are disabled',
        'worker_missing' => 'Push notifications are not ready in this browser yet. Reload the page; if that does not help, clear the site data.',
        'subscribe_failed' => 'Could not turn push notifications on. Check the browser permission and try again.',
        'subscribed' => 'Push notification subscription created.',
        'unsubscribed' => 'Push notification subscription removed.',
        'subscription_not_found' => 'Subscription not found.',
        'enable_first' => 'Enable push notifications first.',
        'test_result' => 'The push service accepted the notification for :accepted of :total devices. If you do not see it, check the device\'s notification permission for the browser.',
        'test_failed' => 'No device accepted the notification. Stale devices were removed — turn push on again on this device.',
    ],
];
