<?php

declare(strict_types=1);

namespace App\Blog\Migration;

use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Db\Migration\TransactionalMigrationInterface;

final class M261223033000TrackLegacyHtml implements RevertibleMigrationInterface, TransactionalMigrationInterface
{
    private const MARK_LEGACY_BODIES = <<<SQL
        DO \$\$
        BEGIN
            IF EXISTS (
                SELECT 1 FROM information_schema.columns
                WHERE table_schema = current_schema() AND table_name = 'post_translation' AND column_name = 'body_html'
            ) THEN
                UPDATE post_translation SET legacy_html = TRUE;
            END IF;
        END
        \$\$
        SQL;
    private const HAS_LEGACY_BODIES = 'SELECT EXISTS (SELECT 1 FROM post_translation WHERE legacy_html)';
    private const POST_TRANSLATION_TABLE = 'post_translation';
    private const LEGACY_HTML_COLUMN = 'legacy_html';
    private const POST_TRANSLATION_LEGACY_HTML_TYPE = 'boolean NOT NULL DEFAULT FALSE';

    private const UNSAFE_ROLLBACK = 'Rollback would lose the legacy HTML format marker.';

    public function up(MigrationBuilder $b): void
    {
        $b->addColumn(
            self::POST_TRANSLATION_TABLE,
            self::LEGACY_HTML_COLUMN,
            self::POST_TRANSLATION_LEGACY_HTML_TYPE,
        );
        $b->getDb()->createCommand(self::MARK_LEGACY_BODIES)->execute();
    }

    public function down(MigrationBuilder $b): void
    {
        if ($b->getDb()->createCommand(self::HAS_LEGACY_BODIES)->queryScalar()) {
            throw new \RuntimeException(self::UNSAFE_ROLLBACK);
        }

        $b->dropColumn(
            self::POST_TRANSLATION_TABLE,
            self::LEGACY_HTML_COLUMN,
        );
    }
}
