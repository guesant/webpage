<?php

declare(strict_types=1);

namespace App\Content;

use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\Query\Query;

/**
 * Reads the complete editorial representation of a fixed content block.
 *
 * Content blocks are intentionally identified by stable application-owned
 * keys. This repository does not fall back field by field or consult message
 * catalogs: a translation is either available for the requested locale or it
 * is absent.
 */
final readonly class ContentBlockRepository
{
    public const HOME_INTRODUCTION = 'home.introduction';
    public const BLOG_ABOUT = 'blog.about.introduction';

    public const PROFILE_INTRODUCTION = 'profile.introduction';
    public const FOOTER_DESCRIPTION = 'footer.institutional_description';
    public const MISSING_BODY = '';
    private const BLOCKS = ['b' => 'content_block'];
    private const TRANSLATIONS = ['t' => 'content_block_translation'];
    private const BLOCK_RELATION = 'b.id = t.content_block_id';
    private const BLOCK_KEY = 'block_key';
    private const BODY = 'body';
    private const QUALIFIED_KEY = 'b.' . self::BLOCK_KEY;
    private const PROJECTION = [
        self::QUALIFIED_KEY,
        't.' . self::BODY,
    ];
    private const TRANSLATION_LOCALE = 't.locale';
    private const MISSING_TRANSLATION = 'The editorial content block "%s" is not available for locale "%s".';
    private const UNREADABLE_BLOCK = 'A required editorial content block could not be read.';

    public function __construct(private ConnectionInterface $db) {}

    /** @param list<string> $keys @return array<string, string> */
    public function findMany(array $keys, string $locale): array
    {
        if ($keys === []) {
            return [];
        }

        /** @var list<array{block_key: string, body: string}> $rows */
        $rows = (new Query($this->db))->from(self::TRANSLATIONS)
            ->innerJoin(
                self::BLOCKS,
                self::BLOCK_RELATION,
            )
            ->select(self::PROJECTION)
            ->where([
                self::QUALIFIED_KEY => $keys,
                self::TRANSLATION_LOCALE => $locale,
            ])
            ->all();

        /** @var array<string, string> $blocks */
        $blocks = array_column(
            $rows,
            self::BODY,
            self::BLOCK_KEY,
        );
        return $blocks;
    }

    /** @param list<string> $keys @return array<string, string> */
    public function requireMany(array $keys, string $locale): array
    {
        $blocks = $this->findMany(
            $keys,
            $locale,
        );
        $missing = array_diff(
            $keys,
            array_keys($blocks),
        );

        if ($missing !== []) {
            throw new \RuntimeException(sprintf(
                self::MISSING_TRANSLATION,
                reset($missing),
                $locale,
            ));
        }

        return $blocks;
    }

    public function required(string $key, string $locale): string
    {
        $blocks = $this->requireMany(
            [$key],
            $locale,
        );
        $block = $blocks[$key] ?? null;

        if (!is_string($block)) {
            throw new \RuntimeException(self::UNREADABLE_BLOCK);
        }

        return $block;
    }
}
