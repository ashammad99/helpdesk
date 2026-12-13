<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Contracts\HasBadge;

/**
 * Application roles. The values are the spatie/laravel-permission role names.
 */
enum Role: string implements HasBadge
{
    use HasTranslatedLabel;

    case Requester = 'requester';
    case Agent = 'agent';
    case Admin = 'admin';

    public static function translationGroup(): string
    {
        return 'role';
    }

    public function color(): string
    {
        return match ($this) {
            self::Requester => 'zinc',
            self::Agent => 'sky',
            self::Admin => 'purple',
        };
    }

    /**
     * Staff can work tickets (view the queue, comment internally, change status).
     */
    public function isStaff(): bool
    {
        return $this !== self::Requester;
    }
}
