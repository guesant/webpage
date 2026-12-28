<?php

declare(strict_types=1);

namespace App\Blog;

/** Persisted state of a single post translation. */
enum PublicationStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(
            static fn(self $state): string => $state->value,
            self::cases(),
        );
    }
}
