<?php

declare(strict_types=1);

namespace App\Blog\Migration;

use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Db\Migration\TransactionalMigrationInterface;

/**
 * Moves the remaining publication fields from post to post_translation.
 *
 * Existing rows are copied to their original locale before the old columns are
 * removed. No editorial translation is invented by this migration.
 */
final class M261223010000LocalizePublicationState implements RevertibleMigrationInterface, TransactionalMigrationInterface
{
    use PostLanguageForeignKeys;

    private const REMOVE_LEGACY_LANGUAGE_CHECK = 'ALTER TABLE post_translation DROP CONSTRAINT IF EXISTS post_translation_language_check';
    private const NORMALIZE_POST_LANGUAGE = "UPDATE post SET language = 'en-US' WHERE language = 'en'";
    private const NORMALIZE_TRANSLATION_LANGUAGE = "UPDATE post_translation SET language = 'en-US' WHERE language = 'en'";
    private const NORMALIZE_LANGUAGE_CODE = "UPDATE language SET code = 'en-US', locale = 'en-US' WHERE code = 'en'";
    private const SET_DEFAULT_LANGUAGE = "UPDATE language SET is_default = (code = 'en-US')";
    private const COPY_SHARED_SLUG = 'UPDATE post_translation t SET slug = p.slug FROM post p WHERE p.id = t.post_id';
    private const COPY_ORIGINAL_PUBLICATION_STATE = 'UPDATE post_translation t SET '
        . 'published_at = CASE WHEN p.published_at <= CURRENT_DATE THEN p.published_at ELSE NULL END, '
        . 'scheduled_at = CASE WHEN p.published_at > CURRENT_DATE THEN p.published_at ELSE NULL END, '
        . 'status = CASE WHEN p.published_at <= CURRENT_DATE THEN \'published\' ELSE \'scheduled\' END '
        . 'FROM post p WHERE p.id = t.post_id AND p.original_locale = t.locale';
    private const RESET_UNKNOWN_STATES = 'UPDATE post_translation SET status = \'draft\' WHERE status NOT IN (\'draft\', \'scheduled\', \'published\')';
    private const REMOVE_TEMPORARY_SLUG_DEFAULT = 'ALTER TABLE post_translation ALTER COLUMN slug DROP DEFAULT';
    private const CHECK_SUPPORTED_LOCALE = 'ALTER TABLE post_translation ADD CONSTRAINT post_translation_locale_check '
        . "CHECK (locale IN ('pt-BR', 'en-US'))";
    private const CHECK_PUBLICATION_STATUS = 'ALTER TABLE post_translation ADD CONSTRAINT post_translation_status_check '
        . 'CHECK (status IN (\'draft\', \'scheduled\', \'published\'))';
    private const ENFORCE_LOCALIZED_SLUG = 'ALTER TABLE post_translation ADD CONSTRAINT post_translation_locale_slug_unique '
        . 'UNIQUE (locale, slug)';
    private const RESTORE_ORIGINAL_PUBLICATION = 'UPDATE post p SET slug = t.slug, published_at = COALESCE(t.published_at, CURRENT_DATE) '
        . 'FROM post_translation t WHERE t.post_id = p.id AND t.locale = p.original_locale';
    private const REMOVE_SLUG_UNIQUENESS = 'ALTER TABLE post_translation DROP CONSTRAINT post_translation_locale_slug_unique';
    private const REMOVE_STATUS_CHECK = 'ALTER TABLE post_translation DROP CONSTRAINT post_translation_status_check';
    private const REMOVE_LOCALE_CHECK = 'ALTER TABLE post_translation DROP CONSTRAINT post_translation_locale_check';
    private const RESTORE_POST_LANGUAGE = "UPDATE post SET original_locale = 'en' WHERE original_locale = 'en-US'";
    private const RESTORE_TRANSLATION_LANGUAGE = "UPDATE post_translation SET locale = 'en' WHERE locale = 'en-US'";
    private const RESTORE_LEGACY_LANGUAGE_CODE = "UPDATE language SET code = 'en', locale = 'en-US' WHERE code = 'en-US'";
    private const RESTORE_LANGUAGE_CHECK = 'ALTER TABLE post_translation ADD CONSTRAINT post_translation_language_check '
        . "CHECK (language IN ('pt-BR', 'en'))";
    private const SLUG_COLUMN = 'slug';
    private const POST_TRANSLATION_SLUG_TYPE = 'varchar(160) NOT NULL DEFAULT \'\'';
    private const STATUS_COLUMN = 'status';
    private const POST_TRANSLATION_STATUS_TYPE = 'varchar(20) NOT NULL DEFAULT \'draft\'';
    private const PUBLISHED_AT_COLUMN = 'published_at';
    private const POST_TRANSLATION_PUBLISHED_AT_TYPE = 'date NULL';
    private const SCHEDULED_AT_COLUMN = 'scheduled_at';
    private const POST_TRANSLATION_SCHEDULED_AT_TYPE = 'date NULL';
    private const POST_SLUG_TYPE = 'varchar(160) NOT NULL DEFAULT \'\'';
    private const POST_PUBLISHED_AT_TYPE = 'date NOT NULL DEFAULT CURRENT_DATE';
    private const LOCALE_COLUMN = 'locale';
    private const ORIGINAL_LOCALE_COLUMN = 'original_locale';

    public function up(MigrationBuilder $b): void
    {
        $db = $b->getDb();
        $this->dropLanguageForeignKeys($b);
        $db->createCommand(self::REMOVE_LEGACY_LANGUAGE_CHECK)->execute();
        $db->createCommand(self::NORMALIZE_POST_LANGUAGE)->execute();
        $db->createCommand(self::NORMALIZE_TRANSLATION_LANGUAGE)->execute();
        $db->createCommand(self::NORMALIZE_LANGUAGE_CODE)->execute();
        $db->createCommand(self::SET_DEFAULT_LANGUAGE)->execute();
        $this->addLanguageForeignKeys($b);
        $b->renameColumn(
            self::POST_TABLE,
            self::LANGUAGE_COLUMN,
            self::ORIGINAL_LOCALE_COLUMN,
        );
        $b->renameColumn(
            self::POST_TRANSLATION_TABLE,
            self::LANGUAGE_COLUMN,
            self::LOCALE_COLUMN,
        );
        $b->addColumn(
            self::POST_TRANSLATION_TABLE,
            self::SLUG_COLUMN,
            self::POST_TRANSLATION_SLUG_TYPE,
        );
        $b->addColumn(
            self::POST_TRANSLATION_TABLE,
            self::STATUS_COLUMN,
            self::POST_TRANSLATION_STATUS_TYPE,
        );
        $b->addColumn(
            self::POST_TRANSLATION_TABLE,
            self::PUBLISHED_AT_COLUMN,
            self::POST_TRANSLATION_PUBLISHED_AT_TYPE,
        );
        $b->addColumn(
            self::POST_TRANSLATION_TABLE,
            self::SCHEDULED_AT_COLUMN,
            self::POST_TRANSLATION_SCHEDULED_AT_TYPE,
        );
        // The legacy schema had one entity slug shared by its translations.
        // Preserve that routable slug for every existing translation row;
        // administrators can localize it independently after migration.
        $db->createCommand(self::COPY_SHARED_SLUG)->execute();
        $db->createCommand(self::COPY_ORIGINAL_PUBLICATION_STATE)->execute();
        $db->createCommand(self::RESET_UNKNOWN_STATES)->execute();
        $db->createCommand(self::REMOVE_TEMPORARY_SLUG_DEFAULT)->execute();
        $db->createCommand(self::CHECK_SUPPORTED_LOCALE)->execute();
        $db->createCommand(self::CHECK_PUBLICATION_STATUS)->execute();
        $db->createCommand(self::ENFORCE_LOCALIZED_SLUG)->execute();
        $b->dropColumn(
            self::POST_TABLE,
            self::SLUG_COLUMN,
        );
        $b->dropColumn(
            self::POST_TABLE,
            self::PUBLISHED_AT_COLUMN,
        );
    }

    public function down(MigrationBuilder $b): void
    {
        $db = $b->getDb();
        $b->addColumn(
            self::POST_TABLE,
            self::SLUG_COLUMN,
            self::POST_SLUG_TYPE,
        );
        $b->addColumn(
            self::POST_TABLE,
            self::PUBLISHED_AT_COLUMN,
            self::POST_PUBLISHED_AT_TYPE,
        );
        $db->createCommand(self::RESTORE_ORIGINAL_PUBLICATION)->execute();
        $db->createCommand(self::REMOVE_SLUG_UNIQUENESS)->execute();
        $db->createCommand(self::REMOVE_STATUS_CHECK)->execute();
        $db->createCommand(self::REMOVE_LOCALE_CHECK)->execute();
        $b->dropColumn(
            self::POST_TRANSLATION_TABLE,
            self::SCHEDULED_AT_COLUMN,
        );
        $b->dropColumn(
            self::POST_TRANSLATION_TABLE,
            self::PUBLISHED_AT_COLUMN,
        );
        $b->dropColumn(
            self::POST_TRANSLATION_TABLE,
            self::STATUS_COLUMN,
        );
        $b->dropColumn(
            self::POST_TRANSLATION_TABLE,
            self::SLUG_COLUMN,
        );
        $this->dropLanguageForeignKeys($b);
        $db->createCommand(self::RESTORE_POST_LANGUAGE)->execute();
        $db->createCommand(self::RESTORE_TRANSLATION_LANGUAGE)->execute();
        $db->createCommand(self::RESTORE_LEGACY_LANGUAGE_CODE)->execute();
        $b->renameColumn(
            self::POST_TRANSLATION_TABLE,
            self::LOCALE_COLUMN,
            self::LANGUAGE_COLUMN,
        );
        $b->renameColumn(
            self::POST_TABLE,
            self::ORIGINAL_LOCALE_COLUMN,
            self::LANGUAGE_COLUMN,
        );
        $db->createCommand(self::RESTORE_LANGUAGE_CHECK)->execute();
        $this->addLanguageForeignKeys($b);
    }
}
