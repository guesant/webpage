<?php

declare(strict_types=1);

namespace App\Blog\Migration;

use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Db\Migration\TransactionalMigrationInterface;

final class M261223040000AlignTranslationBody implements RevertibleMigrationInterface, TransactionalMigrationInterface
{
    private const RENAME_LEGACY_BODY = <<<SQL
        DO \$\$
        BEGIN
            IF EXISTS (
                SELECT 1 FROM information_schema.columns
                WHERE table_schema = current_schema() AND table_name = 'post_translation' AND column_name = 'body_html'
            ) THEN
                ALTER TABLE post_translation RENAME COLUMN body_html TO body_markdown;
            END IF;
        END
        \$\$
        SQL;

    public function up(MigrationBuilder $b): void
    {
        $b->getDb()->createCommand(self::RENAME_LEGACY_BODY)->execute();
    }

    public function down(MigrationBuilder $b): void
    {
        // Earlier installations already used body_markdown. Keep the canonical column on rollback.
    }
}
