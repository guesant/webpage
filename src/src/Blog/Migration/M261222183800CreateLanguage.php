<?php

declare(strict_types=1);

namespace App\Blog\Migration;

use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Db\Migration\TransactionalMigrationInterface;

final class M261222183800CreateLanguage implements RevertibleMigrationInterface, TransactionalMigrationInterface
{
    use PostLanguageForeignKeys;

    private const LANGUAGE_SCHEMA = [
        'code' => 'varchar(35) NOT NULL PRIMARY KEY',
        'locale' => 'varchar(35) NOT NULL UNIQUE',
        'name' => 'varchar(80) NOT NULL',
        'native_name' => 'varchar(80) NOT NULL',
        'is_default' => 'boolean NOT NULL DEFAULT false',
        'is_enabled' => 'boolean NOT NULL DEFAULT true',
    ];
    private const INITIAL_LANGUAGES = [
        [
            'code' => 'pt-BR',
            'locale' => 'pt-BR',
            'name' => 'Portuguese (Brazil)',
            'native_name' => 'Português (Brasil)',
            'is_default' => true,
        ],
        [
            'code' => 'en',
            'locale' => 'en-US',
            'name' => 'English (United States)',
            'native_name' => 'English',
            'is_default' => false,
        ],
    ];

    public function up(MigrationBuilder $b): void
    {
        $b->createTable(
            self::LANGUAGE_TABLE,
            self::LANGUAGE_SCHEMA,
        );

        foreach (self::INITIAL_LANGUAGES as $language) {
            $b->getDb()->createCommand()->insert(
                self::LANGUAGE_TABLE,
                $language,
            )->execute();
        }

        $this->addLanguageForeignKeys($b);
    }

    public function down(MigrationBuilder $b): void
    {
        $this->dropLanguageForeignKeys($b);
        $b->dropTable(self::LANGUAGE_TABLE);
    }
}
