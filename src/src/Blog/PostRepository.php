<?php

declare(strict_types=1);

namespace App\Blog;

use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\Query\Query;

/**
 * @psalm-type Post = array{slug: string, public_id: string, legacy_html: bool, title: string, summary: string, category: string, body_markdown: string, locale: string, original_locale: string, published_at: ?string, scheduled_at: ?string, status: string, pinned: bool}
 * @psalm-type Translation = array{legacy_html: bool, slug: string, title: string, summary: string, category: string, body_markdown: string, locale: string, status: string, published_at: ?string, scheduled_at: ?string}
 * @psalm-type PostInput = array{slug: string, title: string, summary: string, category: string, body_markdown: string, locale: string, published_at: string, status?: string, scheduled_at?: string, pinned: bool}
 * @psalm-suppress MoreSpecificReturnType
 * @psalm-suppress LessSpecificReturnStatement
 * @psalm-suppress MixedReturnTypeCoercion
 * @psalm-suppress MixedArgumentTypeCoercion
 * @psalm-suppress ArgumentTypeCoercion
 */
final readonly class PostRepository
{
    // The extra row is the next-page probe, never a visible article.
    private const NEXT_PAGE_PROBE = 1;
    private const PAGE_FETCH_LIMIT = PostSearch::POSTS_PER_PAGE + self::NEXT_PAGE_PROBE;
    private const FEED_LIMIT = 20;
    private const RECENT_POST_LIMIT = 3;
    private const PUBLIC_ID_BYTES = 16;
    public const DATABASE_DATE = 'Y-m-d';
    private const LIST_ORDER = [
        'p.pinned' => SORT_DESC,
        self::PUBLICATION_DATE => SORT_DESC,
        self::TRANSLATED_SLUG => SORT_ASC,
    ];

    private const MATCH_TEXT = '(strpos(lower(t.title), lower(:term)) > 0 OR strpos(lower(t.summary), lower(:term)) > 0 '
        . 'OR strpos(lower(t.body_markdown), lower(:term)) > 0)';
    private const PUBLICATION_COUNTS = 'SELECT COUNT(DISTINCT p.id) AS total, '
        . 'COUNT(DISTINCT p.id) FILTER (WHERE t.status = :published AND t.published_at <= :today) AS published, '
        . 'COUNT(DISTINCT p.id) FILTER (WHERE t.status = :scheduled) AS scheduled, '
        . 'COUNT(DISTINCT p.id) FILTER (WHERE p.pinned AND t.status = :published AND t.published_at <= :today) AS pinned '
        . 'FROM post p LEFT JOIN post_translation t ON t.post_id = p.id';
    private const FIND_PUBLIC_ID = 'SELECT id FROM post WHERE public_id = :public_id';
    private const FIND_ORIGINAL = 'SELECT p.id, p.original_locale FROM post p JOIN post_translation t ON t.post_id = p.id '
        . 'WHERE t.slug = :slug AND t.locale = p.original_locale';
    private const DELETE_ORIGINAL = 'DELETE FROM post p USING post_translation t WHERE t.post_id = p.id '
        . 'AND t.slug = :slug AND t.locale = p.original_locale';
    private const FIND_ORIGINAL_ID = 'SELECT p.id FROM post p JOIN post_translation original ON original.post_id = p.id '
        . 'WHERE original.slug = :slug AND original.locale = p.original_locale LIMIT 1';
    private const DELETE_TRANSLATION = 'DELETE FROM post_translation t USING post p, post_translation original '
        . 'WHERE t.post_id = p.id AND original.post_id = p.id AND original.slug = :slug '
        . 'AND original.locale = p.original_locale AND t.locale = :locale AND t.locale <> p.original_locale';
    private const CHRONOLOGICAL_ORDER = [
        self::PUBLICATION_DATE => SORT_DESC,
        self::TRANSLATED_SLUG => SORT_ASC,
    ];
    private const CATEGORY_NAME_EXPRESSION = "COALESCE(ct.name, '')";
    private const ARCHIVE_MONTH_EXPRESSION = "to_char(t.published_at, 'YYYY-MM')";
    private const MONTH_START_SUFFIX = '-01';
    private const NEXT_MONTH = '+1 month';
    private const PUBLIC_ID_PREFIX = 'post-';
    private const POST_TABLE = 'post';
    private const TRANSLATION_TABLE = 'post_translation';
    private const CATEGORY_TRANSLATION_TABLE = 'category_translation';
    private const POST_JOIN = 'p.id = t.post_id';
    private const CATEGORY_JOIN = 'ct.category_id = t.category_id AND ct.locale = t.locale';
    private const ORIGINAL_JOIN = 'original.post_id = p.id AND original.locale = p.original_locale';
    private const ORIGINAL_LOCALE_FILTER = 't.locale = p.original_locale';
    private const CATEGORY_PRESENT = 'ct.name IS NOT NULL';
    private const CATEGORY_ORIGIN_JOIN = 'origin.category_id = ct.category_id';

    private const FEED_COLUMNS = [
        't.slug',
        't.title',
        't.summary',
        't.published_at',
    ];
    private const RECENT_COLUMNS = [
        't.slug',
        't.title',
        't.published_at',
    ];
    private const TRANSLATION_COLUMNS = [
        't.locale',
        't.slug',
        't.status',
        't.published_at',
        't.scheduled_at',
    ];
    private const TRANSLATED_SLUG = 't.slug';
    private const TRANSLATED_LOCALE = 't.locale';
    private const TRANSLATED_STATUS = 't.status';
    private const PUBLICATION_DATE = 't.published_at';
    private const CATEGORY_NAME = 'ct.name';
    private const POST_ID = 'post_id';
    private const CATEGORY_ID = 'category_id';
    private const UPDATED_AT = 'updated_at';
    private const SLUG_PARAMETER = ':slug';
    private const LOCALE_PARAMETER = ':locale';
    private const PUBLIC_ID_PARAMETER = ':public_id';
    private const SEARCH_PARAMETER = ':term';
    private const CURRENT_DATE_PARAMETER = ':today';
    private const PUBLISHED_PARAMETER = ':published';
    private const SCHEDULED_PARAMETER = ':scheduled';

    private const PUBLICATION_COLUMNS = [
        't.locale',
        't.status',
        't.published_at',
        't.scheduled_at',
    ];
    private const TRANSLATED_CONTENT = [
        't.slug',
        't.title',
        't.summary',
        't.body_markdown',
        't.legacy_html',
    ];
    private const POST_COLUMNS = [
        self::PUBLIC_ID_COLUMN,
        'p.original_locale',
        'p.pinned',
    ];

    public const TOTAL_COUNT = 'total';
    public const PUBLISHED_COUNT = 'published';
    public const SCHEDULED_COUNT = 'scheduled';
    public const PINNED_COUNT = 'pinned';
    private const EMPTY_COUNT = 0;

    private const POST_SOURCE = ['p' => self::POST_TABLE];
    private const TRANSLATION_SOURCE = ['t' => self::TRANSLATION_TABLE];
    private const ORIGINAL_SOURCE = ['original' => self::TRANSLATION_TABLE];
    private const CATEGORY_SOURCE = ['ct' => self::CATEGORY_TRANSLATION_TABLE];
    private const CATEGORY_ORIGIN = ['origin' => self::CATEGORY_TRANSLATION_TABLE];
    private const ORIGIN_LOCALE = 'origin.locale';
    private const ORIGIN_NAME = 'origin.name';
    private const ORIGINAL_SLUG = 'original.slug';
    private const PUBLIC_ID_COLUMN = 'p.public_id';
    private const ARCHIVE_MONTH_ALIAS = 'month';
    private const PRIMARY_KEY = 'id';
    private const ON_OR_AFTER = '>=';
    private const BEFORE = '<';
    private const ON_OR_BEFORE = '<=';
    private const CREATE_LOOKUP_FAILED = 'The newly created post could not be read back.';
    private const ORIGINAL_LOCALE_IMMUTABLE = 'The original post locale cannot be changed while editing its translation.';
    private const MISSING_SLUG = '';
    private const UNCATEGORIZED = '';
    private const NO_AFFECTED_ROWS = 0;

    public function __construct(
        private ConnectionInterface $db,
        private CategoryRepository $categories,
    ) {}

    /** @return list<Post> */
    public function all(bool $publishedOnly = true, ?string $locale = null): array
    {
        return $this->query(
            $publishedOnly,
            $locale,
            $locale === null,
        )
            ->orderBy(self::LIST_ORDER)
            ->all();
    }

    /** @return list<Post> */
    public function page(int $offset, string $term, string $category, string $month, string $locale): array
    {
        $query = $this->query(
            true,
            $locale,
        );

        if ($term !== PostSearch::NO_FILTER) {
            $query->andWhere(
                self::MATCH_TEXT,
                [self::SEARCH_PARAMETER => $term],
            );
        }

        if ($category !== PostSearch::NO_FILTER) {
            $query->andWhere([self::CATEGORY_NAME => $category]);
        }

        if ($month !== PostSearch::NO_FILTER) {
            $first = new \DateTimeImmutable($month . self::MONTH_START_SUFFIX);
            $query->andWhere([
                self::ON_OR_AFTER,
                self::PUBLICATION_DATE,
                $first->format(self::DATABASE_DATE),
            ])
                ->andWhere([
                    self::BEFORE,
                    self::PUBLICATION_DATE,
                    $first->modify(self::NEXT_MONTH)->format(self::DATABASE_DATE),
                ]);
        }

        return $query->orderBy(self::LIST_ORDER)
            ->offset($offset)->limit(self::PAGE_FETCH_LIMIT)->all();
    }

    public function localizedCategory(string $name, string $source, string $target): ?string
    {
        $label = $this->query(
            true,
            $target,
        )
            ->innerJoin(
                self::CATEGORY_ORIGIN,
                self::CATEGORY_ORIGIN_JOIN,
            )
            ->andWhere([
                self::ORIGIN_LOCALE => $source,
                self::ORIGIN_NAME => $name,
            ])
            ->select(self::CATEGORY_NAME)
            ->scalar();

        return is_string($label) ? $label : null;
    }

    /** @return list<string> */
    public function categories(string $locale): array
    {
        return $this->query(
            true,
            $locale,
        )->select(self::CATEGORY_NAME)->andWhere(self::CATEGORY_PRESENT)
            ->distinct()->orderBy(self::CATEGORY_NAME)->column();
    }

    /** @return list<string> */
    public function archiveMonths(string $locale): array
    {
        return $this->query(
            true,
            $locale,
        )
            ->select([self::ARCHIVE_MONTH_ALIAS => new \Yiisoft\Db\Expression\Expression(self::ARCHIVE_MONTH_EXPRESSION)])
            ->distinct()->orderBy([self::ARCHIVE_MONTH_ALIAS => SORT_DESC])->column();
    }

    /** @return list<array{slug: string, title: string, summary: string, published_at: ?string}> */
    public function feedItems(string $locale): array
    {
        return $this->query(
            true,
            $locale,
        )->select(self::FEED_COLUMNS)
            ->orderBy(self::CHRONOLOGICAL_ORDER)->limit(self::FEED_LIMIT)->all();
    }

    /** @return list<array{slug: string, title: string, published_at: ?string}> */
    public function recent(string $locale): array
    {
        return $this->query(
            true,
            $locale,
        )->select(self::RECENT_COLUMNS)
            ->orderBy(self::CHRONOLOGICAL_ORDER)->limit(self::RECENT_POST_LIMIT)->all();
    }

    /** @return array{total: int, published: int, scheduled: int, pinned: int} */
    public function statistics(): array
    {
        $today = gmdate(self::DATABASE_DATE);
        $counts = $this->db->createCommand(
            self::PUBLICATION_COUNTS,
            [
                self::CURRENT_DATE_PARAMETER => $today,
                self::PUBLISHED_PARAMETER => PublicationStatus::Published->value,
                self::SCHEDULED_PARAMETER => PublicationStatus::Scheduled->value,
            ],
        )->queryOne();
        return [
            self::TOTAL_COUNT => (int) ($counts[self::TOTAL_COUNT] ?? self::EMPTY_COUNT),
            self::PUBLISHED_COUNT => (int) ($counts[self::PUBLISHED_COUNT] ?? self::EMPTY_COUNT),
            self::SCHEDULED_COUNT => (int) ($counts[self::SCHEDULED_COUNT] ?? self::EMPTY_COUNT),
            self::PINNED_COUNT => (int) ($counts[self::PINNED_COUNT] ?? self::EMPTY_COUNT),
        ];
    }

    /** @return Post|null */
    public function find(string $slug, bool $publishedOnly = true, ?string $locale = null): ?array
    {
        return $this->query(
            $publishedOnly,
            $locale,
            $locale === null,
        )->andWhere([self::TRANSLATED_SLUG => $slug])->one();
    }

    /** @param PostInput $post */
    public function create(array $post): void
    {
        $this->db->transaction(function () use ($post): void {
            $publicId = self::PUBLIC_ID_PREFIX . bin2hex(random_bytes(self::PUBLIC_ID_BYTES));
            $this->db->createCommand()->insert(
                self::POST_TABLE,
                [
                    PostField::ORIGINAL_LOCALE => $post[PostField::LOCALE],
                    PostField::PINNED => $post[PostField::PINNED],
                    PostField::PUBLIC_ID => $publicId,
                    self::UPDATED_AT => gmdate(self::DATABASE_DATE),
                ],
            )->execute();
            $id = $this->db->createCommand(
                self::FIND_PUBLIC_ID,
                [
                    self::PUBLIC_ID_PARAMETER => $publicId,
                ],
            )->queryScalar();

            if ($id === false || $id === null) {
                throw new \RuntimeException(self::CREATE_LOOKUP_FAILED);
            }

            $this->insertTranslation(
                $id,
                $post[PostField::LOCALE],
                $post,
            );
        });
    }

    /** @param PostInput $post */
    public function update(string $slug, array $post): bool
    {
        return $this->db->transaction(function () use ($slug, $post): bool {
            /** @var array{id: int|string, original_locale: string}|null $original */
            $original = $this->db->createCommand(
                self::FIND_ORIGINAL,
                [self::SLUG_PARAMETER => $slug],
            )->queryOne();

            if (!is_array($original) || !isset($original[self::PRIMARY_KEY], $original[PostField::ORIGINAL_LOCALE])) {
                return false;
            }

            if ($post[PostField::LOCALE] !== $original[PostField::ORIGINAL_LOCALE]) {
                throw new \InvalidArgumentException(self::ORIGINAL_LOCALE_IMMUTABLE);
            }

            $postId = $original[self::PRIMARY_KEY];
            $this->db->createCommand()->update(
                self::POST_TABLE,
                [
                    PostField::PINNED => $post[PostField::PINNED],
                    self::UPDATED_AT => gmdate(self::DATABASE_DATE),
                ],
                [self::PRIMARY_KEY => $postId],
            )->execute();
            return $this->saveTranslationById(
                $postId,
                $post[PostField::LOCALE],
                $post,
            );
        });
    }

    public function delete(string $slug): bool
    {
        return $this->db->createCommand(
            self::DELETE_ORIGINAL,
            [self::SLUG_PARAMETER => $slug],
        )->execute() > self::NO_AFFECTED_ROWS;
    }

    /** @return Translation|null */
    public function translation(string $slug, string $locale): ?array
    {
        return $this->translationQuery($slug)
            ->select(self::translationProjection())
            ->andWhere([self::TRANSLATED_LOCALE => $locale])->one();
    }

    /** @return list<array{locale: string, slug: string, status: string, published_at: ?string, scheduled_at: ?string}> */
    public function translations(string $slug): array
    {
        return $this->translationQuery($slug)
            ->select(self::TRANSLATION_COLUMNS)
            ->orderBy([self::TRANSLATED_LOCALE => SORT_ASC])
            ->all();
    }

    /** @return array<array-key, string|\Yiisoft\Db\Expression\Expression> */
    private static function translationProjection(): array
    {
        return [
            ...self::TRANSLATED_CONTENT,
            PostField::CATEGORY => new \Yiisoft\Db\Expression\Expression(self::CATEGORY_NAME_EXPRESSION),
            ...self::PUBLICATION_COLUMNS,
        ];
    }

    private function translationQuery(string $slug): Query
    {
        return (new Query($this->db))->from(self::TRANSLATION_SOURCE)
            ->innerJoin(
                self::POST_SOURCE,
                self::POST_JOIN,
            )
            ->innerJoin(
                self::ORIGINAL_SOURCE,
                self::ORIGINAL_JOIN,
            )
            ->leftJoin(
                self::CATEGORY_SOURCE,
                self::CATEGORY_JOIN,
            )
            ->where([self::ORIGINAL_SLUG => $slug]);
    }

    public function localizedSlug(string $publicId, string $locale): ?string
    {
        $slug = (new Query($this->db))->from(self::TRANSLATION_SOURCE)
            ->innerJoin(
                self::POST_SOURCE,
                self::POST_JOIN,
            )
            ->select(self::TRANSLATED_SLUG)
            ->where([
                self::PUBLIC_ID_COLUMN => $publicId,
                self::TRANSLATED_LOCALE => $locale,
                self::TRANSLATED_STATUS => PublicationStatus::Published->value,
            ])
            ->andWhere([
                self::ON_OR_BEFORE,
                self::PUBLICATION_DATE,
                gmdate(self::DATABASE_DATE),
            ])
            ->scalar();

        return is_string($slug) && $slug !== self::MISSING_SLUG ? $slug : null;
    }

    /** @param array<string, mixed> $translation */
    public function saveTranslation(string $slug, string $locale, array $translation): bool
    {
        return $this->db->transaction(function () use ($slug, $locale, $translation): bool {
            $postId = $this->db->createCommand(
                self::FIND_ORIGINAL_ID,
                [self::SLUG_PARAMETER => $slug],
            )->queryScalar();
            return $postId !== false && $postId !== null && $this->saveTranslationById(
                $postId,
                $locale,
                $translation,
            );
        });
    }

    public function deleteTranslation(string $slug, string $locale): void
    {
        $this->db->createCommand(
            self::DELETE_TRANSLATION,
            [
                self::SLUG_PARAMETER => $slug,
                self::LOCALE_PARAMETER => $locale,
            ],
        )->execute();
    }

    /** @param array<string, mixed> $post */
    private function insertTranslation(int|string $postId, string $locale, array $post): void
    {
        $this->db->createCommand()->insert(
            self::TRANSLATION_TABLE,
            $this->translationValues(
                $postId,
                $locale,
                $post,
            ),
        )->execute();
    }

    /** @param array<string, mixed> $post */
    private function saveTranslationById(int|string $postId, string $locale, array $post): bool
    {
        $values = $this->translationValues(
            $postId,
            $locale,
            $post,
        );
        return $this->db->createCommand()->upsert(
            self::TRANSLATION_TABLE,
            $values,
            [
                PostField::SLUG => $values[PostField::SLUG],
                PostField::TITLE => $values[PostField::TITLE],
                PostField::SUMMARY => $values[PostField::SUMMARY],
                self::CATEGORY_ID => $values[self::CATEGORY_ID],
                PostField::BODY_MARKDOWN => $values[PostField::BODY_MARKDOWN],
                PostField::STATUS => $values[PostField::STATUS],
                PostField::PUBLISHED_AT => $values[PostField::PUBLISHED_AT],
                PostField::SCHEDULED_AT => $values[PostField::SCHEDULED_AT],
                self::UPDATED_AT => $values[self::UPDATED_AT],
            ],
        )->execute() > self::NO_AFFECTED_ROWS;
    }

    /** @param array<string, mixed> $post */
    private function translationValues(int|string $postId, string $locale, array $post): array
    {
        $status = in_array(
            $post[PostField::STATUS] ?? null,
            PublicationStatus::values(),
            true,
        )
            ? $post[PostField::STATUS]
            : ((string) $post[PostField::PUBLISHED_AT] <= gmdate(self::DATABASE_DATE) ? PublicationStatus::Published->value : PublicationStatus::Scheduled->value);
        $categoryId = $this->categories->findOrCreateId(
            $locale,
            (string) ($post[PostField::CATEGORY] ?? self::UNCATEGORIZED),
        );
        return [
            self::POST_ID => $postId,
            PostField::LOCALE => $locale,
            PostField::SLUG => $post[PostField::SLUG],
            PostField::TITLE => $post[PostField::TITLE],
            PostField::SUMMARY => $post[PostField::SUMMARY],
            self::CATEGORY_ID => $categoryId,
            PostField::BODY_MARKDOWN => $post[PostField::BODY_MARKDOWN],
            PostField::STATUS => $status,
            PostField::PUBLISHED_AT => $status === PublicationStatus::Published->value ? $post[PostField::PUBLISHED_AT] : null,
            PostField::SCHEDULED_AT => $status === PublicationStatus::Scheduled->value ? ($post[PostField::SCHEDULED_AT] ?? $post[PostField::PUBLISHED_AT]) : null,
            self::UPDATED_AT => gmdate(self::DATABASE_DATE),
        ];
    }

    private function query(bool $publishedOnly, ?string $locale, bool $originalOnly = false): Query
    {
        $query = (new Query($this->db))->from(self::POST_SOURCE)
            ->innerJoin(
                self::TRANSLATION_SOURCE,
                self::POST_JOIN,
            )
            ->leftJoin(
                self::CATEGORY_SOURCE,
                self::CATEGORY_JOIN,
            )
            ->select([
                ...self::translationProjection(),
                ...self::POST_COLUMNS,
            ]);

        if ($locale === null || $originalOnly) {
            $query->andWhere(self::ORIGINAL_LOCALE_FILTER);
        } else {
            $query->andWhere([self::TRANSLATED_LOCALE => $locale]);
        }

        if ($publishedOnly) {
            $query->andWhere([self::TRANSLATED_STATUS => PublicationStatus::Published->value])
                ->andWhere([
                    self::ON_OR_BEFORE,
                    self::PUBLICATION_DATE,
                    gmdate(self::DATABASE_DATE),
                ]);
        }

        return $query;
    }
}
