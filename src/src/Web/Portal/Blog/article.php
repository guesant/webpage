<?php

declare(strict_types=1);

use App\Blog\PostField;
use App\Blog\PostSearch;
use App\Web\Portal\PortalRoute;
use Yiisoft\Html\Html;

/**
 * @var array{slug: string, title: string, category: string, locale: string, published_at: ?string, pinned: bool} $entry
 * @var string $article
 * @var \App\Web\Portal\Locale $locale
 * @var bool $singleArticle
 */

$entryUrl = $locale->path(PortalRoute::POSTS . $entry[PostField::SLUG] . PortalRoute::ROOT);
?>
<article class="mb-5" lang="<?= Html::encode($entry[PostField::LOCALE]) ?>">
    <header class="mb-4">
        <?php if ($singleArticle) { ?>
            <h1 class="display-5 blog-serif link-body-emphasis mb-1"><?= Html::encode($entry[PostField::TITLE]) ?></h1>
        <?php } else { ?>
            <h2 class="display-5 blog-serif mb-1"><a class="link-body-emphasis text-decoration-none" href="<?= Html::encode($entryUrl) ?>"><?= Html::encode($entry[PostField::TITLE]) ?></a></h2>
        <?php } ?>
        <p class="text-body-secondary mb-0">
            <time datetime="<?= Html::encode((string) $entry[PostField::PUBLISHED_AT]) ?>"><?= Html::encode($locale->date($entry[PostField::PUBLISHED_AT])) ?></time>
            <?php if ($entry[PostField::PINNED]) { ?>
                <span class="badge text-bg-light ms-1"><?= $locale->text('blog.pinned') ?></span>
            <?php } ?>
            <?php if ($entry[PostField::CATEGORY] !== PostSearch::NO_FILTER) { ?>
                · <?= Html::a(
                    $entry[PostField::CATEGORY],
                    $locale->path(PortalRoute::withQuery(
                        PortalRoute::POSTS,
                        http_build_query([PostSearch::CATEGORY => $entry[PostField::CATEGORY]]),
                    )),
                ) ?>
            <?php } ?>
        </p>
    </header>
    <div class="article-body text-break"><?= $article ?></div>
</article>
