<?php

declare(strict_types=1);

use App\Environment;
use App\Web\Shared\DesignAsset;
use App\Web\Shared\NavigationLink;
use Yiisoft\Assets\AssetManager;
use Yiisoft\Html\Html;
use Yiisoft\View\WebView;

$emptyRegion = '';
$domainSeparator = ' - ';
$bodyClass = 'min-vh-100';
$adminBodyClass = 'admin-page';
$adminWorkspace = 'admin-workspace';
$contentGrowth = ' flex-grow-1';
$adminColumns = 'admin-columns';
$publicColumns = 'row g-0 h-100';
$adminContent = 'admin-content';
$publicContent = 'col min-w-0';
$adminMainSpacing = ' px-3 px-lg-4 flex-grow-1';

/**
 * @var \App\Web\Portal\Locale $locale
 * @var WebView $this
 * @var AssetManager $assetManager
 * @var \App\Shared\SiteIdentity $siteIdentity
 * @var string $content
 * @var string $navigation
 * @var string $sidebar
 * @var string $customFooter
 * @var list<NavigationLink> $footerLinks
 * @var string|null $titleSuffix
 * @var string|null $canonicalPath
 * @var string $area
 * @var bool $scrollableLayout
 * @var string $pageWidthClass
 */

$assetManager->register(DesignAsset::class);
$this->addCssFiles($assetManager->getCssFiles());
$this->addJsFiles($assetManager->getJsFiles());
$this->beginPage();
?>
<!doctype html>
<html lang="<?= Html::encode($locale->language()) ?>" dir="<?= Html::encode($locale->direction()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::encode($this->getTitle() . ($titleSuffix ?? $emptyRegion) . $domainSeparator . $siteIdentity->domain) ?></title>
    <?php if (isset($canonicalPath)) { ?>
        <link rel="canonical" href="https://<?= Html::encode($siteIdentity->domain . $canonicalPath) ?>">
    <?php } ?>
    <link rel="icon" type="image/svg+xml" sizes="any" href="/favicon.svg">
    <script src="/theme.js"></script>
    <?php $this->head() ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Geist:wght@100..900&amp;family=Roboto+Slab:wght@100..900&amp;display=swap">
</head>
<body class="d-flex flex-column <?= $scrollableLayout ? $adminBodyClass : $bodyClass ?>">
<?php $this->beginBody() ?>
<a class="visually-hidden-focusable position-absolute z-3 bg-body p-3" href="#main"><?= $locale->text('accessibility.skip_to_content') ?></a>
<?= $navigation ?>
<?php
if ($customFooter === $emptyRegion) {
    ob_start();
    ?>
    <footer class="surface-chrome surface-footer mt-auto border-top">
        <div class="<?= Html::encode($pageWidthClass) ?> d-flex flex-wrap justify-content-between align-items-center gap-3 py-4">
            <span class="text-body-secondary"><?= Html::encode($area) ?></span>
            <nav aria-label="<?= $locale->text('accessibility.footer') ?>">
                <ul class="nav gap-3">
                    <?php foreach ($footerLinks as $link) { ?>
                        <li class="nav-item"><a class="link-secondary" href="<?= Html::encode($link->href) ?>"><?= Html::encode($link->label) ?></a></li>
                    <?php } ?>
                </ul>
            </nav>
        </div>
    </footer>
    <?php
    $customFooter = ob_get_clean() ?: $emptyRegion;
}
?>
<div class="<?= $scrollableLayout ? $adminWorkspace : Html::encode($pageWidthClass) . $contentGrowth ?>">
    <div class="<?= $scrollableLayout ? $adminColumns : $publicColumns ?>">
        <?= $sidebar ?>
        <div class="<?= $scrollableLayout ? $adminContent : $publicContent ?>">
            <main class="py-4 py-lg-5<?= $scrollableLayout ? $adminMainSpacing : $emptyRegion ?>" id="main" tabindex="-1"><?= $content ?></main>
            <?= $scrollableLayout ? $customFooter : $emptyRegion ?>
        </div>
    </div>
</div>
<?= $scrollableLayout ? $emptyRegion : $customFooter ?>
<?php $this->endBody() ?>
<?php if (Environment::isDev() && Environment::appDebug()) { ?>
    <div id="yii-dev-toolbar"></div>
    <script>
        window.YiiDevPanelToolbarWidget = {config: {containerId: "yii-dev-toolbar", options: {
            router: {basename: "", useHashRouter: false},
            backend: {baseUrl: location.origin, usePreferredUrl: true}
        }}};
    </script>
    <script type="module" src="/_yii/toolbar/bundle.js"></script>
<?php } ?>
</body>
</html>
<?php $this->endPage() ?>
