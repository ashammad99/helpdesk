<?php

use App\Actions\Tickets\AssignTicket;
use App\Enums\Locale;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketQueue;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('tickets.nav.queue')] class extends Component {
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: 'active')]
    public string $status = 'active';

    #[Url(except: '')]
    public string $priority = '';

    #[Url(except: '')]
    public string $assignee = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: false)]
    public bool $overdue = false;

    #[Url(except: 'due')]
    public string $sort = 'due';

    public function mount(): void
    {
        $this->authorize('viewQueue', Ticket::class);
    }

    public function updated(string $property): void
    {
        $this->resetPage();
    }

    /**
     * One-click presets for the most common views.
     */
    public function preset(string $preset): void
    {
        $this->reset('search', 'status', 'priority', 'assignee', 'category', 'overdue', 'sort');

        match ($preset) {
            'mine' => $this->assignee = 'me',
            'unassigned' => $this->assignee = 'unassigned',
            'overdue' => $this->overdue = true,
            default => null,
        };

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->preset('none');
    }

    public function take(int $ticketId, AssignTicket $assignTicket): void
    {
        $ticket = Ticket::query()->visibleTo(auth()->user())->findOrFail($ticketId);

        $assignTicket->handle(auth()->user(), $ticket, auth()->user());

        Flux::toast(variant: 'success', text: __('tickets.queue.taken', ['reference' => $ticket->reference]));
    }

    /**
     * @return LengthAwarePaginator<int, Ticket>
     */
    #[Computed]
    public function tickets(): LengthAwarePaginator
    {
        return app(TicketQueue::class)->query(
            auth()->user(),
            status: $this->status,
            priority: $this->priority,
            assignee: $this->assignee,
            category: $this->category,
            overdueOnly: $this->overdue,
            search: $this->search,
            sort: $this->sort,
        )->paginate(20);
    }

    /**
     * @return array{mine: int, unassigned: int, overdue: int}
     */
    #[Computed]
    public function counts(): array
    {
        $active = fn () => Ticket::query()->visibleTo(auth()->user())->active();

        return [
            'mine' => $active()->where('assignee_id', auth()->id())->count(),
            'unassigned' => $active()->whereNull('assignee_id')->count(),
            'overdue' => Ticket::query()->visibleTo(auth()->user())->overdue()->count(),
        ];
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function staff(): Collection
    {
        return User::query()->active()->staff()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return Collection<int, Category>
     */
    #[Computed]
    public function categories(): Collection
    {
        return Category::query()->orderBy(Locale::current() === Locale::Arabic ? 'name_ar' : 'name_en')->get();
    }
}; ?>

<section class="w-full space-y-6">
    <div>
        <flux:heading size="xl" level="1">{{ __('tickets.queue.heading') }}</flux:heading>
        <flux:subheading>{{ __('tickets.queue.subheading') }}</flux:subheading>
    </div>

    <div class="flex flex-wrap gap-2" role="group">
        @foreach (['mine' => 'user', 'unassigned' => 'inbox', 'overdue' => 'exclamation-triangle'] as $preset => $icon)
            <flux:button size="sm" :icon="$icon" wire:click="preset('{{ $preset }}')" wire:key="preset-{{ $preset }}" data-test="preset-{{ $preset }}">
                {{ __('tickets.queue.chips.'.$preset) }}
                <flux:badge size="sm" :color="$preset === 'overdue' && $this->counts[$preset] > 0 ? 'red' : 'zinc'" class="ms-1">{{ $this->counts[$preset] }}</flux:badge>
            </flux:button>
        @endforeach
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('tickets.queue.search')" clearable class="sm:col-span-2" />

        <flux:select wire:model.live="status" :aria-label="__('tickets.fields.status')">
            <flux:select.option value="active">{{ __('tickets.queue.status_active') }}</flux:select.option>
            <flux:select.option value="all">{{ __('tickets.queue.status_all') }}</flux:select.option>
            @foreach (TicketStatus::cases() as $case)
                <flux:select.option :value="$case->value" wire:key="status-{{ $case->value }}">{{ $case->label() }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="priority" :aria-label="__('tickets.fields.priority')">
            <flux:select.option value="">{{ __('tickets.queue.priority_all') }}</flux:select.option>
            @foreach (TicketPriority::options() as $value => $label)
                <flux:select.option :value="$value" wire:key="priority-{{ $value }}">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="assignee" :aria-label="__('tickets.fields.assignee')">
            <flux:select.option value="">{{ __('tickets.queue.assignee_all') }}</flux:select.option>
            <flux:select.option value="me">{{ __('tickets.queue.assignee_me') }}</flux:select.option>
            <flux:select.option value="unassigned">{{ __('tickets.queue.assignee_unassigned') }}</flux:select.option>
            @foreach ($this->staff as $member)
                <flux:select.option :value="(string) $member->id" wire:key="assignee-{{ $member->id }}">{{ $member->name }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="category" :aria-label="__('tickets.fields.category')">
            <flux:select.option value="">{{ __('tickets.queue.category_all') }}</flux:select.option>
            @foreach ($this->categories as $item)
                <flux:select.option :value="(string) $item->id" wire:key="category-{{ $item->id }}">{{ $item->name() }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="sort" :aria-label="__('tickets.fields.sla')">
            @foreach (TicketQueue::SORTS as $option)
                <flux:select.option :value="$option" wire:key="sort-{{ $option }}">{{ __('tickets.queue.sort.'.$option) }}</flux:select.option>
            @endforeach
        </flux:select>

        <div class="flex items-center justify-between gap-3">
            <flux:switch wire:model.live="overdue" :label="__('tickets.queue.overdue_only')" />
            <flux:button size="sm" variant="ghost" wire:click="resetFilters">{{ __('tickets.queue.reset') }}</flux:button>
        </div>
    </div>

    @if ($this->tickets->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700">
            <flux:icon.inbox class="mx-auto mb-3 text-zinc-400" />
            <flux:text>{{ __('tickets.queue.empty') }}</flux:text>
        </div>
    @else
        <flux:table :paginate="$this->tickets">
            <flux:table.columns>
                <flux:table.column>{{ __('tickets.fields.reference') }}</flux:table.column>
                <flux:table.column>{{ __('tickets.fields.subject') }}</flux:table.column>
                <flux:table.column>{{ __('tickets.fields.status') }}</flux:table.column>
                <flux:table.column>{{ __('tickets.fields.priority') }}</flux:table.column>
                <flux:table.column class="max-lg:hidden">{{ __('tickets.fields.requester') }}</flux:table.column>
                <flux:table.column>{{ __('tickets.fields.assignee') }}</flux:table.column>
                <flux:table.column>{{ __('tickets.fields.sla') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($this->tickets as $ticket)
                    <flux:table.row :key="$ticket->id" data-test="queue-row">
                        <flux:table.cell>
                            <flux:link :href="route('tickets.show', $ticket)" wire:navigate class="font-mono text-sm" dir="ltr">{{ $ticket->reference }}</flux:link>
                        </flux:table.cell>
                        <flux:table.cell class="max-w-72 truncate"><span dir="auto">{{ $ticket->subject }}</span></flux:table.cell>
                        <flux:table.cell><x-enum-badge :value="$ticket->status" /></flux:table.cell>
                        <flux:table.cell><x-enum-badge :value="$ticket->priority" /></flux:table.cell>
                        <flux:table.cell class="max-lg:hidden">{{ $ticket->requester->name }}</flux:table.cell>
                        <flux:table.cell>
                            @if ($ticket->assignee)
                                {{ $ticket->assignee->name }}
                            @elseif (auth()->user()->can('assign', $ticket))
                                <flux:button size="xs" icon="hand-raised" wire:click="take({{ $ticket->id }})" data-test="take-{{ $ticket->id }}">{{ __('tickets.queue.take') }}</flux:button>
                            @else
                                <span class="text-zinc-400">{{ __('tickets.fields.unassigned') }}</span>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>
                            <x-tickets.sla :ticket="$ticket" />
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif
</section>
