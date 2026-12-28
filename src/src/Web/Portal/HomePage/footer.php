<?php

declare(strict_types=1);

use App\Content\ContentBlockRepository;
use App\Web\Portal\PortalRoute;
use App\Web\Shared\NavigationLink;
use Yiisoft\Html\Html;

/** @var list<NavigationLink> $footerLinks */
/** @var array<string, string> $contentBlocks */
/** @var mixed $siteIdentity */
if (!isset($siteIdentity) || !$siteIdentity instanceof \App\Shared\SiteIdentity) {
    $missingIdentity = 'The site identity is required by the footer view.';
    throw new \LogicException($missingIdentity);
}

/** @var \App\Web\Portal\Locale $locale */
$articlesFragment = '#artigos';
$copyrightYearFormat = 'Y';
$footerSections = [
    [
        $locale->translate('navigation.pages'),
        $footerLinks,
    ],
    [
        $locale->translate('navigation.blog'),
        [
            new NavigationLink(
                $locale->translate('blog.articles'),
                $locale->path(PortalRoute::POSTS . $articlesFragment),
            ),
            new NavigationLink(
                $locale->translate('action.follow'),
                $locale->path(PortalRoute::Follow->pattern()),
            ),
        ],
    ],
    [
        $locale->translate('navigation.elsewhere'),
        [
            new NavigationLink(
                $siteIdentity->githubLabel,
                $siteIdentity->githubUrl,
            ),
            new NavigationLink(
                $locale->translate('navigation.resume'),
                $siteIdentity->resumeUrl,
            ),
        ],
    ],
];

?>
<footer class="surface-chrome surface-footer mt-auto border-top">
    <div class="container py-5">
        <div class="row">
            <?php foreach ($footerSections as [$heading, $items]) { ?>
                <section class="col-6 col-md-2 mb-3">
                    <h2 class="h5"><?= Html::encode($heading) ?></h2>
                    <ul class="nav flex-column">
                        <?php foreach ($items as $item) { ?>
                            <li class="nav-item mb-2">
                                <a class="nav-link p-0 text-body-secondary" href="<?= Html::encode($item->href) ?>"><?= Html::encode($item->label) ?></a>
                            </li>
                        <?php } ?>
                    </ul>
                </section>
            <?php } ?>

            <section class="col-md-5 offset-md-1 mb-3">
                <h2 class="h5"><?= $locale->text('blog.follow_title') ?></h2>
                <a class="btn btn-primary" href="<?= Html::encode($locale->path(PortalRoute::Follow->pattern())) ?>"><i class="fas fa-rss me-2" aria-hidden="true"></i><?= $locale->text('action.follow') ?></a>
            </section>
        </div>

        <div class="d-flex flex-column flex-sm-row justify-content-between py-4 my-4 border-top">
            <div>
                <p class="mb-1 fw-bold text-uppercase"><?= \Yiisoft\Html\Html::encode($siteIdentity->organization) ?></p>
                <p class="mb-2 text-body-secondary"><?= Html::encode($contentBlocks[ContentBlockRepository::FOOTER_DESCRIPTION] ?? ContentBlockRepository::MISSING_BODY) ?></p>
                <small class="text-body-secondary">© <?= date($copyrightYearFormat) ?> <?= \Yiisoft\Html\Html::encode($siteIdentity->author) ?> - <?= \Yiisoft\Html\Html::encode($siteIdentity->organization) ?></small>
            </div>
            <ul class="list-unstyled d-flex gap-3 mb-0">
                <li>
                    <a class="link-body-emphasis" href="<?= Html::encode($siteIdentity->githubUrl) ?>" aria-label="<?= Html::encode($siteIdentity->githubLabel) ?>">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="m8 7-5 5 5 5m8-10 5 5-5 5m-2-13-4 16"/>
                        </svg>
                    </a>
                </li>
                <li>
                    <a class="link-body-emphasis" href="<?= \Yiisoft\Html\Html::encode($locale->path(PortalRoute::Feed->pattern())) ?>" aria-label="<?= $locale->text('blog.rss') ?>">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="5" cy="19" r="1" fill="currentColor"/>
                            <path d="M4 11a9 9 0 0 1 9 9M4 4a16 16 0 0 1 16 16"/>
                        </svg>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</footer>
