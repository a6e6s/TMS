<?php

return [
    'model' => 'Ticket',
    'plural' => 'Tickets',
    'navigation_label' => 'Tickets',

    'tabs' => [
        'active' => 'Not closed',
        'all' => 'All',
        'unassigned' => 'Unassigned',
        'open' => 'Open',
        'in_progress' => 'In progress',
        'resolved' => 'Resolved',
    ],

    'sections' => [
        'details' => 'Ticket details',
        'reporter' => 'Reporter',
        'triage' => 'Triage',
        'timeline' => 'Timeline',
        'pms' => 'PMS',
        'browser' => 'Submitter browser',
        'screenshots' => 'Screenshots (:count)',
        'ai' => 'AI triage',
    ],

    'fields' => [
        'category' => 'Category',
        'ai_priority' => 'AI suggested priority',
        'ai_confidence' => 'AI confidence',
        'ai_summary' => 'AI summary (English)',
        'ai_summary_ar' => 'AI summary (Arabic)',
        'source_app' => 'Source app',
        'ai_model' => 'AI model',
        'ai_classified_at' => 'Classified at',
        'user_agent' => 'Browser',
        'viewport' => 'Viewport',
        'console_errors' => 'Console errors',
        'pms_sync_status' => 'PMS sync',
        'pms_last_error' => 'Last PMS error',
        'ticket_number' => 'Ticket number',
        'title' => 'Title',
        'description' => 'Description',
        'page_url' => 'Page URL',
        'locale' => 'Ticket language',
        'attachments' => 'Attachments',
        'reporter_name' => 'Reporter name',
        'reporter_email' => 'Reporter email',
        'status' => 'Status',
        'priority' => 'Priority',
        'assignee' => 'Assignee',
        'created_at' => 'Created',
        'updated_at' => 'Last updated',
    ],

    'unassigned' => 'Unassigned',
    'no_console_errors' => 'No console errors were captured.',
    'ai' => [
        'apply_priority' => 'Apply AI priority',
        'priority_applied' => 'AI suggested priority applied.',
        'rerun' => 'Re-run AI triage',
        'queued' => 'AI triage queued.',
        'unclassified' => 'Not classified',
    ],
    'no_screenshots' => 'No screenshots were attached to this ticket.',
    'screenshot_label' => 'Screenshot :number',
    'open_full_size' => 'Open full size',

    'actions' => [
        'change_status' => 'Change status',
        'close' => 'Close ticket',
        'close_confirm_heading' => 'Close this ticket?',
        'close_confirm_description' => 'The ticket will be marked as closed and removed from the open tickets list.',
    ],

    'messages' => [
        'invalid_transition' => 'This status change is not allowed from the current status.',
        'team_lead_required_to_close' => 'Only a Team Lead or Super Admin can close a ticket that is not resolved.',
        'status_updated' => 'Ticket status updated.',
        'ticket_closed' => 'Ticket closed.',
        'status_change_failed' => 'The ticket status could not be changed.',
        'comment_posted' => 'Comment posted.',
    ],

    'comments' => [
        'send' => 'Send comment',
        'title' => 'Comments',
        'internal_help' => 'Internal notes are visible only to staff and are never shown to the reporter.',
        'authors' => [
            'reporter' => 'Reporter',
            'system' => 'System',
        ],
        'fields' => [
            'body' => 'Message',
            'is_internal' => 'Internal note',
            'visibility' => 'Visibility',
            'author' => 'Author',
        ],
    ],

    'pms' => [
        'push_action' => 'Push to PMS',
        'push_modal_heading' => 'Review task before sending to PMS',
        'push_modal_description' => 'This is the content that will be created in the project management system. Edit it if needed, then send.',
        'due_date' => 'Due date (optional)',
        'queued' => 'Push to PMS queued.',
        'completed' => 'Engineering marked the task as completed.',
        'cancelled' => 'Engineering closed this request as cancelled.',
    ],

    'activities' => [
        'title' => 'Activity',
        'system' => 'System',
        'change' => ':from → :to',
        'fields' => [
            'event' => 'Event',
            'change' => 'Change',
            'actor' => 'By',
        ],
        'events' => [
            'ticket_created' => 'Ticket created',
            'status_changed' => 'Status changed',
            'priority_changed' => 'Priority changed',
            'ai_priority_applied' => 'AI raised priority',
            'ai_triage_no_result' => 'AI could not classify',
            'ai_triage_failed' => 'AI triage failed',
            'assignee_changed' => 'Assignee changed',
        ],
    ],
];
