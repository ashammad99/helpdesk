<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;

/**
 * Entries in a ticket's audit trail (activity_log, log name "ticket"), rendered as its timeline.
 */
enum TicketEvent: string
{
    use HasTranslatedLabel;

    case Created = 'created';
    case StatusChanged = 'status_changed';
    case PriorityChanged = 'priority_changed';
    case Assigned = 'assigned';

    public static function translationGroup(): string
    {
        return 'ticket_event';
    }
}
