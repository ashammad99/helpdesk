<?php

return [

    'mail' => [
        'greeting' => 'Hello!',
        'greeting_name' => 'Hello :name,',
        'error_greeting' => 'Whoops!',
        'salutation' => 'Regards,',
        'rights' => 'All rights reserved.',
        'trouble_clicking' => 'If the ":actionText" button does not work, copy and paste this link into your browser:',
        'view_ticket' => 'View ticket',
    ],

    'password_link' => [
        'subject' => 'Choose your helpdesk password',
        'line' => 'Use the button below to choose a password for your account (:email).',
        'action' => 'Choose password',
        'expires' => 'This link expires in :count minutes.',
        'ignore' => 'If you did not expect this email, you can ignore it.',
    ],

    'status_changed' => [
        'subject' => '[:reference] Your ticket is now: :status',
        'line' => 'The status of your ticket ":subject" changed from ":from" to ":to".',
        'resolved_hint' => 'If the problem is not solved, you can reopen the ticket from its page within :days days.',
        'closed_automatically' => 'The ticket was closed automatically :days days after it was resolved.',
    ],

    'commented' => [
        'subject' => '[:reference] New reply to your ticket',
        'line' => ':author replied to your ticket ":subject".',
    ],

    'assigned' => [
        'subject' => '[:reference] Ticket assigned to you',
        'line' => ':actor assigned the ticket ":subject" to you.',
        'details' => 'Priority: :priority. Resolution due: :due.',
        'due_none' => 'not set',
    ],

];
