<?php

declare(strict_types=1);

use Yiisoft\View\WebView;

/**
 * @var WebView $this
 * @var string $heading
 * @var string $backPath
 * @var string $backLabel
 */

$this->setTitle($heading);
?>
<h1><?= \Yiisoft\Html\Html::encode($heading) ?></h1>
<?= \Yiisoft\Html\Html::a(
    $backLabel,
    $backPath,
) ?>
