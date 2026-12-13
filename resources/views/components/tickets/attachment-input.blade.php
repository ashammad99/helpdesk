@props(['files' => [], 'uploadKey' => 0])

{{-- File picker bound to the component's $attachments; selected files can be removed before sending. --}}
<flux:field>
    <flux:label>{{ __('tickets.fields.attachments') }}</flux:label>

    <div wire:key="attachment-input-{{ $uploadKey }}">
        <flux:input
            type="file"
            wire:model="attachments"
            multiple
            accept="{{ collect(array_keys(\App\Rules\AllowedAttachment::MIME_TYPES))->map(fn ($ext) => '.'.$ext)->implode(',') }}"
        />
    </div>

    <flux:description>
        {{ __('tickets.create.attachments_help', [
            'count' => \App\Rules\AllowedAttachment::MAX_FILES,
            'size' => \App\Rules\AllowedAttachment::MAX_KILOBYTES / 1024,
            'types' => implode(', ', array_keys(\App\Rules\AllowedAttachment::MIME_TYPES)),
        ]) }}
    </flux:description>

    <div wire:loading wire:target="attachments" class="text-sm text-zinc-500">
        <flux:icon.loading variant="micro" class="inline" />
    </div>

    @if (count($files) > 0)
        <ul class="flex flex-wrap gap-2">
            @foreach ($files as $index => $file)
                <li wire:key="selected-{{ $index }}-{{ $file->getFilename() }}" class="inline-flex items-center gap-1 rounded-lg bg-zinc-100 py-1 ps-3 pe-1 text-sm dark:bg-zinc-700">
                    <span class="max-w-48 truncate" dir="auto">{{ $file->getClientOriginalName() }}</span>
                    <flux:button size="xs" variant="subtle" icon="x-mark" wire:click="removeAttachment({{ $index }})" :aria-label="__('tickets.create.remove_file', ['name' => $file->getClientOriginalName()])" />
                </li>
            @endforeach
        </ul>
    @endif

    <flux:error name="attachments" />
    <flux:error name="attachments.*" />
</flux:field>
