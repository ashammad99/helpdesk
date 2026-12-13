@props(['status'])

@php
    $steps = [
        \App\Enums\TicketStatus::New,
        \App\Enums\TicketStatus::Open,
        \App\Enums\TicketStatus::InProgress,
        \App\Enums\TicketStatus::Resolved,
        \App\Enums\TicketStatus::Closed,
    ];
    $isPending = $status === \App\Enums\TicketStatus::PendingUser;
    // "Waiting for you" is a pause inside the "in progress" stage, not a separate milestone.
    $position = array_search($isPending ? \App\Enums\TicketStatus::InProgress : $status, $steps, true);
    $finished = $status === \App\Enums\TicketStatus::Closed;
@endphp

<ol class="flex flex-col gap-3 sm:flex-row sm:items-center sm:gap-0" aria-label="{{ __('tickets.show.progress') }}" data-test="status-tracker">
    @foreach ($steps as $index => $step)
        @php
            $done = $index < $position || $finished;
            $current = $index === $position && ! $finished;
        @endphp

        <li class="flex flex-1 items-center gap-2 last:flex-none" @if ($current) aria-current="step" @endif wire:key="step-{{ $step->value }}">
            <span @class([
                'flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold',
                'bg-emerald-600 text-white' => $done,
                'bg-amber-500 text-white ring-4 ring-amber-500/20' => $current && $isPending,
                'bg-accent text-accent-foreground ring-4 ring-accent/20' => $current && ! $isPending,
                'bg-zinc-200 text-zinc-500 dark:bg-zinc-700 dark:text-zinc-400' => ! $done && ! $current,
            ])>
                @if ($done)
                    <flux:icon.check variant="micro" />
                @else
                    {{ $index + 1 }}
                @endif
            </span>

            <span @class([
                'whitespace-nowrap text-sm',
                'font-semibold text-zinc-900 dark:text-white' => $current,
                'text-zinc-500 dark:text-zinc-400' => ! $current,
            ])>
                {{ $current && $isPending ? $status->label() : $step->label() }}
            </span>

            @unless ($loop->last)
                <span class="mx-3 hidden h-px min-w-4 flex-1 sm:block {{ $done ? 'bg-emerald-600' : 'bg-zinc-200 dark:bg-zinc-700' }}"></span>
            @endunless
        </li>
    @endforeach
</ol>
