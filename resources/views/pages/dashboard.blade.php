<?php

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Services\DashboardMetrics;
use Carbon\CarbonInterval;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('overview.heading')] class extends Component {
    /**
     * @return array{open: int, overdue: int, unassigned: int, mine: int, by_status: array<string, int>, resolved_count: int, average_resolution_seconds: int|null, sla_met_percent: int|null}
     */
    #[Computed]
    public function metrics(): array
    {
        return app(DashboardMetrics::class)->for(auth()->user());
    }

    #[Computed]
    public function isStaff(): bool
    {
        return auth()->user()->can('viewQueue', Ticket::class);
    }

    public function duration(?int $seconds): string
    {
        if ($seconds === null) {
            return __('overview.no_data');
        }

        return CarbonInterval::seconds(max($seconds, 60))->cascade()->forHumans(['parts' => 2, 'short' => false]);
    }
}; ?>

@php
    $metrics = $this->metrics;
    $isStaff = $this->isStaff;
    $maxStatus = max(1, ...array_values($metrics['by_status']));
@endphp

<section class="w-full space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('overview.heading') }}</flux:heading>
            <flux:subheading>{{ $isStaff ? __('overview.subheading_staff') : __('overview.subheading_requester') }}</flux:subheading>
        </div>
        <div class="flex gap-2">
            @if ($isStaff)
                <flux:button icon="queue-list" :href="route('tickets.queue')" wire:navigate>{{ __('overview.view_queue') }}</flux:button>
            @else
                <flux:button icon="ticket" :href="route('tickets.index')" wire:navigate>{{ __('overview.view_mine') }}</flux:button>
            @endif
            <flux:button variant="primary" icon="plus" :href="route('tickets.create')" wire:navigate>{{ __('overview.new_ticket') }}</flux:button>
        </div>
    </div>

    <div @class(['grid gap-4 sm:grid-cols-2', 'lg:grid-cols-4' => $isStaff, 'lg:grid-cols-3' => ! $isStaff])>
        <x-dashboard.stat :label="__('overview.open')" :value="$metrics['open']" :href="route($isStaff ? 'tickets.queue' : 'tickets.index')" data-test="stat-open" />

        <x-dashboard.stat
            :label="__('overview.overdue')"
            :value="$metrics['overdue']"
            :hint="__('overview.overdue_hint')"
            :href="$isStaff ? route('tickets.queue', ['overdue' => 1]) : null"
            :tone="$metrics['overdue'] > 0 ? 'danger' : 'neutral'"
            data-test="stat-overdue"
        />

        @if ($isStaff)
            <x-dashboard.stat :label="__('overview.unassigned')" :value="$metrics['unassigned']" :hint="__('overview.mine').': '.$metrics['mine']" :href="route('tickets.queue', ['assignee' => 'unassigned'])" data-test="stat-unassigned" />
        @endif

        <x-dashboard.stat
            :label="__('overview.average_resolution')"
            :value="$this->duration($metrics['average_resolution_seconds'])"
            :hint="__('overview.resolution_window', ['days' => DashboardMetrics::RESOLUTION_WINDOW_DAYS, 'count' => $metrics['resolved_count']])
                .($metrics['sla_met_percent'] !== null ? ' · '.__('overview.sla_met').': '.$metrics['sla_met_percent'].'%' : '')"
            data-test="stat-resolution"
        />
    </div>

    <flux:card class="space-y-4">
        <flux:heading size="lg">{{ __('overview.by_status') }}</flux:heading>

        @if ($metrics['open'] === 0)
            <flux:text>{{ __('overview.nothing_open') }}</flux:text>
        @else
            <ul class="space-y-3" data-test="status-breakdown">
                @foreach ($metrics['by_status'] as $status => $count)
                    @php($statusEnum = TicketStatus::from($status))
                    <li wire:key="status-{{ $status }}">
                        <{{ $isStaff ? 'a' : 'div' }} @if ($isStaff) href="{{ route('tickets.queue', ['status' => $status]) }}" wire:navigate @endif class="group grid grid-cols-[9rem_1fr_3rem] items-center gap-3">
                            <span><x-enum-badge :value="$statusEnum" /></span>
                            <span class="h-2.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800" role="presentation">
                                <span class="block h-full rounded-full bg-zinc-400 transition-all group-hover:bg-zinc-600 dark:bg-zinc-500" style="width: {{ round($count / $maxStatus * 100) }}%"></span>
                            </span>
                            <span class="text-end font-medium tabular-nums" data-test="status-count-{{ $status }}">{{ $count }}</span>
                        </{{ $isStaff ? 'a' : 'div' }}>
                    </li>
                @endforeach
            </ul>
        @endif
    </flux:card>
</section>
