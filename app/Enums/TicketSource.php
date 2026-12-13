<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Contracts\HasBadge;

/**
 * The channel a ticket arrived through. Only "web" and "agent" exist in Phase 1;
 * "email" and "whatsapp" are reserved for the Phase 2 intake channels.
 */
enum TicketSource: string implements HasBadge
{
    use HasTranslatedLabel;

    case Web = 'web';
    case Email = 'email';
    case Whatsapp = 'whatsapp';
    case Agent = 'agent';

    public static function translationGroup(): string
    {
        return 'ticket_source';
    }

    public function color(): string
    {
        return match ($this) {
            self::Web => 'indigo',
            self::Email => 'cyan',
            self::Whatsapp => 'emerald',
            self::Agent => 'zinc',
        };
    }
}
