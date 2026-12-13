<?php

return [

    'errors' => [
        'invalid_transition' => 'A ticket cannot move from ":from" to ":to".',
        'invalid_assignee' => 'Tickets can only be assigned to an active agent or admin.',
    ],

    'auto_close' => [
        'done' => 'Closed :count resolved ticket(s).',
        'invalid_days' => 'The number of days must be at least 1.',
    ],

];
