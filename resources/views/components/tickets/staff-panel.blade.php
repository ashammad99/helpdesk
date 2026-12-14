@props(['ticket', 'staff'])

{{-- Quick actions for agents and admins; each control is shown only if the policy allows it, and
     the page component authorizes again on submit. --}}
@php
    $user = auth()->user();
    $canStatus = $user->can('changeStatus', $ticket);
    $canPriority = $user->can('changePriority', $ticket);
    $canAssign = $user->can('assign', $ticket);
@endphp

@if ($canStatus || $canPriority || $canAssign)
    <flux:card class="space-y-5" data-test="staff-panel">
        <flux:heading size="sm">{{ __('tickets.staff.heading') }}</flux:heading>

        @if ($canStatus)
            <form wire:submit="updateStatus" class="space-y-2">
                <flux:select wire:model="status" :label="__('tickets.fields.status')" :placeholder="__('tickets.staff.status_placeholder')" data-test="status-select">
                    @foreach ($ticket->status->allowedTransitions() as $option)
                        <flux:select.option :value="$option->value" wire:key="to-{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:button type="submit" size="sm" class="w-full">{{ __('tickets.staff.apply') }}</flux:button>
            </form>
        @endif

        @if ($canPriority)
            <form wire:submit="updatePriority" class="space-y-2">
                <flux:select wire:model="priority" :label="__('tickets.fields.priority')">
                    @foreach (\App\Enums\TicketPriority::options() as $value => $label)
                        <flux:select.option :value="$value" wire:key="priority-{{ $value }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:button type="submit" size="sm" class="w-full">{{ __('tickets.staff.apply') }}</flux:button>
            </form>
        @endif

        @if ($canAssign)
            <form wire:submit="updateAssignee" class="space-y-2">
                <flux:select wire:model="assignee" :label="__('tickets.fields.assignee')">
                    <flux:select.option value="">{{ __('tickets.fields.unassigned') }}</flux:select.option>
                    @foreach ($staff as $member)
                        <flux:select.option :value="(string) $member->id" wire:key="staff-{{ $member->id }}">{{ $member->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div class="flex gap-2">
                    <flux:button type="submit" size="sm" class="flex-1">{{ __('tickets.staff.apply') }}</flux:button>
                    @if ($ticket->assignee_id !== $user->id)
                        <flux:button size="sm" variant="primary" icon="hand-raised" wire:click="assignToMe" class="flex-1" data-test="assign-to-me">{{ __('tickets.staff.assign_to_me') }}</flux:button>
                    @endif
                </div>
            </form>
        @endif
    </flux:card>
@endif
