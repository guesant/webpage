<?php

declare(strict_types=1);

use App\I18n\LocaleRegistry;
use App\Web\Admin\AdminRoute;
use App\Web\Portal\Locale;
use App\Web\Portal\PortalRoute;
use App\Web\Portal\Theme;
use App\Web\Shared\NavigationLink;
use Yiisoft\Html\Html;

/** @var \App\Web\Portal\Locale $locale */
/** @var \App\Shared\SiteIdentity $siteIdentity */
/** @var array<string, string> $alternateLanguagePaths */
/** @var array<string, bool> $alternateLanguageAvailable */
if (!$locale instanceof Locale) {
    $missingLocale = 'The portal locale is required by the navigation view.';
    throw new \LogicException($missingLocale);
}

$publicRoute = $locale->routeName();

if (PortalRoute::tryFrom($publicRoute) !== null && ($alternateLanguageAvailable[$locale->language()] ?? true)) {
    $canonicalPath = $alternateLanguagePaths[$locale->language()] ?? $locale->alternatePath($locale->language());
}

$publicLinks = [
    new NavigationLink(
        $locale->translate('navigation.home'),
        $locale->path(PortalRoute::Home->pattern()),
        $publicRoute === PortalRoute::Home->value,
    ),
    new NavigationLink(
        $locale->translate('navigation.blog'),
        $locale->path(PortalRoute::POSTS),
        str_starts_with(
            $publicRoute,
            PortalRoute::BLOG_PREFIX,
        ),
    ),
    new NavigationLink(
        $locale->translate('navigation.me'),
        $locale->path(PortalRoute::Profile->pattern()),
        $publicRoute === PortalRoute::Profile->value,
    ),
    new NavigationLink(
        $locale->translate('navigation.resume'),
        $locale->path(PortalRoute::Resume->pattern()),
        $publicRoute === PortalRoute::Resume->value,
    ),
];
$checkedRadio = 'checked';
$uncheckedRadio = '';
$languageNameArgument = 'name';
$publicLinkStyle = 'nav-link py-2';
$languageOptions = $locale->languageOptions();
?>
<nav id="public-navigation" class="surface-chrome border-bottom" aria-label="<?= $locale->text('accessibility.main_navigation') ?>">
    <div class="container d-flex flex-wrap justify-content-between align-items-center column-gap-2">
        <ul class="nav nav-underline gap-2 gap-sm-4">
            <li class="d-flex align-items-center gap-2 gap-sm-4">
                <a class="fw-bold link-body-emphasis text-decoration-none" href="<?= Html::encode($locale->path(PortalRoute::ROOT)) ?>"><?= Html::encode($siteIdentity->domain) ?></a>
                <span class="text-body-secondary" aria-hidden="true">|</span>
            </li>
            <?php foreach ($publicLinks as $link) { ?>
                <li class="nav-item">
                    <?= $link->anchor($publicLinkStyle) ?>
                </li>
            <?php } ?>
        </ul>
        <div class="d-flex flex-wrap justify-content-end align-items-stretch gap-2 ms-auto my-1">
            <a class="btn btn-sm btn-outline-secondary" href="<?= \Yiisoft\Html\Html::encode($locale->adminPath(AdminRoute::LOGIN)) ?>"><i class="fas fa-right-to-bracket me-2" aria-hidden="true"></i><?= $locale->text('auth.sign_in') ?></a>
            <span class="align-self-center text-body-secondary" aria-hidden="true">|</span>
            <div class="btn-group btn-group-sm" role="group" aria-label="<?= $locale->text('accessibility.theme_selector') ?>" id="site-theme">
                <?php foreach (Theme::cases() as $theme) { ?>
                    <input type="radio" class="btn-check" name="site-theme" id="theme-<?= $theme->value ?>" value="<?= $theme->value ?>"
                        <?= $theme === Theme::System ? $checkedRadio : $uncheckedRadio ?>>
                    <label class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center"
                           for="theme-<?= $theme->value ?>" title="<?= $locale->text($theme->label()) ?>">
                        <i class="fa-solid <?= Html::encode($theme->icon()) ?>" aria-hidden="true"></i>
                        <span class="visually-hidden"><?= $locale->text($theme->label()) ?></span>
                    </label>
                <?php } ?>
            </div>
            <span class="align-self-center text-body-secondary" aria-hidden="true">|</span>
            <div class="d-flex align-items-center gap-2" id="site-language">
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown"
                            aria-label="<?= $locale->text('accessibility.language_selector') ?>" aria-expanded="false"><i class="fas fa-language me-2" aria-hidden="true"></i><?= Html::encode($languageOptions[$locale->language()][LocaleRegistry::DISPLAY_CODE]) ?></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <?php foreach ($languageOptions as $language => $option) { ?>
                            <li>
                                <?php $available = $alternateLanguageAvailable[$language] ?? true; ?>
                                <?php $languageLabel = $available ? $option[LocaleRegistry::NATIVE_NAME] : $locale->translate(
                                    'language.translation_unavailable',
                                    [$languageNameArgument => $option[LocaleRegistry::NATIVE_NAME]],
                                ); ?>
                                <?php
                                                                $languageLink = new NavigationLink(
                                                                    Html::encode($languageLabel),
                                                                    $alternateLanguagePaths[$language] ?? $locale->alternatePath($language),
                                                                    $language === $locale->language(),
                                                                );
                            ?>
                                <?= $languageLink->languageAnchor(
                                    $language,
                                    $available,
                                    $available ? null : $languageLabel,
                                ) ?>
                            </li>
                        <?php } ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>
