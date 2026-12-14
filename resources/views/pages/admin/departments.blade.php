<?php

use App\Enums\Locale;
use App\Models\Department;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('admin.nav.departments')] class extends Component {
    public ?int $editingId = null;

    public string $name_ar = '';

    public string $name_en = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Department::class);
    }

    /**
     * @return Collection<int, Department>
     */
    #[Computed]
    public function departments(): Collection
    {
        return Department::query()
            ->withCount('users')
            ->orderBy(Locale::current() === Locale::Arabic ? 'name_ar' : 'name_en')
            ->get();
    }

    public function create(): void
    {
        $this->authorize('create', Department::class);

        $this->reset('editingId', 'name_ar', 'name_en');
        $this->resetValidation();
        Flux::modal('department-form')->show();
    }

    public function edit(int $id): void
    {
        $department = Department::findOrFail($id);
        $this->authorize('update', $department);

        $this->editingId = $department->id;
        $this->name_ar = $department->name_ar;
        $this->name_en = $department->name_en;
        $this->resetValidation();
        Flux::modal('department-form')->show();
    }

    public function save(): void
    {
        $department = $this->editingId ? Department::findOrFail($this->editingId) : null;
        $this->authorize($department ? 'update' : 'create', $department ?? Department::class);

        $validated = $this->validate([
            'name_ar' => ['required', 'string', 'max:100', Rule::unique('departments', 'name_ar')->ignore($department)],
            'name_en' => ['required', 'string', 'max:100', Rule::unique('departments', 'name_en')->ignore($department)],
        ]);

        $department ? $department->update($validated) : Department::create($validated);

        unset($this->departments);
        Flux::modal('department-form')->close();
        Flux::toast(variant: 'success', text: __('admin.common.saved'));
    }

    public function delete(int $id): void
    {
        $department = Department::findOrFail($id);
        $this->authorize('delete', $department);

        if ($department->users()->exists()) {
            Flux::toast(variant: 'danger', text: __('admin.common.in_use_department'));

            return;
        }

        $department->delete();
        unset($this->departments);
        Flux::toast(variant: 'success', text: __('admin.common.deleted'));
    }
}; ?>

<section class="w-full space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('admin.departments.heading') }}</flux:heading>
            <flux:subheading>{{ __('admin.departments.subheading') }}</flux:subheading>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="create">{{ __('admin.departments.add') }}</flux:button>
    </div>

    <flux:table>
        <flux:table.columns>
            <flux:table.column>{{ __('admin.common.name_ar') }}</flux:table.column>
            <flux:table.column>{{ __('admin.common.name_en') }}</flux:table.column>
            <flux:table.column>{{ __('admin.departments.users') }}</flux:table.column>
            <flux:table.column class="text-end">{{ __('admin.common.actions') }}</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @foreach ($this->departments as $department)
                <flux:table.row :key="$department->id">
                    <flux:table.cell><span dir="rtl">{{ $department->name_ar }}</span></flux:table.cell>
                    <flux:table.cell><span dir="ltr">{{ $department->name_en }}</span></flux:table.cell>
                    <flux:table.cell>{{ $department->users_count }}</flux:table.cell>
                    <flux:table.cell class="text-end">
                        <flux:button size="xs" variant="ghost" icon="pencil-square" wire:click="edit({{ $department->id }})" :aria-label="__('admin.common.edit')" />
                        @if ($department->users_count === 0)
                            <flux:button size="xs" variant="ghost" icon="trash" wire:click="delete({{ $department->id }})" :aria-label="__('admin.common.delete')" />
                        @endif
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>

    <flux:modal name="department-form" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? __('admin.departments.edit') : __('admin.departments.add') }}</flux:heading>
            <flux:input wire:model="name_ar" :label="__('admin.common.name_ar')" dir="rtl" required maxlength="100" />
            <flux:input wire:model="name_en" :label="__('admin.common.name_en')" dir="ltr" required maxlength="100" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">{{ __('app.cancel') }}</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('admin.common.save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
