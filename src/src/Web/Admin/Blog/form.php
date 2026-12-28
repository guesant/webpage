<?php

declare(strict_types=1);

use App\Blog\PostField;
use App\Blog\PublicationStatus;
use App\I18n\LocaleRegistry;
use App\Web\Admin\AdminRoute;
use Yiisoft\Html\Html;

$titleSeparator = ' · ';
$emptyDate = '';
/**
 * @var \Yiisoft\Yii\View\Renderer\Csrf $csrf
 * @var bool $editing
 * @var bool $translationMode
 * @var bool $translationExists
 * @var list<array{locale: string, slug: string, status: string, published_at: ?string, scheduled_at: ?string}> $translations
 * @var string|null $error
 * @var array{slug: string, title: string, summary: string, category: string, legacy_html?: bool, body_markdown: string, locale: string, original_locale?: string, status: string, published_at: string|null, scheduled_at: string|null, pinned: bool} $post
 * @var \App\Web\Portal\Locale $locale
 */

$statusMessages = [
    PublicationStatus::Draft->value => $locale->translate('status.draft'),
    PublicationStatus::Scheduled->value => $locale->translate('status.scheduled'),
    PublicationStatus::Published->value => $locale->translate('status.published'),
];

/** @var \Yiisoft\View\WebView $this */
$this->setTitle($translationMode ? $locale->translate('admin.translation') . $titleSeparator . $post[PostField::LOCALE] : ($editing ? $locale->translate('admin.edit_post') : $locale->translate('admin.new_post')));
?>
<h1 class="mb-4"><?= Html::encode($this->getTitle()) ?></h1>
<?php if ($editing && !$translationMode) { ?>
    <section class="mb-4" aria-labelledby="translation-status-heading">
        <h2 class="h5" id="translation-status-heading"><?= $locale->text('admin.translations') ?></h2>
        <ul class="list-inline d-flex flex-wrap gap-2">
            <?php foreach ($locale->languageOptions() as $language => $option) { ?>
                <?php
                $translation = null;

                foreach ($translations as $candidate) {
                    if ($candidate[PostField::LOCALE] === $language) {
                        $translation = $candidate;

                        break;
                    }
                }

                $statusLabel = $translation === null
                    ? $locale->translate('admin.translation_missing')
                    : ($statusMessages[$translation[PostField::STATUS]] ?? $locale->translate('admin.translation_missing'));
                ?>
                <li class="list-inline-item">
                    <?php if (($post[PostField::ORIGINAL_LOCALE] ?? $post[PostField::LOCALE]) === $language) { ?>
                        <span class="btn btn-outline-secondary" aria-current="true">
                            <?= $locale->text($option[LocaleRegistry::LABEL_MESSAGE]) ?>
                            <span class="badge text-bg-secondary"><?= Html::encode($statusLabel) ?></span>
                        </span>
                    <?php } else { ?>
                        <a class="btn btn-outline-secondary" href="<?= Html::encode($locale->adminTranslationPath(
                            $post[PostField::SLUG],
                            $language,
                        )) ?>"><?= $locale->text($option[LocaleRegistry::LABEL_MESSAGE]) ?></a>
                        <span class="badge text-bg-secondary"><?= Html::encode($statusLabel) ?></span>
                    <?php } ?>
                </li>
            <?php } ?>
        </ul>
    </section>
<?php } ?>
<?php if ($error !== null) { ?>
    <div class="alert alert-danger" role="alert"><?= Html::encode($error) ?></div>
<?php } ?>
<form method="post">
    <?= $csrf->hiddenInput() ?>
    <div class="mb-3">
        <label class="form-label" for="title"><?= $locale->text('form.title') ?></label>
        <input class="form-control" id="title" name="title" value="<?= Html::encode($post[PostField::TITLE]) ?>" maxlength="200" required>
    </div>
    <div class="mb-3">
        <label class="form-label" for="slug"><?= $locale->text('form.slug') ?></label>
        <input class="form-control" id="slug" name="slug" value="<?= Html::encode($post[PostField::SLUG]) ?>" maxlength="160" <?php if (!$translationMode && $editing) { ?>readonly<?php } else { ?>required<?php } ?>>
    </div>
    <div class="mb-3">
        <label class="form-label" for="summary"><?= $locale->text('form.summary') ?></label>
        <textarea class="form-control" id="summary" name="summary" rows="3" required><?= Html::encode($post[PostField::SUMMARY]) ?></textarea>
    </div>
    <div class="mb-3">
        <label class="form-label" for="body"><?= ($post[PostField::LEGACY_HTML] ?? false) ? $locale->text('form.legacy_html_body') : $locale->text('form.body') ?></label>
        <textarea class="form-control font-monospace" id="body" name="body_markdown" rows="14" required><?= Html::encode($post[PostField::BODY_MARKDOWN]) ?></textarea>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-sm">
            <label class="form-label" for="locale"><?= $locale->text('form.locale') ?></label>
            <select class="form-select" id="locale" name="locale" <?php if ($translationMode || $editing) { ?>disabled<?php } ?> required>
                <?php foreach ($locale->languageOptions() as $language => $option) { ?>
                    <option value="<?= Html::encode($language) ?>" <?php if ($post[PostField::LOCALE] === $language) { ?>selected<?php } ?>><?= $locale->text($option[LocaleRegistry::LABEL_MESSAGE]) ?></option>
                <?php } ?>
            </select>
            <?php if ($editing && !$translationMode) { ?>
                <input type="hidden" name="locale" value="<?= Html::encode($post[PostField::LOCALE]) ?>">
            <?php } ?>
        </div>
        <div class="col-sm">
            <label class="form-label" for="status"><?= $locale->text('form.status') ?></label>
            <select class="form-select" id="status" name="status" required>
                <?php foreach ($statusMessages as $status => $label) { ?>
                    <option value="<?= Html::encode($status) ?>" <?php if (($post[PostField::STATUS] ?? PublicationStatus::Draft->value) === $status) { ?>selected<?php } ?>><?= Html::encode($label) ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="col-sm">
            <label class="form-label" for="published-at"><?= $locale->text('form.publication_date') ?></label>
            <input class="form-control" type="date" id="published-at" name="published_at" value="<?= Html::encode($post[PostField::PUBLISHED_AT] ?? $emptyDate) ?>">
        </div>
        <div class="col-sm">
            <label class="form-label" for="scheduled-at"><?= $locale->text('form.scheduled_date') ?></label>
            <input class="form-control" type="date" id="scheduled-at" name="scheduled_at" value="<?= Html::encode($post[PostField::SCHEDULED_AT] ?? $emptyDate) ?>">
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="category"><?= $locale->text('form.category') ?></label>
        <input class="form-control" id="category" name="category" value="<?= Html::encode($post[PostField::CATEGORY]) ?>" maxlength="80">
    </div>
    <?php if (!$translationMode) { ?>
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" id="pinned" name="pinned" value="1" <?php if ($post[PostField::PINNED]) { ?>checked<?php } ?>>
            <label class="form-check-label" for="pinned"><?= $locale->text('form.pin') ?></label>
        </div>
    <?php } ?>
    <button class="btn btn-primary" type="submit"><i class="fas fa-floppy-disk me-2" aria-hidden="true"></i><?= $locale->text('action.save') ?></button>
    <a class="btn btn-outline-secondary" href="<?= Html::encode($locale->adminPath(AdminRoute::POSTS)) ?>"><i class="fas fa-xmark me-2" aria-hidden="true"></i><?= $locale->text('action.cancel') ?></a>
</form>
<?php if ($translationExists) { ?>
        <form class="mt-4" method="post">
        <?= $csrf->hiddenInput() ?>
        <button class="btn btn-outline-danger" type="submit" name="<?= PostField::DELETE_TRANSLATION ?>" value="1"><i class="fas fa-trash me-2" aria-hidden="true"></i><?= $locale->text('admin.delete_translation') ?></button>
    </form>
<?php } elseif ($editing && !$translationMode) { ?>
    <details class="mt-5 border-top pt-3">
        <summary><?= $locale->text('admin.delete_post') ?></summary>
            <form class="mt-3" method="post" action="<?= Html::encode($locale->adminPath(
                AdminRoute::POSTS_DELETE,
                [AdminRoute::POST_SLUG => $post[PostField::SLUG]],
            )) ?>">
            <?= $csrf->hiddenInput() ?>
            <button class="btn btn-danger" type="submit"><i class="fas fa-trash me-2" aria-hidden="true"></i><?= $locale->text('admin.confirm_delete') ?></button>
        </form>
    </details>
<?php } ?>
