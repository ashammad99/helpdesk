<?php

use App\Enums\TicketPriority;
use App\Models\SlaPolicy;
use Carbon\CarbonInterval;
use Flux\Flux;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('admin.nav.sla_policies')] class extends Component {
    public string $editingPriority = '';

    public string $response_minutes = '';

    public string $resolution_minutes = '';

    public function mount(): void
    {
        $this->authorize('viewAny', SlaPolicy::class);
    }

    /**
     * One row per priority, whether or not a policy exists for it yet.
     *
     * @return Collection<string, SlaPolicy|null>
     */
    #[Computed]
    public function policies(): Collection
    {
        $existing = SlaPolicy::all()->keyBy(fn (SlaPolicy $policy) => $policy->priority->value);

        return collect(TicketPriority::cases())->mapWithKeys(fn (TicketPriority $priority) => [$priority->value => $existing->get($priority->value)]);
    }

    public function edit(string $priority): void
    {
        $priority = TicketPriority::from($priority);
        $policy = SlaPolicy::forPriority($priority);
        $this->authorize($policy ? 'update' : 'create', $policy ?? SlaPolicy::class);

        $this->editingPriority = $priority->value;
        $this->response_minutes = (string) ($policy->response_minutes ?? '');
        $this->resolution_minutes = (string) ($policy->resolution_minutes ?? '');
        $this->resetValidation();
        Flux::modal('sla-form')->show();
    }

    public function save(): void
    {
        $priority = TicketPriority::from($this->editingPriority);
        $policy = SlaPolicy::forPriority($priority);
        $this->authorize($policy ? 'update' : 'create', $policy ?? SlaPolicy::class);

        $validated = $this->validate([
            'response_minutes' => ['required', 'integer', 'min:1', 'max:525600'],
            'resolution_minutes' => ['required', 'integer', 'min:1', 'max:525600', 'gte:response_minutes'],
        ]);

        SlaPolicy::updateOrCreate(['priority' => $priority], [
            'response_minutes' => (int) $validated['response_minutes'],
            'resolution_minutes' => (int) $validated['resolution_minutes'],
        ]);

        unset($this->policies);
        Flux::modal('sla-form')->close();
        Flux::toast(variant: 'success', text: __('admin.common.saved'));
    }

    public function humanize(int $minutes): string
    {
        return CarbonInterval::minutes($minutes)->cascade()->forHumans(['parts' => 2]);
    }
}; ?>

<section class="w-full space-y-6">
    <div>
        <flux:heading size="xl" level="1">{{ __('admin.sla.heading') }}</flux:heading>
        <flux:subheading>{{ __('admin.sla.subheading') }}</flux:subheading>
    </div>

    <flux:table>
        <flux:table.columns>
            <flux:table.column>{{ __('admin.sla.priority') }}</flux:table.column>
            <flux:table.column>{{ __('admin.sla.response') }}</flux:table.column>
            <flux:table.column>{{ __('admin.sla.resolution') }}</flux:table.column>
            <flux:table.column class="text-end">{{ __('admin.common.actions') }}</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @foreach ($this->policies as $priority => $policy)
                <flux:table.row :key="$priority" data-test="sla-{{ $priority }}">
                    <flux:table.cell><x-enum-badge :value="TicketPriority::from($priority)" /></flux:table.cell>
                    <flux:table.cell>{{ $policy ? $this->humanize($policy->response_minutes) : __('admin.sla.not_set') }}</flux:table.cell>
                    <flux:table.cell>{{ $policy ? $this->humanize($policy->resolution_minutes) : __('admin.sla.not_set') }}</flux:table.cell>
                    <flux:table.cell class="text-end">
                        <flux:button size="xs" variant="ghost" icon="pencil-square" wire:click="edit('{{ $priority }}')" :aria-label="__('admin.common.edit')" />
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>

    <flux:modal name="sla-form" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ __('admin.sla.edit') }}</flux:heading>
            @if ($editingPriority !== '')
                <x-enum-badge :value="TicketPriority::from($editingPriority)" />
            @endif
            <flux:input type="number" min="1" wire:model="response_minutes" :label="__('admin.sla.response_minutes')" required dir="ltr" />
            <flux:input type="number" min="1" wire:model="resolution_minutes" :label="__('admin.sla.resolution_minutes')" required dir="ltr" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">{{ __('app.cancel') }}</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('admin.common.save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
