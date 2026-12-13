@props([
    'variant' => 'button', // 'button' (auth pages) or 'menu' (inside a flux:menu)
])

@php
    $current = \App\Enums\Locale::current();
@endphp

@foreach (\App\Enums\Locale::cases() as $locale)
    @continue($locale === $current)

    <form method="POST" action="{{ route('locale.update') }}" {{ $attributes->class(['w-full' => $variant === 'menu']) }}>
        @csrf
        @method('PUT')
        <input type="hidden" name="locale" value="{{ $locale->value }}">

        @if ($variant === 'menu')
            <flux:menu.item
                as="button"
                type="submit"
                icon="language"
                class="w-full cursor-pointer"
                :lang="$locale->value"
                data-test="locale-switch-{{ $locale->value }}"
            >
                {{ $locale->nativeName() }}
            </flux:menu.item>
        @else
            <flux:button
                type="submit"
                variant="ghost"
                size="sm"
                icon="language"
                :lang="$locale->value"
                :aria-label="__('app.switch_language')"
                data-test="locale-switch-{{ $locale->value }}"
            >
                {{ $locale->nativeName() }}
            </flux:button>
        @endif
    </form>
@endforeach
