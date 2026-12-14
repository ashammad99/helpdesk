@props([
    'label',
    'value',
    'hint' => null,
    'href' => null,
    'tone' => 'neutral',
])

@php
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" wire:navigate @endif
    {{ $attributes->class([
        'block rounded-xl border p-5 transition',
        'border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900' => $tone === 'neutral',
        'border-red-200 bg-red-50 dark:border-red-900/60 dark:bg-red-950/40' => $tone === 'danger',
        'hover:border-zinc-300 dark:hover:border-zinc-600' => $href,
    ]) }}
>
    <div @class(['text-sm', 'text-zinc-500 dark:text-zinc-400' => $tone === 'neutral', 'text-red-700 dark:text-red-300' => $tone === 'danger'])>{{ $label }}</div>
    <div @class(['mt-2 text-3xl font-semibold tabular-nums', 'text-zinc-900 dark:text-white' => $tone === 'neutral', 'text-red-700 dark:text-red-300' => $tone === 'danger'])>{{ $value }}</div>
    @if ($hint)
        <div class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $hint }}</div>
    @endif
</{{ $tag }}>
