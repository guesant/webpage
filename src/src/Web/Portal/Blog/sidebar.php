<?php

declare(strict_types=1);

use App\Blog\PostField;
use App\Blog\PostSearch;
use App\Content\ContentBlockRepository;
use App\Web\Portal\PortalRoute;
use Yiisoft\Html\Html;

/**
 * @var list<array{slug: string, title: string, published_at: string}> $recentPosts
 * @var list<string> $archiveMonths
 * @var \App\Web\Portal\Locale $locale
 * @var \App\Shared\SiteIdentity $siteIdentity
 * @var array<string, string> $contentBlocks
 */
?>
<aside class="col-md-4" aria-label="<?= $locale->text('blog.about') ?>">
    <div class="sticky-md-top blog-sidebar">
        <section class="p-4 mb-3 surface-raised">
            <h2 class="h4 blog-serif"><?= $locale->text('blog.about_short') ?></h2>
            <p class="mb-0"><?= Html::encode($contentBlocks[ContentBlockRepository::BLOG_ABOUT] ?? ContentBlockRepository::MISSING_BODY) ?></p>
        </section>

        <section class="p-4">
            <h2 class="h4 blog-serif"><?= $locale->text('blog.recent') ?></h2>
            <?php if ($recentPosts === []) { ?>
                <p class="text-body-secondary mb-0"><?= $locale->text('blog.empty_recent') ?></p>
            <?php } ?>
            <ul class="list-unstyled mb-0">
                <?php foreach ($recentPosts as $recent) { ?>
                    <li>
                        <a class="d-flex flex-column flex-lg-row align-items-lg-center gap-3 py-3 border-top link-body-emphasis text-decoration-none"
                           href="<?= Html::encode($locale->path(PortalRoute::POSTS . $recent[PostField::SLUG] . PortalRoute::ROOT)) ?>">
                            <span class="blog-recent-thumbnail" aria-hidden="true"></span>
                            <span>
                                <span class="d-block fw-semibold"><?= Html::encode($recent[PostField::TITLE]) ?></span>
                                <time class="small text-body-secondary" datetime="<?= Html::encode($recent[PostField::PUBLISHED_AT]) ?>">
                                    <?= Html::encode($locale->date($recent[PostField::PUBLISHED_AT])) ?>
                                </time>
                            </span>
                        </a>
                    </li>
                <?php } ?>
            </ul>
        </section>

        <section class="p-4">
            <h2 class="h4 blog-serif"><?= $locale->text('blog.archive') ?></h2>
            <?php if ($archiveMonths === []) { ?>
                <p class="text-body-secondary mb-0"><?= $locale->text('blog.empty_archive') ?></p>
            <?php } ?>
            <ul class="list-unstyled mb-0">
                <?php foreach ($archiveMonths as $archiveMonth) { ?>
                    <li><?= Html::a(
                        $locale->monthYear($archiveMonth),
                        $locale->path(PortalRoute::withQuery(
                            PortalRoute::POSTS,
                            http_build_query([PostSearch::MONTH => $archiveMonth]),
                        )),
                    ) ?></li>
                <?php } ?>
            </ul>
        </section>

        <section class="p-4">
            <h2 class="h4 blog-serif"><?= $locale->text('blog.also_find') ?></h2>
            <ul class="list-unstyled mb-0">
                <li><a href="<?= Html::encode($siteIdentity->githubUrl) ?>"><?= Html::encode($siteIdentity->githubLabel) ?></a></li>
                <li><a href="<?= \Yiisoft\Html\Html::encode($siteIdentity->resumeUrl) ?>"><?= $locale->text('navigation.resume') ?></a></li>
            </ul>
        </section>
    </div>
</aside>
