<?php

declare(strict_types=1);

namespace App\Blog\Migration;

use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Db\Migration\TransactionalMigrationInterface;

final class M261222134200AddPostCategory implements RevertibleMigrationInterface, TransactionalMigrationInterface
{
    private const POST_TABLE = 'post';
    private const CATEGORY_COLUMN = 'category';
    private const POST_CATEGORY_TYPE = 'varchar(80) NOT NULL DEFAULT \'\'';

    public function up(MigrationBuilder $b): void
    {
        $b->addColumn(
            self::POST_TABLE,
            self::CATEGORY_COLUMN,
            self::POST_CATEGORY_TYPE,
        );
    }

    public function down(MigrationBuilder $b): void
    {
        $b->dropColumn(
            self::POST_TABLE,
            self::CATEGORY_COLUMN,
        );
    }
}
