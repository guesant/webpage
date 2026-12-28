<?php

declare(strict_types=1);

use App\Web\Portal\PortalRoute;
use Yiisoft\Html\Html;

/**
 * @var \App\Web\Portal\Locale $locale
 * @var \Yiisoft\View\WebView $this
 */

$this->setTitle($locale->translate('blog.follow_title'));
?>
<h1 class="blog-serif"><?= $locale->text('blog.follow_title') ?></h1>
<p><?= $locale->text('blog.follow_description') ?></p>
<ul>
    <li><?= Html::a(
        $locale->translate('blog.feed_rss'),
        $locale->path(PortalRoute::Feed->pattern()),
    ) ?></li>
    <li><?= Html::a(
        $locale->translate('blog.feed_atom'),
        $locale->path(PortalRoute::Atom->pattern()),
    ) ?></li>
    <li><?= Html::a(
        $locale->translate('blog.feed_json'),
        $locale->path(PortalRoute::Json->pattern()),
    ) ?></li>
</ul>
