@props(['value', 'size' => 'sm'])

{{-- Renders any App\Enums\Contracts\HasBadge case (status, priority, source, role) as a coloured badge. --}}
<flux:badge :color="$value->color()" :size="$size" data-badge="{{ $value->value }}">{{ $value->label() }}</flux:badge>
