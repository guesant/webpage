<?php

declare(strict_types=1);

namespace App\Blog\Migration;

use Yiisoft\Db\Migration\MigrationBuilder;

trait PostLanguageForeignKeys
{
    private const string LANGUAGE_TABLE = 'language';
    private const string POST_TABLE = 'post';
    private const string POST_LANGUAGE_FOREIGN_KEY = 'post_language_fkey';
    private const string LANGUAGE_COLUMN = 'language';
    private const string LANGUAGE_CODE = 'code';
    private const string POST_TRANSLATION_TABLE = 'post_translation';
    private const string POST_TRANSLATION_LANGUAGE_FOREIGN_KEY = 'post_translation_language_fkey';

    private function addLanguageForeignKeys(MigrationBuilder $b): void
    {
        $b->addForeignKey(
            self::POST_TABLE,
            self::POST_LANGUAGE_FOREIGN_KEY,
            self::LANGUAGE_COLUMN,
            self::LANGUAGE_TABLE,
            self::LANGUAGE_CODE,
        );
        $b->addForeignKey(
            self::POST_TRANSLATION_TABLE,
            self::POST_TRANSLATION_LANGUAGE_FOREIGN_KEY,
            self::LANGUAGE_COLUMN,
            self::LANGUAGE_TABLE,
            self::LANGUAGE_CODE,
        );
    }

    private function dropLanguageForeignKeys(MigrationBuilder $b): void
    {
        $b->dropForeignKey(
            self::POST_TABLE,
            self::POST_LANGUAGE_FOREIGN_KEY,
        );
        $b->dropForeignKey(
            self::POST_TRANSLATION_TABLE,
            self::POST_TRANSLATION_LANGUAGE_FOREIGN_KEY,
        );
    }
}
