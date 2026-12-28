<?php

declare(strict_types=1);

use App\Web\Portal\Locale;
use App\Web\Portal\PortalRoute;
use App\Web\Shared\NavigationLink;

/** @var Locale $locale */
/** @var \App\Shared\SiteIdentity $siteIdentity */
/** @var array<string, string> $contentBlocks */
if (!$locale instanceof Locale) {
    $missingLocale = 'The portal locale is required by the layout view.';
    throw new \LogicException($missingLocale);
}

$routeName = $locale->routeName();
$area = $siteIdentity->name;
$moduleTitle = match ($routeName) {
    PortalRoute::Profile->value => $locale->text('page.me.title'),
    PortalRoute::Resume->value => $locale->text('page.resume.title'),
    PortalRoute::DesignGuide->value => $locale->text('page.design_guide.title'),
    default => $locale->text('page.home.title'),
};
$footerLinks = [
    new NavigationLink(
        $locale->translate('navigation.home'),
        $locale->path(PortalRoute::ROOT),
    ),
    new NavigationLink(
        $locale->translate('navigation.blog'),
        $locale->path(PortalRoute::POSTS),
    ),
];
$alternateLanguagePaths = [];

$sharedLayout = '/Shared/page-layout.php';
$navigationView = '/navigation.php';
$emptyRegion = '';
$sidebar = $emptyRegion;
ob_start();
?>
<?php require __DIR__ . $navigationView; ?>
<header class="surface-secondary border-bottom">
    <div class="container py-3">
        <span class="brand-mark"><?= $moduleTitle ?></span>
    </div>
</header>
<?php
$navigation = ob_get_clean() ?: $emptyRegion;

if ($routeName === PortalRoute::Home->value) {
    ob_start();
    $homeFooter = '/HomePage/footer.php';
    require __DIR__ . $homeFooter;
    $customFooter = ob_get_clean() ?: $emptyRegion;
}

$pageWidthClass = 'container';
$scrollableLayout = false;
require dirname(__DIR__) . $sharedLayout;
