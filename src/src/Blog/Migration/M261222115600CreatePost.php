<?php

declare(strict_types=1);

namespace App\Blog\Migration;

use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Db\Migration\TransactionalMigrationInterface;

final class M261222115600CreatePost implements RevertibleMigrationInterface, TransactionalMigrationInterface
{
    private const POST_TABLE = 'post';
    private const POST_SCHEMA = [
        'id' => 'bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY',
        'public_id' => 'varchar(96) NOT NULL UNIQUE',
        'slug' => 'varchar(160) NOT NULL UNIQUE',
        'title' => 'varchar(200) NOT NULL',
        'summary' => 'text NOT NULL',
        'body_markdown' => 'text NOT NULL',
        'language' => 'varchar(35) NOT NULL',
        'published_at' => 'date NOT NULL',
        'updated_at' => 'date NOT NULL',
        'pinned' => 'boolean NOT NULL DEFAULT false',
    ];

    public function up(MigrationBuilder $b): void
    {
        $b->createTable(
            self::POST_TABLE,
            self::POST_SCHEMA,
        );
    }

    public function down(MigrationBuilder $b): void
    {
        $b->dropTable(self::POST_TABLE);
    }
}
