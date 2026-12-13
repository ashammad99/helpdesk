<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Contracts\HasBadge;
use App\Exceptions\InvalidStatusTransition;

/**
 * Ticket lifecycle. The allowed transitions below are the single source of truth for the workflow.
 */
enum TicketStatus: string implements HasBadge
{
    use HasTranslatedLabel;

    case New = 'new';
    case Open = 'open';
    case InProgress = 'in_progress';
    case PendingUser = 'pending_user';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public static function translationGroup(): string
    {
        return 'ticket_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'blue',
            self::Open => 'sky',
            self::InProgress => 'amber',
            self::PendingUser => 'violet',
            self::Resolved => 'green',
            self::Closed => 'zinc',
        };
    }

    /**
     * Statuses this one may move to.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::New => [self::Open, self::InProgress, self::PendingUser, self::Resolved],
            self::Open => [self::InProgress, self::PendingUser, self::Resolved],
            self::InProgress => [self::Open, self::PendingUser, self::Resolved],
            self::PendingUser => [self::InProgress, self::Resolved],
            self::Resolved => [self::Closed, self::Open],
            self::Closed => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * @throws InvalidStatusTransition
     */
    public function ensureCanTransitionTo(self $target): void
    {
        if (! $this->canTransitionTo($target)) {
            throw InvalidStatusTransition::between($this, $target);
        }
    }

    /**
     * Still waiting for work: counts towards the open queue and the SLA.
     */
    public function isActive(): bool
    {
        return ! in_array($this, [self::Resolved, self::Closed], true);
    }

    /**
     * No further transitions are possible.
     */
    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    /**
     * @return list<self>
     */
    public static function activeCases(): array
    {
        return array_values(array_filter(self::cases(), fn (self $status) => $status->isActive()));
    }
}
