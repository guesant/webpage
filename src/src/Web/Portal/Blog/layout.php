<?php

declare(strict_types=1);

use App\Blog\PostSearch;
use App\Web\Portal\PortalRoute;
use App\Web\Shared\NavigationLink;
use Yiisoft\Html\Html;

/**
 * @var list<string>|null $blogCategories
 * @var \App\Web\Portal\Locale $locale
 * @var \App\Shared\SiteIdentity $siteIdentity
 * @var array{q: string, categoria: string, mes: string}|null $blogFilters
 * @var array<string, string> $alternateLanguagePaths
 * @var array<string, bool> $alternateLanguageAvailable
 */

$brandParameter = 'brand';
$area = $locale->translate(
    'blog.area',
    [$brandParameter => $siteIdentity->name],
);
$backToTop = '#top';
$footerLinks = [
    new NavigationLink(
        $locale->translate('action.follow'),
        $locale->path(PortalRoute::Follow->pattern()),
    ),
    new NavigationLink(
        $locale->translate('action.back_to_top'),
        $backToTop,
    ),
];
$topics = $blogCategories ?? [];
$selected = $blogFilters[PostSearch::CATEGORY] ?? PostSearch::NO_FILTER;
$search = $blogFilters[PostSearch::TERM] ?? PostSearch::NO_FILTER;

$sharedLayout = '/Shared/page-layout.php';
$navigationView = '/navigation.php';
$emptyRegion = '';
$sidebar = $emptyRegion;
ob_start();
?>
<?php require dirname(__DIR__) . $navigationView; ?>
<header class="surface-secondary border-bottom" id="top">
    <div class="container">
        <div class="row g-2 align-items-center border-bottom py-3">
            <div class="col-4"><a class="link-secondary" href="<?= Html::encode($locale->path(PortalRoute::Follow->pattern())) ?>"><?= $locale->text('action.follow') ?></a></div>
            <div class="col-4 text-center">
                <a class="blog-serif fs-2 fw-bold link-body-emphasis text-decoration-none" href="<?= Html::encode($locale->path(PortalRoute::POSTS)) ?>"><?= Html::encode($siteIdentity->name) ?></a>
            </div>
            <div class="col-12 col-lg-4 d-flex justify-content-lg-end flex-wrap align-items-center gap-2">
                <form method="get" action="<?= Html::encode($locale->path(PortalRoute::POSTS)) ?>" role="search" class="blog-search input-group input-group-sm w-auto flex-grow-1">
                    <label class="visually-hidden" for="blog-search-term"><?= $locale->text('blog.search_placeholder') ?></label>
                    <input class="form-control" type="search" name="<?= PostSearch::TERM ?>" id="blog-search-term" placeholder="<?= $locale->text('blog.search_placeholder') ?>"
                           maxlength="<?= PostSearch::MAX_TERM_LENGTH ?>" value="<?= Html::encode($search) ?>">
                    <button class="btn btn-outline-secondary" type="submit"><i class="fas fa-magnifying-glass me-2" aria-hidden="true"></i><?= $locale->text('blog.search') ?></button>
                </form>
            </div>
        </div>
        <nav class="nav nav-underline flex-nowrap justify-content-between overflow-x-auto py-1" aria-label="<?= $locale->text('blog.topics') ?>">
            <?php
            $allTopicsStyle = 'nav-link link-body-emphasis';
$topicStyle = 'nav-link text-nowrap link-body-emphasis';
$allTopics = new NavigationLink(
    $locale->translate('blog.all_topics'),
    $locale->path(PortalRoute::POSTS),
    $selected === PostSearch::NO_FILTER,
);
?>
            <?= $allTopics->anchor($allTopicsStyle) ?>
            <?php foreach ($topics as $topic) {
                $topicPath = PortalRoute::withQuery(
                    PortalRoute::POSTS,
                    http_build_query([PostSearch::CATEGORY => $topic]),
                ); ?>
                <?= (new NavigationLink(
                    $topic,
                    $locale->path($topicPath),
                    $topic === $selected,
                ))->anchor($topicStyle) ?>
            <?php } ?>
        </nav>
    </div>
</header>
<?php
$navigation = ob_get_clean() ?: $emptyRegion;

$pageWidthClass = 'container';
$scrollableLayout = false;
$webDirectoryDepth = 2;
require dirname(
    __DIR__,
    $webDirectoryDepth,
) . $sharedLayout;
