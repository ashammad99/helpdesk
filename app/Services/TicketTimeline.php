<?php

namespace App\Services;

use App\Actions\Tickets\CloseStaleResolvedTickets;
use App\Enums\TicketEvent;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonInterface;
use Spatie\Activitylog\Models\Activity;

/**
 * Turns a ticket's audit trail into readable, translated timeline entries for staff.
 */
class TicketTimeline
{
    /**
     * @return list<array{event: TicketEvent, at: CarbonInterface|null, actor: string, description: string}>
     */
    public function for(Ticket $ticket): array
    {
        $activities = $ticket->activities()->with('causer')->oldest('id')->get();

        $assigneeIds = $activities
            ->where('event', TicketEvent::Assigned->value)
            ->flatMap(fn (Activity $activity) => [$activity->properties->get('from'), $activity->properties->get('to')])
            ->filter()
            ->unique();

        /** @var array<int, string> $names */
        $names = User::query()->whereIn('id', $assigneeIds)->pluck('name', 'id')->all();

        $entries = [];

        foreach ($activities as $activity) {
            $event = TicketEvent::tryFrom((string) $activity->event);

            if ($event === null) {
                continue;
            }

            $causer = $activity->causer;

            $entries[] = [
                'event' => $event,
                'at' => $activity->created_at,
                'actor' => $causer instanceof User ? $causer->name : __('tickets.timeline.system'),
                'description' => $this->describe($event, $activity, $names),
            ];
        }

        return $entries;
    }

    /**
     * @param  array<int, string>  $names
     */
    private function describe(TicketEvent $event, Activity $activity, array $names): string
    {
        $from = $activity->properties->get('from');
        $to = $activity->properties->get('to');

        return match ($event) {
            TicketEvent::Created => __('tickets.timeline.created'),
            TicketEvent::StatusChanged => $activity->properties->get('automatic')
                ? __('tickets.timeline.auto_closed', ['days' => $activity->properties->get('after_days', CloseStaleResolvedTickets::DEFAULT_DAYS)])
                : __('tickets.timeline.status_changed', [
                    'from' => TicketStatus::tryFrom((string) $from)?->label() ?? (string) $from,
                    'to' => TicketStatus::tryFrom((string) $to)?->label() ?? (string) $to,
                ]),
            TicketEvent::PriorityChanged => __('tickets.timeline.priority_changed', [
                'from' => TicketPriority::tryFrom((string) $from)?->label() ?? (string) $from,
                'to' => TicketPriority::tryFrom((string) $to)?->label() ?? (string) $to,
            ]),
            TicketEvent::Assigned => $to === null
                ? __('tickets.timeline.unassigned', ['name' => $names[(int) $from] ?? __('tickets.timeline.unknown_user')])
                : __('tickets.timeline.assigned', ['name' => $names[(int) $to] ?? __('tickets.timeline.unknown_user')]),
        };
    }
}
