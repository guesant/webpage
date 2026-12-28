<?php

declare(strict_types=1);

namespace App\Content\Migration;

use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Db\Migration\TransactionalMigrationInterface;

final class M261223020000CreateContentBlocks implements RevertibleMigrationInterface, TransactionalMigrationInterface
{
    private const FIND_INSERTED_BLOCK = 'SELECT id FROM content_block WHERE block_key = :block_key';
    private const CONTENT_BLOCK_TABLE = 'content_block';
    private const CONTENT_BLOCK_SCHEMA = [
        'id' => 'bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY',
        self::BLOCK_KEY_COLUMN => 'varchar(120) NOT NULL UNIQUE',
        self::CREATED_AT_COLUMN => 'date NOT NULL',
        self::UPDATED_AT_COLUMN => 'date NOT NULL',
    ];
    private const CONTENT_BLOCK_TRANSLATION_TABLE = 'content_block_translation';
    private const CONTENT_BLOCK_TRANSLATION_SCHEMA = [
        self::CONTENT_BLOCK_ID_COLUMN => 'bigint NOT NULL REFERENCES content_block(id) ON DELETE CASCADE',
        self::LOCALE_COLUMN => "varchar(35) NOT NULL CHECK (locale IN ('en-US', 'pt-BR'))",
        self::BODY_COLUMN => 'text NOT NULL',
        self::UPDATED_AT_COLUMN => 'date NOT NULL',
    ];
    private const CONTENT_BLOCK_TRANSLATION_PRIMARY_KEY = [
        self::CONTENT_BLOCK_TRANSLATION_TABLE,
        'content_block_translation_pkey',
        [
            'content_block_id',
            'locale',
        ],
    ];
    private const INITIAL_BLOCKS = [
        'home.introduction' => [
            'en-US' => 'Writing by Gabriel R. Antunes.',
            'pt-BR' => 'Textos de Gabriel R. Antunes.',
        ],
        'profile.introduction' => [
            'en-US' => 'Projects and writing by Gabriel R. Antunes.',
            'pt-BR' => 'Projetos e textos de Gabriel R. Antunes.',
        ],
        'blog.about.introduction' => [
            'en-US' => 'Writing by Gabriel R. Antunes.',
            'pt-BR' => 'Textos de Gabriel R. Antunes.',
        ],
        'blog.feed.description' => [
            'en-US' => 'Texts by Gabriel R. Antunes.',
            'pt-BR' => 'Textos de Gabriel R. Antunes.',
        ],
        'footer.institutional_description' => [
            'en-US' => 'Projects and initiatives by Gabriel R. Antunes.',
            'pt-BR' => 'Projetos e iniciativas de Gabriel R. Antunes.',
        ],
    ];
    private const DATABASE_DATE = 'Y-m-d';

    private const BLOCK_KEY_COLUMN = 'block_key';
    private const CREATED_AT_COLUMN = 'created_at';
    private const UPDATED_AT_COLUMN = 'updated_at';
    private const CONTENT_BLOCK_ID_COLUMN = 'content_block_id';
    private const LOCALE_COLUMN = 'locale';
    private const BODY_COLUMN = 'body';
    private const BLOCK_KEY_PARAMETER = ':block_key';

    private const MISSING_INSERTED_ROW = 'The newly created content block could not be read back.';

    public function up(MigrationBuilder $b): void
    {
        $b->createTable(
            self::CONTENT_BLOCK_TABLE,
            self::CONTENT_BLOCK_SCHEMA,
        );
        $b->createTable(
            self::CONTENT_BLOCK_TRANSLATION_TABLE,
            self::CONTENT_BLOCK_TRANSLATION_SCHEMA,
        );
        $b->addPrimaryKey(...self::CONTENT_BLOCK_TRANSLATION_PRIMARY_KEY);

        $today = gmdate(self::DATABASE_DATE);

        foreach (self::INITIAL_BLOCKS as $key => $translations) {
            $b->getDb()->createCommand()->insert(
                self::CONTENT_BLOCK_TABLE,
                [
                    self::BLOCK_KEY_COLUMN => $key,
                    self::CREATED_AT_COLUMN => $today,
                    self::UPDATED_AT_COLUMN => $today,
                ],
            )->execute();
            $id = $b->getDb()->createCommand(
                self::FIND_INSERTED_BLOCK,
                [self::BLOCK_KEY_PARAMETER => $key],
            )->queryScalar();

            if ($id === false || $id === null) {
                throw new \RuntimeException(self::MISSING_INSERTED_ROW);
            }

            foreach ($translations as $locale => $body) {
                $b->getDb()->createCommand()->insert(
                    self::CONTENT_BLOCK_TRANSLATION_TABLE,
                    [
                        self::CONTENT_BLOCK_ID_COLUMN => $id,
                        self::LOCALE_COLUMN => $locale,
                        self::BODY_COLUMN => $body,
                        self::UPDATED_AT_COLUMN => $today,
                    ],
                )->execute();
            }
        }
    }

    public function down(MigrationBuilder $b): void
    {
        $b->dropTable(self::CONTENT_BLOCK_TRANSLATION_TABLE);
        $b->dropTable(self::CONTENT_BLOCK_TABLE);
    }
}
