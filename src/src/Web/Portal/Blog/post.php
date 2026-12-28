<?php

declare(strict_types=1);

use App\Blog\PostField;
use App\Web\Portal\Blog\Portal;
use Yiisoft\View\WebView;

$titleSeparator = ' - ';

/**
 * @var WebView $this
 * @var \App\Web\Portal\Locale $locale
 * @var array{slug: string, title: string, category: string, language: string, published_at: string, pinned: bool} $entry
 * @var list<string> $categories
 * @var array{q: string, categoria: string, mes: string} $filters
 * @var array<string, string> $alternateLanguagePaths
 * @var array<string, bool> $alternateLanguageAvailable
 */

$this->setTitle($entry[PostField::TITLE] . $titleSeparator . $locale->translate('navigation.blog'));
$this->setParameters([
    Portal::LAYOUT_CATEGORIES => $categories,
    Portal::LAYOUT_FILTERS => $filters,
    Portal::ALTERNATE_PATHS => $alternateLanguagePaths,
    Portal::ALTERNATE_AVAILABILITY => $alternateLanguageAvailable,
]);
$singleArticle = true;
?>
<div class="row g-3 g-lg-5">
    <div class="col-md-8">
        <?php require __DIR__ . Portal::ARTICLE_PARTIAL; ?>
    </div>
    <?php require __DIR__ . Portal::SIDEBAR_PARTIAL; ?>
</div>
