<?php

declare(strict_types=1);

use App\Blog\PostField;
use App\Blog\PostSearch;
use App\Content\ContentBlockRepository;
use App\Web\Portal\Blog\Portal;
use App\Web\Portal\PortalRoute;
use Yiisoft\Html\Html;

/**
 * @var \App\Web\Portal\Locale $locale
 * @var array<string, string> $alternateLanguagePaths
 * @var list<array{post: array{slug: string, title: string, summary: string, category: string, language: string, published_at: string, pinned: bool}, html: string}> $articles
 * @var list<string> $categories
 * @var array{q: string, categoria: string, mes: string} $filters
 * @var int $page
 * @var bool $hasNext
 * @var array<string, string> $contentBlocks
 */

/** @var \Yiisoft\View\WebView $this */
$this->setTitle($locale->translate('navigation.blog'));
$activeFilters = array_filter(
    $filters,
    static fn(string $filter): bool => $filter !== PostSearch::NO_FILTER,
);
$filtered = $activeFilters !== [];
$showHighlights = $page === PostSearch::FIRST_PAGE && !$filtered;
$hero = $showHighlights ? ($articles[Portal::HERO_INDEX][Portal::ARTICLE_POST] ?? null) : null;
$featured = $hero === null ? [] : array_slice(
    $articles,
    Portal::FEATURED_START,
    Portal::FEATURED_LIMIT,
);
$emptyHome = $hero === null && $showHighlights;
$this->setParameters([
    Portal::ALTERNATE_PATHS => $alternateLanguagePaths,
    Portal::LAYOUT_CATEGORIES => $categories,
    Portal::LAYOUT_FILTERS => $filters,
]);
$pageUrl = static fn(int $number): string => $locale->path(PortalRoute::POSTS_WITH_QUERY) . http_build_query(
    $activeFilters + [PostSearch::PAGE => $number],
);
$singleArticle = false;
$filterSeparator = ' · ';
$articleTitleParameter = 'title';
?>
<?php if ($hero !== null) { ?>
    <section class="p-4 p-md-5 mb-4 surface-raised text-body-emphasis">
        <div class="col-lg-6 px-0">
            <h1 class="display-4 blog-serif"><?= Html::encode($hero[PostField::TITLE]) ?></h1>
            <p class="lead my-3"><?= Html::encode($hero[PostField::SUMMARY]) ?></p>
            <p class="lead mb-0"><a class="blog-read-more text-body-emphasis fw-bold"
                href="<?= Html::encode($locale->path(PortalRoute::POSTS . $hero[PostField::SLUG] . PortalRoute::ROOT)) ?>"><?= $locale->text('blog.continue_reading') ?></a></p>
        </div>
    </section>
<?php } elseif ($emptyHome) { ?>
    <section class="p-4 p-md-5 mb-4 surface-raised text-body-emphasis">
        <div class="col-lg-6 px-0">
            <h1 class="display-4 blog-serif"><?= $locale->text('navigation.blog') ?></h1>
            <p class="lead my-3"><?= Html::encode($contentBlocks[ContentBlockRepository::HOME_INTRODUCTION] ?? ContentBlockRepository::MISSING_BODY) ?></p>
            <a class="lead text-body-emphasis fw-bold" href="<?= Html::encode($locale->path(PortalRoute::Follow->pattern())) ?>"><?= $locale->text('action.follow') ?></a>
        </div>
    </section>
<?php } ?>

<?php if ($featured !== []) { ?>
    <div class="row row-cols-1 row-cols-md-2 g-4 mb-4">
        <?php foreach ($featured as $featuredArticle) { ?>
            <?php $feature = $featuredArticle[Portal::ARTICLE_POST]; ?>
            <div class="col">
                <article class="d-flex surface-raised h-100 overflow-hidden position-relative">
                    <div class="p-4 flex-grow-1">
                        <?php if ($feature[PostField::CATEGORY] !== PostSearch::NO_FILTER) { ?>
                            <p class="fw-semibold text-primary-emphasis mb-1"><?= Html::encode($feature[PostField::CATEGORY]) ?></p>
                        <?php } ?>
                        <h2 class="blog-serif h3 mb-0"><?= Html::encode($feature[PostField::TITLE]) ?></h2>
                        <time class="text-body-secondary" datetime="<?= Html::encode($feature[PostField::PUBLISHED_AT]) ?>">
                            <?= Html::encode($locale->date($feature[PostField::PUBLISHED_AT])) ?>
                        </time>
                        <p class="my-2"><?= Html::encode($feature[PostField::SUMMARY]) ?></p>
                        <a class="blog-read-more stretched-link"
                           href="<?= Html::encode($locale->path(PortalRoute::POSTS . $feature[PostField::SLUG] . PortalRoute::ROOT)) ?>"
                           aria-label="<?= $locale->text(
                               'blog.continue_reading_label',
                               [$articleTitleParameter => $feature[PostField::TITLE]],
                           ) ?>"><?= $locale->text('blog.continue_reading') ?></a>
                    </div>
                    <div class="blog-card-thumbnail d-none d-lg-flex align-items-center justify-content-center" aria-hidden="true">
                        <?= $locale->text('blog.thumbnail') ?>
                    </div>
                </article>
            </div>
        <?php } ?>
    </div>
<?php } ?>

<div class="row g-3 g-lg-5">
    <section class="col-md-8" id="artigos" aria-labelledby="all-posts">
        <?php if ($hero === null && !$emptyHome) { ?>
            <h1 class="blog-serif pb-4 mb-4 border-bottom" id="all-posts"><?= $locale->text('blog.articles') ?></h1>
        <?php } else { ?>
            <h2 class="blog-serif pb-4 mb-4 border-bottom" id="all-posts"><?= $locale->text('blog.articles') ?></h2>
        <?php } ?>
        <?php if ($filtered) { ?>
            <p class="text-body-secondary">
                <?= Html::encode(implode(
                    $filterSeparator,
                    $activeFilters,
                )) ?>
                <a class="ms-2" href="<?= Html::encode($locale->path(PortalRoute::POSTS)) ?>"><?= $locale->text('blog.search_clear') ?></a>
            </p>
        <?php } ?>
        <?php if ($articles === []) { ?>
            <p class="text-body-secondary"><?= Html::encode($filtered ? $locale->translate('blog.no_results') : $locale->translate('blog.empty_page')) ?></p>
        <?php } ?>
        <?php foreach ($articles as [Portal::ARTICLE_POST => $entry, Portal::ARTICLE_HTML => $article]) { ?>
            <?php require __DIR__ . Portal::ARTICLE_PARTIAL; ?>
        <?php } ?>
        <nav class="d-flex gap-2 mb-4" aria-label="<?= $locale->text('blog.pagination') ?>">
            <?php if ($hasNext) { ?>
                <a class="btn btn-outline-primary" href="<?= Html::encode($pageUrl(PostSearch::older($page))) ?>"><?= $locale->text('blog.older') ?></a>
            <?php } else { ?>
                <button class="btn btn-outline-secondary" type="button" disabled><i class="fas fa-arrow-left me-2" aria-hidden="true"></i><?= $locale->text('blog.older') ?></button>
            <?php } ?>
            <?php if ($page > PostSearch::FIRST_PAGE) { ?>
                <a class="btn btn-outline-primary" href="<?= Html::encode($pageUrl(PostSearch::newer($page))) ?>"><?= $locale->text('blog.newer') ?></a>
            <?php } else { ?>
                <button class="btn btn-outline-secondary" type="button" disabled><i class="fas fa-arrow-right me-2" aria-hidden="true"></i><?= $locale->text('blog.newer') ?></button>
            <?php } ?>
        </nav>
    </section>
    <?php require __DIR__ . Portal::SIDEBAR_PARTIAL; ?>
</div>
