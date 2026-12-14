<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Figures for the dashboard, always limited to the tickets the viewer may see (visibleTo), so a
 * requester sees their own numbers and staff see the whole helpdesk.
 *
 * Durations are computed in PHP from the timestamps, keeping the queries DB-agnostic
 * (no TIMESTAMPDIFF / EXTRACT(EPOCH ...)).
 */
class DashboardMetrics
{
    /** Window, in days, for the resolution figures. */
    public const RESOLUTION_WINDOW_DAYS = 30;

    /**
     * @return array{
     *     open: int,
     *     overdue: int,
     *     unassigned: int,
     *     mine: int,
     *     by_status: array<string, int>,
     *     resolved_count: int,
     *     average_resolution_seconds: int|null,
     *     sla_met_percent: int|null,
     * }
     */
    public function for(User $viewer): array
    {
        $counts = $this->visible($viewer)
            ->active()
            ->toBase()
            ->select('status')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $byStatus = [];
        foreach (TicketStatus::activeCases() as $status) {
            $byStatus[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return [
            'open' => array_sum($byStatus),
            'overdue' => $this->visible($viewer)->overdue()->count(),
            'unassigned' => $this->visible($viewer)->active()->whereNull('assignee_id')->count(),
            'mine' => $this->visible($viewer)->active()->where('assignee_id', $viewer->id)->count(),
            'by_status' => $byStatus,
            ...$this->resolution($viewer),
        ];
    }

    /**
     * Average time from creation to resolution, and the share resolved within the SLA, for tickets
     * resolved in the last RESOLUTION_WINDOW_DAYS days (resolved or since closed; reopened tickets
     * have no resolved_at until they are resolved again).
     *
     * @return array{resolved_count: int, average_resolution_seconds: int|null, sla_met_percent: int|null}
     */
    private function resolution(User $viewer): array
    {
        $count = 0;
        $totalSeconds = 0;
        $withSla = 0;
        $metSla = 0;

        $tickets = $this->visible($viewer)
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '>=', now()->subDays(self::RESOLUTION_WINDOW_DAYS))
            ->select(['id', 'created_at', 'resolved_at', 'sla_due_at'])
            ->lazyById(500);

        foreach ($tickets as $ticket) {
            $resolvedAt = $ticket->resolved_at;
            if ($resolvedAt === null || $ticket->created_at === null) {
                continue;
            }

            $count++;
            $totalSeconds += max(0, (int) $ticket->created_at->diffInSeconds($resolvedAt));

            if ($ticket->sla_due_at !== null) {
                $withSla++;
                $metSla += $resolvedAt->lessThanOrEqualTo($ticket->sla_due_at) ? 1 : 0;
            }
        }

        return [
            'resolved_count' => $count,
            'average_resolution_seconds' => $count > 0 ? intdiv($totalSeconds, $count) : null,
            'sla_met_percent' => $withSla > 0 ? (int) round($metSla / $withSla * 100) : null,
        ];
    }

    /**
     * @return Builder<Ticket>
     */
    private function visible(User $viewer): Builder
    {
        return Ticket::query()->visibleTo($viewer);
    }
}
