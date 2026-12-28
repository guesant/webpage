<?php

declare(strict_types=1);

namespace App\Blog\Migration;

use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Db\Migration\TransactionalMigrationInterface;

final class M261222151200CreatePostTranslation implements RevertibleMigrationInterface, TransactionalMigrationInterface
{
    private const POST_TRANSLATION_TABLE = 'post_translation';
    private const POST_TRANSLATION_SCHEMA = [
        'post_id' => 'bigint NOT NULL REFERENCES post(id) ON DELETE CASCADE',
        'language' => "varchar(35) NOT NULL CHECK (language IN ('pt-BR', 'en'))",
        'title' => 'varchar(200) NOT NULL',
        'summary' => 'text NOT NULL',
        'category' => 'varchar(80) NOT NULL',
        'body_markdown' => 'text NOT NULL',
        'updated_at' => 'date NOT NULL',
    ];
    private const POST_TRANSLATION_PRIMARY_KEY = [
        self::POST_TRANSLATION_TABLE,
        'post_translation_pkey',
        [
            'post_id',
            'language',
        ],
    ];

    public function up(MigrationBuilder $b): void
    {
        $b->createTable(
            self::POST_TRANSLATION_TABLE,
            self::POST_TRANSLATION_SCHEMA,
        );
        $b->addPrimaryKey(...self::POST_TRANSLATION_PRIMARY_KEY);
    }

    public function down(MigrationBuilder $b): void
    {
        $b->dropTable(self::POST_TRANSLATION_TABLE);
    }
}
