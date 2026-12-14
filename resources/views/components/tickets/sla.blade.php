@props(['ticket'])

{{-- Resolution deadline: relative time for active tickets, red when overdue. --}}
@if (! $ticket->status->isActive())
    <span class="text-zinc-400">—</span>
@elseif ($ticket->sla_due_at === null)
    <span class="text-zinc-400">{{ __('tickets.sla.none') }}</span>
@elseif ($ticket->isOverdue())
    <span class="inline-flex items-center gap-1" title="{{ $ticket->sla_due_at->isoFormat('LLL') }}" data-test="sla-overdue">
        <flux:badge size="sm" color="red" icon="exclamation-triangle">{{ __('tickets.sla.overdue') }}</flux:badge>
        <span class="text-xs text-red-600 dark:text-red-400">{{ $ticket->sla_due_at->diffForHumans() }}</span>
    </span>
@else
    <span class="text-sm text-zinc-600 dark:text-zinc-300" title="{{ $ticket->sla_due_at->isoFormat('LLL') }}">{{ $ticket->sla_due_at->diffForHumans() }}</span>
@endif
