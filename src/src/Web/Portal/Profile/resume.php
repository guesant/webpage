<?php
/** @var \App\Web\Portal\Locale $locale */
/** @var \App\Shared\SiteIdentity $siteIdentity */
/** @var \Yiisoft\View\WebView $this */
$this->setTitle($locale->translate('page.resume.title'));
?>
<h1><?= $locale->text('navigation.resume') ?></h1>
<p><?= \Yiisoft\Html\Html::encode($siteIdentity->author) ?></p>
<a href="<?= \Yiisoft\Html\Html::encode($siteIdentity->resumeUrl) ?>"><?= $locale->text('resume.view_full') ?></a>
