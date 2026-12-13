<?php

namespace App\Models\Concerns;

use App\Enums\Locale;

/**
 * For admin-managed records whose name is stored in both languages (name_ar / name_en)
 * rather than in translation files.
 *
 * @property string $name_ar
 * @property string $name_en
 */
trait HasLocalizedName
{
    /**
     * The name in the current UI language.
     */
    public function name(): string
    {
        return Locale::current() === Locale::Arabic ? $this->name_ar : $this->name_en;
    }
}
