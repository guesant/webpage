<?php

use App\Content\ContentBlockRepository;
use App\Web\Portal\PortalRoute;

/** @var \App\Web\Portal\Locale $locale */
/** @var \App\Shared\SiteIdentity $siteIdentity */
/** @var array<string, string> $contentBlocks */
/** @var \Yiisoft\View\WebView $this */
$this->setTitle($locale->translate('page.me.title'));
?>
<h1><?= \Yiisoft\Html\Html::encode($siteIdentity->author) ?></h1>
<p><?= \Yiisoft\Html\Html::encode($contentBlocks[ContentBlockRepository::PROFILE_INTRODUCTION] ?? ContentBlockRepository::MISSING_BODY) ?></p>
<ul class="list-inline">
    <li class="list-inline-item"><a href="<?= \Yiisoft\Html\Html::encode($siteIdentity->githubUrl) ?>"><?= \Yiisoft\Html\Html::encode($siteIdentity->githubLabel) ?></a></li>
    <li class="list-inline-item"><a href="<?= \Yiisoft\Html\Html::encode($locale->path(PortalRoute::POSTS)) ?>"><?= $locale->text('navigation.blog') ?></a></li>
    <li class="list-inline-item"><a href="<?= \Yiisoft\Html\Html::encode($locale->path(PortalRoute::Resume->pattern())) ?>"><?= $locale->text('navigation.resume') ?></a></li>
</ul>
