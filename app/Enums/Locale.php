<?php

namespace App\Enums;

use Illuminate\Support\Facades\App;

/**
 * UI languages supported by the helpdesk. Arabic is the default and renders right-to-left.
 */
enum Locale: string
{
    case Arabic = 'ar';
    case English = 'en';

    public static function default(): self
    {
        return self::tryFrom((string) config('app.locale')) ?? self::Arabic;
    }

    public static function current(): self
    {
        return self::tryFrom(App::getLocale()) ?? self::default();
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function direction(): string
    {
        return $this === self::Arabic ? 'rtl' : 'ltr';
    }

    public function isRtl(): bool
    {
        return $this->direction() === 'rtl';
    }

    /**
     * The language's own name ("العربية", "English"), so users can always find their language
     * regardless of the currently active locale.
     */
    public function nativeName(): string
    {
        return match ($this) {
            self::Arabic => 'العربية',
            self::English => 'English',
        };
    }
}
