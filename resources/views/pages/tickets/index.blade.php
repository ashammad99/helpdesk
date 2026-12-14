<?php

use App\Models\Ticket;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('tickets.nav.my_tickets')] class extends Component {
    use WithPagination;

    public const FILTERS = ['active', 'resolved', 'closed', 'all'];

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: 'active')]
    public string $filter = 'active';

    public function mount(): void
    {
        $this->authorize('viewAny', Ticket::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, self::FILTERS, true) ? $filter : 'active';
        $this->resetPage();
    }

    /**
     * Only tickets the signed-in user raised, whatever their role (the staff queue is separate).
     *
     * @return LengthAwarePaginator<int, Ticket>
     */
    #[Computed]
    public function tickets(): LengthAwarePaginator
    {
        $term = trim($this->search);

        return Ticket::query()
            ->where('requester_id', auth()->id())
            ->with('category')
            ->when($this->filter === 'active', fn (Builder $query) => $query->active())
            ->when(in_array($this->filter, ['resolved', 'closed'], true), fn (Builder $query) => $query->where('status', $this->filter))
            ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereLike('reference', "%{$term}%")
                ->orWhereLike('subject', "%{$term}%")))
            ->latest('updated_at')
            ->latest('id')
            ->paginate(15);
    }
}; ?>

<section class="w-full space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('tickets.index.heading') }}</flux:heading>
            <flux:subheading>{{ __('tickets.index.subheading') }}</flux:subheading>
        </div>

        @can('create', \App\Models\Ticket::class)
            <flux:button variant="primary" icon="plus" :href="route('tickets.create')" wire:navigate>
                {{ __('tickets.nav.new_ticket') }}
            </flux:button>
        @endcan
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <div class="flex flex-wrap gap-1" role="group">
            @foreach ($this::FILTERS as $option)
                <flux:button
                    size="sm"
                    :variant="$filter === $option ? 'primary' : 'ghost'"
                    wire:click="setFilter('{{ $option }}')"
                    wire:key="filter-{{ $option }}"
                    :aria-pressed="$filter === $option ? 'true' : 'false'"
                >
                    {{ __('tickets.index.filter.'.$option) }}
                </flux:button>
            @endforeach
        </div>

        <div class="ms-auto w-full sm:w-72">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('tickets.index.search')" clearable />
        </div>
    </div>

    @if ($this->tickets->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700">
            <flux:icon.inbox class="mx-auto mb-3 text-zinc-400" />
            <flux:text>{{ $search === '' && $filter === 'active' ? __('tickets.index.empty') : __('tickets.index.no_results') }}</flux:text>
        </div>
    @else
        <flux:table :paginate="$this->tickets">
            <flux:table.columns>
                <flux:table.column>{{ __('tickets.fields.reference') }}</flux:table.column>
                <flux:table.column>{{ __('tickets.fields.subject') }}</flux:table.column>
                <flux:table.column>{{ __('tickets.fields.status') }}</flux:table.column>
                <flux:table.column class="max-md:hidden">{{ __('tickets.fields.category') }}</flux:table.column>
                <flux:table.column class="max-md:hidden">{{ __('tickets.fields.updated') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($this->tickets as $ticket)
                    <flux:table.row :key="$ticket->id">
                        <flux:table.cell>
                            <flux:link :href="route('tickets.show', $ticket)" wire:navigate class="font-mono text-sm" dir="ltr">{{ $ticket->reference }}</flux:link>
                        </flux:table.cell>
                        <flux:table.cell class="max-w-80 truncate"><span dir="auto">{{ $ticket->subject }}</span></flux:table.cell>
                        <flux:table.cell><x-enum-badge :value="$ticket->status" /></flux:table.cell>
                        <flux:table.cell class="max-md:hidden">{{ $ticket->category?->name() ?? __('tickets.fields.no_category') }}</flux:table.cell>
                        <flux:table.cell class="max-md:hidden" title="{{ $ticket->updated_at?->isoFormat('LLL') }}">{{ $ticket->updated_at?->diffForHumans() }}</flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif
</section>
