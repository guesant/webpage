<?php

declare(strict_types=1);

namespace App\Web\Shared;

use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\A;

/** A localized link. Callers supply plain text and a resolved URL. */
final readonly class NavigationLink
{
    private const ACTIVE_CLASS = 'active';
    private const CURRENT_PAGE = 'page';
    private const CURRENT_ATTRIBUTE = 'aria-current';
    private const NAVIGATION_STYLE = 'nav-link';
    private const LANGUAGE_STYLE = 'dropdown-item';
    private const LANGUAGE_ATTRIBUTE = 'lang';
    private const TARGET_LANGUAGE = 'hreflang';
    private const TOOLTIP = 'title';

    public function __construct(
        public string $label,
        public string $href,
        public bool $active = false,
    ) {}

    public function anchor(string $style = self::NAVIGATION_STYLE): A
    {
        return Html::a(
            $this->label,
            $this->href,
        )
            ->class(
                $style,
                $this->active ? self::ACTIVE_CLASS : null,
            )
            ->attribute(
                self::CURRENT_ATTRIBUTE,
                $this->active ? self::CURRENT_PAGE : null,
            );
    }

    public function languageAnchor(string $language, bool $available = true, ?string $tooltip = null): A
    {
        return $this->anchor(self::LANGUAGE_STYLE)
            ->attribute(
                self::LANGUAGE_ATTRIBUTE,
                $language,
            )
            ->attribute(
                self::TARGET_LANGUAGE,
                $available ? $language : null,
            )
            ->attribute(
                self::TOOLTIP,
                $tooltip,
            );
    }
}
