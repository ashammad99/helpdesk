<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Builds the staff ticket queue from the filter values in the URL. Unknown filter values are
 * ignored rather than trusted, and the result is always limited to what the viewer may see.
 */
class TicketQueue
{
    public const SORTS = ['due', 'newest', 'updated'];

    /**
     * @param  string  $status  "active", "all" or a TicketStatus value
     * @param  string  $assignee  "", "me", "unassigned" or a user id
     * @return Builder<Ticket>
     */
    public function query(
        User $viewer,
        string $status = 'active',
        string $priority = '',
        string $assignee = '',
        string $category = '',
        bool $overdueOnly = false,
        string $search = '',
        string $sort = 'due',
    ): Builder {
        $term = trim($search);

        $query = Ticket::query()
            ->visibleTo($viewer)
            ->with(['requester', 'assignee', 'category'])
            ->when($status === 'active', fn (Builder $query) => $query->active())
            ->when(TicketStatus::tryFrom($status), fn (Builder $query, TicketStatus $value) => $query->where('status', $value))
            ->when(TicketPriority::tryFrom($priority), fn (Builder $query, TicketPriority $value) => $query->where('priority', $value))
            ->when($assignee === 'me', fn (Builder $query) => $query->where('assignee_id', $viewer->id))
            ->when($assignee === 'unassigned', fn (Builder $query) => $query->whereNull('assignee_id'))
            ->when(ctype_digit($assignee), fn (Builder $query) => $query->where('assignee_id', (int) $assignee))
            ->when(ctype_digit($category), fn (Builder $query) => $query->where('category_id', (int) $category))
            ->when($overdueOnly, fn (Builder $query) => $query->overdue())
            ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereLike('reference', "%{$term}%")
                ->orWhereLike('subject', "%{$term}%")
                ->orWhereHas('requester', fn (Builder $query) => $query->whereLike('name', "%{$term}%"))));

        return match (in_array($sort, self::SORTS, true) ? $sort : 'due') {
            // Soonest deadline first; tickets without a deadline last (portable across MySQL, PostgreSQL and SQLite).
            'due' => $query->orderByRaw('sla_due_at IS NULL')->orderBy('sla_due_at')->orderBy('id'),
            'newest' => $query->latest('created_at')->latest('id'),
            'updated' => $query->latest('updated_at')->latest('id'),
        };
    }
}
