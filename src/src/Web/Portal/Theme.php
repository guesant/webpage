<?php

declare(strict_types=1);

namespace App\Web\Portal;

/** Values persisted by public/theme.js and presented in the theme selector. */
enum Theme: string
{
    case System = 'system';
    case Light = 'light';
    case Dark = 'dark';

    public function label(): string
    {
        return match ($this) {
            self::System => self::LABEL_SYSTEM,
            self::Light => self::LABEL_LIGHT,
            self::Dark => self::LABEL_DARK,
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::System => self::ICON_SYSTEM,
            self::Light => self::ICON_LIGHT,
            self::Dark => self::ICON_DARK,
        };
    }

    private const LABEL_SYSTEM = 'theme.system';
    private const ICON_SYSTEM = 'fa-desktop';
    private const LABEL_LIGHT = 'theme.light';
    private const ICON_LIGHT = 'fa-sun';
    private const LABEL_DARK = 'theme.dark';
    private const ICON_DARK = 'fa-moon';
}
