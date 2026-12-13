<?php

namespace App\Enums\Concerns;

/**
 * Resolves a backed enum's label from lang/{locale}/enums.php.
 *
 * Labels live under "enums.{group}.{case value}", e.g. "enums.ticket_status.in_progress".
 */
trait HasTranslatedLabel
{
    /**
     * The key of this enum's section in lang/{locale}/enums.php.
     */
    abstract public static function translationGroup(): string;

    public function label(): string
    {
        return trans('enums.'.static::translationGroup().'.'.$this->value);
    }

    /**
     * Value => label pairs for select inputs, in declaration order.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (static::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
