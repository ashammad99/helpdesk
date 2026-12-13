<?php

return [

    'ticket_status' => [
        'new' => 'New',
        'open' => 'Open',
        'in_progress' => 'In progress',
        'pending_user' => 'Waiting for user',
        'resolved' => 'Resolved',
        'closed' => 'Closed',
    ],

    'ticket_priority' => [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'critical' => 'Critical',
    ],

    'ticket_source' => [
        'web' => 'Web portal',
        'email' => 'Email',
        'whatsapp' => 'WhatsApp',
        'agent' => 'Logged by agent',
    ],

    'ticket_event' => [
        'created' => 'Ticket created',
        'status_changed' => 'Status changed',
        'priority_changed' => 'Priority changed',
        'assigned' => 'Assignment changed',
    ],

    'role' => [
        'requester' => 'Employee',
        'agent' => 'Technician',
        'admin' => 'Administrator',
    ],

];
