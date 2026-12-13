<?php

return [

    'nav' => [
        'group' => 'Support',
        'my_tickets' => 'My tickets',
        'new_ticket' => 'New ticket',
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
