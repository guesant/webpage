<?php

declare(strict_types=1);

namespace App\Blog;

/** Public blog query parameters, including the one-based page number. */
final readonly class PostSearch
{
    public const TERM = 'q';
    public const CATEGORY = 'categoria';
    public const MONTH = 'mes';
    public const PAGE = 'pagina';
    public const NO_FILTER = '';
    public const MAX_TERM_LENGTH = 160;
    public const FIRST_PAGE = 1;
    public const POSTS_PER_PAGE = 3;
    public const EMPTY_FILTERS = [
        self::TERM => self::NO_FILTER,
        self::CATEGORY => self::NO_FILTER,
        self::MONTH => self::NO_FILTER,
    ];
    private const MAX_CATEGORY_LENGTH = 80;
    private const MAX_MONTH_INPUT_LENGTH = 20;
    private const CALENDAR_MONTH = '/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D';
    private const PAGE_NUMBER = '/^[1-9][0-9]{0,5}$/D';
    private const PAGE_STEP = 1;
    private const TEXT_START = 0;

    private function __construct(
        public string $term,
        public string $category,
        public string $month,
        public int $page,
    ) {}

    /** @param array<array-key, mixed> $query */
    public static function fromQuery(array $query): self
    {
        $rawPage = $query[self::PAGE] ?? null;
        $month = self::text(
            $query[self::MONTH] ?? null,
            self::MAX_MONTH_INPUT_LENGTH,
        );

        return new self(
            self::text(
                $query[self::TERM] ?? null,
                self::MAX_TERM_LENGTH,
            ),
            self::text(
                $query[self::CATEGORY] ?? null,
                self::MAX_CATEGORY_LENGTH,
            ),
            preg_match(
                self::CALENDAR_MONTH,
                $month,
            ) ? $month : self::NO_FILTER,
            is_string($rawPage) && preg_match(
                self::PAGE_NUMBER,
                $rawPage,
            ) ? (int) $rawPage : self::FIRST_PAGE,
        );
    }

    private static function text(mixed $value, int $limit): string
    {
        return is_string($value) ? mb_substr(
            trim($value),
            self::TEXT_START,
            $limit,
        ) : self::NO_FILTER;
    }

    public static function older(int $page): int
    {
        return $page + self::PAGE_STEP;
    }

    public static function newer(int $page): int
    {
        return $page - self::PAGE_STEP;
    }

    public function offset(): int
    {
        return ($this->page - self::FIRST_PAGE) * self::POSTS_PER_PAGE;
    }

    /** @return array{q: string, categoria: string, mes: string} */
    public function filters(): array
    {
        return [
            self::TERM => $this->term,
            self::CATEGORY => $this->category,
            self::MONTH => $this->month,
        ];
    }
}
