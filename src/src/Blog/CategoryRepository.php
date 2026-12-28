<?php

declare(strict_types=1);

namespace App\Blog;

use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\Query\Query;

/** @psalm-type CategoryTranslationRow = array{category_id: int|string, original_locale: string, locale: string, name: string} */
final readonly class CategoryRepository
{
    public const MAX_NAME_LENGTH = 80;
    public const CATEGORY_ID = 'category_id';
    public const ORIGINAL_LOCALE = 'original_locale';
    public const LOCALE = 'locale';
    public const NAME = 'name';
    private const CATEGORY_TABLE = 'category';
    private const TRANSLATION_TABLE = 'category_translation';
    private const PRIMARY_KEY = 'id';
    private const CREATED_AT = 'created_at';
    private const UPDATED_AT = 'updated_at';
    private const DATABASE_DATE = 'Y-m-d';
    private const LAST_CATEGORY_ID = 'SELECT lastval()';
    private const EMPTY_NAME = '';
    private const INSERT_FAILED = 'The newly created category could not be read back.';
    private const TRANSLATION_NOT_FOUND = 'The category translation could not be read back.';
    private const NAME_REQUIRED = 'A category translation cannot be empty.';
    private const CATEGORY_ID_PARAM = ':' . self::CATEGORY_ID;
    private const LOCALE_PARAM = ':' . self::LOCALE;
    private const NAME_PARAM = ':' . self::NAME;
    private const UPDATED_AT_PARAM = ':' . self::UPDATED_AT;
    private const INSERT_IF_MISSING = 'INSERT INTO category_translation (category_id, locale, name, updated_at) '
        . 'VALUES (:category_id, :locale, :name, :updated_at) ON CONFLICT (locale, name) DO NOTHING';
    private const CATEGORY_SOURCE = ['c' => self::CATEGORY_TABLE];
    private const TRANSLATION_SOURCE = ['t' => self::TRANSLATION_TABLE];
    private const MATCH_CATEGORY = 't.category_id = c.id';
    private const TRANSLATION_PROJECTION = [
        self::CATEGORY_ID => 'c.id',
        'c.original_locale',
        't.locale',
        't.name',
    ];
    private const TRANSLATION_ORDER = [
        'c.original_locale' => SORT_ASC,
        't.locale' => SORT_ASC,
        't.name' => SORT_ASC,
    ];

    public function __construct(private ConnectionInterface $db) {}

    private function translationId(string $locale, string $name): mixed
    {
        return (new Query($this->db))->from(self::TRANSLATION_TABLE)
            ->select(self::CATEGORY_ID)
            ->where([
                self::LOCALE => $locale,
                self::NAME => $name,
            ])
            ->scalar();
    }

    public function findOrCreateId(string $locale, string $name): int|string|null
    {
        $name = trim($name);

        if ($name === self::EMPTY_NAME) {
            return null;
        }

        return $this->db->transaction(function () use ($locale, $name): int|string {
            $existingId = $this->translationId(
                $locale,
                $name,
            );

            if (is_int($existingId) || is_string($existingId)) {
                return $existingId;
            }

            $today = gmdate(self::DATABASE_DATE);
            $this->db->createCommand()->insert(
                self::CATEGORY_TABLE,
                [
                    self::ORIGINAL_LOCALE => $locale,
                    self::CREATED_AT => $today,
                    self::UPDATED_AT => $today,
                ],
            )->execute();
            $createdId = $this->db->createCommand(self::LAST_CATEGORY_ID)->queryScalar();

            if ($createdId === false || $createdId === null) {
                throw new \RuntimeException(self::INSERT_FAILED);
            }

            $this->db->createCommand(
                self::INSERT_IF_MISSING,
                [
                    self::CATEGORY_ID_PARAM => $createdId,
                    self::LOCALE_PARAM => $locale,
                    self::NAME_PARAM => $name,
                    self::UPDATED_AT_PARAM => $today,
                ],
            )->execute();
            $resolvedId = $this->translationId(
                $locale,
                $name,
            );

            if (!is_int($resolvedId) && !is_string($resolvedId)) {
                throw new \RuntimeException(self::TRANSLATION_NOT_FOUND);
            }

            if ((string) $resolvedId !== (string) $createdId) {
                $this->db->createCommand()->delete(
                    self::CATEGORY_TABLE,
                    [self::PRIMARY_KEY => $createdId],
                )->execute();
            }

            return $resolvedId;
        });
    }

    public function saveTranslation(int|string $categoryId, string $locale, string $name): void
    {
        $name = trim($name);

        if ($name === self::EMPTY_NAME) {
            throw new \InvalidArgumentException(self::NAME_REQUIRED);
        }

        $this->db->transaction(function () use ($categoryId, $locale, $name): void {
            $this->db->createCommand()->delete(
                self::TRANSLATION_TABLE,
                [
                    self::CATEGORY_ID => $categoryId,
                    self::LOCALE => $locale,
                ],
            )->execute();
            $this->db->createCommand()->insert(
                self::TRANSLATION_TABLE,
                [
                    self::CATEGORY_ID => $categoryId,
                    self::LOCALE => $locale,
                    self::NAME => $name,
                    self::UPDATED_AT => gmdate(self::DATABASE_DATE),
                ],
            )->execute();
            $this->db->createCommand()->update(
                self::CATEGORY_TABLE,
                [
                    self::UPDATED_AT => gmdate(self::DATABASE_DATE),
                ],
                [self::PRIMARY_KEY => $categoryId],
            )->execute();
        });
    }

    public function exists(int|string $categoryId): bool
    {
        return (new Query($this->db))->from(self::CATEGORY_TABLE)->where([self::PRIMARY_KEY => $categoryId])->exists();
    }

    /** @return list<CategoryTranslationRow> */
    public function allTranslations(): array
    {
        $rows = (new Query($this->db))->from(self::CATEGORY_SOURCE)
            ->innerJoin(
                self::TRANSLATION_SOURCE,
                self::MATCH_CATEGORY,
            )
            ->select(self::TRANSLATION_PROJECTION)
            ->orderBy(self::TRANSLATION_ORDER)
            ->all();

        $translations = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $categoryId = $row[self::CATEGORY_ID] ?? null;
            $originalLocale = $row[self::ORIGINAL_LOCALE] ?? null;
            $locale = $row[self::LOCALE] ?? null;
            $name = $row[self::NAME] ?? null;

            if ((!is_int($categoryId) && !is_string($categoryId))
                || !is_string($originalLocale)
                || !is_string($locale)
                || !is_string($name)
            ) {
                continue;
            }

            $translations[] = [
                self::CATEGORY_ID => $categoryId,
                self::ORIGINAL_LOCALE => $originalLocale,
                self::LOCALE => $locale,
                self::NAME => $name,
            ];
        }

        return $translations;
    }

}
