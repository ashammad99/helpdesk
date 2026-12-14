<?php

return [

    'nav' => [
        'group' => 'Support',
        'my_tickets' => 'My tickets',
        'new_ticket' => 'New ticket',
        'queue' => 'Ticket queue',
    ],

    'fields' => [
        'reference' => 'Reference',
        'subject' => 'Subject',
        'status' => 'Status',
        'priority' => 'Priority',
        'category' => 'Category',
        'requester' => 'Requested by',
        'assignee' => 'Assigned to',
        'created' => 'Created',
        'updated' => 'Last update',
        'description' => 'Description',
        'attachments' => 'Attachments',
        'no_category' => 'Uncategorized',
        'unassigned' => 'Not assigned yet',
        'sla' => 'SLA',
    ],

    'index' => [
        'heading' => 'My tickets',
        'subheading' => 'Track the requests you have raised with the IT helpdesk.',
        'search' => 'Search by reference or subject',
        'filter' => [
            'active' => 'Active',
            'resolved' => 'Resolved',
            'closed' => 'Closed',
            'all' => 'All',
        ],
        'empty' => 'You have not raised any tickets yet.',
        'no_results' => 'No tickets match your search.',
    ],

    'create' => [
        'heading' => 'Raise a new ticket',
        'subheading' => 'Describe the problem and the IT team will get back to you.',
        'subject_placeholder' => 'e.g. Cannot connect to the VPN',
        'category_placeholder' => 'Choose a category',
        'description_placeholder' => 'What happened, since when, and any error message you see.',
        'attachments_help' => 'Up to :count files, :size MB each. Allowed: :types.',
        'remove_file' => 'Remove :name',
        'submit' => 'Submit ticket',
        'created' => 'Ticket :reference has been created.',
    ],

    'show' => [
        'ticket' => 'Ticket',
        'back' => 'Back to my tickets',
        'progress' => 'Progress',
        'conversation' => 'Conversation',
        'no_comments' => 'No replies yet. The IT team will reply here.',
        'support_team' => 'IT support',
        'internal_note' => 'Internal note',
        'you' => 'You',
        'reply' => 'Your reply',
        'reply_placeholder' => 'Write a reply…',
        'send' => 'Send reply',
        'reply_sent' => 'Your reply has been sent.',
        'reopen' => 'Reopen ticket',
        'reopened' => 'The ticket has been reopened.',
        'notice' => [
            'pending_user' => 'The IT team is waiting for your reply. Replying will move the ticket back to the team.',
            'resolved' => 'This ticket was resolved. If the problem persists, reply or reopen it within :days days.',
            'closed' => 'This ticket is closed. Please raise a new ticket if you need more help.',
        ],
    ],

    'queue' => [
        'heading' => 'Ticket queue',
        'subheading' => 'Every ticket raised with the helpdesk. You can work unassigned tickets and your own.',
        'search' => 'Search reference, subject or requester',
        'status_active' => 'Active',
        'status_all' => 'All statuses',
        'priority_all' => 'All priorities',
        'assignee_all' => 'All assignees',
        'assignee_me' => 'Assigned to me',
        'assignee_unassigned' => 'Unassigned',
        'category_all' => 'All categories',
        'overdue_only' => 'Overdue only',
        'sort' => [
            'due' => 'SLA due first',
            'newest' => 'Newest first',
            'updated' => 'Recently updated',
        ],
        'chips' => [
            'mine' => 'Mine',
            'unassigned' => 'Unassigned',
            'overdue' => 'Overdue',
        ],
        'take' => 'Take',
        'taken' => 'Ticket :reference is now assigned to you.',
        'empty' => 'No tickets match these filters.',
        'reset' => 'Clear filters',
    ],

    'sla' => [
        'overdue' => 'Overdue',
        'none' => 'No SLA',
    ],

    'staff' => [
        'heading' => 'Manage ticket',
        'back' => 'Back to the queue',
        'status_placeholder' => 'Move to…',
        'apply' => 'Apply',
        'assign_to_me' => 'Assign to me',
        'updated' => 'Ticket updated.',
        'read_only' => 'Assigned to :name. Only an admin can take over this ticket.',
        'internal' => 'Internal note (visible to staff only)',
        'note_added' => 'Internal note added.',
        'sla_due' => 'Resolution due',
        'first_response' => 'First response',
        'awaiting_response' => 'Awaiting first response',
        'timeline' => 'Timeline',
    ],

    'timeline' => [
        'created' => 'Ticket created',
        'status_changed' => 'Status changed from ":from" to ":to"',
        'priority_changed' => 'Priority changed from ":from" to ":to"',
        'assigned' => 'Assigned to :name',
        'unassigned' => 'Unassigned (was :name)',
        'auto_closed' => 'Closed automatically after :days days resolved',
        'system' => 'System',
        'unknown_user' => 'Unknown user',
    ],

    'errors' => [
        'invalid_transition' => 'A ticket cannot move from ":from" to ":to".',
        'invalid_assignee' => 'Tickets can only be assigned to an active agent or admin.',
        'too_many_requests' => 'Too many requests. Please try again in :seconds seconds.',
    ],

    'auto_close' => [
        'done' => 'Closed :count resolved ticket(s).',
        'invalid_days' => 'The number of days must be at least 1.',
    ],

];
