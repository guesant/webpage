<?php

declare(strict_types=1);

use App\Blog\CategoryRepository;
use App\I18n\LocaleRegistry;
use App\Web\Admin\AdminRoute;
use App\Web\Admin\CategoryAdmin;
use Yiisoft\Html\Html;
use Yiisoft\Yii\View\Renderer\Csrf;

$untranslatedCategory = '';
$languageSeparator = ' · ';

/** @var \Yiisoft\View\WebView $this */
/** @var Csrf $csrf */
/** @var list<array{id: string, original_locale: string, translations: array<string, string>}> $categories */
/** @var string|null $error */
/** @var \App\Web\Portal\Locale $locale */

$this->setTitle($locale->translate('admin.categories'));
?>
<h1 class="h2 mb-4"><?= $locale->text('admin.categories') ?></h1>
<?php if ($error !== null) { ?>
    <div class="alert alert-danger" role="alert"><?= Html::encode($error) ?></div>
<?php } ?>
<section class="card mb-4" aria-labelledby="category-translation-form-title">
    <div class="card-body">
        <h2 class="h5" id="category-translation-form-title"><?= $locale->text('admin.category_translation') ?></h2>
        <form method="post" action="<?= Html::encode($locale->adminPath(AdminRoute::CATEGORIES)) ?>" class="vstack gap-3">
            <?= $csrf->hiddenInput() ?>
            <div>
                <label class="form-label" for="category-id"><?= $locale->text('admin.category_identity') ?></label>
                <select class="form-select" id="category-id" name="category_id">
                    <option value=""><?= $locale->text('admin.new_category_identity') ?></option>
                    <?php foreach ($categories as $category) { ?>
                        <?php
                        $label = $category[CategoryAdmin::TRANSLATIONS][$category[CategoryRepository::ORIGINAL_LOCALE]] ?? $untranslatedCategory;
                        $nativeName = $locale->languageOptions()[$category[CategoryRepository::ORIGINAL_LOCALE]][LocaleRegistry::NATIVE_NAME];
                        ?>
                        <option value="<?= Html::encode($category[CategoryAdmin::ID]) ?>"><?= Html::encode($label . $languageSeparator . $nativeName) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="content-locale"><?= $locale->text('form.locale') ?></label>
                <select class="form-select" id="content-locale" name="content_locale" required>
                    <?php foreach ($locale->languageOptions() as $language => $option) { ?>
                        <option value="<?= Html::encode($language) ?>"<?php if ($language === $locale->language()) { ?> selected<?php } ?>><?= Html::encode($option[LocaleRegistry::NATIVE_NAME]) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="category-name"><?= $locale->text('form.category') ?></label>
                <input class="form-control" id="category-name" name="name" maxlength="<?= CategoryRepository::MAX_NAME_LENGTH ?>" required>
            </div>
            <div><button class="btn btn-primary" type="submit"><?= $locale->text('action.save') ?></button></div>
        </form>
    </div>
</section>
<?php if ($categories === []) { ?>
    <p class="text-body-secondary"><?= $locale->text('admin.empty_categories') ?></p>
<?php } else { ?>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
            <tr>
                <?php foreach ($locale->languageOptions() as $language => $option) { ?>
                    <th scope="col" lang="<?= Html::encode($language) ?>"><?= Html::encode($option[LocaleRegistry::NATIVE_NAME]) ?></th>
                <?php } ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($categories as $category) { ?>
                <tr>
                    <?php foreach ($locale->languageOptions() as $language => $option) { ?>
                        <td lang="<?= Html::encode($language) ?>">
                            <?= isset($category[CategoryAdmin::TRANSLATIONS][$language])
                                ? Html::encode($category[CategoryAdmin::TRANSLATIONS][$language])
                                : $locale->text('admin.translation_missing') ?>
                        </td>
                    <?php } ?>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
<?php } ?>
