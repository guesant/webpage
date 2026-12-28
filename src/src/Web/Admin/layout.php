<?php

declare(strict_types=1);

use App\I18n\LocaleRegistry;
use App\Web\Admin\AdminRoute;
use App\Web\Portal\PortalRoute;
use App\Web\Shared\NavigationLink;
use Yiisoft\Html\Html;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Yii\View\Renderer\Csrf;

/**
 * @var Csrf $csrf
 * @var CurrentRoute $currentRoute
 * @var string $content
 * @var \App\Web\Portal\Locale $locale
 * @var \App\Shared\SiteIdentity $siteIdentity
 */

$unnamedRoute = '';
$routeName = $currentRoute->getName() ?? $unnamedRoute;
$pageWidthClass = 'px-3';
$scrollableLayout = true;
$brandParameter = 'brand';
$area = $locale->translate(
    'admin.area',
    [$brandParameter => $siteIdentity->name],
);
$titleSeparator = ' · ';
$titleSuffix = $titleSeparator . $locale->translate('admin.title_suffix');
$footerLinks = [
    new NavigationLink(
        $locale->translate('admin.dashboard'),
        $locale->adminPath(AdminRoute::DASHBOARD),
    ),
    new NavigationLink(
        $locale->translate('admin.public_portal'),
        $locale->path(PortalRoute::ROOT),
    ),
];
$adminLinks = [
    new NavigationLink(
        $locale->translate('admin.overview'),
        $locale->adminPath(AdminRoute::DASHBOARD),
        str_starts_with(
            $routeName,
            AdminRoute::DASHBOARD,
        ),
    ),
    new NavigationLink(
        $locale->translate('admin.posts'),
        $locale->adminPath(AdminRoute::POSTS),
        $routeName === AdminRoute::POSTS || $routeName === AdminRoute::POSTS_EDIT,
    ),
    new NavigationLink(
        $locale->translate('admin.categories'),
        $locale->adminPath(AdminRoute::CATEGORIES),
        $routeName === AdminRoute::CATEGORIES,
    ),
    new NavigationLink(
        $locale->translate('admin.new_post'),
        $locale->adminPath(AdminRoute::POSTS_CREATE),
        $routeName === AdminRoute::POSTS_CREATE,
    ),
    new NavigationLink(
        $locale->translate('admin.operational_mode'),
        $locale->adminPath(AdminRoute::OPERATIONAL_MODE),
        $routeName === AdminRoute::OPERATIONAL_MODE,
    ),
];

$sharedLayout = '/Shared/page-layout.php';
$emptyRegion = '';
ob_start();
?>
<header class="admin-header surface-chrome border-bottom">
    <nav class="<?= $pageWidthClass ?> d-flex flex-wrap align-items-center gap-3 py-3" aria-label="<?= $locale->text('accessibility.admin_navigation') ?>">
        <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas"
                data-bs-target="#admin-sidebar" aria-controls="admin-sidebar"><i class="fas fa-bars me-2" aria-hidden="true"></i><?= $locale->text('admin.menu') ?></button>
        <a class="brand-mark text-decoration-none" href="<?= Html::encode($locale->adminPath(AdminRoute::DASHBOARD)) ?>"><?= Html::encode($siteIdentity->name) ?> <?= $locale->text('admin.title') ?></a>
        <div class="btn-group btn-group-sm" role="group" aria-label="<?= $locale->text('accessibility.language_selector') ?>">
            <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown"
                    aria-expanded="false"><i class="fas fa-language me-2" aria-hidden="true"></i><?= Html::encode($locale->languageOptions()[$locale->language()][LocaleRegistry::DISPLAY_CODE]) ?></button>
            <ul class="dropdown-menu dropdown-menu-end">
                <?php foreach ($locale->languageOptions() as $language => $option) { ?>
                    <li>
                        <?php
                        $languageLink = new NavigationLink(
                            Html::encode($option[LocaleRegistry::NATIVE_NAME]),
                            $locale->adminLanguagePath($language),
                            $language === $locale->language(),
                        );
                    ?>
                        <?= $languageLink->languageAnchor(
                            $language,
                            false,
                        ) ?>
                    </li>
                <?php } ?>
            </ul>
        </div>
        <form class="ms-auto" method="post" action="<?= Html::encode($locale->adminPath(AdminRoute::LOGOUT)) ?>">
            <?= $csrf->hiddenInput() ?>
            <button class="btn btn-outline-secondary btn-sm" type="submit"><i class="fas fa-right-from-bracket me-2" aria-hidden="true"></i><?= $locale->text('auth.sign_out') ?></button>
        </form>
    </nav>
</header>
<?php
$navigation = ob_get_clean() ?: $emptyRegion;

ob_start();
?>
<aside class="admin-sidebar surface-secondary border-end-lg">
    <div class="offcanvas-lg offcanvas-start" tabindex="-1" id="admin-sidebar" aria-labelledby="admin-sidebar-title">
        <div class="offcanvas-header">
            <h2 class="offcanvas-title h5" id="admin-sidebar-title"><?= $locale->text('admin.dashboard') ?></h2>
            <button class="btn-close" type="button" data-bs-dismiss="offcanvas"
                    data-bs-target="#admin-sidebar" aria-label="<?= $locale->text('action.close') ?>"></button>
        </div>
        <div class="offcanvas-body d-block p-3 p-lg-0">
            <nav aria-label="<?= $locale->text('accessibility.admin_menu') ?>">
                <ul class="nav nav-pills flex-column gap-1">
                    <?php foreach ($adminLinks as $link) { ?>
                        <li class="nav-item">
                            <?= $link->anchor() ?>
                        </li>
                    <?php } ?>
                </ul>
            </nav>
        </div>
    </div>
</aside>
<?php
$sidebar = ob_get_clean() ?: $emptyRegion;

require dirname(__DIR__) . $sharedLayout;
