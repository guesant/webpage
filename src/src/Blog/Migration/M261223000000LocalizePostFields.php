<?php

declare(strict_types=1);

namespace App\Blog\Migration;

use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Db\Migration\TransactionalMigrationInterface;

final class M261223000000LocalizePostFields implements RevertibleMigrationInterface, TransactionalMigrationInterface
{
    private const READ_LEGACY_POSTS = 'SELECT id, language, title, summary, category, body_markdown, updated_at FROM post';
    private const UPSERT_ORIGINAL_TRANSLATION = 'INSERT INTO post_translation (post_id, language, title, summary, category, body_markdown, updated_at) '
        . 'VALUES (:id, :language, :title, :summary, :category, :body, :updated) '
        . 'ON CONFLICT (post_id, language) DO UPDATE SET title = excluded.title, summary = excluded.summary, '
        . 'category = excluded.category, body_markdown = excluded.body_markdown, updated_at = excluded.updated_at';
    private const RESTORE_ORIGINAL_CONTENT = 'UPDATE post SET title = t.title, summary = t.summary, category = t.category, body_markdown = t.body_markdown '
        . 'FROM post_translation t WHERE t.post_id = post.id AND t.language = post.language';
    private const POST_TABLE = 'post';
    private const TITLE_COLUMN = 'title';
    private const POST_TITLE_TYPE = 'varchar(200) NOT NULL DEFAULT \'\'';
    private const SUMMARY_COLUMN = 'summary';
    private const POST_SUMMARY_TYPE = 'text NOT NULL DEFAULT \'\'';
    private const CATEGORY_COLUMN = 'category';
    private const POST_CATEGORY_TYPE = 'varchar(80) NOT NULL DEFAULT \'\'';
    private const BODY_MARKDOWN_COLUMN = 'body_markdown';
    private const POST_BODY_MARKDOWN_TYPE = 'text NOT NULL DEFAULT \'\'';
    private const TRANSLATION_BINDINGS = [
        ':id' => 'id',
        ':language' => 'language',
        ':title' => self::TITLE_COLUMN,
        ':summary' => self::SUMMARY_COLUMN,
        ':category' => self::CATEGORY_COLUMN,
        ':body' => self::BODY_MARKDOWN_COLUMN,
        ':updated' => 'updated_at',
    ];

    public function up(MigrationBuilder $b): void
    {
        $db = $b->getDb();
        /** @var list<array{id: int|string, language: string, title: string, summary: string, category: string, body_markdown: string, updated_at: string}> $posts */
        $posts = $db->createCommand(self::READ_LEGACY_POSTS)->queryAll();

        foreach ($posts as $post) {
            $parameters = [];

            foreach (self::TRANSLATION_BINDINGS as $placeholder => $column) {
                $parameters[$placeholder] = $post[$column];
            }

            $db->createCommand(
                self::UPSERT_ORIGINAL_TRANSLATION,
                $parameters,
            )->execute();
        }

        $b->dropColumn(
            self::POST_TABLE,
            self::TITLE_COLUMN,
        );
        $b->dropColumn(
            self::POST_TABLE,
            self::SUMMARY_COLUMN,
        );
        $b->dropColumn(
            self::POST_TABLE,
            self::CATEGORY_COLUMN,
        );
        $b->dropColumn(
            self::POST_TABLE,
            self::BODY_MARKDOWN_COLUMN,
        );
    }

    public function down(MigrationBuilder $b): void
    {
        $b->addColumn(
            self::POST_TABLE,
            self::TITLE_COLUMN,
            self::POST_TITLE_TYPE,
        );
        $b->addColumn(
            self::POST_TABLE,
            self::SUMMARY_COLUMN,
            self::POST_SUMMARY_TYPE,
        );
        $b->addColumn(
            self::POST_TABLE,
            self::CATEGORY_COLUMN,
            self::POST_CATEGORY_TYPE,
        );
        $b->addColumn(
            self::POST_TABLE,
            self::BODY_MARKDOWN_COLUMN,
            self::POST_BODY_MARKDOWN_TYPE,
        );
        $b->getDb()->createCommand(self::RESTORE_ORIGINAL_CONTENT)->execute();
    }
}
