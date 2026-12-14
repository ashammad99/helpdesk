<?php

use App\Actions\Users\ChangeUserRole;
use App\Actions\Users\CreateUser;
use App\Actions\Users\DeactivateUser;
use App\Actions\Users\ReactivateUser;
use App\Actions\Users\SendPasswordLink;
use App\Actions\Users\UpdateUser;
use App\Concerns\ThrottlesUserActions;
use App\Enums\Locale;
use App\Enums\Role;
use App\Models\Department;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('admin.nav.users')] class extends Component {
    use ThrottlesUserActions, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $role = '';

    #[Url]
    public string $status = '';

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $userRole = 'requester';

    public string $locale = 'ar';

    public string $department_id = '';

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'role', 'status'], true)) {
            $this->resetPage();
        }
    }

    /**
     * @return LengthAwarePaginator<int, User>
     */
    #[Computed]
    public function users(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return User::query()
            ->with(['roles', 'department'])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereLike('name', "%{$search}%")
                ->orWhereLike('email', "%{$search}%")))
            ->when(Role::tryFrom($this->role), fn (Builder $query, Role $role) => $query->whereHas('roles', fn (Builder $roles) => $roles->where('name', $role->value)))
            ->when($this->status === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($this->status === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20);
    }

    /**
     * @return Collection<int, Department>
     */
    #[Computed]
    public function departments(): Collection
    {
        return Department::query()->orderBy(Locale::current() === Locale::Arabic ? 'name_ar' : 'name_en')->get();
    }

    public function create(): void
    {
        $this->authorize('create', User::class);

        $this->reset('editingId', 'name', 'email', 'userRole', 'department_id');
        $this->locale = Locale::default()->value;
        $this->resetValidation();
        Flux::modal('user-form')->show();
    }

    public function edit(int $id): void
    {
        $user = User::findOrFail($id);
        $this->authorize('update', $user);

        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->userRole = $user->primaryRole()->value ?? Role::Requester->value;
        $this->locale = $user->locale->value;
        $this->department_id = (string) ($user->department_id ?? '');
        $this->resetValidation();
        Flux::modal('user-form')->show();
    }

    public function save(CreateUser $createUser, UpdateUser $updateUser, ChangeUserRole $changeRole): void
    {
        $user = $this->editingId ? User::findOrFail($this->editingId) : null;
        $this->authorize($user ? 'update' : 'create', $user ?? User::class);

        $this->email = mb_strtolower(trim($this->email));
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'userRole' => ['required', Rule::enum(Role::class)],
            'locale' => ['required', Rule::enum(Locale::class)],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
        ]);

        $role = Role::from($validated['userRole']);
        $locale = Locale::from($validated['locale']);
        $departmentId = $validated['department_id'] ? (int) $validated['department_id'] : null;

        if ($user === null) {
            $this->throttle('create-user', 20, 'email');
            $user = $createUser->handle(auth()->user(), $validated['name'], $validated['email'], $role, $locale, $departmentId);
            $message = __('admin.users.created', ['email' => $user->email]);
        } else {
            $updateUser->handle(auth()->user(), $user, $validated['name'], $validated['email'], $locale, $departmentId);
            if ($user->primaryRole() !== $role) {
                $changeRole->handle(auth()->user(), $user, $role);
            }
            $message = __('admin.common.saved');
        }

        unset($this->users);
        Flux::modal('user-form')->close();
        Flux::toast(variant: 'success', text: $message);
    }

    public function sendPasswordLink(int $id, SendPasswordLink $sendPasswordLink): void
    {
        $user = User::findOrFail($id);
        $this->throttle('password-link', 10, 'email');

        $sendPasswordLink->handle(auth()->user(), $user);

        Flux::toast(variant: 'success', text: __('admin.users.link_sent', ['email' => $user->email]));
    }

    public function deactivate(int $id, DeactivateUser $deactivateUser): void
    {
        $user = User::findOrFail($id);
        $released = $deactivateUser->handle(auth()->user(), $user);

        unset($this->users);
        Flux::toast(variant: 'success', text: __('admin.users.deactivated', ['name' => $user->name, 'count' => $released]));
    }

    public function reactivate(int $id, ReactivateUser $reactivateUser): void
    {
        $user = User::findOrFail($id);
        $reactivateUser->handle(auth()->user(), $user);

        unset($this->users);
        Flux::toast(variant: 'success', text: __('admin.users.reactivated', ['name' => $user->name]));
    }
}; ?>

<section class="w-full space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('admin.users.heading') }}</flux:heading>
            <flux:subheading class="max-w-2xl">{{ __('admin.users.subheading') }}</flux:subheading>
        </div>
        <flux:button variant="primary" icon="user-plus" wire:click="create" data-test="add-user">{{ __('admin.users.add') }}</flux:button>
    </div>

    <div class="grid gap-3 sm:grid-cols-3">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('admin.users.search')" />
        <flux:select wire:model.live="role">
            <flux:select.option value="">{{ __('admin.users.role_all') }}</flux:select.option>
            @foreach (Role::options() as $value => $label)
                <flux:select.option :value="$value" wire:key="role-{{ $value }}">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="status">
            <flux:select.option value="">{{ __('admin.users.status_all') }}</flux:select.option>
            <flux:select.option value="active">{{ __('admin.common.active') }}</flux:select.option>
            <flux:select.option value="inactive">{{ __('admin.common.inactive') }}</flux:select.option>
        </flux:select>
    </div>

    <flux:table :paginate="$this->users">
        <flux:table.columns>
            <flux:table.column>{{ __('admin.users.name') }}</flux:table.column>
            <flux:table.column>{{ __('admin.users.role') }}</flux:table.column>
            <flux:table.column>{{ __('admin.users.department') }}</flux:table.column>
            <flux:table.column>{{ __('admin.users.status') }}</flux:table.column>
            <flux:table.column class="text-end">{{ __('admin.common.actions') }}</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->users as $user)
                <flux:table.row :key="$user->id" data-test="user-row">
                    <flux:table.cell>
                        <div class="font-medium">
                            <span dir="auto">{{ $user->name }}</span>
                            @if ($user->is(auth()->user()))
                                <flux:badge size="sm" color="zinc" class="ms-1">{{ __('admin.users.you') }}</flux:badge>
                            @endif
                        </div>
                        <div class="text-xs text-zinc-500"><span dir="ltr">{{ $user->email }}</span></div>
                    </flux:table.cell>
                    <flux:table.cell>
                        @if ($user->primaryRole())
                            <x-enum-badge :value="$user->primaryRole()" />
                        @endif
                    </flux:table.cell>
                    <flux:table.cell>{{ $user->department?->name() ?? '—' }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:badge size="sm" :color="$user->is_active ? 'green' : 'red'">{{ $user->is_active ? __('admin.common.active') : __('admin.common.inactive') }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell class="text-end whitespace-nowrap">
                        <flux:button size="xs" variant="ghost" icon="pencil-square" wire:click="edit({{ $user->id }})" :aria-label="__('admin.common.edit')" :tooltip="__('admin.common.edit')" />
                        @if ($user->is_active)
                            <flux:button size="xs" variant="ghost" icon="envelope" wire:click="sendPasswordLink({{ $user->id }})" :aria-label="__('admin.users.send_link')" :tooltip="__('admin.users.send_link')" />
                        @endif
                        @can('deactivate', $user)
                            <flux:button size="xs" variant="ghost" icon="no-symbol" wire:click="deactivate({{ $user->id }})" wire:confirm="{{ __('admin.users.confirm_deactivate', ['name' => $user->name]) }}" :aria-label="__('admin.users.deactivate')" :tooltip="__('admin.users.deactivate')" data-test="deactivate-{{ $user->id }}" />
                        @endcan
                        @can('reactivate', $user)
                            <flux:button size="xs" variant="ghost" icon="arrow-path" wire:click="reactivate({{ $user->id }})" :aria-label="__('admin.users.reactivate')" :tooltip="__('admin.users.reactivate')" data-test="reactivate-{{ $user->id }}" />
                        @endcan
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="5" class="text-center text-zinc-500">{{ __('admin.common.empty') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal name="user-form" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? __('admin.users.edit') : __('admin.users.add') }}</flux:heading>
            <flux:input wire:model="name" :label="__('admin.users.name')" dir="auto" required maxlength="255" />
            <flux:input wire:model="email" type="email" :label="__('admin.users.email')" dir="ltr" required maxlength="255" />

            @if ($editingId === auth()->id())
                <flux:select wire:model="userRole" :label="__('admin.users.role')" disabled :description="__('admin.users.role_locked')">
                    @foreach (Role::options() as $value => $label)
                        <flux:select.option :value="$value" wire:key="form-role-{{ $value }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
            @else
                <flux:select wire:model="userRole" :label="__('admin.users.role')">
                    @foreach (Role::options() as $value => $label)
                        <flux:select.option :value="$value" wire:key="form-role-{{ $value }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif

            <flux:select wire:model="department_id" :label="__('admin.users.department')">
                <flux:select.option value="">{{ __('admin.users.no_department') }}</flux:select.option>
                @foreach ($this->departments as $department)
                    <flux:select.option :value="$department->id" wire:key="dept-{{ $department->id }}">{{ $department->name() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="locale" :label="__('admin.users.language')">
                @foreach (Locale::cases() as $option)
                    <flux:select.option :value="$option->value" wire:key="locale-{{ $option->value }}">{{ $option->nativeName() }}</flux:select.option>
                @endforeach
            </flux:select>

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">{{ __('app.cancel') }}</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('admin.common.save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
