<?php

use App\Enums\Locale;
use App\Enums\TicketPriority;
use App\Models\Category;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('admin.nav.categories')] class extends Component {
    public ?int $editingId = null;

    public string $name_ar = '';

    public string $name_en = '';

    public string $default_priority = 'medium';

    public bool $is_active = true;

    public function mount(): void
    {
        $this->authorize('viewAny', Category::class);
    }

    /**
     * @return Collection<int, Category>
     */
    #[Computed]
    public function categories(): Collection
    {
        return Category::query()
            ->withCount('tickets')
            ->orderBy(Locale::current() === Locale::Arabic ? 'name_ar' : 'name_en')
            ->get();
    }

    public function create(): void
    {
        $this->authorize('create', Category::class);

        $this->reset('editingId', 'name_ar', 'name_en', 'default_priority', 'is_active');
        $this->resetValidation();
        Flux::modal('category-form')->show();
    }

    public function edit(int $id): void
    {
        $category = Category::findOrFail($id);
        $this->authorize('update', $category);

        $this->editingId = $category->id;
        $this->name_ar = $category->name_ar;
        $this->name_en = $category->name_en;
        $this->default_priority = $category->default_priority->value;
        $this->is_active = $category->is_active;
        $this->resetValidation();
        Flux::modal('category-form')->show();
    }

    public function save(): void
    {
        $category = $this->editingId ? Category::findOrFail($this->editingId) : null;
        $this->authorize($category ? 'update' : 'create', $category ?? Category::class);

        $validated = $this->validate([
            'name_ar' => ['required', 'string', 'max:100', Rule::unique('categories', 'name_ar')->ignore($category)],
            'name_en' => ['required', 'string', 'max:100', Rule::unique('categories', 'name_en')->ignore($category)],
            'default_priority' => ['required', Rule::enum(TicketPriority::class)],
            'is_active' => ['boolean'],
        ]);

        $category ? $category->update($validated) : Category::create($validated);

        unset($this->categories);
        Flux::modal('category-form')->close();
        Flux::toast(variant: 'success', text: __('admin.common.saved'));
    }

    /**
     * Categories that tickets use are kept (deactivate them instead), so ticket history stays complete.
     */
    public function delete(int $id): void
    {
        $category = Category::findOrFail($id);
        $this->authorize('delete', $category);

        if ($category->tickets()->exists()) {
            Flux::toast(variant: 'danger', text: __('admin.common.in_use'));

            return;
        }

        $category->delete();
        unset($this->categories);
        Flux::toast(variant: 'success', text: __('admin.common.deleted'));
    }
}; ?>

<section class="w-full space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('admin.categories.heading') }}</flux:heading>
            <flux:subheading>{{ __('admin.categories.subheading') }}</flux:subheading>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="create" data-test="add-category">{{ __('admin.categories.add') }}</flux:button>
    </div>

    <flux:table>
        <flux:table.columns>
            <flux:table.column>{{ __('admin.common.name_ar') }}</flux:table.column>
            <flux:table.column>{{ __('admin.common.name_en') }}</flux:table.column>
            <flux:table.column>{{ __('admin.categories.default_priority') }}</flux:table.column>
            <flux:table.column>{{ __('admin.categories.tickets') }}</flux:table.column>
            <flux:table.column>{{ __('admin.users.status') }}</flux:table.column>
            <flux:table.column class="text-end">{{ __('admin.common.actions') }}</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @foreach ($this->categories as $category)
                <flux:table.row :key="$category->id">
                    <flux:table.cell><span dir="rtl">{{ $category->name_ar }}</span></flux:table.cell>
                    <flux:table.cell><span dir="ltr">{{ $category->name_en }}</span></flux:table.cell>
                    <flux:table.cell><x-enum-badge :value="$category->default_priority" /></flux:table.cell>
                    <flux:table.cell>{{ $category->tickets_count }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:badge size="sm" :color="$category->is_active ? 'green' : 'zinc'">{{ $category->is_active ? __('admin.common.active') : __('admin.common.inactive') }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell class="text-end">
                        <flux:button size="xs" variant="ghost" icon="pencil-square" wire:click="edit({{ $category->id }})" :aria-label="__('admin.common.edit')" />
                        @if ($category->tickets_count === 0)
                            <flux:button size="xs" variant="ghost" icon="trash" wire:click="delete({{ $category->id }})" :aria-label="__('admin.common.delete')" />
                        @endif
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>

    <flux:modal name="category-form" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? __('admin.categories.edit') : __('admin.categories.add') }}</flux:heading>
            <flux:input wire:model="name_ar" :label="__('admin.common.name_ar')" dir="rtl" required maxlength="100" />
            <flux:input wire:model="name_en" :label="__('admin.common.name_en')" dir="ltr" required maxlength="100" />
            <flux:select wire:model="default_priority" :label="__('admin.categories.default_priority')">
                @foreach (TicketPriority::options() as $value => $label)
                    <flux:select.option :value="$value" wire:key="p-{{ $value }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:switch wire:model="is_active" :label="__('admin.categories.is_active')" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">{{ __('app.cancel') }}</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('admin.common.save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
