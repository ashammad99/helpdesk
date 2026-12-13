<?php

use App\Actions\Tickets\AddTicketComment;
use App\Actions\Tickets\ReopenTicket;
use App\Concerns\ThrottlesUserActions;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Rules\AllowedAttachment;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new #[Title('tickets.show.ticket')] class extends Component {
    use ThrottlesUserActions, WithFileUploads;

    public Ticket $ticket;

    public string $body = '';

    /** @var array<int, TemporaryUploadedFile> */
    public array $attachments = [];

    public int $uploadKey = 0;

    public function mount(Ticket $ticket): void
    {
        $this->authorize('view', $ticket);
    }

    /**
     * Requesters only ever receive public comments: internal notes are filtered in the query,
     * not hidden in the view.
     *
     * @return Collection<int, TicketComment>
     */
    #[Computed]
    public function comments(): Collection
    {
        return $this->ticket->comments()
            ->when(! auth()->user()->can('viewInternalNotes', $this->ticket), fn (Builder $query) => $query->publicOnly())
            ->with(['author.roles', 'attachments'])
            ->oldest('id')
            ->get();
    }

    public function removeAttachment(int $index): void
    {
        unset($this->attachments[$index]);
        $this->attachments = array_values($this->attachments);
    }

    public function reply(AddTicketComment $addComment): void
    {
        $this->authorize('comment', $this->ticket);

        $this->validate([
            'body' => ['required', 'string', 'max:5000'],
            ...AllowedAttachment::rules(),
        ]);

        $this->throttle('tickets.reply', 20, 'body');

        $addComment->handle(auth()->user(), $this->ticket, $this->body, attachments: $this->attachments);

        $this->reset('body', 'attachments');
        $this->uploadKey++;
        unset($this->comments);

        Flux::toast(variant: 'success', text: __('tickets.show.reply_sent'));
    }

    public function reopen(ReopenTicket $reopenTicket): void
    {
        $reopenTicket->handle(auth()->user(), $this->ticket);

        Flux::toast(variant: 'success', text: __('tickets.show.reopened'));
    }
}; ?>

<section class="w-full space-y-6">
    <div class="space-y-2">
        <flux:link :href="route('tickets.index')" wire:navigate variant="subtle" class="inline-flex items-center gap-1 text-sm">
            <flux:icon.arrow-left variant="micro" class="rtl:rotate-180" />
            {{ __('tickets.show.back') }}
        </flux:link>

        <div class="flex flex-wrap items-center gap-3">
            <span class="font-mono text-sm text-zinc-500" dir="ltr">{{ $ticket->reference }}</span>
            <x-enum-badge :value="$ticket->status" />
        </div>

        <flux:heading size="xl" level="1" dir="auto">{{ $ticket->subject }}</flux:heading>
    </div>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle" :heading="session('status')" />
    @endif

    @php($notice = match ($ticket->status) {
        TicketStatus::PendingUser => ['warning', 'chat-bubble-left-ellipsis', __('tickets.show.notice.pending_user')],
        TicketStatus::Resolved => ['success', 'check-badge', __('tickets.show.notice.resolved', ['days' => \App\Actions\Tickets\CloseStaleResolvedTickets::DEFAULT_DAYS])],
        TicketStatus::Closed => ['secondary', 'lock-closed', __('tickets.show.notice.closed')],
        default => null,
    })

    @if ($notice)
        <flux:callout :variant="$notice[0]" :icon="$notice[1]" :heading="$notice[2]" data-test="status-notice">
            @can('reopen', $ticket)
                <x-slot name="actions">
                    <flux:button size="sm" wire:click="reopen" data-test="reopen-ticket">{{ __('tickets.show.reopen') }}</flux:button>
                </x-slot>
            @endcan
        </flux:callout>
    @endif

    <flux:card class="space-y-3">
        <flux:heading size="sm">{{ __('tickets.show.progress') }}</flux:heading>
        <x-tickets.status-tracker :status="$ticket->status" />
    </flux:card>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <flux:card class="space-y-4">
                <flux:heading size="sm">{{ __('tickets.fields.description') }}</flux:heading>
                <div class="whitespace-pre-line break-words text-sm text-zinc-700 dark:text-zinc-200" dir="auto">{{ $ticket->description }}</div>
                <x-tickets.attachment-list :attachments="$ticket->attachments" />
            </flux:card>

            <div class="space-y-4">
                <flux:heading size="lg" level="2">{{ __('tickets.show.conversation') }}</flux:heading>

                @forelse ($this->comments as $comment)
                    <article
                        wire:key="comment-{{ $comment->id }}"
                        data-test="comment"
                        @class([
                            'space-y-2 rounded-xl border p-4',
                            'border-amber-300 bg-amber-50 dark:border-amber-500/40 dark:bg-amber-500/10' => $comment->is_internal,
                            'border-zinc-200 dark:border-zinc-700' => ! $comment->is_internal,
                        ])
                    >
                        <header class="flex flex-wrap items-center gap-2 text-sm">
                            <flux:avatar size="xs" :name="$comment->author->name" :initials="$comment->author->initials()" />
                            <span class="font-medium text-zinc-900 dark:text-white">
                                {{ $comment->author->is(auth()->user()) ? __('tickets.show.you') : $comment->author->name }}
                            </span>
                            @if ($comment->author->isStaff())
                                <flux:badge size="sm" color="sky">{{ __('tickets.show.support_team') }}</flux:badge>
                            @endif
                            @if ($comment->is_internal)
                                <flux:badge size="sm" color="amber" icon="lock-closed">{{ __('tickets.show.internal_note') }}</flux:badge>
                            @endif
                            <time class="ms-auto text-xs text-zinc-500" datetime="{{ $comment->created_at?->toIso8601String() }}" title="{{ $comment->created_at?->isoFormat('LLL') }}">
                                {{ $comment->created_at?->diffForHumans() }}
                            </time>
                        </header>

                        <div class="whitespace-pre-line break-words text-sm text-zinc-700 dark:text-zinc-200" dir="auto">{{ $comment->body }}</div>
                        <x-tickets.attachment-list :attachments="$comment->attachments" />
                    </article>
                @empty
                    <flux:text>{{ __('tickets.show.no_comments') }}</flux:text>
                @endforelse

                @can('comment', $ticket)
                    <form wire:submit="reply" class="space-y-4" data-test="reply-form">
                        <flux:textarea wire:model="body" :label="__('tickets.show.reply')" :placeholder="__('tickets.show.reply_placeholder')" rows="4" maxlength="5000" required dir="auto" />

                        <x-tickets.attachment-input :files="$attachments" :upload-key="$uploadKey" />

                        <div class="flex justify-end">
                            <flux:button type="submit" variant="primary" icon="paper-airplane">{{ __('tickets.show.send') }}</flux:button>
                        </div>
                    </form>
                @endcan
            </div>
        </div>

        <aside>
            <flux:card>
                <dl class="space-y-4 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-zinc-500">{{ __('tickets.fields.status') }}</dt>
                        <dd><x-enum-badge :value="$ticket->status" /></dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-zinc-500">{{ __('tickets.fields.priority') }}</dt>
                        <dd><x-enum-badge :value="$ticket->priority" /></dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-zinc-500">{{ __('tickets.fields.category') }}</dt>
                        <dd class="text-end">{{ $ticket->category?->name() ?? __('tickets.fields.no_category') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-zinc-500">{{ __('tickets.fields.requester') }}</dt>
                        <dd class="text-end">{{ $ticket->requester->name }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-zinc-500">{{ __('tickets.fields.assignee') }}</dt>
                        <dd class="text-end">{{ $ticket->assignee?->name ?? __('tickets.fields.unassigned') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-zinc-500">{{ __('tickets.fields.created') }}</dt>
                        <dd class="text-end">{{ $ticket->created_at?->isoFormat('LLL') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-zinc-500">{{ __('tickets.fields.updated') }}</dt>
                        <dd class="text-end">{{ $ticket->updated_at?->diffForHumans() }}</dd>
                    </div>
                </dl>
            </flux:card>
        </aside>
    </div>
</section>
