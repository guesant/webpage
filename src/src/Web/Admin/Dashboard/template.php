<?php

declare(strict_types=1);

use App\Blog\PostRepository;
use App\Web\Admin\AdminRoute;
use App\Web\Portal\PortalRoute;
use App\Web\Shared\NavigationLink;
use Yiisoft\Html\Html;

/** @var \Yiisoft\View\WebView $this */
/** @var \App\Web\Portal\Locale $locale */
$this->setTitle($locale->translate('admin.dashboard'));

/** @var array{total: int, published: int, scheduled: int, pinned: int} $statistics */

$quickLinkStyle = 'stretched-link fw-semibold text-decoration-none';
$links = [
    new NavigationLink(
        $locale->translate('admin.manage_posts'),
        $locale->adminPath(AdminRoute::POSTS),
    ),
    new NavigationLink(
        $locale->translate('admin.new_post'),
        $locale->adminPath(AdminRoute::POSTS_CREATE),
    ),
    new NavigationLink(
        $locale->translate('admin.view_public_blog'),
        $locale->path(PortalRoute::POSTS),
    ),
];
$labels = [
    PostRepository::TOTAL_COUNT => $locale->text('statistics.posts_total'),
    PostRepository::PUBLISHED_COUNT => $locale->text('statistics.published'),
    PostRepository::SCHEDULED_COUNT => $locale->text('statistics.scheduled'),
    PostRepository::PINNED_COUNT => $locale->text('statistics.pinned'),
];
?>
<h1 class="h2 mb-4"><?= $locale->text('admin.dashboard') ?></h1>

<section class="mb-5" aria-labelledby="quick-links">
    <h2 class="h5 mb-3" id="quick-links"><?= $locale->text('admin.quick_access') ?></h2>
    <div class="row row-cols-1 row-cols-md-3 g-3">
        <?php foreach ($links as $link) { ?>
            <div class="col">
                <div class="card h-100">
                    <div class="card-body">
                        <?= $link->anchor($quickLinkStyle) ?>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
</section>

<section aria-labelledby="blog-stats">
    <h2 class="h5 mb-3" id="blog-stats"><?= $locale->text('statistics.blog') ?></h2>
    <div class="row row-cols-2 row-cols-lg-4 g-3">
        <?php foreach ($labels as $key => $label) { ?>
            <div class="col">
                <dl class="card h-100 mb-0">
                    <div class="card-body">
                        <dt class="fw-normal text-body-secondary"><?= $label ?></dt>
                        <dd class="fs-2 fw-semibold mb-0"><?= Html::encode($locale->number($statistics[$key])) ?></dd>
                    </div>
                </dl>
            </div>
        <?php } ?>
    </div>
</section>
