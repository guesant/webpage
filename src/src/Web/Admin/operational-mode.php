<?php

declare(strict_types=1);

use App\I18n\LocaleRegistry;
use App\Web\Admin\AdminRoute;
use App\Web\OperationalMode\Mode;
use Yiisoft\Html\Html;
use Yiisoft\Yii\View\Renderer\Csrf;

$selectedAttribute = ' selected';

/** @var \Yiisoft\View\WebView $this */
/** @var Csrf $csrf */
/** @var string $mode */
/** @var array<string, string> $messages */
/** @var string $legacyMessage */
/** @var string|null $error */
/** @var \App\Web\Portal\Locale $locale */
$this->setTitle($locale->translate('admin.operational_mode'));
?>
<h1 class="h2 mb-4"><?= $locale->text('admin.operational_mode') ?></h1>
<p><?= $locale->text('operational.help') ?></p>
<?php if ($error !== null) { ?><div class="alert alert-danger"><?= Html::encode($error) ?></div><?php } ?>
<form method="post" action="<?= Html::encode($locale->adminPath(AdminRoute::OPERATIONAL_MODE)) ?>" class="vstack gap-3">
    <?= $csrf->hiddenInput() ?>
    <div>
        <label class="form-label" for="mode"><?= $locale->text('operational.mode') ?></label>
        <select class="form-select" id="mode" name="<?= Mode::FIELD ?>">
            <?php foreach (Mode::cases() as $option) { ?>
                <option value="<?= Html::encode($option->value) ?>"<?= $mode === $option->value ? $selectedAttribute : Mode::NO_MESSAGE ?>><?= $locale->text($option->label()) ?></option>
            <?php } ?>
        </select>
    </div>
    <div>
        <fieldset>
            <legend class="form-label"><?= $locale->text('operational.public_message') ?></legend>
            <?php foreach ($locale->languageOptions() as $language => $option) { ?>
                <label class="form-label" for="message-<?= Html::encode($option[LocaleRegistry::URL_ID]) ?>"><?= Html::encode($option[LocaleRegistry::NATIVE_NAME]) ?></label>
                <textarea class="form-control mb-3" id="message-<?= Html::encode($option[LocaleRegistry::URL_ID]) ?>" name="<?= Mode::MESSAGES ?>[<?= Html::encode($language) ?>]" rows="4" maxlength="<?= Mode::MAX_MESSAGE_LENGTH ?>" placeholder="<?= $locale->text('operational.message_placeholder') ?>"><?= Html::encode($messages[$language] ?? Mode::NO_MESSAGE) ?></textarea>
            <?php } ?>
        </fieldset>
    </div>
    <?php if ($legacyMessage !== Mode::NO_MESSAGE) { ?>
        <div class="alert alert-info" role="status">
            <p><?= $locale->text('operational.unlocalized_legacy_message') ?></p>
            <blockquote class="mb-0"><?= Html::encode($legacyMessage) ?></blockquote>
        </div>
    <?php } ?>
    <div><button class="btn btn-primary" type="submit"><?= $locale->text('operational.save') ?></button></div>
</form>
