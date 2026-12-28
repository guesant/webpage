<?php

declare(strict_types=1);

use App\Content\ContentBlockRepository;
use App\Web\Portal\PortalRoute;

/** @var \App\Web\Portal\Locale $locale */
/** @var \App\Shared\SiteIdentity $siteIdentity */
/** @var array<string, string> $contentBlocks */

/** @var \Yiisoft\View\WebView $this */
$this->setTitle($locale->translate('page.home.title'));
?>
<section class="portal-hero rounded-4 d-flex align-items-center p-4 p-md-5">
    <div>
        <h1 class="display-2 fw-bold lh-1 mb-3"><?= \Yiisoft\Html\Html::encode($siteIdentity->name) ?></h1>
        <p class="lead mb-4"><?= \Yiisoft\Html\Html::encode($contentBlocks[ContentBlockRepository::HOME_INTRODUCTION] ?? ContentBlockRepository::MISSING_BODY) ?></p>
        <a class="btn btn-light btn-lg px-4 fw-semibold" href="<?= \Yiisoft\Html\Html::encode($locale->path(PortalRoute::POSTS)) ?>"><i class="fas fa-book-open me-2" aria-hidden="true"></i><?= $locale->text('action.read_blog') ?></a>
    </div>
</section>
