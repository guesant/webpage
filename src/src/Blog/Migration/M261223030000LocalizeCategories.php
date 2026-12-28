<?php

declare(strict_types=1);

namespace App\Blog\Migration;

use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Db\Migration\TransactionalMigrationInterface;

/**
 * Moves the existing per-translation category labels into a relational taxonomy.
 *
 * Legacy rows have no reliable mapping between translated category names. Each
 * distinct (locale, name) pair therefore becomes its own category identity;
 * the migration does not invent cross-language relationships.
 */
final class M261223030000LocalizeCategories implements RevertibleMigrationInterface, TransactionalMigrationInterface
{
    private const DISTINCT_LOCALIZED_LABELS = "SELECT DISTINCT locale, category FROM post_translation WHERE category <> '' ORDER BY locale, category";
    private const INSERTED_CATEGORY_ID = 'SELECT lastval()';
    private const LINK_TRANSLATED_CATEGORIES = 'UPDATE post_translation p SET category_id = c.category_id '
        . 'FROM category_translation c WHERE c.locale = p.locale AND c.name = p.category';
    private const RESTORE_CATEGORY_LABELS = 'UPDATE post_translation p SET category = c.name FROM category_translation c '
        . 'WHERE c.category_id = p.category_id AND c.locale = p.locale';
    private const CATEGORY_TABLE = 'category';
    private const CATEGORY_SCHEMA = [
        'id' => 'bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY',
        'original_locale' => 'varchar(35) NOT NULL REFERENCES language(code)',
        self::CREATED_AT_COLUMN => 'date NOT NULL',
        self::UPDATED_AT_COLUMN => 'date NOT NULL',
    ];
    private const CATEGORY_TRANSLATION_TABLE = 'category_translation';
    private const CATEGORY_TRANSLATION_SCHEMA = [
        'category_id' => 'bigint NOT NULL REFERENCES category(id) ON DELETE CASCADE',
        'locale' => 'varchar(35) NOT NULL REFERENCES language(code)',
        self::NAME_COLUMN => 'varchar(80) NOT NULL',
        self::UPDATED_AT_COLUMN => 'date NOT NULL',
    ];
    private const CATEGORY_TRANSLATION_PRIMARY_KEY = [
        self::CATEGORY_TRANSLATION_TABLE,
        'category_translation_pkey',
        [
            'category_id',
            'locale',
        ],
    ];
    private const CATEGORY_TRANSLATION_LOCALE_NAME_INDEX = [
        self::CATEGORY_TRANSLATION_TABLE,
        'category_translation_locale_name_idx',
        [
            'locale',
            'name',
        ],
        "UNIQUE",
    ];
    private const POST_TRANSLATION_TABLE = 'post_translation';
    private const CATEGORY_ID_COLUMN = 'category_id';
    private const POST_TRANSLATION_CATEGORY_ID_TYPE = 'bigint NULL REFERENCES category(id) ON DELETE SET NULL';
    private const POST_TRANSLATION_CATEGORY_ID_INDEX = [
        self::POST_TRANSLATION_TABLE,
        'post_translation_category_id_idx',
        ['category_id'],
    ];
    private const CATEGORY_COLUMN = 'category';
    private const POST_TRANSLATION_CATEGORY_TYPE = 'varchar(80) NOT NULL DEFAULT \'\'';
    private const DATABASE_DATE = 'Y-m-d';
    private const LOCALE_COLUMN = 'locale';
    private const ORIGINAL_LOCALE_COLUMN = 'original_locale';

    private const CREATED_AT_COLUMN = 'created_at';
    private const UPDATED_AT_COLUMN = 'updated_at';
    private const NAME_COLUMN = 'name';

    private const MISSING_INSERTED_ROW = 'The newly created category could not be read back.';

    public function up(MigrationBuilder $b): void
    {
        $db = $b->getDb();
        $b->createTable(
            self::CATEGORY_TABLE,
            self::CATEGORY_SCHEMA,
        );
        $b->createTable(
            self::CATEGORY_TRANSLATION_TABLE,
            self::CATEGORY_TRANSLATION_SCHEMA,
        );
        $b->addPrimaryKey(...self::CATEGORY_TRANSLATION_PRIMARY_KEY);
        $b->createIndex(...self::CATEGORY_TRANSLATION_LOCALE_NAME_INDEX);
        $b->addColumn(
            self::POST_TRANSLATION_TABLE,
            self::CATEGORY_ID_COLUMN,
            self::POST_TRANSLATION_CATEGORY_ID_TYPE,
        );
        $b->createIndex(...self::POST_TRANSLATION_CATEGORY_ID_INDEX);

        /** @var list<array{locale: string, category: string}> $labels */
        $labels = $db->createCommand(self::DISTINCT_LOCALIZED_LABELS)->queryAll();
        $today = gmdate(self::DATABASE_DATE);

        foreach ($labels as $label) {
            $db->createCommand()->insert(
                self::CATEGORY_TABLE,
                [
                    self::ORIGINAL_LOCALE_COLUMN => $label[self::LOCALE_COLUMN],
                    self::CREATED_AT_COLUMN => $today,
                    self::UPDATED_AT_COLUMN => $today,
                ],
            )->execute();
            $categoryId = $db->createCommand(self::INSERTED_CATEGORY_ID)->queryScalar();

            if ($categoryId === false || $categoryId === null) {
                throw new \RuntimeException(self::MISSING_INSERTED_ROW);
            }

            $db->createCommand()->insert(
                self::CATEGORY_TRANSLATION_TABLE,
                [
                    self::CATEGORY_ID_COLUMN => $categoryId,
                    self::LOCALE_COLUMN => $label[self::LOCALE_COLUMN],
                    self::NAME_COLUMN => $label[self::CATEGORY_COLUMN],
                    self::UPDATED_AT_COLUMN => $today,
                ],
            )->execute();
        }

        $db->createCommand(self::LINK_TRANSLATED_CATEGORIES)->execute();
        $b->dropColumn(
            self::POST_TRANSLATION_TABLE,
            self::CATEGORY_COLUMN,
        );
    }

    public function down(MigrationBuilder $b): void
    {
        $db = $b->getDb();
        $b->addColumn(
            self::POST_TRANSLATION_TABLE,
            self::CATEGORY_COLUMN,
            self::POST_TRANSLATION_CATEGORY_TYPE,
        );
        $db->createCommand(self::RESTORE_CATEGORY_LABELS)->execute();
        $b->dropColumn(
            self::POST_TRANSLATION_TABLE,
            self::CATEGORY_ID_COLUMN,
        );
        $b->dropTable(self::CATEGORY_TRANSLATION_TABLE);
        $b->dropTable(self::CATEGORY_TABLE);
    }
}
