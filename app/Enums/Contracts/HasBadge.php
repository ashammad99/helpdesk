<?php

namespace App\Enums\Contracts;

/**
 * An enum that can be rendered as a coloured, translated badge.
 */
interface HasBadge
{
    /**
     * Human-readable label in the current locale.
     */
    public function label(): string;

    /**
     * Flux badge colour (a Tailwind palette name such as "blue" or "red").
     */
    public function color(): string;
}
