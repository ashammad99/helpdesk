@props(['attachments'])

@if ($attachments->isNotEmpty())
    <ul {{ $attributes->class("flex flex-wrap gap-2") }}>
        @foreach ($attachments as $attachment)
            <li wire:key="attachment-{{ $attachment->id }}">
                <a
                    href="{{ route('attachments.show', $attachment) }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 px-3 py-1.5 text-sm text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-700/50"
                >
                    <flux:icon :name="$attachment->isInlineImage() ? 'photo' : 'paper-clip'" variant="micro" class="text-zinc-400" />
                    <span class="max-w-56 truncate" dir="auto">{{ $attachment->original_name }}</span>
                    <span class="text-xs text-zinc-400" dir="ltr">{{ \Illuminate\Support\Number::fileSize($attachment->size) }}</span>
                </a>
            </li>
        @endforeach
    </ul>
@endif
